<?php

namespace Database\Seeders;

use App\Models\PlasticType;
use Illuminate\Database\Seeder;

class PlasticTypeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('plastics.classes', []) as $item) {
            PlasticType::updateOrCreate(
                ['code' => $item['code']],
                [
                    'resin_number' => $item['resin_number'],
                    'full_name' => $item['full_name'],
                    'recyclability_tier' => $item['recyclability_tier'],
                    'recyclability_label' => $item['recyclability_label'],
                    'description' => $item['description'],
                    'common_items_json' => $item['common_items'] ?? [],
                    'safety_note' => $item['safety_note'],
                    'disposal_guide_json' => $item['disposal_guide'] ?? [],
                    'is_recyclable' => (bool) ($item['is_recyclable'] ?? false),
                ]
            );
        }
    }
}
