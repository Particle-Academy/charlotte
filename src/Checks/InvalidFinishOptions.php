<?php

declare(strict_types=1);

namespace Charlotte\Checks;

use InvalidArgumentException;
use Prism\Harness\Contracts\HasErrorCode;

/**
 * The host's finish settings name a check that does not exist, or are the
 * wrong shape. Never ignored: a misspelt check would otherwise stay on (or a
 * misread switch turn one off) with nobody told. A queued turn that meets it
 * fails `finish_options_invalid`.
 */
final class InvalidFinishOptions extends InvalidArgumentException implements HasErrorCode
{
    public function code(): string
    {
        return 'finish_options_invalid';
    }
}
