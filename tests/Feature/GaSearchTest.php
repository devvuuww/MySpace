<?php

namespace Tests\Feature;

use App\Models\BookingEquipment;
use App\Models\EquipmentItem;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class GaSearchTest extends TestCase
{
    use DatabaseTransactions;

    protected function createGaStaff(): User
    {
        return User::where('role', User::GA_STAFF)->first() ?? User::create([
            'name' => 'GA Search Tester',
            'email' => 'ga.search.tester@uph.edu',
            'role' => User::GA_STAFF,
            'is_profile_complete' => true,
        ]);
    }

    protected function createRequester(): User
    {
        return User::where('role', User::REQUESTER)->first() ?? User::create([
            'name' => 'Requester Search Tester',
            'email' => 'req.search.tester@student.uph.edu',
            'role' => User::REQUESTER,
            'is_profile_complete' => true,
        ]);
    }

    /**
     * a) Equipment: searching "bunga" returns only items whose name or detail contains "bunga" (case-insensitive).
     *    The count line shows the right numbers.
     */
    public function test_a_equipment_search_bunga_matches_name_or_detail_and_shows_count_line(): void
    {
        $ga = $this->createGaStaff();

        BookingEquipment::query()->delete();
        EquipmentItem::query()->delete();

        EquipmentItem::create([
            'standard_name' => 'Bunga Meja Segar',
            'detail' => 'Rangkaian mawar putih',
            'category' => 'Decoration',
            'total_stock' => 5,
            'is_active' => true,
        ]);
        EquipmentItem::create([
            'standard_name' => 'Vas Kaca',
            'detail' => 'Untuk BUNGA podium utama',
            'category' => 'Decoration',
            'total_stock' => 3,
            'is_active' => true,
        ]);
        EquipmentItem::create([
            'standard_name' => 'Kursi Futura',
            'detail' => 'Kursi besi standar',
            'category' => 'Furniture',
            'total_stock' => 50,
            'is_active' => true,
        ]);

        $response = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'bunga']));
        $response->assertStatus(200);

        $items = $response->viewData('equipment');
        $this->assertSame(2, $items->total());

        foreach ($items as $item) {
            $haystack = mb_strtolower($item->standard_name . ' ' . ($item->detail ?? '') . ' ' . $item->category);
            $this->assertStringContainsString('bunga', $haystack);
        }

        $response->assertSee('Showing 2 of 3 equipment items for "bunga"', false);
        $response->assertDontSee('Kursi Futura');
    }

    /**
     * b) Equipment: searching by category "Decoration" returns only items in that category.
     */
    public function test_b_equipment_search_by_category_decoration_returns_only_items_in_that_category(): void
    {
        $ga = $this->createGaStaff();

        BookingEquipment::query()->delete();
        EquipmentItem::query()->delete();

        EquipmentItem::create([
            'standard_name' => 'Mini Garden',
            'detail' => 'Taman panggung',
            'category' => 'Decoration',
            'total_stock' => 2,
            'is_active' => true,
        ]);
        EquipmentItem::create([
            'standard_name' => 'Tiang Pembatas',
            'detail' => 'Tali bludru merah',
            'category' => 'Decoration',
            'total_stock' => 10,
            'is_active' => true,
        ]);
        EquipmentItem::create([
            'standard_name' => 'Wireless Microphone',
            'detail' => 'Shure UHF',
            'category' => 'Audio',
            'total_stock' => 8,
            'is_active' => true,
        ]);

        $response = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'Decoration']));
        $response->assertStatus(200);

        $items = $response->viewData('equipment');
        $this->assertSame(2, $items->total());
        foreach ($items as $item) {
            $this->assertSame('Decoration', $item->category);
        }
        $response->assertDontSee('Wireless Microphone');
    }

    /**
     * c) Equipment: searching "%" returns zero results, not all items, because the wildcard is escaped.
     */
    public function test_c_equipment_search_percent_wildcard_is_escaped_and_returns_zero_results(): void
    {
        $ga = $this->createGaStaff();

        EquipmentItem::create([
            'standard_name' => 'Speaker Aktif',
            'detail' => 'Yamaha 500W',
            'category' => 'Audio',
            'total_stock' => 4,
            'is_active' => true,
        ]);

        $response = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => '%']));
        $response->assertStatus(200);

        $items = $response->viewData('equipment');
        $this->assertSame(0, $items->total());
        $response->assertSee('No equipment matches "%".', false);
    }

    /**
     * d) Rooms: searching "b210" returns the B210A to B210E rooms.
     *    Searching "Auditorium" returns rooms whose category is Auditorium.
     */
    public function test_d_rooms_search_b210_and_auditorium_category(): void
    {
        $ga = $this->createGaStaff();

        $classroomCat = RoomCategory::firstOrCreate(
            ['code' => 'CLASSROOM'],
            ['name' => 'Classroom', 'is_auditorium' => false, 'requires_checkin' => true]
        );
        $auditoriumCat = RoomCategory::firstOrCreate(
            ['code' => 'AUDITORIUM'],
            ['name' => 'Auditorium', 'is_auditorium' => true, 'requires_checkin' => false]
        );

        foreach (['B210A', 'B210B', 'B210C', 'B210D', 'B210E'] as $code) {
            Room::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $code,
                    'building' => 'Building B',
                    'category_id' => $classroomCat->id,
                    'capacity' => 50,
                    'dimensions' => '8m x 10m',
                    'operating_hours' => '07:00 - 17:00 WIB',
                    'lead_time_days' => 3,
                    'status' => Room::AVAILABLE,
                ]
            );
        }

        Room::firstOrCreate(
            ['code' => 'D501'],
            [
                'name' => 'D501',
                'building' => 'Building D',
                'category_id' => $auditoriumCat->id,
                'capacity' => 300,
                'dimensions' => '20m x 25m',
                'operating_hours' => '07:00 - 17:00 WIB',
                'lead_time_days' => 7,
                'status' => Room::AVAILABLE,
            ]
        );

        // Search "b210"
        $resB210 = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'b210']));
        $resB210->assertStatus(200);
        $b210Rooms = $resB210->viewData('rooms');
        $codes = $b210Rooms->pluck('code')->all();
        foreach (['B210A', 'B210B', 'B210C', 'B210D', 'B210E'] as $expectedCode) {
            $this->assertContains($expectedCode, $codes);
        }

        // Search "Auditorium"
        $resAud = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'Auditorium']));
        $resAud->assertStatus(200);
        $audRooms = $resAud->viewData('rooms');
        $this->assertGreaterThan(0, $audRooms->total());
        foreach ($audRooms as $room) {
            $matchesRoomOrCat = stripos($room->name, 'Auditorium') !== false
                || stripos($room->code, 'Auditorium') !== false
                || stripos($room->building, 'Auditorium') !== false
                || stripos((string) $room->category?->name, 'Auditorium') !== false;
            $this->assertTrue($matchesRoomOrCat);
        }
    }

    /**
     * e) Rooms: searching "Building B" matches rooms in building B.
     */
    public function test_e_rooms_search_building_b_matches_rooms_in_building_b(): void
    {
        $ga = $this->createGaStaff();
        $cat = RoomCategory::firstOrCreate(
            ['code' => 'CLASSROOM'],
            ['name' => 'Classroom', 'is_auditorium' => false, 'requires_checkin' => true]
        );

        Room::firstOrCreate(
            ['code' => 'B999'],
            [
                'name' => 'B999',
                'building' => 'Building B',
                'category_id' => $cat->id,
                'capacity' => 40,
                'dimensions' => '8m x 8m',
                'operating_hours' => '07:00 - 17:00 WIB',
                'lead_time_days' => 3,
                'status' => Room::AVAILABLE,
            ]
        );

        $response = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'Building B']));
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $this->assertGreaterThan(0, $rooms->total());
        foreach ($rooms as $room) {
            $this->assertStringContainsStringIgnoringCase('Building B', $room->building);
        }
    }

    /**
     * f) A search with no results shows the empty-state message and the "Clear search" link.
     */
    public function test_f_search_with_no_results_shows_empty_state_and_clear_search_link(): void
    {
        $ga = $this->createGaStaff();

        $eqRes = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'xyznonexistent999']));
        $eqRes->assertStatus(200);
        $eqRes->assertSee('No equipment matches "xyznonexistent999".', false);
        $eqRes->assertSee('Clear search');

        $roomRes = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'xyznonexistent999']));
        $roomRes->assertStatus(200);
        $roomRes->assertSee('No rooms match "xyznonexistent999".', false);
        $roomRes->assertSee('Clear search');
    }

    /**
     * g) Pagination: with 25 matching items, page 2 keeps q in its links.
     */
    public function test_g_pagination_with_25_matching_items_keeps_q_on_page_2(): void
    {
        $ga = $this->createGaStaff();

        for ($i = 1; $i <= 25; $i++) {
            EquipmentItem::create([
                'standard_name' => sprintf('PaginatedTestItem %02d', $i),
                'detail' => 'Batch pagination item',
                'category' => 'PaginationCategory',
                'total_stock' => 10,
                'is_active' => true,
            ]);
        }

        $page1 = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'PaginatedTestItem']));
        $page1->assertStatus(200);
        $paginator1 = $page1->viewData('equipment');
        $this->assertSame(25, $paginator1->total());
        $this->assertCount(20, $paginator1->items());
        $page1->assertSee('q=PaginatedTestItem', false);

        $page2 = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'PaginatedTestItem', 'page' => 2]));
        $page2->assertStatus(200);
        $paginator2 = $page2->viewData('equipment');
        $this->assertCount(5, $paginator2->items());
        $page2->assertSee('q=PaginatedTestItem', false);
    }

    /**
     * h) A requester gets 403 on both pages (the existing role checks must still apply).
     */
    public function test_h_requester_gets_403_on_both_pages(): void
    {
        $requester = $this->createRequester();

        $this->actingAs($requester)->get(route('ga.equipment.index', ['q' => 'bunga']))->assertStatus(403);
        $this->actingAs($requester)->get(route('ga.rooms.index', ['q' => 'B210']))->assertStatus(403);
    }

    /**
     * i) Deactivate on a search result returns to the same search (the redirect keeps q).
     */
    public function test_i_deactivate_on_search_result_redirects_back_keeping_q(): void
    {
        $ga = $this->createGaStaff();

        $item = EquipmentItem::create([
            'standard_name' => 'Bunga Anggrek Ungu',
            'detail' => 'Pot keramik putih',
            'category' => 'Decoration',
            'total_stock' => 4,
            'is_active' => true,
        ]);

        $searchUrl = route('ga.equipment.index', ['q' => 'bunga']);

        $response = $this->actingAs($ga)
            ->from($searchUrl)
            ->post(route('ga.equipment.deactivate', $item));

        $response->assertRedirect($searchUrl);
        $this->assertFalse($item->fresh()->is_active);
    }

    /**
     * j) Step 7 verification on seeded master data:
     *    - /ga/equipment?q=bunga shows "Showing 3 of 101 equipment items for "bunga"" and clear link brings back full list
     *    - /ga/rooms?q=B210 shows B210A to B210E; ?q=xyz shows empty state
     *    - Deactivating a room from ?q=B210 redirects back to /ga/rooms?q=B210
     *    - Print QR button on B210A opens the room QR page
     */
    public function test_j_step_7_scenarios_on_seeded_master_data_and_print_qr(): void
    {
        $ga = $this->createGaStaff();

        // 1. /ga/equipment?q=bunga
        $eqBunga = $this->actingAs($ga)->get(route('ga.equipment.index', ['q' => 'bunga']));
        $eqBunga->assertStatus(200);
        $eqBunga->assertSee('Showing 3 of 101 equipment items for "bunga"', false);
        $eqBunga->assertSee('aria-label="Clear search"', false);
        $eqBunga->assertDontSee("addEventListener('input'", false);

        // Clear link brings back full list
        $eqFull = $this->actingAs($ga)->get(route('ga.equipment.index'));
        $eqFull->assertStatus(200);
        $eqFull->assertSee('101 equipment items', false);
        $this->assertCount(20, $eqFull->viewData('equipment')->items());

        // 2. /ga/rooms?q=B210
        $roomsB210 = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'B210']));
        $roomsB210->assertStatus(200);
        $roomsB210->assertSee('Showing 5 of 26 rooms for "B210"', false);
        $roomsB210->assertDontSee("addEventListener('input'", false);
        foreach (['B210A', 'B210B', 'B210C', 'B210D', 'B210E'] as $code) {
            $roomsB210->assertSee($code);
        }

        // /ga/rooms?q=xyz empty state
        $roomsXyz = $this->actingAs($ga)->get(route('ga.rooms.index', ['q' => 'xyz']));
        $roomsXyz->assertStatus(200);
        $roomsXyz->assertSee('No rooms match "xyz".', false);
        $roomsXyz->assertSee('Clear search');

        // 3. Deactivate room from search result keeps q
        $b210a = Room::where('code', 'B210A')->firstOrFail();
        $roomSearchUrl = route('ga.rooms.index', ['q' => 'B210']);
        $deactRoomRes = $this->actingAs($ga)->from($roomSearchUrl)->post(route('ga.rooms.deactivate', $b210a));
        $deactRoomRes->assertRedirect($roomSearchUrl);

        // 4. Print QR still opens the room QR page
        $qrRes = $this->actingAs($ga)->get(route('ga.rooms.qr', $b210a));
        $qrRes->assertStatus(200);
        $qrRes->assertSee($b210a->name);
    }
}
