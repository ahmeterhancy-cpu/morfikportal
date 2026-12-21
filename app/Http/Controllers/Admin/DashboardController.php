<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

class DashboardController extends Controller
{
    /** Faz 11'de sipariş/gelir/kontenjan kartlarıyla genişler. */
    public function index()
    {
        return view('admin.dashboard');
    }
}
