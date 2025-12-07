<x-filament-panels::page>
    @php
        $classificationDetails = $record->getClassificationDetails();
        $classificationIcon = \App\Services\CovidClassificationService::getClassificationIcon($record->covid_classification ?? 'moderate');
    @endphp
    <style>
        .medical-record-container {
            font-family: 'Arial', sans-serif;
            color: #333;
            background: #fff;
            padding: 40px 50px;
            border-radius: 8px;
            box-shadow: 0px 2px 8px rgba(0,0,0,0.1);
            width: 100%;
            margin: 0 auto;
        }

        .medical-record-container h1, .medical-record-container h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .medical-record-container h1 {
            font-size: 28px;
            font-weight: bold;
        }

        .medical-record-container h2 {
            font-size: 22px;
            font-weight: normal;
            margin-bottom: 30px;
        }

        .section-title {
            margin-top: 30px;
            margin-bottom: 15px;
            font-size: 20px;
            font-weight: bold;
            color: #34495e;
            border-bottom: 2px solid #2980b9;
            padding-bottom: 5px;
        }

        .report-row {
            margin-bottom: 12px;
            font-size: 16px;
            line-height: 1.5;
        }

        .report-label {
            font-weight: bold;
            width: 220px;
            display: inline-block;
            color: #555;
            vertical-align: top;
        }
        
        .report-value {
            display: inline-block;
            max-width: calc(100% - 230px);
        }

        .footer {
            margin-top: 60px;
            text-align: center;
            font-size: 12px;
            color: #999;
            border-top: 1px solid #eee;
            padding-top: 20px;
        }

        .signature-block {
            margin-top: 60px;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            margin-right: 50px;
        }

        .signature-line {
            margin-top: 40px;
            border-top: 1px solid #333;
            width: 220px;
        }
        
        .signature-text {
            font-size: 12px;
            text-align: center;
            width: 220px;
            margin-top: 5px;
        }
        
        .list-disc {
            list-style-type: disc;
            padding-left: 20px;
            margin-top: 5px;
        }

        .classification-box {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .classification-mild {
            background-color: #d4edda;
            border: 1px solid #28a745;
        }

        .classification-moderate {
            background-color: #fff3cd;
            border: 1px solid #ffc107;
        }

        .classification-severe {
            background-color: #f8d7da;
            border: 1px solid #dc3545;
        }

        .classification-critical {
            background-color: #f5c6cb;
            border: 2px solid #721c24;
        }

        .classification-title {
            font-size: 18px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .classification-reasons {
            font-size: 14px;
            color: #555;
        }

        .classification-reasons li {
            margin-bottom: 5px;
        }
    </style>

    <div class="medical-record-container">

        <h1>{{ config('app.name') }}</h1>
        <h2>Medical Record Report</h2>

        <div class="section-title">Record Details</div>
        <div class="report-row"><span class="report-label">Record ID:</span> #{{ $record->id }}</div>
        <div class="report-row"><span class="report-label">Visit Date:</span> {{ $record->visit_date->format('F j, Y H:i') }}</div>
        @if($record->next_follow_up)
        <div class="report-row"><span class="report-label">Next Follow Up:</span> {{ $record->next_follow_up->format('F j, Y') }}</div>
        @endif

        <div class="section-title">Patient Information</div>
        <div class="report-row"><span class="report-label">Name:</span> {{ $record->patient->name }}</div>
        <div class="report-row"><span class="report-label">Patient ID:</span> {{ $record->patient->id }}</div>
        <div class="report-row"><span class="report-label">Email:</span> {{ $record->patient->email }}</div>
        <div class="report-row"><span class="report-label">Phone:</span> {{ $record->patient->phone ?? 'N/A' }}</div>
        <div class="report-row"><span class="report-label">DOB:</span> {{ $record->patient->date_of_birth?->format('M d, Y') ?? 'N/A' }}</div>
        @if($record->patient->date_of_birth)
        <div class="report-row"><span class="report-label">Age:</span> {{ $record->patient->date_of_birth->age }} years</div>
        @endif

        @if($record->medicalStaff)
        <div class="section-title">Medical Staff</div>
        <div class="report-row"><span class="report-label">Doctor:</span> {{ $record->medicalStaff->name }}</div>
        <div class="report-row"><span class="report-label">Staff ID:</span> {{ $record->medicalStaff->id }}</div>
        <div class="report-row"><span class="report-label">Position:</span> {{ $record->medicalStaff->position }}</div>
        @endif

        <div class="section-title">COVID-19 Classification</div>
        
        @if($record->covid_classification)
        <div class="classification-box classification-{{ $record->covid_classification }}">
            <div class="classification-title">
                {{ $classificationIcon }} {{ ucfirst($record->covid_classification) }}
            </div>
            @if(!empty($classificationDetails['reasons']))
            <div class="classification-reasons">
                <strong>Classification Factors:</strong>
                <ul class="list-disc">
                    @foreach($classificationDetails['reasons'] as $reason)
                        <li>{{ $reason }}</li>
                    @endforeach
                </ul>
            </div>
            @endif
        </div>
        @endif
        
        @if($record->hospitalization_status)
        <div class="report-row"><span class="report-label">Hospitalization Status:</span> {{ ucfirst(str_replace('_', ' ', $record->hospitalization_status)) }}</div>
        @endif

        <div class="section-title">Clinical Information</div>

        @if($record->symptoms && count($record->symptoms) > 0)
        <div class="report-row">
            <span class="report-label">Symptoms:</span>
            <div class="report-value">
                {{ implode(', ', array_map(fn($s) => ucfirst(str_replace('_', ' ', $s)), $record->symptoms)) }}
            </div>
        </div>
        @endif

        @if($record->vital_signs && count($record->vital_signs) > 0)
        <div class="report-row">
            <span class="report-label">Vital Signs:</span>
            <div class="report-value">
                <ul class="list-disc">
                    @foreach($record->vital_signs as $key => $value)
                        <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $value }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif

        @if($record->physical_exam_notes)
        <div class="section-title">Physical Exam Notes</div>
        <div class="report-row">{{ $record->physical_exam_notes }}</div>
        @endif

        @if($record->treatment_plan)
        <div class="section-title">Treatment Plan</div>
        <div class="report-row">{{ $record->treatment_plan }}</div>
        @endif

        @if($record->notes)
        <div class="section-title">Additional Notes</div>
        <div class="report-row">{{ $record->notes }}</div>
        @endif

        <div class="signature-block">
            <span class="report-label" style="width: auto;">Attending Physician:</span> {{ $record->medicalStaff->name ?? 'Medical Staff' }}<br>
            <div class="signature-line"></div>
            <span class="signature-text">Signature</span>
        </div>

        <div class="footer">
            {{ config('app.name') }} System | Generated on {{ now()->format('F j, Y H:i') }}
        </div>

    </div>
</x-filament-panels::page>
