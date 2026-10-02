<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = [
        'name',
        'email',
        'password',
        'id_opd',
        'status_aktif',
        'foto_profil',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'status_aktif'      => 'boolean',
        ];
    }

    /** OPD tempat pengguna bertugas */
    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class, 'id_opd');
    }

    /** Inovasi yang dibuat oleh pengguna ini */
    public function inovasis(): HasMany
    {
        return $this->hasMany(Inovasi::class, 'id_pengguna');
    }

    /** Notifikasi milik pengguna ini */
    public function notifikasis(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna');
    }

    /** Notifikasi yang belum dibaca */
    public function notifikasiTidakTerbaca(): HasMany
    {
        return $this->notifikasis()->where('sudah_dibaca', false);
    }
}
