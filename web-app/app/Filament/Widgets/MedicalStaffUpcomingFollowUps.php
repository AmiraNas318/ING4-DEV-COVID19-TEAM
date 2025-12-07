<?php

namespace App\Filament\Widgets;

use App\Models\MedicalRecord;
use App\Services\CovidClassificationService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class MedicalStaffUpcomingFollowUps extends TableWidget
{
    protected static ?string $heading = 'Recent COVID Cases';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('patient.name')->label('Patient')->searchable(),
                Tables\Columns\TextColumn::make('visit_date')->label('Visit Date')->date('M j, Y'),
                Tables\Columns\TextColumn::make('classification_final')
                    ->label('Status')
                    ->formatStateUsing(fn (int $state): string => 
                        CovidClassificationService::getClassificationIcon($state) . ' ' . 
                        CovidClassificationService::getClassificationLabel($state)
                    )
                    ->badge()
                    ->color(fn (int $state): string => CovidClassificationService::getClassificationColor($state)),
                Tables\Columns\IconColumn::make('pneumonia')
                    ->boolean()
                    ->label('Pneumonia')
                    ->getStateUsing(fn ($record) => $record->pneumonia === 1),
            ])
            ->paginated(false);
    }

    protected function getTableQuery(): Builder
    {
        $staffId = Auth::guard('medical_staff')->id();

        $assignedPatientIds = $staffId
            ? \DB::table('medical_staff_patient')
                ->where('medical_staff_id', $staffId)
                ->pluck('patient_id')
            : collect();

        return MedicalRecord::query()
            ->with('patient')
            ->when(
                $assignedPatientIds->isNotEmpty(),
                fn (Builder $query) => $query->whereIn('patient_id', $assignedPatientIds),
                fn (Builder $query) => $query->whereRaw('1 = 0')
            )
            ->where('classification_final', CovidClassificationService::HAS_COVID)
            ->orderBy('visit_date', 'desc')
            ->limit(6);
    }
}
