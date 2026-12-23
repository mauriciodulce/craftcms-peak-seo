<?php

namespace MauricioDulce\PeakSeo\Jobs;

use CraftCms\Cms\Asset\Elements\Asset;
use CraftCms\Cms\Asset\Folders;
use CraftCms\Cms\Asset\Validation\AssetRules;
use CraftCms\Cms\Asset\Volumes;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Elements;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use MauricioDulce\PeakSeo\Support\FieldValues;
use MauricioDulce\PeakSeo\Support\Globals;
use RuntimeException;
use Spatie\Browsershot\Browsershot;

/**
 * Takes a screenshot of an entry's social image page and saves it as the entry's `ogImage`.
 */
class GenerateSocialImagesJob implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $entryId,
        public readonly int $siteId,
    ) {}

    public function handle(Volumes $volumes, Folders $folders): void
    {
        $entry = Entry::find()->id($this->entryId)->siteId($this->siteId)->one();

        if (! $entry) {
            return;
        }

        if (! class_exists(Browsershot::class)) {
            throw new RuntimeException('Install spatie/browsershot and puppeteer to generate social images.');
        }

        $config = config('craftcms-peak-seo.social_image');
        [$width, $height] = array_map('intval', explode('x', $config['resolution']));
        $file = Str::slug((string) $entry->title).'-og-'.time().".{$config['format']}";
        $path = tempnam(sys_get_temp_dir(), 'og').".{$config['format']}";

        $image = $this->setupBrowsershot($entry, $config)
            ->windowSize($width, $height)
            ->select("#{$config['selector']}")
            ->waitUntilNetworkIdle();

        if ($config['format'] === 'jpg') {
            $image->setScreenshotType('jpeg', (int) $config['jpg-quality']);
        }

        $image->save($path);

        $previous = (new FieldValues($entry))->element('ogImage');
        $volume = $volumes->getVolumeByHandle('socialImages');

        $asset = new Asset;
        $asset->tempFilePath = $path;
        $asset->setFilename($file);
        $asset->newFolderId = $folders->getRootFolderByVolumeId($volume->id)->id;
        $asset->setVolumeId($volume->id);
        $asset->avoidFilenameConflicts = true;
        $asset->ruleset->useScenario(AssetRules::SCENARIO_CREATE);
        $this->save($asset);

        $openGraph = $entry->getFieldValue('seoOpenGraph');
        $openGraph->setFieldValue('ogImage', [$asset->id]);
        $entry->setFieldValue('seoOpenGraph', $openGraph);
        $this->save($entry);

        // Remove the image this one replaces.
        if ($previous) {
            Elements::deleteElement($previous);
        }
    }

    public function uniqueId(): string
    {
        return "{$this->entryId}-{$this->siteId}";
    }

    private function setupBrowsershot(Entry $entry, array $config): Browsershot
    {
        $baseUrl = rtrim((string) $entry->getSite()->getBaseUrl(), '/');
        $browsershot = Browsershot::url("{$baseUrl}/social-images/{$entry->id}");

        if (Globals::seo($entry->siteId)->bool('useNoSandboxForSocialImageGeneration')) {
            $browsershot->noSandbox();
        }

        if ($config['node_binary']) {
            $browsershot->setNodeBinary($config['node_binary']);
        }

        if ($config['npm_binary']) {
            $browsershot->setNpmBinary($config['npm_binary']);
        }

        if ($config['chrome_path']) {
            $browsershot->setChromePath($config['chrome_path']);
        }

        return $browsershot;
    }

    private function save(Asset|Entry $element): void
    {
        if (! Elements::saveElement($element)) {
            throw new RuntimeException("Couldn't save {$element->title}: ".implode(' ', $element->errors()->all()));
        }
    }
}
