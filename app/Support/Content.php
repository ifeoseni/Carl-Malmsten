<?php

namespace App\Support;

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\ServiceCard;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** The owner's editable content as portable JSON. User accounts are never included. */
class Content
{
    private const TABLES = [
        'site_settings' => SiteSetting::class,
        'menu_items' => MenuItem::class,
        'service_cards' => ServiceCard::class,
        'pages' => Page::class,
    ];

    public static function toJson(): string
    {
        $data = ['exported_at' => now()->toIso8601String()];
        foreach (array_keys(self::TABLES) as $table) {
            $data[$table] = DB::table($table)
                // Payment keys never leave the server in an export or backup.
                ->when($table === 'site_settings', fn ($q) => $q->whereNotIn('key', Secrets::KEYS))
                ->orderBy('id')->get()->all();
        }

        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public static function restore(string $json): void
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        foreach (array_keys(self::TABLES) as $table) {
            if (! isset($data[$table]) || ! is_array($data[$table])) {
                throw new InvalidArgumentException("The backup has no {$table} section. Nothing was changed.");
            }
        }

        DB::transaction(function () use ($data) {
            foreach (array_keys(self::TABLES) as $table) {
                DB::table($table)
                    ->when($table === 'site_settings', fn ($q) => $q->whereNotIn('key', Secrets::KEYS))
                    ->delete();
                // Settings are found by key. Their old row numbers could collide with a kept secret.
                $saved = $table === 'site_settings' ? array_map(fn ($row) => array_diff_key($row, ['id' => 0]), $data[$table]) : $data[$table];

                foreach (array_chunk($saved, 50) as $rows) {
                    DB::table($table)->insert($rows);
                }
            }
        });
    }
}
