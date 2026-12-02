<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingSubmitTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Blacklist::query()->delete();
        \App\Models\Violation::query()->delete();
        RoomBooking::query()->delete();

        $this->requester = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->firstOrFail();
        $this->room = Room::where('code', 'B210A')->firstOrFail();
    }

    public function test_two_bookings_generate_different_sequential_reference_numbers(): void
    {
        $eventDate = Carbon::now('Asia/Jakarta')->addDays(15)->toDateString();

        $res1 = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Morning AI Colloquium',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Morning session on artificial intelligence.',
            'participant_count' => 30,
            'event_date' => $eventDate,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('permission1.pdf', 200, 'application/pdf'),
        ]);

        $res1->assertSessionHasNoErrors();

        $res2 = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Afternoon Systems Workshop',
            'event_type' => 'Training',
            'activities' => ['Workshop'],
            'description' => 'Afternoon hands-on systems engineering lab.',
            'participant_count' => 25,
            'event_date' => $eventDate,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('permission2.pdf', 200, 'application/pdf'),
        ]);

        $res2->assertSessionHasNoErrors();

        $b1 = RoomBooking::where('event_name', 'Morning AI Colloquium')->firstOrFail();
        $b2 = RoomBooking::where('event_name', 'Afternoon Systems Workshop')->firstOrFail();

        $this->assertNotEquals($b1->reference_no, $b2->reference_no);
        $this->assertMatchesRegularExpression('/^MS-\d{4}-\d{4}$/', $b1->reference_no);
        $this->assertMatchesRegularExpression('/^MS-\d{4}-\d{4}$/', $b2->reference_no);
    }

    public function test_has_vendor_boolean_and_description_are_saved_in_correct_columns(): void
    {
        $date1 = Carbon::now('Asia/Jakarta')->addDays(16)->toDateString();
        $date2 = Carbon::now('Asia/Jakarta')->addDays(17)->toDateString();

        $typedDescriptionYes = 'Annual student research showcase with external stage contractor.';
        $resYes = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::ORGANIZATION,
            'event_name' => 'Event With Vendor',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => $typedDescriptionYes,
            'participant_count' => 35,
            'event_date' => $date1,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Theater',
            'has_vendor' => 'yes',
            'vendor_company' => 'PT Stage Production',
            'pic_name' => 'Budi Santoso',
            'rules_confirmed' => '1',
            'room_permission_form' => UploadedFile::fake()->create('perm_yes.pdf', 200, 'application/pdf'),
            'work_permit_doc' => UploadedFile::fake()->create('work_permit.pdf', 200, 'application/pdf'),
            'jsa_doc' => UploadedFile::fake()->create('jsa.pdf', 200, 'application/pdf'),
            'ktp_docs' => [UploadedFile::fake()->create('ktp.jpg', 200, 'image/jpeg')],
        ]);

        $resYes->assertSessionHasNoErrors();

        $bookingYes = RoomBooking::with('vendor')->where('event_name', 'Event With Vendor')->firstOrFail();
        $this->assertTrue($bookingYes->has_vendor);
        $this->assertSame($typedDescriptionYes, $bookingYes->description);

        $typedDescriptionNo = 'Internal department faculty peer review without any external vendor.';
        $resNo = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->room->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Event Without Vendor',
            'event_type' => 'Meeting',
            'activities' => ['Discussion'],
            'description' => $typedDescriptionNo,
            'participant_count' => 20,
            'event_date' => $date2,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'has_vendor' => 'no',
            'room_permission_form' => UploadedFile::fake()->create('perm_no.pdf', 200, 'application/pdf'),
        ]);

        $resNo->assertSessionHasNoErrors();

        $bookingNo = RoomBooking::with('vendor')->where('event_name', 'Event Without Vendor')->firstOrFail();
        $this->assertFalse($bookingNo->has_vendor);
        $this->assertSame($typedDescriptionNo, $bookingNo->description);
    }
}
