<?php

namespace Tests\Feature;

use App\Models\Room;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SafeImageTest extends TestCase
{
    /**
     * a) A room with an existing photo file renders <img>.
     */
    public function test_a_room_with_existing_photo_file_renders_img_tag(): void
    {
        $room = new Room([
            'code' => 'B210A',
            'name' => 'B210A',
            'photo' => 'assets/img/rooms/b210a.jpg',
        ]);

        $this->assertFileExists(public_path($room->photo));

        $html = Blade::render(
            '<x-safe-image :src="$room->photo" :alt="$room->name" class="w-full h-40 object-cover" />',
            ['room' => $room]
        );

        $this->assertStringContainsString('<img src="' . asset('assets/img/rooms/b210a.jpg') . '"', $html);
        $this->assertStringContainsString('alt="B210A"', $html);
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringNotContainsString('Image not found', $html);
    }

    /**
     * b) A room whose photo points to a missing file renders "Image not found" and no <img> for that room.
     */
    public function test_b_room_with_missing_photo_file_renders_image_not_found_and_no_img_for_that_room(): void
    {
        $missingPath = 'assets/img/rooms/nonexistent-room-photo-999.jpg';
        $this->assertFileDoesNotExist(public_path($missingPath));

        $room = new Room([
            'code' => 'B210A',
            'name' => 'B210A',
            'photo' => $missingPath,
        ]);

        $html = Blade::render(
            '<x-safe-image :src="$room->photo" :alt="$room->name" class="w-full h-40 object-cover" />',
            ['room' => $room]
        );

        $this->assertStringContainsString('Image not found', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString($missingPath, $html);
    }

    /**
     * c) A room with photo null renders "Image not found".
     */
    public function test_c_room_with_photo_null_renders_image_not_found(): void
    {
        $room = new Room([
            'code' => 'B210A',
            'name' => 'B210A',
            'photo' => null,
        ]);

        $html = Blade::render(
            '<x-safe-image :src="$room->photo" :alt="$room->name" class="w-full h-40 object-cover" />',
            ['room' => $room]
        );

        $this->assertStringContainsString('Image not found', $html);
        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringNotContainsString('placeholder.jpg', $html);
    }

    /**
     * d) Step 5 verification: temporarily rename b210a.jpg on disk, confirm "Image not found"
     *    renders while missing, then rename it back and confirm <img> renders again.
     */
    public function test_d_step_5_temporary_rename_shows_image_not_found_and_restores_cleanly(): void
    {
        $room = new Room([
            'code' => 'B210A',
            'name' => 'B210A',
            'photo' => 'assets/img/rooms/b210a.jpg',
        ]);

        $realPath = public_path('assets/img/rooms/b210a.jpg');
        $tempPath = public_path('assets/img/rooms/b210a.jpg.tmp_rename_test');
        $this->assertFileExists($realPath);

        try {
            rename($realPath, $tempPath);
            $this->assertFileDoesNotExist($realPath);

            $htmlWhileRenamed = Blade::render(
                '<x-safe-image :src="$room->photo" :alt="$room->name" class="w-full h-40 object-cover" />',
                ['room' => $room]
            );
            $this->assertStringContainsString('Image not found', $htmlWhileRenamed);
            $this->assertStringNotContainsString('<img', $htmlWhileRenamed);
        } finally {
            if (file_exists($tempPath)) {
                rename($tempPath, $realPath);
            }
        }

        $this->assertFileExists($realPath);

        $htmlRestored = Blade::render(
            '<x-safe-image :src="$room->photo" :alt="$room->name" class="w-full h-40 object-cover" />',
            ['room' => $room]
        );
        $this->assertStringContainsString('<img src="' . asset('assets/img/rooms/b210a.jpg') . '"', $htmlRestored);
        $this->assertStringNotContainsString('Image not found', $htmlRestored);
    }
}
