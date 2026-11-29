<div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0 bg-slate-100">
    <div>
        {{ $logo }}
    </div>

    <div class="w-full sm:max-w-md mt-6 px-6 py-6 bg-white border border-slate-200 shadow-card overflow-hidden sm:rounded-xl">
        {{ $slot }}
    </div>
</div>
