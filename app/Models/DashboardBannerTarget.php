<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardBannerTarget extends Model
{
    public const AUDIENCE_PEMOHON = 'pemohon';

    public const AUDIENCE_CHANGE_MANAGER = 'change_manager';

    public const AUDIENCE_APLIKASI = 'aplikasi';

    public const AUDIENCE_JARINGAN = 'jaringan';

    public const AUDIENCE_DATABASE = 'database';

    public const ALLOWED_AUDIENCES = [
        self::AUDIENCE_PEMOHON,
        self::AUDIENCE_CHANGE_MANAGER,
        self::AUDIENCE_APLIKASI,
        self::AUDIENCE_JARINGAN,
        self::AUDIENCE_DATABASE,
    ];

    protected $fillable = [
        'dashboard_banner_id',
        'audience',
    ];

    public function banner(): BelongsTo
    {
        return $this->belongsTo(DashboardBanner::class, 'dashboard_banner_id');
    }
}
