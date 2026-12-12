<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DashboardBanner extends Model
{
    protected $fillable = [
        'owner_user_id',
        'template',
        'label',
        'title',
        'description',
        'button_text',
        'button_url',
        'button_action',
        'highlight_text',
        'quote_text',
        'background_color',
        'text_color',
        'image_path',
        'audio_path',
        'starts_at',
        'ends_at',
        'position',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(DashboardBannerTarget::class);
    }

    public function detail(): HasOne
    {
        return $this->hasOne(DashboardBannerDetail::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(DashboardBannerAttachment::class)
            ->orderBy('position')
            ->orderBy('id');
    }
}
