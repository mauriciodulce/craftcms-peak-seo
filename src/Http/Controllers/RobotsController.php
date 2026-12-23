<?php

namespace MauricioDulce\PeakSeo\Http\Controllers;

use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Http\Response;
use MauricioDulce\PeakSeo\Support\Globals;

class RobotsController
{
    public function __invoke(): Response
    {
        $isMultisite = Sites::getAllSites()->count() > 1;
        $site = $isMultisite ? Sites::getPrimarySite() : Sites::getCurrentSite();

        return response()
            ->view('craftcms-peak-seo::robots.robots', [
                'robots' => Globals::seo()->string('robots') ?: "User-agent: *\nAllow: /",
                'sitemap' => rtrim((string) $site->getBaseUrl(), '/').($isMultisite ? '/sitemaps.xml' : '/sitemap.xml'),
            ])
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
