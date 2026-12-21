<?php

namespace App\Models;

use App\Enums\OpdCategory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opd extends Model
{
    use HasFactory;

    protected $fillable = ['code', 'name', 'category', 'is_active'];

    protected function casts(): array
    {
        return [
            'category' => OpdCategory::class,
            'is_active' => 'boolean',
        ];
    }

    public function categoryLabel(): string
    {
        return $this->category?->label() ?? 'Lainnya';
    }

    /**
     * Kode OPD terkunci bila sudah pernah dipakai pada nomor RFC,
     * termasuk RFC yang sudah dihapus (soft delete).
     */
    public function hasIssuedRfcNumbers(): bool
    {
        if (blank($this->code)) {
            return false;
        }

        return ChangeRequest::withTrashed()
            ->whereNotNull('rfc_number')
            ->where('rfc_number', 'like', 'RFC-'.$this->code.'-%')
            ->exists();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }
}
