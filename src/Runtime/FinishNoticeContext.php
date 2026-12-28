<?php

declare(strict_types=1);

namespace Charlotte\Runtime;

use Charlotte\Checks\FinishNotice;
use Charlotte\Guide\BuilderMode;
use Charlotte\Sessions\SessionRecord;
use Charlotte\Workspace;
use Closure;
use Prism\Harness\Context\ContextProvider;
use Prism\Harness\Sessions\Session;

/**
 * Tells a builder which finish checks its host disabled, after the system
 * prompt, on every model call of that session ({@see FinishNotice::prompt()}).
 * The text is Charlotte's own, chosen by host settings: nothing in it comes
 * from a page, a brief or a message.
 *
 * The harness asks this for every session in the app, so the mode is checked
 * before anything of the host's is built.
 */
final class FinishNoticeContext implements ContextProvider
{
    /**
     * @param  Closure(Session): ?SessionRecord  $bound  the Charlotte session a harness session is bound to, or null
     * @param  Closure(): Workspace  $workspace
     */
    public function __construct(private readonly Closure $bound, private readonly Closure $workspace) {}

    public function context(Session $session, string $prompt): string
    {
        if (! in_array($session->mode(), [BuilderMode::NAME, BuilderMode::SITE_NAME, BuilderMode::PAGE_SUB_NAME], true)) {
            return '';
        }
        $record = ($this->bound)($session);

        return $record === null ? '' : FinishNotice::prompt(($this->workspace)()->finishOptions($record));
    }
}
