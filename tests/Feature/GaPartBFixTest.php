<?php

namespace Tests\Feature;

use App\Models\AuditoriumRequirement;
use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\BookingEquipment;
use App\Models\Document;
use App\Models\EquipmentItem;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FormTemplate;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SetupResponse;
use App\Models\StatusHistory;
use App\Models\User;
use App\Models\VendorInfo;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaPartBFixTest extends TestCase
{
    use DatabaseTransactions;

    protected User $gaStaff;
    protected User $requester;
    protected User $itdAdmin;
    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        $this->gaStaff = User::where('role', User::GA_STAFF)->where('is_profile_complete', true)->firstOrFail();
        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->firstOrFail();
        $this->itdAdmin = User::where('role', User::ITD_ADMIN)->firstOrFail();
        $this->room = Room::where('code', 'D502')->first() ?? Room::firstOrFail();
    }

    /**
     * B1 & B3: Back links on GA views use x-back-link and no view contains "(UC-" in titles or headings.
     */
    public function test_b1_and_b3_ga_back_links_and_no_uc_codes_in_titles(): void
    {
        $viewsDir = resource_path('views');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewsDir));
        foreach ($iterator as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $contents = file_get_contents($file->getPathname());
                $this->assertStringNotContainsString('(UC-', $contents, "Found '(UC-' in {$file->getPathname()}");
            }
        }

        $penaltiesRes = $this->actingAs($this->gaStaff)->get(route('ga.penalties.index'));
        $penaltiesRes->assertStatus(200);
        $penaltiesRes->assertSee('Penalties & Policy Violations', false);
        $penaltiesRes->assertDontSee('(UC-15)', false);

        $templatesRes = $this->actingAs($this->gaStaff)->get(route('ga.templates.index'));
        $templatesRes->assertStatus(200);
        $templatesRes->assertSee('Official Form Templates', false);
        $templatesRes->assertDontSee('(UC-14)', false);

        $roomEditRes = $this->actingAs($this->gaStaff)->get(route('ga.rooms.edit', $this->room));
        $roomEditRes->assertStatus(200);
        $roomEditRes->assertSee('Back to Rooms Master Data');
        $roomEditRes->assertSee('border-[#6D28D9]', false);
        $roomEditRes->assertSee('ti ti-arrow-left', false);
    }

    /**
     * B2: Decision History rows link to read-only detail page /ga/decision-history/{request}
     *     showing full submission for both room bookings and banner requests.
     */
    public function test_b2_decision_history_shows_full_read_only_submission_for_room_and_banner(): void
    {
        Storage::fake('local');

        $eventType = EventType::orderBy('id')->firstOrFail();
        $activity = EventActivity::orderBy('id')->firstOrFail();
        $eqItem = EquipmentItem::where('is_active', true)->firstOrFail();

        // 1. Create a full Room Booking request
        $roomReq = RequestModel::create([
            'reference_no' => 'MS-2699-7701',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'reviewed_by' => $this->gaStaff->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        $booking = RoomBooking::create([
            'request_id' => $roomReq->id,
            'room_id' => $this->room->id,
            'event_name' => 'Full Audit Trail Symposium',
            'event_type_id' => $eventType->id,
            'description' => 'Detailed symposium description for audit.',
            'participant_count' => 45,
            'event_date' => Carbon::now('Asia/Jakarta')->addDays(10)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Theater',
            'setup_note' => 'Need podium on left stage',
        ]);

        $booking->activities()->sync([$activity->id]);

        BookingEquipment::create([
            'request_id' => $roomReq->id,
            'equipment_item_id' => $eqItem->id,
            'quantity' => 2,
            'usage_location' => 'Main Stage Front',
        ]);

        AuditoriumRequirement::create([
            'request_id' => $roomReq->id,
            'catering_needed' => true,
            'musical_instruments' => false,
            'multimedia_needs' => AuditoriumRequirement::LIVE_STREAMING,
            'vip_guests' => true,
        ]);

        VendorInfo::create([
            'request_id' => $roomReq->id,
            'vendor_company' => 'PT Audio Visual Nusantara',
            'pic_name' => 'Hendra Wijaya',
            'rules_confirmed' => true,
            'has_goods_in_out' => true,
        ]);

        SetupResponse::create([
            'request_id' => $roomReq->id,
            'proposed_room_setup' => 'Classroom',
            'proposed_note' => 'Existing morning arrangement is Classroom.',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta')->subMinutes(40),
            'response' => SetupResponse::AGREED,
            'response_note' => 'We agree to use Classroom setup.',
            'responded_at' => Carbon::now('Asia/Jakarta')->subMinutes(20),
        ]);

        Storage::disk('local')->put('documents/2026/11/audit_perm.pdf', 'PDF content');
        $doc = Document::create([
            'request_id' => $roomReq->id,
            'document_type' => Document::ROOM_PERMISSION_FORM,
            'file_name' => 'documents/2026/11/audit_perm.pdf',
            'file_format' => 'pdf',
            'file_size' => 2048,
            'uploaded_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        StatusHistory::create([
            'request_id' => $roomReq->id,
            'from_status' => null,
            'to_status' => RequestModel::PENDING,
            'changed_by' => $this->requester->id,
            'changed_at' => Carbon::now('Asia/Jakarta')->subHour(),
            'reason' => 'Initial booking submission',
        ]);

        StatusHistory::create([
            'request_id' => $roomReq->id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::APPROVED,
            'changed_by' => $this->gaStaff->id,
            'changed_at' => Carbon::now('Asia/Jakarta')->subMinutes(10),
            'reason' => 'All vendor and room documents verified',
        ]);

        // Index page links to /ga/decision-history/{request}
        $indexRes = $this->actingAs($this->gaStaff)->get(route('ga.decision-history.index', ['q' => 'MS-2699-7701']));
        $indexRes->assertStatus(200);
        $indexRes->assertSee(route('ga.decision-history.show', $roomReq->id), false);

        // Detail page shows full room booking submission and is read-only
        $showRoomRes = $this->actingAs($this->gaStaff)->get(route('ga.decision-history.show', $roomReq->id));
        $showRoomRes->assertStatus(200);
        $showRoomRes->assertSee('Back to Decision History');
        $showRoomRes->assertSee('MS-2699-7701');
        $showRoomRes->assertSee('Full Audit Trail Symposium');
        $showRoomRes->assertSee('Theater');
        $showRoomRes->assertSee('Need podium on left stage');
        $showRoomRes->assertSee($eqItem->standard_name);
        $showRoomRes->assertSee('Main Stage Front');
        $showRoomRes->assertSee('PT Audio Visual Nusantara');
        $showRoomRes->assertSee('Hendra Wijaya');
        $showRoomRes->assertSee('Existing morning arrangement is Classroom.');
        $showRoomRes->assertSee('We agree to use Classroom setup.');
        $showRoomRes->assertSee('All vendor and room documents verified');
        $showRoomRes->assertSee(route('documents.download', $doc), false);
        $this->assertDoesNotMatchRegularExpression('/<form[^>]*method\s*=\s*["\']?(post|put|delete)["\']?/i', $showRoomRes->getContent());

        // 2. Create a Banner Request and check its detail page
        $bannerType = BannerType::orderBy('id')->firstOrFail();
        $bannerLoc = BannerLocation::orderBy('id')->firstOrFail();

        $bannerReq = RequestModel::create([
            'reference_no' => 'MS-2699-7702',
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $this->requester->id,
            'reviewed_by' => $this->gaStaff->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        BannerRequest::create([
            'request_id' => $bannerReq->id,
            'title' => 'Campus Open House Giant Banner',
            'banner_type_id' => $bannerType->id,
            'banner_location_id' => $bannerLoc->id,
            'banner_size' => '400cm x 600cm',
            'start_date' => Carbon::now('Asia/Jakarta')->addDays(5)->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addDays(12)->toDateString(),
        ]);

        Storage::disk('local')->put('documents/2026/11/banner_art.png', 'PNG content');
        Storage::disk('local')->put('documents/2026/11/banner_letter.pdf', 'PDF content');

        $artDoc = Document::create([
            'request_id' => $bannerReq->id,
            'document_type' => Document::BANNER_ARTWORK,
            'file_name' => 'documents/2026/11/banner_art.png',
            'file_format' => 'png',
            'file_size' => 4096,
            'uploaded_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        $letterDoc = Document::create([
            'request_id' => $bannerReq->id,
            'document_type' => Document::BANNER_APPROVAL_LETTER,
            'file_name' => 'documents/2026/11/banner_letter.pdf',
            'file_format' => 'pdf',
            'file_size' => 3072,
            'uploaded_at' => Carbon::now('Asia/Jakarta')->subHour(),
        ]);

        StatusHistory::create([
            'request_id' => $bannerReq->id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::APPROVED,
            'changed_by' => $this->gaStaff->id,
            'changed_at' => Carbon::now('Asia/Jakarta')->subMinutes(5),
            'reason' => 'Artwork and approval letter approved',
        ]);

        $showBannerRes = $this->actingAs($this->gaStaff)->get(route('ga.decision-history.show', $bannerReq->id));
        $showBannerRes->assertStatus(200);
        $showBannerRes->assertSee('Campus Open House Giant Banner');
        $showBannerRes->assertSee($bannerLoc->name);
        $showBannerRes->assertSee('400cm x 600cm');
        $showBannerRes->assertSee(route('documents.download', $artDoc), false);
        $showBannerRes->assertSee(route('documents.download', $letterDoc), false);
        $showBannerRes->assertSee('Artwork and approval letter approved');
        $this->assertDoesNotMatchRegularExpression('/<form[^>]*method\s*=\s*["\']?(post|put|delete)["\']?/i', $showBannerRes->getContent());

        // Non-GA roles get 403
        $this->actingAs($this->requester)->get(route('ga.decision-history.show', $roomReq->id))->assertStatus(403);
        $this->actingAs($this->itdAdmin)->get(route('ga.decision-history.show', $roomReq->id))->assertStatus(403);
    }

    /**
     * B4: GA Rooms and GA Equipment pages select photo columns and render real images instead of "Image not found".
     */
    public function test_b4_ga_rooms_and_equipment_pages_render_real_photos(): void
    {
        $roomsRes = $this->actingAs($this->gaStaff)->get(route('ga.rooms.index'));
        $roomsRes->assertStatus(200);
        $roomsRes->assertSee('assets/img/rooms/', false);
        $roomsRes->assertDontSee('Image not found');

        $eqRes = $this->actingAs($this->gaStaff)->get(route('ga.equipment.index'));
        $eqRes->assertStatus(200);
        $eqRes->assertSee('assets/img/equipment/', false);
        $eqRes->assertDontSee('Image not found');
    }

    /**
     * B5: /ga/templates allows uploading all four official template types, and requester downloads the latest file for each.
     */
    public function test_b5_ga_templates_upload_all_four_types_and_requester_downloads_each(): void
    {
        Storage::fake('local');

        $this->actingAs($this->gaStaff)->get(route('ga.templates.index'))->assertStatus(200);

        $types = [
            FormTemplate::ROOM_PERMISSION_FORM => 'room_permission',
            FormTemplate::WORK_PERMIT_FORM => 'work_permit',
            FormTemplate::JSA => 'jsa',
            FormTemplate::GOODS_IN_OUT_FORM => 'goods_in_out',
        ];

        foreach ($types as $docType => $shortKey) {
            $template = FormTemplate::where('document_type', $docType)->firstOrFail();
            $file = UploadedFile::fake()->create(strtolower($shortKey) . '_latest.pdf', 150, 'application/pdf');

            $updateRes = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
                'file' => $file,
            ]);
            $updateRes->assertRedirect(route('ga.templates.index'));

            $template->refresh();
            $this->assertNotNull($template->file_name);
            Storage::disk('local')->assertExists($template->file_name);

            // Requester downloads via short key used in Step 5 Documents
            $dlRes = $this->actingAs($this->requester)->get(route('templates.download', $shortKey));
            $dlRes->assertStatus(200);
        }
    }

    /**
     * Step 5: Verify unified x-back-link markup across Requester, GA Staff, ITD Admin, 403, and 404 pages.
     */
    public function test_step5_all_pages_and_error_pages_render_unified_back_link_style(): void
    {
        $eventType = EventType::orderBy('id')->firstOrFail();
        $bannerType = BannerType::orderBy('id')->firstOrFail();
        $bannerLoc = BannerLocation::orderBy('id')->firstOrFail();
        $eqItem = EquipmentItem::firstOrFail();

        $roomReq = RequestModel::create([
            'reference_no' => 'MS-2699-8801',
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $booking = RoomBooking::create([
            'request_id' => $roomReq->id,
            'room_id' => $this->room->id,
            'event_name' => 'Back Link Check Event',
            'event_type_id' => $eventType->id,
            'description' => 'Check back link style',
            'participant_count' => 20,
            'event_date' => Carbon::now('Asia/Jakarta')->addDays(10)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
        ]);

        $bannerReq = RequestModel::create([
            'reference_no' => 'MS-2699-8802',
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $banner = BannerRequest::create([
            'request_id' => $bannerReq->id,
            'title' => 'Back Link Check Banner',
            'banner_type_id' => $bannerType->id,
            'banner_location_id' => $bannerLoc->id,
            'banner_size' => '60cm x 160cm',
            'start_date' => Carbon::now('Asia/Jakarta')->addDays(5)->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addDays(10)->toDateString(),
        ]);

        $expectedClass = 'inline-flex items-center gap-2 bg-white text-[#6D28D9] border-[1.5px] border-[#6D28D9] rounded-[10px] px-4 py-2 text-sm font-medium hover:bg-[#F5F3FF] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#6D28D9] focus-visible:ring-offset-2 whitespace-nowrap';

        $pagesWithBackLink = [
            // Requester pages with page-level back links
            [$this->requester, route('rooms.show', $this->room), route('rooms.index', ['view' => 'grid']), 'Back to Rooms'],
            [$this->requester, route('bookings.create', ['room' => $this->room->id, 'date' => Carbon::now('Asia/Jakarta')->addDays(14)->toDateString(), 'start' => '09:00', 'end' => '11:00']), route('rooms.show', $this->room), 'Back to Room'],
            [$this->requester, route('bookings.show', $booking), route('bookings.index'), 'Back to bookings'],
            [$this->requester, route('bookings.setup', $booking), route('bookings.show', $booking), 'Back to booking detail'],
            [$this->requester, route('checkin.scan', ['booking_id' => $booking->id]), route('bookings.show', $booking), 'Back to booking detail'],
            [$this->requester, route('banners.create'), route('banners.index'), 'Back to Banners'],
            [$this->requester, route('banners.show', $banner), route('banners.index'), 'Back to Banners'],
            // GA Staff pages with page-level back links
            [$this->gaStaff, route('ga.bookings.review', $booking), route('ga.dashboard'), 'Back to GA Review Dashboard'],
            [$this->gaStaff, route('ga.banners.review', $banner), route('ga.dashboard', ['tab' => 'banners']), 'Back to GA Review Dashboard'],
            [$this->gaStaff, route('ga.compare', $booking), route('ga.bookings.review', $booking), 'Back to Booking Review (' . $booking->reference_no . ')'],
            [$this->gaStaff, route('ga.rooms.create'), route('ga.rooms.index'), 'Back to Rooms Master Data'],
            [$this->gaStaff, route('ga.rooms.edit', $this->room), route('ga.rooms.index'), 'Back to Rooms Master Data'],
            [$this->gaStaff, route('ga.equipment.create'), route('ga.equipment.index'), 'Back to Equipment Master Data'],
            [$this->gaStaff, route('ga.equipment.edit', $eqItem), route('ga.equipment.index'), 'Back to Equipment Master Data'],
            [$this->gaStaff, route('ga.penalties.index', ['user_id' => $this->requester->id]), route('ga.penalties.index'), 'Back to Penalties'],
            [$this->gaStaff, route('ga.decision-history.show', $roomReq->id), route('ga.decision-history.index'), 'Back to Decision History'],
        ];

        foreach ($pagesWithBackLink as [$actor, $url, $expectedHref, $expectedLabel]) {
            $res = $this->actingAs($actor)->get($url);
            $res->assertStatus(200);
            $res->assertSee($expectedClass, false);
            $res->assertSee('<i class="ti ti-arrow-left" aria-hidden="true"></i>', false);
            $res->assertSee('href="' . $expectedHref . '"', false);
            $res->assertSee('<span>' . $expectedLabel . '</span>', false);
        }

        $incompleteRequester = User::create([
            'name' => 'Incomplete Profile Tester',
            'email' => 'incomplete.step5.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'is_profile_complete' => false,
            'is_active' => true,
        ]);

        // Top-level index pages load with 200 OK
        $topLevelPages = [
            [$this->requester, route('rooms.index')],
            [$this->requester, route('bookings.index')],
            [$this->requester, route('banners.index')],
            [$this->requester, route('blacklist.index')],
            [$this->requester, route('profile.edit')],
            [$incompleteRequester, route('profile.complete')],
            [$this->gaStaff, route('ga.dashboard')],
            [$this->gaStaff, route('ga.verification.index')],
            [$this->gaStaff, route('ga.rooms.index')],
            [$this->gaStaff, route('ga.equipment.index')],
            [$this->gaStaff, route('ga.templates.index')],
            [$this->gaStaff, route('ga.penalties.index')],
            [$this->gaStaff, route('ga.decision-history.index')],
            [$this->itdAdmin, route('admin.users.index')],
            [$this->itdAdmin, route('admin.semesters.index')],
        ];

        foreach ($topLevelPages as [$actor, $url]) {
            $this->actingAs($actor)->get($url)->assertStatus(200);
        }

        // Error pages (403 and 404) render x-back-link with Back to Home
        $res403 = $this->actingAs($this->requester)->get(route('ga.dashboard'));
        $res403->assertStatus(403);
        $res403->assertSee($expectedClass, false);
        $res403->assertSee('<span>Back to Home</span>', false);

        $res404 = $this->actingAs($this->requester)->get('/non-existent-route-404-check');
        $res404->assertStatus(404);
        $res404->assertSee($expectedClass, false);
        $res404->assertSee('<span>Back to Home</span>', false);
    }
}
