<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sites;
use CraftCms\Cms\Support\Facades\Template;
use Throwable;

/**
 * Renders the Twig that editors can use where Peak accepts Antlers. It's sandboxed, and
 * `entry` and `currentSite` are available.
 */
class TwigSnippet
{
    public static function render(string $template, ?Entry $entry): string
    {
        if (! str_contains($template, '{{') && ! str_contains($template, '{%')) {
            return $template;
        }

        try {
            return Template::renderSandboxedString($template, [
                'entry' => $entry,
                'currentSite' => Sites::getCurrentSite(),
            ]);
        } catch (Throwable $e) {
            // A typo in a CMS field shouldn't take every page down.
            report($e);

            return '';
        }
    }
}
