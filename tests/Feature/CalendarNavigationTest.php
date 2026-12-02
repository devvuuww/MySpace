<?php

namespace Tests\Feature;

use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class CalendarNavigationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected Room $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));

        $this->requester = User::where('role', User::REQUESTER)
            ->where('is_profile_complete', true)
            ->firstOrFail();

        $this->classroom = Room::where('code', 'B210A')->firstOrFail();
        $this->classroom->update([
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
        $this->classroom->roomBookings()->delete();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * a) rooms.calendar?month=2026-12 for a classroom (lead time 3):
     *    2026-12-01 is available, 2026-12-28 is available, 2026-12-29 is closed_window.
     */
    public function test_a_classroom_december_2026_calendar_statuses(): void
    {
        $response = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $this->classroom->id,
            'month' => '2026-12',
        ]));

        $response->assertStatus(200);
        $response->assertJsonPath('month', '2026-12');

        $daysByDate = collect($response->json('days'))->keyBy('date');

        $this->assertSame('available', $daysByDate->get('2026-12-01')['status']);
        $this->assertSame('available', $daysByDate->get('2026-12-28')['status']);
        $this->assertSame('closed_window', $daysByDate->get('2026-12-29')['status']);
    }

    /**
     * b) rooms.calendar?month=2026-11 for the same room:
     *    2026-11-28 is closed_lead_time and 2026-11-29 is closed_lead_time.
     */
    public function test_b_classroom_november_2026_lead_time_statuses(): void
    {
        $response = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $this->classroom->id,
            'month' => '2026-11',
        ]));

        $response->assertStatus(200);
        $response->assertJsonPath('month', '2026-11');

        $daysByDate = collect($response->json('days'))->keyBy('date');

        $this->assertSame('closed_past', $daysByDate->get('2026-11-27')['status']);
        $this->assertSame('closed_lead_time', $daysByDate->get('2026-11-28')['status']);
        $this->assertSame('closed_lead_time', $daysByDate->get('2026-11-29')['status']);
        $this->assertSame('closed_lead_time', $daysByDate->get('2026-11-30')['status']);
    }

    /**
     * c) rooms.calendar?month=2027-01: every day is closed_window.
     */
    public function test_c_january_2027_every_day_is_closed_window(): void
    {
        $response = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $this->classroom->id,
            'month' => '2027-01',
        ]));

        $response->assertStatus(200);
        $response->assertJsonPath('month', '2027-01');

        $days = $response->json('days');
        $this->assertCount(31, $days);

        foreach ($days as $day) {
            $this->assertSame('closed_window', $day['status'], "Expected {$day['date']} to be closed_window");
            $this->assertNotEmpty($day['reason']);
        }
    }

    /**
     * d) Auditorium with lead time 5 (for example D502 with 7 days):
     *    dates before earliestBookableDate are closed_lead_time and dates on/after earliestBookableDate are available.
     */
    public function test_d_auditorium_lead_time_statuses(): void
    {
        $audCat = RoomCategory::where('is_auditorium', true)->firstOrFail();
        $d502 = Room::where('code', 'D502')->first()
            ?? Room::where('category_id', $audCat->id)->firstOrFail();
        $d502->roomBookings()->delete();

        // 1. Auditorium with lead_time_days = 5 (earliest = 2026-12-03)
        $d502->update(['lead_time_days' => 5, 'status' => Room::AVAILABLE]);
        $res5 = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $d502->id,
            'month' => '2026-12',
        ]));
        $res5->assertStatus(200);
        $days5 = collect($res5->json('days'))->keyBy('date');
        $this->assertSame('closed_lead_time', $days5->get('2026-12-02')['status']);
        $this->assertSame('available', $days5->get('2026-12-03')['status']);
        $this->assertSame('available', $days5->get('2026-12-08')['status']);

        // 2. D502 with lead_time_days = 8 (so 2026-12-05 is closed_lead_time and 2026-12-08 is available)
        $d502->update(['lead_time_days' => 8, 'status' => Room::AVAILABLE]);
        $res8 = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $d502->id,
            'month' => '2026-12',
        ]));
        $res8->assertStatus(200);
        $days8 = collect($res8->json('days'))->keyBy('date');
        $this->assertSame('closed_lead_time', $days8->get('2026-12-05')['status']);
        $this->assertSame('available', $days8->get('2026-12-08')['status']);
    }

    /**
     * e) Invalid month (for example 2026-13) returns 422.
     */
    public function test_e_invalid_month_returns_422(): void
    {
        $response = $this->actingAs($this->requester)->getJson(route('rooms.calendar', [
            'room' => $this->classroom->id,
            'month' => '2026-13',
        ]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['month']);
    }

    /**
     * f) rooms.day for a closed date returns the reason and no bookable slots.
     */
    public function test_f_rooms_day_for_closed_date_returns_reason_and_no_bookable_slots(): void
    {
        // Closed due to lead time (2026-11-29)
        $resLead = $this->actingAs($this->requester)->getJson(route('rooms.day', [
            'room' => $this->classroom->id,
            'date' => '2026-11-29',
        ]));
        $resLead->assertStatus(200);
        $resLead->assertJsonPath('bookable', false);
        $resLead->assertJsonPath('status', 'closed_lead_time');
        $this->assertNotEmpty($resLead->json('reason'));
        $this->assertEmpty($resLead->json('slots'));

        // Closed due to one-month window (2027-01-05)
        $resWindow = $this->actingAs($this->requester)->getJson(route('rooms.day', [
            'room' => $this->classroom->id,
            'date' => '2027-01-05',
        ]));
        $resWindow->assertStatus(200);
        $resWindow->assertJsonPath('bookable', false);
        $resWindow->assertJsonPath('status', 'closed_window');
        $this->assertNotEmpty($resWindow->json('reason'));
        $this->assertEmpty($resWindow->json('slots'));
    }

    /**
     * g) A guest gets redirected to login, not JSON data.
     */
    public function test_g_guest_gets_redirected_to_login(): void
    {
        $resCal = $this->get(route('rooms.calendar', [
            'room' => $this->classroom->id,
            'month' => '2026-12',
        ]));
        $resCal->assertRedirect(route('login'));

        $resDay = $this->get(route('rooms.day', [
            'room' => $this->classroom->id,
            'date' => '2026-12-01',
        ]));
        $resDay->assertRedirect(route('login'));
    }

    /**
     * h) Refreshing on ?month=2027-01 opens on January 2027 in closed-window state,
     *    and prev/next controls are <button type="button"> elements.
     */
    public function test_h_refresh_on_month_2027_01_opens_january_in_closed_window_state(): void
    {
        $response = $this->actingAs($this->requester)->get(route('rooms.show', [
            'room' => $this->classroom->id,
            'month' => '2027-01',
        ]));

        $response->assertStatus(200);
        $response->assertSee('January 2027');
        $response->assertSee('id="calPrevMonthBtn"', false);
        $response->assertSee('id="calNextMonthBtn"', false);
        $response->assertSee('data-target-month="2026-12"', false);
        $response->assertSee('data-target-month="2027-02"', false);
        $response->assertSee('This date is outside the allowed booking window');
        $response->assertSee('window.history.replaceState', false);
        $response->assertDontSee('window.history.pushState', false);
    }
}
