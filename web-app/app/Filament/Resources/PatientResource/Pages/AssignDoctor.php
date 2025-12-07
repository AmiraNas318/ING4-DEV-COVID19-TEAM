<?php

namespace App\Filament\Resources\PatientResource\Pages;

use App\Filament\Resources\PatientResource;
use App\Models\MedicalStaff;
use App\Models\Patient;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;

class AssignDoctor extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = PatientResource::class;

    protected static string $view = 'filament.resources.patient-resource.pages.assign-doctor';

    protected static ?string $title = 'Assign Patient to Doctor';

    protected static bool $shouldRegisterNavigation = false;

    public array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('patient_id')
                    ->label('Patient')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->options(fn () => Patient::query()->orderBy('name')->pluck('name', 'id')->all()),
                Select::make('medical_staff_id')
                    ->label('Doctor')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->options(fn () => MedicalStaff::query()
                        ->where('position', 'Doctor')
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all()),
            ])
            ->statePath('data');
    }

    public function assign(): void
    {
        $data = $this->form->getState();

        $patient = Patient::find($data['patient_id'] ?? null);
        $doctor = MedicalStaff::find($data['medical_staff_id'] ?? null);

        if (! $patient || ! $doctor) {
            Notification::make()
                ->title('Selection incomplete')
                ->body('Choose both a patient and a doctor.')
                ->danger()
                ->send();

            return;
        }

        $patient->medicalStaff()->syncWithoutDetaching([$doctor->id]);

        Notification::make()
            ->title('Doctor assigned')
            ->body("{$doctor->name} now oversees {$patient->name}.")
            ->success()
            ->send();

        $this->form->fill();
    }
}
