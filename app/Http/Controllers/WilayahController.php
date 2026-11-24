<?php

namespace App\Http\Controllers;

use App\Services\WilayahService;

class WilayahController extends Controller
{
    public function index($level, $parent = '', WilayahService $wilayah)
    {
        return response()->json([
            'success' => true,
            'data' => $wilayah->get($level, (string) $parent),
        ]);
    }
}
