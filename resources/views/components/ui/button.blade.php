@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'loading' => false,
    'block' => false,
])

@php
    $variants = [
        'primary' => 'bg-brand-600 text-white hover:bg-brand-700 active:bg-brand-800',
        'secondary' => 'border border-slate-300 bg-white text-slate-700 hover:bg-slate-50 active:bg-slate-100',
        'ghost' => 'text-slate-600 hover:bg-slate-100 active:bg-slate-200',
        'success' => 'bg-success-700 text-white hover:bg-success-800 active:bg-success-800',
        'danger' => 'bg-danger-600 text-white hover:bg-danger-700 active:bg-danger-700',
        'link' => 'px-0 text-brand-600 underline underline-offset-4 hover:text-brand-700',
    ];

    $sizes = [
        'sm' => 'h-9 gap-1.5 px-3 text-sm',
        'md' => 'h-10 gap-2 px-4 text-sm',
        'lg' => 'h-11 gap-2 px-5 text-base',
    ];
@endphp

<button {{ $attributes->merge([
    'type' => $type,
    'class' => 'inline-flex items-center justify-center rounded-lg font-medium transition duration-150 disabled:pointer-events-none disabled:opacity-50 '
        . ($variants[$variant] ?? $variants['primary']) . ' '
        . ($sizes[$size] ?? $sizes['md'])
        . ($block ? ' w-full' : ''),
]) }}>
    @if ($loading)
        <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" />
        </svg>
    @elseif (isset($icon))
        {{ $icon }}
    @endif

    {{ $slot }}
</button>
