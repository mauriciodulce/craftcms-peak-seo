<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sites;

/**
 * The `seo` and `redirects` singles, loaded once per site and request.
 */
class Globals
{
    /** @var array<string, FieldValues> */
    private array $values = [];

    public static function seo(?int $siteId = null): FieldValues
    {
        return app(self::class)->get('seo', $siteId);
    }

    public static function redirects(): FieldValues
    {
        return app(self::class)->get('redirects');
    }

    private function get(string $section, ?int $siteId = null): FieldValues
    {
        $siteId ??= Sites::getCurrentSite()->id;

        return $this->values["{$section}-{$siteId}"] ??= new FieldValues(
            Entry::find()->section($section)->siteId($siteId)->one(),
        );
    }

    /**
     * The row for an entry's section in one of the per-section settings.
     */
    public static function rowForSection(string $handle, ?Entry $entry): ?FieldValues
    {
        $section = $entry?->getSection()?->handle;

        return $section === null ? null : array_find(
            self::seo($entry->siteId)->rows($handle),
            fn (FieldValues $row) => $row->string('seoSection') === $section,
        );
    }
}
