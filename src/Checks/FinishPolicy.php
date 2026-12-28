<?php

declare(strict_types=1);

namespace Charlotte\Checks;

use Charlotte\Sessions\SessionRecord;

/**
 * The finish options one session's workspace runs under: the host's own for
 * that workspace, over config `charlotte.finish`. Read when asked, never
 * stored, so every rebuilt workspace gets the host's current answer.
 */
final class FinishPolicy
{
    /** @param array<string, mixed> $config config `charlotte.finish` */
    public function __construct(private readonly array $config = [], private readonly ?FinishOptionsSource $source = null) {}

    /** @throws InvalidFinishOptions */
    public function for(SessionRecord $session): FinishOptions
    {
        $config = FinishOptions::fromConfig($this->config);

        return $this->source?->for(FinishSubject::of($session))?->over($config) ?? $config;
    }
}
