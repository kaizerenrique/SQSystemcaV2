@props([
    'label' => null,
    'hint' => null,
    'error' => null,
    'id' => null,
    'rows' => 3,
])

@php
    $model = $attributes->wire('model')->value();
    $id = $id ?? $attributes->get('id') ?? ($model ? str_replace(['.', '[', ']'], '-', $model) : null);
    $hasError = filled($error);

    $base = 'mt-1 block w-full rounded-lg border bg-white px-3 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-500';
    $state = $hasError
        ? 'border-danger-400 focus:border-danger-500 focus:ring-danger-500'
        : 'border-slate-300 focus:border-brand-600 focus:ring-brand-600';
@endphp

<div>
    @if ($label)
        <label @if ($id) for="{{ $id }}" @endif class="block text-sm font-medium text-slate-700">
            {{ $label }}@if ($attributes->has('required'))<span class="text-danger-600"> *</span>@endif
        </label>
    @endif

    <textarea rows="{{ $rows }}" @if ($id && ! $attributes->has('id')) id="{{ $id }}" @endif
        {{ $attributes->merge(['class' => $base . ' ' . $state]) }}>{{ $slot }}</textarea>

    @if ($hasError)
        <p class="mt-1 text-sm text-danger-600">{{ $error }}</p>
    @elseif ($hint)
        <p class="mt-1 text-sm text-slate-500">{{ $hint }}</p>
    @endif
</div>
