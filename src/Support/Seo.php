<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sites;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Everything Peak's `snippets/_seo` works out for the <head> of a page.
 */
class Seo
{
    public readonly FieldValues $fields;

    public readonly FieldValues $globals;

    public readonly bool $noindex;

    /**
     * @param  Entry|null  $entry  The current entry, if there is one
     * @param  string|null  $title  The title of a page without an entry
     */
    public function __construct(
        public readonly ?Entry $entry = null,
        private readonly ?string $title = null,
    ) {
        $this->fields = new FieldValues($entry);
        $this->globals = Globals::seo();
        $this->noindex = Indexing::isNoindex($entry);
    }

    public function siteName(): string
    {
        return $this->globals->string('seoSiteName') ?: Sites::getCurrentSite()->getName();
    }

    public function title(): string
    {
        if ($title = $this->fields->string('seoTitle')) {
            return $title;
        }

        $parts = [$this->entry?->title ?? $this->title];

        if ($row = Globals::rowForSection('changePageTitle', $this->entry)) {
            $text = TwigSnippet::render($row->string('seoCustomText'), $this->entry);

            if ($row->string('manipulateTitle') === 'replace_title') {
                return $text;
            }

            $parts[] = $row->string('manipulateTitle') === 'collection_title' ? $this->entry->getSection()->name : $text;
        }

        $separator = $this->globals->string('titleSeparator') ?: '|';

        return implode(" {$separator} ", array_filter([...$parts, $this->siteName()], filled(...)));
    }

    public function description(): string
    {
        return self::plain($this->fields->string('seoDescription')) ?: $this->fallbackDescription();
    }

    /**
     * The fallback description for meta and og, per section.
     */
    public function fallbackDescription(): string
    {
        $row = Globals::rowForSection('sectionDefaults', $this->entry);

        return match ($row?->string('fallbackType')) {
            'field' => self::truncate((new FieldValues($this->entry))->string($row->string('fallbackFieldHandle'))),
            'custom_text' => $row->string('seoCustomText'),
            'page_builder' => self::truncate($this->firstPageBuilderText()),
            default => '',
        };
    }

    /**
     * The `text` of the first block, or else the paragraphs of the first article.
     */
    private function firstPageBuilderText(): string
    {
        $blocks = (new FieldValues($this->entry))->raw('pageBuilder')?->all() ?? [];

        if ($text = (new FieldValues($blocks[0] ?? null))->string('text')) {
            return $text;
        }

        $article = array_find($blocks, fn (Entry $block) => $block->getType()->handle === 'article');
        preg_match_all('~<p\b[^>]*>(.*?)</p>~is', (new FieldValues($article))->string('article'), $paragraphs);

        return implode(' ', $paragraphs[1]);
    }

    public function robots(): string
    {
        if (! Environment::isIndexable()) {
            return 'noindex, nofollow';
        }

        $nofollow = $this->fields->bool('seoNofollow');

        return match (true) {
            $this->noindex && $nofollow => 'noindex, nofollow',
            $nofollow => 'nofollow',
            $this->noindex => 'noindex',
            default => 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1',
        };
    }

    public function canonical(): ?string
    {
        if ($this->noindex) {
            return null;
        }

        return match ($this->fields->string('seoCanonicalType')) {
            'current' => $this->fields->element('seoCanonicalCurrent')?->getUrl(),
            'external' => $this->fields->string('seoCanonicalExternal') ?: null,
            default => $this->entry?->getUrl(),
        };
    }

    /** @return Collection<int, array{hreflang: string, url: string}> */
    public function hreflang(): Collection
    {
        $applies = $this->entry
            && Environment::isIndexable()
            && $this->globals->bool('hreflangAuto')
            && ! $this->noindex
            && in_array($this->fields->string('seoCanonicalType'), ['', 'entry'], true)
            && trim(request()->getPathInfo(), '/') === trim((string) parse_url((string) $this->entry->getUrl(), PHP_URL_PATH), '/');

        return $applies ? Indexing::alternates($this->entry) : collect();
    }

    /**
     * Knowledge graph JSON-ld.
     *
     * @param  Entry|null  $configuration  The `configuration` single (founding year)
     * @param  array<array{url: string}>  $socialMedia  The accounts of the `socialMedia` single
     */
    public function knowledgeGraph(?Entry $configuration = null, array $socialMedia = []): ?string
    {
        $home = rtrim((string) Sites::getCurrentSite()->getBaseUrl(), '/');

        return match ($this->globals->string('jsonLdType')) {
            'organization' => self::json([
                '@context' => 'https://schema.org',
                '@type' => 'Organization',
                '@id' => "{$home}/#organization",
                'name' => self::plain($this->globals->string('organizationName')),
                'alternateName' => self::plain($this->globals->string('organizationAlternateName')),
                'url' => $home,
                'foundingDate' => (new FieldValues($configuration))->string('copyrightSince'),
                'description' => self::plain($this->globals->string('organizationDescription')),
                'logo' => ($logo = $this->image($this->globals->element('organizationLogo'), 336, 336, 'letterbox')) ? [
                    '@type' => 'ImageObject',
                    'url' => $logo,
                    'width' => 336,
                    'height' => 336,
                ] : null,
                'sameAs' => array_column($socialMedia, 'url'),
            ]),
            'person' => self::json([
                '@context' => 'https://schema.org',
                '@type' => 'Person',
                '@id' => "{$home}/#".Str::slug($this->globals->string('personName')),
                'url' => $home,
                'name' => $this->globals->string('personName'),
            ]),
            'custom' => TwigSnippet::render($this->globals->string('jsonLd'), $this->entry) ?: null,
            default => null,
        };
    }

    public function schema(): ?string
    {
        return TwigSnippet::render($this->fields->string('schemaJsonld'), $this->entry) ?: null;
    }

    /**
     * Breadcrumbs JSON-ld, on every page below the homepage.
     */
    public function breadcrumbs(): ?string
    {
        if (! $this->entry?->getUrl() || $this->entry->uri === '__home__' || ! $this->globals->bool('breadcrumbs')) {
            return null;
        }

        $home = Entry::find()->uri('__home__')->siteId($this->entry->siteId)->one();
        $ancestors = $this->entry->structureId ? $this->entry->getAncestors()->all() : [];
        $trail = array_values(array_filter([$home, ...$ancestors, $this->entry], fn (?Entry $entry) => $entry?->getUrl()));

        return self::json([
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (Entry $entry, int $i) => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => self::plain((string) $entry->title),
                'item' => $entry->getUrl(),
            ], $trail, array_keys($trail)),
        ]);
    }

    /** @return array<string, string> Open Graph properties and their content */
    public function openGraph(): array
    {
        $image = $this->fields->element('ogImage') ?? $this->globals->element('ogImage');

        return array_filter([
            'og:site_name' => $this->siteName(),
            'og:type' => 'website',
            'og:locale' => str_replace('-', '_', Sites::getCurrentSite()->getLanguage()),
            'og:url' => $this->entry?->getUrl() ?? request()->url(),
            'og:title' => $this->socialTitle(),
            'og:description' => $this->socialDescription(),
            'og:image' => $this->image($image, 1200, 630, 'crop'),
        ], filled(...));
    }

    public function socialTitle(): string
    {
        return self::plain($this->fields->string('ogTitle') ?: $this->fields->string('seoTitle') ?: (string) ($this->entry?->title ?? $this->title));
    }

    public function socialDescription(): string
    {
        return self::plain($this->fields->string('ogDescription')) ?: $this->description();
    }

    private function image(?Asset $asset, int $width, int $height, string $mode): ?string
    {
        $url = $asset?->transform(['width' => $width, 'height' => $height, 'mode' => $mode])->url;

        return $url ? url($url) : null;
    }

    private static function plain(string $text): string
    {
        return Str::squish(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5));
    }

    private static function truncate(string $text): string
    {
        return Str::limit(self::plain($text), 157, '...', preserveWords: true);
    }

    private static function json(array $data): string
    {
        return json_encode(
            array_filter($data, filled(...)),
            JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR,
        );
    }
}
