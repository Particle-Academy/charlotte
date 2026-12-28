<?php

declare(strict_types=1);

namespace Charlotte\Checks;

/**
 * OPTIONAL: the host's finish options per workspace, so one app can hold both
 * websites and in-app reports. Bind one, or register a closure with
 * `Charlotte::finishUsing()`. Return null to use config `charlotte.finish`.
 *
 * It is asked every time the options are needed (a check, a finish, a tool
 * list, a prompt), in the web request and in the queue worker alike, and
 * nothing of its answer is stored. So register it in a service provider, keep
 * it cheap, and answer from the subject alone.
 */
interface FinishOptionsSource
{
    public function for(FinishSubject $subject): ?FinishOptions;
}
