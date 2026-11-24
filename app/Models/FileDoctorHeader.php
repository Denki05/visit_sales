<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FileDoctorHeader extends Model
{
    protected $table = 'file_doctor_headers';

    protected $fillable = [
        'customer_id',
        'customer_name',
        'kategori_id',
        'kategori_name',
        'pic_customer',
        'address_customer',
        'phone',
    ];

    public function detail()
    {
        return $this->hasMany(FileDoctorList::class, 'doctor_id', 'id');
    }
}
