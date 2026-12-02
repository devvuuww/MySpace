<?php

namespace Tests\Feature;

use App\Models\Blacklist;
use App\Models\Document;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingFeatureTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $otherRequester;
    protected User $gaStaff;
    protected Room $classroom;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Mail::fake();

        Blacklist::query()->delete();
        Violation::query()->delete();

        $requesters = User::where('role', User::REQUESTER)->where('is_profile_complete', true)->take(2)->get();
        $this->requester = $requesters[0];
        $this->otherRequester = $requesters[1];
        $this->gaStaff = User::where('role', User::GA_STAFF)->firstOrFail();
        $this->classroom = Room::where('code', 'B210A')->firstOrFail();
    }

    public function test_incomplete_profile_redirects_to_complete_page(): void
    {
        $incompleteUser = User::where('is_profile_complete', false)->first() ?? User::create([
            'name' => 'Incomplete Test Requester',
            'email' => 'incomplete.test.' . uniqid() . '@student.uph.edu',
            'role' => User::REQUESTER,
            'is_profile_complete' => false,
        ]);

        $response = $this->actingAs($incompleteUser)->get(route('rooms.index'));
        $response->assertRedirect(route('profile.complete'));
    }

    public function test_lead_time_rejection(): void
    {
        $tomorrow = Carbon::now('Asia/Jakarta')->addDay()->toDateString();
        $fakePdf = UploadedFile::fake()->create('permission.pdf', 200, 'application/pdf');

        $response = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->classroom->id,
            'name' => $this->requester->name,
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Next Day Seminar',
            'event_type' => 'Seminar',
            'activities' => ['Presentation'],
            'description' => 'Test event description',
            'participant_count' => 20,
            'event_date' => $tomorrow,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'room_setup' => 'Classroom',
            'room_permission_form' => $fakePdf,
        ]);

        $response->assertSessionHasErrors('event_date');
    }

    public function test_successful_booking_submission(): void
    {
        $validDate = Carbon::now('Asia/Jakarta')->addDays(20)->toDateString();
        $fakePdf = UploadedFile::fake()->create('permission.pdf', 300, 'application/pdf');

        $response = $this->actingAs($this->requester)->post(route('bookings.store'), [
            'room_id' => $this->classroom->id,
            'name' => 'John Doe Updated',
            'npm_nik' => $this->requester->npm_nik,
            'faculty_unit_id' => $this->requester->faculty_unit_id,
            'phone' => $this->requester->phone,
            'requester_type' => RoomBooking::STUDENT,
            'event_name' => 'Successful Workshop v2',
            'event_type' => 'Training',
            'activities' => ['Presentation', 'Workshop'],
            'description' => 'Workshop description',
            'participant_count' => 25,
            'event_date' => $validDate,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'room_setup' => 'Classroom',
            'room_permission_form' => $fakePdf,
        ]);

        $booking = RoomBooking::where('event_name', 'Successful Workshop v2')->first();
        $this->assertNotNull($booking);
        $this->assertSame(RequestModel::PENDING, $booking->status);
        $this->assertStringStartsWith('MS-', $booking->reference_no);

        $response->assertRedirect(route('bookings.show', $booking));

        $this->assertDatabaseHas('status_histories', [
            'request_id' => $booking->request_id,
            'from_status' => null,
            'to_status' => RequestModel::PENDING,
            'changed_by' => $this->requester->id,
        ]);

        $this->assertDatabaseHas('documents', [
            'request_id' => $booking->request_id,
            'document_type' => Document::ROOM_PERMISSION_FORM,
        ]);
    }
}
