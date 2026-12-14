<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardBannerDetail extends Model
{
    protected $fillable = [
        'dashboard_banner_id',
        'content',
        'design_settings',
    ];

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'design_settings' => 'array',
        ];
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(DashboardBanner::class, 'dashboard_banner_id');
    }
}
