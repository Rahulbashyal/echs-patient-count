@props(['status'])

@php($meta = \App\Models\DailyReport::statusMeta($status))

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] leading-none font-semibold ring-1 ring-inset '.$meta['classes']]) }}>
    <span class="h-1.5 w-1.5 rounded-full bg-current"></span>
    {{ $meta['label'] }}
</span>
