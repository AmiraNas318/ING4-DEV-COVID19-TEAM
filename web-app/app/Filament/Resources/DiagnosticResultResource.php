<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DiagnosticResultResource\Pages;
use App\Models\DiagnosticResult;
use App\Models\MedicalStaff;
use App\Models\Patient;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DiagnosticResultResource extends Resource
{
    protected static ?string $model = DiagnosticResult::class;

    protected static ?string $navigationIcon = 'heroicon-o-beaker';

    protected static ?string $navigationLabel = 'Diagnostic Results';

    protected static function isMedicalStaffPanel(): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'medical-assistant';
    }

    public static function shouldRegisterNavigation(): bool
    {
        return self::isMedicalStaffPanel();
    }

    protected static function allowsMedicalStaffOnly(): bool
    {
        return self::isMedicalStaffPanel();
    }

    public static function canViewAny(): bool
    {
        return self::allowsMedicalStaffOnly();
    }

    public static function canView(Model $record): bool
    {
        return self::allowsMedicalStaffOnly();
    }

    public static function canCreate(): bool
    {
        return self::allowsMedicalStaffOnly() && self::currentMedicalStaffIsLabTechnician();
    }

    public static function canEdit(Model $record): bool
    {
        return self::allowsMedicalStaffOnly() && self::currentMedicalStaffIsLabTechnician();
    }

    public static function canDelete(Model $record): bool
    {
        return self::allowsMedicalStaffOnly();
    }

    public static function canDeleteAny(): bool
    {
        return self::allowsMedicalStaffOnly();
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('patient_id')
                    ->label('Patient')
                    ->options(function () {
                        $medicalStaff = self::getCurrentMedicalStaff();

                        if ($medicalStaff) {
                            return $medicalStaff->patients()->pluck('name', 'patients.id')->toArray();
                        }

                        return Patient::query()->pluck('name', 'id')->toArray();
                    })
                    ->searchable()
                    ->required(),
                Forms\Components\Select::make('test_type')
                    ->options([
                        'rt_pcr' => 'RT-PCR',
                        'antigen' => 'Antigen',
                        'antibody' => 'Antibody',
                        'chest_xray' => 'Chest X-Ray',
                        'ct_scan' => 'CT Scan',
                    ])
                    ->required(),
                Forms\Components\DateTimePicker::make('test_date')
                    ->required(),
                Forms\Components\Select::make('result')
                    ->options([
                        'positive' => 'Positive',
                        'negative' => 'Negative',
                        'inconclusive' => 'Inconclusive',
                        'pending' => 'Pending',
                    ])
                    ->required(),
                Forms\Components\Select::make('sample_type')
                    ->options([
                        'nasal_swab' => 'Nasal Swab',
                        'throat_swab' => 'Throat Swab',
                        'saliva' => 'Saliva',
                        'blood' => 'Blood',
                    ]),
                Forms\Components\TextInput::make('lab_name'),
                Forms\Components\TextInput::make('ct_value')
                    ->numeric(),
                Forms\Components\Textarea::make('diagnostic_notes')
                    ->columnSpanFull(),
                Forms\Components\DateTimePicker::make('verified_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('patient.name')
                    ->label('Patient')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('test_type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'rt_pcr' => 'RT-PCR',
                        'antigen' => 'Antigen',
                        'antibody' => 'Antibody',
                        'chest_xray' => 'Chest X-Ray',
                        'ct_scan' => 'CT Scan',
                        default => ucfirst(str_replace('_', ' ', $state)),
                    })
                    ->badge(),
                Tables\Columns\TextColumn::make('result')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'positive' => 'danger',
                        'negative' => 'success',
                        'inconclusive' => 'warning',
                        'pending' => 'gray',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('test_date')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('lab_name'),
                Tables\Columns\TextColumn::make('verified_at')
                    ->dateTime()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('test_type')
                    ->options([
                        'rt_pcr' => 'RT-PCR',
                        'antigen' => 'Antigen',
                        'antibody' => 'Antibody',
                        'chest_xray' => 'Chest X-Ray',
                        'ct_scan' => 'CT Scan',
                    ]),
                Tables\Filters\SelectFilter::make('result')
                    ->options([
                        'positive' => 'Positive',
                        'negative' => 'Negative',
                        'inconclusive' => 'Inconclusive',
                        'pending' => 'Pending',
                    ]),
                Tables\Filters\Filter::make('test_date')
                    ->form([
                        Forms\Components\DatePicker::make('date_from'),
                        Forms\Components\DatePicker::make('date_until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('test_date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'],
                                fn (Builder $query, $date): Builder => $query->whereDate('test_date', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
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
            'create' => Pages\CreateDiagnosticResult::route('/create'),
            'edit' => Pages\EditDiagnosticResult::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! self::isMedicalStaffPanel()) {
            return $query->whereRaw('1 = 0');
        }

        $medicalStaff = self::getCurrentMedicalStaff();

        if ($medicalStaff) {
            $patientIds = $medicalStaff->patients()->pluck('patients.id');
            return $query->whereIn('patient_id', $patientIds);
        }

        return $query->whereRaw('1 = 0');
    }

    protected static function getCurrentMedicalStaff(): ?MedicalStaff
    {
        $user = Filament::auth()->user();

        return $user instanceof MedicalStaff ? $user : null;
    }

    protected static function currentMedicalStaffIsLabTechnician(): bool
    {
        $medicalStaff = self::getCurrentMedicalStaff();

        if (! $medicalStaff) {
            return false;
        }

        return strcasecmp((string) $medicalStaff->position, 'lab technician') === 0;
    }
}
