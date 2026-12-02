<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your booking {{ $booking->reference_no }} was released (no-show)</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #1F0B3D; background-color: #F6F7FB; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #E6E8F0; border-radius: 14px; padding: 28px;">
        <h2 style="margin-top: 0; color: #1F0B3D; font-size: 20px;">Your booking {{ $booking->reference_no }} was released (no-show)</h2>
        <p style="font-size: 14px; color: #374151;">Hello {{ $recipientName }},</p>
        <p style="font-size: 14px; color: #374151;">Your booking was released because the room was empty at check time.</p>

        <div style="background-color: #F9FAFC; border: 1px solid #E6E8F0; border-radius: 10px; padding: 16px; margin: 18px 0; font-size: 14px;">
            <p style="margin: 4px 0;"><strong>Reference:</strong> {{ $booking->reference_no }}</p>
            <p style="margin: 4px 0;"><strong>Event name:</strong> {{ $booking->event_name }}</p>
            <p style="margin: 4px 0;"><strong>Room:</strong> {{ $roomName }}</p>
            <p style="margin: 4px 0;"><strong>Date:</strong> {{ $dateFormatted }}</p>
            <p style="margin: 4px 0;"><strong>Time:</strong> {{ $startTime }} - {{ $endTime }} WIB</p>
            <p style="margin: 4px 0;"><strong>Participants:</strong> {{ $booking->participant_count }}</p>
            <p style="margin: 4px 0;"><strong>Status:</strong> Released</p>
        </div>

        @if(!empty($penaltyBlock))
            <div style="background-color: #FEF3C7; border: 1px solid #F59E0B; border-radius: 10px; padding: 14px 16px; margin: 18px 0; font-size: 14px; color: #92400E; font-weight: 600;">
                {{ $penaltyBlock }}
            </div>
        @endif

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
