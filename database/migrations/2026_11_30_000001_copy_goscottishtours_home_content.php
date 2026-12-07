<?php

use App\Models\QuizOption;
use App\Models\QuizStep;
use App\Models\Testimonial;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * gonewzealandtours.com home copy (2026-11-30) on an existing install: the "Would you like to visit?" first question with
 * flag tiles, the three Google reviews instead of the PLACEHOLDER samples, and "Premium Rental Car". Only touches rows
 * that still hold the old seeded values, so admin edits are kept. A fresh install gets the same from the seeders.
 */
return new class extends Migration
{
    public function up(): void
    {
        // quiz: destination step on, with flags (only if it still has the old seeded options)
        $step = QuizStep::where('key', 'destination')->first();
        if ($step && $step->options()->pluck('label')->sort()->values()->all() === ['Edinburgh', 'The Highlands']) {
            $step->options()->delete();
            foreach ([['Scotland', '/images/site/flag-scotland.png'], ['England', '/images/site/flag-england.png'], ['Wales', '/images/site/flag-wales.png']] as $i => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => $label, 'icon' => $icon, 'sort' => $i]);
            }
            $step->update(['question' => 'Would you like to visit?', 'is_active' => true, 'sort' => 0]);
        }

        // testimonials: replace the PLACEHOLDER samples only when nothing real has been added
        if (Testimonial::exists() && ! Testimonial::where('is_placeholder', false)->exists()) {
            Testimonial::where('is_placeholder', true)->get()->each->delete();
            $reviews = [
                ['Bruce Larking', 'The trip " Isles and Glens" was fantastic. From landing in Scotland all through the voyage was seamless. Our tour guide was Matt, in our opinion the best there is in Scotland. He was always feeding us information and historic facts about Scotland. A man who truly cares about the people he guides and a man who knows and loves Scotland. Book this trip through Go New Zealand Tours, you will not regret it and have an unforgettable journey.'],
                ['Joanna Baker', 'Exceptional service from start to finish! Kate at Go New Zealand Tours crafted a flawless itinerary for our upcoming trip to Scotland. She even redid the entire itinerary in reverse order so we would be home for our grandson’s birthday! Highly recommend Go New Zealand Tours to anyone planning a bucket-list vacation!'],
                ['Hannele Kormano', 'We wanted to go on a big tour of Scotland, and boy did Brian deliver! He kept to our budget and we still had a ton of places to go: starting in Glasgow, hiking up to the isle of Skye, a stay in a cottage for Christmas, and swinging back down to Edinburgh. It was my first time in Scotland and it was an absolute blast!'],
            ];
            foreach ($reviews as $i => [$name, $quote]) {
                Testimonial::create(['name' => $name, 'quote' => $quote, 'source' => 'Google review', 'is_placeholder' => false, 'is_active' => true, 'sort' => $i + 1]);
            }
        }

        DB::table('tour_types')->where('slug', 'self-drive')->where('inclusions', "Rental Car\nFlexible Pace\n3-4 Star Hotels\nCurated Activity")
            ->update(['inclusions' => "Premium Rental Car\nFlexible Pace\n3-4 Star Hotels\nCurated Activity"]);
    }

    public function down(): void {}
};
