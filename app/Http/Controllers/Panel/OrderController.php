<?php

namespace App\Http\Controllers\Panel;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('panel.orders', ['orders' => $request->user()->orders()->with('items')->latest()->paginate(15)]);
    }
}
