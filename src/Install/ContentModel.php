<?php

namespace MauricioDulce\PeakSeo\Install;

use CraftCms\Cms\Asset\Data\Volume;
use CraftCms\Cms\Asset\Volumes;
use CraftCms\Cms\Element\Conditions\ElementCondition;
use CraftCms\Cms\Entry\Conditions\EntryCondition;
use CraftCms\Cms\Entry\Data\EntryType;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Entry\EntryTypes;
use CraftCms\Cms\Field\Assets;
use CraftCms\Cms\Field\ButtonGroup;
use CraftCms\Cms\Field\Conditions\LightswitchFieldConditionRule;
use CraftCms\Cms\Field\Conditions\OptionsFieldConditionRule;
use CraftCms\Cms\Field\ContentBlock;
use CraftCms\Cms\Field\Date;
use CraftCms\Cms\Field\Dropdown;
use CraftCms\Cms\Field\Elements\ContentBlock as ContentBlockElement;
use CraftCms\Cms\Field\Entries;
use CraftCms\Cms\Field\Fields;
use CraftCms\Cms\Field\Lightswitch;
use CraftCms\Cms\Field\Matrix;
use CraftCms\Cms\Field\PlainText;
use CraftCms\Cms\Field\Table;
use CraftCms\Cms\FieldLayout\LayoutElements\CustomField;
use CraftCms\Cms\Section\Data\Section;
use CraftCms\Cms\Section\Data\SectionSiteSettings;
use CraftCms\Cms\Section\Enums\SectionType;
use CraftCms\Cms\Section\Sections;
use CraftCms\Cms\Site\Sites;
use Illuminate\Support\Str;
use MauricioDulce\PeakSeo\Fields\SectionSelect;
use MauricioDulce\PeakSeo\Fields\SectionsSelect;
use RuntimeException;

/**
 * Peak SEO's fieldsets as Craft fields. Each Peak section is a Content Block,
 * grids and replicators are Matrix fields, and the globals are singles.
 */
class ContentModel
{
    private const VOLUME = 'socialImages';

    private const SINGLES = ['seo', 'redirects'];

    private const ENTRY_TYPES = [
        'seo', 'redirects', 'seoPageTitle', 'seoDescriptionDefault', 'seoIndexingDefault',
        'seoScript', 'seoScriptFragment', 'redirect',
    ];

    public function __construct(
        private readonly Fields $fields,
        private readonly EntryTypes $entryTypes,
        private readonly Sections $sections,
        private readonly Volumes $volumes,
        private readonly Sites $sites,
    ) {}

    public function create(): void
    {
        $this->createVolume();
        $this->createEntryFields();
        $this->createSeoGlobal();
        $this->createRedirectsGlobal();
    }

    public function delete(): void
    {
        foreach (self::SINGLES as $handle) {
            if ($section = $this->sections->getSectionByHandle($handle)) {
                $this->sections->deleteSection($section);
            }
        }

        foreach (self::ENTRY_TYPES as $handle) {
            if ($entryType = $this->entryTypes->getEntryTypeByHandle($handle)) {
                $this->entryTypes->deleteEntryType($entryType);
            }
        }

        // Containers first, so no layout is left pointing at a deleted field.
        foreach (array_reverse($this->fieldHandles()) as $handle) {
            if ($field = $this->fields->getFieldByHandle($handle)) {
                $this->fields->deleteField($field);
            }
        }

        if ($volume = $this->volumes->getVolumeByHandle(self::VOLUME)) {
            $this->volumes->deleteVolume($volume);
        }
    }

    /** @return list<string> Every field handle, in creation order */
    private function fieldHandles(): array
    {
        return [
            // Entries
            'seoTitle', 'seoDescription', 'seoBasic',
            'seoNoindex', 'seoNofollow', 'seoCanonicalType', 'seoCanonicalCurrent', 'seoCanonicalExternal', 'seoAdvanced',
            'ogTitle', 'ogDescription', 'ogImage', 'seoOpenGraph',
            'sitemapChangeFrequency', 'sitemapPriority', 'seoSitemap',
            'schemaJsonld', 'seoJsonld',
            // SEO global
            'seoSection', 'seoCustomText',
            'titleSeparator', 'seoSiteName', 'manipulateTitle', 'changePageTitle', 'seoTitles',
            'fallbackType', 'fallbackFieldHandle', 'sectionDefaults', 'seoDescriptions',
            'hreflangAuto', 'seoHreflang',
            'noindexLocal', 'noindexStaging', 'noindexProduction', 'seoEnvironments',
            'defaultIndexing', 'sectionIndexingDefaults', 'seoIndexing',
            'jsonLdType', 'organizationName', 'organizationAlternateName', 'organizationDescription',
            'organizationLogo', 'personName', 'jsonLd', 'seoKnowledgeGraph',
            'breadcrumbs', 'seoBreadcrumbs',
            'useSocialImageGeneration', 'socialImagesSections', 'useNoSandboxForSocialImageGeneration', 'seoGenerateSocialImages',
            'seoSocialDefaults',
            'useSitemap', 'sitemapSections', 'seoSitemapSettings',
            'robots', 'seoRobots',
            'trackersLocal', 'trackersStaging', 'trackersProduction', 'trackersEnvironments',
            'useGoogleSiteVerification', 'googleSiteVerification', 'trackersSiteVerifications',
            'useFathom', 'fathom', 'useMatomo', 'matomoScriptUrl', 'usePlausible', 'plausible',
            'useUmami', 'umamiWebsiteId', 'umamiScriptUrl', 'useCloudflareWebAnalytics', 'cloudflareWebAnalytics', 'trackersAnalytics',
            'fragmentType', 'scriptDefer', 'scriptAsync', 'scriptAttributes', 'scriptSource', 'inlineScript',
            'scriptCategory', 'scriptExplainer', 'scriptServices', 'scriptFragments',
            'trackerType', 'trackerScripts', 'googleAnalytics', 'anonymizeIp', 'googleTagManager', 'sgtmScript',
            'useConsentBanner', 'embeds', 'embedServices', 'hideByDefault', 'consentRevokeBefore', 'displayStyle',
            'analyticsStorageServices', 'adStorageServices', 'adUserDataServices', 'adPersonalizationServices', 'trackersConsent',
            // Redirects global
            'urlOld', 'internalUrl', 'externalUrl', 'redirectResponse', 'redirects', 'redirectsSection',
        ];
    }

    private function createVolume(): void
    {
        $volume = new Volume([
            'name' => 'Social Images',
            'handle' => self::VOLUME,
            'disk' => 'social_images',
            'hasUrls' => true,
        ]);

        $this->ensure($this->volumes->saveVolume($volume), $volume, self::VOLUME);
    }

    /** Fieldsets `seo_basic`, `seo_advanced`, `seo_open_graph`, `seo_sitemap` and `seo_jsonld`. */
    private function createEntryFields(): void
    {
        $this->text('seoTitle', 'Page title', "This entry's title, defaults to title and site name.", ['charLimit' => 70]);
        $this->text('seoDescription', 'Meta description', "This entry's meta description. Max 160 characters.", ['charLimit' => 160, 'multiline' => true]);
        $this->block('seoBasic', 'Basic', 'Basic SEO settings.', ['seoTitle', 'seoDescription']);

        $this->buttons('seoNoindex', 'Indexing', 'Instruct crawlers not to index this entry. "Inherit" uses the global indexing setting for this section. Also affects sitemap.xml inclusion.', [
            'inherit' => 'Inherit', 'index' => 'Index', 'noindex' => 'Noindex',
        ], 'inherit');
        $this->toggle('seoNofollow', 'No-follow', 'Instruct crawlers not to follow links on this page.');
        $this->buttons('seoCanonicalType', 'Canonical URL', 'Where should the canonical URL for this entry point to.', [
            'entry' => 'Current entry', 'current' => 'Current domain', 'external' => 'External domain',
        ], 'entry');
        $this->entry('seoCanonicalCurrent', 'Canonical URL (entry)', 'If this is an entry with duplicate content. Enter the original URL for this content.');
        $this->text('seoCanonicalExternal', 'Canonical URL (external)');
        $this->block('seoAdvanced', 'Advanced', 'Advanced SEO settings.', [
            ['seoNoindex', 'width' => 50],
            ['seoNofollow', 'width' => 50],
            'seoCanonicalType',
            ['seoCanonicalCurrent', 'width' => 75, 'required' => true, 'label' => 'Canonical URL', 'if' => ['seoCanonicalType' => 'current']],
            ['seoCanonicalExternal', 'required' => true, 'label' => 'Canonical URL', 'if' => ['seoCanonicalType' => 'external']],
        ]);

        $this->text('ogTitle', 'Social title', "This entry's OG title, defaults to custom SEO title and title.");
        $this->text('ogDescription', 'Social description', "This entry's OG description, defaults to meta description.", ['multiline' => true]);
        $this->image('ogImage', 'Social image', "This entry's OG image. Defaults to global site OG image. The recommended size is 1200px x 630px. The image will be focal cropped to this dimension.");
        $this->block('seoOpenGraph', 'Open Graph', 'Open Graph meta tags for social sharing.', [
            'ogTitle', 'ogDescription', ['ogImage', 'width' => 50],
        ]);

        $this->dropdown('sitemapChangeFrequency', 'Change frequency', 'How often to instruct search engines to crawl.', [
            'always' => 'Always', 'hourly' => 'Hourly', 'daily' => 'Daily', 'weekly' => 'Weekly',
            'monthly' => 'Monthly', 'yearly' => 'Yearly', 'never' => 'Never',
        ], 'weekly');
        $this->text('sitemapPriority', 'Priority', 'Valid values range from 0.0 to 1.0. This value does not affect how your pages are compared to pages on other sites, it only lets the search engines know which pages you deem most important for the crawlers. Defaults to 0.5.', ['placeholder' => '0.5']);
        $this->block('seoSitemap', 'Sitemap', 'Sitemap configuration.', [
            ['sitemapChangeFrequency', 'width' => 50], ['sitemapPriority', 'width' => 50],
        ]);

        $this->code('schemaJsonld', 'JSON-ld schema', 'Custom JSON-ld objects. You can use Twig. The snippet will be wrapped in the appropriate script tag.');
        $this->block('seoJsonld', 'JSON-ld Schema', 'Custom JSON-ld schema objects.', ['schemaJsonld']);
    }

    /** The `seo` global: tabs and sections as in Peak's `blueprints/globals/seo.yaml`. */
    private function createSeoGlobal(): void
    {
        $this->field(SectionSelect::class, 'seoSection', 'Section', 'The section these settings apply to.');
        $this->text('seoCustomText', 'Custom text');

        // Page meta
        $this->dropdown('titleSeparator', 'Separator', 'Select the character to separate the page title and site title.', [
            '|' => '|', '-' => '-', '/' => '/', '::' => '::', '>' => '>', '~' => '~', '·' => '·',
        ], '·');
        $this->text('seoSiteName', 'Website title', 'The title for the website. Defaults to the site name.');
        $this->dropdown('manipulateTitle', 'Manipulate title', 'How to manipulate the title.', [
            'collection_title' => 'Add section title', 'custom_text' => 'Add custom text', 'replace_title' => 'Replace title',
        ], 'collection_title');
        $this->entryType('seoPageTitle', 'Page title', 'yellow', [
            ['seoSection', 'width' => 50, 'required' => true, 'instructions' => 'The section you want to change the title for.'],
            ['manipulateTitle', 'width' => 50],
            ['seoCustomText', 'label' => 'Text', 'instructions' => 'The custom text. You can use Twig in here.', 'if' => ['manipulateTitle' => ['custom_text', 'replace_title']]],
        ]);
        $this->matrix('changePageTitle', 'Manipulate section title', 'Select sections where you want to add something to be part of the page title. For example: _Entry title - **Custom text** - Site title_. You can also replace the whole title using the _Replace title_ option and optionally add Twig variables.', 'seoPageTitle', 'Add section default');
        $this->block('seoTitles', 'Title', 'Website and page titles.', [
            ['titleSeparator', 'width' => 25], ['seoSiteName', 'width' => 75], 'changePageTitle',
        ]);

        $this->dropdown('fallbackType', 'Fallback', 'The fallback type.', [
            'field' => 'Custom field', 'custom_text' => 'Custom text', 'page_builder' => 'First text in page builder',
        ], 'page_builder');
        $this->text('fallbackFieldHandle', 'Field handle', 'The custom field handle.');
        $this->entryType('seoDescriptionDefault', 'Description default', 'yellow', [
            ['seoSection', 'width' => 50, 'required' => true, 'instructions' => 'The section for this fallback.'],
            ['fallbackType', 'width' => 50],
            ['fallbackFieldHandle', 'required' => true, 'if' => ['fallbackType' => 'field']],
            ['seoCustomText', 'required' => true, 'instructions' => 'The custom text. Max 160 characters.', 'if' => ['fallbackType' => 'custom_text']],
        ]);
        $this->matrix('sectionDefaults', 'Section defaults', 'Set fallback meta descriptions for each section.', 'seoDescriptionDefault', 'Add section default');
        $this->block('seoDescriptions', 'Descriptions', "Set fallback data per section to use as meta and OG descriptions when users don't fill in those fields.", ['sectionDefaults']);

        $this->toggle('hreflangAuto', 'Auto hreflang tags', 'Auto generate hreflang tags for all sites.', true);
        $this->block('seoHreflang', 'Hreflang', 'Set for which sites in your multisite a hreflang tag should be generated.', ['hreflangAuto']);

        // Indexing
        $this->toggle('noindexLocal', 'Local', default: true);
        $this->toggle('noindexStaging', 'Staging', default: true);
        $this->toggle('noindexProduction', 'Production');
        $this->block('seoEnvironments', 'Environments', 'When to noindex and nofollow by default.', [
            ['noindexLocal', 'width' => 25], ['noindexStaging', 'width' => 25], ['noindexProduction', 'width' => 25],
        ]);

        $this->buttons('defaultIndexing', 'Indexing', null, ['index' => 'Index', 'noindex' => 'Noindex'], 'index');
        $this->entryType('seoIndexingDefault', 'Indexing default', 'yellow', [
            ['seoSection', 'width' => 50, 'required' => true], ['defaultIndexing', 'width' => 50],
        ]);
        $this->matrix('sectionIndexingDefaults', 'Section defaults', null, 'seoIndexingDefault', 'Add section');
        $this->block('seoIndexing', 'Sections', 'Set default indexing behavior per section. Individual entries can override. Defaults to "Index" if not configured.', ['sectionIndexingDefaults']);

        // JSON-ld
        $this->buttons('jsonLdType', 'Type', 'The type of data to be added on each page.', [
            'none' => 'None', 'organization' => 'Organization', 'person' => 'Person', 'custom' => 'Custom',
        ], 'none');
        $this->text('organizationName', 'Organization name');
        $this->text('organizationAlternateName', 'Organization alternate name');
        $this->text('organizationDescription', 'Organization description');
        $this->image('organizationLogo', 'Organization logo', 'Minimum 112px x 112px, will be fitted into a square.', 'images');
        $this->text('personName', 'Person name');
        $this->code('jsonLd', 'JSON-LD', 'Add custom JSON-LD to be included on each page. This can include stuff like business hours and contact data. You can use Twig. The snippet will be wrapped in the appropriate script tag.');
        $organization = ['if' => ['jsonLdType' => 'organization']];
        $this->block('seoKnowledgeGraph', 'Knowledge Graph Data', 'JSON-ld Schema', [
            'jsonLdType',
            ['organizationName', 'width' => 50, 'required' => true, ...$organization],
            ['organizationAlternateName', 'width' => 50, ...$organization],
            ['organizationDescription', ...$organization],
            ['organizationLogo', 'width' => 50, ...$organization],
            ['personName', 'width' => 50, 'required' => true, 'if' => ['jsonLdType' => 'person']],
            ['jsonLd', 'required' => true, 'if' => ['jsonLdType' => 'custom']],
        ]);
        $this->toggle('breadcrumbs', 'Breadcrumbs', 'Add JSON-ld breadcrumbs to each entry. Recommended when no visual breadcrumbs are rendered to the page.');
        $this->block('seoBreadcrumbs', 'Breadcrumbs', 'JSON-ld Breadcrumbs', ['breadcrumbs']);

        // Social Sharing
        $this->toggle('useSocialImageGeneration', 'Use Social Images generation', 'Enable Social Image generation. **Important**: you need to have Puppeteer and Browsershot installed.');
        $this->field(SectionsSelect::class, 'socialImagesSections', 'Sections with Social Images', 'Chosen sections will show a _Generate Social Images_ action in the entries overview.');
        $this->toggle('useNoSandboxForSocialImageGeneration', 'Use noSandbox() for Social Images generation', 'This runs Browsershot with the [noSandbox()](https://spatie.be/docs/browsershot/v4/miscellaneous-options/disable-sandboxing) method. **Important**: Only use this if you have problems with Browsershot/Puppeteer.');
        $this->block('seoGenerateSocialImages', 'Generate Social Images', 'Automatically generate Social Images', [
            ['useSocialImageGeneration', 'width' => 50],
            ['socialImagesSections', 'width' => 50, 'if' => ['useSocialImageGeneration' => true]],
            ['useNoSandboxForSocialImageGeneration', 'if' => ['useSocialImageGeneration' => true]],
        ]);
        $this->block('seoSocialDefaults', 'Defaults', 'Default settings for Social Sharing.', [
            ['ogImage', 'width' => 50, 'instructions' => 'The default OG image. Can be overridden per entry. The recommended size is 1200px x 630px. This image will be focal cropped to this dimension.'],
        ]);

        // Sitemap
        $this->toggle('useSitemap', 'Use Sitemap', 'Enable the Peak Sitemap.', true);
        $this->field(SectionsSelect::class, 'sitemapSections', 'Sections', 'Select which sections to include in the sitemap.xml.', ['defaultSections' => ['pages']]);
        $this->block('seoSitemapSettings', 'Sitemap', 'Configure the sitemap.xml.', [
            'useSitemap', ['sitemapSections', 'width' => 50, 'if' => ['useSitemap' => true]],
        ]);

        // Robots
        $this->text('robots', 'Robots', 'Allow or block certain blockers and parts of the website. The sitemap URL will be automatically appended. View the result on: `https://yoursite.com/robots.txt`. Allows everything when empty.', [
            'multiline' => true, 'code' => true, 'placeholder' => "User-agent: *\nAllow: /", 'translationMethod' => 'none',
        ]);
        $this->block('seoRobots', 'Robots', 'Configure the robots.txt', ['robots']);

        // Trackers
        $this->toggle('trackersLocal', 'Local');
        $this->toggle('trackersStaging', 'Staging');
        $this->toggle('trackersProduction', 'Production', default: true);
        $this->block('trackersEnvironments', 'Environments', 'When to render tracker tags and the consent banner.', [
            ['trackersLocal', 'width' => 25], ['trackersStaging', 'width' => 25], ['trackersProduction', 'width' => 25],
        ]);

        $this->toggle('useGoogleSiteVerification', 'Google site verification', 'Add a google-site-verification meta tag to your head.');
        $this->text('googleSiteVerification', 'Verification key');
        $this->block('trackersSiteVerifications', 'Site verifications', 'Configure site verifications.', [
            'useGoogleSiteVerification',
            ['googleSiteVerification', 'width' => 75, 'required' => true, 'if' => ['useGoogleSiteVerification' => true]],
        ]);

        $this->createAnalyticsFields();
        $this->createConsentFields();

        $this->single('seo', 'SEO', 'magnifying-glass', [
            'Page meta' => ['seoTitles', 'seoDescriptions', 'seoHreflang'],
            'Indexing' => ['seoEnvironments', 'seoIndexing'],
            'JSON-ld' => ['seoKnowledgeGraph', 'seoBreadcrumbs'],
            'Social Sharing' => ['seoGenerateSocialImages', 'seoSocialDefaults'],
            'Sitemap' => ['seoSitemapSettings'],
            'Robots' => ['seoRobots'],
            'Trackers' => ['trackersEnvironments', 'trackersSiteVerifications', 'trackersAnalytics', 'trackersConsent'],
        ]);
    }

    /** Fieldset `globals_seo_trackers_analytics`. */
    private function createAnalyticsFields(): void
    {
        $this->toggle('useFathom', 'Fathom', 'Add Fathom tracking code to your head.');
        $this->text('fathom', 'Site ID', 'Only add the site ID.');
        $this->toggle('useMatomo', 'Matomo', 'Add the Matomo self hosted tag manager to your head.');
        $this->text('matomoScriptUrl', 'Script URL', 'The Matomo tag manager script url including the container ID.');
        $this->toggle('usePlausible', 'Plausible', 'Add Plausible tracking code to your head.');
        $this->text('plausible', 'Unique string', 'Specify the unique string for your tracking script. E.g: https://plausible.io/js/[unique_string].js');
        $this->toggle('useUmami', 'Umami', 'Add Umami tracking code to your head.');
        $this->text('umamiWebsiteId', 'Website ID', 'Only add the website ID.');
        $this->text('umamiScriptUrl', 'Script URL', 'The Umami script URL. Use https://cloud.umami.is/script.js for Umami Cloud.', ['placeholder' => 'https://cloud.umami.is/script.js']);
        $this->toggle('useCloudflareWebAnalytics', 'Cloudflare Web Analytics', 'Add Cloudflare tracking code to your head.');
        $this->text('cloudflareWebAnalytics', 'Beacon ID');

        $this->block('trackersAnalytics', 'Analytics', 'Configure various Analytics Services.', [
            'useFathom',
            ['fathom', 'width' => 50, 'required' => true, 'if' => ['useFathom' => true]],
            'useMatomo',
            ['matomoScriptUrl', 'width' => 50, 'required' => true, 'if' => ['useMatomo' => true]],
            'usePlausible',
            ['plausible', 'width' => 50, 'required' => true, 'if' => ['usePlausible' => true]],
            'useUmami',
            ['umamiWebsiteId', 'width' => 50, 'required' => true, 'if' => ['useUmami' => true]],
            ['umamiScriptUrl', 'width' => 50, 'required' => true, 'if' => ['useUmami' => true]],
            'useCloudflareWebAnalytics',
            ['cloudflareWebAnalytics', 'width' => 50, 'required' => true, 'if' => ['useCloudflareWebAnalytics' => true]],
        ]);
    }

    /** Fieldset `globals_seo_trackers_consent`. */
    private function createConsentFields(): void
    {
        $this->buttons('fragmentType', 'Type', null, ['script_tag' => 'Script tag', 'inline_script' => 'Inline script'], 'script_tag');
        $this->toggle('scriptDefer', 'Defer', 'If the script tag should be deferred.');
        $this->toggle('scriptAsync', 'Async', 'If the script tag should load asynchronous.');
        $this->table('scriptAttributes', 'Attributes', 'Add attributes and their values to the `<script>` tag.', ['attribute' => 'Attribute', 'value' => 'Value'], 'Add Attribute');
        $this->text('scriptSource', 'Source', 'The scripts tag `source` attribute. A URL.');
        $this->code('inlineScript', 'Inline script', 'The inline script tag contents (Javascript). Remove `<script>` and `</script>` tags. You can use Twig.');
        $this->entryType('seoScriptFragment', 'Script fragment', 'yellow', [
            'fragmentType',
            ['scriptDefer', 'width' => 50, 'if' => ['fragmentType' => 'script_tag']],
            ['scriptAsync', 'width' => 50, 'if' => ['fragmentType' => 'script_tag']],
            'scriptAttributes',
            ['scriptSource', 'required' => true, 'if' => ['fragmentType' => 'script_tag']],
            ['inlineScript', 'required' => true, 'if' => ['fragmentType' => 'inline_script']],
        ]);

        $this->text('scriptCategory', 'Category', 'When you use the consent banner, scripts will be grouped under this category.');
        $this->text('scriptExplainer', 'Explainer', 'Explainer for the current category when you use the consent banner.');
        $this->services('scriptServices', 'Services', 'List services used to inform the end-user.');
        $this->matrix('scriptFragments', 'Script fragments', null, 'seoScriptFragment', 'Add script fragment', ['minEntries' => 1]);
        $this->entryType('seoScript', 'Script', 'yellow', [
            ['scriptCategory', 'required' => true],
            ['scriptExplainer', 'required' => true],
            ['scriptServices', 'width' => 50],
            ['scriptFragments', 'required' => true],
        ]);

        $this->buttons('trackerType', 'Tracker type', 'The type of tracking you want added on each page.', [
            'none' => 'None', 'gtag' => 'Google Analytics', 'gtm' => 'Google Tag Manager',
            'sgtm' => 'Server-side Tag Manager', 'scripts' => 'Custom scripts',
        ], 'none');
        $this->matrix('trackerScripts', 'Scripts', null, 'seoScript', 'Add script');
        $this->text('googleAnalytics', 'Tracking ID');
        $this->toggle('anonymizeIp', "Anonymize IP's", "Even if you anonymize IP's you need consent according to the GDPR.", true);
        $this->text('googleTagManager', 'Tracking ID');
        $this->code('sgtmScript', 'sGTM Script', 'Add the contents of the `<script>` tag.');
        $this->toggle('useConsentBanner', 'Consent banner', 'Enable the consent banner. When you use `Google Analytics` or `Google Tag Manager`, make sure you load all tracking scripts via their service as in this case the banner uses the Google Consent API: https://developers.google.com/tag-manager/consent. When you use `Custom scripts`, all your scripts will be injected after consent.');
        $this->toggle('embeds', 'Embeds', "Only load in third party embedded video's from the `video` article set after consent.");
        $this->services('embedServices', 'Embed Services', 'List embed services used to inform the end-user.');
        $this->toggle('hideByDefault', 'Hide by default', 'Hide the consent banner by default.');
        $this->field(Date::class, 'consentRevokeBefore', 'Revoke consent before', 'Revoke all users consent before this date and time. Use this when you changed consent settings, added scripts or changed trackers, or when your privacy policy has changed. The consent banner will reappear.', ['showTime' => true]);
        $this->buttons('displayStyle', 'Display style', null, ['left' => 'Left', 'right' => 'Right'], 'left');

        $instructions = 'Services loaded through Google Tag Manager, listed to inform the end-user.';
        $this->services('analyticsStorageServices', 'Analytics', $instructions);
        $this->services('adStorageServices', 'Ad Storage', $instructions);
        $this->services('adUserDataServices', 'Ad User Data', $instructions);
        $this->services('adPersonalizationServices', 'Ad Personalization', $instructions);

        $banner = ['if' => ['useConsentBanner' => true]];
        $gtmServices = ['width' => 50, 'if' => ['trackerType' => 'gtm', 'useConsentBanner' => true]];
        $this->block('trackersConsent', 'Consent banner', 'Configure Google trackers and scripts and optionally inject them after consent.', [
            'trackerType',
            ['trackerScripts', 'required' => true, 'if' => ['trackerType' => 'scripts']],
            ['googleAnalytics', 'width' => 50, 'required' => true, 'if' => ['trackerType' => 'gtag']],
            ['anonymizeIp', 'width' => 50, 'if' => ['trackerType' => 'gtag']],
            ['googleTagManager', 'width' => 50, 'required' => true, 'if' => ['trackerType' => 'gtm']],
            ['sgtmScript', 'required' => true, 'if' => ['trackerType' => 'sgtm']],
            'useConsentBanner',
            ['embeds', 'width' => 50, ...$banner],
            ['embedServices', 'width' => 50, 'if' => ['useConsentBanner' => true, 'embeds' => true]],
            ['hideByDefault', 'if' => ['useConsentBanner' => true, 'embeds' => true, 'trackerType' => 'none']],
            ['consentRevokeBefore', 'width' => 75, ...$banner],
            ['displayStyle', ...$banner],
            ['analyticsStorageServices', ...$gtmServices],
            ['adStorageServices', ...$gtmServices],
            ['adUserDataServices', ...$gtmServices],
            ['adPersonalizationServices', ...$gtmServices],
        ]);
    }

    /** Fieldset `globals_redirects_redirects`. */
    private function createRedirectsGlobal(): void
    {
        $this->text('urlOld', 'Old URL', 'For example: `/my-old-url`. Make sure to remove any trailing slash. Wrap it in `#` to use a regular expression: `#^/blog/.*$#`.', ['placeholder' => '/old-url', 'translationMethod' => 'none']);
        $this->entry('internalUrl', 'Internal URL', 'Select the new URL.');
        $this->text('externalUrl', 'External URL', 'Set an external URL for vanity redirects.', ['translationMethod' => 'none']);
        $this->dropdown('redirectResponse', 'Response', 'The HTTP response code', [
            '301' => 'Permanent (301)', '302' => 'Temporary (302)',
        ], '301');
        $this->entryType('redirect', 'Redirect', 'yellow', [
            ['urlOld', 'required' => true], 'internalUrl', 'externalUrl', ['redirectResponse', 'width' => 50],
        ]);
        $this->matrix('redirects', 'Redirects', null, 'redirect', 'Add redirect');
        $this->block('redirectsSection', 'Redirects', "Redirect URL's only when a 404 error hits.", ['redirects']);
        $this->single('redirects', 'Redirects', 'diamond-turn-right', ['Main' => ['redirectsSection']]);
    }

    private function text(string $handle, string $name, ?string $instructions = null, array $settings = []): void
    {
        $this->field(PlainText::class, $handle, $name, $instructions, $settings);
    }

    private function code(string $handle, string $name, ?string $instructions = null): void
    {
        $this->text($handle, $name, $instructions, ['multiline' => true, 'code' => true, 'initialRows' => 8]);
    }

    private function toggle(string $handle, string $name, ?string $instructions = null, bool $default = false): void
    {
        $this->field(Lightswitch::class, $handle, $name, $instructions, ['default' => $default]);
    }

    private function buttons(string $handle, string $name, ?string $instructions, array $options, string $default): void
    {
        $this->field(ButtonGroup::class, $handle, $name, $instructions, ['options' => $this->options($options, $default)]);
    }

    private function dropdown(string $handle, string $name, ?string $instructions, array $options, string $default): void
    {
        $this->field(Dropdown::class, $handle, $name, $instructions, ['options' => $this->options($options, $default)]);
    }

    private function options(array $options, string $default): array
    {
        return array_map(fn (int|string $value, string $label) => [
            'label' => $label,
            'value' => (string) $value,
            'default' => (string) $value === $default,
        ], array_keys($options), $options);
    }

    private function entry(string $handle, string $name, string $instructions): void
    {
        $this->field(Entries::class, $handle, $name, $instructions, [
            'maxRelations' => 1,
            'selectionLabel' => 'Choose an entry',
            'translationMethod' => 'none',
        ]);
    }

    private function image(string $handle, string $name, string $instructions, string $volume = self::VOLUME): void
    {
        // The `images` volume belongs to the boilerplate; fall back to this plugin's own.
        $uid = ($this->volumes->getVolumeByHandle($volume) ?? $this->volumes->getVolumeByHandle(self::VOLUME))->uid;

        $this->field(Assets::class, $handle, $name, $instructions, [
            'maxRelations' => 1,
            'restrictLocation' => true,
            'restrictedLocationSource' => "volume:{$uid}",
            'restrictFiles' => true,
            'allowedKinds' => ['image'],
            'selectionLabel' => 'Add an image',
            'translationMethod' => 'none',
        ]);
    }

    private function services(string $handle, string $name, string $instructions): void
    {
        $this->table($handle, $name, $instructions, ['service' => 'Service'], 'Add service');
    }

    private function table(string $handle, string $name, string $instructions, array $columns, string $addRowLabel): void
    {
        $this->field(Table::class, $handle, $name, $instructions, [
            'addRowLabel' => $addRowLabel,
            'columns' => collect($columns)->values()->mapWithKeys(fn (string $heading, int $i) => [
                'col'.($i + 1) => ['heading' => $heading, 'handle' => array_keys($columns)[$i], 'width' => '', 'type' => 'singleline'],
            ])->all(),
            'defaults' => [],
        ]);
    }

    private function matrix(string $handle, string $name, ?string $instructions, string $entryType, string $createButtonLabel, array $settings = []): void
    {
        $this->field(Matrix::class, $handle, $name, $instructions, [
            'entryTypes' => [$this->entryTypes->getEntryTypeByHandle($entryType)->uid],
            'viewMode' => Matrix::VIEW_MODE_BLOCKS,
            'createButtonLabel' => $createButtonLabel,
            ...$settings,
        ]);
    }

    private function block(string $handle, string $name, string $instructions, array $layout): void
    {
        $this->field(ContentBlock::class, $handle, $name, $instructions, [
            'viewMode' => 'pane',
            'fieldLayout' => ['tabs' => [$this->tab('Content', $layout, ContentBlockElement::class)]],
        ]);
    }

    private function field(string $type, string $handle, string $name, ?string $instructions = null, array $settings = []): void
    {
        $field = $this->fields->createField([
            'type' => $type,
            'name' => $name,
            'handle' => $handle,
            'instructions' => $instructions,
            'translationMethod' => 'site',
            ...$settings,
        ]);

        $this->ensure($this->fields->saveField($field), $field, $handle);
    }

    private function entryType(string $handle, string $name, string $color, array $layout): EntryType
    {
        return $this->saveEntryType($handle, $name, $color, null, ['Content' => $layout]);
    }

    private function saveEntryType(string $handle, string $name, string $color, ?string $icon, array $tabs): EntryType
    {
        $entryType = new EntryType([
            'name' => $name,
            'handle' => $handle,
            'color' => $color,
            'icon' => $icon,
            'hasTitleField' => false,
            'titleFormat' => $name,
            'showSlugField' => false,
            'showStatusField' => false,
            'showPostDateField' => false,
            'showExpiryDateField' => false,
        ]);

        $layout = $this->fields->createLayout([
            'type' => Entry::class,
            'tabs' => array_map(fn (string $tab, array $fields) => $this->tab($tab, $fields, Entry::class), array_keys($tabs), $tabs),
        ]);
        $layout->uid = Str::uuid()->toString();
        $entryType->setFieldLayout($layout);

        $this->ensure($this->entryTypes->saveEntryType($entryType), $entryType, $handle);

        return $entryType;
    }

    private function single(string $handle, string $name, string $icon, array $tabs): void
    {
        $entryType = $this->saveEntryType($handle, $name, 'rose', $icon, $tabs);

        $section = new Section([
            'name' => $name,
            'handle' => $handle,
            'type' => SectionType::Single,
            'enableVersioning' => false,
        ]);
        $section->setEntryTypes([$entryType]);
        $section->setSiteSettings($this->sites->getAllSites()->mapWithKeys(fn ($site) => [
            $site->id => new SectionSiteSettings(['siteId' => $site->id, 'enabledByDefault' => true, 'hasUrls' => false]),
        ])->all());

        $this->ensure($this->sections->saveSection($section), $section, $handle);
    }

    /**
     * A field layout tab. Fields are a handle, or a handle with `width`, `required`,
     * `label`, `instructions` and `if` (every listed field has to match).
     */
    private function tab(string $name, array $fields, string $elementType): array
    {
        $uids = [];
        $elements = [];

        foreach ($fields as $config) {
            $config = (array) $config;
            $handle = $config[0];
            $uids[$handle] = Str::uuid()->toString();

            $elements[] = [
                'type' => CustomField::class,
                'uid' => $uids[$handle],
                'fieldUid' => $this->fieldUid($handle),
                'width' => $config['width'] ?? 100,
                'required' => $config['required'] ?? false,
                'label' => $config['label'] ?? null,
                'instructions' => $config['instructions'] ?? null,
                'elementCondition' => isset($config['if']) ? $this->condition($config['if'], $uids, $elementType) : null,
            ];
        }

        return ['name' => $name, 'uid' => Str::uuid()->toString(), 'elements' => $elements];
    }

    private function condition(array $rules, array $uids, string $elementType): array
    {
        return [
            'class' => $elementType === Entry::class ? EntryCondition::class : ElementCondition::class,
            'elementType' => $elementType,
            'fieldContext' => 'global',
            'forQuery' => false,
            'conditionRules' => [
                'operator' => 'and',
                'rules' => array_map(fn (string $handle, mixed $value) => [
                    'uid' => Str::uuid()->toString(),
                    'fieldUid' => $this->fieldUid($handle),
                    'layoutElementUid' => $uids[$handle],
                    ...(is_bool($value)
                        ? ['class' => LightswitchFieldConditionRule::class, 'value' => $value]
                        : ['class' => OptionsFieldConditionRule::class, 'operator' => 'in', 'values' => (array) $value]),
                ], array_keys($rules), $rules),
            ],
        ];
    }

    private function fieldUid(string $handle): string
    {
        return $this->fields->getFieldByHandle($handle)?->uid
            ?? throw new RuntimeException("Peak SEO: the field `{$handle}` doesn't exist.");
    }

    private function ensure(bool $saved, object $model, string $handle): void
    {
        if (! $saved) {
            throw new RuntimeException("Peak SEO couldn't save `{$handle}`: ".implode(' ', $model->errors()->all()));
        }
    }
}
