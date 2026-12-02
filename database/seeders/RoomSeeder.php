<?php

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rooms = [
            [
                'name' => 'B210A Theory Classroom',
                'building' => 'Building B',
                'category' => 'classroom',
                'capacity' => 40,
                'dimensions' => '8m x 7m',
                'layout_image' => 'rooms/b210a_layout.png',
                'photo' => 'rooms/b210a_photo.png',
                'description' => 'Standard theory lecture classroom equipped with whiteboard and ceiling projector.',
                'room_rules' => 'No food or colored drinks inside. Turn off AC and lights after use.',
                'fixed_assets' => '40 Student Desks, 1 Lecturer Podium, 1 Projector, 1 Whiteboard, 2 AC units',
                'operating_hours' => '07:00-17:00 WIB',
                'lead_time_days' => 3,
                'qr_token' => 'QR-ROOM-B210A',
                'is_active' => true,
            ],
            [
                'name' => 'D502 Seminar Hall',
                'building' => 'Building D',
                'category' => 'classroom',
                'capacity' => 60,
                'dimensions' => '12m x 8m',
                'layout_image' => 'rooms/d502_layout.png',
                'photo' => 'rooms/d502_photo.png',
                'description' => 'Tiered seminar lecture room suitable for presentations, workshops, and guest lectures.',
                'room_rules' => 'Clean whiteboards after use. Keep aisle and exits unobstructed.',
                'fixed_assets' => '60 Tiered Chairs with desk-arms, Sound System, Dual Wireless Mics, HDMI Projector',
                'operating_hours' => '07:00-17:00 WIB',
                'lead_time_days' => 3,
                'qr_token' => 'QR-ROOM-D502',
                'is_active' => true,
            ],
            [
                'name' => 'GC61 Grand Chapel',
                'building' => 'Building C',
                'category' => 'auditorium',
                'capacity' => 1500,
                'dimensions' => '30m x 25m',
                'layout_image' => 'rooms/gc61_layout.png',
                'photo' => 'rooms/gc61_photo.png',
                'description' => 'Flagship university auditorium and chapel for worship, convocations, and major campus conferences.',
                'room_rules' => 'GA sound technician presence mandatory. Stage rigging and lighting managed by GA.',
                'fixed_assets' => 'Concert Audio System, Stage Rigging, Grand Piano, LED Video Wall, 1500 Theater Seats',
                'operating_hours' => '08:00-21:00 WIB',
                'lead_time_days' => 5,
                'qr_token' => null,
                'is_active' => true,
            ],
            [
                'name' => 'A304 Collaborative Studio',
                'building' => 'Building A',
                'category' => 'classroom',
                'capacity' => 35,
                'dimensions' => '7m x 7m',
                'layout_image' => 'rooms/a304_layout.png',
                'photo' => 'rooms/a304_photo.png',
                'description' => 'Active learning studio with mobile cluster tables and interactive smart screens.',
                'room_rules' => 'Return furniture to initial cluster configuration upon completion.',
                'fixed_assets' => '7 Moveable Pod Tables, 35 Chairs, 3 Interactive Smart Displays, Glass Boards',
                'operating_hours' => '07:00-17:00 WIB',
                'lead_time_days' => 3,
                'qr_token' => 'QR-ROOM-A304',
                'is_active' => true,
            ],
            [
                'name' => 'FIC01 Moot Court Room',
                'building' => 'Faculty of Law',
                'category' => 'meeting_room',
                'capacity' => 50,
                'dimensions' => '10m x 8m',
                'layout_image' => 'rooms/fic01_layout.png',
                'photo' => 'rooms/fic01_photo.png',
                'description' => 'Specialized courtroom simulation facility for legal moot court practice and formal hearings.',
                'room_rules' => 'Court furniture is fixed. Maintain professional court atmosphere.',
                'fixed_assets' => 'Judge Bench, Witness Box, Counsel Benches, Gallery Seating, Court Recording System',
                'operating_hours' => '08:00-17:00 WIB',
                'lead_time_days' => 3,
                'qr_token' => null,
                'is_active' => true,
            ],
            [
                'name' => 'Gedung B Giant Hall',
                'building' => 'Building B',
                'category' => 'auditorium',
                'capacity' => 500,
                'dimensions' => '25m x 20m',
                'layout_image' => 'rooms/giant_hall_layout.png',
                'photo' => 'rooms/giant_hall_photo.png',
                'description' => 'Large multipurpose auditorium hall for campus symposiums, exhibitions, and corporate seminars.',
                'room_rules' => 'Vendor work permit required for any setup or external equipment loading.',
                'fixed_assets' => '500 Tiered Seats, Stage Stage Lighting, Line Array Audio, Large Projection Screen',
                'operating_hours' => '08:00-21:00 WIB',
                'lead_time_days' => 5,
                'qr_token' => null,
                'is_active' => true,
            ],
        ];

        foreach ($rooms as $room) {
            Room::updateOrCreate(['name' => $room['name']], $room);
        }
    }
}
