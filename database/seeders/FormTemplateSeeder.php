<?php

namespace Database\Seeders;

use App\Models\FormTemplate;
use Illuminate\Database\Seeder;

class FormTemplateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $templates = [
            [
                'template_key' => 'room_permission',
                'display_name' => 'Room Permission Form',
                'file_path' => null,
                'uploaded_at' => null,
            ],
            [
                'template_key' => 'work_permit',
                'display_name' => 'General Vendor Work Permit Form',
                'file_path' => null,
                'uploaded_at' => null,
            ],
            [
                'template_key' => 'jsa',
                'display_name' => 'Job Safety Analysis (JSA)',
                'file_path' => null,
                'uploaded_at' => null,
            ],
            [
                'template_key' => 'goods_in_out',
                'display_name' => 'Goods In/Out Movement Form',
                'file_path' => null,
                'uploaded_at' => null,
            ],
        ];

        foreach ($templates as $tpl) {
            FormTemplate::updateOrCreate(['template_key' => $tpl['template_key']], $tpl);
        }
    }
}
