<div class="flex min-w-0 w-full items-start max-md:flex-col">
    <div class="w-full shrink-0 pb-4 md:me-8 md:w-52 lg:me-10 lg:w-56">
        <flux:navlist aria-label="{{ __('Configuración') }}">
            <flux:navlist.item :href="route('company.edit')" :current="request()->routeIs('company.edit')" wire:navigate>{{ __('Empresa y Logo') }}</flux:navlist.item>
            <flux:navlist.item :href="route('profile.edit')" :current="request()->routeIs('profile.edit')" wire:navigate>{{ __('Perfil') }}</flux:navlist.item>
            <flux:navlist.item :href="route('security.edit')" :current="request()->routeIs('security.edit')" wire:navigate>{{ __('Seguridad') }}</flux:navlist.item>
            <flux:navlist.item :href="route('appearance.edit')" :current="request()->routeIs('appearance.edit')" wire:navigate>{{ __('Apariencia') }}</flux:navlist.item>
        </flux:navlist>
    </div>

    <flux:separator class="md:hidden" />

    <div class="min-w-0 flex-1 self-stretch max-md:pt-6">
        <flux:heading>{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div class="mt-5 w-full max-w-2xl">
            {{ $slot }}
        </div>
    </div>
</div>
