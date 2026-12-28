<?php

namespace App\Models;

use App\Models\Concerns\FillsLegacyNotNullDefaults;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Weblink extends Model
{
    use FillsLegacyNotNullDefaults;

    protected $table = 'weblink';

    /** Live dump has created_at only. */
    public const UPDATED_AT = null;

    protected $fillable = [
        'profile_id', 'link_button', 'link_button_text',
        'link_button_url', 'link_button_color', 'link_button_align',
    ];

    /**
     * Where the button goes, or null for a placeholder.
     *
     * Legacy drew a button whenever "Add Button" was ticked, URL or not: clients add the
     * buttons first and fill the addresses in later. A button without a URL is therefore a
     * placeholder (drawn, not clickable). An address typed without a scheme ("google.com")
     * gets https:// - written raw it resolved as a page on the Mavira Health site and 404'd.
     */
    public function href(): ?string
    {
        $url = trim((string) $this->link_button_url);

        if ($url === '') {
            return null;
        }

        if (preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url) === 1) {
            return $url; // http:, https:, mailto:, tel:, ...
        }

        return 'https://'.ltrim($url, '/');
    }

    /** Legacy's only display rule: the "Add Button" box is ticked. */
    public function isShown(): bool
    {
        return in_array($this->link_button, [true, 1, '1'], true);
    }

    /**
     * @return array<string, mixed>
     */
    protected static function legacyNotNullDefaults(): array
    {
        return [
            'link_button' => 0,
            'link_button_text' => '',
            'link_button_url' => '',
            'link_button_color' => '008901',
            'link_button_align' => 'left',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $link): void {
            if (empty($link->created_at)) {
                $link->created_at = now();
            }
        });

        $touchProfile = function (self $link): void {
            if ($link->profile_id) {
                Profile::query()->whereKey($link->profile_id)->update([
                    'updated_at' => now(),
                ]);
            }
        };

        static::saved($touchProfile);
        static::deleted($touchProfile);
    }

    public function profile(): BelongsTo
    {
        return $this->belongsTo(Profile::class);
    }
}
