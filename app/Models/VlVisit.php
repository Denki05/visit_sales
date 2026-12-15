<?php

namespace App\Models;

use App\Support\OfficerIdentity;
use Illuminate\Database\Eloquent\Model;

class VlVisit extends Model
{
    protected $table = 'vl_visits';

    protected $fillable = [
        'customer_id',
        'customer_name',
        'customer_source',
        'ao_fast_prospect_id',
        'ao_pic',
        'user_id',
        'username',
        'visit_date',
        'note',
        'gps_latitude',
        'gps_longitude',
        'gps_accuracy',
        'status',
        'submitted_to_ao_at',
        'plan_item_id',
        'visit_mode',
        'is_extra',
        'trust_score',
        'trust_level',
        'trust_flags',
        'distance_to_customer',
        'gps_samples',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'submitted_to_ao_at' => 'datetime',
        'gps_latitude' => 'float',
        'gps_longitude' => 'float',
        'gps_accuracy' => 'float',
    ];

    const STATUS_DRAFT = 'draft';
    const STATUS_SYNCED = 'synced';
    const STATUS_CANCELLED = 'cancelled';

    const SOURCE_EXISTING = 'existing';
    const SOURCE_PROSPECT = 'prospect';
    const SOURCE_MANUAL = 'manual';

    public function photos()
    {
        return $this->hasMany(VlVisitPhoto::class, 'visit_id')->orderBy('id');
    }

    public function prospect()
    {
        return $this->belongsTo(AoFastProspect::class, 'ao_fast_prospect_id');
    }

    public function scopeMine($query, string $aoPic)
    {
        return $query->where('ao_pic', strtolower(trim($aoPic)));
    }

    /**
     * Kunjungan milik user yang sedang login. Dipakai di semua tampilan
     * agar data satu user tidak terlihat user lain (termasuk admin).
     */
    public function scopeOwned($query)
    {
        $username = trim((string) session('username'));
        $keys = OfficerIdentity::scopeKeys($username, session('user_link'));

        if ($keys === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(function ($w) use ($keys, $username) {
            $w->whereIn('ao_pic', $keys);

            // Kunjungan lama bisa menyimpan ao_pic berbeda dari user_link
            // saat ini; username tercatat di baris tetap menjadi bukti pemilik.
            if ($username !== '') {
                $w->orWhere('username', $username);
            }
        });
    }

    /**
     * Kunjungan yang masih berlaku: belum dibatalkan, dan prospek AO-nya
     * (bila ada) belum dihapus. Soft delete prospek di AO otomatis
     * menyembunyikan laporan di Visit Light.
     */
    public function scopeVisible($query)
    {
        return $query->where('status', '!=', self::STATUS_CANCELLED)
            ->where(function ($w) {
                $w->whereNull('ao_fast_prospect_id')
                    ->orWhereHas('prospect');
            });
    }

    public function getIsCancelledAttribute(): bool
    {
        return $this->status === self::STATUS_CANCELLED
            || ($this->relationLoaded('prospect') && $this->prospect && $this->prospect->trashed());
    }

    public function getSourceLabelAttribute(): string
    {
        return [
            self::SOURCE_EXISTING => 'Customer Terdaftar',
            self::SOURCE_PROSPECT => 'Prospek',
            self::SOURCE_MANUAL => 'Calon Prospek',
        ][$this->customer_source] ?? 'Customer Terdaftar';
    }

    /**
     * Tanggal ringkas berbahasa Indonesia tanpa bergantung pada intl.
     */
    public function getVisitDateLabelAttribute(): string
    {
        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $date = $this->visit_date ?: $this->created_at;

        if (!$date) {
            return '-';
        }

        return $date->format('d') . ' ' . $months[(int) $date->format('n')] . ' ' . $date->format('Y');
    }


    public function getStatusLabelAttribute(): string
    {
        if ($this->is_cancelled) {
            return 'Dibatalkan';
        }

        if ($this->customer_source === self::SOURCE_MANUAL) {
            if ($this->prospect && $this->prospect->status === AoFastProspect::STATUS_DIAJUKAN) {
                return 'Diajukan';
            }

            return 'Draft AO';
        }

        return 'Tersimpan';
    }

    public function getTimeLabelAttribute(): string
    {
        return $this->created_at
            ? $this->created_at->copy()->timezone('Asia/Jakarta')->format('H:i') . ' WIB'
            : '';
    }
}
