<?php

namespace App\Filament\Patient\Widgets;

use App\Models\DiagnosticResult;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PatientDiagnosticsHistory extends TableWidget
{
    protected static ?string $heading = 'Recent diagnostics';

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                Tables\Columns\TextColumn::make('test_date')->label('Date')->dateTime('M j, Y H:i'),
                Tables\Columns\TextColumn::make('test_type')->label('Test')->badge(),
                Tables\Columns\TextColumn::make('result')->label('Result')->badge(),
                Tables\Columns\TextColumn::make('reported_by_name')->label('Reported by'),
            ])
            ->paginated(false);
    }

    protected function getTableQuery(): Builder
    {
        $patientId = Auth::guard('patients')->id();

        return DiagnosticResult::query()
            ->leftJoin('medical_staff', 'medical_staff.id', '=', 'diagnostic_result.reported_by')
            ->when(
                $patientId,
                fn (Builder $query) => $query->where('diagnostic_result.patient_id', $patientId),
                fn (Builder $query) => $query->whereRaw('1 = 0')
            )
            ->orderByDesc('diagnostic_result.test_date')
            ->limit(5)
            ->select([
                'diagnostic_result.id',
                'diagnostic_result.test_date',
                'diagnostic_result.test_type',
                'diagnostic_result.result',
                'medical_staff.name as reported_by_name',
            ]);
    }
}
