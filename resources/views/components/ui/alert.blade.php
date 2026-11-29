@props([
    'variant' => 'info',
    'title' => null,
    'dismissible' => false,
])

@php
    $variants = [
        'info' => 'bg-info-50 text-info-700 ring-info-200',
        'success' => 'bg-success-50 text-success-700 ring-success-200',
        'warning' => 'bg-warning-50 text-warning-700 ring-warning-200',
        'danger' => 'bg-danger-50 text-danger-700 ring-danger-200',
        'brand' => 'bg-brand-50 text-brand-700 ring-brand-200',
    ];
@endphp

<div @if ($dismissible) x-data="{ show: true }" x-show="show" @endif
    {{ $attributes->merge([
        'role' => 'alert',
        'class' => 'flex items-start gap-3 rounded-lg p-4 text-sm ring-1 ring-inset '
            . ($variants[$variant] ?? $variants['info']),
    ]) }}>
    <div class="min-w-0 flex-1">
        @if ($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif

        <div class="{{ $title ? 'mt-1' : '' }}">
            {{ $slot }}
        </div>
    </div>

    @if ($dismissible)
        <button type="button" x-on:click="show = false"
            class="-m-1 rounded-md p-1 transition hover:bg-white/60 focus-visible:ring-2 focus-visible:ring-current"
            aria-label="Cerrar">
            <svg class="size-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
        </button>
    @endif
</div>
