<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Support\Collection;

class Indexing
{
    /**
     * Resolve noindex: entry override → section default → index.
     */
    public static function isNoindex(?Entry $entry): bool
    {
        return match ((new FieldValues($entry))->string('seoNoindex')) {
            'noindex' => true,
            'index' => false,
            default => Globals::rowForSection('sectionIndexingDefaults', $entry)?->string('defaultIndexing') === 'noindex',
        };
    }

    /**
     * The hreflang alternates of an entry: its indexable versions in the sites of the same group, itself included.
     *
     * @return Collection<int, array{hreflang: string, url: string}>
     */
    public static function alternates(Entry $entry): Collection
    {
        $groupId = $entry->getSite()->groupId;
        $primaryId = Sites::getPrimarySite()->id;

        return collect([$entry, ...$entry->getLocalizedQuery()->all()])
            ->filter(fn (Entry $version) => $version->getSite()->groupId === $groupId && $version->getUrl() && ! self::isNoindex($version))
            ->sortBy(fn (Entry $version) => $version->getSite()->sortOrder)
            ->flatMap(fn (Entry $version) => array_filter([
                ['hreflang' => $version->getSite()->getLanguage(), 'url' => $version->getUrl()],
                $version->siteId === $primaryId ? ['hreflang' => 'x-default', 'url' => $version->getUrl()] : null,
            ]))
            ->values();
    }
}
