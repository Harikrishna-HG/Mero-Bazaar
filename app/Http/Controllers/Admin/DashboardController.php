<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports): View
    {
        $today = CarbonImmutable::now()->endOfDay();
        $monthStart = $today->subDays(29)->startOfDay();

        return view('admin.dashboard', [
            'cards' => [
                ['Revenue received', money($reports->netRevenue()), 'admin.reports.index', []],
                ['Total orders', number_format(Order::count()), 'admin.orders.index', []],
                ['Total customers', number_format(User::customers()->count()), 'admin.customers.index', []],
                ['Total products', number_format(Product::where('status', '!=', 'archived')->count()), 'admin.products.index', []],
                ['Pending orders', number_format(Order::where('status', OrderStatus::Pending->value)->count()), 'admin.orders.index', ['status' => 'pending']],
                ['Completed orders', number_format(Order::where('status', OrderStatus::Delivered->value)->count()), 'admin.orders.index', ['status' => 'delivered']],
                ['Failed payments', number_format(PaymentTransaction::where('status', TransactionStatus::Failed->value)->count()), 'admin.payments.index', ['status' => 'failed']],
                ['Low-stock products', number_format(Product::lowStock()->count()), 'admin.inventory.index', ['status' => 'low']],
                ['Total reviews', number_format(Review::count()), 'admin.reviews.index', []],
                ['Active coupons', number_format($this->usableCoupons()), 'admin.coupons.index', ['status' => 'active']],
            ],
            'daily' => $reports->series($monthStart, $today),
            'monthly' => $reports->series($today->subMonthsNoOverflow(11)->startOfMonth(), $today),
            'bestSellers' => $reports->bestSellers($monthStart, $today, 5),
            'recentOrders' => Order::latest('id')->limit(6)->get(),
            'recentPayments' => PaymentTransaction::with(['order', 'gateway'])->latest('id')->limit(6)->get(),
            'lowStock' => Product::lowStock()->orderBy('stock_quantity')->limit(6)->get(),
            'recentCustomers' => User::customers()->latest('id')->limit(5)->get(),
        ]);
    }

    private function usableCoupons(): int
    {
        return Coupon::active()
            ->where(fn ($q) => $q->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', now()))
            ->count();
    }
}
