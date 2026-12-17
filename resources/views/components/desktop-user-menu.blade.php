<div {{ $attributes->class(['shrink-0 border-t border-zinc-200/80 pt-3 dark:border-zinc-800']) }}>
    <flux:dropdown position="top" align="start" class="w-full">
        <flux:sidebar.profile
            :name="auth()->user()->name"
            :initials="auth()->user()->initials()"
            :circle="true"
            icon:trailing="chevrons-up-down"
            data-test="sidebar-menu-button"
        >
            <x-slot:avatar>
                <flux:avatar
                    circle
                    size="sm"
                    color="indigo"
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                />
            </x-slot:avatar>
        </flux:sidebar.profile>

        <flux:menu class="w-60">
            <div class="flex items-center gap-3 px-2 py-2 text-start text-sm">
                <flux:avatar
                    circle
                    size="sm"
                    color="indigo"
                    :name="auth()->user()->name"
                    :initials="auth()->user()->initials()"
                />
                <div class="grid flex-1 text-start text-sm leading-tight">
                    <flux:heading class="truncate font-semibold">{{ auth()->user()->name }}</flux:heading>
                    <flux:text class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</flux:text>
                </div>
            </div>
            <flux:menu.separator />
            <flux:menu.radio.group>
                <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                    {{ __('Configuración de cuenta') }}
                </flux:menu.item>
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item
                        as="button"
                        type="submit"
                        icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer"
                        data-test="logout-button"
                    >
                        {{ __('Cerrar sesión') }}
                    </flux:menu.item>
                </form>
            </flux:menu.radio.group>
        </flux:menu>
    </flux:dropdown>
</div>
