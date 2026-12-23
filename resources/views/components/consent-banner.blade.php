{{--
    @name Consent banner
    @desc The consent banner component pushed to the `seo_body` stack by `craftcms-peak-seo::snippets/seo.blade.php`.
    @param entry The current entry, if there is one.
--}}
@use('MauricioDulce\PeakSeo\Support\FieldValues')
@use('MauricioDulce\PeakSeo\Support\Globals')
@php
    $globals = Globals::seo();
    $revokeBefore = $globals->raw('consentRevokeBefore');
    $t = fn (string $message) => \CraftCms\Cms\t($message, category: 'craftcms-peak-seo');

    $notice = new FieldValues($configuration ?? null);
    $cookieNoticeType = $notice->string('cookieNoticeType');
    $cookieNotice = match ($cookieNoticeType) {
        'entry' => $notice->element('cookieNoticeEntry')?->getUrl(),
        'pdf' => $notice->element('cookieNoticeAsset')?->getUrl(),
        default => null,
    };
@endphp

<!-- craftcms-peak-seo::components/consent-banner.blade.php -->
<div
    x-data="consentBanner"
    x-show="!$store.consentBanner.getConsent()"
    x-transition
    @class([
        'fixed z-50 inset-x-[1rem] bottom-[1rem] md:bottom-[2rem] max-h-[calc(100vh-2rem)] md:max-h-[calc(100vh-4rem)] md:w-[23rem] flex flex-col stack-2 p-6 bg-white border border-neutral/10 rounded-lg shadow-xl overflow-auto overscroll-contain',
        'md:right-auto md:left-[2rem]' => $globals->string('displayStyle') !== 'right',
        'md:left-auto md:right-[2rem]' => $globals->string('displayStyle') === 'right',
    ])
    x-cloak
>
    <h2 class="text-base font-bold">{{ $t('Consent') }}</h2>
    <p class="text-sm text-neutral">
        {{ $t('This site uses third party services that need your consent.') }}
        @if ($cookieNotice)
            <a class="underline rounded hover:text-primary" href="{{ $cookieNotice }}" @if ($cookieNoticeType === 'pdf') target="_blank" @endif>{{ $t('Learn more') }}</a>
        @endif
    </p>

    <div class="stack-space-4 flex flex-col gap-3">
        <template x-for="type in $store.consentBanner.getConsentTypes()">
            <div class="stack-1">
                <label class="inline-flex">
                    <template x-if="type.disabled">
                        <input class="mt-1 mr-2 w-4 h-4 shrink-0 rounded border-neutral text-primary focus:border-primary opacity-50" type="checkbox" :name="type.handle" checked disabled>
                    </template>

                    <template x-if="!type.disabled">
                        <input class="mt-1 mr-2 w-4 h-4 shrink-0 rounded border-neutral text-primary focus:border-primary" type="checkbox" :name="type.handle" x-model="type.value">
                    </template>

                    <span class="flex flex-col gap-0.5">
                        <span class="font-bold text-sm" x-html="type.title"></span>
                        <span class="text-xs" x-html="type.explanation"></span>
                    </span>
                </label>

                <template x-if="type.services">
                    <div x-data="{ expanded: false }" class="stack-1 ml-6 text-xs">
                        <button @click="expanded = !expanded" class="inline underline text-primary">{{ $t('More information') }}</button>
                        <ul x-show="expanded" x-collapse class="list-disc list-inside">
                            <template x-for="service in type.services">
                                <li x-text="service"></li>
                            </template>
                        </ul>
                    </div>
                </template>
            </div>
        </template>
    </div>

    <div class="stack-space-4 flex gap-1.5">
        <button @click="$store.consentBanner.acceptAll()" type="button" class="flex-auto px-1 py-2 rounded text-xs font-bold bg-primary text-white outline-primary">
            {{ $t('Accept all') }}
        </button>

        <button @click="$store.consentBanner.saveConsent()" type="button" class="flex-auto px-1 py-2 rounded text-xs font-bold bg-neutral/10 text-neutral">
            {{ $t('Accept selected') }}
        </button>

        <button @click="$store.consentBanner.rejectAll()" type="button" class="flex-auto px-1 py-2 rounded text-xs font-bold bg-neutral/10 text-neutral">
            {{ $t('Reject all') }}
        </button>
    </div>

    @include('craftcms-peak-seo::snippets.consent-types')

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.store('consentBanner', {
                data: Alpine.$persist(consentData).as('consentBanner{{ ucfirst($currentSite->handle) }}'),
                acceptAll() {
                    this.data.types.forEach((type) => type.value = true)
                    this.saveConsent()
                },
                accept(handle) {
                    this.data.types.filter((type) => {
                        return type['handle'] === handle
                    }).forEach((type) => type.value = true)
                    this.saveConsent()
                },
                getConsent() {
                    return this.data.consent
                },
                getConsentAPIValues() {
                    return this.data.types.filter((type) => {
                        return type['consent_api'] === true
                    }).reduce((acc, type) => {
                        acc[type.consent_api_handle] = type.value ? 'granted' : 'denied';
                        return acc;
                    }, {});
                },
                getCustomScripts() {
                    return this.data.types.filter((type) => type.hasOwnProperty('script_fragments') && type.value);
                },
                getConsentDate() {
                    return this.data.date
                },
                getConsentTypes() {
                    return this.data.types
                },
                getConsentValue(handle) {
                    return this.data.types.filter((type) => {
                        return type['handle'] === handle
                    })[0]['value']
                },
                invalidate() {
                    this.data = consentData
                },
                rejectAll() {
                    this.data.types.forEach((type) => type.value = false)
                    this.saveConsent()
                },
                revokeConsent() {
                    this.data.consent = false
                    this.data.date = null
                },
                saveConsent() {
                    this.data.consent = true
                    this.data.date = Math.floor(Date.now() / 1000)
                },
                useConsentAPI()  {
                    return this.data.consent_api
                },
                useCustomScripts()  {
                    return this.data.custom_scripts
                },
                useEmbeds()  {
                    return this.data.embeds
                }
            })

            Alpine.data('consentBanner', () => {
                return {
                    data: Alpine.store('consentBanner').data,
                    init() {
                        if ({{ $revokeBefore ? 'true' : 'false' }} && Alpine.store('consentBanner').getConsentDate() < {{ $revokeBefore?->getTimestamp() ?? 0 }}) {
                            Alpine.store('consentBanner').invalidate()
                        }
                        if (Alpine.store('consentBanner').useConsentAPI() && Alpine.store('consentBanner').getConsent()) {
                            gtag('consent', 'update', Alpine.store('consentBanner').getConsentAPIValues())
                        }
                        if (Alpine.store('consentBanner').useConsentAPI()) {
                            this.$watch('data.consent', value => value && gtag('consent', 'update', Alpine.store('consentBanner').getConsentAPIValues()))
                        }
                        if (Alpine.store('consentBanner').useCustomScripts() && Alpine.store('consentBanner').getConsent()) {
                            this.runCustomScripts()
                        }
                        if (Alpine.store('consentBanner').useCustomScripts()) {
                            this.$watch('data.consent', value => value ? this.runCustomScripts() : this.removeCustomScripts())
                        }
                    },
                    runCustomScripts() {
                        Alpine.store('consentBanner')
                            .getCustomScripts()
                            .flatMap(script => script.script_fragments)
                            .forEach(script => {
                                const tag = document.createElement('script')
                                script.type === 'script_tag'
                                    ? tag.src = script.source
                                    : tag.text = script.inline_script
                                tag.defer = script.defer
                                tag.async = script.async
                                script.attributes.forEach(attribute => tag.setAttribute(attribute.key, attribute.value))
                                document.head.appendChild(tag)
                                this.$el.addEventListener(`remove-custom-scripts-${script.category}`, () => tag.remove(), {once: true})
                            })
                    },
                    removeCustomScripts() {
                        Alpine.store('consentBanner')
                            .getCustomScripts()
                            .forEach(script => this.$dispatch(`remove-custom-scripts-${script.handle}`))
                    }
                }
            })
        })
    </script>
</div>
<!-- End: craftcms-peak-seo::components/consent-banner.blade.php -->
