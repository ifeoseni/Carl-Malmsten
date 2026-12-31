<?php

namespace App\Support;

use App\Models\AvailabilityHour;
use App\Models\BookingService;
use App\Models\SiteSetting;

/**
 * Made-up sessions, hours and e-transfer wording for trying the booking system. Each part is added
 * only where nothing exists yet, so the owner's own entries are never changed. Booking is not
 * switched on, and no payment link is invented.
 */
class ExampleData
{
    public static function fill(): void
    {
        if (! BookingService::exists()) {
            foreach ([['Example: Individual counselling', 50, 15000], ['Example: Couples counselling', 80, 22000], ["Example: Men's counselling", 50, 15000]] as $order => [$name, $minutes, $price]) {
                BookingService::create(['name' => $name, 'minutes' => $minutes, 'price_cents' => $price, 'order' => $order]);
            }
        }

        if (! AvailabilityHour::exists()) {
            foreach ([1, 2, 3, 4, 5] as $weekday) {
                AvailabilityHour::create(['weekday' => $weekday, 'opens' => '09:00', 'closes' => '12:00']);
                AvailabilityHour::create(['weekday' => $weekday, 'opens' => '13:00', 'closes' => '17:00']);
            }
        }

        if (! SiteSetting::get('etransfer_note')) {
            SiteSetting::set('etransfer_note', 'EXAMPLE ONLY: send an Interac e-Transfer to payments@example.com.', 'booking');
        }
    }
}
