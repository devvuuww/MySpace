<?php

namespace Tests\Feature;

use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\Document;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\FormTemplate;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SetupResponse;
use App\Models\User;
use App\Services\BookingRulesService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class AllUploadsTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $otherUser;
    protected User $gaStaff;
    protected Room $room;
    protected BannerType $bannerType;
    protected BannerLocation $bannerLocation;

    /** @var array<int, string> */
    protected array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_ALLUP',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->owner = User::create([
            'name' => 'Upload Owner',
            'email' => 'alluploads.owner.' . uniqid() . '@gmail.com',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081259001',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290010001',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->otherUser = User::create([
            'name' => 'Upload Other Requester',
            'email' => 'alluploads.other.' . uniqid() . '@gmail.com',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081259002',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290020002',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->gaStaff = User::create([
            'name' => 'Upload GA Staff',
            'email' => 'alluploads.ga.' . uniqid() . '@gmail.com',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081259003',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290030003',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $this->room = Room::create([
            'code' => 'AU101',
            'name' => 'AU101 - ALL UPLOADS ROOM',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 40,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $this->bannerType = BannerType::with('bannerLocations')->orderBy('id')->first()
            ?? BannerType::create(['name' => 'Giant Banner', 'default_dimensions' => '400cm x 600cm']);

        $this->bannerLocation = $this->bannerType->bannerLocations->first()
            ?? BannerLocation::orderBy('id')->first()
            ?? BannerLocation::create(['name' => 'Building B']);

        if (! $this->bannerType->bannerLocations()->where('banner_locations.id', $this->bannerLocation->id)->exists()) {
            $this->bannerType->bannerLocations()->attach($this->bannerLocation->id);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $p) {
            if (is_file($p)) {
                @unlink($p);
            }
        }
        $this->tempFiles = [];
        parent::tearDown();
    }

    protected function validBookableDate(): string
    {
        $date = app(BookingRulesService::class)->getEarliestBookableDate($this->room)->copy()->addDays(2);
        while ($date->isSunday()) {
            $date->addDay();
        }

        return $date->toDateString();
    }

    protected function makeRealPdfUpload(string $name = 'sample.pdf', int $exactBytes = 1024): UploadedFile
    {
        $header = "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\n";
        $footer = "\n%%EOF";
        $padLen = max(0, $exactBytes - strlen($header) - strlen($footer));
        $content = $header . str_repeat('0', $padLen) . $footer;

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    protected function makeRealOoxmlUpload(string $name, string $mainContentType): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'ms_allup_ooxml_');
        $this->tempFiles[] = $tmpPath;

        $zip = new ZipArchive();
        $zip->open($tmpPath, ZipArchive::OVERWRITE);
        $zip->addFromString(
            '[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Override PartName="/main.xml" ContentType="' . $mainContentType . '"/>'
            . '</Types>'
        );
        $zip->addFromString('main.xml', '<?xml version="1.0" encoding="UTF-8"?><root>MySpace</root>');
        $zip->close();

        return UploadedFile::fake()->createWithContent($name, (string) file_get_contents($tmpPath));
    }

    protected function makeBookingPayload(array $overrides = []): array
    {
        $actName = EventActivity::orderBy('id')->value('name') ?: 'Seminar';
        $evTypeId = EventType::orderBy('id')->value('id') ?: 1;

        return array_merge([
            'room_id' => $this->room->id,
            'name' => $this->owner->name,
            'npm_nik' => $this->owner->npm_nik,
            'faculty_unit_id' => $this->owner->faculty_unit_id,
            'phone' => $this->owner->phone,
            'event_name' => 'All Uploads Verification Event',
            'event_type_id' => $evTypeId,
            'activities' => [$actName],
            'description' => 'Testing unified upload rules and room setup removal.',
            'participant_count' => 20,
            'event_date' => $this->validBookableDate(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'requester_type' => 'student',
            'has_vendor' => false,
            'setup_note' => 'Whiteboard markers and lectern mic needed.',
        ], $overrides);
    }

    protected function makeBannerPayload(array $overrides = []): array
    {
        $start = Carbon::now('Asia/Jakarta')->addDays(4)->toDateString();
        $end = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();

        return array_merge([
            'title' => 'Campus Unified Upload Banner',
            'banner_type' => $this->bannerType->name,
            'placement_location' => $this->bannerLocation->name,
            'banner_size' => '400cm x 600cm',
            'start_date' => $start,
            'end_date' => $end,
        ], $overrides);
    }

    /**
     * a) For booking documents and banner files: PDF, DOCX, XLSX, JPG, and PNG are accepted.
     */
    public function test_a_booking_and_banner_uploads_accept_pdf_docx_xlsx_jpg_and_png(): void
    {
        $bookingPage = $this->actingAs($this->owner)->get(route('bookings.create', [
            'room' => $this->room->id,
            'date' => $this->validBookableDate(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));
        $bookingPage->assertStatus(200);
        $bookingPage->assertDontSee('Drop file or browse');
        $bookingPage->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"', false);

        $bannerPage = $this->actingAs($this->owner)->get(route('banners.create'));
        $bannerPage->assertStatus(200);
        $bannerPage->assertDontSee('Drop file or browse');
        $bannerPage->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"', false);

        $validFiles = [
            'pdf' => fn () => $this->makeRealPdfUpload('doc.pdf', 2048),
            'docx' => fn () => $this->makeRealOoxmlUpload('doc.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'),
            'xlsx' => fn () => $this->makeRealOoxmlUpload('sheet.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'),
            'jpg' => fn () => UploadedFile::fake()->image('photo.jpg', 120, 120),
            'png' => fn () => UploadedFile::fake()->image('diagram.png', 120, 120),
        ];

        foreach ($validFiles as $ext => $factory) {
            // Booking draft upload
            $bookRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
                'room_id' => $this->room->id,
                'doc_key' => 'room_permission',
                'file' => $factory(),
            ]);
            $bookRes->assertStatus(200)->assertJsonPath('ok', true);
            $bookPath = $bookRes->json('doc.path');
            $this->assertStringEndsWith(".{$ext}", $bookPath);
            Storage::disk('local')->assertExists($bookPath);

            // Banner draft upload (artwork & approval_letter)
            $banArtRes = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
                'doc_key' => 'artwork',
                'file' => $factory(),
            ]);
            $banArtRes->assertStatus(200)->assertJsonPath('ok', true);
            $banArtPath = $banArtRes->json('doc.path');
            $this->assertStringEndsWith(".{$ext}", $banArtPath);
            Storage::disk('local')->assertExists($banArtPath);

            $banAppRes = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
                'doc_key' => 'approval_letter',
                'file' => $factory(),
            ]);
            $banAppRes->assertStatus(200)->assertJsonPath('ok', true);
            $banAppPath = $banAppRes->json('doc.path');
            $this->assertStringEndsWith(".{$ext}", $banAppPath);
            Storage::disk('local')->assertExists($banAppPath);
        }

        // Submit banner using DOCX artwork + XLSX approval letter from draft
        $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealOoxmlUpload('banner_art.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'),
        ])->assertStatus(200);

        $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'approval_letter',
            'file' => $this->makeRealOoxmlUpload('dean_letter.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'),
        ])->assertStatus(200);

        $submitBanner = $this->actingAs($this->owner)->post(route('banners.store'), $this->makeBannerPayload());
        $banner = BannerRequest::latest('request_id')->firstOrFail();
        $submitBanner->assertRedirect(route('banners.show', $banner));
        $this->assertCount(2, $banner->documents);
    }

    /**
     * b) EXE, PHP, and an .exe renamed to .pdf are rejected with the wrong-type message.
     */
    public function test_b_exe_php_and_renamed_exe_are_rejected_with_wrong_type_message(): void
    {
        $expectedMsg = 'This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.';

        $invalidFactories = [
            'exe' => fn () => UploadedFile::fake()->createWithContent('installer.exe', "MZ\x90\x00\x03\x00\x00\x00binary-exe"),
            'php' => fn () => UploadedFile::fake()->createWithContent('shell.php', "<?php echo 'hack'; ?>"),
            'exe_as_pdf' => fn () => UploadedFile::fake()->createWithContent('disguised.pdf', "MZ\x90\x00\x03\x00\x00\x00spoofed-pe-header"),
            'plain_as_docx' => fn () => UploadedFile::fake()->createWithContent('not_a_zip.docx', 'Plain text pretending to be OOXML'),
        ];

        foreach ($invalidFactories as $label => $factory) {
            $bookRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
                'room_id' => $this->room->id,
                'doc_key' => 'room_permission',
                'file' => $factory(),
            ]);
            $bookRes->assertStatus(422);
            $this->assertSame($expectedMsg, $bookRes->json('errors.file.0'), "Booking upload failed check for {$label}");

            $banRes = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
                'doc_key' => 'artwork',
                'file' => $factory(),
            ]);
            $banRes->assertStatus(422);
            $this->assertSame($expectedMsg, $banRes->json('errors.file.0'), "Banner upload failed check for {$label}");
        }
    }

    /**
     * c) A 5 MB file is accepted; a 5.1 MB file is rejected.
     */
    public function test_c_five_mb_accepted_and_five_point_one_mb_rejected(): void
    {
        $exactFiveMb = 5 * 1024 * 1024; // 5,242,880 bytes
        $fivePointOneMb = (int) round(5.1 * 1024 * 1024); // 5,347,738 bytes

        // Booking: 5 MB accepted, 5.1 MB rejected
        $bookOk = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'event_layout',
            'file' => $this->makeRealPdfUpload('exact_5mb.pdf', $exactFiveMb),
        ]);
        $bookOk->assertStatus(200)->assertJsonPath('ok', true);

        $bookTooBig = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'event_layout',
            'file' => $this->makeRealPdfUpload('too_big_5_1mb.pdf', $fivePointOneMb),
        ]);
        $bookTooBig->assertStatus(422);
        $this->assertSame('This file is larger than 5 MB.', $bookTooBig->json('errors.file.0'));

        // Banner: 5 MB accepted, 5.1 MB rejected
        $banOk = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealPdfUpload('banner_5mb.pdf', $exactFiveMb),
        ]);
        $banOk->assertStatus(200)->assertJsonPath('ok', true);

        $banTooBig = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealPdfUpload('banner_5_1mb.pdf', $fivePointOneMb),
        ]);
        $banTooBig->assertStatus(422);
        $this->assertSame('This file is larger than 5 MB.', $banTooBig->json('errors.file.0'));
    }

    /**
     * d) Replace keeps one row and deletes the old file from storage.
     */
    public function test_d_replace_keeps_one_row_and_deletes_old_file_from_storage(): void
    {
        // 1. Booking draft row replace
        $firstBook = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('old_perm.pdf', 1500),
        ]);
        $firstBook->assertStatus(200);
        $oldBookPath = $firstBook->json('doc.path');
        Storage::disk('local')->assertExists($oldBookPath);

        $secondBook = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('new_perm.pdf', 2500),
        ]);
        $secondBook->assertStatus(200);
        $newBookPath = $secondBook->json('doc.path');

        Storage::disk('local')->assertMissing($oldBookPath);
        Storage::disk('local')->assertExists($newBookPath);
        $bookDrafts = session("booking_draft_docs.{$this->room->id}", []);
        $this->assertCount(1, $bookDrafts);
        $this->assertSame('new_perm.pdf', $bookDrafts['room_permission']['name']);

        // 2. Banner draft row replace
        $firstBan = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealPdfUpload('old_artwork.pdf', 1500),
        ]);
        $firstBan->assertStatus(200);
        $oldBanPath = $firstBan->json('doc.path');
        Storage::disk('local')->assertExists($oldBanPath);

        $secondBan = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealPdfUpload('new_artwork.pdf', 2800),
        ]);
        $secondBan->assertStatus(200);
        $newBanPath = $secondBan->json('doc.path');

        Storage::disk('local')->assertMissing($oldBanPath);
        Storage::disk('local')->assertExists($newBanPath);
        $banDrafts = session('banner_draft_docs', []);
        $this->assertCount(1, $banDrafts);
        $this->assertSame('new_artwork.pdf', $banDrafts['artwork']['name']);
    }

    /**
     * e) Remove sets the row to Missing, and submit is blocked while a required file is missing.
     */
    public function test_e_remove_sets_row_to_missing_and_blocks_submit_while_required_file_is_missing(): void
    {
        // 1. Booking: upload required room_permission -> remove -> verify missing & submit blocked
        $upBook = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('perm_to_remove.pdf', 1200),
        ]);
        $bookPath = $upBook->json('doc.path');
        Storage::disk('local')->assertExists($bookPath);

        $delBook = $this->actingAs($this->owner)->deleteJson(
            route('bookings.draft-documents.destroy', ['room' => $this->room->id, 'docKey' => 'room_permission'])
        );
        $delBook->assertStatus(200)->assertJsonPath('status', 'missing');
        Storage::disk('local')->assertMissing($bookPath);

        $blockedBook = $this->actingAs($this->owner)->post(route('bookings.store'), $this->makeBookingPayload());
        $blockedBook->assertSessionHasErrors('room_permission_form');
        $this->assertSame('Attach the signed Room Permission Form.', session('errors')->first('room_permission_form'));

        // 2. Banner: upload artwork + approval_letter -> remove artwork -> verify missing & submit blocked
        $upArt = $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'artwork',
            'file' => $this->makeRealPdfUpload('artwork_to_remove.pdf', 1200),
        ]);
        $artPath = $upArt->json('doc.path');
        Storage::disk('local')->assertExists($artPath);

        $this->actingAs($this->owner)->postJson(route('banners.draft-documents.store'), [
            'doc_key' => 'approval_letter',
            'file' => $this->makeRealPdfUpload('approval_keep.pdf', 1200),
        ])->assertStatus(200);

        $delArt = $this->actingAs($this->owner)->deleteJson(
            route('banners.draft-documents.destroy', ['docKey' => 'artwork'])
        );
        $delArt->assertStatus(200)->assertJsonPath('status', 'missing');
        Storage::disk('local')->assertMissing($artPath);

        $blockedBanner = $this->actingAs($this->owner)->post(route('banners.store'), $this->makeBannerPayload());
        $blockedBanner->assertSessionHasErrors('artwork_doc');
        $this->assertSame('Attach the banner artwork file.', session('errors')->first('artwork_doc'));
    }

    /**
     * f) Replace and Remove return 403 for another user, and are refused after submit.
     */
    public function test_f_replace_and_remove_return_403_for_another_user_and_are_refused_after_submit(): void
    {
        // 1. Submit a booking as owner
        $submitBook = $this->actingAs($this->owner)->post(
            route('bookings.store'),
            $this->makeBookingPayload([
                'room_permission_form' => $this->makeRealPdfUpload('submitted_perm.pdf', 1600),
            ])
        );
        $booking = RoomBooking::where('event_name', 'All Uploads Verification Event')->latest('request_id')->firstOrFail();
        $submitBook->assertRedirect(route('bookings.show', $booking));
        $bookDoc = Document::where('request_id', $booking->request_id)->firstOrFail();

        // Booking detail page hides Replace and Remove after submit
        session()->forget('success');
        $bookShow = $this->actingAs($this->owner)->get(route('bookings.show', $booking));
        $bookShow->assertStatus(200);
        $bookShow->assertDontSee('>Replace<', false);
        $bookShow->assertDontSee('>Remove<', false);

        // Another user -> 403 on booking Replace & Remove
        $this->actingAs($this->otherUser)->postJson(
            route('bookings.documents.replace', ['booking' => $booking->id, 'document' => $bookDoc->id]),
            ['file' => $this->makeRealPdfUpload('hijack.pdf', 1024)]
        )->assertStatus(403);

        $this->actingAs($this->otherUser)->deleteJson(
            route('bookings.documents.destroy', ['booking' => $booking->id, 'document' => $bookDoc->id])
        )->assertStatus(403);

        // Owner after submit -> 422 refused on booking Replace & Remove
        $this->actingAs($this->owner)->postJson(
            route('bookings.documents.replace', ['booking' => $booking->id, 'document' => $bookDoc->id]),
            ['file' => $this->makeRealPdfUpload('late_replace.pdf', 1024)]
        )->assertStatus(422);

        $this->actingAs($this->owner)->deleteJson(
            route('bookings.documents.destroy', ['booking' => $booking->id, 'document' => $bookDoc->id])
        )->assertStatus(422);

        $this->assertDatabaseHas('documents', ['id' => $bookDoc->id]);
        Storage::disk('local')->assertExists($bookDoc->file_name);

        // 2. Submit a banner as owner
        $submitBan = $this->actingAs($this->owner)->post(
            route('banners.store'),
            $this->makeBannerPayload([
                'artwork_doc' => $this->makeRealPdfUpload('submitted_art.pdf', 1600),
                'approval_letter_doc' => $this->makeRealPdfUpload('submitted_letter.pdf', 1400),
            ])
        );
        $banner = BannerRequest::where('title', 'Campus Unified Upload Banner')->latest('request_id')->firstOrFail();
        $submitBan->assertRedirect(route('banners.show', $banner));
        $banDoc = Document::where('request_id', $banner->request_id)->firstOrFail();

        // Banner detail page hides Replace and Remove after submit
        session()->forget('success');
        $banShow = $this->actingAs($this->owner)->get(route('banners.show', $banner));
        $banShow->assertStatus(200);
        $banShow->assertDontSee('>Replace<', false);
        $banShow->assertDontSee('>Remove<', false);

        // Another user -> 403 on banner Replace & Remove
        $this->actingAs($this->otherUser)->postJson(
            route('banners.documents.replace', ['banner' => $banner->id, 'document' => $banDoc->id]),
            ['file' => $this->makeRealPdfUpload('hijack_banner.pdf', 1024)]
        )->assertStatus(403);

        $this->actingAs($this->otherUser)->deleteJson(
            route('banners.documents.destroy', ['banner' => $banner->id, 'document' => $banDoc->id])
        )->assertStatus(403);

        // Owner after submit -> 422 refused on banner Replace & Remove
        $this->actingAs($this->owner)->postJson(
            route('banners.documents.replace', ['banner' => $banner->id, 'document' => $banDoc->id]),
            ['file' => $this->makeRealPdfUpload('late_banner_replace.pdf', 1024)]
        )->assertStatus(422);

        $this->actingAs($this->owner)->deleteJson(
            route('banners.documents.destroy', ['banner' => $banner->id, 'document' => $banDoc->id])
        )->assertStatus(422);

        $this->assertDatabaseHas('documents', ['id' => $banDoc->id]);
        Storage::disk('local')->assertExists($banDoc->file_name);
    }

    /**
     * g) GA template upload accepts the same formats, and requester download returns the same content type.
     */
    public function test_g_ga_template_upload_accepts_same_formats_and_requester_download_returns_same_content_type(): void
    {
        $template = FormTemplate::firstOrCreate(
            ['document_type' => FormTemplate::ROOM_PERMISSION_FORM],
            ['template_name' => 'Room Permission Form']
        );

        $cases = [
            'pdf' => [
                'file' => $this->makeRealPdfUpload('tmpl.pdf', 2048),
                'expectedMime' => 'application/pdf',
            ],
            'docx' => [
                'file' => $this->makeRealOoxmlUpload('tmpl.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'),
                'expectedMime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ],
            'xlsx' => [
                'file' => $this->makeRealOoxmlUpload('tmpl.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'),
                'expectedMime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ],
            'jpg' => [
                'file' => UploadedFile::fake()->image('tmpl.jpg', 100, 100),
                'expectedMime' => 'image/jpeg',
            ],
            'png' => [
                'file' => UploadedFile::fake()->image('tmpl.png', 100, 100),
                'expectedMime' => 'image/png',
            ],
        ];

        foreach ($cases as $ext => $case) {
            $res = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
                'file' => $case['file'],
            ]);
            $res->assertRedirect(route('ga.templates.index'));
            $res->assertSessionHasNoErrors();

            $dl = $this->actingAs($this->owner)->get(route('templates.download', 'room_permission'));
            $dl->assertStatus(200);
            $this->assertStringStartsWith($case['expectedMime'], (string) $dl->headers->get('Content-Type'));
            $this->assertStringContainsString("Room Permission Form.{$ext}", (string) $dl->headers->get('Content-Disposition'));
        }

        // GA template also rejects .exe and > 5 MB with the unified messages
        $badType = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
            'file' => UploadedFile::fake()->createWithContent('bad.exe', "MZ\x90\x00\x03\x00"),
        ]);
        $badType->assertSessionHasErrors('file');
        $this->assertSame('This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.', session('errors')->first('file'));

        $tooLarge = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
            'file' => $this->makeRealPdfUpload('huge_tmpl.pdf', (int) round(5.1 * 1024 * 1024)),
        ]);
        $tooLarge->assertSessionHasErrors('file');
        $this->assertSame('This file is larger than 5 MB.', session('errors')->first('file'));
    }

    /**
     * h) "Requested room setup" does not appear on the Review step or the booking detail page;
     *    the setup note still appears; Setup Agreed Status only shows on GA review when a proposal exists.
     */
    public function test_h_requested_room_setup_removed_and_setup_note_preserved_on_review_and_detail_pages(): void
    {
        $wizardRes = $this->actingAs($this->owner)->get(route('bookings.create', [
            'room' => $this->room->id,
            'date' => $this->validBookableDate(),
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));
        $wizardRes->assertStatus(200);
        $this->assertStringNotContainsStringIgnoringCase('Requested room setup', $wizardRes->getContent());
        $wizardRes->assertSee('Setup note');

        $noteText = 'Arrange two wireless mics near front podium';
        $submitRes = $this->actingAs($this->owner)->post(
            route('bookings.store'),
            $this->makeBookingPayload([
                'setup_note' => $noteText,
                'room_permission_form' => $this->makeRealPdfUpload('perm_h.pdf', 1500),
            ])
        );
        $booking = RoomBooking::where('setup_note', $noteText)->latest('request_id')->firstOrFail();
        $submitRes->assertRedirect(route('bookings.show', $booking));

        // Requester booking detail page (/bookings/{booking})
        session()->forget('success');
        $reqDetail = $this->actingAs($this->owner)->get(route('bookings.show', $booking));
        $reqDetail->assertStatus(200);
        $this->assertStringNotContainsStringIgnoringCase('Requested room setup', $reqDetail->getContent());
        $this->assertStringNotContainsStringIgnoringCase('CURRENT SETUP REQUESTED', $reqDetail->getContent());
        $reqDetail->assertSee('Setup note');
        $reqDetail->assertSee($noteText);

        // GA booking review page without proposal -> no Requested Room Setup AND no Setup Agreed Status, has Setup note
        $gaReviewNoProposal = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking));
        $gaReviewNoProposal->assertStatus(200);
        $this->assertStringNotContainsStringIgnoringCase('Requested room setup', $gaReviewNoProposal->getContent());
        $gaReviewNoProposal->assertDontSee('Setup Agreed Status');
        $gaReviewNoProposal->assertSee('Setup note');
        $gaReviewNoProposal->assertSee($noteText);

        // GA booking review page WITH a GA setup proposal -> Setup Agreed Status appears, Requested Room Setup still absent
        SetupResponse::create([
            'request_id' => $booking->request_id,
            'proposed_room_setup' => 'U-Shape',
            'proposed_note' => 'Matches morning seminar floor layout.',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta'),
            'response' => SetupResponse::PENDING,
        ]);

        $gaReviewWithProposal = $this->actingAs($this->gaStaff)->get(route('ga.bookings.review', $booking));
        $gaReviewWithProposal->assertStatus(200);
        $this->assertStringNotContainsStringIgnoringCase('Requested room setup', $gaReviewWithProposal->getContent());
        $gaReviewWithProposal->assertSee('Setup Agreed Status');
        $gaReviewWithProposal->assertSee($noteText);

        // Requester booking detail WITH proposal also does not show CURRENT SETUP REQUESTED / Requested room setup
        $reqDetailWithProposal = $this->actingAs($this->owner)->get(route('bookings.show', $booking));
        $reqDetailWithProposal->assertStatus(200);
        $this->assertStringNotContainsStringIgnoringCase('Requested room setup', $reqDetailWithProposal->getContent());
        $this->assertStringNotContainsStringIgnoringCase('CURRENT SETUP REQUESTED', $reqDetailWithProposal->getContent());
        $reqDetailWithProposal->assertSee($noteText);
    }
}
