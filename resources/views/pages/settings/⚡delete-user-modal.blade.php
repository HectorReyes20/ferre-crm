<?php

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component {
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}; ?>

<flux:modal name="confirm-user-deletion" :show="$errors->isNotEmpty()" focusable class="max-w-lg">
    <form method="POST" wire:submit="deleteUser" class="space-y-6">
        <div>
            <flux:heading size="lg">{{ __('¿Estás seguro de que deseas eliminar tu cuenta?') }}</flux:heading>

            <flux:subheading>
                {{ __('Una vez eliminada tu cuenta, todos sus recursos y datos se borrarán permanentemente. Ingresa tu contraseña para confirmar que deseas eliminar tu cuenta de forma definitiva.') }}
            </flux:subheading>
        </div>

        <flux:input wire:model="password" :label="__('Contraseña')" type="password" viewable />

        <div class="flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
            <flux:modal.close>
                <flux:button variant="filled" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto">{{ __('Cancelar') }}</flux:button>
            </flux:modal.close>

            <flux:button variant="danger" type="submit" class="min-h-11 w-full justify-center sm:min-h-9 sm:w-auto" data-test="confirm-delete-user-button">
                {{ __('Eliminar cuenta') }}
            </flux:button>
        </div>
    </form>
</flux:modal>
