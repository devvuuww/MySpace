<?php

namespace Database\Seeders;

use App\Models\EquipmentItem;
use Illuminate\Database\Seeder;

class EquipmentItemSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $items = [
            [
                'standard_name' => 'Round table',
                'category' => 'Furniture',
                'total_stock' => 30,
                'photo' => 'equipment/round_table.jpg',
                'is_active' => true,
            ],
            [
                'standard_name' => 'Chair (seminar)',
                'category' => 'Furniture',
                'total_stock' => 300,
                'photo' => 'equipment/seminar_chair.jpg',
                'is_active' => true,
            ],
            [
                'standard_name' => 'Wireless microphone',
                'category' => 'Audio',
                'total_stock' => 20,
                'photo' => 'equipment/wireless_mic.jpg',
                'is_active' => true,
            ],
            [
                'standard_name' => 'Projector',
                'category' => 'Visual',
                'total_stock' => 15,
                'photo' => 'equipment/projector.jpg',
                'is_active' => true,
            ],
            [
                'standard_name' => 'Speaker',
                'category' => 'Audio',
                'total_stock' => 10,
                'photo' => 'equipment/speaker.jpg',
                'is_active' => true,
            ],
        ];

        foreach ($items as $item) {
            EquipmentItem::updateOrCreate(['standard_name' => $item['standard_name']], $item);
        }
    }
}
