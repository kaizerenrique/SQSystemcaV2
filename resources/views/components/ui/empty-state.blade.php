@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge([
    'class' => 'rounded-xl border border-dashed border-slate-300 bg-white p-10 text-center',
]) }}>
    @isset($icon)
        <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-500">
            {{ $icon }}
        </div>
    @endisset

    <h3 class="text-base font-semibold text-slate-900">{{ $title }}</h3>

    @if ($description)
        <p class="mx-auto mt-1 max-w-md text-sm text-slate-500">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-5 flex flex-wrap justify-center gap-2">
            {{ $action }}
        </div>
    @endisset
</div>
