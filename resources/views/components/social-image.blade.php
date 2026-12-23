{{--
    @name Social image
    @desc The social image component.
    @param seo The SEO data of the entry.
    @param selector The id Browsershot takes the screenshot of.
    @param style The dimensions.
--}}
@props(['seo', 'selector', 'style'])

<!-- craftcms-peak-seo::components/social-image.blade.php -->
<div id="{{ $selector }}" style="{{ $style }}" class="relative p-8 flex flex-col justify-between">
    <h1 class="flex flex-col text-7xl font-bold leading-crammed text-primary">
        {{ $seo->socialTitle() }}
    </h1>
    <p class="text-xl text-neutral leading-loose max-w-[40ch]">
        {{ $seo->socialDescription() }}
    </p>
    <div class="flex justify-end space-x-4">
        @if (view()->exists('components.logo'))
            <x-dynamic-component component="logo" class="w-64 h-auto" width="200" />
        @else
            <span class="text-2xl font-bold">{{ $seo->siteName() }}</span>
        @endif
    </div>
</div>
<!-- End: craftcms-peak-seo::components/social-image.blade.php -->
