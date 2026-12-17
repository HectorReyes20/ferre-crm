<?php

use Flux\Flux;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Configuración de Empresa')] class extends Component
{
    use WithFileUploads;

    public string $company_name = '';

    public ?string $company_ruc = null;

    /**
     * @var UploadedFile|null
     */
    public $logo = null;

    public function mount(): void
    {
        $user = Auth::user();
        $this->company_name = $user->companyDisplayName();
        $this->company_ruc = $user->company_ruc;
    }

    /**
     * @return array<string, array<int, string>>
     */
    protected function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:120'],
            'company_ruc' => ['nullable', 'string', 'max:20'],
            'logo' => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function saveCompanySettings(): void
    {
        $validated = $this->validate();

        $user = Auth::user();
        $logoPath = $user->company_logo_path;

        if ($this->logo instanceof UploadedFile) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }

            $logoPath = $this->logo->store('logos', 'public');
        }

        $user->update([
            'company_name' => trim($validated['company_name']),
            'company_ruc' => ($validated['company_ruc'] ?? '') !== '' ? trim((string) $validated['company_ruc']) : null,
            'company_logo_path' => $logoPath,
        ]);

        $this->logo = null;

        Flux::toast(variant: 'success', text: 'Datos y logo de la ferretería actualizados correctamente.');
    }

    public function removeLogo(): void
    {
        $user = Auth::user();

        if ($user->company_logo_path && Storage::disk('public')->exists($user->company_logo_path)) {
            Storage::disk('public')->delete($user->company_logo_path);
        }

        $user->update(['company_logo_path' => null]);
        $this->logo = null;

        Flux::toast(variant: 'success', text: 'Logo eliminado. Se mostrarán las iniciales por defecto.');
    }
}; ?>

<div class="mx-auto flex h-full w-full min-w-0 max-w-4xl flex-1 flex-col gap-6">
    <x-ui.page-header
        title="Configuración de Empresa"
        description="Personaliza el sistema con el nombre comercial, RUC y logotipo oficial de tu ferretería."
    />

    <div class="grid min-w-0 items-start gap-6 xl:grid-cols-12">
        <!-- Vista previa de identidad en Sidebar y Comprobantes -->
        <div class="min-w-0 xl:col-span-5">
            <div class="rounded-xl border border-zinc-200/90 bg-white p-6 shadow-2xs dark:border-zinc-800 dark:bg-zinc-900">
                <h2 class="text-sm font-semibold text-zinc-900 dark:text-white">Vista previa de marca</h2>
                <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                    Así se mostrará tu ferretería en la barra lateral y cabeceras del sistema.
                </p>

                <div class="mt-5 rounded-xl border border-zinc-200/80 bg-zinc-50/80 p-4 dark:border-zinc-800 dark:bg-zinc-800/50">
                    <div class="flex items-center gap-3.5">
                        @if ($logo)
                            <img
                                src="{{ $logo->temporaryUrl() }}"
                                alt="Vista previa del logo"
                                class="size-12 shrink-0 rounded-xl object-cover shadow-xs ring-1 ring-zinc-300 dark:ring-zinc-700"
                            />
                        @elseif (auth()->user()->companyLogoUrl())
                            <img
                                src="{{ auth()->user()->companyLogoUrl() }}"
                                alt="{{ auth()->user()->companyDisplayName() }}"
                                class="size-12 shrink-0 rounded-xl object-cover shadow-xs ring-1 ring-zinc-300 dark:ring-zinc-700"
                            />
                        @else
                            <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-base font-bold tracking-tight text-white shadow-xs ring-1 ring-indigo-500/30">
                                {{ auth()->user()->companyInitials() }}
                            </div>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="truncate text-base font-bold tracking-tight text-zinc-900 dark:text-white">
                                {{ filled($company_name) ? $company_name : auth()->user()->companyDisplayName() }}
                            </div>
                            <div class="mt-0.5 truncate font-mono text-xs tabular-nums text-zinc-500 dark:text-zinc-400">
                                @if (filled($company_ruc))
                                    RUC: {{ $company_ruc }}
                                @else
                                    Gestión Ferretera
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if (auth()->user()->company_logo_path)
                    <div class="mt-4">
                        <flux:button
                            type="button"
                            variant="ghost"
                            size="sm"
                            icon="trash"
                            class="w-full justify-center text-red-600 hover:bg-red-50 hover:text-red-700 dark:text-red-400 dark:hover:bg-red-950/40"
                            wire:click="removeLogo"
                            data-test="remove-company-logo-button"
                        >
                            Restaurar iniciales por defecto
                        </flux:button>
                    </div>
                @endif
            </div>
        </div>

        <!-- Formulario de Configuración de Empresa -->
        <div class="min-w-0 xl:col-span-7">
            <form wire:submit="saveCompanySettings" class="space-y-6 rounded-xl border border-zinc-200/90 bg-white p-5 shadow-2xs sm:p-6 dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-zinc-100 pb-4 dark:border-zinc-800">
                    <h2 class="text-base font-semibold text-zinc-900 dark:text-white">Datos de la Ferretería</h2>
                    <p class="mt-0.5 text-xs text-zinc-500 dark:text-zinc-400">
                        Estos datos identifican a tu negocio en todo el panel y en los comprobantes PDF.
                    </p>
                </div>

                <flux:input
                    wire:model.live="company_name"
                    label="Nombre de la Empresa / Ferretería"
                    placeholder="Ej. Ferretería Demo"
                    required
                    data-test="company-name-input"
                />

                <flux:input
                    wire:model.live="company_ruc"
                    label="RUC de la Empresa"
                    placeholder="Ej. DEMO-RUC-001"
                    maxlength="20"
                    data-test="company-ruc-input"
                />

                <div class="space-y-2">
                    <label for="company-logo-upload" class="block text-xs font-semibold tracking-tight text-zinc-700 dark:text-zinc-300">
                        Logotipo de la Empresa (PNG, JPG o WEBP - Máx. 2MB)
                    </label>

                    <div class="rounded-xl border border-dashed border-zinc-300 bg-zinc-50/60 p-4 transition-colors hover:border-indigo-400 dark:border-zinc-700 dark:bg-zinc-800/40 dark:hover:border-indigo-500">
                        <input
                            id="company-logo-upload"
                            type="file"
                            wire:model="logo"
                            accept="image/png,image/jpeg,image/webp,image/svg+xml"
                            class="block w-full text-xs text-zinc-600 file:mr-4 file:min-h-10 file:cursor-pointer file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100 dark:text-zinc-300 dark:file:bg-indigo-950/80 dark:file:text-indigo-300"
                            data-test="company-logo-input"
                        />
                        <p class="mt-2 text-[11px] text-zinc-500 dark:text-zinc-400">
                            Si no subes una imagen, el sistema mostrará automáticamente un avatar con las iniciales de tu ferretería.
                        </p>
                    </div>

                    @error('logo')
                        <p class="text-xs font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse gap-2.5 border-t border-zinc-100 pt-4 sm:flex-row sm:items-center sm:justify-end dark:border-zinc-800">
                    <flux:button type="submit" variant="primary" icon="check" class="min-h-11 w-full justify-center sm:min-h-10 sm:w-auto" data-test="save-company-settings-button">
                        Guardar configuración
                    </flux:button>
                </div>
            </form>
        </div>
    </div>
</div>
