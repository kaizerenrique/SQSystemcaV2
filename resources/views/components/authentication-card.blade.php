<div {{ $attributes->merge(['class' => 'w-full rounded-xl border border-slate-200 bg-white p-6 shadow-card sm:p-8']) }}>
    @isset($logo)
        <div class="mb-6 flex justify-center lg:hidden">
            {{ $logo }}
        </div>
    @endisset

    {{ $slot }}
</div>
