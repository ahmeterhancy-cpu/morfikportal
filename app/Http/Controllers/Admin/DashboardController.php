<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\ContactMessage;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Question;
use App\Models\Review;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Sales\SalesStats;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, SalesStats $stats)
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('yonetici');

        $data = ['isAdmin' => $isAdmin, 'pendingReviews' => Review::where('status', 'pending')->count(), 'pendingQuestions' => Question::where('status', 'pending')->count()];

        if ($isAdmin) {
            $paid = Order::where('status', OrderStatus::Paid->value);
            $monthStart = now()->startOfMonth();
            $prevStart = $monthStart->copy()->subMonthNoOverflow();
            // Geçen ayın aynı gününe kadar (adil karşılaştırma)
            $prevSameDay = $prevStart->copy()->addDays(now()->day - 1)->setTimeFrom(now())->min($monthStart->copy()->subSecond());
            $revenueMonth = (int) (clone $paid)->whereBetween('paid_at', [$monthStart, now()])->sum('total');
            $revenuePrev = (int) (clone $paid)->whereBetween('paid_at', [$prevStart, $prevSameDay])->sum('total');
            $students = fn ($a, $b) => User::role('ogrenci')->whereBetween('created_at', [$a, $b])->count();
            $enrolled = Enrollment::where('status', '!=', 'revoked');
            $enrolledCount = (clone $enrolled)->count();

            $data += [
                'revenueToday' => (clone $paid)->whereDate('paid_at', today())->sum('total'),
                'revenue30' => (clone $paid)->where('paid_at', '>=', now()->subDays(30))->sum('total'),
                'revenueMonth' => $revenueMonth,
                'revenueTrend' => SalesStats::trend($revenueMonth, $revenuePrev),
                'ordersToday' => Order::whereDate('created_at', today())->count(),
                'pendingTransfers' => Order::where('status', OrderStatus::Pending->value)->where('payment_method', 'bank_transfer')->count(),
                'pendingShipping' => (clone $paid)->where('shipping_status', 'pending')->count(),
                'newMessages' => ContactMessage::where('status', 'new')->count(),
                'students' => User::role('ogrenci')->count(),
                'studentsMonth' => $students($monthStart, now()),
                'studentsTrend' => SalesStats::trend($students($monthStart, now()), $students($prevStart, $prevSameDay)),
                'activeSubscriptions' => Subscription::where('status', 'active')->where('ends_at', '>', now())->count(),
                'endingSubscriptions' => Subscription::where('status', 'active')->whereBetween('ends_at', [now(), now()->addDays(7)])->count(),
                'completionRate' => $enrolledCount ? (int) round((clone $enrolled)->whereNotNull('completed_at')->count() / $enrolledCount * 100) : 0,
                'appointmentsToday' => feature('appointments') ? Appointment::whereDate('starts_at', today())->where('status', 'scheduled')->count() : 0,
                'lowStock' => feature('shop') ? Product::where('type', 'physical')->where('is_published', true)->where('stock', '<=', 3)->count() : 0,
                'recentOrders' => Order::with('user')->latest('id')->limit(8)->get(),
                'overbooked' => OrderItem::where('meta->overbooked', true)->count(),
                'monthly' => $stats->monthly(6),
            ];
        }

        $data['upcoming'] = CourseSession::with('course')->whereHas('course')->withCount(['tickets as sold' => fn ($q) => $q->where('status', '!=', 'cancelled'), 'waitlists as waiting' => fn ($q) => $q->where('status', 'waiting')])
            ->where('status', 'scheduled')->where('starts_at', '>=', now())
            ->when($user->hasRole('egitmen') && ! $isAdmin, fn ($q) => $q->whereHas('course', fn ($c) => $c->where('instructor_id', $user->id)))
            ->orderBy('starts_at')->limit(6)->get();

        return view('admin.dashboard', $data);
    }
}
