<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MedicalRecordResource\Pages;
use App\Models\MedicalRecord;
use App\Models\MedicalStaff;
use App\Models\Patient;
use App\Services\CovidClassificationService;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;

class MedicalRecordResource extends Resource
{
    protected static ?string $model = MedicalRecord::class;
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static ?string $navigationLabel = 'Medical Records';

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
        return self::allowsMedicalStaffOnly();
    }

    public static function canEdit(Model $record): bool
    {
        return self::allowsMedicalStaffOnly();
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
        return $form->schema([
            Forms\Components\Section::make('Patient Information')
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
                        ->required()
                        ->live(),
                    Forms\Components\DateTimePicker::make('visit_date')
                        ->required()
                        ->default(now()),
                    Forms\Components\Hidden::make('medical_staff_id')
                        ->default(fn () => self::getCurrentMedicalStaff()?->getKey()),
                ])->columns(2),

            Forms\Components\Section::make('Administrative Data')
                ->schema([
                    Forms\Components\Select::make('usmer')
                        ->label('Medical Unit Type')
                        ->options([1 => 'Yes', 2 => 'No'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('medical_unit')
                        ->label('Medical Unit')
                        ->options(array_combine(range(1, 13), range(1, 13)))
                        ->default(1)
                        ->required(),
                    Forms\Components\Select::make('patient_type')
                        ->label('Patient Type')
                        ->options([1 => 'Returned Home', 2 => 'Hospitalized'])
                        ->default(1)
                        ->required()
                        ->live(),
                    Forms\Components\DatePicker::make('date_died')
                        ->label('Date of Death')
                        ->helperText('Leave empty if patient is alive'),
                ])->columns(2),

            Forms\Components\Section::make('Clinical Indicators')
                ->schema([
                    Forms\Components\Select::make('intubed')
                        ->label('Intubated')
                        ->options([1 => 'Yes', 2 => 'No', 97 => 'Not Applicable', 99 => 'Unknown'])
                        ->default(97)
                        ->required(),
                    Forms\Components\Select::make('pneumonia')
                        ->label('Pneumonia')
                        ->options([1 => 'Yes', 2 => 'No', 99 => 'Unknown'])
                        ->default(2)
                        ->required()
                        ->live(),
                    Forms\Components\TextInput::make('age')
                        ->label('Age')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(121)
                        ->default(0)
                        ->required(),
                    Forms\Components\Select::make('icu')
                        ->label('ICU Admission')
                        ->options([1 => 'Yes', 2 => 'No', 97 => 'Not Applicable', 99 => 'Unknown'])
                        ->default(97)
                        ->required()
                        ->live(),
                ])->columns(2),

            Forms\Components\Section::make('Comorbidities')
                ->schema([
                    Forms\Components\Select::make('pregnant')
                        ->label('Pregnant')
                        ->options([1 => 'Yes', 2 => 'No', 97 => 'Not Applicable', 98 => 'Ignored'])
                        ->default(97)
                        ->required(),
                    Forms\Components\Select::make('diabetes')
                        ->label('Diabetes')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('copd')
                        ->label('COPD')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('asthma')
                        ->label('Asthma')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('inmsupr')
                        ->label('Immunosuppression')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('hipertension')
                        ->label('Hypertension')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('cardiovascular')
                        ->label('Cardiovascular Disease')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('obesity')
                        ->label('Obesity')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('renal_chronic')
                        ->label('Chronic Renal Disease')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('tobacco')
                        ->label('Tobacco Use')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('other_disease')
                        ->label('Other Disease')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                ])->columns(3),

            Forms\Components\Section::make('COVID-19 Classification')
                ->schema([
                    Forms\Components\Placeholder::make('classification_preview')
                        ->label('Auto-Calculated Classification')
                        ->content(function (Get $get): HtmlString {
                            $result = self::calculateClassification($get);
                            $classification = $result['classification'];
                            $reasons = $result['reasons'];
                            $icon = CovidClassificationService::getClassificationIcon($classification);
                            $label = CovidClassificationService::getClassificationLabel($classification);
                            $color = CovidClassificationService::getClassificationColor($classification);
                            
                            $colorClass = match ($color) {
                                'danger' => 'text-red-600 bg-red-100',
                                'warning' => 'text-yellow-600 bg-yellow-100',
                                'success' => 'text-green-600 bg-green-100',
                                default => 'text-gray-600 bg-gray-100',
                            };
                            
                            $reasonsList = implode('</li><li class="text-sm text-gray-600">', $reasons);
                            
                            return new HtmlString("
                                <div class='p-4 rounded-lg {$colorClass}'>
                                    <div class='text-lg font-bold mb-2'>{$icon} {$label}</div>
                                    <ul class='list-disc list-inside'>
                                        <li class='text-sm text-gray-600'>{$reasonsList}</li>
                                    </ul>
                                </div>
                            ");
                        }),
                    Forms\Components\Select::make('classification_final')
                        ->label('Final Classification')
                        ->options(CovidClassificationService::getClassificationOptions())
                        ->required(),
                ])->columns(1),

            Forms\Components\Section::make('Clinical Notes')
                ->schema([
                    Forms\Components\Textarea::make('clinical_notes')
                        ->label('Clinical Notes')
                        ->rows(4)
                        ->columnSpanFull(),
                ])->columns(1),
        ]);
    }

    protected static function calculateClassification(Get $get): array
    {
        $service = new CovidClassificationService();
        return $service->classify($get());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('patient.name')
                    ->label('Patient')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('visit_date')
                    ->dateTime()
                    ->sortable(),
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
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->label('Pneumonia')
                    ->getStateUsing(fn ($record) => $record->pneumonia === 1),
                Tables\Columns\TextColumn::make('age')
                    ->sortable(),
                Tables\Columns\TextColumn::make('medicalStaff.name')
                    ->label('Attending Staff')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('classification_final')
                    ->label('COVID Status')
                    ->options(CovidClassificationService::getClassificationOptions()),
                Tables\Filters\SelectFilter::make('patient_type')
                    ->options([1 => 'Home', 2 => 'Hospitalized']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\ViewAction::make(),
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
            'index' => Pages\ListMedicalRecords::route('/'),
            'create' => Pages\CreateMedicalRecord::route('/create'),
            'edit' => Pages\EditMedicalRecord::route('/{record}/edit'),
        ];
    }

    /**
     * Filter medical records to only show those for patients assigned to the current medical staff
     */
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
}
