<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FileDoctorList extends Model
{
    protected $table = 'file_doctor_lists';

    protected $fillable = [
        'doctor_id',
        'sampling_id',
        'tanggal',
        'kegiatan',
        'kegiatan_text',
        'keterangan',
        'produk',
        'respon',
        'path_dir',
        'path_dir_video',
        'status',
        'status_proses',
    ];
}
