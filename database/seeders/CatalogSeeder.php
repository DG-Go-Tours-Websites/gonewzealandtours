<?php

namespace Database\Seeders;

use App\Models\Destination;
use App\Models\TourType;
use Illuminate\Database\Seeder;

/**
 * The three tour types and the 14 destinations (locations) of gonewzealandtours.com, from
 * database/seeders/data/newzealand.php. Packages and everything else come from `php artisan source:import`.
 * Only creates rows whose slug does not exist yet, so admin edits are never overwritten.
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = require database_path('seeders/data/newzealand.php');

        $i = 0;
        foreach ($data['tour_types'] as $slug => [$name, $icon, $summary, $inclusions]) {
            TourType::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'summary' => $summary, 'description' => '<p>'.e($summary).'</p>',
                'highlights' => null, 'inclusions' => $inclusions, 'sort' => $i++,
                'seo_title' => "{$name} Tours of New Zealand",
                'meta_description' => "{$name} tours of New Zealand. {$summary}",
            ]);
        }

        $i = 0;
        foreach ($data['destinations'] as $slug => $name) {
            Destination::firstOrCreate(['slug' => $slug], [
                'name' => $name, 'tagline' => null, 'summary' => null, 'description' => null, 'places' => null,
                'sort' => $i++, 'is_active' => true,
                'seo_title' => "{$name} Tours", 'meta_description' => "Tours that visit {$name}, New Zealand. Request a free quote.",
            ]);
        }
    }
}
