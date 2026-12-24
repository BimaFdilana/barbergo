<button type="button"
        x-data
        @click="$store.theme.toggle()"
        class="inline-flex size-10 items-center justify-center rounded-xl border border-[var(--border)]
               text-[var(--text)] hover:bg-[var(--cream-50)] transition-colors duration-200"
        :aria-label="$store.theme.current === 'dark' ? 'Ganti ke mode terang' : 'Ganti ke mode gelap'"
        title="Ganti tema">
    <svg x-show="$store.theme.current !== 'dark'" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" d="M12 3v1.5M12 19.5V21M4.2 4.2l1.1 1.1M18.7 18.7l1.1 1.1M3 12h1.5M19.5 12H21M4.2 19.8l1.1-1.1M18.7 5.3l1.1-1.1"/>
        <circle cx="12" cy="12" r="4"/>
    </svg>
    <svg x-show="$store.theme.current === 'dark'" x-cloak class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.5 14.5A8.5 8.5 0 0 1 9.5 3.5a8.5 8.5 0 1 0 11 11Z"/>
    </svg>
</button>
