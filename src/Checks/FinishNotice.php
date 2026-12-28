<?php

declare(strict_types=1);

namespace Charlotte\Checks;

/**
 * What an agent is told about the finish checks its host disabled, so it does
 * not add columns or a meta description nobody asked for. Every method gives
 * exactly the standard text while nothing is disabled.
 *
 * The guide and the mode prompts name every check and are shared by all
 * sessions (one guide hash, one cached prompt), so the setting never enters
 * them. It reaches the agent per session: in the text of cms_check and
 * cms_finish, and as {@see self::prompt()} after the system prompt.
 */
final class FinishNotice
{
    private const BLOCKING = ['layout_missing' => 'layout', 'link_spacing' => 'link spacing', 'responsive_layout' => 'responsive',
        'required_image_missing' => 'required image', 'meta_description' => 'meta description', 'unsupported_claim' => 'unsupported claim'];

    private const DESIGN = ['grid_orphan' => 'grid orphan', 'hero_thin' => 'thin hero', 'tap_target' => 'tap target', 'bare_list' => 'bare list'];

    /** The end of cms_finish's description: what it refuses for, less what is disabled. */
    public static function refusal(FinishOptions $options): string
    {
        $live = fn (array $names): array => array_values(array_diff_key($names, array_flip($options->disabled())));
        [$blocking, $design] = [$live(self::BLOCKING), $live(self::DESIGN)];
        $staged = 'unless the host stages them as warnings';
        $refuses = ', and refuses (not_ready, with the defects) while any ';

        return match (true) {
            $blocking !== [] => $refuses.self::join($blocking, 'or').' error remains'.($design === [] ? '' : ' ('.self::join($design, 'and').' too, '.$staged.')').'.',
            $design !== [] => $refuses.self::join($design, 'or').' error remains, '.$staged.'.',
            default => '.',
        }.self::tool($options);
    }

    /** Appended to a tool description; empty while nothing is disabled. */
    public static function tool(FinishOptions $options): string
    {
        $disabled = $options->disabled();

        return $disabled === [] ? '' : ' The host turned these finish checks off here, so they come back only as warnings marked disabled and never stop cms_finish: '
            .self::codes($disabled).'.';
    }

    /** Appended to the system prompt of this session's agents; empty while nothing is disabled. */
    public static function prompt(FinishOptions $options): string
    {
        $disabled = $options->disabled();
        if ($disabled === []) {
            return '';
        }
        $claims = in_array(FinishOptions::CLAIMS, $disabled, true);
        $optional = array_values(array_diff($disabled, [FinishOptions::CLAIMS]));
        $lines = ['## Finish checks the host turned off here'];
        if ($optional !== []) {
            $lines[] = "These checks the host turned off for this work, whatever the guide above says about them. cms_finish does not refuse for them, and\n"
                ."you need not build or change anything only to satisfy them. cms_check still reports them, as warnings marked `disabled`:\n\n"
                .implode("\n", array_map(fn (string $code): string => "- `{$code}`: ".Checks::RULES[$code], $optional));
        }
        if (in_array('layout_missing', $optional, true)) {
            $lines[] = 'cms_apply still refuses a stack or grid you write without a `layout`.';
        }
        if ($claims) {
            $lines[] = '`unsupported_claim` does not stop cms_finish here; it is reported to the person as a warning. Still use only facts the brief gives, exactly as written.';
        }
        $lines[] = 'Every other finish check still applies.';

        return implode("\n\n", $lines);
    }

    /** For the design critic's task: rules of the page's look that the host does not hold it to. Empty when there are none. */
    public static function critic(FinishOptions $options): string
    {
        $rules = array_map(fn (string $code): string => '- '.Checks::RULES[$code],
            array_values(array_diff($options->disabled(), [FinishOptions::CLAIMS, 'meta_description', 'required_image_missing'])));

        return $rules === [] ? '' : "\n\nThe host does not require the following of this page, so a page that breaks one of these rules has no defect for that alone:\n".implode("\n", $rules);
    }

    /** @param list<string> $names */
    private static function join(array $names, string $last): string
    {
        $tail = array_pop($names);

        return $names === [] ? (string) $tail : implode(', ', $names)." {$last} {$tail}";
    }

    /** @param list<string> $codes */
    private static function codes(array $codes): string
    {
        return implode(', ', array_map(fn (string $code): string => "`{$code}`", $codes));
    }
}
