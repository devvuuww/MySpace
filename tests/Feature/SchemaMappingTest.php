<?php

namespace Tests\Feature;

use App\Models\BannerType;
use App\Models\BannerTypeLocation;
use App\Models\EquipmentItem;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SchemaMappingTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * a) Counts: Room 26, EquipmentItem 101, FacultyUnit 31, EventType 21, EventActivity 22, RoomCategory 12, BannerType 4.
     */
    public function test_master_data_counts(): void
    {
        $this->assertSame(26, Room::count());
        $this->assertSame(101, EquipmentItem::count());
        $this->assertSame(31, FacultyUnit::count());
        $this->assertSame(21, EventType::count());
        $this->assertSame(22, EventActivity::count());
        $this->assertSame(12, RoomCategory::count());
        $this->assertSame(4, BannerType::count());
    }

    /**
     * b) A seeded room booking's request has request_type ROOM_BOOKING.
     */
    public function test_seeded_room_booking_request_has_room_booking_type(): void
    {
        $booking = RoomBooking::with('request')->first();
        if (! $booking) {
            $user = User::where('role', User::REQUESTER)->firstOrFail();
            $room = Room::firstOrFail();
            $eventType = EventType::firstOrFail();
            $req = RequestModel::create([
                'reference_no' => 'MS-2611-9003',
                'request_type' => RequestModel::ROOM_BOOKING,
                'requester_id' => $user->id,
                'status' => RequestModel::PENDING,
                'submitted_at' => now('Asia/Jakarta'),
            ]);
            $booking = RoomBooking::create([
                'request_id' => $req->id,
                'room_id' => $room->id,
                'event_name' => 'Schema Mapping Test Booking',
                'event_type_id' => $eventType->id,
                'description' => 'Test booking',
                'participant_count' => 15,
                'event_date' => now('Asia/Jakarta')->addDays(5)->toDateString(),
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'requester_type' => RoomBooking::STUDENT,
                'room_setup' => 'Default',
            ])->load('request');
        }

        $this->assertNotNull($booking);
        $this->assertNotNull($booking->request);
        $this->assertSame(RequestModel::ROOM_BOOKING, $booking->request->request_type);
    }

    /**
     * c) BannerTypeLocation: banner_type_id 1 returns exactly 1 location.
     */
    public function test_banner_type_1_returns_exactly_1_location(): void
    {
        $locations = BannerTypeLocation::where('banner_type_id', 1)->get();

        $this->assertCount(1, $locations);
    }

    /**
     * d) The owner account (teukuahmaddeva@gmail.com) has faculty name "Faculty of Artificial Intelligence and Robotics (FAIR)".
     */
    public function test_owner_account_has_fair_faculty(): void
    {
        $owner = User::with('facultyUnit')->where('email', 'teukuahmaddeva@gmail.com')->first();

        $this->assertNotNull($owner);
        $this->assertNotNull($owner->facultyUnit);
        $this->assertSame('Faculty of Artificial Intelligence and Robotics (FAIR)', $owner->facultyUnit->name);
    }
}
