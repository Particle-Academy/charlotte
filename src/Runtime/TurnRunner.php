<?php

declare(strict_types=1);

namespace Charlotte\Runtime;

use Charlotte\Critique\DesignLoop;
use Charlotte\Critique\Revision;
use Charlotte\Design\Examples;
use Charlotte\Events\EventTypes;
use Charlotte\Guide\BuilderMode;
use Charlotte\Guide\Guides;
use Charlotte\Policy\Refused;
use Charlotte\Sessions\SessionRecord;
use Charlotte\SiteWorkspace;
use Charlotte\Workspace;
use Prism\Harness\AgentRuntime;
use Prism\Harness\Contracts\HasErrorCode;
use Prism\Harness\Modes\ModeRegistry;
use Prism\Harness\PrismHarness;
use Prism\Harness\Sessions\Session;
use Prism\Prism\Streaming\Events\StreamStartEvent;
use Throwable;

/**
 * Runs one queued turn: the harness session in `charlotte_builder` mode, on
 * the session's provider and model, streamed into the event log.
 *
 * Failures reach the log as a CODE only. Provider messages can carry URLs
 * with keys in them, so no exception message is ever recorded.
 */
final class TurnRunner
{
    /** Sent as the next user message when a run stops at the output limit. */
    public const CONTINUATION = 'Your last response stopped at the output limit before the page was finished. '
        .'Continue from the current draft: keep your reasoning short, send one section per cms_apply as a small batch, '
        .'and call cms_finish when the page is ready.';

    public function __construct(
        private readonly Workspace $workspace,
        private readonly Guides $guides,
        private readonly ModeRegistry $modes,
        private readonly PrismHarness $harness,
        private readonly AgentRuntime $runtime,
        private readonly TurnContextFactory $contexts = new HarnessDefaults,
        private readonly int $maxContinuations = 3,
        private readonly ?SiteWorkspace $sites = null,
        private readonly ?PageSubagents $subagents = null,
        private readonly ?DesignLoop $loop = null,
        /** prism-harness.agent, for the root a critique turn opens when the host gave none. */
        private readonly array $agentConfig = [],
    ) {}

    /** The page (or, for a site session, the whole site) was marked ready at the revision it is at now. */
    private function ready(string $sessionId): bool
    {
        $session = $this->workspace->session($sessionId);
        if ($session->isSite() && $this->sites !== null) {
            return $this->sites->ready($session);
        }

        return $session->readyRevision !== null
            && hash_equals($session->readyRevision, (string) $this->workspace->view($session)['revision']);
    }

    public function run(string $sessionId, string $text): void
    {
        $session = $this->workspace->session($sessionId);
        if ($session->status !== 'queued') {
            return; // already run, or never queued: a redelivered job does nothing
        }
        if ($session->stopped()) {
            $this->workspace->status($session, 'stopped');

            return;
        }
        $this->workspace->status($session, 'running');
        $recorder = new StreamRecorder($this->workspace, $session->id);
        $runId = null;
        try {
            // The host's finish settings, read before any provider call: an invalid one fails the turn with its code.
            $this->workspace->finishOptions($session);
            $guide = $this->guides->current();
            $modeName = BuilderMode::nameFor($session->isSite());
            $tools = BuilderMode::toolsFor($session->isSite());
            $mode = $this->modes->resolve($modeName);
            if (! hash_equals($session->guideHash, $guide->guideHash)) {
                throw new Refused('guide_mode_stale');
            }
            BuilderMode::assertEmbeds($mode, $guide);

            $participant = PageSubagents::participant($session);
            if ($session->isSite()) {
                // The orchestrator's page sub-agent address, bound before the
                // run: its session, provider and model come from here, never
                // from the task the orchestrator writes.
                $this->subagents?->prepareSite($session, $participant);
            }
            $harness = $this->harness->session($participant, $session->scope())
                ->usingMode($modeName)
                ->usingProvider($session->provider)
                ->usingModel($session->model)
                ->usingCapability('charlotte', ['session' => $session->id]);

            // The host's run context for this turn (budget, pricing, cost
            // observer), or null for the harness defaults. Inside the try: a
            // host refusing admission fails the turn with its code, before
            // any provider call.
            // On a site the orchestrator's page sub-agent is the harness's own
            // declared tool (prism-harness >=0.23.2): present in capped and
            // uncapped streams, run on this same context, so a child's steps
            // and spend count against the one tree (G-261, G-262).
            $context = $this->contexts->forTurn(new Turn($session, $harness, $text));
            // With the critique loop on and no host context, Charlotte opens
            // the turn's tree itself, so the critic nests in the builder's
            // ledger. With no renderer this never runs: context stays null.
            if ($context === null && $this->loop !== null && $this->loop->active($session)) {
                $context = $this->loop->rootFor($session, $harness, $mode->maxSteps, $this->agentConfig);
            }
            $revisions = 0;
            /** @var Revision|null $revising the revision run in flight, if any */
            $revising = null;
            $attachments = [];

            // One turn may span several runs: a response cut off at the output
            // limit (`length`) before the page is ready is continued, up to
            // maxContinuations times, on the SAME run context, so a host's
            // step and cost caps bound the whole turn. Without this a model
            // that spends its output on reasoning ends the turn with nothing
            // built (flabs runs 146, 148, 149; and lane 358 before Charlotte).
            //
            // A page session's worked examples ride ahead of the person's
            // message in its FIRST run, and the thread replays them on every
            // later run. Not in the guide: the guide hash and the cached
            // system prompt stay the same for every session. Not in a tool
            // result: those are framed as data. A site's orchestrator builds
            // no page itself; its page sub-agent's fresh conversation opens
            // with them instead (PageSubagents).
            $examples = $session->examples();
            $prompt = ! $session->isSite() && self::threadEmpty($harness) ? Examples::delivered($examples, $text) : $text;
            $continues = null;
            $continuations = 0;
            while (true) {
                $runId = null;
                $sending = $attachments;
                $attachments = []; // the captures ride on the revision message only, never on a continuation
                foreach ($this->runtime->stream($harness, $prompt, $tools, $sending, $context) as $event) {
                    if ($event instanceof StreamStartEvent && $runId === null) {
                        $runId = (string) ($harness->run()['id'] ?? '');
                        $this->workspace->record($session->id, EventTypes::RUN_STARTED, Workspace::SYSTEM,
                            ['runId' => $runId, 'mode' => $modeName, 'provider' => $session->provider, 'model' => $session->model, 'examples' => $examples]
                            + ($continues === null ? [] : ['continues' => $continues]));
                    }
                    $recorder->record($event);
                }
                $recorder->complete();
                if ($recorder->failed) {
                    $this->fail($session, $runId, 'provider_error');

                    return;
                }
                $finish = $recorder->finishReason ?? 'unknown';
                $recorder->finishReason = null;
                // Not continued at the not_ready limit either: the agent was told to stop, not to retry.
                if ($finish === 'length' && ! $this->workspace->session($session->id)->stopped() && ! $this->ready($session->id)
                    && ! $this->workspace->limited($session->id)) {
                    if ($continuations >= $this->maxContinuations) {
                        $this->fail($session, $runId, 'output_limit');

                        return;
                    }
                    $this->workspace->record($session->id, EventTypes::RUN_FINISHED, Workspace::SYSTEM,
                        ['runId' => $runId, 'finishReason' => $finish]);
                    $continuations++;
                    $continues = $runId;
                    $prompt = self::CONTINUATION;

                    continue;
                }
                $this->workspace->record($session->id, EventTypes::RUN_FINISHED, Workspace::SYSTEM,
                    ['runId' => $runId, 'finishReason' => $finish]);
                if ($revising !== null) {
                    $this->loop?->revised($session, $revisions, $this->ready($session->id), $revising);
                    $revising = null;
                }
                // Render, critique, revise: once the page is ready (cms_finish
                // passed its gates), at most max_revisions times per turn, on
                // the SAME run context, so the critic and the revision run
                // count against the host's caps like every other call.
                if ($this->loop !== null && $context !== null && $this->loop->active($session) && $revisions < $this->loop->maxRevisions()
                    && ! $this->workspace->session($session->id)->stopped() && $this->ready($session->id) && ! $this->workspace->limited($session->id)) {
                    $revision = $this->loop->critique($this->workspace->session($session->id), $harness, $context, (string) $runId);
                    if ($revision !== null) {
                        $revisions++;
                        $revising = $revision;
                        $continues = null;
                        $prompt = $revision->message;
                        $attachments = $revision->images;

                        continue;
                    }
                }
                break;
            }
            $this->settle($session, 'idle');
        } catch (Throwable $e) {
            $recorder->complete();
            $this->fail($session, $runId, match (true) {
                $e instanceof Refused => $e->reason,
                $e instanceof HasErrorCode => $e->code(),
                default => 'run_failed',
            });
        }
    }

    private static function threadEmpty(Session $harness): bool
    {
        foreach ($harness->thread()->messages() as $ignored) {
            return false;
        }

        return true;
    }

    private function fail(SessionRecord $session, ?string $runId, string $code): void
    {
        $this->workspace->record($session->id, EventTypes::RUN_FAILED, Workspace::SYSTEM, ['runId' => $runId, 'code' => $code]);
        $this->settle($session, 'failed');
    }

    /** A stop requested during the run wins over the run's own outcome. */
    private function settle(SessionRecord $session, string $status): void
    {
        $fresh = $this->workspace->session($session->id);
        $this->workspace->status($fresh, $fresh->stopped() ? 'stopped' : $status);
    }
}
