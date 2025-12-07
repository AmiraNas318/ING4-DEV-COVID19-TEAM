<?php

namespace App\Services;

use App\Models\DiagnosticResult;
use App\Models\MedicalStaff;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

class DiagnosticResultCreationService
{
    public function create(array $data, MedicalStaff $medicalStaff): DiagnosticResult
    {
        return DB::transaction(function () use ($data, $medicalStaff) {
            $this->assertLabTechnician($medicalStaff);
            $this->assertCooldown($medicalStaff);

            $payload = array_merge($data, [
                'created_by' => $medicalStaff->id,
                'reported_by' => $medicalStaff->id,
            ]);

            return DiagnosticResult::create($payload);
        });
    }

    protected function assertLabTechnician(MedicalStaff $medicalStaff): void
    {
        if (strcasecmp((string) $medicalStaff->position, 'lab technician') !== 0) {
            throw new HttpException(Response::HTTP_FORBIDDEN, 'Only lab technicians can create diagnostic results.');
        }
    }

    protected function assertCooldown(MedicalStaff $medicalStaff): void
    {
        $latest = DiagnosticResult::query()
            ->select(['id', 'created_at'])
            ->where('created_by', $medicalStaff->id)
            ->orderByDesc('created_at')
            ->lockForUpdate()
            ->first();

        if ($latest && optional($latest->created_at)->greaterThan(now()->subMinutes(30))) {
            throw ValidationException::withMessages([
                'form' => 'You must wait 30 minutes before creating another diagnostic result.',
            ]);
        }
    }

    public function violatesCooldown(MedicalStaff $medicalStaff): bool
    {
        $latest = DiagnosticResult::query()
            ->select(['id', 'created_at'])
            ->where('created_by', $medicalStaff->id)
            ->orderByDesc('created_at')
            ->first();

        return $latest && optional($latest->created_at)->greaterThan(now()->subMinutes(30));
    }
}
