<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\CourseSession;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Question;
use App\Models\Review;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('yonetici');

        $data = ['isAdmin' => $isAdmin, 'pendingReviews' => Review::where('status', 'pending')->count(), 'pendingQuestions' => Question::where('status', 'pending')->count()];

        if ($isAdmin) {
            $paid = Order::where('status', OrderStatus::Paid->value);
            $data += [
                'revenueToday' => (clone $paid)->whereDate('paid_at', today())->sum('total'),
                'revenue30' => (clone $paid)->where('paid_at', '>=', now()->subDays(30))->sum('total'),
                'ordersToday' => Order::whereDate('created_at', today())->count(),
                'pendingTransfers' => Order::where('status', OrderStatus::Pending->value)->where('payment_method', 'bank_transfer')->count(),
                'newMessages' => ContactMessage::where('status', 'new')->count(),
                'students' => User::role('ogrenci')->count(),
                'recentOrders' => Order::with('user')->latest('id')->limit(8)->get(),
                'overbooked' => OrderItem::where('meta->overbooked', true)->count(),
            ];
        }

        $data['upcoming'] = CourseSession::with('course')->withCount(['tickets as sold' => fn ($q) => $q->where('status', '!=', 'cancelled'), 'waitlists as waiting' => fn ($q) => $q->where('status', 'waiting')])
            ->where('status', 'scheduled')->where('starts_at', '>=', now())
            ->when($user->hasRole('egitmen') && ! $isAdmin, fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            ->orderBy('starts_at')->limit(6)->get();

        return view('admin.dashboard', $data);
    }
}
