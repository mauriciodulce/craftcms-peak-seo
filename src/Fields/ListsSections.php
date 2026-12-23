<?php

namespace MauricioDulce\PeakSeo\Fields;

use CraftCms\Cms\Section\Data\Section;
use CraftCms\Cms\Support\Facades\Sections;
use CraftCms\Cms\Ui\Ui;
use CraftCms\Cms\Ui\UiContext;
use Override;

/**
 * Options for the section fields: every section whose entries have URLs, by handle.
 *
 * They're resolved on demand, because fields are loaded before sections are.
 */
trait ListsSections
{
    /** @var list<string> Handles of the sections selected by default */
    public array $defaultSections = [];

    /** @return list<array{label: string, value: string, default: bool}> */
    #[Override]
    protected function options(): array
    {
        return Sections::getAllSections()
            ->filter(fn (Section $section) => collect($section->getSiteSettings())->contains('hasUrls', true))
            ->map(fn (Section $section) => [
                'label' => $section->name,
                'value' => $section->handle,
                'default' => in_array($section->handle, $this->defaultSections, true),
            ])
            ->values()
            ->all();
    }

    #[Override]
    public function settingsAttributes(): array
    {
        return [...array_diff(parent::settingsAttributes(), ['options', 'customOptions']), 'defaultSections'];
    }

    #[Override]
    public function settingsUi(UiContext $context = new UiContext): Ui
    {
        return Ui::make([]);
    }

    /** @return array<string, mixed> */
    #[Override]
    public function getInputSchema(): array
    {
        $this->options = $this->options();

        return parent::getInputSchema();
    }
}
