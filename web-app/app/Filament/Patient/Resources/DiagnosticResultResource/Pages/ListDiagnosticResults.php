<?php

namespace App\Filament\Patient\Resources\DiagnosticResultResource\Pages;

use App\Filament\Patient\Resources\DiagnosticResultResource;
use Filament\Resources\Pages\ListRecords;

class ListDiagnosticResults extends ListRecords
{
    protected static string $resource = DiagnosticResultResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action
        ];
    }
}
