<?php

declare(strict_types=1);

namespace Charlotte\Checks;

use Closure;

final class CallbackFinishOptionsSource implements FinishOptionsSource
{
    /** @param Closure(FinishSubject): ?FinishOptions $callback */
    public function __construct(private readonly Closure $callback) {}

    public function for(FinishSubject $subject): ?FinishOptions
    {
        $options = ($this->callback)($subject);
        if ($options !== null && ! $options instanceof FinishOptions) {
            throw new InvalidFinishOptions('Charlotte::finishUsing() must return a '.FinishOptions::class.' or null; got '.get_debug_type($options).'.');
        }

        return $options;
    }
}
