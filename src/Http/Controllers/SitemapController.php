<?php

namespace MauricioDulce\PeakSeo\Http\Controllers;

use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Http\Response;
use MauricioDulce\PeakSeo\Support\FieldValues;
use MauricioDulce\PeakSeo\Support\Globals;
use MauricioDulce\PeakSeo\Support\Indexing;

class SitemapController
{
    /** The sitemap of the current site. */
    public function show(): Response
    {
        $seo = Globals::seo();
        abort_unless($seo->bool('useSitemap'), 404);

        $sections = $seo->values('sitemapSections');
        $isMultisite = Sites::getAllSites()->count() > 1;

        $urls = collect($sections === [] ? [] : Entry::find()->section($sections)->uri(':notempty:')->all())
            ->reject(fn (Entry $entry) => ! $entry->getUrl() || Indexing::isNoindex($entry))
            ->map(function (Entry $entry) use ($isMultisite) {
                $fields = new FieldValues($entry);

                return [
                    'loc' => $entry->getUrl(),
                    'lastmod' => $entry->dateUpdated->format('Y-m-d'),
                    'changefreq' => $fields->string('sitemapChangeFrequency') ?: 'weekly',
                    'priority' => $fields->string('sitemapPriority') ?: '0.5',
                    'alternates' => $isMultisite ? Indexing::alternates($entry) : [],
                ];
            });

        return $this->xml('sitemap', ['urls' => $urls, 'isMultisite' => $isMultisite]);
    }

    /** The sitemap index, listing the sitemap of every site. */
    public function index(): Response
    {
        abort_unless(Globals::seo()->bool('useSitemap'), 404);

        return $this->xml('sitemaps', [
            'sitemaps' => Sites::getAllSites()
                ->filter(fn ($site) => $site->getBaseUrl())
                ->map(fn ($site) => rtrim($site->getBaseUrl(), '/').'/sitemap.xml'),
        ]);
    }

    private function xml(string $view, array $data): Response
    {
        // The XML declaration can't be in the Blade view, which would compile it as PHP.
        return response('<?xml version="1.0" encoding="UTF-8"?>'."\n".view("craftcms-peak-seo::sitemap.{$view}", $data)->render())
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
