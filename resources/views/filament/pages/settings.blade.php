<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}
        <br>
        <div class="mt-6">
            <x-filament::button
                type="submit"
                size="lg"
                icon="heroicon-o-check"
            >
                Save Settings
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
