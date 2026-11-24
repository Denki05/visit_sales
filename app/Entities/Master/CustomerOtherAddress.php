<?php

namespace App\Entities\Master;

use App\Entities\Model;
use App\Entities\Penjualan\SalesOrder;
use Auth;

class CustomerOtherAddress extends Model
{
   
    protected $appends = ['img_ktp', 'img_npwp'];
    protected $fillable = [
        'id',
        'customer_id', 
        'member_default', 
        'officer', 
        'account_representative', 
        'account_representative_optional_1', 
        'account_representative_optional_2',
        'name', 
        'contact_person', 
        'npwp', 
        'ktp', 
        'phone', 
        'address',
        'gps_latitude', 
        'gps_longitude',
        'provinsi', 
        'kota', 
        'kecamatan', 
        'kelurahan',
        'text_provinsi', 
        'text_kota', 
        'text_kecamatan', 
        'text_kelurahan',
        'zipcode', 
        'free_shipping', 
        'zone', 
        'setting_income_target', 
        'image_npwp', 
        'image_ktp', 
        'source_data',
        'status', 
        'situation', 
        'status_key'
    ];
    protected $table = 'master_customer_other_addresses_prospek';
    public $incrementing = false;
    protected $keyType = 'string';
    public static $directory_image = 'superuser_assets/media/master/member/';

    const STATUS = [
        'DELETED' => 0,
        'ACTIVE' => 1
    ];

    const SITUATION = [
        'INACTIVE' => 0,
        'ACTIVE' => 1
    ];

    const STATUS_KEY = [
        'DISABLED' => 0,
        'ENABLE' => 1
    ];

    const MEMBER_DEFAULT = [
        'NO' => 0,
        'YES' => 1
    ];

    const ZONING = [
        1 => 'JABODETABEK',
        2 => 'JABAR',
        3 => 'JATENG - JATIM',
        4 => 'SUMATERA',
        5 => 'BALI - KALIMANTAN - SULAWESI',
    ];

    const FREE_SHIPPING = [
        0 => 'NON FREE',
        1 => 'FREE',
    ];

    const SOURCE_DATA = [
        0 => 'NONE',
        1 => 'VISIT',
        2 => 'GUESTBOOK',
        3 => 'ONLINE',
    ];

    public function store()
    {
        return $this->BelongsTo('App\Entities\Master\Customer', 'customer_id');
    }

    public function dokumen(){
        return $this->hasMany('App\Entities\Master\Dokumen','customer_other_address_id');
    }

    public function getImgKtpAttribute()
    {
        if (!$this->image_ktp OR !file_exists(Self::$directory_image.$this->image_ktp)) {
          return img_holder();
        }

        return asset(Self::$directory_image.$this->image_ktp);
    }

    public function getImgNpwpAttribute()
    {
        if (!$this->image_npwp OR !file_exists(Self::$directory_image.$this->image_npwp)) {
          return img_holder();
        }

        return asset(Self::$directory_image.$this->image_npwp);
    }

    public function do(){
        return $this->hasMany('App\Entities\Penjualan\PackingOrder','customer_other_address_id');
    }

    public function so_proforma(){
        return $this->hasMany('App\Entities\Penjualan\SalesOrderProforma', 'customer_other_address_id');
    }
    
    public function customer_contact()
    {
        return $this->hasMany('App\Entities\Master\CustomerContact', 'customer_other_address_id');
    }

    public function cashbackUv()
    {
        return $this->hasMany('App\Entities\Finance\CashbackUv', 'customer_other_address_id', 'id');
    }

    public function routeNotificationForWhatsApp()
    {
        return $this->phone;
    }

    public function condition()
    {
        return array_search($this->situation, self::SITUATION);
    }

    public function key_status()
    {
        return array_search($this->status_key, self::STATUS_KEY);
    }

    public function default()
    {
        return array_search($this->member_default, self::MEMBER_DEFAULT);
    }

    public function free_ongkir()
    {
        return array_search($this->free_shipping, self::FREE_SHIPPING);
    }

    public function source_data()
    {
        return array_search($this->source_data, self::SOURCE_DATA);
    }

    public function userHasAccess($user)
    {
        // Check if the user is a superuser
        if ($user->is_superuser) {
            return true;
        }

        // Check if the user matches any of the account representatives
        return strtolower($this->account_representative) == strtolower($user->username) ||
               strtolower($this->account_representative_optional_1) == strtolower($user->username) ||
               strtolower($this->account_representative_optional_2) == strtolower($user->username);
    }

    public function currentUserHasAccess()
    {
        $user = Auth::user();
        return $this->userHasAccess($user);
    }

    public function checkStore()
    {
        $customer = $this->store;

        if (!$customer) {
            return false;
        }

        return $customer->status == Customer::STATUS['ACTIVE'];
    }

    public function photos()
    {
        return $this->hasMany(
            \App\Entities\Master\CustomerPhoto::class,
            'customer_other_address_id',
            'id'
        );
    }
}
