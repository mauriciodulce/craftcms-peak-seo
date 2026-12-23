<?php

namespace MauricioDulce\PeakSeo\Support;

use CraftCms\Cms\Entry\Elements\Entry;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

use function CraftCms\Cms\t;

/**
 * Trackers and the consent banner.
 */
class Trackers
{
    public static function usesGoogle(): bool
    {
        return in_array(Globals::seo()->string('trackerType'), ['gtag', 'gtm', 'sgtm'], true);
    }

    public static function hasConsentBanner(): bool
    {
        return Environment::hasTrackers() && Globals::seo()->bool('useConsentBanner');
    }

    /** Whether third party embeds have to wait for consent. */
    public static function gatesEmbeds(): bool
    {
        return self::hasConsentBanner() && Globals::seo()->bool('embeds');
    }

    /** The custom scripts as tags, for when there's no consent banner to inject them. */
    public static function scriptTags(?Entry $entry): HtmlString
    {
        $tags = [];

        foreach (Globals::seo()->rows('trackerScripts') as $script) {
            foreach ($script->rows('scriptFragments') as $fragment) {
                $attributes = collect(self::attributes($fragment))
                    ->map(fn (array $attribute) => $attribute['key'].($attribute['value'] === true ? '' : '="'.e($attribute['value']).'"'));

                if ($fragment->string('fragmentType') === 'inline_script') {
                    $tags[] = '<script'.$attributes->map(fn ($attribute) => " {$attribute}")->implode('').'>'.self::inlineScript($fragment, $entry).'</script>';

                    continue;
                }

                $tags[] = '<script '.collect([
                    $fragment->bool('scriptAsync') ? 'async' : null,
                    $fragment->bool('scriptDefer') ? 'defer' : null,
                    'src="'.e($fragment->string('scriptSource')).'"',
                ])->filter()->merge($attributes)->implode(' ').'></script>';
            }
        }

        return new HtmlString(implode("\n", $tags));
    }

    /**
     * The consent banner's initial state: Peak's `snippets/_consent_types`.
     *
     * @return array<string, mixed>
     */
    public static function consentData(?Entry $entry): array
    {
        $seo = Globals::seo();
        $type = $seo->string('trackerType') ?: 'none';
        $types = [[
            'value' => true,
            'handle' => 'functionalCookies',
            'title' => self::t('Functional'),
            'explanation' => self::t("First party cookies needed for the website to function. These can't be turned off."),
            'disabled' => true,
        ]];

        if (self::usesGoogle()) {
            $types[] = self::googleType('analytics_storage', 'Analytics', 'Storage (like third party cookies) used for analytics.', ['Google Analytics', ...$seo->services('analyticsStorageServices')]);
        }

        if (in_array($type, ['gtm', 'sgtm'], true)) {
            $types[] = self::googleType('ad_storage', 'Ads & tracking', 'Storage (like third party cookies) used for advertisement.', ['Google Tag Manager', ...$seo->services('adStorageServices')]);
            $types[] = self::googleType('ad_user_data', 'User data', 'Send user data related to advertising to Google.', ['Google Tag Manager', ...$seo->services('adUserDataServices')]);
            $types[] = self::googleType('ad_personalization', 'Ad personalization', 'Get personalized advertising.', ['Google Tag Manager', ...$seo->services('adPersonalizationServices')]);
        }

        if ($type === 'scripts') {
            foreach ($seo->rows('trackerScripts') as $i => $script) {
                $handle = 'customScript'.($i + 1);

                $types[] = array_filter([
                    'value' => false,
                    'handle' => $handle,
                    'title' => e($script->string('scriptCategory')),
                    'explanation' => e($script->string('scriptExplainer')),
                    'services' => $script->services('scriptServices'),
                    'script_fragments' => array_map(fn (FieldValues $fragment) => [
                        'category' => $handle,
                        'type' => $fragment->string('fragmentType'),
                        'defer' => $fragment->bool('scriptDefer'),
                        'async' => $fragment->bool('scriptAsync'),
                        'attributes' => self::attributes($fragment),
                        'source' => $fragment->string('scriptSource'),
                        'inline_script' => self::inlineScript($fragment, $entry),
                    ], $script->rows('scriptFragments')),
                ], fn (mixed $value) => $value !== []);
            }
        }

        if ($seo->bool('embeds')) {
            $types[] = array_filter([
                'value' => false,
                'handle' => 'embeds',
                'title' => self::t('Embeds'),
                'explanation' => self::t('Third party cookies used for embeds that can possibly track you.'),
                'services' => $seo->services('embedServices'),
            ], fn (mixed $value) => $value !== []);
        }

        return [
            'consent' => $type === 'none' && $seo->bool('hideByDefault'),
            'date' => null,
            'consent_api' => self::usesGoogle(),
            'custom_scripts' => $type === 'scripts',
            'types' => $types,
        ];
    }

    /** @param list<string> $services */
    private static function googleType(string $apiHandle, string $title, string $explanation, array $services): array
    {
        return [
            'value' => false,
            'handle' => Str::camel($apiHandle),
            'title' => self::t($title),
            'explanation' => self::t($explanation),
            'consent_api' => true,
            'consent_api_handle' => $apiHandle,
            'services' => $services,
        ];
    }

    /** @return list<array{key: string, value: string|true}> */
    private static function attributes(FieldValues $fragment): array
    {
        return collect($fragment->raw('scriptAttributes') ?: [])
            ->map(fn (array $row) => ['key' => Str::slug((string) ($row['attribute'] ?? '')), 'value' => filled($row['value'] ?? null) ? (string) $row['value'] : true])
            ->filter(fn (array $attribute) => $attribute['key'] !== '')
            ->values()
            ->all();
    }

    private static function inlineScript(FieldValues $fragment, ?Entry $entry): string
    {
        $script = trim(TwigSnippet::render($fragment->string('inlineScript'), $entry));

        return Str::of($script)->chopStart('<script>')->chopEnd('</script>')->trim()->toString();
    }

    /** The banner prints titles and explanations as HTML. */
    private static function t(string $message): string
    {
        return e(t($message, category: 'craftcms-peak-seo'));
    }
}
