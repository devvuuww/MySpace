<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use App\Models\Violation;
use App\Support\BookingWindow;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingWindowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Carbon::setTestNow(Carbon::parse('2026-11-25 10:00:00', 'Asia/Jakarta'));

        Blacklist::query()->delete();
        Violation::query()->delete();

        $this->requester = User::where('role', User::REQUESTER)
            ->where('is_profile_complete', true)
            ->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * a) A classroom with lead_time_days 3 has earliest = 28 Nov 2026.
     */
    public function test_a_classroom_with_lead_time_3_has_earliest_28_nov_2026(): void
    {
        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $classroom->update(['lead_time_days' => 3, 'status' => Room::AVAILABLE]);

        $earliest = BookingWindow::earliestBookableDate($classroom);
        $this->assertSame('2026-11-28', $earliest->toDateString());
        $this->assertSame('28 Nov 2026', $earliest->format('d M Y'));
        $this->assertSame('00:00:00', $earliest->format('H:i:s'));
    }

    /**
     * b) An auditorium with lead_time_days 5 has earliest = 30 Nov 2026.
     */
    public function test_b_auditorium_with_lead_time_5_has_earliest_30_nov_2026(): void
    {
        $audCat = RoomCategory::where('is_auditorium', true)->firstOrFail();
        $auditorium = Room::where('category_id', $audCat->id)->firstOrFail();
        $auditorium->update(['lead_time_days' => 5, 'status' => Room::AVAILABLE]);

        $earliest = BookingWindow::earliestBookableDate($auditorium);
        $this->assertSame('2026-11-30', $earliest->toDateString());
        $this->assertSame('30 Nov 2026', $earliest->format('d M Y'));
        $this->assertFalse(BookingWindow::isBookable($auditorium, Carbon::parse('2026-11-28', 'Asia/Jakarta')));
        $this->assertTrue(BookingWindow::isBookable($auditorium, Carbon::parse('2026-11-30', 'Asia/Jakarta')));
    }

    /**
     * c) GET /rooms with no date shows "Availability on 28 Nov 2026" and does not show "Today's availability".
     */
    public function test_c_get_rooms_with_no_date_shows_availability_on_28_nov_2026(): void
    {
        $response = $this->actingAs($this->requester)->get(route('rooms.index', ['view' => 'grid']));
        $response->assertStatus(200);
        $response->assertSee('Availability on 28 Nov 2026');
        $response->assertDontSee("Today's availability", false);
        $response->assertDontSee("Today's Availability", false);
    }

    /**
     * d) GET / with no date shows "Schedule for 28 Nov 2026".
     */
    public function test_d_get_home_with_no_date_shows_schedule_for_28_nov_2026(): void
    {
        $response = $this->actingAs($this->requester)
            ->followingRedirects()
            ->get('/');

        $response->assertStatus(200);
        $response->assertSee('Schedule for 28 Nov 2026');
        $response->assertDontSee('<h2 class="text-lg font-extrabold text-[#1F0B3D]">Today</h2>', false);
    }

    /**
     * e) A room with lead 3 and chosen date 26 Nov shows "Not bookable until 28 Nov 2026".
     */
    public function test_e_room_with_lead_3_and_chosen_date_26_nov_shows_not_bookable_until_28_nov_2026(): void
    {
        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $classroom->update(['lead_time_days' => 3, 'status' => Room::AVAILABLE]);

        $response = $this->actingAs($this->requester)->get(route('rooms.index', [
            'view' => 'grid',
            'date' => '2026-11-26',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Availability on 26 Nov 2026');
        $response->assertSee('Not bookable until 28 Nov 2026');
    }

    /**
     * f) GET /rooms/{id} with no date selects 28 Nov for a classroom.
     */
    public function test_f_get_room_detail_with_no_date_selects_28_nov_for_classroom_and_disables_26_nov(): void
    {
        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $classroom->update(['lead_time_days' => 3, 'status' => Room::AVAILABLE]);

        $response = $this->actingAs($this->requester)->get(route('rooms.show', $classroom));
        $response->assertStatus(200);

        $selectedDate = $response->viewData('selectedDate');
        $this->assertSame('2026-11-28', $selectedDate->toDateString());

        $response->assertSee('Earliest bookable: 28 Nov 2026 (minimum 3 days in advance).');
        $response->assertSee('Timeline · Sat 28 Nov 2026');

        // 28 Nov is selected (has aria-current="date")
        $response->assertSee('date=2026-11-28', false);
        // 26 Nov is outside the bookable window and rendered as a disabled span, not a link
        $response->assertDontSee('date=2026-11-26', false);
    }

    /**
     * g) A booking for 27 Nov on a classroom is refused by the server with the lead-time message.
     */
    public function test_g_booking_for_27_nov_on_classroom_is_refused_by_server_with_lead_time_message(): void
    {
        $classroom = Room::where('code', 'B210A')->firstOrFail();
        $classroom->update(['lead_time_days' => 3, 'status' => Room::AVAILABLE]);

        $response = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $classroom->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik ?: '01082210001',
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone ?: '081234567890',
            'requester_type' => 'STUDENT',
            'event_name' => 'Too Early Classroom Booking',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Attempted booking on 27 Nov when earliest is 28 Nov',
            'participant_count' => 20,
            'event_date' => '2026-11-27',
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Default',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('permission.pdf', 120, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('event_date');
        $errorMsg = session('errors')->first('event_date');
        $this->assertStringContainsString('at least 3 days in advance', $errorMsg);
        $this->assertStringContainsString('28 Nov 2026', $errorMsg);
    }
}
