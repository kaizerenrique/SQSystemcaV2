@props(['padding' => 'p-5 sm:p-6'])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-slate-200 bg-white shadow-card']) }}>
    @isset($header)
        <div class="border-b border-slate-200 px-5 py-4 sm:px-6">
            {{ $header }}
        </div>
    @endisset

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>

    @isset($footer)
        <div class="flex items-center justify-end gap-2 border-t border-slate-200 bg-slate-50/60 px-5 py-3 sm:px-6">
            {{ $footer }}
        </div>
    @endisset
</div>
