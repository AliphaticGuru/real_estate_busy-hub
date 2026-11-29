@if (config('demo.enabled'))
    <div
        data-demo-banner
        role="status"
        class="relative z-[60] bg-amber-100 px-4 py-2 text-center text-sm font-semibold text-amber-900 dark:bg-amber-950 dark:text-amber-200"
    >
        {{ config('demo.banner') }}
    </div>
@endif
