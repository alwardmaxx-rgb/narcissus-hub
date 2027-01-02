<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    public const KINDS = [
        'room' => 'غرف',
        'chalet' => 'شاليهات',
        'hall' => 'القاعة',
        'pool' => 'المسبح',
        'package' => 'الباقات',
        'restaurant' => 'المطعم',
    ];

    /** What the admin writes about each facility, one item per line. Shown on the website, the booking page and the guest's stay page. */
    public const CONTENT = [
        'components' => 'المكونات',
        'services' => 'الخدمات',
        'instructions' => 'التعليمات',
    ];

    protected $fillable = ['kind', 'name', 'description', 'units', 'price', 'price_unit', 'deposit_percent', 'max_guests', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'units' => 'integer', 'price' => 'integer', 'deposit_percent' => 'integer', 'max_guests' => 'integer'];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(Room::class)->orderBy('number');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return array{components: list<string>, services: list<string>, instructions: list<string>} */
    public function content(): array
    {
        $saved = $this->exists ? json_decode((string) Setting::get($this->contentKey()), true) : null;

        return array_merge(array_fill_keys(array_keys(self::CONTENT), []), is_array($saved) ? $saved : []);
    }

    /**
     * Kept in the settings table, so publishing this needs no database change on the live server.
     *
     * @param  array<string, ?string>  $texts  section => text with one item per line; sections left out keep what they had
     */
    public function saveContent(array $texts): void
    {
        $content = $this->content();
        foreach (array_intersect_key($texts, self::CONTENT) as $section => $text) {
            $lines = preg_split('/\R/u', (string) $text) ?: [];
            // People often type or paste their own bullets; the pages add theirs.
            $lines = array_map(fn ($line) => trim(preg_replace('/^[\s\-–—•*·✓]+/u', '', $line)), $lines);
            $content[$section] = array_values(array_filter($lines, fn ($line) => $line !== ''));
        }
        Setting::put([$this->contentKey() => json_encode($content, JSON_UNESCAPED_UNICODE)]);
    }

    private function contentKey(): string
    {
        return "facility_content.{$this->id}";
    }

    /** Nightly stays end the morning after; day/person bookings are a single day. */
    public function isNightly(): bool
    {
        return $this->price_unit === 'night';
    }
}
