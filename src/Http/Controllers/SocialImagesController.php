<?php

namespace MauricioDulce\PeakSeo\Http\Controllers;

use CraftCms\Cms\Entry\Elements\Entry;
use Illuminate\Contracts\View\View;
use MauricioDulce\PeakSeo\Support\Globals;
use MauricioDulce\PeakSeo\Support\Seo;

/**
 * The page Browsershot takes the social images from.
 */
class SocialImagesController
{
    public function __invoke(int $id): View
    {
        abort_unless(Globals::seo()->bool('useSocialImageGeneration'), 404);

        $entry = Entry::find()->id($id)->one() ?? abort(404);

        return view('craftcms-peak-seo::social-images', ['entry' => $entry, 'seo' => new Seo($entry)]);
    }
}
