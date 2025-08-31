<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        // تحديد الفترة الزمنية
        $period = $request->input('period', 'last_30_days');
        $startDate = match ($period) {
            'today' => Carbon::today(),
            'last_7_days' => Carbon::now()->subDays(6),
            'last_30_days' => Carbon::now()->subDays(29),
            'this_month' => Carbon::now()->startOfMonth(),
            'this_year' => Carbon::now()->startOfYear(),
            default => Carbon::now()->subDays(29),
        };
        $endDate = Carbon::now();

        // الإحصائيات الأساسية
        $totalRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->sum('total');
        
        $totalExpenses = Expense::whereBetween('expense_date', [$startDate, $endDate])
            ->sum('amount');
        
        $netProfit = $totalRevenue - $totalExpenses;
        $profitMargin = $totalRevenue > 0 ? ($netProfit / $totalRevenue) * 100 : 0;
        
        $newCustomers = Customer::whereBetween('created_at', [$startDate, $endDate])->count();
        $newInvoices = Invoice::whereBetween('invoice_date', [$startDate, $endDate])->count();
        $paidInvoices = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->count();
        $unpaidInvoices = Invoice::whereIn('status', ['unpaid', 'overdue'])
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->count();

        // المنتجات منخفضة المخزون
        $lowStockProducts = Product::where('type', 'product')
            ->where('quantity', '<=', 10)
            ->orderBy('quantity', 'asc')
            ->take(10)
            ->get(['id', 'name', 'quantity']);

        // آخر الفواتير مع معلومات إضافية للروابط
        $recentInvoices = Invoice::with('customer')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($invoice) {
                return [
                    'id' => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'customer_name' => $invoice->customer->name,
                    'total' => $invoice->total,
                    'status' => $invoice->status,
                    'invoice_date' => $invoice->invoice_date,
                    'show_url' => route('invoices.show', $invoice->id), // إضافة رابط الفاتورة
                ];
            });

        // أهم العملاء
        $topCustomers = Invoice::select('customer_id', DB::raw('SUM(total) as total_spent'))
            ->where('status', 'paid')
            ->whereBetween('invoice_date', [$startDate, $endDate])
            ->with('customer:id,name')
            ->groupBy('customer_id')
            ->orderBy('total_spent', 'desc')
            ->take(5)
            ->get()
            ->map(function ($invoice) {
                return [
                    'customer_name' => $invoice->customer->name,
                    'total_spent' => $invoice->total_spent,
                ];
            });

        // أفضل المنتجات مبيعاً
        $topProducts = DB::table('invoice_items')
            ->join('invoices', 'invoice_items.invoice_id', '=', 'invoices.id')
            ->join('products', 'invoice_items.product_id', '=', 'products.id')
            ->where('invoices.status', 'paid')
            ->whereBetween('invoices.invoice_date', [$startDate, $endDate])
            ->select('products.name', DB::raw('SUM(invoice_items.quantity) as total_sold'))
            ->groupBy('products.id', 'products.name')
            ->orderBy('total_sold', 'desc')
            ->take(5)
            ->get();

        // بيانات الرسم البياني الأسبوعي (آخر 7 أيام)
        $weeklyData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            
            $dailyRevenue = Invoice::where('status', 'paid')
                ->whereDate('invoice_date', $date)
                ->sum('total');
            
            $dailyExpenses = Expense::whereDate('expense_date', $date)
                ->sum('amount');
            
            $weeklyData[] = [
                'date' => $date->format('M d'),
                'revenue' => $dailyRevenue,
                'expenses' => $dailyExpenses,
                'profit' => $dailyRevenue - $dailyExpenses,
            ];
        }

        // بيانات الرسم البياني الشهري (آخر 6 أشهر)
        $monthlyData = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = Carbon::now()->subMonths($i);
            
            $monthlyRevenue = Invoice::where('status', 'paid')
                ->whereYear('invoice_date', $month->year)
                ->whereMonth('invoice_date', $month->month)
                ->sum('total');
            
            $monthlyExpenses = Expense::whereYear('expense_date', $month->year)
                ->whereMonth('expense_date', $month->month)
                ->sum('amount');
            
            $monthlyData[] = [
                'month' => $month->format('M Y'),
                'revenue' => $monthlyRevenue,
                'expenses' => $monthlyExpenses,
                'profit' => $monthlyRevenue - $monthlyExpenses,
            ];
        }

        // الإشعارات
        $notifications = $this->getNotifications();

        // مقارنة مع الفترة السابقة
        $previousStartDate = match ($period) {
            'today' => Carbon::yesterday(),
            'last_7_days' => Carbon::now()->subDays(13),
            'last_30_days' => Carbon::now()->subDays(59),
            'this_month' => Carbon::now()->subMonth()->startOfMonth(),
            'this_year' => Carbon::now()->subYear()->startOfYear(),
            default => Carbon::now()->subDays(59),
        };
        
        $previousEndDate = match ($period) {
            'today' => Carbon::yesterday(),
            'last_7_days' => Carbon::now()->subDays(7),
            'last_30_days' => Carbon::now()->subDays(30),
            'this_month' => Carbon::now()->subMonth()->endOfMonth(),
            'this_year' => Carbon::now()->subYear()->endOfYear(),
            default => Carbon::now()->subDays(30),
        };

        $previousRevenue = Invoice::where('status', 'paid')
            ->whereBetween('invoice_date', [$previousStartDate, $previousEndDate])
            ->sum('total');

        $revenueGrowth = $previousRevenue > 0 
            ? (($totalRevenue - $previousRevenue) / $previousRevenue) * 100 
            : 0;

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalRevenue' => $totalRevenue,
                'totalExpenses' => $totalExpenses,
                'netProfit' => $netProfit,
                'profitMargin' => round($profitMargin, 2),
                'newCustomers' => $newCustomers,
                'newInvoices' => $newInvoices,
                'paidInvoices' => $paidInvoices,
                'unpaidInvoices' => $unpaidInvoices,
                'revenueGrowth' => round($revenueGrowth, 2),
            ],
            'charts' => [
                'weekly' => $weeklyData,
                'monthly' => $monthlyData,
            ],
            'lists' => [
                'lowStockProducts' => $lowStockProducts,
                'recentInvoices' => $recentInvoices,
                'topCustomers' => $topCustomers,
                'topProducts' => $topProducts,
            ],
            'notifications' => $notifications,
            'filters' => ['period' => $period],
        ]);
    }

    private function getNotifications()
    {
        $notifications = [];

        // إشعارات المخزون المنخفض
        $lowStockCount = Product::where('type', 'product')->where('quantity', '<=', 10)->count();
        if ($lowStockCount > 0) {
            $notifications[] = [
                'type' => 'warning',
                'title' => 'تحذير مخزون منخفض',
                'message' => "لديك {$lowStockCount} منتج بمخزون منخفض",
                'action' => 'عرض المنتجات',
                'link' => route('products.index'),
            ];
        }

        // إشعارات الفواتير المتأخرة
        $overdueInvoices = Invoice::where('status', 'unpaid')
            ->where('due_date', '<', Carbon::now())
            ->count();
        if ($overdueInvoices > 0) {
            $notifications[] = [
                'type' => 'danger',
                'title' => 'فواتير متأخرة',
                'message' => "لديك {$overdueInvoices} فاتورة متأخرة السداد",
                'action' => 'عرض الفواتير',
                'link' => route('invoices.index'),
            ];
        }

        // إشعار المبيعات اليومية
        $todayRevenue = Invoice::where('status', 'paid')
            ->whereDate('invoice_date', Carbon::today())
            ->sum('total');
        if ($todayRevenue > 0) {
            $notifications[] = [
                'type' => 'success',
                'title' => 'مبيعات اليوم',
                'message' => "تم تحقيق " . number_format($todayRevenue, 2) . " ر.س من المبيعات اليوم",
                'action' => null,
                'link' => null,
            ];
        }

        return $notifications;
    }
}
