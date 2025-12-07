<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Medical Record PDF</title>

    <style>
        @page {
            margin: 1cm;
        }

        body {
            font-family: DejaVu Sans, sans-serif; /* PDF-friendly */
            font-size: 13px;
            color: #000;
        }

        h1, h2 {
            text-align: center;
            margin: 0;
            padding: 5px 0;
        }

        .section {
            margin-top: 20px;
        }

        .section-title {
            font-weight: bold;
            font-size: 16px;
            border-bottom: 1px solid #000;
            margin-bottom: 8px;
        }

        .row {
            margin-bottom: 5px;
            clear: both;
        }

        .label {
            font-weight: bold;
            width: 180px;
            float: left;
        }
        
        .value {
            display: block;
            margin-left: 180px;
        }

        .signature {
            margin-top: 40px;
            text-align: left;
        }

        .signature-line {
            margin-top: 40px;
            width: 200px;
            border-top: 1px solid #000;
        }
        
        ul {
            margin: 0;
            padding-left: 20px;
        }

        .classification-box {
            padding: 10px;
            margin: 10px 0;
            border: 1px solid #666;
        }

        .classification-mild {
            background-color: #d4edda;
        }

        .classification-moderate {
            background-color: #fff3cd;
        }

        .classification-severe {
            background-color: #f8d7da;
        }

        .classification-critical {
            background-color: #f5c6cb;
        }

    </style>
</head>
<body>

<h1>{{ $clinic['name'] }}</h1>
<h2>Medical Record Report</h2>

<div class="section">
    <div class="section-title">Record Details</div>
    <div class="row"><span class="label">Record ID:</span> {{ $record['id'] }}</div>
    <div class="row"><span class="label">Visit Date:</span> {{ $record['visit_date'] }}</div>
    @if($record['next_follow_up'])
    <div class="row"><span class="label">Next Follow Up:</span> {{ $record['next_follow_up'] }}</div>
    @endif
</div>

<div class="section">
    <div class="section-title">Patient Information</div>
    <div class="row"><span class="label">Name:</span> {{ $patient['name'] }}</div>
    <div class="row"><span class="label">Patient ID:</span> {{ $patient['id'] }}</div>
    <div class="row"><span class="label">DOB:</span> {{ $patient['dob'] }}</div>
    <div class="row"><span class="label">Age:</span> {{ $patient['age'] }}</div>
</div>

<div class="section">
    <div class="section-title">Medical Staff</div>
    <div class="row"><span class="label">Doctor:</span> {{ $doctor['name'] }}</div>
    <div class="row"><span class="label">Staff ID:</span> {{ $doctor['id'] }}</div>
    <div class="row"><span class="label">Position:</span> {{ $doctor['position'] }}</div>
</div>

<div class="section">
    <div class="section-title">COVID-19 Classification</div>
    
    @php
        $classificationKey = strtolower(str_replace(' ', '_', $record['covid_classification'] ?? 'moderate'));
        // Remove the emoji icon for CSS class matching
        $classificationKey = preg_replace('/[^\w]/', '', $classificationKey);
        if (str_contains($classificationKey, 'mild')) $classificationKey = 'mild';
        elseif (str_contains($classificationKey, 'moderate')) $classificationKey = 'moderate';
        elseif (str_contains($classificationKey, 'severe')) $classificationKey = 'severe';
        elseif (str_contains($classificationKey, 'critical')) $classificationKey = 'critical';
    @endphp
    
    @if($record['covid_classification'])
    <div class="classification-box classification-{{ $classificationKey }}">
        <strong>{{ $record['covid_classification'] }}</strong>
        @if(!empty($record['classification_reasons'] ?? []))
        <br><br>
        <em>Classification Factors:</em>
        <ul>
            @foreach($record['classification_reasons'] as $reason)
                <li>{{ $reason }}</li>
            @endforeach
        </ul>
        @endif
    </div>
    @endif
    
    @if($record['hospitalization_status'])
    <div class="row"><span class="label">Hospitalization:</span> {{ $record['hospitalization_status'] }}</div>
    @endif
</div>

<div class="section">
    <div class="section-title">Clinical Information</div>

    @if(!empty($record['symptoms']))
    <div class="row">
        <span class="label">Symptoms:</span>
        <span class="value">{{ implode(', ', $record['symptoms']) }}</span>
    </div>
    @endif

    @if(!empty($record['vital_signs']))
    <div class="row">
        <span class="label">Vital Signs:</span>
        <div class="value">
            <ul>
                @foreach($record['vital_signs'] as $key => $value)
                    <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $value }}</li>
                @endforeach
            </ul>
        </div>
    </div>
    @endif
</div>

@if($record['physical_exam_notes'])
<div class="section">
    <div class="section-title">Physical Exam Notes</div>
    <p>{{ $record['physical_exam_notes'] }}</p>
</div>
@endif

@if($record['treatment_plan'])
<div class="section">
    <div class="section-title">Treatment Plan</div>
    <p>{{ $record['treatment_plan'] }}</p>
</div>
@endif

@if($record['notes'])
<div class="section">
    <div class="section-title">Additional Notes</div>
    <p>{{ $record['notes'] }}</p>
</div>
@endif

<div class="signature">
    Attending Physician: {{ $doctor['name'] }}  
    <div class="signature-line"></div>
    <span style="font-size: 12px;">Signature</span>
</div>

</body>
</html>
