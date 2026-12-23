<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Element\Contracts\ElementInterface;
use CraftCms\Cms\Element\Queries\Contracts\ElementQueryInterface;
use CraftCms\Cms\Field\ContentBlock;
use CraftCms\Cms\Field\Data\SingleOptionFieldData;

/**
 * Reads an element's fields by handle, whether they're in its own layout or in one
 * of its Content Blocks. Missing elements and fields read as empty.
 */
class FieldValues
{
    /** @var array<string, string|null> Field handle => handle of the Content Block it's in */
    private array $map = [];

    public function __construct(private readonly ?ElementInterface $element)
    {
        foreach ($element?->getFieldLayout()?->getCustomFields() ?? [] as $field) {
            $this->map[$field->handle] = null;

            if ($field instanceof ContentBlock) {
                foreach ($field->getFieldLayout()->getCustomFields() as $nested) {
                    $this->map[$nested->handle] ??= $field->handle;
                }
            }
        }
    }

    public function raw(string $handle): mixed
    {
        if (! array_key_exists($handle, $this->map)) {
            return null;
        }

        $block = $this->map[$handle];

        return $block === null
            ? $this->element->getFieldValue($handle)
            : $this->element->getFieldValue($block)?->getFieldValue($handle);
    }

    public function string(string $handle): string
    {
        $value = $this->raw($handle);

        return trim((string) ($value instanceof SingleOptionFieldData ? $value->value : $value));
    }

    public function bool(string $handle): bool
    {
        return (bool) $this->raw($handle);
    }

    /** The first related element of a relation field. */
    public function element(string $handle): ?ElementInterface
    {
        $value = $this->raw($handle);

        return $value instanceof ElementQueryInterface ? $value->one() : $value?->first();
    }

    /** @return list<self> The entries of a Matrix field */
    public function rows(string $handle): array
    {
        return array_map(fn (ElementInterface $row) => new self($row), array_values($this->raw($handle)?->all() ?? []));
    }

    /** @return list<string> The values of a multi-select field */
    public function values(string $handle): array
    {
        return array_values(array_map(fn ($option) => (string) $option->value, iterator_to_array($this->raw($handle) ?? [])));
    }

    /** @return list<string> The rows of a one-column table field */
    public function services(string $handle): array
    {
        return array_values(array_filter(array_map(fn (array $row) => trim((string) ($row['service'] ?? '')), $this->raw($handle) ?: [])));
    }
}
