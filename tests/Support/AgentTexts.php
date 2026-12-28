<?php

declare(strict_types=1);

namespace Charlotte\Tests\Support;

use Charlotte\Brief\Brief;
use Charlotte\Critique\Screenshot;
use Charlotte\Design\Examples;
use Charlotte\Facades\Charlotte;
use Charlotte\Guide\BuilderMode;
use Charlotte\Sessions\SessionRecord;
use Prism\Prism\Text\Request;
use Prism\Prism\ValueObjects\Messages\UserMessage;

/**
 * Everything Charlotte itself writes to a model, read from the requests that
 * reach the provider: each agent's system prompt, its tools (name,
 * description, parameters) and the user messages Charlotte composes.
 *
 * `tests/fixtures/agent-texts.json` holds these as they were before a host
 * could disable a finish check, so a test can prove that with nothing
 * disabled no agent reads a different byte. The guide and the session's
 * worked examples are replaced with a marker: they have their own tests, and
 * the guide holds the installed fancy-cms's text. If you change one of these
 * texts on purpose, write `AgentTexts::capture()` to the fixture again.
 */
final class AgentTexts
{
    /** @return array<string, array{system: list<string>, tools: array, messages: list<string>}> by agent */
    public static function capture(array $config = []): array
    {
        $px = fn (int $v): array => ['value' => $v, 'unit' => 'px'];
        $rev = fn (array $calls): string => json_decode(end($calls)['result'], true)['revision'];
        $build = [
            ['tools' => [['name' => 'cms_get', 'args' => []]]],
            ['tools' => [['name' => 'cms_apply', 'args' => fn (array $c) => ['ops' => finishablePageOps(), 'basedOn' => $rev($c)]]]],
            ['tools' => [['name' => 'cms_finish', 'args' => fn (array $c) => ['basedOn' => $rev($c)]]]],
            ['text' => 'Ready.'],
        ];
        $critic = [['text' => json_encode(['verdict' => 'revise', 'items' => [
            ['node' => 'hero-h', 'viewport' => 375, 'criterion' => 'visual_design', 'issue' => 'The h1 is small.', 'fix' => 'Raise it to 44px.']]])]];
        $revise = [
            ['tools' => [['name' => 'cms_get', 'args' => []]]],
            ['tools' => [['name' => 'cms_apply', 'args' => fn (array $c) => ['ops' => [['t' => 'set_style', 'id' => 'hero-h', 'breakpoint' => 'base', 'patch' => ['fontSize' => $px(44)]]], 'basedOn' => $rev($c)]]]],
            ['tools' => [['name' => 'cms_finish', 'args' => fn (array $c) => ['basedOn' => $rev($c)]]]],
            ['text' => 'Revised.'],
        ];

        // A page turn with a critique and its revision run.
        $page = new ScriptedProvider([$build, $critic, $revise]);
        self::boot($page, $config);
        Charlotte::screenshotsUsing(fn (SessionRecord $s, string $p, string $r, array $widths): array => array_map(
            fn (int $w): Screenshot => Screenshot::png($w, capturePng($w, 800)), $widths));
        $session = self::pending()->page('home')->open();
        $session->send('Build the page.', 'user-7');
        $examples = Examples::promptSection($session->record()->examples());
        $builder = array_values(array_filter($page->requests, fn (Request $r) => $r->model() === 'test-model'));
        $texts = [
            'page' => self::describe($builder[0], $examples),
            'revision' => self::describe(end($builder), $examples),
            'critic' => self::describe($page->textRequests[0], $examples),
        ];

        // A site turn: the orchestrator and its page sub-agent.
        $site = new ScriptedProvider([[
            ['tools' => [['name' => 'site_page_create', 'args' => ['page' => 'home', 'title' => 'Acme Ledger', 'kind' => 'page', 'route' => '/']]]],
            ['tools' => [['name' => BuilderMode::SITE_SUBAGENT, 'args' => ['task' => 'Build the home page.']]]],
            ['text' => 'Done.'],
        ], $build]);
        self::boot($site, $config);
        $session = self::pending()->site('acme-site')->open();
        $session->send('Build the site.', 'user-7');
        $examples = Examples::promptSection($session->record()->examples());

        return $texts + ['site' => self::describe($site->requests[0], $examples), 'site_page' => self::describe($site->textRequests[0], $examples)];
    }

    private static function boot(ScriptedProvider $provider, array $config): void
    {
        charlotteApp(['charlotte.autonomy' => 'full', 'charlotte.critique.model' => 'critic-model', ...$config], $provider);
    }

    private static function pending(): \Charlotte\PendingCharlotteSession
    {
        return Charlotte::for(User::create(['name' => 'Ada']))->tenant('acme')->brief(Brief::fromArray(briefArray()));
    }

    private static function describe(Request $request, string $examples): array
    {
        $plain = fn (string $text): string => str_replace([Charlotte::guides()->current()->guide, $examples], ['<guide>', '<examples>'], $text);
        $tools = [];
        foreach ($request->tools() as $tool) {
            $tools[$tool->name()] = ['description' => $tool->description(), 'parameters' => $tool->parametersAsArray()];
        }

        return [
            'system' => array_map(fn ($m): string => $plain($m->content), $request->systemPrompts()),
            'tools' => json_decode(json_encode($tools, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR),
            'messages' => array_values(array_map(fn (UserMessage $m): string => $plain($m->content),
                array_filter($request->messages(), fn ($m): bool => $m instanceof UserMessage))),
        ];
    }
}
