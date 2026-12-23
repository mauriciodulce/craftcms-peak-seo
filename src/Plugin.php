<?php

namespace MauricioDulce\PeakSeo;

use CraftCms\Cms\Element\Events\ElementActionsResolving;
use CraftCms\Cms\Plugin\Events\PluginInstalled;
use CraftCms\Cms\Plugin\Plugin as BasePlugin;
use CraftCms\Cms\ProjectConfig\ProjectConfig;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use MauricioDulce\PeakSeo\Actions\GenerateSocialImages;
use MauricioDulce\PeakSeo\Fields\SectionSelect;
use MauricioDulce\PeakSeo\Fields\SectionsSelect;
use MauricioDulce\PeakSeo\Http\Middleware\HandleRedirects;
use MauricioDulce\PeakSeo\Install\ContentModel;
use MauricioDulce\PeakSeo\Support\Globals;

/**
 * Peak SEO: Craft CMS port of studio1902/statamic-peak-seo.
 */
class Plugin extends BasePlugin
{
    /** `config/craftcms-peak-seo.php` is a regular Laravel config file, not a set of plugin setting overrides. */
    public bool $config = false;

    protected array $fieldTypes = [
        SectionSelect::class,
        SectionsSelect::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/craftcms-peak-seo.php', 'craftcms-peak-seo');
        $this->app->scoped(Globals::class);
        $this->registerDisk();
    }

    /** The disk of the social images volume, unless the site configures its own. */
    private function registerDisk(): void
    {
        config()->set('filesystems.disks.social_images', config('filesystems.disks.social_images') ?? [
            'driver' => 'local',
            'root' => public_path('social_images'),
            'url' => '/social_images',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ]);
    }

    public function boot(Router $router): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'craftcms-peak-seo');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/craftcms-peak-seo'),
        ], 'craftcms-peak-seo-views');

        $this->publishes([
            __DIR__.'/../config/craftcms-peak-seo.php' => config_path('craftcms-peak-seo.php'),
        ], 'craftcms-peak-seo-config');

        $router->pushMiddlewareToGroup('craft.web', HandleRedirects::class);

        Event::listen(ElementActionsResolving::class, GenerateSocialImages::register(...));
    }

    /**
     * Creates the content model, unless the incoming project config already has it.
     *
     * It can't be an install migration: Craft only accepts the plugin's field types once it's installed.
     */
    protected function afterInstall(): void
    {
        if (app(ProjectConfig::class)->get(ProjectConfig::PATH_PLUGINS.".{$this->handle}", true) !== null) {
            return;
        }

        Event::listen(PluginInstalled::class, function (PluginInstalled $event): void {
            if ($event->plugin === $this) {
                // `register()` hasn't run yet in the request that installs the plugin.
                $this->registerDisk();
                DB::transaction(fn () => app(ContentModel::class)->create());
            }
        });
    }

    protected function beforeUninstall(): void
    {
        if (! app(ProjectConfig::class)->isApplyingExternalChanges()) {
            app(ContentModel::class)->delete();
        }
    }
}
