<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditoriumLeadTimeTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected Room $b112;
    protected Room $b139;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));

        Blacklist::query()->delete();
        Violation::query()->delete();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_AUD',
            'name' => 'Faculty of Information Technology',
        ]);

        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->first()
            ?? User::create([
                'name' => 'Auditorium Lead Time Requester',
                'email' => 'req.audlead.' . uniqid() . '@student.uph.edu',
                'role' => User::REQUESTER,
                'npm_nik' => '01081256001',
                'faculty_unit_id' => $faculty->id,
                'phone' => '081266660001',
                'is_profile_complete' => true,
                'is_active' => true,
            ]);

        $this->b112 = Room::where('code', 'B112')->firstOrFail();
        $this->b112->roomBookings()->delete();

        $this->b139 = Room::where('code', 'B139')->firstOrFail();
        $this->b139->roomBookings()->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function buildBookingPayload(Room $room, string $eventDate, string $eventName): array
    {
        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEMINAR_AUD',
            'name' => 'Seminar',
        ]);
        $activity = EventActivity::orderBy('id')->first() ?? EventActivity::create([
            'code' => 'PRESENTATION_AUD',
            'name' => 'Presentation',
        ]);

        return [
            'room_id' => $room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik ?: '01081256001',
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone ?: '081266660001',
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => $eventName,
            'event_type_id' => $eventType->id,
            'activities' => [$activity->name],
            'description' => 'Lead time verification test',
            'participant_count' => 20,
            'event_date' => $eventDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Theater',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('permission.pdf', 120, 'application/pdf'),
        ];
    }

    /**
     * a) B112 with lead_time_days = 5 rejects a booking for 2 Dec 2026 when today is 28 Nov 2026, with the lead time message.
     */
    public function test_a_b112_with_lead_time_5_rejects_booking_for_2_dec_2026_with_lead_time_message(): void
    {
        $this->assertSame(5, (int) $this->b112->lead_time_days);
        $this->assertStringContainsString('at least 5 days', (string) $this->b112->facility_rules);

        // Verify B112 room detail page shows earliest bookable 03 Dec 2026, "at least 5 days", and disables 1 Dec & 2 Dec
        $showRes = $this->actingAs($this->requester)->get(route('rooms.show', $this->b112));
        $showRes->assertStatus(200);
        $showRes->assertSee('Earliest bookable: 03 Dec 2026 (minimum 5 days in advance).');
        $showRes->assertSee('at least 5 days');

        $calData = $showRes->viewData('calendarData');
        $daysByDate = collect($calData['days'])->keyBy('date');
        $this->assertSame('closed_lead_time', $daysByDate->get('2026-12-01')['status']);
        $this->assertFalse($daysByDate->get('2026-12-01')['bookable']);
        $this->assertSame('closed_lead_time', $daysByDate->get('2026-12-02')['status']);
        $this->assertFalse($daysByDate->get('2026-12-02')['bookable']);
        $this->assertSame('available', $daysByDate->get('2026-12-03')['status']);
        $this->assertTrue($daysByDate->get('2026-12-03')['bookable']);

        // Submitting a booking for 2026-12-02 is rejected with the lead time message
        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->buildBookingPayload($this->b112, '2026-12-02', 'B112 Too Early Dec 2')
        );

        $response->assertSessionHasErrors('event_date');
        $errorMsg = session('errors')->first('event_date');
        $this->assertStringContainsString('at least 5 days in advance', $errorMsg);
        $this->assertStringContainsString('03 Dec 2026', $errorMsg);
        $this->assertNull(RoomBooking::where('event_name', 'B112 Too Early Dec 2')->first());
    }

    /**
     * b) B112 accepts a booking for 3 Dec 2026.
     */
    public function test_b_b112_accepts_booking_for_3_dec_2026(): void
    {
        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->buildBookingPayload($this->b112, '2026-12-03', 'B112 Accepted Dec 3')
        );

        $response->assertSessionHasNoErrors();
        $booking = RoomBooking::where('event_name', 'B112 Accepted Dec 3')->first();
        $this->assertNotNull($booking);
        $this->assertSame('2026-12-03', $booking->event_date->toDateString());
    }

    /**
     * c) A classroom with lead_time_days = 3 (B139) still accepts a booking for 1 Dec 2026.
     */
    public function test_c_classroom_with_lead_time_3_still_accepts_booking_for_1_dec_2026(): void
    {
        $this->assertSame(3, (int) $this->b139->lead_time_days);

        // Verify B139 room detail page still shows earliest bookable 01 Dec 2026
        $showRes = $this->actingAs($this->requester)->get(route('rooms.show', $this->b139));
        $showRes->assertStatus(200);
        $showRes->assertSee('Earliest bookable: 01 Dec 2026 (minimum 3 days in advance).');

        $response = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->buildBookingPayload($this->b139, '2026-12-01', 'B139 Accepted Dec 1')
        );

        $response->assertSessionHasNoErrors();
        $booking = RoomBooking::where('event_name', 'B139 Accepted Dec 1')->first();
        $this->assertNotNull($booking);
        $this->assertSame('2026-12-01', $booking->event_date->toDateString());
    }
}
