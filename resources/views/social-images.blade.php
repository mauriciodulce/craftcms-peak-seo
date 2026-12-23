{{--
    @name Social Images
    @desc The template for generating Social Images. By default it includes the size for the OG protocol.
--}}
<!-- craftcms-peak-seo::social-images.blade.php -->
<!doctype html>
<html class="h-full">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="robots" content="noindex">
        <title>Social Images - {{ $entry->title }}</title>
        @vite('resources/css/app.css')
        <style>
            .phpdebugbar { display: none !important; }
        </style>
    </head>

    <body class="py-8 flex flex-col items-center space-y-8">
        {{-- The OG template. --}}
        <div>
            <h2 class="mb-4 text-xs text-neutral font-bold uppercase tracking-widest">OG</h2>
            <x-craftcms-peak-seo::social-image :seo="$seo" selector="og" style="width: 1200px; height: 630px" />
        </div>

        {{-- Repeat for future OG sizes. RIP Twitter. --}}
    </body>
</html>
<!-- End: craftcms-peak-seo::social-images.blade.php -->
