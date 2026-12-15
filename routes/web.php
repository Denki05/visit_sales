<?php

/*
|--------------------------------------------------------------------------
| Route Visit Light
|--------------------------------------------------------------------------
|
| Login memakai API user AO (tanpa guard Eloquent). Semua halaman yang
| memuat data kunjungan dilindungi middleware auth.user.
|
*/

Route::get('/', function () {
    return session()->has('username')
        ? redirect()->route('home')
        : redirect()->route('login');
});

// Halaman fallback saat offline (dipakai service worker).
Route::view('/offline', 'offline')->name('offline');

Route::get('/login', 'Auth\LoginController@showLogin')->name('login');
Route::post('/login', 'Auth\LoginController@login')
    ->middleware('throttle:10,1')
    ->name('login.submit');
Route::post('/logout', 'Auth\LoginController@logout')->name('logout');

// Login otomatis dari portal ppi-dist (kode modul VST).
Route::get('/module-sso', 'Auth\ModuleSsoController@login')
    ->middleware('throttle:30,1')
    ->name('module.sso');

// Bypass login lewat URL shortcut owner/manajer (terpisah dari SSO).
Route::get('/akses', 'Auth\BypassLoginController@login')
    ->middleware('throttle:30,1')
    ->name('bypass.login');

Route::middleware(['auth.user'])->group(function () {
    Route::get('/home', 'HomeController@index')->name('home');
});

Route::middleware(['auth.user', 'ao.only'])->group(function () {
    Route::get('/visit', 'VisitController@index')->name('visit.index');
    Route::get('/visit/create', 'VisitController@create')->name('visit.create');
    Route::get('/visit/form', 'VisitController@form')->name('visit.form');
    Route::get('/visit/manual', 'VisitController@manual')->name('visit.manual');
    Route::get('/visit/checkin/jarak', 'VisitController@checkinDistance')->name('visit.checkin.distance');
    Route::post('/visit', 'VisitController@store')->name('visit.store');
    Route::get('/visit/{id}', 'VisitController@show')->name('visit.show')->where('id', '[0-9]+');
    Route::delete('/visit/{id}', 'VisitController@cancel')->name('visit.cancel')->where('id', '[0-9]+');

    Route::get('/sekitar', 'MappingController@nearby')->name('nearby');
    Route::get('/sekitar/data', 'MappingController@nearbyData')->name('nearby.data');
    Route::get('/rencana', 'MappingController@planHistory')->name('plan.index');
    Route::get('/rencana/baru', 'MappingController@planNew')->name('plan.new');
    Route::get('/rencana/customers', 'MappingController@planCustomers')->name('plan.customers');
    Route::post('/rencana', 'MappingController@planStore')->name('plan.store');
    Route::get('/rencana/{id}', 'MappingController@planShow')->name('plan.show')->where('id', '[0-9]+');
    Route::post('/rencana/{id}/lewati/{item}', 'MappingController@planSkip')->name('plan.skip')->where(['id' => '[0-9]+', 'item' => '[0-9]+']);
    Route::post('/rencana/{id}/selesai', 'MappingController@planFinish')->name('plan.finish')->where('id', '[0-9]+');
    Route::get('/rencana/{id}/sekitar', 'MappingController@planNearby')->name('plan.nearby')->where('id', '[0-9]+');
    Route::post('/rencana/{id}/mampir', 'MappingController@planInsert')->name('plan.insert')->where('id', '[0-9]+');
    Route::get('/titik', 'MappingController@places')->name('place.index');
    Route::post('/titik', 'MappingController@savePlace')->name('place.save');
    Route::get('/alamat/cari', 'MappingController@searchAddress')->middleware('throttle:20,1')->name('address.search');

    Route::get('/customers/search', 'CustomerController@search')->name('customers.search');
    Route::get('/wilayah/{level}/{parent?}', 'WilayahController@index')->name('wilayah');
});
