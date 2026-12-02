<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Pending requests for {{ $dateFormatted }}: {{ $totalCount }} request(s)</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #1F0B3D; background-color: #F6F7FB; margin: 0; padding: 24px;">
    <div style="max-width: 640px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #E6E8F0; border-radius: 14px; padding: 28px;">
        <h2 style="margin-top: 0; color: #1F0B3D; font-size: 20px;">Pending requests for {{ $dateFormatted }}: {{ $totalCount }} request(s)</h2>
        <p style="font-size: 14px; color: #374151;">Hello {{ $recipientName }},</p>
        <p style="font-size: 14px; color: #374151;">Below is today's summary of pending requests sorted by nearest event date:</p>

        <div style="background-color: #F9FAFC; border: 1px solid #E6E8F0; border-radius: 10px; padding: 16px; margin: 18px 0; font-size: 13.5px;">
            @forelse($items as $item)
                <div style="padding: 8px 0; border-bottom: 1px solid #E6E8F0;">
                    <strong>[{{ $item['type'] ?? 'Request' }}]</strong>
                    {{ $item['reference'] ?? '—' }} ·
                    {{ $item['title'] ?? '—' }} ·
                    {{ $item['location'] ?? '—' }} ·
                    {{ $item['event_date'] ?? '—' }} ·
                    <strong>Urgency: {{ $item['urgency'] ?? 'MEDIUM' }}</strong>
                </div>
            @empty
                <p style="margin: 0;">{{ $totalCount }} pending request(s) awaiting review.</p>
            @endforelse
        </div>

        <div style="margin: 24px 0;">
            <a href="{{ $actionUrl }}" style="display: inline-block; background-color: #5B2BD6; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 14px; padding: 10px 20px; border-radius: 10px;">
                View request
            </a>
        </div>

        <hr style="border: none; border-top: 1px solid #E6E8F0; margin: 24px 0 16px;">
        <p style="font-size: 12px; color: #6B7280; margin: 0;">Universitas Pelita Harapan - MySpace</p>
    </div>
</body>
</html>
