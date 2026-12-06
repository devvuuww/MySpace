<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\FormTemplate;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\User;
use App\Services\BookingRulesService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class DocumentUploadTest extends TestCase
{
    use DatabaseTransactions;

    protected User $owner;
    protected User $otherUser;
    protected User $gaStaff;
    protected Room $room;
    /** @var array<int, string> */
    protected array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_DOCUP',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->owner = User::create([
            'name' => 'Doc Owner Requester',
            'email' => 'doc.owner.' . uniqid() . '@gmail.com',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081258101',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081281010101',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->otherUser = User::create([
            'name' => 'Other Requester',
            'email' => 'doc.other.' . uniqid() . '@gmail.com',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081258102',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081281020202',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->gaStaff = User::create([
            'name' => 'Doc GA Staff',
            'email' => 'doc.ga.' . uniqid() . '@gmail.com',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081258103',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081281030303',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $this->room = Room::create([
            'code' => 'DU101',
            'name' => 'DU101 - DOCUMENT UPLOAD ROOM',
            'building' => 'Building B',
            'category_id' => $category->id,
            'capacity' => 40,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);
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
        $tmpPath = tempnam(sys_get_temp_dir(), 'ms_ooxml_');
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
        $zip->addFromString('main.xml', '<?xml version="1.0" encoding="UTF-8"?><root>MySpace Test</root>');
        $zip->close();

        $bytes = (string) file_get_contents($tmpPath);

        return UploadedFile::fake()->createWithContent($name, $bytes);
    }

    protected function makeDocxUpload(string $name = 'permission.docx'): UploadedFile
    {
        return $this->makeRealOoxmlUpload(
            $name,
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml'
        );
    }

    protected function makeXlsxUpload(string $name = 'schedule.xlsx'): UploadedFile
    {
        return $this->makeRealOoxmlUpload(
            $name,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml'
        );
    }

    /**
     * a) PDF, DOCX, XLSX, JPG, and PNG are accepted for any row that is shown, and the general drop zone is gone.
     */
    public function test_a_pdf_docx_xlsx_jpg_and_png_are_accepted_for_any_shown_row_and_dropzone_removed(): void
    {
        $date = $this->validBookableDate();
        $page = $this->actingAs($this->owner)->get(route('bookings.create', [
            'room' => $this->room->id,
            'date' => $date,
            'start' => '09:00',
            'end' => '11:00',
        ]));

        $page->assertStatus(200);
        $page->assertDontSee('Drop file or browse');
        $page->assertDontSee('triggerNextMissingDocUpload', false);
        $page->assertSee('accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png"', false);

        $rows = [
            'room_permission',
            'event_layout',
            'event_rundown',
            'work_permit',
            'jsa',
            'ktp',
            'goods_in_out',
        ];

        foreach ($rows as $rowKey) {
            $files = [
                $this->makeRealPdfUpload("{$rowKey}.pdf"),
                $this->makeDocxUpload("{$rowKey}.docx"),
                $this->makeXlsxUpload("{$rowKey}.xlsx"),
                UploadedFile::fake()->image("{$rowKey}.jpg", 120, 120),
                UploadedFile::fake()->image("{$rowKey}.png", 120, 120),
            ];

            foreach ($files as $upload) {
                $res = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
                    'room_id' => $this->room->id,
                    'doc_key' => $rowKey,
                    'file' => $upload,
                ]);

                $res->assertStatus(200, "Failed uploading {$upload->getClientOriginalName()} for row {$rowKey}");
                $res->assertJson([
                    'ok' => true,
                    'key' => $rowKey,
                ]);
            }
        }
    }

    /**
     * b) EXE, PHP, and an .exe renamed to .pdf (plus non-ZIP renamed to .docx) are rejected with the wrong-type message.
     */
    public function test_b_exe_php_and_exe_renamed_to_pdf_are_rejected_with_wrong_type_message(): void
    {
        $expectedWrongType = 'This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.';

        $badFiles = [
            UploadedFile::fake()->createWithContent('installer.exe', "MZ\x90\x00\x03\x00\x00\x00Windows PE binary"),
            UploadedFile::fake()->createWithContent('shell.php', "<?php echo 'hacked'; ?>"),
            UploadedFile::fake()->createWithContent('spoofed.pdf', "MZ\x90\x00\x03\x00\x00\x00Disguised EXE as PDF"),
            UploadedFile::fake()->createWithContent('fake.docx', 'Plain text pretending to be a DOCX zip'),
        ];

        foreach ($badFiles as $badFile) {
            $res = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
                'room_id' => $this->room->id,
                'doc_key' => 'room_permission',
                'file' => $badFile,
            ]);

            $res->assertStatus(422, "Expected rejection for {$badFile->getClientOriginalName()}");
            $this->assertSame($expectedWrongType, $res->json('message'));
        }
    }

    /**
     * c) A 5 MB file is accepted. A 5.1 MB file is rejected.
     */
    public function test_c_5mb_file_is_accepted_and_5_1mb_file_is_rejected(): void
    {
        $fiveMbBytes = 5 * 1024 * 1024; // 5,242,880 bytes
        $fivePointOneMbBytes = (int) round(5.1 * 1024 * 1024); // 5,347,738 bytes

        $okPdf = $this->makeRealPdfUpload('exact_5mb.pdf', $fiveMbBytes);
        $okRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $okPdf,
        ]);
        $okRes->assertStatus(200);
        $okRes->assertJson(['ok' => true, 'key' => 'room_permission']);

        $tooBigPdf = $this->makeRealPdfUpload('over_5_1mb.pdf', $fivePointOneMbBytes);
        $failRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'event_layout',
            'file' => $tooBigPdf,
        ]);
        $failRes->assertStatus(422);
        $this->assertSame('This file is larger than 5 MB.', $failRes->json('message'));
    }

    /**
     * d) Replace keeps one row and deletes the old file from storage.
     */
    public function test_d_replace_keeps_one_row_and_deletes_old_file_from_storage(): void
    {
        $firstRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('first.pdf'),
        ]);
        $firstRes->assertStatus(200);
        $oldPath = $firstRes->json('doc.path');
        Storage::disk('local')->assertExists($oldPath);

        $replaceRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeDocxUpload('replacement.docx'),
        ]);
        $replaceRes->assertStatus(200);
        $newPath = $replaceRes->json('doc.path');

        $this->assertNotSame($oldPath, $newPath);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($newPath);

        $draftMap = session("booking_draft_docs.{$this->room->id}", []);
        $this->assertCount(1, $draftMap);
        $this->assertSame('replacement.docx', $draftMap['room_permission']['name']);
    }

    /**
     * e) Remove sets the row to Missing, deletes file from storage, and Next is blocked while a required row is missing.
     */
    public function test_e_remove_sets_row_to_missing_and_next_is_blocked_while_required_row_missing(): void
    {
        $uploadRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('attached.pdf'),
        ]);
        $uploadRes->assertStatus(200);
        $storedPath = $uploadRes->json('doc.path');
        Storage::disk('local')->assertExists($storedPath);

        // Next succeeds while attached
        $stepOk = $this->actingAs($this->owner)->postJson(route('bookings.validate-step'), [
            'step' => 4,
            'room_id' => $this->room->id,
            'has_vendor' => false,
        ]);
        $stepOk->assertStatus(200);

        // Remove sets row back to Missing and deletes file from storage
        $removeRes = $this->actingAs($this->owner)->deleteJson(
            route('bookings.draft-documents.destroy', ['room' => $this->room->id, 'docKey' => 'room_permission'])
        );
        $removeRes->assertStatus(200);
        $removeRes->assertJson(['ok' => true, 'key' => 'room_permission', 'status' => 'missing']);

        Storage::disk('local')->assertMissing($storedPath);
        $this->assertNull(session("booking_draft_docs.{$this->room->id}.room_permission"));

        // Next is now blocked with exact required message for the row
        $stepBlocked = $this->actingAs($this->owner)->postJson(route('bookings.validate-step'), [
            'step' => 4,
            'room_id' => $this->room->id,
            'has_vendor' => false,
        ]);
        $stepBlocked->assertStatus(422);
        $this->assertSame(
            'Attach the signed Room Permission Form.',
            $stepBlocked->json('errors.room_permission_form.0')
        );
    }

    /**
     * f) Remove and Replace return 403 for another user, and are refused after Submit (and hidden on show page).
     */
    public function test_f_remove_and_replace_return_403_for_other_user_and_are_refused_after_submit(): void
    {
        // 1. Owner uploads a draft document
        $uploadRes = $this->actingAs($this->owner)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $this->makeRealPdfUpload('owner_draft.pdf'),
        ]);
        $uploadRes->assertStatus(200);
        $draftPath = $uploadRes->json('doc.path');

        // 2. Another user attempting to Replace or Remove owner's draft gets 403
        $otherReplaceDraft = $this->actingAs($this->otherUser)->postJson(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'owner_id' => $this->owner->id,
            'file' => $this->makeRealPdfUpload('hijack.pdf'),
        ]);
        $otherReplaceDraft->assertStatus(403);

        $otherRemoveDraft = $this->actingAs($this->otherUser)->deleteJson(
            route('bookings.draft-documents.destroy', ['room' => $this->room->id, 'docKey' => 'room_permission'])
        );
        $otherRemoveDraft->assertStatus(403);
        Storage::disk('local')->assertExists($draftPath);

        // 3. Owner submits the booking
        $actName = EventActivity::orderBy('id')->value('name') ?? 'Presentation';
        $evTypeId = EventType::orderBy('id')->value('id') ?? 1;

        $submitRes = $this->actingAs($this->owner)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->owner->name,
            'npm_nik' => $this->owner->npm_nik,
            'faculty_unit_id' => $this->owner->faculty_unit_id,
            'phone' => $this->owner->phone,
            'requester_type' => 'student',
            'event_name' => 'Submitted Document Lock Event',
            'event_type_id' => $evTypeId,
            'activities' => [$actName],
            'description' => 'Testing post-submit document lock',
            'participant_count' => 20,
            'event_date' => $this->validBookableDate(),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'has_vendor' => false,
        ]);
        $submitRes->assertSessionHasNoErrors();

        $booking = RoomBooking::where('event_name', 'Submitted Document Lock Event')->firstOrFail();
        $document = Document::where('request_id', $booking->request_id)->firstOrFail();
        Storage::disk('local')->assertExists($document->file_name);

        // 4. Booking detail page hides Replace and Remove after Submit
        $showRes = $this->actingAs($this->owner)->get(route('bookings.show', $booking));
        $showRes->assertStatus(200);
        $showRes->assertDontSee('>Replace<', false);
        $showRes->assertDontSee('>Remove<', false);

        // 5. Another user gets 403 on submitted booking Replace and Remove
        $this->actingAs($this->otherUser)
            ->postJson(route('bookings.documents.replace', [$booking, $document]), [
                'file' => $this->makeRealPdfUpload('other.pdf'),
            ])
            ->assertStatus(403);

        $this->actingAs($this->otherUser)
            ->deleteJson(route('bookings.documents.destroy', [$booking, $document]))
            ->assertStatus(403);

        // 6. Owner is refused (422) when trying to Replace or Remove after Submit; file and DB row stay intact
        $this->actingAs($this->owner)
            ->postJson(route('bookings.documents.replace', [$booking, $document]), [
                'file' => $this->makeDocxUpload('late_replace.docx'),
            ])
            ->assertStatus(422);

        $this->actingAs($this->owner)
            ->deleteJson(route('bookings.documents.destroy', [$booking, $document]))
            ->assertStatus(422);

        $this->assertDatabaseHas('documents', ['id' => $document->id]);
        Storage::disk('local')->assertExists($document->file_name);
    }

    /**
     * g) The download of a GA template returns the same content type as the uploaded file.
     */
    public function test_g_ga_template_download_returns_same_content_type_as_uploaded_file(): void
    {
        $template = FormTemplate::firstOrCreate(
            ['document_type' => FormTemplate::ROOM_PERMISSION_FORM],
            ['template_name' => 'Room Permission Form']
        );

        $cases = [
            [$this->makeRealPdfUpload('template.pdf'), 'application/pdf'],
            [$this->makeDocxUpload('template.docx'), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
            [$this->makeXlsxUpload('template.xlsx'), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            [UploadedFile::fake()->image('template.jpg', 100, 100), 'image/jpeg'],
            [UploadedFile::fake()->image('template.png', 100, 100), 'image/png'],
        ];

        foreach ($cases as [$upload, $expectedMime]) {
            $upRes = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
                'file' => $upload,
            ]);
            $upRes->assertSessionHasNoErrors();

            $dlRes = $this->actingAs($this->owner)->get(route('templates.download', 'room_permission'));
            $dlRes->assertStatus(200);
            $this->assertStringStartsWith($expectedMime, (string) $dlRes->headers->get('Content-Type'));
        }
    }
}
