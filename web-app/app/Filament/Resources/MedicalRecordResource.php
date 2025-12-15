<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MedicalRecordResource\Pages;
use App\Models\MedicalRecord;
use App\Models\MedicalStaff;
use App\Models\MLAuditLog;
use App\Models\Patient;
use App\Services\CovidClassificationService;
use App\Services\MLPredictionService;
use App\Services\RuleEngineService;
use App\Services\ImagePredictionService;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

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
                        ->live()
                        ->afterStateUpdated(function (?int $state, Set $set) {
                            self::prefillAdministrativeFields($state, $set);
                        }),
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
                        ->required()
                        ->dehydrated(true)
                        ->disabled(fn (Get $get): bool => filled($get('patient_id'))),
                    Forms\Components\Select::make('medical_unit')
                        ->label('Medical Unit')
                        ->options(array_combine(range(1, 13), range(1, 13)))
                        ->default(1)
                        ->required()
                        ->dehydrated(true)
                        ->disabled(fn (Get $get): bool => filled($get('patient_id'))),
                    Forms\Components\Select::make('sex')
                        ->label('Sex')
                        ->options([
                            1 => 'Female',
                            2 => 'Male',
                        ])
                        ->default(1)
                        ->required()
                        ->live()
                        ->afterStateHydrated(function (?int $state, Set $set) {
                            self::enforcePregnancyConstraint($state, $set);
                        })
                        ->afterStateUpdated(function (?int $state, Set $set) {
                            self::enforcePregnancyConstraint($state, $set);
                        })
                        ->dehydrated(true)
                        ->disabled(fn (Get $get): bool => filled($get('patient_id'))),
                    Forms\Components\Select::make('patient_type')
                        ->label('Patient Type')
                        ->options([1 => 'Returned Home', 2 => 'Hospitalized'])
                        ->default(1)
                        ->required()
                        ->live()
                        ->dehydrated(true)
                        ->disabled(fn (Get $get): bool => filled($get('patient_id'))),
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
                        ->required()
                        ->dehydrated(true)
                        ->disabled(fn (Get $get): bool => (int) ($get('sex') ?? 0) === 2),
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
                    Forms\Components\Select::make('contact_other_covid')
                        ->label('Contact with Another COVID Case')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                    Forms\Components\Select::make('other_disease')
                        ->label('Other Disease')
                        ->options([1 => 'Yes', 2 => 'No', 98 => 'Unknown'])
                        ->default(2)
                        ->required(),
                ])->columns(3),

            Forms\Components\Section::make('COVID-19 Classification with AI Support')
                ->schema([
                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('ai_direct_support')
                                    ->label('🤖 NEED DIRECT AI-SUPPORT')
                                    ->color('primary')
                                    ->size('lg')
                                    ->requiresConfirmation()
                                    ->modalHeading('Request AI Classification')
                                    ->modalDescription('The AI will analyze the patient data and provide a classification recommendation.')
                                    ->modalSubmitActionLabel('Request AI Support')
                                    ->action(function (Get $get, Set $set, Forms\Components\Actions\Action $action) {
                                        self::handleDirectAISupport($get, $set, $action);
                                    }),
                                Forms\Components\Actions\Action::make('rule_based_ai')
                                    ->label('📋 RULE-BASED AI SUPPORT')
                                    ->color('warning')
                                    ->size('lg')
                                    ->requiresConfirmation()
                                    ->modalHeading('Rule-Based AI Support')
                                    ->modalDescription('Evaluate rules first, then request AI support if needed.')
                                    ->modalSubmitActionLabel('Evaluate Rules')
                                    ->action(function (Get $get, Set $set, Forms\Components\Actions\Action $action) {
                                        self::handleRuleBasedAI($get, $set, $action);
                                    }),
                            ])->fullWidth(),
                        ]),

                    Forms\Components\Placeholder::make('ai_result_panel')
                        ->label('')
                        ->content(fn (Get $get): HtmlString => self::renderAIResultPanel($get))
                        ->visible(fn (Get $get): bool => $get('_ai_prediction') !== null),

                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('accept_ai')
                                    ->label('✅ Accept AI Recommendation')
                                    ->color('success')
                                    ->visible(fn (Get $get): bool => $get('_ai_prediction') !== null)
                                    ->action(function (Get $get, Set $set) {
                                        $rawPrediction = (int) ($get('_ai_prediction') ?? 0);
                                        $classification = CovidClassificationService::mapModelPrediction($rawPrediction);

                                        $set('clasiffcation_final', $classification);
                                        $set('_ai_accepted', true);
                                        $set('_decision_source', 'ML_ACCEPTED');
                                        
                                        Notification::make()
                                            ->success()
                                            ->title('AI Recommendation Accepted')
                                            ->send();
                                    }),
                                Forms\Components\Actions\Action::make('override_ai')
                                    ->label('✋ Override AI Decision')
                                    ->color('danger')
                                    ->visible(fn (Get $get): bool => $get('_ai_prediction') !== null)
                                    ->action(function (Get $get, Set $set) {
                                        $set('_ai_accepted', null);
                                        $set('_decision_source', 'HUMAN_OVERRIDE');
                                        $set('_override_reason', null);

                                        Notification::make()
                                            ->warning()
                                            ->title('Manual Override Enabled')
                                            ->body('Select the final COVID status from the dropdown.')
                                            ->send();
                                    }),
                            ])->fullWidth(),
                            ])
                            ->visible(fn (Get $get): bool => $get('_ai_prediction') !== null),

                    Forms\Components\Select::make('clasiffcation_final')
                        ->label('Final COVID-19 Classification')
                        ->options(CovidClassificationService::getClassificationOptions())
                        ->required()
                        ->disabled(fn (Get $get): bool =>
                            !empty($get('_ai_accepted')) || !empty($get('_rule_accepted'))
                        ),

                    Forms\Components\Hidden::make('_ai_prediction'),
                    Forms\Components\Hidden::make('_ai_confidence'),
                    Forms\Components\Hidden::make('_ai_request'),
                    Forms\Components\Hidden::make('_ai_response'),
                    Forms\Components\Hidden::make('_ai_accepted'),
                    Forms\Components\Hidden::make('_decision_source'),
                    Forms\Components\Hidden::make('_override_reason'),
                    Forms\Components\Hidden::make('_triggered_by_rule'),
                    Forms\Components\Hidden::make('_rule_decision'),
                    Forms\Components\Hidden::make('_rule_suggested_classification'),
                    Forms\Components\Hidden::make('_rule_message'),
                    Forms\Components\Hidden::make('_rule_accepted'),

                    Forms\Components\Hidden::make('_image_prediction'),
                    Forms\Components\Hidden::make('_image_confidence'),
                    Forms\Components\Hidden::make('_image_raw_response'),
                    Forms\Components\Hidden::make('_image_error'),

                    Forms\Components\Placeholder::make('rule_result_panel')
                        ->label('')
                        ->content(fn (Get $get): HtmlString => self::renderRuleResultPanel($get))
                        ->visible(fn (Get $get): bool => !empty($get('_triggered_by_rule'))),

                    Forms\Components\Grid::make(2)
                        ->schema([
                            Forms\Components\Actions::make([
                                Forms\Components\Actions\Action::make('accept_rule')
                                    ->label('✅ Keep Rule Decision')
                                    ->color('success')
                                    ->visible(fn (Get $get): bool =>
                                        !empty($get('_triggered_by_rule')) &&
                                        $get('_rule_decision') === 'AUTO_CLASSIFY' &&
                                        !empty($get('_rule_suggested_classification'))
                                    )
                                    ->action(function (Get $get, Set $set) {
                                        $suggested = $get('_rule_suggested_classification');

                                        if ($get('_rule_decision') === 'AUTO_CLASSIFY' && $suggested !== null) {
                                            $set('clasiffcation_final', $suggested);
                                        }

                                        $set('_rule_accepted', true);
                                        $set('_decision_source', $get('_decision_source') ?: 'RULE_ACCEPTED');

                                        Notification::make()
                                            ->success()
                                            ->title('Rule Decision Kept')
                                            ->body('The rule-based classification has been kept as final.')
                                            ->send();
                                    }),
                                Forms\Components\Actions\Action::make('override_rule')
                                    ->label('✋ Override Rule Decision')
                                    ->color('danger')
                                    ->visible(fn (Get $get): bool =>
                                        !empty($get('_triggered_by_rule')) &&
                                        $get('_rule_decision') === 'AUTO_CLASSIFY'
                                    )
                                    ->action(function (Get $get, Set $set) {
                                        $set('_rule_accepted', null);
                                        if (in_array($get('_decision_source'), ['RULE_ENGINE_AUTO', 'RULE_ACCEPTED'], true)) {
                                            $set('_decision_source', 'HUMAN_OVERRIDE');
                                        }

                                        Notification::make()
                                            ->warning()
                                            ->title('Manual Override Enabled for Rule Decision')
                                            ->body('Select the final COVID status from the dropdown.')
                                            ->send();
                                    }),
                            ])->fullWidth(),
                        ])
                        ->visible(fn (Get $get): bool =>
                            !empty($get('_triggered_by_rule')) &&
                            $get('_rule_decision') === 'AUTO_CLASSIFY'
                        ),

                    Forms\Components\Placeholder::make('raw_ai_response')
                        ->label('🔍 Raw AI Response (Debug)')
                        ->content(fn (Get $get): HtmlString => new HtmlString(
                            '<details class="mt-2">
                                <summary class="cursor-pointer text-sm text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">Click to view raw JSON</summary>
                                <pre class="mt-2 p-4 bg-gray-50 text-gray-800 border border-gray-200 rounded text-xs overflow-auto dark:bg-gray-900 dark:text-gray-100 dark:border-gray-700">
                                    ' .
                            htmlspecialchars(json_encode(json_decode($get('_ai_response') ?? '{}'), JSON_PRETTY_PRINT)) .
                            '
                                </pre>
                            </details>'
                        ))
                        ->visible(fn (Get $get): bool => !empty($get('_ai_response'))),
                ])->columns(1),

            Forms\Components\Section::make('Imaging AI Support')
                ->schema([
                    Forms\Components\TextInput::make('image_url')
                        ->label('Image URL for AI Analysis')
                        ->placeholder('https://example.com/path/to/xray.jpg')
                        ->helperText('Paste a direct link to the medical image (X-ray / scan) to be analyzed by AI.')
                        ->url()
                        ->maxLength(2048),

                    Forms\Components\Actions::make([
                        Forms\Components\Actions\Action::make('analyze_image_ai')
                            ->label('🩻 Analyze Image with AI')
                            ->color('primary')
                            ->requiresConfirmation()
                            ->modalHeading('Analyze Medical Image with AI')
                            ->modalDescription('The AI image model (ResNet18) will analyze the image at the provided URL and suggest a classification.')
                            ->modalSubmitActionLabel('Run Image Analysis')
                            ->action(function (Get $get, Set $set, Forms\Components\Actions\Action $action) {
                                self::handleImageAISupport($get, $set, $action);
                            }),
                    ])->fullWidth(),

                    Forms\Components\Placeholder::make('image_ai_result_panel')
                        ->label('')
                        ->content(fn (Get $get): HtmlString => self::renderImageAIResultPanel($get))
                        ->visible(fn (Get $get): bool =>
                            // show when prediction is set (including 0), or when error/raw exist
                            ($get('_image_prediction') !== null)
                            || !empty($get('_image_error'))
                            || !empty($get('_image_raw_response'))
                        ),

                    // New: Raw JSON viewer for image AI response
                    Forms\Components\Placeholder::make('raw_image_ai_response')
                        ->label('🔍 Raw Image AI Response (Debug)')
                        ->content(fn (Get $get): HtmlString => new HtmlString(
                            '<details class="mt-2">
                                <summary class="cursor-pointer text-sm text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">Click to view raw JSON</summary>
                                <pre class="mt-2 p-4 bg-gray-50 text-gray-800 border border-gray-200 rounded text-xs overflow-auto dark:bg-gray-900 dark:text-gray-100 dark:border-gray-700">'
                                . htmlspecialchars(json_encode(json_decode($get('_image_raw_response') ?? '{}'), JSON_PRETTY_PRINT))
                                . '</pre>
                            </details>'
                        ))
                        ->visible(fn (Get $get): bool => !empty($get('_image_raw_response'))),
                ])
                ->columns(1),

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
                Tables\Columns\TextColumn::make('clasiffcation_final')
                    ->label('COVID Status')
                    ->formatStateUsing(fn (?int $state): string =>
                        $state !== null
                            ? CovidClassificationService::getClassificationIcon($state) . ' ' .
                              CovidClassificationService::getClassificationLabel($state)
                            : 'Not classified'
                    )
                    ->badge()
                    ->color(fn (?int $state): string =>
                        $state !== null
                            ? CovidClassificationService::getClassificationColor($state)
                            : 'gray'
                    ),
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
                Tables\Filters\SelectFilter::make('clasiffcation_final')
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

    protected static function prefillAdministrativeFields(?int $patientId, Set $set): void
    {
        if (! $patientId) {
            return;
        }

        $snapshot = self::resolvePatientAdministrativeSnapshot($patientId);

        foreach ($snapshot as $field => $value) {
            $set($field, $value);
        }

        self::enforcePregnancyConstraint($snapshot['sex'] ?? null, $set);
    }

    protected static function resolvePatientAdministrativeSnapshot(int $patientId): array
    {
        $patient = Patient::query()
            ->with(['medicalRecords' => fn ($query) => $query->latest('visit_date')->limit(1)])
            ->find($patientId);

        if (! $patient) {
            return [];
        }

        $snapshot = [];

        $latestRecord = $patient->medicalRecords->first();

        if ($latestRecord) {
            $snapshot = array_filter(
                Arr::only($latestRecord->getAttributes(), self::getAdministrativePrefillableFields()),
                static fn ($value) => $value !== null
            );
        }

        $genderCode = match (strtolower((string) $patient->gender)) {
            'male', 'm', 'masculine' => 2,
            'female', 'f', 'feminine' => 1,
            default => null,
        };

        if ($genderCode !== null) {
            $snapshot['sex'] = $genderCode;
        }

        if ($patient->date_of_birth) {
            $age = (int) $patient->date_of_birth->age;
            $snapshot['age'] = max(0, min(121, $age));
        }

        return $snapshot;
    }

    protected static function getAdministrativePrefillableFields(): array
    {
        return [
            'usmer',
            'medical_unit',
            'sex',
            'patient_type',
            'intubed',
            'pneumonia',
            'age',
            'pregnant',
            'diabetes',
            'copd',
            'asthma',
            'inmsupr',
            'hipertension',
            'other_disease',
            'cardiovascular',
            'obesity',
            'renal_chronic',
            'tobacco',
            'contact_other_covid',
            'icu',
        ];
    }

    protected static function enforcePregnancyConstraint(?int $sex, Set $set): void
    {
        if ((int) ($sex ?? 0) === 2) {
            $set('pregnant', 97);
        }
    }

    protected static function handleDirectAISupport(Get $get, Set $set, Forms\Components\Actions\Action $action): void
    {
        $mlService = new MLPredictionService();
        $features = $mlService->prepareFeaturesFromRecord($get());
        
        $result = $mlService->predict($features);
        
        if (! $result['success']) {
            Notification::make()
                ->danger()
                ->title('AI Service Error')
                ->body($result['error'] ?? 'Failed to get AI prediction')
                ->send();
            return;
        }

        $prediction = (int) ($result['prediction'] ?? 0);
        $classification = CovidClassificationService::mapModelPrediction($prediction);
        $confidence = $result['confidence'];
        $confidencePercent = round($confidence * 100, 2);

        // Store raw model prediction separately from domain classification
        $set('_ai_prediction', $prediction);
        $set('_ai_confidence', $confidence);
        $set('_ai_request', json_encode(['features' => $features]));
        $set('_ai_response', json_encode($result['raw_response']));
        
        // Auto-accept if confidence >= 95%
        $threshold = config('services.ml.auto_accept_threshold', 0.95);
        if ($confidence >= $threshold) {
            $set('clasiffcation_final', $classification);
            $set('_ai_accepted', true);
            $set('_decision_source', 'ML_AUTOMATIC');
            
            Notification::make()
                ->success()
                ->title('AI Classification Accepted Automatically')
                ->body("High confidence ({$confidencePercent}%) - Classification set to: " .
                    CovidClassificationService::getClassificationLabel($classification))
                ->send();
        } else {
            Notification::make()
                ->info()
                ->title('AI Recommendation Ready')
                ->body("Confidence: {$confidencePercent}% - Please review and accept or override.")
                ->send();
        }
    }

    protected static function handleRuleBasedAI(Get $get, Set $set, Forms\Components\Actions\Action $action): void
    {
        $payload = [
            'pneumonia' => $get('pneumonia'),
            'icu' => $get('icu'),
            'intubed' => $get('intubed'),
            'age' => $get('age'),
            'patient_type' => $get('patient_type'),
        ];

        try {
            $result = app(RuleEngineService::class)->evaluate($payload);

            $ruleId = $result['rule_id'] ?? 'UNKNOWN_RULE';
            $decision = $result['decision'] ?? 'REQUEST_AI';
            $suggested = $result['suggested_classification'] ?? null;
            $message = $result['message'] ?? 'Rule-based recommendation available.';

            $set('_triggered_by_rule', $ruleId);
            $set('_rule_decision', $decision);
            $set('_rule_suggested_classification', $suggested);
            $set('_rule_message', $message);

            if ($decision === 'AUTO_CLASSIFY' && $suggested !== null) {
                $set('clasiffcation_final', $suggested);
                $set('_decision_source', 'RULE_ENGINE_AUTO');

                Notification::make()
                    ->success()
                    ->title('Rule-Based Auto Classification Applied')
                    ->body("Rule {$ruleId}: {$message}")
                    ->send();
                return;
            }

            if ($decision === 'NO_ACTION') {
                Notification::make()
                    ->info()
                    ->title('No Rule Action Required')
                    ->body("Rule {$ruleId}: {$message}")
                    ->send();
                return;
            }

            Notification::make()
                ->warning()
                ->title('Rule Recommends AI Evaluation')
                ->body("Rule {$ruleId}: {$message} Click \"NEED DIRECT AI-SUPPORT\" to proceed.")
                ->send();
        } catch (\Throwable $e) {
            Notification::make()
                ->danger()
                ->title('Rule Engine Unavailable')
                ->body($e->getMessage())
                ->send();
        }
    }

    protected static function handleImageAISupport(Get $get, Set $set, Forms\Components\Actions\Action $action): void
    {
        // Reset previous image AI state
        $set('_image_error', null);
        $set('_image_prediction', null);
        $set('_image_confidence', null);
        $set('_image_raw_response', null);

        $imageUrl = trim((string) $get('image_url'));

        if ($imageUrl === '') {
            $message = 'Please provide an image URL before requesting AI analysis.';
            $set('_image_error', $message);

            Notification::make()
                ->danger()
                ->title('Image URL Missing')
                ->body($message)
                ->send();

            return;
        }

        if (! filter_var($imageUrl, FILTER_VALIDATE_URL)) {
            $message = 'The provided image URL is not a valid URL.';
            $set('_image_error', $message);

            Notification::make()
                ->danger()
                ->title('Invalid Image URL')
                ->body($message)
                ->send();

            return;
        }

        try {
            /** @var ImagePredictionService $service */
            $service = app(ImagePredictionService::class);
            $result = $service->analyzeImageUrl($imageUrl);

            if (! $result['success']) {
                $message = $result['error'] ?? 'Image AI service error.';
                // Save raw response (if any) so the JSON box can display it
                if (isset($result['raw_response'])) {
                    $set('_image_raw_response', json_encode($result['raw_response']));
                } else {
                    $set('_image_raw_response', json_encode(['error' => $message]));
                }

                $detail = '';
                $raw = $result['raw_response'] ?? null;
                if (is_array($raw)) {
                    $detail = isset($raw['detail']) ? ("\nDetails: " . $raw['detail']) : $detail;
                    if (!empty($raw['tried_paths'])) {
                        $detail .= "\nTried paths: " . implode(', ', $raw['tried_paths']);
                    }
                }

                $set('_image_error', trim($message . ($detail ? ("\n" . $detail) : '')));

                Notification::make()
                    ->danger()
                    ->title('Image AI Service Error')
                    ->body(trim($message . ($detail ? ("\n" . $detail) : '')))
                    ->send();

                return;
            }

            // Success path: store raw response and normalized fields
            $set('_image_raw_response', json_encode($result['raw_response'] ?? []));

            $prediction = $result['prediction'] ?? null;
            $confidence = $result['probability'] ?? null;

            $set('_image_prediction', $prediction);
            $set('_image_confidence', $confidence);

            Notification::make()
                ->success()
                ->title('Image AI Analysis Complete')
                ->body('The image at the provided URL has been analyzed. Review the AI prediction below.')
                ->send();
        } catch (\Throwable $e) {
            $set('_image_error', $e->getMessage());
            $set('_image_raw_response', json_encode(['exception' => $e->getMessage()]));

            Notification::make()
                ->danger()
                ->title('Image AI Request Failed')
                ->body($e->getMessage())
                ->send();
        }
    }

    protected static function renderAIResultPanel(Get $get): HtmlString
    {
        $prediction = $get('_ai_prediction');
        $confidence = $get('_ai_confidence');
        $accepted = $get('_ai_accepted');
        
        // Only hide when there is no prediction at all; allow class 0.
        if ($prediction === null) {
            return new HtmlString('');
        }

        // Map raw model prediction (0/1) to domain classification (HAS_COVID/NO_COVID)
        $classification = CovidClassificationService::mapModelPrediction((int) $prediction);

        $label = CovidClassificationService::getClassificationLabel($classification);
        $icon = CovidClassificationService::getClassificationIcon($classification);
        $color = CovidClassificationService::getClassificationColor($classification);
        
        $bgClass = match ($color) {
            'danger' => 'bg-red-50 border-red-200 dark:bg-red-900/40 dark:border-red-700',
            'success' => 'bg-green-50 border-green-200 dark:bg-green-900/40 dark:border-green-700',
            default => 'bg-gray-50 border-gray-200 dark:bg-gray-900/40 dark:border-gray-700',
        };

        $textClass = match ($color) {
            'danger' => 'text-red-700 dark:text-red-200',
            'success' => 'text-green-700 dark:text-green-200',
            default => 'text-gray-700 dark:text-gray-200',
        };

        // Confidence is stored as a probability (0-1); convert to percentage if available.
        $confidencePercent = $confidence !== null ? round($confidence * 100, 2) : null;
        $status = $accepted ? '✅ Accepted' : '⏳ Pending Review';

        $confidenceBarHtml = $confidencePercent !== null
            ? "<div class='h-2 bg-gray-200 dark:bg-gray-700 rounded-full overflow-hidden'>
                    <div class='h-full bg-blue-500 dark:bg-blue-400' style='width: {$confidencePercent}%'></div>
               </div>
               <span class='text-sm font-medium {$textClass}'>{$confidencePercent}%</span>"
            : "<span class='text-sm font-medium {$textClass}'>n/a</span>";

        return new HtmlString("
            <div class='p-4 rounded-lg border-2 {$bgClass}'>
                <div class='flex items-center justify-between mb-3'>
                    <h3 class='text-lg font-bold {$textClass}'>🤖 AI Recommendation</h3>
                    <span class='text-sm font-medium {$textClass}'>{$status}</span>
                </div>
                <div class='space-y-2'>
                    <div class='flex items-center'>
                        <span class='text-2xl mr-2'>{$icon}</span>
                        <span class='text-xl font-semibold {$textClass}'>{$label}</span>
                    </div>
                    <div class='grid grid-cols-2 gap-4 mt-3'>
                        <div>
                            <span class='text-sm text-gray-600 dark:text-gray-300'>Confidence:</span>
                            <div class='mt-1'>
                                {$confidenceBarHtml}
                            </div>
                        </div>
                        <div>
                            <span class='text-sm text-gray-600 dark:text-gray-300'>Model Version:</span>
                            <p class='text-sm font-medium {$textClass}'>v1.0.0 (Logistic Regression)</p>
                        </div>
                    </div>
                </div>
            </div>
        ");
    }

    protected static function renderRuleResultPanel(Get $get): HtmlString
    {
        $ruleId = $get('_triggered_by_rule');
        $decision = $get('_rule_decision');
        $suggested = $get('_rule_suggested_classification');
        $message = $get('_rule_message');

        if (empty($ruleId)) {
            return new HtmlString('');
        }

        $classificationLabel = match ($suggested) {
            1 => 'Has COVID',
            0 => 'No COVID',
            default => 'Not specified',
        };

        $rules = self::getRuleDefinitions();

        // Current rule condition for the summary box
        $currentRule = $rules[$ruleId] ?? null;
        $currentCondition = $currentRule['condition'] ?? null;
        $safeCurrentCondition = $currentCondition !== null ? e($currentCondition) : null;

        $rulesHtml = '';
        foreach ($rules as $id => $rule) {
            $isActive = $ruleId === $id;
            $highlightClasses = $isActive
                ? 'border-yellow-500 bg-yellow-50 dark:bg-yellow-900/30'
                : 'border-gray-200 dark:border-gray-700';
            $badge = $isActive
                ? "<span class='ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-yellow-500 text-white'>Applied rule</span>"
                : '';

            $safeId = e($id);
            $title = e($rule['title']);
            $condition = e($rule['condition']);
            $decisionLabel = e($rule['decision_label']);
            $effect = e($rule['effect']);

            $rulesHtml .= "
                <div class='border rounded-md p-3 {$highlightClasses}'>
                    <div class='flex items-center justify-between mb-1'>
                        <span class='text-xs font-mono text-gray-500 dark:text-gray-400'>ID: {$safeId}</span>
                        {$badge}
                    </div>
                    <p class='text-sm font-semibold text-gray-900 dark:text-gray-100'>{$title}</p>
                    <ul class='mt-1 ml-4 list-disc text-xs text-gray-700 dark:text-gray-300'>
                        <li>{$condition}</li>
                    </ul>
                    <p class='mt-1 text-xs text-gray-700 dark:text-gray-300'><strong>Decision:</strong> {$decisionLabel}</p>
                    <p class='mt-1 text-xs text-gray-700 dark:text-gray-300'><strong>Effect:</strong> {$effect}</p>
                </div>
            ";
        }

        $safeRuleId = e($ruleId);
        $safeDecision = e((string) $decision);
        $safeMessage = e((string) $message);
        $safeClassificationLabel = e($classificationLabel);

        // Bullet condition just before Decision in the summary box
        $conditionSummaryHtml = $safeCurrentCondition
            ? "<ul class='ml-4 list-disc text-xs text-yellow-800 dark:text-yellow-200'>
                    <li>{$safeCurrentCondition}</li>
               </ul>"
            : '';

        return new HtmlString("
            <div
                x-data=\"{ openRules: false }\"
                x-effect=\"document.body.classList.toggle('overflow-hidden', openRules)\"
                class='mt-2'
            >
                <div class='p-4 rounded-lg border-2 bg-yellow-50 border-yellow-200 dark:bg-yellow-900/30 dark:border-yellow-600'>
                    <div class='flex items-center justify-between mb-2'>
                        <h3 class='text-lg font-bold text-yellow-800 dark:text-yellow-100'>📋 Rule-Based AI Support Result</h3>
                        <div class='flex flex-col items-end space-y-1'>
                            <span class='text-sm font-medium text-yellow-800 dark:text-yellow-100'>Rule: {$safeRuleId}</span>
                            <button
                                type='button'
                                class='inline-flex items-center px-2.5 py-1 rounded text-xs font-semibold bg-yellow-600 text-white hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-yellow-500'
                                @click='openRules = true'
                            >
                                View all rules
                            </button>
                        </div>
                    </div>
                    <div class='space-y-2 text-yellow-900 dark:text-yellow-100'>
                        {$conditionSummaryHtml}
                        <p><strong>Decision:</strong> {$safeDecision}</p>
                        <p><strong>Suggested Classification:</strong> {$safeClassificationLabel}</p>
                        <p><strong>Message:</strong> {$safeMessage}</p>
                    </div>
                </div>

                <!-- Overlay with full rule catalogue -->
                <div
                    x-cloak
                    x-show='openRules'
                    class='fixed inset-0 z-50 flex items-center justify-center overflow-y-auto py-8'
                    aria-modal='true'
                    role='dialog'
                >
                    <div
                        class='absolute inset-0 bg-black/50'
                        @click='openRules = false'
                    ></div>
                    <div
                        class='relative bg-white dark:bg-gray-900 rounded-lg shadow-xl border border-gray-200 dark:border-gray-700
                               w-full max-w-2xl mx-4 max-h-screen overflow-y-auto flex flex-col'
                    >
                        <div class='flex items-center justify-between px-6 pt-6 pb-3 border-b border-gray-200 dark:border-gray-800'>
                            <h3 class='text-lg font-semibold text-gray-900 dark:text-gray-100'>
                                Rule catalogue for rule-based AI assistant
                            </h3>
                            <button
                                type='button'
                                class='text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100 focus:outline-none'
                                @click='openRules = false'
                                aria-label='Close'
                            >
                                ✕
                            </button>
                        </div>
                        <div class='px-6 pt-2 pb-4'>
                            <p class='text-sm text-gray-600 dark:text-gray-300 mb-3'>
                                Below is the list of all heuristic rules evaluated by the rule-based assistant.
                                The rule currently applied to this patient is highlighted.
                            </p>
                        </div>
                        <div class='px-6 pb-6 flex-1'>
                            <div class='space-y-2 max-h-96 overflow-y-auto pr-1'>
                                {$rulesHtml}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        ");
    }

    /**
     * Human-readable catalogue for the rule engine (mirrors ml-service/rules.py).
     */
    protected static function getRuleDefinitions(): array
    {
        return [
            'VERY_ELDERLY' => [
                'title' => 'Very elderly patient',
                'condition' => 'Age ≥ 80 years.',
                'decision_label' => 'AUTO_CLASSIFY → Has COVID',
                'effect' => 'Automatically classifies the patient as Has COVID.',
            ],
            'ICU_OR_INTUBATED' => [
                'title' => 'Critical care markers',
                'condition' => 'Patient is in ICU or intubated.',
                'decision_label' => 'AUTO_CLASSIFY → Has COVID',
                'effect' => 'Automatically classifies the patient as Has COVID.',
            ],
            'ELDERLY_WITH_PNEUMONIA' => [
                'title' => 'Elderly with pneumonia',
                'condition' => 'Pneumonia present AND age ≥ 65.',
                'decision_label' => 'REQUEST_AI → likely Has COVID',
                'effect' => 'Suggests the patient likely Has COVID and asks the doctor to request ML support.',
            ],
            'YOUNG_NO_PNEUMONIA' => [
                'title' => 'Young patient without pneumonia',
                'condition' => 'Age ≤ 20, no pneumonia, and no ICU/intubation.',
                'decision_label' => 'AUTO_CLASSIFY → No COVID',
                'effect' => 'Automatically classifies the patient as No COVID.',
            ],
            'STABLE_AT_HOME' => [
                'title' => 'Stable at home',
                'condition' => 'Patient type = Home, no pneumonia, and no ICU/intubation.',
                'decision_label' => 'NO_ACTION (no automatic change)',
                'effect' => 'Does not change classification automatically; clinician keeps full control.',
            ],
            'PNEUMONIA_NO_CRITICAL_CARE' => [
                'title' => 'Pneumonia without critical care',
                'condition' => 'Pneumonia present, but not in ICU and not intubated.',
                'decision_label' => 'REQUEST_AI → likely Has COVID',
                'effect' => 'Suggests the patient likely Has COVID and requests ML support for confirmation.',
            ],
            'MIDDLE_AGE_PNEUMONIA' => [
                'title' => 'Middle-aged with pneumonia',
                'condition' => 'Age 40–64 with pneumonia and no clear critical-care markers.',
                'decision_label' => 'REQUEST_AI → likely Has COVID',
                'effect' => 'Suggests the patient likely Has COVID and requests ML review.',
            ],
            'HOME_UNKNOWN_PNEUMONIA' => [
                'title' => 'Home care with unknown pneumonia status',
                'condition' => 'Patient at home, pneumonia status unknown, and no ICU/intubation.',
                'decision_label' => 'REQUEST_AI → likely No COVID',
                'effect' => 'Suggests the patient is more likely No COVID and requests ML support.',
            ],
            'FALLBACK_REQUEST_AI' => [
                'title' => 'Fallback: request AI support',
                'condition' => 'No specific rule matched.',
                'decision_label' => 'REQUEST_AI (no preferred side)',
                'effect' => 'Does not favor Has/No COVID and asks for ML support.',
            ],
        ];
    }

    protected static function renderImageAIResultPanel(Get $get): HtmlString
    {
        $prediction = $get('_image_prediction');
        $confidence = $get('_image_confidence');
        $error = $get('_image_error');
        $rawJson = $get('_image_raw_response');

        if ($error && $prediction === null) {
            return new HtmlString("
                <div class='p-4 rounded-lg border-2 bg-red-50 border-red-200 mt-2'>
                    <h3 class='text-lg font-bold text-red-800'>🩻 Image AI Error</h3>
                    <p class='mt-2 text-red-900'>" . e($error) . "</p>
                </div>
            ");
        }

        if ($prediction === null && empty($rawJson)) {
            return new HtmlString('');
        }

        // Parse raw response to enrich the panel (optional fields)
    $raw = [];
        if (!empty($rawJson)) {
            try {
                $raw = json_decode($rawJson, true, 512, JSON_THROW_ON_ERROR);
            } catch (\Throwable $e) {
                $raw = [];
            }
        }

        // Confidence normalization: accept float, numeric strings, dicts, or derive from probabilities.
        $confidenceVal = null;
        if (is_numeric($confidence)) {
            $confidenceVal = (float) $confidence;
        } elseif (is_array($confidence)) {
            // If confidence is a dict like {"class_0": x, "class_1": y}, pick max or by predicted class if available.
            if (isset($confidence['class_0'], $confidence['class_1'])) {
                $confidenceVal = max((float) $confidence['class_0'], (float) $confidence['class_1']);
            } elseif (!empty($confidence)) {
                $confidenceVal = max(array_map('floatval', $confidence));
            }
        } elseif (isset($raw['probability']) && is_numeric($raw['probability'])) {
            $confidenceVal = (float) $raw['probability'];
        } elseif (isset($raw['probabilities']) && is_array($raw['probabilities'])) {
            // PyTorch endpoint returns probabilities array; use the predicted index
            if (is_int($prediction) && isset($raw['probabilities'][$prediction])) {
                $confidenceVal = (float) $raw['probabilities'][$prediction];
            } else {
                $confidenceVal = max(array_map('floatval', $raw['probabilities']));
            }
        }

        $confidencePercent = $confidenceVal !== null ? round($confidenceVal * 100, 2) : null;
        $confidenceHtml = $confidencePercent !== null
            ? "<p class='mt-1 text-sm text-gray-700'>Confidence: <strong>{$confidencePercent}%</strong></p>"
            : "<p class='mt-1 text-sm text-gray-700'>Confidence: <em>n/a</em></p>";

        // Optional class name mapping if raw response includes class_names
        $predLabel = null;
        if (isset($raw['class_names']) && is_array($raw['class_names']) && is_int($prediction)) {
            $predLabel = $raw['class_names'][$prediction] ?? null;
        } elseif (isset($raw['pred_class']) && is_string($raw['pred_class'])) {
            $predLabel = $raw['pred_class'];
        }

        $predDisplay = $predLabel ? e($predLabel) . " (#{$prediction})" : "#{$prediction}";

        // Optional probabilities table
        $probsHtml = '';
        if (isset($raw['probabilities']) && is_array($raw['probabilities'])) {
            $items = [];
            foreach ($raw['probabilities'] as $idx => $p) {
                $pct = round((float) $p * 100, 2);
                $label = isset($raw['class_names'][$idx]) ? $raw['class_names'][$idx] : "Class {$idx}";
                $items[] = "<li class='text-xs'><span class='font-mono'>" . e($label) . "</span>: <strong>{$pct}%</strong></li>";
            }
            if ($items) {
                $probsHtml = "<ul class='mt-2 space-y-1'>" . implode('', $items) . "</ul>";
            }
        }

        return new HtmlString("
            <div class='p-4 rounded-lg border-2 bg-blue-50 border-blue-200 mt-2'>
                <div class='flex items-center justify-between mb-2'>
                    <h3 class='text-lg font-bold text-blue-800'>🩻 Image AI Result (ResNet18)</h3>
                </div>
                <div class='space-y-2 text-blue-900'>
                    <p><strong>Predicted:</strong> {$predDisplay}</p>
                    {$confidenceHtml}
                    {$probsHtml}
                </div>
            </div>
        ");
    }
}
