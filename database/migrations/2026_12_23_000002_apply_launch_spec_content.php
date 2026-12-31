<?php

use App\Models\MenuItem;
use App\Models\ServiceCard;
use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;

/*
 * Moves content that still holds the original placeholder defaults to the launch
 * specification. Anything the owner has since edited is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Saved copies of the old defaults would otherwise hide the specification copy.
        $old = [
            'hero_text' => 'Therapy for individuals, couples, and men seeking clarity, connection, and meaningful change.',
            'brand_credentials' => 'MA RCC RHyp',
            'brand_tagline' => 'Functional and Integrative Psychology',
            'about_title' => 'Meet Carl Malmsten',
            'meta_title' => 'Carl Malmsten, MA RCC RHyp | Functional and Integrative Psychology',
            'meta_description' => 'Therapy for individuals, couples, and men seeking clarity, connection, and meaningful change.',
            'logo' => 'images/logo.png',
            'favicon' => 'favicon.ico',        ];
        foreach ($old as $key => $value) {
            SiteSetting::where('key', $key)->where('value', $value)->delete();
        }

        $cards = [
            'Individual Work' => ['Individual Work', 'Understand the patterns shaping your life, develop greater self-awareness and move forward with intention.', '/individual-counselling'],
            'Couples Work' => ['CouplesWork', 'Understand recurring conflict, rebuild connection and develop healthier ways of relating.', '/couples-counselling'],
            "Men's Work" => ['MensWork', 'Develop greater self-understanding, responsibility and direction in your life and relationships.', '/mens-counselling'],
        ];
        foreach ($cards as $was => [$title, $text, $url]) {
            ServiceCard::where('title', $was)->where('url', '#')->get()->each(function (ServiceCard $card) use ($title, $text, $url) {
                $card->fill(['title' => $title, 'description' => $text, 'url' => $url]);
                if (str_starts_with((string) $card->icon, 'images/icon-')) {
                    $card->icon = null; // use the built-in line icon
                }
                $card->save();
            });
        }

        $untouched = fn (string $label) => MenuItem::where('label', $label)->where('url', '#');
        $untouched('Services')->update(['label' => 'The Work', 'url' => '#the-work', 'order' => 2]);
        $untouched('Approach')->update(['label' => 'About', 'url' => '/about', 'order' => 3]);
        $untouched('Book a Session')->update(['url' => '#book', 'order' => 5]);
        $untouched('Privacy Policy')->update(['url' => '/privacy', 'order' => 6]);
        MenuItem::where('location', 'footer')->where('url', '#')->where('label', 'like', 'Terms%')->update(['is_active' => false]);

        foreach ([['Home', '/', 1], ['Fees & Booking', '/fees-booking', 4]] as [$label, $url, $order]) {
            MenuItem::firstOrCreate(['location' => 'header', 'url' => $url], ['label' => $label, 'order' => $order]);
        }
    }

    public function down(): void
    {
        // Content may have been edited by the site owner; never revert it.
    }
};
