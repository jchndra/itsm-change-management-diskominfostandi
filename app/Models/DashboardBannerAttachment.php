<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardBannerAttachment extends Model
{
    protected $fillable = [
        'dashboard_banner_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'position' => 'integer',
        ];
    }

    public function banner(): BelongsTo
    {
        return $this->belongsTo(DashboardBanner::class, 'dashboard_banner_id');
    }

    public function formatLabel(): string
    {
        return strtoupper(pathinfo($this->file_path, PATHINFO_EXTENSION));
    }

    public function formattedFileSize(): string
    {
        $size = max(0, (int) $this->file_size);

        if ($size >= 1024 * 1024) {
            return number_format($size / (1024 * 1024), 1, ',', '.').' MB';
        }

        if ($size >= 1024) {
            return number_format($size / 1024, 0, ',', '.').' KB';
        }

        return $size.' B';
    }
}
