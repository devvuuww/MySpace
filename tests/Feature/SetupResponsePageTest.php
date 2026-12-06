<?php

namespace Tests\Feature;

use App\Models\EventType;
use App\Models\FacultyUnit;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SetupResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SetupResponsePageTest extends TestCase
{
    use DatabaseTransactions;

    protected User $requester;
    protected User $gaStaff;
    protected Room $room;
    protected RoomBooking $booking;

    protected function setUp(): void
    {
        parent::setUp();

        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_SRP',
            'name' => 'Faculty of Information Technology',
            'category' => 'FACULTY',
        ]);

        $this->requester = User::create([
            'name' => 'Setup Response Requester',
            'email' => 'srp.req.' . uniqid() . '@uph.edu',
            'role' => User::REQUESTER,
            'requester_type' => 'student',
            'npm_nik' => '01081263' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081263001111',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $this->gaStaff = User::create([
            'name' => 'Setup Response GA',
            'email' => 'srp.ga.' . uniqid() . '@uph.edu',
            'role' => User::GA_STAFF,
            'npm_nik' => '01081263' . random_int(100, 999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081263002222',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);

        $category = RoomCategory::where('code', RoomCategory::AUDITORIUM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $this->room = Room::create([
            'code' => 'SR501',
            'name' => 'SR501 - SETUP RESPONSE ROOM',
            'building' => 'Building D',
            'category_id' => $category->id,
            'capacity' => 100,
            'dimensions' => '12m x 18m',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 5,
            'status' => Room::AVAILABLE,
        ]);

        $evTypeId = EventType::orderBy('id')->value('id') ?? 1;

        $req = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(1000, 9999) . substr(uniqid(), -2),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $this->requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $this->booking = RoomBooking::create([
            'request_id' => $req->id,
            'room_id' => $this->room->id,
            'event_name' => 'Requester Setup Response Event',
            'event_type_id' => $evTypeId,
            'description' => 'Testing simplified requester setup response page.',
            'participant_count' => 30,
            'event_date' => Carbon::now('Asia/Jakarta')->addDays(10)->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Classroom',
            'setup_note' => 'Initial setup note.',
        ]);

        SetupResponse::create([
            'request_id' => $this->booking->request_id,
            'proposed_room_setup' => 'U-Shape',
            'proposed_note' => 'GA proposed U-Shape to match morning seminar.',
            'proposed_by' => $this->gaStaff->id,
            'proposed_at' => Carbon::now('Asia/Jakarta'),
            'response' => SetupResponse::PENDING,
        ]);
    }

    /**
     * a) The page shows exactly one submit button, and the Agree and Disagree radio cards.
     */
    public function test_a_page_shows_one_submit_button_and_agree_disagree_radio_cards(): void
    {
        $res = $this->actingAs($this->requester)->get(route('bookings.setup', $this->booking));
        $res->assertStatus(200);

        $html = $res->getContent();

        // Extract #setupResponseForm markup
        $formMatches = [];
        $this->assertSame(1, preg_match('/<form[^>]*id="setupResponseForm"[^>]*>(.*?)<\/form>/s', $html, $formMatches));
        $formHtml = $formMatches[1];

        // Exactly one type="submit" button inside the setup response form, initially disabled, with text "Submit"
        $submitBtnMatches = [];
        preg_match_all('/<button[^>]*type="submit"[^>]*>(.*?)<\/button>/s', $formHtml, $submitBtnMatches);
        $this->assertCount(1, $submitBtnMatches[0]);
        $this->assertSame('Submit', trim(strip_tags($submitBtnMatches[1][0])));
        $this->assertMatchesRegularExpression('/<button[^>]*id="setupSubmitBtn"[^>]*\bdisabled\b/s', $submitBtnMatches[0][0]);

        // Both Agree and Disagree radio cards are present
        $this->assertMatchesRegularExpression('/<input[^>]*type="radio"[^>]*name="setup_response"[^>]*value="agree"/s', $formHtml);
        $this->assertMatchesRegularExpression('/<input[^>]*type="radio"[^>]*name="setup_response"[^>]*value="disagree"/s', $formHtml);
        $res->assertSee('Agree to setup');
        $res->assertSee('Disagree');
        $res->assertSee('GA proposed U-Shape to match morning seminar.');
        $res->assertSee('Booking stays Pending until GA decides.');
    }

    /**
     * b) The page does not show a second Agree or Disagree button outside the radio cards.
     */
    public function test_b_page_does_not_show_agree_or_disagree_buttons_outside_radio_cards(): void
    {
        $res = $this->actingAs($this->requester)->get(route('bookings.setup', $this->booking));
        $res->assertStatus(200);

        $html = $res->getContent();
        $formMatches = [];
        $this->assertSame(1, preg_match('/<form[^>]*id="setupResponseForm"[^>]*>(.*?)<\/form>/s', $html, $formMatches));
        $formHtml = $formMatches[1];

        $allButtons = [];
        preg_match_all('/<button\b[^>]*>(.*?)<\/button>/s', $formHtml, $allButtons);
        $buttonTexts = array_map(fn (string $inner) => trim(strip_tags($inner)), $allButtons[1]);

        $this->assertSame(['Submit'], $buttonTexts);
        $this->assertNotContains('Agree', $buttonTexts);
        $this->assertNotContains('Disagree', $buttonTexts);
        $this->assertStringNotContainsString('chooseAndSubmitSetup', $html);
    }

    /**
     * c) Posting with AGREED is accepted and the booking stays Pending until GA decides.
     */
    public function test_c_posting_with_agreed_is_accepted_and_booking_stays_pending(): void
    {
        // Works with both canonical 'AGREED' and radio value 'agree'
        $res = $this->actingAs($this->requester)->post(route('bookings.setup.store', $this->booking), [
            'setup_response' => 'AGREED',
            'setup_note' => 'We agree to the U-Shape layout.',
        ]);

        $res->assertRedirect(route('bookings.show', $this->booking));
        $res->assertSessionHas('success');

        $sr = SetupResponse::where('request_id', $this->booking->request_id)->firstOrFail();
        $this->assertSame(SetupResponse::AGREED, $sr->response);
        $this->assertSame('We agree to the U-Shape layout.', $sr->response_note);
        $this->assertSame(RequestModel::PENDING, $this->booking->fresh()->status);

        // Also verify submitting the form's radio value ('agree') + hidden decision field
        $sr->update(['response' => SetupResponse::PENDING, 'response_note' => null]);
        $resRadio = $this->actingAs($this->requester)->post(route('bookings.setup.store', $this->booking), [
            'decision' => 'agree',
            'setup_response' => 'agree',
            'setup_note' => 'Confirmed via radio card.',
        ]);
        $resRadio->assertRedirect(route('bookings.show', $this->booking));
        $this->assertSame(SetupResponse::AGREED, $sr->fresh()->response);
        $this->assertSame(RequestModel::PENDING, $this->booking->fresh()->status);
    }

    /**
     * d) Posting with DISAGREED is accepted.
     */
    public function test_d_posting_with_disagreed_is_accepted(): void
    {
        $res = $this->actingAs($this->requester)->post(route('bookings.setup.store', $this->booking), [
            'setup_response' => 'DISAGREED',
            'setup_note' => 'Stage visibility requires Classroom rows.',
        ]);

        $res->assertRedirect(route('bookings.show', $this->booking));
        $res->assertSessionHas('success');

        $sr = SetupResponse::where('request_id', $this->booking->request_id)->firstOrFail();
        $this->assertSame(SetupResponse::DISAGREED, $sr->response);
        $this->assertSame('Stage visibility requires Classroom rows.', $sr->response_note);
        $this->assertSame(RequestModel::PENDING, $this->booking->fresh()->status);
    }

    /**
     * e) Posting without a response is refused with the validation message.
     */
    public function test_e_posting_without_response_is_refused_with_validation_message(): void
    {
        $res = $this->actingAs($this->requester)
            ->from(route('bookings.setup', $this->booking))
            ->post(route('bookings.setup.store', $this->booking), [
                'decision' => '',
                'setup_note' => 'Submitted without selecting a radio card.',
            ]);

        $res->assertRedirect(route('bookings.setup', $this->booking));
        $res->assertSessionHasErrors('response');
        $this->assertSame('Response must be AGREED or DISAGREED.', session('errors')->first('response'));

        // Following redirect displays the validation message on the page
        $followed = $this->actingAs($this->requester)->get(route('bookings.setup', $this->booking));
        $followed->assertSee('Response must be AGREED or DISAGREED.');

        // Database stays PENDING
        $sr = SetupResponse::where('request_id', $this->booking->request_id)->firstOrFail();
        $this->assertSame(SetupResponse::PENDING, $sr->response);
    }
}
