<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Diagnostic Report PDF</title>

    <style>
        @page {
            margin: 40px 30px 80px 30px;
        }

        body {
            font-family: DejaVu Sans, sans-serif; /* PDF-friendly */
            font-size: 13px;
            color: #000;
            margin: 0;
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
        }

        .label {
            font-weight: bold;
            width: 180px;
            display: inline-block;
        }

        .result-positive {
            color: #d00;
            font-weight: bold;
        }

        .result-negative {
            color: #080;
            font-weight: bold;
        }
        
        .result-warning {
            color: #f39c12;
            font-weight: bold;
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

    </style>
</head>
<body>

<h1>{{ $clinic['name'] }}</h1>
<h2>Diagnostic Report</h2>

<div class="section">
    <div class="section-title">Report Details</div>
    <div class="row"><span class="label">Report ID:</span> {{ $report['report_id'] }}</div>
    <div class="row"><span class="label">Date Issued:</span> {{ $report['date_issued'] }}</div>
</div>

<div class="section">
    <div class="section-title">Patient Information</div>
    <div class="row"><span class="label">Name:</span> {{ $patient['name'] }}</div>
    <div class="row"><span class="label">Patient ID:</span> {{ $patient['id'] }}</div>
    <div class="row"><span class="label">DOB:</span> {{ $patient['dob'] }}</div>
    <div class="row"><span class="label">Age:</span> {{ $patient['age'] }}</div>
    <div class="row"><span class="label">Gender:</span> {{ $patient['gender'] }}</div>
</div>

<div class="section">
    <div class="section-title">Test Information</div>
    <div class="row"><span class="label">Test Name:</span> {{ $test['name'] }}</div>
    <div class="row"><span class="label">Sample Type:</span> {{ $test['sample_type'] }}</div>
    <div class="row"><span class="label">Sample ID:</span> {{ $test['sample_id'] }}</div>
    <div class="row"><span class="label">Collected:</span> {{ $test['collected_at'] }}</div>
    <div class="row"><span class="label">Analyzed:</span> {{ $test['analyzed_at'] }}</div>
    <div class="row"><span class="label">Method:</span> {{ $test['method'] }}</div>
</div>

<div class="section">
    <div class="section-title">Diagnostic Findings</div>
    <div class="row">
        <span class="label">Result:</span>
        @if($results['result'] === 'POSITIVE')
            <span class="result-positive">{{ $results['result'] }}</span>
        @elseif($results['result'] === 'NEGATIVE')
            <span class="result-negative">{{ $results['result'] }}</span>
        @else
            <span class="result-warning">{{ $results['result'] }}</span>
        @endif
    </div>

    @if(isset($results['ct_n']) || isset($results['ct_orf1ab']))
    <div class="row"><span class="label">Ct Values:</span></div>
    <ul>
        @if(isset($results['ct_n']))
        <li>Gene N: {{ $results['ct_n'] }}</li>
        @endif
        @if(isset($results['ct_orf1ab']))
        <li>Gene ORF1ab: {{ $results['ct_orf1ab'] }}</li>
        @endif
    </ul>
    @endif
    
    @if(isset($results['ct_value']))
    <div class="row"><span class="label">Ct Value:</span> {{ $results['ct_value'] }}</div>
    @endif

    <div class="row"><span class="label">Notes:</span> {{ $results['notes'] }}</div>
</div>

<div class="section">
    <div class="section-title">Interpretation</div>
    <p>{{ $interpretation }}</p>
</div>

<div class="section">
    <div class="section-title">Recommendations</div>
    <p>{{ $recommendations }}</p>
</div>

<div class="signature">
    Approved By: {{ $doctor['name'] }}  
    <div class="signature-line"></div>
    <span style="font-size: 12px;">Signature</span>
</div>

</body>
</html>
