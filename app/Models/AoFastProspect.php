<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Draft prospek cepat AO (tabel milik modul AO, dibaca/ditulis Visit Light
 * lewat koneksi database yang sama). Pengajuan ke MIS tetap dilakukan di AO.
 */
class AoFastProspect extends Model
{
    use SoftDeletes;

    protected $table = 'ao_fast_prospects';

    protected $fillable = [
        'nama',
        'perusahaan',
        'phone',
        'phone_norm',
        'kota',
        'provinsi',
        'alamat',
        'kecamatan',
        'kelurahan',
        'brand',
        'kemasan',
        'cp',
        'ao_pic',
        'status',
        'source',
        'visit_id',
        'submitted_at',
        'duplicate_override',
        'override_by',
        'override_at',
        'override_matches',
    ];

    protected $casts = [
        'duplicate_override' => 'boolean',
        'submitted_at' => 'datetime',
        'override_at' => 'datetime',
    ];

    const STATUS_DRAFT = 'draft';
    const STATUS_DIAJUKAN = 'diajukan';

    public function visit()
    {
        return $this->belongsTo(VlVisit::class, 'visit_id');
    }

    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        // Kanonis 62… — harus sama dengan ProspekDuplicateChecker di AO.
        if (strpos($digits, '0') === 0) {
            $digits = '62' . substr($digits, 1);
        } elseif (strpos($digits, '8') === 0) {
            $digits = '62' . $digits;
        }

        return $digits;
    }
}
