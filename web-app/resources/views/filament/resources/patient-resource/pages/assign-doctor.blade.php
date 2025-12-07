{{-- filepath: /home/brahim/covid/resources/views/filament/resources/patient-resource/pages/assign-doctor.blade.php --}}
<x-filament::page>
    {{-- ...existing layout... --}}
    <div class="space-y-4">
        {{ $this->form }}

        <x-filament::button type="button" wire:click="assign">
            Assign Doctor
        </x-filament::button>
    </div>
    {{-- ...existing layout... --}}
</x-filament::page>