<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MedicalStaffResource\Pages;
use App\Models\MedicalStaff;
use App\Models\Patient;
use Filament\Facades\Filament;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;

class MedicalStaffResource extends Resource
{
    protected static ?string $model = MedicalStaff::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->required()->email()->unique(ignoreRecord: true),
            Select::make('position')
                ->required()
                ->options([
                    'doctor' => 'Doctor',
                    'specialist' => 'Specialist',
                    'nurse' => 'Nurse',
                    'lab technician' => 'Lab Technician',
                ]),
            TextInput::make('phone')
                ->tel()
                ->regex('/^0[567][0-9]{8}$/'),
            TextInput::make('password')
                ->password()
                ->required(fn ($context) => $context === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->rule('confirmed')
                ->label('Password'),
            TextInput::make('password_confirmation')
                ->password()
                ->dehydrated(false)
                ->required(fn ($context) => $context === 'create')
                ->label('Confirm Password'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->sortable()->searchable(),
                TextColumn::make('email')->sortable()->searchable(),
                TextColumn::make('position')->sortable()->searchable(),
                TextColumn::make('phone')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->since()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('attachPatient')
                    ->label('Attach Patient')
                    ->icon('heroicon-o-user-plus')
                    ->visible(fn () => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->authorize(fn () => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->form([
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->required()
                            ->searchable()
                            ->options(fn () => Patient::orderBy('name')->pluck('name', 'id')->all()),
                    ])
                    ->action(function (MedicalStaff $record, array $data): void {
                        $record->patients()->syncWithoutDetaching([$data['patient_id']]);
                    })
                    ->successNotificationTitle('Patient attached'),
                Tables\Actions\Action::make('detachPatient')
                    ->label('Detach Patient')
                    ->icon('heroicon-o-user-minus')
                    ->visible(fn () => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->authorize(fn () => Filament::getCurrentPanel()?->getId() === 'admin')
                    ->disabled(fn (MedicalStaff $record) => $record->patients()->doesntExist())
                    ->form(fn (MedicalStaff $record) => [
                        Forms\Components\Select::make('patient_id')
                            ->label('Patient')
                            ->required()
                            ->searchable()
                            ->options(
                                $record->patients()
                                    ->orderBy('name')
                                    ->pluck('patients.name', 'patients.id')
                                    ->all()
                            ),
                    ])
                    ->action(function (MedicalStaff $record, array $data): void {
                        $record->patients()->detach($data['patient_id']);
                    })
                    ->successNotificationTitle('Patient detached'),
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
            'index' => Pages\ListMedicalStaff::route('/'),
            'create' => Pages\CreateMedicalStaff::route('/create'),
            'edit' => Pages\EditMedicalStaff::route('/{record}/edit'),
        ];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return in_array(Filament::getCurrentPanel()?->getId(), ['admin', ], true);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }
}
