<?php

namespace MauricioDulce\PeakSeo\Handlers;

use CraftCms\Cms\Entry\Elements\Entry;
use Illuminate\Support\Facades\View;
use MauricioDulce\PeakSeo\Support\FieldValues;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders an error page with the content of the entry selected in the `configuration` single.
 */
abstract class ErrorPage
{
    public static function handle404AsEntry(): void
    {
        static::handleErrorPageAsEntry(Response::HTTP_NOT_FOUND, 'errors.404');
    }

    public static function handleErrorPageAsEntry(int $code, array|string $views): void
    {
        View::composer($views, static function (\Illuminate\View\View $view) use ($code) {
            $configuration = Entry::find()->section('configuration')->one();

            $view->with('entry', (new FieldValues($configuration))->element("error{$code}Entry"));
        });
    }
}
