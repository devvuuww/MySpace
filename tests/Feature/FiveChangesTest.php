<?php

namespace Tests\Feature;

use App\Models\BannerLocation;
use App\Models\BannerType;
use App\Models\Blacklist;
use App\Models\EquipmentItem;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\FormTemplate;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SemesterConfig;
use App\Models\User;
use App\Models\Violation;
use App\Services\BookingRulesService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FiveChangesTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $gaStaff;
    protected User $itdAdmin;
    protected Room $room40;
    protected Room $auditorium;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
        Mail::fake();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_FIVE',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->requester = User::create([
            'name' => 'Five Changes Requester',
            'email' => 'requester.five.' . uniqid() . '@gmail.com',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081259001',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290001111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->gaStaff = User::create([
            'name' => 'Five Changes GA',
            'email' => 'ga.five.' . uniqid() . '@gmail.com',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081259002',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290002222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->itdAdmin = User::create([
            'name' => 'Five Changes ITD',
            'email' => 'itd.five.' . uniqid() . '@gmail.com',
            'role' => User::ITD_ADMIN,
            'npm_nik' => '01081259003',
            'faculty_unit_id' => $faculty->id,
            'phone' => '081290003333',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $classroomCat = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $auditoriumCat = RoomCategory::where('is_auditorium', true)->first()
            ?? RoomCategory::create([
                'code' => 'AUD_FIVE',
                'name' => 'Auditorium',
                'default_lead_days' => 5,
                'is_auditorium' => true,
                'requires_checkin' => false,
            ]);

        $this->room40 = Room::create([
            'code' => 'FC401',
            'name' => 'FC401 - 40 SEAT CLASSROOM',
            'building' => 'Building B',
            'category_id' => $classroomCat->id,
            'capacity' => 40,
            'dimensions' => '8m x 10m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $this->auditorium = Room::create([
            'code' => 'FCAUD',
            'name' => 'FCAUD - AUDITORIUM HALL',
            'building' => 'Building D',
            'category_id' => $auditoriumCat->id,
            'capacity' => 200,
            'dimensions' => '20m x 30m',
            'operating_hours' => '07:00 - 22:00',
            'lead_time_days' => 5,
            'status' => Room::AVAILABLE,
        ]);
    }

    protected function validBookableDate(?Room $room = null): string
    {
        $room = $room ?? $this->room40;
        $date = app(BookingRulesService::class)->getEarliestBookableDate($room)->copy()->addDays(2);
        while ($date->isSunday()) {
            $date->addDay();
        }

        return $date->toDateString();
    }

    protected function baseBookingPayload(array $overrides = [], ?Room $room = null): array
    {
        $room = $room ?? $this->room40;
        $actName = EventActivity::orderBy('id')->value('name') ?? 'Presentation';
        $evTypeId = EventType::orderBy('id')->value('id') ?? 1;

        return array_merge([
            'room_id' => $room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => 'student',
            'event_name' => 'Five Changes Test Event',
            'event_type_id' => $evTypeId,
            'activities' => [$actName],
            'description' => 'Valid event description for testing.',
            'participant_count' => 25,
            'event_date' => $this->validBookableDate($room),
            'start_time' => '09:00',
            'end_time' => '11:00',
            'setup_note' => 'Extra whiteboard markers please.',
            'has_vendor' => false,
            'room_permission_form' => UploadedFile::fake()->create('perm.pdf', 150, 'application/pdf'),
        ], $overrides);
    }

    /**
     * a) The "Eligible Slot" chip does not appear on the room detail page.
     */
    public function test_a_eligible_slot_chip_does_not_appear_on_room_detail_page(): void
    {
        $date = $this->validBookableDate();

        $resDefault = $this->actingAs($this->requester)->get(route('rooms.show', [
            'room' => $this->room40->id,
            'date' => $date,
        ]));
        $resDefault->assertStatus(200);
        $resDefault->assertSee('Your selection');
        $resDefault->assertSee('Book slot');
        $resDefault->assertDontSee('Eligible Slot');
        $resDefault->assertDontSee('selectionEligibleChip', false);

        $resValidSlot = $this->actingAs($this->requester)->get(route('rooms.show', [
            'room' => $this->room40->id,
            'date' => $date,
            'start' => '09:00',
            'end' => '11:00',
        ]));
        $resValidSlot->assertStatus(200);
        $resValidSlot->assertSee('Selected: 09:00–11:00');
        $resValidSlot->assertDontSee('Eligible Slot');
    }

    /**
     * b) The Setup step has no Room setup field, but still has the Setup note (for both classroom and auditorium).
     */
    public function test_b_setup_step_has_no_room_setup_field_but_keeps_setup_note(): void
    {
        foreach ([$this->room40, $this->auditorium] as $targetRoom) {
            $date = $this->validBookableDate($targetRoom);
            $res = $this->actingAs($this->requester)->get(route('bookings.create', [
                'room' => $targetRoom->id,
                'date' => $date,
                'start' => '09:00',
                'end' => '11:00',
            ]));

            $res->assertStatus(200);
            $res->assertDontSee('name="room_setup"', false);
            $res->assertDontSee('GA facility crews will arrange');
            $res->assertSee('name="setup_note"', false);
            $res->assertSee('Setup note (Optional)');
        }

        // Submitting without room_setup succeeds and saves setup_note
        $submit = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload(['event_name' => 'No Room Setup Field Booking', 'setup_note' => 'Place podium on left'])
        );
        $submit->assertSessionHasNoErrors();

        $saved = RoomBooking::where('event_name', 'No Room Setup Field Booking')->first();
        $this->assertNotNull($saved);
        $this->assertSame('Place podium on left', $saved->setup_note);
    }

    /**
     * c) Participants equal to capacity is accepted. Capacity plus one is rejected with the capacity message.
     */
    public function test_c_participants_equal_to_capacity_accepted_and_capacity_plus_one_rejected(): void
    {
        $date = $this->validBookableDate($this->room40);

        $formRes = $this->actingAs($this->requester)->get(route('bookings.create', [
            'room' => $this->room40->id,
            'date' => $date,
            'start' => '09:00',
            'end' => '11:00',
        ]));
        $formRes->assertStatus(200);
        $formRes->assertSee('Max 40 people in this room');
        $formRes->assertSee('max="40"', false);

        // 41 participants -> rejected with exact capacity message
        $rejectRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'event_name' => 'Over Capacity 41 Event',
                'participant_count' => 41,
            ])
        );
        $rejectRes->assertSessionHasErrors('participant_count');
        $this->assertSame(
            'Capacity exceeded: this room holds up to 40 people.',
            session('errors')->first('participant_count')
        );
        $this->assertNull(RoomBooking::where('event_name', 'Over Capacity 41 Event')->first());

        // 40 participants -> accepted
        $acceptRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'event_name' => 'Exact Capacity 40 Event',
                'participant_count' => 40,
            ])
        );
        $acceptRes->assertSessionHasNoErrors();
        $this->assertNotNull(RoomBooking::where('event_name', 'Exact Capacity 40 Event')->first());
    }

    /**
     * d) Templates: pdf, docx, xlsx, jpg, and png are accepted. exe is rejected. A 6 MB file is rejected
     *    with the size message. The requester download returns the same content type.
     */
    public function test_d_templates_formats_mime_size_and_download_content_type(): void
    {
        $template = FormTemplate::firstOrCreate(
            ['document_type' => FormTemplate::ROOM_PERMISSION_FORM],
            ['template_name' => 'Room Permission Form']
        );

        $validCases = [
            ['name' => 'form.pdf', 'mime' => 'application/pdf', 'expectedType' => 'application/pdf', 'label' => 'PDF'],
            [
                'name' => 'form.docx',
                'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'expectedType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'label' => 'DOCX',
            ],
            [
                'name' => 'sheet.xlsx',
                'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'expectedType' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'label' => 'XLSX',
            ],
            ['name' => 'sample.jpg', 'mime' => 'image/jpeg', 'expectedType' => 'image/jpeg', 'label' => 'JPG'],
            ['name' => 'sample.png', 'mime' => 'image/png', 'expectedType' => 'image/png', 'label' => 'PNG'],
        ];

        foreach ($validCases as $case) {
            $file = str_starts_with($case['mime'], 'image/')
                ? UploadedFile::fake()->image($case['name'], 200, 200)
                : UploadedFile::fake()->create($case['name'], 120, $case['mime']);

            $res = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
                'file' => $file,
            ]);
            $res->assertSessionHasNoErrors();

            $template->refresh();
            $ext = pathinfo($case['name'], PATHINFO_EXTENSION);
            $this->assertSame("templates/Room Permission Form.{$ext}", $template->file_name);

            // GA index shows format and size
            $gaPage = $this->actingAs($this->gaStaff)->get(route('ga.templates.index'));
            $gaPage->assertStatus(200);
            $gaPage->assertSee($case['label']);

            // Requester download returns exact content type and filename
            $dl = $this->actingAs($this->requester)->get(route('templates.download', 'room_permission'));
            $dl->assertStatus(200);
            $this->assertStringStartsWith($case['expectedType'], (string) $dl->headers->get('Content-Type'));
            $this->assertStringContainsString("Room Permission Form.{$ext}", (string) $dl->headers->get('Content-Disposition'));
        }

        // .exe is rejected
        $exeFile = UploadedFile::fake()->create('malware.exe', 100, 'application/x-msdownload');
        $exeRes = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
            'file' => $exeFile,
        ]);
        $exeRes->assertSessionHasErrors('file');
        $this->assertSame('This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.', session('errors')->first('file'));

        // Spoofed .pdf with executable MIME content is also rejected
        $spoofedPdf = UploadedFile::fake()->create('spoofed.pdf', 100, 'application/x-dosexec');
        $spoofRes = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
            'file' => $spoofedPdf,
        ]);
        $spoofRes->assertSessionHasErrors('file');
        $this->assertSame('This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.', session('errors')->first('file'));

        // 6 MB file (6144 KB) is rejected with size message
        $sixMbPdf = UploadedFile::fake()->create('huge.pdf', 6144, 'application/pdf');
        $sizeRes = $this->actingAs($this->gaStaff)->put(route('ga.templates.update', $template), [
            'file' => $sixMbPdf,
        ]);
        $sizeRes->assertSessionHasErrors('file');
        $this->assertSame('This file is larger than 5 MB.', session('errors')->first('file'));
    }

    /**
     * e) At least one test per message group (booking, equipment, vendor, documents, profile, banner, GA)
     *    returns the exact message from lang/en/errors_myspace.php.
     */
    public function test_e_exact_messages_for_every_message_group(): void
    {
        // 1. Booking (Event) group
        $bookingErrRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'event_name' => '',
                'description' => '',
                'activities' => [],
                'participant_count' => 0,
                'setup_note' => str_repeat('A', 501),
            ])
        );
        $bookingErrRes->assertSessionHasErrors(['event_name', 'description', 'activities', 'participant_count', 'setup_note']);
        $this->assertSame('Event name is required.', session('errors')->first('event_name'));
        $this->assertSame('Description is required.', session('errors')->first('description'));
        $this->assertSame('Choose at least one activity type.', session('errors')->first('activities'));
        $this->assertSame('Participants must be at least 1.', session('errors')->first('participant_count'));
        $this->assertSame('Setup note must be 500 characters or fewer.', session('errors')->first('setup_note'));

        // 2. Equipment group (quantity below 1, other campus without area, and quantity above stock)
        $eqItem = EquipmentItem::create([
            'standard_name' => 'Wireless Mic Test',
            'category' => 'audio',
            'total_stock' => 2,
            'is_active' => true,
        ]);

        $eqMinRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'equipment' => [
                    ['id' => $eqItem->id, 'quantity' => 0, 'location_mode' => 'other_campus', 'usage_location' => ''],
                ],
            ])
        );
        $eqMinRes->assertSessionHasErrors(['equipment.0.quantity', 'equipment.0.usage_location']);
        $this->assertSame('Quantity must be at least 1.', session('errors')->first('equipment.0.quantity'));
        $this->assertSame('Specify the campus area.', session('errors')->first('equipment.0.usage_location'));

        $eqStockRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'equipment' => [
                    ['id' => $eqItem->id, 'quantity' => 5, 'location_mode' => 'in_room', 'usage_location' => $this->room40->name],
                ],
            ])
        );
        $eqStockRes->assertSessionHasErrors('equipment');
        $this->assertSame('Only 2 Wireless Mic Test available for this time.', session('errors')->first('equipment'));

        // 3. Vendor group
        $vendorErrRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'has_vendor' => true,
                'vendor_company' => '',
                'pic_name' => '',
                'pic_phone' => 'invalid-phone!',
                'rules_confirmed' => '',
            ])
        );
        $vendorErrRes->assertSessionHasErrors(['vendor_company', 'pic_name', 'pic_phone', 'rules_confirmed']);
        $this->assertSame('Vendor company name is required.', session('errors')->first('vendor_company'));
        $this->assertSame('PIC name is required.', session('errors')->first('pic_name'));
        $this->assertSame('Enter a valid PIC phone number.', session('errors')->first('pic_phone'));
        $this->assertSame('Confirm the vendor rules to continue.', session('errors')->first('rules_confirmed'));

        // 4. Documents group (missing Room Permission Form, missing vendor doc, wrong type, too large)
        $this->flushSession();
        $noPermPayload = $this->baseBookingPayload(['has_vendor' => true, 'vendor_company' => 'PT Vendor', 'pic_name' => 'Adi', 'rules_confirmed' => '1']);
        unset($noPermPayload['room_permission_form']);
        $docMissingRes = $this->actingAs($this->requester)->post(route('bookings.store'), $noPermPayload);
        $docMissingRes->assertSessionHasErrors(['room_permission_form', 'work_permit_doc']);
        $this->assertSame('Attach the signed Room Permission Form.', session('errors')->first('room_permission_form'));
        $this->assertSame('Attach the Work Permit Form for this vendor.', session('errors')->first('work_permit_doc'));

        $wrongDocRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'room_permission_form' => UploadedFile::fake()->create('perm.exe', 100, 'application/x-msdownload'),
                'event_layout' => UploadedFile::fake()->create('big.pdf', 6144, 'application/pdf'),
            ])
        );
        $wrongDocRes->assertSessionHasErrors(['room_permission_form', 'event_layout']);
        $this->assertSame('This file type is not allowed. Use PDF, Word, Excel, JPG, or PNG.', session('errors')->first('room_permission_form'));
        $this->assertSame('This file is larger than 5 MB.', session('errors')->first('event_layout'));

        // 5. Profile group
        $profileErrRes = $this->actingAs($this->requester)->put(route('profile.update'), [
            'name' => $this->requester->name,
            'npm_nik' => '',
            'faculty_unit_id' => '',
            'phone' => '',
        ]);
        $profileErrRes->assertSessionHasErrors(['npm_nik', 'faculty_unit_id', 'phone']);
        $this->assertSame('NPM or NIK is required.', session('errors')->first('npm_nik'));
        $this->assertSame('Choose your faculty.', session('errors')->first('faculty_unit_id'));
        $this->assertSame('Phone number is required.', session('errors')->first('phone'));

        // 6. Banner group
        $today = Carbon::now('Asia/Jakarta')->addDays(3)->toDateString();
        $bannerErrRes = $this->actingAs($this->requester)->post(route('banners.store'), [
            'title' => '',
            'banner_type' => '',
            'placement_location' => '',
            'banner_size' => '',
            'start_date' => $today,
            'end_date' => $today,
            'artwork_doc' => UploadedFile::fake()->create('art.pdf', 100, 'application/pdf'),
            'approval_letter_doc' => UploadedFile::fake()->create('app.pdf', 100, 'application/pdf'),
        ]);
        $bannerErrRes->assertSessionHasErrors(['title', 'banner_type', 'placement_location', 'banner_size', 'end_date']);
        $this->assertSame('Banner title is required.', session('errors')->first('title'));
        $this->assertSame('Choose a banner type.', session('errors')->first('banner_type'));
        $this->assertSame('Choose a banner location.', session('errors')->first('placement_location'));
        $this->assertSame('Choose a banner size.', session('errors')->first('banner_size'));
        $this->assertSame('End date must be after start date.', session('errors')->first('end_date'));

        // 7. GA / Admin group (semester end_date, semester overlap, rejection reason < 10 chars, room capacity missing)
        $semOrderRes = $this->actingAs($this->itdAdmin)->post(route('admin.semesters.store'), [
            'name' => 'Bad Semester',
            'start_date' => '2028-06-10',
            'end_date' => '2028-06-05',
        ]);
        $semOrderRes->assertSessionHasErrors('end_date');
        $this->assertSame('End date must be after start date.', session('errors')->first('end_date'));

        SemesterConfig::create([
            'semester_name' => 'Existing 2029 Sem',
            'start_date' => '2029-01-01',
            'end_date' => '2029-05-31',
        ]);
        $semOverlapRes = $this->actingAs($this->itdAdmin)->post(route('admin.semesters.store'), [
            'name' => 'Overlapping 2029 Sem',
            'start_date' => '2029-03-01',
            'end_date' => '2029-07-01',
        ]);
        $semOverlapRes->assertSessionHasErrors('overlap');
        $this->assertSame('This date range overlaps another semester.', session('errors')->first('overlap'));

        $gaRoomErrRes = $this->actingAs($this->gaStaff)->post(route('ga.rooms.store'), [
            'name' => 'Test Room GA',
            'building' => 'Building B',
            'capacity' => '',
            'dimensions' => '8m x 8m',
            'operating_hours' => '08:00 - 17:00',
            'lead_time_days' => 3,
        ]);
        $gaRoomErrRes->assertSessionHasErrors('capacity');
        $this->assertSame('Capacity is required.', session('errors')->first('capacity'));

        $pendingReq = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(7000, 7999),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        $pendingBooking = RoomBooking::create([
            'request_id' => $pendingReq->id,
            'room_id' => $this->room40->id,
            'event_name' => 'Pending For Short Reject',
            'event_type_id' => 1,
            'description' => 'Desc',
            'participant_count' => 10,
            'event_date' => $this->validBookableDate(),
            'start_time' => '13:00:00',
            'end_time' => '15:00:00',
            'requester_type' => RoomBooking::STUDENT,
        ]);

        $shortRejectRes = $this->actingAs($this->gaStaff)->post(route('ga.bookings.status', $pendingBooking), [
            'status' => RequestModel::REJECTED,
            'rejection_reason' => 'Too short',
        ]);
        $shortRejectRes->assertSessionHasErrors('rejection_reason');
        $this->assertSame('Reason must be at least 10 characters.', session('errors')->first('rejection_reason'));
    }

    /**
     * f) Overlap, blacklist, lead time, and one-month rules still reject as before.
     */
    public function test_f_overlap_blacklist_lead_time_and_one_month_rules_still_reject(): void
    {
        $rulesService = app(BookingRulesService::class);

        // 1. Lead time rule (room40 has lead_time_days = 3)
        $earliest = $rulesService->getEarliestBookableDate($this->room40);
        $tooEarly = Carbon::now('Asia/Jakarta')->startOfDay()->addDay()->toDateString();
        $leadRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload(['event_date' => $tooEarly, 'event_name' => 'Lead Time Fail'])
        );
        $leadRes->assertSessionHasErrors('event_date');
        $this->assertSame(
            "Bookings must be made at least 3 days ahead. The earliest date is {$earliest->format('d M Y')}.",
            session('errors')->first('event_date')
        );

        // 2. One-month rule
        $tooFar = $rulesService->getLatestBookableDate()->copy()->addDays(5)->toDateString();
        $monthRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload(['event_date' => $tooFar, 'event_name' => 'One Month Fail'])
        );
        $monthRes->assertSessionHasErrors('event_date');
        $this->assertSame(
            'Bookings can only be made up to 1 month ahead.',
            session('errors')->first('event_date')
        );

        // 3. Overlap rule
        $validDate = $this->validBookableDate($this->room40);
        $existingReq = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(8000, 8999),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);
        RoomBooking::create([
            'request_id' => $existingReq->id,
            'room_id' => $this->room40->id,
            'event_name' => 'Existing Slot Holder',
            'event_type_id' => 1,
            'description' => 'Occupied slot',
            'participant_count' => 20,
            'event_date' => $validDate,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
        ]);

        $overlapRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'event_date' => $validDate,
                'start_time' => '10:00',
                'end_time' => '12:00',
                'event_name' => 'Overlap Attempt',
            ])
        );
        $overlapRes->assertSessionHasErrors('start_time');
        $this->assertSame(
            'This time overlaps another booking. Choose another time.',
            session('errors')->first('start_time')
        );

        // 4. Blacklist rule
        $sem = SemesterConfig::orderBy('id')->first() ?? SemesterConfig::create([
            'semester_name' => 'Blacklist Rule Sem',
            'start_date' => Carbon::now('Asia/Jakarta')->subMonth()->toDateString(),
            'end_date' => Carbon::now('Asia/Jakarta')->addMonths(2)->toDateString(),
        ]);
        $violation = Violation::create([
            'user_id' => $this->requester->id,
            'request_id' => $existingReq->id,
            'violation_type' => Violation::NO_SHOW,
            'confirmed_at' => Carbon::now('Asia/Jakarta'),
            'sequence_no' => 99,
            'outcome' => Violation::BLACKLIST,
        ]);
        $endDateObj = Carbon::now('Asia/Jakarta')->startOfDay()->addDays(20);
        Blacklist::create([
            'user_id' => $this->requester->id,
            'violation_id' => $violation->id,
            'semester_config_id' => $sem->id,
            'start_date' => Carbon::now('Asia/Jakarta')->toDateString(),
            'end_date' => $endDateObj->toDateString(),
        ]);

        $blRes = $this->actingAs($this->requester)->post(
            route('bookings.store'),
            $this->baseBookingPayload([
                'event_date' => $validDate,
                'start_time' => '13:00',
                'end_time' => '15:00',
                'event_name' => 'Blacklisted Attempt',
            ])
        );
        $blRes->assertSessionHasErrors('event_date');
        $this->assertSame(
            "You cannot book a room until {$endDateObj->format('d M Y')} because of a blacklist.",
            session('errors')->first('event_date')
        );
    }
}
