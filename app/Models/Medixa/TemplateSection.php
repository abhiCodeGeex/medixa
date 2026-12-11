<?php

namespace App\Models\Medixa;

use Illuminate\Database\Eloquent\Model;

/**
 * Template-wide settings for one section (admin: Medixa > Participant template): its position
 * and its default ticks (show / public / family / carer / doctor) for every participant.
 */
class TemplateSection extends Model
{
    protected $table = 'medixa_template_sections';

    protected $fillable = ['section_key', 'visibility', 'sort', 'updated_by'];

    protected function casts(): array
    {
        return ['visibility' => 'array', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        $flush = fn () => \App\Services\Medixa\SectionPermissions::flushTemplateCache();
        static::saved($flush);
        static::deleted($flush);
    }
}
