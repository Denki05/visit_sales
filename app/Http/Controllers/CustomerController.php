<?php

namespace App\Http\Controllers;

use App\Services\CustomerSearchService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function search(Request $request, CustomerSearchService $customers)
    {
        $q = trim((string) $request->input('q', ''));
        $mode = $request->input('mode') === 'prospek' ? 'prospek' : 'existing';

        if (mb_strlen($q) < 2) {
            return response()->json(['success' => true, 'data' => []]);
        }

        $rows = $customers->search(
            $q,
            (string) session('username'),
            (string) session('user_link'),
            (string) session('division'),
            $mode
        );

        return response()->json([
            'success' => true,
            'data' => array_slice($rows, 0, 30),
        ]);
    }
}
