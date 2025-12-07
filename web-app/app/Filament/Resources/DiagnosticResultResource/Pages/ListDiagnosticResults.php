<?php

namespace App\Filament\Resources\DiagnosticResultResource\Pages;

use App\Filament\Resources\DiagnosticResultResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListDiagnosticResults extends ListRecords
{
    protected static string $resource = DiagnosticResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
