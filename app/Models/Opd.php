<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opd extends Model
{
    protected $fillable = ['nama_opd', 'singkatan', 'alamat'];

    /** Pengguna yang terdaftar pada OPD ini */
    public function pengguna(): HasMany
    {
        return $this->hasMany(User::class, 'id_opd');
    }

    /** Inovasi yang diajukan oleh OPD ini */
    public function inovasis(): HasMany
    {
        return $this->hasMany(Inovasi::class, 'id_opd');
    }
}
