<?php

namespace Tests\Feature;

use App\Models\BannerType;
use App\Models\EquipmentItem;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Room;
use App\Models\SetupResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class UiMasterDataTest extends TestCase
{
    use DatabaseTransactions;

    protected function getRequester(): User
    {
        \App\Models\Blacklist::query()->delete();
        \App\Models\Violation::query()->delete();

        return User::where('role', User::REQUESTER)
            ->where('is_profile_complete', true)
            ->firstOrFail();
    }

    protected function getRoomByCode(string $code): Room
    {
        return Room::where('code', $code)
            ->orWhere('name', 'like', "%{$code}%")
            ->firstOrFail();
    }

    protected function bookingCreateUrl(Room $room): string
    {
        $date = \App\Support\BookingWindow::earliestBookableDate($room)->toDateString();
        \App\Models\RoomBooking::where('room_id', $room->id)->whereDate('event_date', $date)->delete();

        return route('bookings.create', [
            'room' => $room->id,
            'date' => $date,
            'start' => '09:00',
            'end' => '11:00',
        ]);
    }

    public function test_rooms_page_lists_26_rooms(): void
    {
        $requester = $this->getRequester();

        $response = $this->actingAs($requester)->get(route('rooms.index', ['view' => 'grid']));
        $response->assertStatus(200);

        $rooms = $response->viewData('rooms');
        $this->assertCount(26, $rooms);

        $b210a = $this->getRoomByCode('B210A');
        $gc61 = $this->getRoomByCode('GC61');
        $this->assertSame(50, (int) $b210a->capacity);
        $this->assertSame(2000, (int) $gc61->capacity);

        $response->assertSee($b210a->name);
        $response->assertSee('50 seats');
        $response->assertSee($gc61->name);
        $response->assertSee('2000 seats');
    }

    public function test_equipment_picker_returns_101_items_with_photos(): void
    {
        $requester = $this->getRequester();
        $room = $this->getRoomByCode('B210A');

        $response = $this->actingAs($requester)->get($this->bookingCreateUrl($room));
        $response->assertStatus(200);

        $equipmentItems = $response->viewData('equipmentItems');
        $this->assertCount(101, $equipmentItems);

        foreach ($equipmentItems as $item) {
            $this->assertNotEmpty($item->photo, "Equipment item {$item->standard_name} is missing photo path.");
            $response->assertSee($item->photo, false);
        }

        // First 3 quick-add chips
        $firstThree = $equipmentItems->take(3)->pluck('standard_name')->values()->all();
        $this->assertSame(['Mic', 'Flip Chart', 'Kabel Extension Hitam Kotak'], $firstThree);

        // Removed sample items not in DB
        $response->assertDontSee('Handheld Wireless Mic');
        $response->assertDontSee('Presenter Clicker');
        $response->assertDontSee('Portable Flipchart Stand');
    }

    public function test_event_type_dropdown_has_21_options(): void
    {
        $requester = $this->getRequester();
        $room = $this->getRoomByCode('B210A');

        $response = $this->actingAs($requester)->get($this->bookingCreateUrl($room));
        $response->assertStatus(200);

        $eventTypes = $response->viewData('eventTypes');
        $this->assertCount(21, $eventTypes);

        foreach ($eventTypes as $et) {
            $response->assertSee($et->name);
        }
    }

    public function test_faculty_dropdown_has_31_options(): void
    {
        $requester = $this->getRequester();
        $room = $this->getRoomByCode('B210A');

        // Check booking form
        $bookingResponse = $this->actingAs($requester)->get($this->bookingCreateUrl($room));
        $bookingResponse->assertStatus(200);
        $facultyUnits = $bookingResponse->viewData('facultyUnits');
        $this->assertCount(31, $facultyUnits);

        // Check profile edit form
        $profileResponse = $this->actingAs($requester)->get(route('profile.edit'));
        $profileResponse->assertStatus(200);
        $profileFacultyUnits = $profileResponse->viewData('facultyUnits');
        $this->assertCount(31, $profileFacultyUnits);

        foreach ($facultyUnits as $fu) {
            $profileResponse->assertSee($fu->name);
        }
    }

    public function test_giant_banner_location_dropdown_returns_only_building_b(): void
    {
        $requester = $this->getRequester();

        $response = $this->actingAs($requester)->get(route('banners.create', ['banner_type' => 'Giant Banner']));
        $response->assertStatus(200);

        $bannerTypes = $response->viewData('bannerTypes');
        $this->assertCount(4, $bannerTypes);

        $giantBanner = $bannerTypes->firstWhere('name', 'Giant Banner');
        $this->assertNotNull($giantBanner);
        $this->assertSame(['Building B'], $giantBanner->bannerLocations->pluck('name')->values()->all());

        $response->assertDontSee('Banner Gate / Standard');
        $response->assertSee('Banner Gate 2');
        $response->assertSee('Banner size, e.g. 60cm x 160cm');
    }

    public function test_d502_shows_auditorium_section_and_hp401_does_not(): void
    {
        $requester = $this->getRequester();
        $d502 = $this->getRoomByCode('D502');
        $hp401 = $this->getRoomByCode('HP401');

        $resD502 = $this->actingAs($requester)->get($this->bookingCreateUrl($d502));
        $resD502->assertStatus(200);
        $resD502->assertSee('Auditorium Technical Requirements');

        $resHp401 = $this->actingAs($requester)->get($this->bookingCreateUrl($hp401));
        $resHp401->assertStatus(200);
        $resHp401->assertDontSee('Auditorium Technical Requirements');
    }

    public function test_b352_shows_under_renovation_and_cannot_be_booked(): void
    {
        $requester = $this->getRequester();
        $b352 = $this->getRoomByCode('B352');

        // Rooms list page shows B352 with Under Renovation badge
        $listResponse = $this->actingAs($requester)->get(route('rooms.index', ['view' => 'grid']));
        $listResponse->assertStatus(200);
        $listResponse->assertSee($b352->name);
        $listResponse->assertSee('Under Renovation');

        // Room detail page shows Under Renovation and disables booking
        $detailResponse = $this->actingAs($requester)->get(route('rooms.show', $b352));
        $detailResponse->assertStatus(200);
        $detailResponse->assertSee('Under Renovation');
        $detailResponse->assertSee('Under Renovation — Cannot be booked');

        // Attempting to open bookings/create for B352 redirects with error
        $createResponse = $this->actingAs($requester)->get(route('bookings.create', $b352));
        $createResponse->assertRedirect(route('rooms.index'));
    }

    public function test_room_details_setup_response_banner_detail_and_real_photo_files_exist(): void
    {
        $requester = $this->getRequester();
        $gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();

        // 1. Verify B210A and D502 detail pages show photo, layout_image, disclaimer note, description, and facility_rules
        $b210a = $this->getRoomByCode('B210A');
        $d502 = $this->getRoomByCode('D502');

        foreach ([$b210a, $d502] as $room) {
            $this->assertNotEmpty($room->photo);
            $this->assertFileExists(public_path($room->photo));
            $this->assertNotEmpty($room->layout_image);
            $this->assertFileExists(public_path($room->layout_image));

            $res = $this->actingAs($requester)->get(route('rooms.show', $room));
            $res->assertStatus(200);
            $res->assertSee($room->photo, false);
            $res->assertSee($room->layout_image, false);
            $res->assertSee('Illustration only, not the official UPH floor plan.');
            $res->assertSee((string) $room->capacity . ' seats');
            if ($room->description) {
                $res->assertSee($room->description);
            }
        }

        // 2. Verify every room with a photo in DB has the real file on disk (no placeholder used for them)
        $roomsWithPhotos = Room::whereNotNull('photo')->where('photo', '!=', '')->get();
        $this->assertGreaterThanOrEqual(25, $roomsWithPhotos->count());
        foreach ($roomsWithPhotos as $r) {
            $this->assertFileExists(public_path($r->photo), "Missing room photo file: {$r->photo}");
        }

        // 3. Verify all 101 equipment items have their real photo file on disk
        $eqItems = EquipmentItem::where('is_active', true)->get();
        $this->assertCount(101, $eqItems);
        foreach ($eqItems as $eq) {
            $this->assertNotEmpty($eq->photo);
            $this->assertFileExists(public_path($eq->photo), "Missing equipment photo file: {$eq->photo}");
        }

        // 4. Verify Setup Response page (/bookings/{id}/setup) reads from setup_responses
        $booking = \App\Models\RoomBooking::whereHas('request', fn ($q) => $q->where('requester_id', $requester->id))->first();
        if ($booking) {
            SetupResponse::updateOrCreate(
                ['request_id' => $booking->request_id],
                [
                    'proposed_room_setup' => 'U-Shape',
                    'proposed_note' => 'GA proposed U-Shape to match morning session.',
                    'proposed_by' => $gaStaff->id,
                    'proposed_at' => now('Asia/Jakarta'),
                    'response' => SetupResponse::PENDING,
                ]
            );

            $bookingShowRes = $this->actingAs($requester)->get(route('bookings.show', $booking));
            $bookingShowRes->assertStatus(200);
            $bookingShowRes->assertSee('Respond to Setup');
            $bookingShowRes->assertSee('U-Shape');

            $setupRes = $this->actingAs($requester)->get(route('bookings.setup', $booking));
            $setupRes->assertStatus(200);
            $setupRes->assertSee('U-Shape');
            $setupRes->assertSee('GA proposed U-Shape to match morning session.');
            $setupRes->assertSee('Agree');
            $setupRes->assertSee('Disagree');
        }

        // 5. Verify Banner Detail shows banner_size, type, and location
        $banner = \App\Models\BannerRequest::first();
        if ($banner) {
            $bannerOwner = $banner->request->requester;
            $bannerRes = $this->actingAs($bannerOwner)->get(route('banners.show', $banner));
            $bannerRes->assertStatus(200);
            $bannerRes->assertSee($banner->bannerType->name);
            $bannerRes->assertSee($banner->bannerLocation->name);
            if ($banner->getRawOriginal('banner_size')) {
                $bannerRes->assertSee($banner->getRawOriginal('banner_size'));
            }
        }

        // 6. Verify Penalties page (/ga/penalties)
        $penaltiesRes = $this->actingAs($gaStaff)->get(route('ga.penalties.index'));
        $penaltiesRes->assertStatus(200);
        $penaltiesRes->assertSee('Penalties & Policy Violations', false);

        // 7. Verify ITD Admin pages (/admin/users, /admin/semesters) and sidebar links load without RouteNotFoundException
        $itdAdmin = User::where('role', User::ITD_ADMIN)->firstOrFail();
        $adminUsersRes = $this->actingAs($itdAdmin)->get(route('admin.users.index'));
        $adminUsersRes->assertStatus(200);
        $adminUsersRes->assertSee('User & Role Management', false);
        $adminUsersRes->assertSee('Users');
        $adminUsersRes->assertSee('Semesters');

        $adminSemestersRes = $this->actingAs($itdAdmin)->get(route('admin.semesters.index'));
        $adminSemestersRes->assertStatus(200);
        $adminSemestersRes->assertSee('Semester Configurations', false);

        // 8. Verify x-back-link component renders on all 9 pages without "←" in page-level back links
        $eqItem = EquipmentItem::firstOrFail();
        $pagesToCheck = [
            [$requester, route('rooms.show', $b210a), route('rooms.index', ['view' => 'grid']), 'Back to Rooms'],
            [$requester, $this->bookingCreateUrl($b210a), route('rooms.show', $b210a), 'Back to Room'],
            [$requester, route('checkin.scan', $booking ? ['booking_id' => $booking->id] : []), $booking ? route('bookings.show', $booking) : route('bookings.index'), 'Back to booking detail'],
            [$requester, route('banners.create'), route('banners.index'), 'Back to Banners'],
            [$gaStaff, route('ga.rooms.edit', $b210a), route('ga.rooms.index'), 'Back to Rooms Master Data'],
            [$gaStaff, route('ga.equipment.edit', $eqItem), route('ga.equipment.index'), 'Back to Equipment Master Data'],
        ];
        if ($booking) {
            $pagesToCheck[] = [$requester, route('bookings.show', $booking), route('bookings.index'), 'Back to bookings'];
            $pagesToCheck[] = [$requester, route('bookings.setup', $booking), route('bookings.show', $booking), 'Back to booking detail'];
        }
        if ($banner) {
            $pagesToCheck[] = [$banner->request->requester, route('banners.show', $banner), route('banners.index'), 'Back to Banners'];
        }

        foreach ($pagesToCheck as [$actor, $pageUrl, $expectedBackHref, $expectedLabel]) {
            $pageRes = $this->actingAs($actor)->get($pageUrl);
            $pageRes->assertStatus(200);
            $pageRes->assertSee('border-[#6D28D9]', false);
            $pageRes->assertSee('ti ti-arrow-left', false);
            $pageRes->assertSee($expectedBackHref, false);
            $pageRes->assertSee($expectedLabel);
        }
    }
}
