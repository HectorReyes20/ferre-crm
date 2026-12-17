<x-layouts::app.sidebar :title="$title ?? null">
    <flux:main class="min-w-0 w-full max-w-full px-4 py-5 sm:px-6 sm:py-6 lg:px-8">
        <main id="main-content" tabindex="-1" class="min-w-0 w-full focus:outline-none">
            {{ $slot }}
        </main>
    </flux:main>
</x-layouts::app.sidebar>
