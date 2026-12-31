<?php

use App\Models\MenuItem;
use App\Models\ServiceCard;
use Illuminate\Database\Migrations\Migration;

/*
 * Ships the default header/footer links and service cards with the schema, so a fresh
 * production database (php artisan migrate, no seeding) shows the same site as development.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (MenuItem::count() === 0) {
            foreach ([
                ['header', 'Services', false],
                ['header', 'Approach', false],
                ['header', 'Book a Session', true],
                ['footer', 'Privacy Policy', false],
                ['footer', 'Terms & Conditions', false],
            ] as $i => [$location, $label, $button]) {
                MenuItem::create(['location' => $location, 'label' => $label, 'url' => '#', 'is_button' => $button, 'order' => $i + 1]);
            }
        }

        if (ServiceCard::count() === 0) {
            foreach ([
                ['Individual Work', "Clarity, direction, and\ngrounded change", 'images/icon-individual.png'],
                ['Couples Work', "Understanding patterns.\nStrengthening Connection.", 'images/icon-couples.png'],
                ['Men\'s Work', "Responsibility, presence,\nand direction.", 'images/icon-mens.png'],
            ] as $i => [$title, $text, $icon]) {
                ServiceCard::create(['title' => $title, 'description' => $text, 'icon' => $icon, 'url' => '#', 'order' => $i + 1]);
            }
        }
    }

    public function down(): void
    {
        // Content may have been edited by the site owner; never delete it on rollback.
    }
};
