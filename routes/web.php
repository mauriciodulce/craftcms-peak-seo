<?php

use Illuminate\Support\Facades\Route;
use MauricioDulce\PeakSeo\Http\Controllers\RobotsController;
use MauricioDulce\PeakSeo\Http\Controllers\SitemapController;
use MauricioDulce\PeakSeo\Http\Controllers\SocialImagesController;

// The Robots route for generating robots.txt
Route::get('robots.txt', RobotsController::class);

// The Sitemap Index route for listing sitemaps of all (multi)sites.
Route::get('sitemaps.xml', [SitemapController::class, 'index']);

// The Sitemap route. Craft also matches it below each site's base path (`/nl/sitemap.xml`).
Route::get('sitemap.xml', [SitemapController::class, 'show']);

// The Social Image route to generate social images.
Route::get('social-images/{id}', SocialImagesController::class)->whereNumber('id');
