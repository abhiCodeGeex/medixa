<?php

namespace App\Models\Mavira;

use Illuminate\Database\Eloquent\Model;

/**
 * Template-wide settings for one section (admin: Mavira Health > Patient template): its default ticks
 * (show, public, family, carer, doctor) for every patient and its position.
 */
class TemplateSection extends Model
{
    protected $table = 'mavira_template_sections';

    protected $fillable = ['section_key', 'visibility', 'sort', 'updated_by'];

    protected function casts(): array
    {
        return ['visibility' => 'array', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        $flush = fn () => \App\Services\Mavira\SectionPermissions::flushTemplateCache();
        static::saved($flush);
        static::deleted($flush);
    }
}
