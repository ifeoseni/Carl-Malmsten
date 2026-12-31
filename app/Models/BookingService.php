<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class BookingService extends Model
{
    protected $guarded = [];

    protected $casts = ['is_active' => 'boolean', 'links' => 'array'];

    /** How the session appears in addresses and forms: its name, not its database number. */
    public function key(): string
    {
        return Str::slug($this->name) ?: 'session';
    }

    /**
     * The fee and payment link for a client type on a weekday (0 = Sunday). A link made for that
     * day wins over one for any day; then the client type's own fee or link, if it has one; then
     * the session's.
     *
     * @return array{price_cents: ?int, payment_link: ?string}
     */
    public function offer(string $tier, int $weekday): array
    {
        $rows = collect($this->links)->where('tier', $tier);
        $row = $rows->first(fn ($r) => in_array($weekday, $r['days'] ?? [], true)) ?? $rows->first(fn ($r) => empty($r['days']));
        $type = $row ? null : ClientType::where('name', $tier)->first();
        $row ??= ['price_cents' => $type?->price_cents, 'url' => $type?->payment_link];
        $price = $row['price_cents'] ?? $this->price_cents;
        // The session's own link charges the session's own fee, so it is not offered for a different one.
        $link = $row['url'] ?? ($price === $this->price_cents ? $this->payment_link : null);

        return ['price_cents' => $price, 'payment_link' => $link];
    }
}
