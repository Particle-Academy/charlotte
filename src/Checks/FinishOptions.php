<?php

declare(strict_types=1);

namespace Charlotte\Checks;

/**
 * Which finish checks the HOST has disabled for a workspace.
 *
 * A disabled check still runs and is still reported, as a warning marked
 * `disabled: true` with a `note`; it only stops holding cms_finish back. Null
 * means "not given": the config value applies. An empty list is given, and
 * turns every check back on.
 *
 * `unsupported_claim` is not a name the list accepts. It stops a page from
 * stating a price, count, percentage or date the brief never gave, so
 * switching it off takes its own, plainly named option.
 */
final readonly class FinishOptions
{
    public const CLAIMS = 'unsupported_claim';

    /** Checks a person with a disability relies on: their disabled warning says so. */
    public const ACCESSIBILITY = [
        'link_spacing' => 'links or buttons with no space between them are hard to tell apart and to tap one at a time.',
        'tap_target' => 'a link or button under 44 px tall is hard to tap, above all for people with limited dexterity.',
    ];

    /** @var list<string>|null */
    public ?array $disabledGates;

    /**
     * @param  list<string>|null  $disabledGates  names from {@see self::names()}; null: use config `charlotte.finish.disabled_gates`
     * @param  bool|null  $allowUnsupportedClaims  null: use config `charlotte.finish.allow_unsupported_claims`
     *
     * @throws InvalidFinishOptions
     */
    public function __construct(?array $disabledGates = null, public ?bool $allowUnsupportedClaims = null)
    {
        $this->disabledGates = $disabledGates === null ? null : self::validated($disabledGates);
    }

    /** @param array<string, mixed> $finish config `charlotte.finish` */
    public static function fromConfig(array $finish): self
    {
        $gates = $finish['disabled_gates'] ?? [];
        $claims = $finish['allow_unsupported_claims'] ?? false;
        if (! is_array($gates)) {
            throw new InvalidFinishOptions('charlotte.finish.disabled_gates must be a list of check names; got '.get_debug_type($gates).'.');
        }
        if (! is_bool($claims)) {
            throw new InvalidFinishOptions('charlotte.finish.allow_unsupported_claims must be true or false; got '.get_debug_type($claims).'.');
        }

        return new self($gates, $claims);
    }

    /** @return list<string> the names the list accepts */
    public static function names(): array
    {
        return array_values(array_diff(Checks::FINISH_GATES, [self::CLAIMS]));
    }

    /** These options, with whatever they do not give taken from $base. */
    public function over(self $base): self
    {
        return new self($this->disabledGates ?? $base->disabledGates, $this->allowUnsupportedClaims ?? $base->allowUnsupportedClaims);
    }

    /** @return list<string> every check code that does not hold cms_finish back, in {@see Checks::FINISH_GATES} order */
    public function disabled(): array
    {
        $codes = [...($this->disabledGates ?? []), ...($this->allowUnsupportedClaims === true ? [self::CLAIMS] : [])];

        return array_values(array_filter(Checks::FINISH_GATES, fn (string $code): bool => in_array($code, $codes, true)));
    }

    /**
     * Turn what a disabled check found into a warning that says so. One check
     * carries one mark: `disabled` replaces `staged`. What was only ever a
     * warning (an unsupported quote) held nothing back, so it is left alone.
     *
     * @param  list<array<string, mixed>>  $defects
     * @return list<array<string, mixed>>
     */
    public function mark(array $defects): array
    {
        $disabled = $this->disabled();

        return $disabled === [] ? $defects : array_map(function (array $d) use ($disabled): array {
            if (! in_array($d['code'], $disabled, true) || ($d['severity'] !== 'error' && ($d['staged'] ?? false) !== true)) {
                return $d;
            }
            unset($d['staged']);

            return array_replace($d, ['severity' => 'warning', 'disabled' => true, 'note' => self::note($d['code'])]);
        }, $defects);
    }

    /**
     * The findings of disabled checks among already marked defects: what the
     * host is handed beside a finished draft.
     *
     * @return list<array<string, mixed>>
     */
    public static function findings(array $defects): array
    {
        return array_values(array_filter($defects, fn (array $d): bool => ($d['disabled'] ?? false) === true));
    }

    private static function note(string $code): string
    {
        return match (true) {
            $code === self::CLAIMS => 'This check was disabled by the host, so it does not stop cms_finish. The brief does not support this claim: use the brief\'s own value or remove it. A person must check it before the page is published.',
            isset(self::ACCESSIBILITY[$code]) => 'This check was disabled by the host, so it does not stop cms_finish. It protects accessibility: '.self::ACCESSIBILITY[$code],
            default => 'This check was disabled by the host, so it does not stop cms_finish and the page need not be changed for it.',
        };
    }

    /** @return list<string> */
    private static function validated(array $gates): array
    {
        $valid = 'Valid names: '.implode(', ', self::names()).'.';
        if (! array_is_list($gates)) {
            throw new InvalidFinishOptions('The disabled finish checks must be a plain list of names. '.$valid);
        }
        foreach ($gates as $gate) {
            if (! is_string($gate)) {
                throw new InvalidFinishOptions('A disabled finish check must be a name; got '.get_debug_type($gate).'. '.$valid);
            }
            if ($gate === self::CLAIMS) {
                throw new InvalidFinishOptions('unsupported_claim cannot be disabled in this list: it stops the agent from finishing a page with a price, count, percentage or date '
                    .'the brief does not give. To accept that, set its own option: config charlotte.finish.allow_unsupported_claims, or allowUnsupportedClaims on FinishOptions.');
            }
            if (! in_array($gate, self::names(), true)) {
                throw new InvalidFinishOptions("There is no finish check named \"{$gate}\". {$valid}");
            }
        }

        return array_values(array_unique($gates));
    }
}
