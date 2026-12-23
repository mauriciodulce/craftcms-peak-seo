<?php

namespace MauricioDulce\PeakSeo\Fields;

use CraftCms\Cms\Field\Dropdown;
use Override;

use function CraftCms\Cms\t;

/**
 * Selects one section (Statamic's `collections` fieldtype with `max_items: 1`).
 */
class SectionSelect extends Dropdown
{
    use ListsSections;

    #[Override]
    public static function displayName(): string
    {
        return t('Section', category: 'craftcms-peak-seo');
    }
}
