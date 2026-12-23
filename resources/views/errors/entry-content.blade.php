{{--
    @name Error: Entry content
    @desc Renders the content of the error entry.
    @param entry The entry selected in the `configuration` single.
--}}
@foreach ($entry->pageBuilder->eagerly()->all() as $block)
    @php($component = 'page-builder.' . \Illuminate\Support\Str::kebab($block->getType()->handle))
    @if (view()->exists("components.{$component}"))
        <x-dynamic-component :component="$component" :block="$block" />
    @endif
@endforeach
