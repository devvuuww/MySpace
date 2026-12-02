<?php

/**
 * scripts/race_test.php
 *
 * Adapted to the myspace_v2 schema & routes (requests + room_bookings, lockForUpdate on rooms).
 * Spawns two parallel PHP worker processes that race to book the exact same room and time slot
 * at the exact same millisecond (or pass --worker to execute one atomic booking attempt).
 */

require __DIR__ . '/../vendor/autoload.php';

$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use App\Services\ConflictService;
use App\Services\ReferenceNumberService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

config(['database.connections.mysql.database' => 'myspace_v2_test']);
DB::purge('mysql');
DB::reconnect('mysql');

if (in_array('--worker', $argv, true)) {
    $workerId = (int) ($argv[2] ?? 1);
    $roomId = (int) ($argv[3] ?? 3);
    $eventDate = (string) ($argv[4] ?? '2026-12-15');
    $startBarrierUs = (int) ($argv[5] ?? 0);

    // Busy-wait until barrier timestamp so both workers enter the transaction simultaneously
    while ((int) (microtime(true) * 1000000) < $startBarrierUs) {
        usleep(100);
    }

    try {
        DB::transaction(function () use ($workerId, $roomId, $eventDate) {
            $conflictService = app(ConflictService::class);
            $refService = app(ReferenceNumberService::class);

            // Lock room row first (R4)
            $room = $conflictService->lockRoom($roomId);

            if ($conflictService->hasRoomConflict($room->id, $eventDate, '09:00', '11:00')) {
                throw new RuntimeException('SLOT_CONFLICT');
            }

            $user = User::where('role', User::REQUESTER)->orderBy('id')->firstOrFail();
            $req = $refService->createRequestWithRetry([
                'request_type' => RequestModel::ROOM_BOOKING,
                'requester_id' => $user->id,
                'status' => RequestModel::PENDING,
                'submitted_at' => Carbon::now('Asia/Jakarta'),
            ]);

            RoomBooking::create([
                'request_id' => $req->id,
                'room_id' => $room->id,
                'event_name' => "Race Worker #{$workerId}",
                'event_type_id' => 1,
                'description' => 'Concurrent race test booking',
                'participant_count' => 20,
                'event_date' => $eventDate,
                'start_time' => '09:00:00',
                'end_time' => '11:00:00',
                'requester_type' => RoomBooking::STUDENT,
                'room_setup' => 'Classroom',
            ]);
        });

        echo "COMMITTED\n";
        exit(0);
    } catch (Throwable $e) {
        echo "REJECTED:" . $e->getMessage() . "\n";
        exit(0);
    }
}

$runs = (int) ($argv[1] ?? 10);
$phpBin = PHP_BINARY;
$scriptPath = __FILE__;
$room = Room::where('code', 'B210A')->firstOrFail();
$raceDate = '2026-12-18';
$passed = 0;

for ($i = 1; $i <= $runs; $i++) {
    // Clean any previous race bookings on $raceDate
    $oldIds = RoomBooking::where('room_id', $room->id)
        ->whereDate('event_date', $raceDate)
        ->pluck('request_id');
    if ($oldIds->isNotEmpty()) {
        RoomBooking::whereIn('request_id', $oldIds)->delete();
        RequestModel::whereIn('id', $oldIds)->delete();
    }

    // Barrier 150ms in the future
    $barrierUs = (int) ((microtime(true) + 0.15) * 1000000);

    $cmd1 = sprintf('"%s" "%s" --worker 1 %d %s %d', $phpBin, $scriptPath, $room->id, $raceDate, $barrierUs);
    $cmd2 = sprintf('"%s" "%s" --worker 2 %d %s %d', $phpBin, $scriptPath, $room->id, $raceDate, $barrierUs);

    $desc = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $p1 = proc_open($cmd1, $desc, $pipes1);
    $p2 = proc_open($cmd2, $desc, $pipes2);

    $out1 = trim((string) stream_get_contents($pipes1[1]));
    fclose($pipes1[1]);
    fclose($pipes1[2]);
    proc_close($p1);

    $out2 = trim((string) stream_get_contents($pipes2[1]));
    fclose($pipes2[1]);
    fclose($pipes2[2]);
    proc_close($p2);

    $savedCount = RoomBooking::where('room_id', $room->id)
        ->whereDate('event_date', $raceDate)
        ->count();

    $committedCount = ($out1 === 'COMMITTED' ? 1 : 0) + ($out2 === 'COMMITTED' ? 1 : 0);
    $rejectedCount = (str_starts_with($out1, 'REJECTED:') ? 1 : 0) + (str_starts_with($out2, 'REJECTED:') ? 1 : 0);

    $ok = ($committedCount === 1 && $rejectedCount === 1 && $savedCount === 1);
    if ($ok) {
        $passed++;
    }

    echo sprintf(
        "Run %2d/%d: worker1=%s | worker2=%s | db_rows=%d => %s\n",
        $i,
        $runs,
        $out1,
        $out2,
        $savedCount,
        $ok ? 'PASS' : 'FAIL'
    );
}

// Cleanup after race test
$cleanupIds = RoomBooking::where('room_id', $room->id)
    ->whereDate('event_date', $raceDate)
    ->pluck('request_id');
if ($cleanupIds->isNotEmpty()) {
    RoomBooking::whereIn('request_id', $cleanupIds)->delete();
    RequestModel::whereIn('id', $cleanupIds)->delete();
}

echo "\nRace Test Summary: {$passed}/{$runs} passed.\n";
exit($passed === $runs ? 0 : 1);
