<?php

namespace MauricioDulce\PeakSeo\Actions;

use CraftCms\Cms\Element\Actions\ElementAction;
use CraftCms\Cms\Element\Events\ElementActionsResolving;
use CraftCms\Cms\Element\Queries\Contracts\ElementQueryInterface;
use CraftCms\Cms\Entry\Elements\Entry;
use CraftCms\Cms\Support\Facades\Sections;
use Illuminate\Support\Facades\Gate;
use MauricioDulce\PeakSeo\Jobs\GenerateSocialImagesJob;
use MauricioDulce\PeakSeo\Support\Globals;
use Override;

use function CraftCms\Cms\t;

/**
 * The "Generate Social Images" action in the entries overview.
 */
class GenerateSocialImages extends ElementAction
{
    /** Adds the action to the sections that opted in to it. */
    public static function register(ElementActionsResolving $event): void
    {
        if ($event->elementType !== Entry::class || ! str_starts_with($event->source, 'section:')) {
            return;
        }

        $section = Sections::getSectionByUid(substr($event->source, strlen('section:')));

        if ($section && in_array($section->handle, self::sections(), true)) {
            $event->actions[] = self::class;
        }
    }

    #[Override]
    public static function displayName(): string
    {
        return t('Generate Social Images', category: 'craftcms-peak-seo');
    }

    #[Override]
    public function performAction(ElementQueryInterface $query): bool
    {
        $entries = collect($query->all())->filter(fn (Entry $entry) => in_array($entry->getSection()?->handle, self::sections(), true)
            && $entry->getStatus() === Entry::STATUS_LIVE
            && Gate::check('save', $entry));

        $entries->each(fn (Entry $entry) => GenerateSocialImagesJob::dispatch($entry->id, $entry->siteId)
            ->onQueue(config('craftcms-peak-seo.social_image.queue_name')));

        $driver = config('queue.connections.'.config('queue.default').'.driver');

        $this->setMessage(t($driver === 'sync'
            ? '{count, plural, =1{Generated one social image.} other{Generated # social images.}}'
            : '{count, plural, =1{Generating one social image in the background.} other{Generating # social images in the background.}}',
            ['count' => $entries->count()],
            category: 'craftcms-peak-seo',
        ));

        return true;
    }

    /** @return list<string> */
    private static function sections(): array
    {
        $seo = Globals::seo();

        return $seo->bool('useSocialImageGeneration') ? $seo->values('socialImagesSections') : [];
    }
}
