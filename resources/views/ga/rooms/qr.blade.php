<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Classroom QR Code - {{ $room->name }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/img/brand/favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('assets/img/brand/apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: "Plus Jakarta Sans", ui-sans-serif, system-ui, sans-serif; }
        body { background: #f1f5f9; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 20px; }
        .sheet { width: 450px; background: #fff; padding: 40px; border-radius: 16px; border: 2px solid #e2e8f0; text-align: center; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        .logo { font-size: 20px; font-weight: 800; color: #130a2a; margin-bottom: 4px; }
        .logo span { color: #ff6c00; }
        .room-title { font-size: 26px; font-weight: 800; color: #6f1be2; margin: 12px 0 4px; }
        .room-sub { font-size: 14px; color: #64748b; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .qr-container { background: #faf5ff; border: 2px dashed #c084fc; border-radius: 12px; padding: 24px; margin: 24px auto; display: inline-block; }
        .instructions { font-size: 13px; color: #475569; line-height: 1.5; margin-top: 16px; }
        .instructions strong { color: #1e293b; }
        .footer-note { font-size: 11px; color: #94a3b8; margin-top: 24px; border-top: 1px solid #f1f5f9; padding-top: 12px; }
        .btn-print { background: #6f1be2; color: #fff; border: none; padding: 10px 24px; font-size: 14px; font-weight: 600; border-radius: 6px; cursor: pointer; margin-top: 16px; }
        .btn-print:hover { background: #5814b8; }
        @media print {
            body { background: #fff; padding: 0; }
            .sheet { border: none; box-shadow: none; width: 100%; padding: 0; }
            .btn-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="sheet">
        <div class="logo">MySpace <span>UPH</span></div>
        <div class="room-sub">Classroom Attendance Verification</div>
        <h1 class="room-title">{{ $room->name }}</h1>
        <div style="font-size: 14px; color: #334155; font-weight: 600;">Building {{ $room->building }} &bull; Capacity: {{ $room->capacity }}</div>

        <div class="qr-container">
            {!! $qrCode !!}
        </div>

        <div class="instructions">
            <strong>Scan with your phone to Check-In</strong><br>
            Check-in window opens <strong>15 minutes before</strong> start time and closes <strong>30 minutes after</strong> start time.<br>
            Failure to check in flags the booking for on-site physical inspection.
        </div>

        <button type="button" class="btn-print" onclick="window.print()">Print Classroom QR Poster</button>

        <div class="footer-note">
            Token: <span style="font-family: monospace;">{{ substr($room->qr_token, 0, 16) }}...</span> &bull; General Affairs UPH
        </div>
    </div>
</body>
</html>
