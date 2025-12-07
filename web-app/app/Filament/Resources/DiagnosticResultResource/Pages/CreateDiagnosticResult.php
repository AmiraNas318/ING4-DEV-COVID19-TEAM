<?php

namespace App\Filament\Resources\DiagnosticResultResource\Pages;

use App\Filament\Resources\DiagnosticResultResource;
use App\Models\MedicalStaff;
use App\Services\DiagnosticResultCreationService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CreateDiagnosticResult extends CreateRecord
{
    protected static string $resource = DiagnosticResultResource::class;

    protected ?MedicalStaff $requestingStaff = null;

    protected function beforeCreate(): void
    {
        $medicalStaff = $this->resolveMedicalStaff();

        if (! app(DiagnosticResultCreationService::class)->violatesCooldown($medicalStaff)) {
            return;
        }

        $this->notifyCooldownViolation();

        throw (new Halt())->rollBackDatabaseTransaction();
    }

    protected function handleRecordCreation(array $data): Model
    {
        $medicalStaff = $this->resolveMedicalStaff();

        $service = app(DiagnosticResultCreationService::class);

        try {
            return $service->create($data, $medicalStaff);
        } catch (ValidationException $exception) {
            if (! $this->violatedCooldown($exception)) {
                throw $exception;
            }

            $this->notifyCooldownViolation();

            throw (new Halt())->rollBackDatabaseTransaction();
        }
    }

    protected function violatedCooldown(ValidationException $exception): bool
    {
        $message = 'You must wait 30 minutes before creating another diagnostic result.';
        $errors = $exception->errors();

        return isset($errors['form']) && in_array($message, $errors['form'], true);
    }

    protected function notifyCooldownViolation(): void
    {
        Notification::make()
            ->danger()
            ->title('Cannot Create Diagnostic Result')
            ->body('You must wait 30 minutes before creating another diagnostic result.')
            ->send();
    }

    protected function resolveMedicalStaff(): MedicalStaff
    {
        if ($this->requestingStaff instanceof MedicalStaff) {
            return $this->requestingStaff;
        }

        $user = Auth::guard('medical_staff')->user();

        if (! $user instanceof MedicalStaff) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Authentication is required to create diagnostic results.');
        }

        return $this->requestingStaff = $user;
    }
}
