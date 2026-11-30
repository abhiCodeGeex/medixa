<?php

namespace App\Models\Medixa;

use Illuminate\Database\Eloquent\Model;

/**
 * Template-wide settings for one section (admin: Medixa > Template): whether the section is
 * part of the template at all, and its default permission matrix for every participant.
 */
class TemplateSection extends Model
{
    protected $table = 'medixa_template_sections';

    protected $fillable = ['section_key', 'is_enabled', 'permissions', 'sort', 'updated_by'];

    protected function casts(): array
    {
        return ['is_enabled' => 'boolean', 'permissions' => 'array', 'sort' => 'integer'];
    }

    protected static function booted(): void
    {
        $flush = fn () => \App\Services\Medixa\SectionPermissions::flushTemplateCache();
        static::saved($flush);
        static::deleted($flush);
    }
}
