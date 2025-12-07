<?php

namespace App\Filament\Patient\Widgets;

use App\Models\MedicalRecord;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PatientUpcomingVisits extends TableWidget
{
    protected static ?string $heading = 'Upcoming follow-ups';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('next_follow_up')->label('Date')->date('M j, Y'),
                Tables\Columns\TextColumn::make('medicalStaff.name')->label('Clinician')->searchable(),
                Tables\Columns\TextColumn::make('covid_classification')->label('Status')->badge(),
                Tables\Columns\TextColumn::make('notes')->limit(40),
            ])
            ->paginated(false);
    }

    protected function getTableQuery(): Builder
    {
        $patientId = Auth::guard('patients')->id();

        return MedicalRecord::query()
            ->with('medicalStaff')
            ->when($patientId, fn (Builder $query) => $query->where('patient_id', $patientId), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->whereNotNull('next_follow_up')
            ->whereDate('next_follow_up', '>=', now()->toDateString())
            ->orderBy('next_follow_up')
            ->limit(5);
    }
}
