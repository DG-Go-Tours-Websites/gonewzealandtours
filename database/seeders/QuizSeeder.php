<?php

namespace Database\Seeders;

use App\Models\QuizOption;
use App\Models\QuizStep;
use Illuminate\Database\Seeder;

/** Hero quiz steps (the final contact step is built into the form, not stored). */
class QuizSeeder extends Seeder
{
    public function run(): void
    {
        $steps = [
            ['time_of_year', 'What time of year do you want to travel?', 'tiles', [['Spring', '🌸'], ['Summer', '☀️'], ['Autumn', '🍂'], ['Winter', '❄️']]],
            ['travel_style', 'What is your favourite way to see a new country?', 'tiles', [
                ['By coach with other travellers', '🚌'], ['Driving yourself', '🚗'], ['With a tour guide driving', '🧭'], ["Don't know", '❓']]],
            ['group_size', 'How many people are in your group?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['nights', 'How many nights do you want to stay for?', 'dropdown', array_map(fn ($n) => [(string) $n, null], [...range(1, 20), '21+'])],
            ['flights_booked', 'Have you booked flights?', 'tiles', [['Yes', '✈️'], ['No', '🛫']]],
            ['budget', 'Do you have a budget in mind for your trip?', 'tiles', [['1k pp', '💵'], ['2k pp', '💵'], ['3k pp', '💰']]],
            ['likelihood', 'How likely are you to visit New Zealand?', 'tiles', [
                ["I'm 80% sure I'm going", '👍'], ["I'm 50/50", '🤔'], ['Unsure just researching', '🔎']]],
        ];

        foreach ($steps as $i => [$key, $question, $type, $options]) {
            $step = QuizStep::updateOrCreate(['key' => $key], ['question' => $question, 'type' => $type, 'sort' => $i, 'is_active' => true]);
            if ($step->options()->exists()) {
                continue;
            }
            foreach ($options as $j => [$label, $icon]) {
                QuizOption::create(['quiz_step_id' => $step->id, 'label' => (string) $label, 'icon' => $icon, 'sort' => $j]);
            }
        }
    }
}
