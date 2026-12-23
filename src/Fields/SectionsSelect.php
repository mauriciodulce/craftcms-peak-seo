<?php

namespace MauricioDulce\PeakSeo\Fields;

use CraftCms\Cms\Field\MultiSelect;
use Override;

use function CraftCms\Cms\t;

/**
 * Selects any number of sections (Statamic's `collections` fieldtype).
 */
class SectionsSelect extends MultiSelect
{
    use ListsSections;

    #[Override]
    public static function displayName(): string
    {
        return t('Sections', category: 'craftcms-peak-seo');
    }
}
