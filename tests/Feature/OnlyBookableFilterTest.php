<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\EventType;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\Violation;
use App\Support\RoomBookability;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class OnlyBookableFilterTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-11-28 10:00:00', 'Asia/Jakarta'));

        Blacklist::query()->delete();
        Violation::query()->delete();

        $this->requester = User::where('role', User::REQUESTER)
            ->where('is_profile_complete', true)
            ->where('is_active', true)
            ->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * a) Without bookable, Home lists B112 (its row says "Not bookable until 03 Dec 2026" for a date in early December).
     */
    public function test_a_without_bookable_home_lists_b112_with_not_bookable_until_03_dec_2026(): void
    {
        $b112 = Room::where('code', 'B112')->firstOrFail();
        $this->assertSame(5, (int) $b112->lead_time_days);

        $response = $this->actingAs($this->requester)->get('/?date=2026-12-01');
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $this->assertTrue($rooms->contains('id', $b112->id));
        $response->assertSee('B112 - PELITA HALL');
        $response->assertSee('Not bookable until 03 Dec 2026');
    }

    /**
     * b) With bookable=1 on 1 Dec 2026, B112 is not listed, and classrooms are listed.
     */
    public function test_b_with_bookable_on_1_dec_2026_b112_is_not_listed_and_classrooms_are_listed(): void
    {
        $b112 = Room::where('code', 'B112')->firstOrFail();
        $b210a = Room::where('code', 'B210A')->firstOrFail();
        $b139 = Room::where('code', 'B139')->firstOrFail();

        $response = $this->actingAs($this->requester)->get('/?date=2026-12-01&bookable=1');
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $this->assertFalse($rooms->contains('id', $b112->id));
        $this->assertTrue($rooms->contains('id', $b210a->id));
        $this->assertTrue($rooms->contains('id', $b139->id));

        $response->assertDontSee('B112 - PELITA HALL');
        $response->assertSee('B210A - THEORY CLASSROOM');
    }

    /**
     * c) With bookable=1 on 3 Dec 2026, B112 is listed.
     */
    public function test_c_with_bookable_on_3_dec_2026_b112_is_listed(): void
    {
        $b112 = Room::where('code', 'B112')->firstOrFail();
        RoomBooking::where('room_id', $b112->id)->whereDate('event_date', '2026-12-03')->delete();

        $response = $this->actingAs($this->requester)->get('/?date=2026-12-03&bookable=1');
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $this->assertTrue($rooms->contains('id', $b112->id));
        $response->assertSee('B112 - PELITA HALL');
    }

    /**
     * d) A room with status UNDER_RENOVATION is not listed with bookable=1.
     */
    public function test_d_room_with_status_under_renovation_is_not_listed_with_bookable_1(): void
    {
        $b352 = Room::where('code', 'B352')->firstOrFail();
        $b352->update(['status' => Room::UNDER_RENOVATION]);

        $this->assertFalse(RoomBookability::forDate($b352, Carbon::parse('2026-12-03', 'Asia/Jakarta')));

        $homeRes = $this->actingAs($this->requester)->get('/?date=2026-12-03&bookable=1');
        $homeRes->assertStatus(200);
        $this->assertFalse($homeRes->viewData('rooms')->contains('id', $b352->id));
        $homeRes->assertDontSee($b352->name);

        $roomsRes = $this->actingAs($this->requester)->get('/rooms?date=2026-12-03&bookable=1');
        $roomsRes->assertStatus(200);
        $this->assertFalse($roomsRes->viewData('rooms')->contains('id', $b352->id));
        $roomsRes->assertDontSee($b352->name);
    }

    /**
     * e) A room whose only free time is shorter than 30 minutes is not listed with bookable=1.
     */
    public function test_e_room_whose_only_free_time_is_shorter_than_30_minutes_is_not_listed_with_bookable_1(): void
    {
        $b210a = Room::where('code', 'B210A')->firstOrFail();
        $b210a->update([
            'status' => Room::AVAILABLE,
            'lead_time_days' => 3,
            'operating_hours' => '07:00 - 21:00',
        ]);

        $dateStr = '2026-12-03';
        RoomBooking::where('room_id', $b210a->id)->whereDate('event_date', $dateStr)->delete();

        $eventType = EventType::orderBy('id')->first() ?? EventType::create([
            'code' => 'SEM_OBF',
            'name' => 'Seminar',
        ]);

        // Approved booking from 07:00 to 20:45 leaves only 15 minutes (20:45-21:00) free
        $req = RequestModel::create([
            'reference_no' => 'MS-2611-9801',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $b210a->id,
            'event_name' => 'Almost Full Day Event',
            'event_type_id' => $eventType->id,
            'description' => 'Leaves only 15 minutes free at end of day',
            'participant_count' => 30,
            'event_date' => $dateStr,
            'start_time' => '07:00:00',
            'end_time' => '20:45:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $this->assertFalse(RoomBookability::forDate($b210a, Carbon::parse($dateStr, 'Asia/Jakarta')));

        $homeRes = $this->actingAs($this->requester)->get("/?date={$dateStr}&bookable=1");
        $homeRes->assertStatus(200);
        $this->assertFalse($homeRes->viewData('rooms')->contains('id', $b210a->id));
        $homeRes->assertDontSee('B210A - THEORY CLASSROOM');
    }

    /**
     * f) The count shown matches the number of rows listed.
     */
    public function test_f_count_shown_matches_number_of_rows_listed(): void
    {
        $response = $this->actingAs($this->requester)->get('/?date=2026-12-01&bookable=1');
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $bookableCount = $response->viewData('bookableCount');

        $this->assertGreaterThan(0, $rooms->count());
        $this->assertSame($rooms->count(), $bookableCount);
        $response->assertSee('<span class="whitespace-nowrap font-medium text-sm">Bookable</span>', false);
        $response->assertSee("{$bookableCount} bookable");
        $response->assertDontSee('Only bookable');
        $response->assertDontSee('rooms bookable');
        $response->assertSee('w-11 h-6 flex-shrink-0 rounded-full', false);
        $response->assertSee('peer-checked:bg-[#6D28D9]', false);
        $response->assertSee('translate-x-5', false);
        $response->assertSee('focus-visible:ring-2', false);
        $response->assertSee("history.scrollRestoration = 'manual'", false);
        $response->assertSee("'myspace-scroll-' + window.location.pathname", false);

        $html = $response->getContent();
        if (preg_match('/<tbody[^>]*>(.*?)<\/tbody>/s', $html, $m)) {
            $rowCount = preg_match_all('/<tr\b/i', $m[1]);
            $this->assertSame($rooms->count(), $rowCount);
        } else {
            $this->fail('Schedule table tbody not found.');
        }
    }

    /**
     * g) The Rooms list applies the same rule: the same rooms are listed as on Home for the same date.
     */
    public function test_g_rooms_list_applies_same_rule_as_home_for_same_date(): void
    {
        foreach (['2026-12-01', '2026-12-03'] as $dateStr) {
            $homeRes = $this->actingAs($this->requester)->get("/?date={$dateStr}&bookable=1");
            $homeRes->assertStatus(200);

            $roomsRes = $this->actingAs($this->requester)->get("/rooms?date={$dateStr}&bookable=1");
            $roomsRes->assertStatus(200);

            $homeRoomIds = $homeRes->viewData('rooms')->pluck('id')->values()->all();
            $roomsListIds = $roomsRes->viewData('rooms')->pluck('id')->values()->all();

            $this->assertSame($homeRoomIds, $roomsListIds);
            $this->assertSame($homeRes->viewData('bookableCount'), $roomsRes->viewData('bookableCount'));
        }
    }

    /**
     * h) The toggle keeps other filters (date, category, capacity) when switched on.
     */
    public function test_h_toggle_keeps_other_filters_date_category_capacity_when_switched_on(): void
    {
        $params = [
            'date' => '2026-12-01',
            'category' => 'CLASSROOM',
            'capacity' => '50',
            'bookable' => '1',
        ];

        $roomsRes = $this->actingAs($this->requester)->get(route('rooms.index', $params));
        $roomsRes->assertStatus(200);

        $rooms = $roomsRes->viewData('rooms');
        $this->assertNotEmpty($rooms);

        foreach ($rooms as $room) {
            $this->assertSame('CLASSROOM', $room->category->code);
            $this->assertGreaterThanOrEqual(50, (int) $room->capacity);
            $this->assertTrue(RoomBookability::forDate($room, Carbon::parse('2026-12-01', 'Asia/Jakarta')));
        }

        // B139 has capacity 40 (< 50), so it must be excluded by capacity filter
        $b139 = Room::where('code', 'B139')->firstOrFail();
        $this->assertFalse($rooms->contains('id', $b139->id));

        // Empty state check when no room is bookable on a date outside the window
        $emptyRes = $this->actingAs($this->requester)->get('/rooms?date=2027-02-01&bookable=1');
        $emptyRes->assertStatus(200);
        $emptyRes->assertSee('No rooms are bookable on this date. Try another date.');
        $emptyRes->assertSee(route('rooms.index', ['date' => '2027-02-01']), false);
    }
}
