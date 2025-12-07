<x-filament-panels::page>
    <style>
        .diagnostic-report-container {
            font-family: 'Arial', sans-serif;
            color: #333;
            background: #fff;
            padding: 40px 50px;
            border-radius: 8px;
            box-shadow: 0px 2px 8px rgba(0,0,0,0.1);
            max-width: 100%;
            margin: 0 auto;
        }

        .diagnostic-report-container h1, .diagnostic-report-container h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        
        .diagnostic-report-container h1 {
            font-size: 28px;
            font-weight: bold;
        }

        .diagnostic-report-container h2 {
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
            width: 200px;
            display: inline-block;
            color: #555;
        }

        .result-positive {
            color: #e74c3c;
            font-weight: bold;
            font-size: 18px;
        }

        .result-negative {
            color: #27ae60;
            font-weight: bold;
            font-size: 18px;
        }
        
        .result-warning {
            color: #f39c12;
            font-weight: bold;
            font-size: 18px;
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
        
        .ct-values-list {
            list-style-type: none;
            padding-left: 200px;
            margin-top: -25px;
        }
        
        .ct-values-list li {
            margin-bottom: 5px;
        }
    </style>

    <div class="diagnostic-report-container">
        @php
            $labName = $record->lab_name ?? config('app.name');
            $patientGender = $record->patient->gender ? ucfirst($record->patient->gender) : 'N/A';
        @endphp

        <h1>{{ $labName }}</h1>
        <h2>Diagnostic Result Report</h2>

        <div class="section-title">Report Details</div>
        <div class="report-row"><span class="report-label">Report ID:</span> #{{ $record->id }}</div>
        <div class="report-row"><span class="report-label">Date Issued:</span> {{ $record->test_date->format('F j, Y H:i') }}</div>
        @if($record->verified_at)
        <div class="report-row"><span class="report-label">Verified At:</span> {{ $record->verified_at->format('F j, Y H:i') }}</div>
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
        <div class="report-row"><span class="report-label">Gender:</span> {{ $patientGender }}</div>

        @if($record->reportedBy)
        <div class="section-title">Medical Staff</div>
        <div class="report-row"><span class="report-label">Doctor:</span> {{ $record->reportedBy->name }}</div>
        <div class="report-row"><span class="report-label">Staff ID:</span> {{ $record->reportedBy->id }}</div>
        <div class="report-row"><span class="report-label">Position:</span> {{ $record->reportedBy->position }}</div>
        @endif

        <div class="section-title">Test Information</div>
        <div class="report-row"><span class="report-label">Test Name:</span> 
            {{ match ($record->test_type) {
                'rt_pcr' => 'RT-PCR',
                'antigen' => 'Antigen',
                'antibody' => 'Antibody',
                'chest_xray' => 'Chest X-Ray',
                'ct_scan' => 'CT Scan',
                default => ucfirst(str_replace('_', ' ', $record->test_type)),
            } }}
        </div>
        <div class="report-row"><span class="report-label">Sample Type:</span> {{ ucfirst(str_replace('_', ' ', $record->sample_type ?? 'N/A')) }}</div>
        <div class="report-row"><span class="report-label">Lab Name:</span> {{ $record->lab_name ?? 'N/A' }}</div>

        <div class="section-title">Diagnostic Findings</div>
        <div class="report-row">
            <span class="report-label">Result:</span>
            @if($record->result === 'positive')
                <span class="result-positive">{{ strtoupper($record->result) }}</span>
            @elseif($record->result === 'negative')
                <span class="result-negative">{{ strtoupper($record->result) }}</span>
            @else
                <span class="result-warning">{{ strtoupper($record->result) }}</span>
            @endif
        </div>

        @if($record->ct_value)
        <div class="report-row"><span class="report-label">CT Value:</span> {{ $record->ct_value }}</div>
        @endif

        @if($record->diagnostic_notes)
        <div class="report-row"><span class="report-label">Notes:</span> {{ $record->diagnostic_notes }}</div>
        @endif

        <div class="section-title">Interpretation</div>
        <p class="report-row">
            @if($record->result === 'positive')
                The test result is POSITIVE. This indicates the presence of the specific pathogen or marker tested. Please consult with your healthcare provider for further evaluation and management.
            @elseif($record->result === 'negative')
                The test result is NEGATIVE. This indicates that the specific pathogen or marker was not detected at the time of testing. However, a negative result does not rule out infection completely.
            @else
                The test result is {{ strtoupper($record->result) }}. Please consult with your healthcare provider for interpretation.
            @endif
        </p>

        <div class="section-title">Recommendations</div>
        <p class="report-row">
            Please follow the advice of your healthcare provider. If symptoms persist or worsen, seek medical attention immediately. Maintain good hygiene practices.
        </p>

        <div class="signature-block">
            <span class="report-label" style="width: auto;">Approved By:</span> {{ $record->reportedBy->name ?? 'Medical Staff' }}<br>
            <div class="signature-line"></div>
            <span class="signature-text">Signature</span>
        </div>

    </div>
</x-filament-panels::page>
