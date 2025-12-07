<?php

namespace App\Filament\Patient\Widgets;

use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\MedicalStaff;
use Illuminate\Database\Eloquent\Builder;

class PatientCareTeam extends TableWidget
{
    protected static ?string $heading = 'My care team';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Name')->searchable(),
                Tables\Columns\TextColumn::make('position')->label('Role')->badge(),
                Tables\Columns\TextColumn::make('email'),
                Tables\Columns\TextColumn::make('phone'),
            ])
            ->paginated(false);
    }

    protected function getTableQuery(): Builder
    {
        $patientId = Auth::guard('patients')->id();

        return MedicalStaff::query()
            ->select('medical_staff.*')
            ->join('medical_staff_patient', 'medical_staff_patient.medical_staff_id', '=', 'medical_staff.id')
            ->when($patientId, fn (Builder $query) => $query->where('medical_staff_patient.patient_id', $patientId), fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->orderBy('medical_staff.name')
            ->distinct();
    }
}
