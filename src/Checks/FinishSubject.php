<?php

declare(strict_types=1);

namespace Charlotte\Checks;

use Charlotte\Sessions\SessionRecord;

/**
 * Which workspace a host is choosing finish options for: only keys the HOST
 * chose when it opened the session.
 *
 * `page` is null on a site session: there the agent creates and selects the
 * pages, so a rule keyed on one would let the agent name a page into looser
 * checks. The brief, the document and the messages are left out for the same
 * reason.
 */
final readonly class FinishSubject
{
    public function __construct(
        public string $session,
        public string $tenant,
        public ?string $page,
        public ?string $site,
    ) {}

    public static function of(SessionRecord $session): self
    {
        return new self($session->id, $session->tenant, $session->isSite() ? null : $session->page, $session->site);
    }
}
