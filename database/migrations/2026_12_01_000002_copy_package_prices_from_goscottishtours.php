<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Prices for the 46 packages copied from gonewzealandtours.com (2026-12-01): [current "from" price, old crossed-out price].
 * Read from the package cards on the source listing pages (England, Wales, Scotland coach, Scotland & Ireland,
 * chauffeur, group, large-group, self-drive pages); the package pages themselves show no price.
 * The cards show the old price crossed out and a "% OFF" badge when the old price is higher.
 */
return new class extends Migration
{
    public const PRICES = [
            'icons-of-england' => [3595, 7495],
            'a-grand-british-journey' => [4345, 6599],
            'royal-england' => [3595, 8498],
            'timeless-england-3' => [3345, 6435],
            'an-immersive-english-escape' => [5295, 7495],
            'timeless-britain' => [3295, 6999],
            'grand-tour-of-britain-ireland' => [4795, 8455],
            'scenic-britain-castles-countryside-culture' => [2695, 5499],
            'a-journey-through-britain' => [3345, 6435],
            'scottish-explorer' => [4695, 6700],
            'scottish-dreamscape' => [2945, 4895],
            'isles-glens-of-scotland' => [4345, 6435],
            'scotland-day-tours' => [1845, 3999],
            'journey-through-scotland-ireland' => [3895, 5495],
            'scotland-ireland-highlights' => [3195, 6999],
            'scottish-irish-treasures' => [4695, 6700],
            'scotland-ireland-explorer' => [2295, 4500],
            'legends-of-scotland-ireland' => [4395, 6999],
            'wales-uncovered' => [1150, 2299],
            'chauffeured-tour-through-the-heart-of-wales' => [2399, 4899],
            'wonders-of-wales-a-chauffeured-journey' => [4099, 5499],
            'chauffeured-charm-oxford-cotswolds-and-bath' => [3799, 4250],
            'majestic-north-chauffeured-landscapes-of-yorkshire-the-lakes' => [4299, 5999],
            'grand-chauffeured-journey-through-england-scotland-wales' => [4899, 6999],
            'discover-pembrokeshire-south-wales' => [1850, 2250],
            'timeless-england' => [1999, 2350],
            'historic-scenic-england' => [1999, 2499],
            'highlights-of-britain' => [1950, 2490],
            'chauffeured-the-outlander-scotland-private' => [2499, 2940],
            'chauffeured-signature-scotland-the-orkney-islands-private' => [4299, 5058],
            'chauffeured-essential-scotland-private' => [2399, 2822],
            'chauffeured-essential-scotland-express-private' => [2799, 3293],
            'chauffeured-best-of-scotland-private' => [5299, 6234],
            'chauffeured-best-of-scotland-at-leisure-private' => [6499, 7646],
            'chauffeured-signature-scotland-at-leisure-private' => [4599, 5411],
            'chauffeured-scottish-highlands-and-skye-private' => [2799, 1149],
            'chauffeured-signature-scotland-private' => [3499, 4116],
            'the-outlander-scotland-self-drive' => [999, 1149],
            'signature-scotland-the-orkney-islands-self-drive' => [1599, 1839],
            'essential-scotland-self-drive' => [899, 1039],
            'essential-scotland-express-self-drive' => [499, 579],
            'best-of-scotland-self-drive' => [1999, 2299],
            'best-of-scotland-at-leisure-self-drive' => [2399, 2759],
            'signature-scotland-at-leisure-self-drive' => [1799, 2069],
            'scottish-highlands-and-skye-self-drive' => [999, 1149],
            'signature-scotland-self-drive' => [1199, 1379],
    ];

    public function up(): void
    {
        foreach (self::PRICES as $slug => [$now, $was]) {
            DB::table("packages")->where("slug", $slug)->update(["price_from" => $now, "price_was" => $was, "currency" => "USD", "updated_at" => now()]);
        }
    }

    public function down(): void {}
};