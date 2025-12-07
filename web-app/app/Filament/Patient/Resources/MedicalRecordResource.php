<?php

namespace App\Filament\Patient\Resources;

use App\Filament\Patient\Resources\MedicalRecordResource\Pages;
use App\Models\MedicalRecord;
use App\Services\CovidClassificationService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Barryvdh\DomPDF\Facade\Pdf;

class MedicalRecordResource extends Resource
{
    protected static ?string $model = MedicalRecord::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Medical Records';

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('visit_date')
                    ->label('Visit Date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('medicalStaff.name')
                    ->label('Doctor')
                    ->searchable(),
                Tables\Columns\TextColumn::make('classification_final')
                    ->label('COVID Status')
                    ->formatStateUsing(fn (int $state): string => 
                        CovidClassificationService::getClassificationIcon($state) . ' ' . 
                        CovidClassificationService::getClassificationLabel($state)
                    )
                    ->badge()
                    ->color(fn (int $state): string => CovidClassificationService::getClassificationColor($state)),
                Tables\Columns\TextColumn::make('patient_type')
                    ->label('Status')
                    ->formatStateUsing(fn (int $state): string => $state === 1 ? 'Home' : 'Hospitalized')
                    ->badge()
                    ->color(fn (int $state): string => $state === 1 ? 'success' : 'warning'),
                Tables\Columns\IconColumn::make('pneumonia')
                    ->boolean()
                    ->label('Pneumonia')
                    ->getStateUsing(fn ($record) => $record->pneumonia === 1),
            ])
            ->filters([])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('download_pdf')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function (MedicalRecord $record) {
                        $data = [
                            'clinic' => [
                                'name' => config('app.name'),
                                'address' => '123 Medical Center Dr.',
                                'phone' => '(555) 123-4567',
                            ],
                            'record' => $record,
                            'patient' => $record->patient,
                            'doctor' => $record->medicalStaff,
                            'classification' => CovidClassificationService::getClassificationLabel($record->classification_final),
                        ];

                        return response()->streamDownload(function () use ($data) {
                            echo Pdf::loadView('pdf.medical-record-pdf', $data)->output();
                        }, 'medical-record-' . $record->id . '.pdf');
                    }),
            ])
            ->recordUrl(fn (MedicalRecord $record): string => Pages\ViewMedicalRecord::getUrl([$record->id]))
            ->bulkActions([]);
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
            'index' => Pages\ListMedicalRecords::route('/'),
            'view' => Pages\ViewMedicalRecord::route('/{record}'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('patient_id', Auth::guard('patients')->id());
    }
    
    public static function canCreate(): bool
    {
        return false;
    }
}
