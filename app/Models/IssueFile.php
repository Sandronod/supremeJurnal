<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IssueFile extends Model
{
    use HasFactory;

    protected $fillable = [
        'issue_id',
        'label_ka',
        'label_en',
        'author_ka',
        'author_en',
        'pages',
        'abstract_ka',
        'abstract_en',
        'keywords_ka',
        'keywords_en',
        'doi',
        'file_path',
        'sort_order',
    ];

    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class);
    }

    public function getLabelAttribute(): string
    {
        return app()->getLocale() === 'ka' ? $this->label_ka : $this->label_en;
    }

    public function getAuthorAttribute(): ?string
    {
        return app()->getLocale() === 'ka' ? $this->author_ka : $this->author_en;
    }

    public function getAbstractAttribute(): ?string
    {
        return app()->getLocale() === 'ka' ? $this->abstract_ka : $this->abstract_en;
    }

    public function getKeywordsAttribute(): ?string
    {
        return app()->getLocale() === 'ka' ? $this->keywords_ka : $this->keywords_en;
    }

    /**
     * The DOI as a link; a bare DOI such as "10.63172/971029" gets the
     * https://doi.org/ resolver prepended.
     */
    public function getDoiUrlAttribute(): ?string
    {
        if (! $this->doi) {
            return null;
        }

        return preg_match('#^https?://#i', $this->doi) ? $this->doi : 'https://doi.org/'.ltrim($this->doi, '/');
    }
}
