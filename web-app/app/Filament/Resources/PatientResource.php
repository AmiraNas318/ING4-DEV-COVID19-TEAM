<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PatientResource\Pages;
use App\Models\Patient;
use App\Models\MedicalStaff;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Password;

class PatientResource extends Resource
{
    protected static ?string $model = Patient::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('email')->required()->email()->unique(ignoreRecord: true),
            TextInput::make('phone')
                ->required()
                ->tel()
                ->regex('/^0[567][0-9]{8}$/'),
            DatePicker::make('date_of_birth')->required(),
            Select::make('gender')
                ->options([
                    'male' => 'Male',
                    'female' => 'Female',
                ])
                ->required(),
            TextInput::make('password')
                ->password()
                ->required(fn ($context) => $context === 'create')
                ->dehydrated(fn ($state) => filled($state))
                ->rule(Password::default())
                ->confirmed(),
            TextInput::make('password_confirmation')
                ->password()
                ->dehydrated(false)
                ->required(fn ($context) => $context === 'create'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')->sortable()->searchable(),
            TextColumn::make('email')->sortable()->searchable(),
            TextColumn::make('phone')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('date_of_birth')->date()->sortable(),
            TextColumn::make('gender')->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('created_at')->since()->toggleable(isToggledHiddenByDefault: true),
        ])
        ->filters([
            //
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
            'index' => Pages\ListPatients::route('/'),
            'create' => Pages\CreatePatient::route('/create'),
            'edit' => Pages\EditPatient::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (Filament::getCurrentPanel()?->getId() !== 'medical-assistant') {
            return $query;
        }

        $user = Filament::auth()->user();

        if ($user instanceof MedicalStaff) {
            return $query->whereHas(
                'medicalStaff',
                fn (Builder $relationQuery) => $relationQuery->whereKey($user->getKey())
            );
        }

        return $query->whereRaw('1 = 0');
    }

    public static function canCreate(): bool
    {
        return Filament::getCurrentPanel()?->getId() !== 'medical-assistant';
    }

    public static function canEdit(\Illuminate\Database\Eloquent\Model $record): bool
    {
        return Filament::getCurrentPanel()?->getId() === 'admin';
    }
}
