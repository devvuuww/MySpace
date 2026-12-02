<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Your request {{ $referenceNo }} is rejected</title>
</head>
<body style="font-family: 'Plus Jakarta Sans', Arial, sans-serif; color: #1F0B3D; background-color: #F6F7FB; margin: 0; padding: 24px;">
    <div style="max-width: 600px; margin: 0 auto; background-color: #FFFFFF; border: 1px solid #E6E8F0; border-radius: 14px; padding: 28px;">
        <h2 style="margin-top: 0; color: #1F0B3D; font-size: 20px;">Your request {{ $referenceNo }} is rejected</h2>
        <p style="font-size: 14px; color: #374151;">Hello {{ $recipientName }},</p>
        <p style="font-size: 14px; color: #374151;">Your request has been reviewed and rejected by General Affairs.</p>

        <div style="background-color: #F9FAFC; border: 1px solid #E6E8F0; border-radius: 10px; padding: 16px; margin: 18px 0; font-size: 14px;">
            <p style="margin: 4px 0;"><strong>Reference:</strong> {{ $referenceNo }}</p>
            @if($isRoomBooking)
                <p style="margin: 4px 0;"><strong>Event name:</strong> {{ $eventOrTitle }}</p>
                <p style="margin: 4px 0;"><strong>Room:</strong> {{ $roomOrLocation }}</p>
                <p style="margin: 4px 0;"><strong>Date:</strong> {{ $dateFormatted }}</p>
                <p style="margin: 4px 0;"><strong>Time:</strong> {{ $timeRange }}</p>
                <p style="margin: 4px 0;"><strong>Participants:</strong> {{ $participants }}</p>
            @else
                <p style="margin: 4px 0;"><strong>Title:</strong> {{ $eventOrTitle }}</p>
                <p style="margin: 4px 0;"><strong>Location:</strong> {{ $roomOrLocation }}</p>
                <p style="margin: 4px 0;"><strong>Dates:</strong> {{ $dateFormatted }}</p>
                <p style="margin: 4px 0;"><strong>Size:</strong> {{ $bannerSize }}</p>
            @endif
            <p style="margin: 4px 0;"><strong>Status:</strong> Rejected</p>
            <p style="margin: 8px 0 4px;"><strong>Reason:</strong> {{ $reason }}</p>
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
