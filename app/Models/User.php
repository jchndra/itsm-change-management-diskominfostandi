<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;
use Throwable;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    protected $fillable = [
        'opd_id',
        'name',
        'nip',
        'email',
        'password',
        'position',
        'phone_number',
        'profile_photo_path',
        'is_active',
        'must_change_password',
        'last_login_at',
        'last_login_ip',
        'created_by_id',
        'deactivated_at',
        'deactivation_reason',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    /**
     * URL publik foto profil pengguna bila file tersedia di disk public.
     */
    public function profilePhotoUrl(): ?string
    {
        $path = $this->getAttribute('profile_photo_path');

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        try {
            $disk = Storage::disk('public');

            if (! $disk->exists($path)) {
                return null;
            }

            return $disk->url($path);
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Staf adalah pengguna yang boleh melihat seluruh RFC (Change Manager).
     */
    public function isStaff(): bool
    {
        return $this->can('rfc.view_all');
    }

    /**
     * Akun Tim Rilis hanya memperoleh akses ke RFC yang ditugaskan kepadanya.
     */
    public function isReleaseTeam(): bool
    {
        return $this->hasRole('Tim Rilis');
    }

    /**
     * Apakah akun ini memegang role Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public function releaseTeamMember(): HasOne
    {
        return $this->hasOne(ReleaseTeamMember::class);
    }

    public function submittedChangeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class, 'submitted_by_id');
    }

    public function createdChangeRequests(): HasMany
    {
        return $this->hasMany(ChangeRequest::class, 'created_by_id');
    }
}
