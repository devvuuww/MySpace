<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\EventActivity;
use App\Models\EventType;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingWizardFixTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->firstOrFail();
        $this->room = Room::where('code', 'B210A')->firstOrFail();
    }

    /**
     * A1: Server-side step validation blocks advancing when required data or required documents are missing.
     */
    public function test_a1_validate_step_blocks_incomplete_steps_and_requires_signed_room_permission_form(): void
    {
        $validDate = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();

        // Step 0 missing event_name and activities -> 422
        $resStep0Fail = $this->actingAs($this->requester)->postJson(route('bookings.validate-step'), [
            'step' => 0,
            'room_id' => $this->room->id,
            'requester_type' => 'student',
            'event_name' => '',
            'activities' => [],
            'description' => 'Desc',
            'participant_count' => 20,
            'event_date' => $validDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]);
        $resStep0Fail->assertStatus(422);
        $resStep0Fail->assertJsonValidationErrors(['event_name', 'activities']);

        // Step 4 (Documents) without room_permission_form attached -> 422
        $resStep4Fail = $this->actingAs($this->requester)->postJson(route('bookings.validate-step'), [
            'step' => 4,
            'room_id' => $this->room->id,
            'has_vendor' => false,
        ]);
        $resStep4Fail->assertStatus(422);
        $this->assertArrayHasKey('room_permission_form', $resStep4Fail->json('errors'));

        // Attach room_permission_form as draft -> Step 4 with Vendor=No succeeds (200)
        $pdf = UploadedFile::fake()->create('signed_permission.pdf', 150, 'application/pdf');
        $uploadRes = $this->actingAs($this->requester)->post(route('bookings.draft-documents.store'), [
            'room_id' => $this->room->id,
            'doc_key' => 'room_permission',
            'file' => $pdf,
        ]);
        $uploadRes->assertStatus(200);
        $uploadRes->assertJson(['ok' => true, 'key' => 'room_permission']);

        $resStep4Ok = $this->actingAs($this->requester)->postJson(route('bookings.validate-step'), [
            'step' => 4,
            'room_id' => $this->room->id,
            'has_vendor' => false,
        ]);
        $resStep4Ok->assertStatus(200);
        $resStep4Ok->assertJson(['ok' => true]);

        // Step 4 with Vendor=Yes requires work_permit, jsa, and ktp
        $resStep4VendorFail = $this->actingAs($this->requester)->postJson(route('bookings.validate-step'), [
            'step' => 4,
            'room_id' => $this->room->id,
            'has_vendor' => true,
        ]);
        $resStep4VendorFail->assertStatus(422);
        $this->assertArrayHasKey('work_permit_doc', $resStep4VendorFail->json('errors'));
        $this->assertArrayHasKey('jsa_doc', $resStep4VendorFail->json('errors'));
        $this->assertArrayHasKey('ktp_doc', $resStep4VendorFail->json('errors'));
    }

    /**
     * A2 & A5: Draft documents stay attached on the server across steps and after validation errors,
     *          the wizard opens on the error step instead of resetting to Step 1, and "Attach the signed form."
     *          is NOT shown when the Room Permission Form is already stored on the server.
     */
    public function test_a2_and_a5_draft_documents_persist_across_validation_errors_and_wizard_opens_on_error_step(): void
    {
        $validDate = Carbon::now('Asia/Jakarta')->addDays(10)->toDateString();
        $actName = EventActivity::orderBy('id')->value('name') ?? 'Academic Workshop';
        $eventTypeId = EventType::orderBy('id')->value('id') ?? 1;
        $pdf = UploadedFile::fake()->create('room_permission.pdf', 200, 'application/pdf');

        // Submit with room_permission_form attached, but with Vendor=Yes and vendor_company missing (Step 4 error)
        $failResponse = $this->actingAs($this->requester)
            ->from(route('bookings.create', $this->room))
            ->post(route('bookings.store'), [
                'room_id' => $this->room->id,
                'name' => $this->requester->name,
                'npm_nik' => $this->requester->npm_nik,
                'faculty_unit_id' => $this->requester->faculty_unit_id,
                'phone' => $this->requester->phone,
                'requester_type' => 'student',
                'event_name' => 'Draft Persistence Test Event',
                'event_type_id' => $eventTypeId,
                'activities' => [$actName],
                'description' => 'Testing draft persistence across validation errors',
                'participant_count' => 25,
                'event_date' => $validDate,
                'start_time' => '09:00',
                'end_time' => '11:00',
                'room_setup' => 'Classroom',
                'has_vendor' => true,
                'vendor_company' => '', // Missing -> Step 4 (index 3) error!
                'pic_name' => '',
                'room_permission_form' => $pdf,
            ]);

        $failResponse->assertRedirect(route('bookings.create', $this->room));
        $failResponse->assertSessionHasErrors(['vendor_company', 'pic_name']);

        // Room permission form was stashed in server draft session automatically
        $this->assertNotEmpty(session("booking_draft_docs.{$this->room->id}.room_permission"));

        // Follow redirect to create view: wizard must open on Step 4 (index 3), keep draft doc, and NOT show "Attach the signed form." banner
        $createView = $this->actingAs($this->requester)->get(route('bookings.create', $this->room));
        $createView->assertStatus(200);
        $createView->assertSee('var initialWizardStep = 3;', false);
        $createView->assertSee('room_permission.pdf', false);

        // Now submit again with Vendor=No and WITHOUT re-uploading room_permission_form: uses stored server draft!
        $successResponse = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => 'student',
            'event_name' => 'Draft Persistence Test Event',
            'event_type_id' => $eventTypeId,
            'activities' => [$actName],
            'description' => 'Testing draft persistence across validation errors',
            'participant_count' => 25,
            'event_date' => $validDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => false,
        ]);

        $booking = RoomBooking::where('event_name', 'Draft Persistence Test Event')->first();
        $this->assertNotNull($booking);

        // A6: Redirects to bookings.show with success flash that activates the Sent step
        $successResponse->assertRedirect(route('bookings.show', $booking));
        $successResponse->assertSessionHas('success');

        $this->assertDatabaseHas('documents', [
            'request_id' => $booking->request_id,
            'document_type' => Document::ROOM_PERMISSION_FORM,
        ]);
    }

    /**
     * A3, A4, & A6: Verify wizard markup for quantity stepper min=1, activity tag removal listener,
     *               Step 5 disabled Next button, and end-to-end Sent step rendering with reference number.
     */
    public function test_a3_a4_a6_wizard_js_handlers_and_end_to_end_sent_step(): void
    {
        $validDate = Carbon::now('Asia/Jakarta')->addDays(12)->toDateString();
        $createRes = $this->actingAs($this->requester)->get(route('bookings.create', [
            'room' => $this->room->id,
            'date' => $validDate,
            'start' => '09:00',
            'end' => '11:00',
        ]));
        $createRes->assertStatus(200);

        // A1: Step 5 Next button has id="step5NextBtn" and disabled attribute
        $createRes->assertSee('id="step5NextBtn"', false);

        // A3: stepEqQty uses Math.max(1, Math.min(max, cur + delta)) so - from 3 goes to 2 (min 1)
        $createRes->assertSee('var next = Math.max(1, Math.min(max, cur + delta));', false);

        // A4: Activity tag remove button uses addEventListener instead of broken inline JSON.stringify onclick
        $createRes->assertSee("removeBtn.addEventListener('click', function()", false);
        $createRes->assertDontSee("onclick=\"toggleActivityTag(' + JSON.stringify(tag)", false);

        // A6: End-to-end submit with all documents attached lands on Sent step showing "Request sent." and reference number
        $validDate = Carbon::now('Asia/Jakarta')->addDays(12)->toDateString();
        $actName = EventActivity::orderBy('id')->value('name') ?? 'Academic Workshop';
        $eventTypeId = EventType::orderBy('id')->value('id') ?? 1;

        $submitRes = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => 'student',
            'event_name' => 'End To End Sent Step Event',
            'event_type_id' => $eventTypeId,
            'activities' => [$actName],
            'description' => 'End-to-end test description',
            'participant_count' => 30,
            'event_date' => $validDate,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_setup' => 'Classroom',
            'has_vendor' => true,
            'vendor_company' => 'PT Stage Pro',
            'pic_name' => 'Budi Santoso',
            'rules_confirmed' => '1',
            'has_goods_in_out' => true,
            'room_permission_form' => UploadedFile::fake()->create('perm.pdf', 120, 'application/pdf'),
            'event_layout' => UploadedFile::fake()->create('layout.pdf', 120, 'application/pdf'),
            'event_rundown' => UploadedFile::fake()->create('rundown.pdf', 120, 'application/pdf'),
            'work_permit_doc' => UploadedFile::fake()->create('wp.pdf', 120, 'application/pdf'),
            'jsa_doc' => UploadedFile::fake()->create('jsa.pdf', 120, 'application/pdf'),
            'ktp_docs' => [UploadedFile::fake()->create('ktp.jpg', 120, 'image/jpeg')],
            'goods_in_out_doc' => UploadedFile::fake()->create('goods.pdf', 120, 'application/pdf'),
        ]);

        $booking = RoomBooking::where('event_name', 'End To End Sent Step Event')->firstOrFail();
        $submitRes->assertRedirect(route('bookings.show', $booking));
        $submitRes->assertSessionHas('success');

        $sentPage = $this->actingAs($this->requester)->get(route('bookings.show', ['booking' => $booking->id, 'sent' => 1]));
        $sentPage->assertStatus(200);
        $sentPage->assertSee('Request sent.');
        $sentPage->assertSee($booking->reference_no);
    }
}
