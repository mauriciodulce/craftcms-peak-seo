{{--
    @name Reset consent
    @desc Lets users reset their consent. Render it in `resources/views/components/layout/footer.blade.php`.
    @param class Optional classes for the link.
--}}
@props(['class' => 'underline hover:text-primary motion-safe:transition-colors'])

@if (\MauricioDulce\PeakSeo\Support\Trackers::hasConsentBanner())
    <!-- craftcms-peak-seo::components/reset-consent.blade.php -->
    {{-- Read out global store consent status and display a reset consent link by saving the initial state. --}}
    <span x-data x-cloak>
        <span x-show="$store.consentBanner.getConsent()">
            <a @click.prevent="$store.consentBanner.revokeConsent()" class="{{ $class }}" href="#">{{ \CraftCms\Cms\t('Manage consent', category: 'craftcms-peak-seo') }}</a>
        </span>
    </span>
    <!-- End: craftcms-peak-seo::components/reset-consent.blade.php -->
@endif
