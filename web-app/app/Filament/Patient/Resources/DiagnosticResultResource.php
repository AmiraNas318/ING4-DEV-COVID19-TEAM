<?php

namespace App\Filament\Patient\Resources;

use App\Filament\Patient\Resources\DiagnosticResultResource\Pages;
use App\Models\DiagnosticResult;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class DiagnosticResultResource extends Resource
{
    protected static ?string $model = DiagnosticResult::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Diagnostic Results';

    protected static ?string $pluralModelLabel = 'Diagnostic Results';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('test_type')
                    ->label('Test Type'),
                Forms\Components\DateTimePicker::make('test_date')
                    ->label('Test Date'),
                Forms\Components\TextInput::make('result')
                    ->label('Result'),
                Forms\Components\TextInput::make('lab_name')
                    ->label('Lab Name'),
                Forms\Components\Textarea::make('diagnostic_notes')
                    ->label('Notes')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('test_type')
                    ->label('Test Type')
                    ->searchable()
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'rt_pcr' => 'RT-PCR',
                        'antigen' => 'Antigen',
                        'antibody' => 'Antibody',
                        'chest_xray' => 'Chest X-Ray',
                        'ct_scan' => 'CT Scan',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('test_date')
                    ->label('Date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('result')
                    ->label('Result')
                    ->searchable()
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'positive' => 'danger',
                        'negative' => 'success',
                        'inconclusive' => 'warning',
                        'pending' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('lab_name')
                    ->label('Lab Name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('verified_at')
                    ->label('Verified At')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('download_pdf')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function (DiagnosticResult $record) {
                        $record->loadMissing(['patient', 'reportedBy']);
                        $labName = $record->lab_name ?? config('app.name');

                        $data = [
                            'clinic' => [
                                'name' => $labName,
                                'address' => '123 Medical Center Dr.',
                                'phone' => '(555) 123-4567',
                                'footer' => $labName . ' • Confidential Diagnostic Report',
                            ],
                            'report' => [
                                'report_id' => $record->id,
                                'date_issued' => $record->test_date->format('F j, Y'),
                            ],
                            'patient' => [
                                'name' => $record->patient->name,
                                'id' => $record->patient->id,
                                'dob' => $record->patient->date_of_birth?->format('M d, Y') ?? 'N/A',
                                'age' => $record->patient->date_of_birth?->age ?? 'N/A',
                                'gender' => $record->patient->gender ? ucfirst($record->patient->gender) : 'N/A',
                            ],
                            'doctor' => [
                                'name' => $record->reportedBy->name ?? 'Medical Staff',
                                'id' => $record->reportedBy->id ?? 'N/A',
                                'department' => $record->reportedBy->position ?? 'General',
                            ],
                            'test' => [
                                'name' => match ($record->test_type) {
                                    'rt_pcr' => 'RT-PCR',
                                    'antigen' => 'Antigen',
                                    'antibody' => 'Antibody',
                                    'chest_xray' => 'Chest X-Ray',
                                    'ct_scan' => 'CT Scan',
                                    default => ucfirst(str_replace('_', ' ', $record->test_type)),
                                },
                                'sample_type' => ucfirst(str_replace('_', ' ', $record->sample_type ?? 'N/A')),
                                'sample_id' => 'N/A',
                                'collected_at' => $record->test_date->format('F j, Y H:i'),
                                'analyzed_at' => $record->verified_at?->format('F j, Y H:i') ?? 'Pending',
                                'method' => 'Standard Protocol',
                            ],
                            'results' => [
                                'result' => strtoupper($record->result),
                                'ct_value' => $record->ct_value,
                                'notes' => $record->diagnostic_notes,
                            ],
                            'interpretation' => match ($record->result) {
                                'positive' => 'The test result is POSITIVE. This indicates the presence of the specific pathogen or marker tested. Please consult with your healthcare provider for further evaluation and management.',
                                'negative' => 'The test result is NEGATIVE. This indicates that the specific pathogen or marker was not detected at the time of testing. However, a negative result does not rule out infection completely.',
                                default => 'The test result is ' . strtoupper($record->result) . '. Please consult with your healthcare provider for interpretation.',
                            },
                            'recommendations' => 'Please follow the advice of your healthcare provider. If symptoms persist or worsen, seek medical attention immediately. Maintain good hygiene practices.',
                        ];

                        return response()->streamDownload(function () use ($data) {
                            echo Pdf::loadView('pdf.diagnostic-report-pdf', $data)->output();
                        }, 'diagnostic-report-' . $record->id . '.pdf');
                    }),
            ])
            ->recordUrl(fn (DiagnosticResult $record): string => Pages\ViewDiagnosticResult::getUrl([$record->id]))
            ->bulkActions([
                //
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListDiagnosticResults::route('/'),
            'view' => Pages\ViewDiagnosticResult::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['patient', 'reportedBy'])
            ->where('patient_id', Auth::guard('patients')->id());
    }
    
    public static function canCreate(): bool
    {
        return false;
    }
}
