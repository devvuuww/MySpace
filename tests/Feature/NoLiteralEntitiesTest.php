<?php

namespace Tests\Feature;

use App\Models\BannerLocation;
use App\Models\BannerRequest;
use App\Models\BannerType;
use App\Models\EquipmentItem;
use App\Models\FacultyUnit;
use App\Models\FormTemplate;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use App\Models\SemesterConfig;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\BookingRulesService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class NoLiteralEntitiesTest extends TestCase
{
    use DatabaseTransactions;

    protected function createRoleUser(string $role): User
    {
        $faculty = FacultyUnit::orderBy('id')->first() ?? FacultyUnit::create([
            'code' => 'FTI_ENTITY',
            'name' => 'Faculty of Science & Technology',
            'category' => 'FACULTY',
        ]);

        return User::create([
            'name' => "Entity Test {$role}",
            'email' => strtolower($role) . '.entity.' . uniqid() . '@uph.edu',
            'role' => $role,
            'requester_type' => $role === User::REQUESTER ? 'student' : null,
            'npm_nik' => '0108199' . random_int(1000, 9999),
            'faculty_unit_id' => $faculty->id,
            'phone' => '081299998888',
            'is_profile_complete' => true,
            'is_active' => true,
        ]);
    }

    protected function createFixtures(User $requester, User $gaStaff): array
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        $semester = SemesterConfig::orderBy('id')->first() ?? SemesterConfig::create([
            'semester_name' => 'Odd & Even Test Semester',
            'start_date' => $today->copy()->subDays(30)->toDateString(),
            'end_date' => $today->copy()->addDays(90)->toDateString(),
        ]);

        $category = RoomCategory::where('code', RoomCategory::CLASSROOM)->first()
            ?? RoomCategory::orderBy('id')->firstOrFail();

        $room = Room::create([
            'code' => 'T999A',
            'name' => 'T999A - RESEARCH & INNOVATION LAB',
            'building' => 'Building B',
            'floor' => '2',
            'category_id' => $category->id,
            'capacity' => 40,
            'dimensions' => '8m x 10m',
            'setup_type' => 'Classroom',
            'operating_hours' => '07:00 - 21:00',
            'lead_time_days' => 3,
            'status' => Room::AVAILABLE,
        ]);

        $defaultEquipCategory = EquipmentItem::orderBy('id')->value('category') ?? 'Audio Visual';
        $equipment = EquipmentItem::create([
            'standard_name' => 'Audio & Video Mixer',
            'detail' => 'Mixer & Receiver',
            'category' => $defaultEquipCategory,
            'total_stock' => 5,
            'is_active' => true,
        ]);

        $earliestDate = app(BookingRulesService::class)->getEarliestBookableDate($room);
        while ($earliestDate->isSunday()) {
            $earliestDate->addDay();
        }
        $bookableDateStr = $earliestDate->toDateString();

        $bookingReq = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(5000, 5999),
            'request_type' => RequestModel::ROOM_BOOKING,
            'requester_id' => $requester->id,
            'reviewed_by' => $gaStaff->id,
            'reviewed_at' => Carbon::now('Asia/Jakarta'),
            'status' => RequestModel::APPROVED,
            'submitted_at' => Carbon::now('Asia/Jakarta')->subDay(),
        ]);

        $booking = RoomBooking::create([
            'request_id' => $bookingReq->id,
            'room_id' => $room->id,
            'event_name' => 'Science & Arts Symposium',
            'event_type_id' => 1,
            'description' => 'Symposium for faculty & students',
            'participant_count' => 25,
            'event_date' => $bookableDateStr,
            'start_time' => '09:00:00',
            'end_time' => '11:00:00',
            'requester_type' => RoomBooking::STUDENT,
            'room_setup' => 'Default',
        ]);

        StatusHistory::create([
            'request_id' => $bookingReq->id,
            'from_status' => RequestModel::PENDING,
            'to_status' => RequestModel::APPROVED,
            'changed_by' => $gaStaff->id,
            'note' => 'Approved for Research & Innovation',
            'changed_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $bannerType = BannerType::orderBy('id')->firstOrFail();
        $bannerLocation = BannerLocation::orderBy('id')->firstOrFail();

        $bannerReq = RequestModel::create([
            'reference_no' => 'MS-2612-' . random_int(6000, 6999),
            'request_type' => RequestModel::BANNER_REQUEST,
            'requester_id' => $requester->id,
            'status' => RequestModel::PENDING,
            'submitted_at' => Carbon::now('Asia/Jakarta'),
        ]);

        $banner = BannerRequest::create([
            'request_id' => $bannerReq->id,
            'title' => 'Design & Tech Expo Banner',
            'banner_type_id' => $bannerType->id,
            'banner_location_id' => $bannerLocation->id,
            'banner_size' => '60cm x 160cm',
            'start_date' => $today->copy()->addDays(5)->toDateString(),
            'end_date' => $today->copy()->addDays(10)->toDateString(),
        ]);

        $template = FormTemplate::orderBy('id')->first();

        return [
            'room' => $room,
            'item' => $equipment,
            'booking' => $booking,
            'banner' => $banner,
            'request' => $bookingReq,
            'semester' => $semester,
            'template' => $template,
            'bookable_date' => $bookableDateStr,
        ];
    }

    protected function buildUrlForRoute(\Illuminate\Routing\Route $route, array $fixtures): ?string
    {
        $uri = $route->uri();

        // Skip external OAuth / session-mutating dev-login / binary download / storage routes
        if (
            str_starts_with($uri, 'auth/google')
            || str_starts_with($uri, 'dev-login/')
            || str_starts_with($uri, 'storage/')
            || str_contains($uri, '/download')
        ) {
            return null;
        }

        $replacements = [
            '{room}' => (string) $fixtures['room']->id,
            '{item}' => (string) $fixtures['item']->id,
            '{booking}' => (string) $fixtures['booking']->request_id,
            '{banner}' => (string) $fixtures['banner']->request_id,
            '{request}' => (string) $fixtures['request']->id,
            '{semester}' => (string) $fixtures['semester']->id,
            '{template}' => (string) ($fixtures['template']?->id ?? 1),
        ];

        $resolvedUri = strtr($uri, $replacements);
        if (str_contains($resolvedUri, '{')) {
            return null;
        }

        $path = '/' . ltrim($resolvedUri, '/');

        if ($uri === 'rooms/{room}/book') {
            $path .= '?date=' . $fixtures['bookable_date'] . '&start=09:00&end=11:00';
        }

        return $path;
    }

    protected function assertNoLiteralEntitiesInHtml(string $html, string $role, string $url): void
    {
        $context = "[{$role}] GET {$url}";

        // 1. Assert response body does NOT contain double-escaped "&amp;amp;"
        $this->assertStringNotContainsString('&amp;amp;', $html, "{$context}: body contains '&amp;amp;'");

        // 2. Assert <title> does NOT contain literal "&amp;" as visible text
        if (preg_match('/<title\b[^>]*>(.*?)<\/title>/is', $html, $titleMatch)) {
            $rawTitle = $titleMatch[1];
            $this->assertStringNotContainsString('&amp;amp;', $rawTitle, "{$context}: raw <title> contains '&amp;amp;'");

            $visibleTitle = trim(html_entity_decode(strip_tags($rawTitle), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $this->assertStringNotContainsString('&amp;', $visibleTitle, "{$context}: visible <title> '{$visibleTitle}' contains literal '&amp;'");
        }

        // 3. Assert topbar header title and page <h1> headers do NOT contain literal "&amp;" as visible text
        if (preg_match('/<header\b[^>]*>(.*?)<\/header>/is', $html, $headerMatch)) {
            if (preg_match('/<span\b[^>]*font-extrabold[^>]*>(.*?)<\/span>/is', $headerMatch[1], $spanMatch)) {
                $rawHeaderTitle = $spanMatch[1];
                $this->assertStringNotContainsString('&amp;amp;', $rawHeaderTitle, "{$context}: raw topbar title contains '&amp;amp;'");

                $visibleHeaderTitle = trim(html_entity_decode(strip_tags($rawHeaderTitle), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $this->assertStringNotContainsString('&amp;', $visibleHeaderTitle, "{$context}: visible topbar title '{$visibleHeaderTitle}' contains literal '&amp;'");
            }
        }

        if (preg_match_all('/<h1\b[^>]*>(.*?)<\/h1>/is', $html, $h1Matches)) {
            foreach ($h1Matches[1] as $rawH1) {
                $this->assertStringNotContainsString('&amp;amp;', $rawH1, "{$context}: raw <h1> contains '&amp;amp;'");

                $visibleH1 = trim(html_entity_decode(strip_tags($rawH1), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $this->assertStringNotContainsString('&amp;', $visibleH1, "{$context}: visible <h1> '{$visibleH1}' contains literal '&amp;'");
            }
        }
    }

    public function test_every_200_get_route_for_requester_ga_and_itd_has_no_literal_entities(): void
    {
        $requester = $this->createRoleUser(User::REQUESTER);
        $gaStaff = $this->createRoleUser(User::GA_STAFF);
        $itdAdmin = $this->createRoleUser(User::ITD_ADMIN);

        $fixtures = $this->createFixtures($requester, $gaStaff);

        $usersByRole = [
            User::REQUESTER => $requester,
            User::GA_STAFF => $gaStaff,
            User::ITD_ADMIN => $itdAdmin,
        ];

        $getRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn (\Illuminate\Routing\Route $r) => in_array('GET', $r->methods(), true));

        $checked200ByRole = [
            User::REQUESTER => [],
            User::GA_STAFF => [],
            User::ITD_ADMIN => [],
        ];

        foreach ($usersByRole as $role => $user) {
            foreach ($getRoutes as $route) {
                $url = $this->buildUrlForRoute($route, $fixtures);
                if ($url === null) {
                    continue;
                }

                $response = $this->actingAs($user)->get($url);
                if ($response->getStatusCode() !== 200) {
                    continue;
                }

                $contentType = (string) $response->headers->get('Content-Type', 'text/html');
                if (! str_contains($contentType, 'text/html')) {
                    continue;
                }

                $this->assertNoLiteralEntitiesInHtml($response->getContent(), $role, $url);
                $checked200ByRole[$role][] = $route->uri();
            }
        }

        // Ensure key role pages actually returned 200 and were verified
        $this->assertContains('rooms', $checked200ByRole[User::REQUESTER]);
        $this->assertContains('bookings', $checked200ByRole[User::REQUESTER]);
        $this->assertContains('banners', $checked200ByRole[User::REQUESTER]);
        $this->assertContains('blacklist-status', $checked200ByRole[User::REQUESTER]);

        $this->assertContains('ga/dashboard', $checked200ByRole[User::GA_STAFF]);
        $this->assertContains('ga/rooms', $checked200ByRole[User::GA_STAFF]);
        $this->assertContains('ga/equipment', $checked200ByRole[User::GA_STAFF]);
        $this->assertContains('ga/templates', $checked200ByRole[User::GA_STAFF]);
        $this->assertContains('ga/penalties', $checked200ByRole[User::GA_STAFF]);
        $this->assertContains('ga/decision-history', $checked200ByRole[User::GA_STAFF]);

        $this->assertContains('admin/users', $checked200ByRole[User::ITD_ADMIN]);
        $this->assertContains('admin/semesters', $checked200ByRole[User::ITD_ADMIN]);

        // Explicitly check ITD header title renders "Manage Users & Roles"
        $adminUsersHtml = $this->actingAs($itdAdmin)->get('/admin/users')->assertStatus(200)->getContent();
        preg_match('/<header\b[^>]*>.*?<span\b[^>]*font-extrabold[^>]*>(.*?)<\/span>/is', $adminUsersHtml, $m);
        $this->assertSame('Manage Users & Roles', trim(html_entity_decode(strip_tags($m[1] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }
}
