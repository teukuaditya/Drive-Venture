<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $data = $this->collectTelemetryData();

        return view('pages.admin.dashboard.index', $data);
    }

    /**
     * Live telemetry endpoint for AJAX dashboard refresh.
     */
    public function telemetry()
    {
        $data = $this->collectTelemetryData();

        return response()->json([
            'status' => 'ok',
            'data' => $data,
            'timestamp' => now()->toIso8601String(),
        ]);
    }

    /**
     * Real-time global search across products, transactions, and users.
     */
    public function quickSearch(Request $request)
    {
        $q = trim($request->input('q', ''));

        if (strlen($q) < 2) {
            return response()->json([
                'products' => [],
                'transactions' => [],
                'users' => [],
            ]);
        }

        $products = Product::query()
            ->where(function ($query) use ($q) {
                $query->where('title', 'like', "%{$q}%")
                    ->orWhere('brand', 'like', "%{$q}%");
            })
            ->limit(4)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'title' => $p->title,
                    'brand' => $p->brand,
                    'price_formatted' => 'Rp '.number_format($p->price, 0, ',', '.'),
                    'image_url' => $p->primaryImageUrl(),
                    'url' => route('admin.products.index').'?highlight='.$p->id,
                ];
            });

        $transactions = Transaction::query()
            ->where(function ($query) use ($q) {
                $query->where('order_id', 'like', "%{$q}%")
                    ->orWhere('customer_name', 'like', "%{$q}%");
            })
            ->limit(4)
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'order_id' => $t->order_id,
                    'customer_name' => $t->customer_name,
                    'status' => $t->paymentStatusLabel(),
                    'amount_formatted' => 'Rp '.number_format($t->gross_amount, 0, ',', '.'),
                    'url' => route('admin.transactions.show', $t),
                ];
            });

        $users = User::query()
            ->where(function ($query) use ($q) {
                $query->where('name', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%");
            })
            ->limit(4)
            ->get()
            ->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'role' => $u->role,
                    'url' => route('admin.users.index'),
                ];
            });

        return response()->json([
            'products' => $products,
            'transactions' => $transactions,
            'users' => $users,
        ]);
    }

    /**
     * Export real transaction telemetry as CSV.
     */
    public function export()
    {
        $transactions = Transaction::latest('transaction_time')->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="drvn_sales_telemetry_'.date('Ymd_His').'.csv"',
        ];

        $callback = function () use ($transactions) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Order ID', 'Customer Name', 'Amount (IDR)', 'Status', 'Payment Type', 'Courier', 'Transaction Time']);

            foreach ($transactions as $t) {
                fputcsv($handle, [
                    $t->order_id,
                    $t->customer_name,
                    $t->gross_amount,
                    $t->transaction_status,
                    $t->payment_type,
                    $t->courier.' '.$t->courier_service,
                    $t->transaction_time,
                ]);
            }
            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Build category mix for donut/list (Top 6 + Lainnya).
     *
     * @return array{0:int,1:array<int,array<string,mixed>>}
     */
    private function buildCategoryMix(): array
    {
        $categories = Category::withCount('products')->get();
        $totalItems = (int) $categories->sum('products_count');

        $palette = ['#6366F1', '#10B981', '#F59E0B', '#EF4444', '#8B5CF6', '#06B6D4'];
        $otherColor = '#94A3B8';

        $nonZero = $categories
            ->filter(fn ($cat) => (int) $cat->products_count > 0)
            ->sortByDesc('products_count')
            ->values();

        $top = $nonZero->take(6);
        $rest = $nonZero->slice(6);
        $items = [];

        foreach ($top as $idx => $cat) {
            $count = (int) $cat->products_count;
            $items[] = [
                'name' => $cat->category_name,
                'count' => $count,
                'percentage' => $totalItems > 0 ? round(($count / $totalItems) * 100, 1) : 0,
                'color' => $palette[$idx % count($palette)],
            ];
        }

        if ($rest->isNotEmpty()) {
            $restCount = (int) $rest->sum('products_count');
            $restCategories = $rest->count();
            $items[] = [
                'name' => 'Lainnya (' . $restCategories . ' kategori)',
                'count' => $restCount,
                'percentage' => $totalItems > 0 ? round(($restCount / $totalItems) * 100, 1) : 0,
                'color' => $otherColor,
            ];
        }

        // Normalize percentages so total is exactly 100% (or 0 when no items)
        if ($totalItems > 0 && !empty($items)) {
            $sum = round(array_sum(array_column($items, 'percentage')), 1);
            $diff = round(100 - $sum, 1);
            $lastIndex = count($items) - 1;
            $items[$lastIndex]['percentage'] = round($items[$lastIndex]['percentage'] + $diff, 1);
            if ($items[$lastIndex]['percentage'] < 0) {
                $items[$lastIndex]['percentage'] = 0.0;
            }
        }

        // Compute SVG stroke lengths (Circumference of r=70 is ~440)
        $circumference = 440;
        $accumulatedOffset = 0;
        foreach ($items as &$cItem) {
            $dashLength = round(($cItem['percentage'] / 100) * $circumference, 1);
            $cItem['dasharray'] = "{$dashLength} {$circumference}";
            $cItem['dashoffset'] = -$accumulatedOffset;
            $accumulatedOffset += $dashLength;
        }
        unset($cItem);

        return [$totalItems, $items];
    }

    /**
     * Compute telemetry metrics from live database records.
     */
    protected function collectTelemetryData(): array
    {
        $now = now();
        $currentMonth = $now->month;
        $currentYear = $now->year;

        // 1. KPI Stats
        $earningsThisMonth = (float) Transaction::where('transaction_status', 'settlement')
            ->whereMonth('transaction_time', $currentMonth)
            ->whereYear('transaction_time', $currentYear)
            ->sum('gross_amount');

        $earningsThisYear = (float) Transaction::where('transaction_status', 'settlement')
            ->whereYear('transaction_time', $currentYear)
            ->sum('gross_amount');

        $pendingRequests = Transaction::where(function ($q) {
            $q->where('transaction_status', 'pending')
                ->orWhereNull('transaction_status');
        })->count();

        $monthlyTarget = (int) Setting::getValue('monthly_revenue_goal', 50000000);
        $earningsPercentage = $monthlyTarget > 0 ? ($earningsThisMonth / $monthlyTarget) * 100 : 0;

        // 2. Weekly Telemetry (Mon - Sun of current week)
        $startOfWeek = $now->copy()->startOfWeek();
        $weeklyDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weeklyTelemetry = [];

        for ($i = 0; $i < 7; $i++) {
            $day = $startOfWeek->copy()->addDays($i);
            $dayRev = (float) Transaction::where('transaction_status', 'settlement')
                ->whereDate('transaction_time', $day->toDateString())
                ->sum('gross_amount');

            $dayExp = round($dayRev * 0.38);
            $dayProfit = max(0, $dayRev - $dayExp);

            $weeklyTelemetry[] = [
                'day' => $weeklyDays[$i],
                'date' => $day->format('d M'),
                'revenue' => $dayRev,
                'expenses' => $dayExp,
                'profit' => $dayProfit,
            ];
        }

        // 3. Monthly Telemetry (Jan - Dec)
        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyTelemetry = [];

        for ($m = 1; $m <= 12; $m++) {
            $mRev = (float) Transaction::where('transaction_status', 'settlement')
                ->whereYear('transaction_time', $currentYear)
                ->whereMonth('transaction_time', $m)
                ->sum('gross_amount');

            $mExp = round($mRev * 0.36);
            $mProfit = max(0, $mRev - $mExp);

            $monthlyTelemetry[] = [
                'month' => $monthNames[$m - 1],
                'revenue' => $mRev,
                'expenses' => $mExp,
                'profit' => $mProfit,
            ];
        }

        // 4. Real Category Mix (Top 6 + Lainnya)
        [$totalItems, $categoryList] = $this->buildCategoryMix();

        // 5. Real Live Activities
        $recentTransactions = Transaction::latest('transaction_time')->limit(5)->get();
        $recentUsers = User::where('role', 'user')->latest('created_at')->limit(3)->get();
        try {
            $recentLogs = ActivityLog::latest('occurred_at')->limit(5)->get();
        } catch (\Throwable $e) {
            $recentLogs = collect();
        }

        $activityFeed = [];
        foreach ($recentTransactions as $rt) {
            $isPaid = $rt->transaction_status === 'settlement';
            $ts = $rt->transaction_time ? Carbon::parse($rt->transaction_time) : $rt->created_at;
            $activityFeed[] = [
                'type' => $isPaid ? 'payment' : 'order',
                'title' => $isPaid ? 'Pembayaran Terverifikasi #'.$rt->order_id : 'Pesanan Baru Masuk #'.$rt->order_id,
                'details' => 'Rp '.number_format($rt->gross_amount, 0, ',', '.').' • Pelanggan: '.$rt->customer_name.' • '.($rt->courier ?? 'JNE').' '.($rt->courier_service ?? 'REG'),
                'time_ago' => $ts ? $ts->diffForHumans() : 'baru saja',
                'badge' => $isPaid ? 'Berhasil' : 'New Order',
                'badge_color' => $isPaid ? '#059669' : '#4F46E5',
                'badge_bg' => $isPaid ? 'rgba(16, 185, 129, 0.12)' : 'rgba(99, 102, 241, 0.12)',
                'icon' => $isPaid ? 'lucide:check' : 'lucide:shopping-bag',
                'icon_color' => $isPaid ? '#059669' : '#4F46E5',
                'icon_bg' => $isPaid ? 'rgba(16, 185, 129, 0.12)' : 'rgba(99, 102, 241, 0.12)',
                '_ts' => $ts ? $ts->timestamp : 0,
            ];
        }

        foreach ($recentUsers as $ru) {
            $ts = $ru->created_at ? Carbon::parse($ru->created_at) : null;
            $activityFeed[] = [
                'type' => 'user',
                'title' => 'Registrasi Pelanggan: '.$ru->name,
                'details' => $ru->email.($ru->address ? ' • '.substr($ru->address, 0, 30).'...' : ''),
                'time_ago' => $ts ? $ts->diffForHumans() : 'baru saja',
                'badge' => 'Verified User',
                'badge_color' => '#D97706',
                'badge_bg' => 'rgba(245, 158, 11, 0.12)',
                'icon' => 'lucide:user-plus',
                'icon_color' => '#D97706',
                'icon_bg' => 'rgba(245, 158, 11, 0.12)',
                '_ts' => $ts ? $ts->timestamp : 0,
            ];
        }

        foreach ($recentLogs as $log) {
            $ts = $log->occurred_at ? Carbon::parse($log->occurred_at) : $log->created_at;
            $activityFeed[] = [
                'type' => $log->type,
                'title' => $log->title,
                'details' => $log->details ?? '',
                'time_ago' => $ts ? $ts->diffForHumans() : 'baru saja',
                'badge' => $log->badge ?? 'Activity',
                'badge_color' => $log->badge_color ?? '#64748B',
                'badge_bg' => $log->badge_bg ?? 'rgba(100, 116, 139, 0.12)',
                'icon' => $log->icon ?? 'lucide:activity',
                'icon_color' => $log->icon_color ?? '#64748B',
                'icon_bg' => $log->icon_bg ?? 'rgba(100, 116, 139, 0.12)',
                '_ts' => $ts ? $ts->timestamp : 0,
            ];
        }

        usort($activityFeed, function ($a, $b) {
            return ($b['_ts'] ?? 0) <=> ($a['_ts'] ?? 0);
        });
        $activityFeed = array_slice($activityFeed, 0, 5);
        $activityFeed = array_map(function ($item) {
            unset($item['_ts']);

            return $item;
        }, $activityFeed);

        // 6. Real Notifications - unified with AppServiceProvider (tx + app notifications)
        $txNotifs = Transaction::latest('updated_at')->latest('id')->limit(6)->get()
            ->filter(fn ($nt) => (string) ($nt->refund_status ?? 'none') === 'none')
            ->map(function ($nt) {
                $isPaid = $nt->transaction_status === 'settlement';
                $isPending = $nt->transaction_status === 'pending' || $nt->transaction_status === null;
                $time = $nt->updated_at ?? $nt->transaction_time ?? $nt->created_at;
                $statusLabel = $isPaid ? 'Berhasil' : ($isPending ? 'Pending' : ucfirst((string) $nt->transaction_status));

                return [
                    'id' => $nt->id,
                    'status' => $nt->transaction_status ?? 'pending',
                    'token' => 'tx:'.$nt->id.':'.($nt->transaction_status ?? 'pending'),
                    'title' => $isPaid ? 'Pembayaran #'.$nt->order_id : 'Pesanan #'.$nt->order_id.' ('.$statusLabel.')',
                    'desc' => 'Rp '.number_format($nt->gross_amount, 0, ',', '.').' • '.($nt->customer_name ?? 'Customer'),
                    'time_ago' => $time ? Carbon::parse($time)->diffForHumans() : 'baru saja',
                    'icon' => $isPaid ? 'lucide:check-circle-2' : ($isPending ? 'lucide:clock-3' : 'lucide:shopping-bag'),
                    'icon_bg' => $isPaid ? '#6366F1' : ($isPending ? '#F59E0B' : '#10B981'),
                    'url' => route('admin.transactions.show', $nt),
                    'created_at' => $time ? Carbon::parse($time) : now(),
                ];
            });

        $normalizeNotifUrl = function (?string $url): string {
            if (! $url) return '';
            $parts = parse_url($url);
            $host = $parts['host'] ?? null;
            if ($host && in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
                return ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : '');
            }
            return $url;
        };

        $appNotifs = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('app_notifications')) {
            $appNotifs = \App\Models\AppNotification::where('target_role', 'admin')
                ->latest('created_at')->limit(6)->get()->map(function ($n) use ($normalizeNotifUrl) {
                    $isChat = $n->type === 'chat';
                    $isReview = $n->type === 'review';
                    $token = 'an:'.$n->id.':'.($n->read_at ? 'r' : 'u');

                    return [
                        'id' => 'an-'.$n->id,
                        'status' => $n->read_at ? 'read' : 'unread',
                        'token' => $token,
                        'title' => $n->title,
                        'desc' => $n->message ?? '',
                        'time_ago' => $n->created_at ? $n->created_at->diffForHumans() : 'baru saja',
                        'icon' => $isChat ? 'lucide:message-circle' : ($isReview ? 'lucide:star' : 'lucide:bell'),
                        'icon_bg' => $isChat ? '#0EA5E9' : ($isReview ? '#F59E0B' : '#6366F1'),
                        'url' => $normalizeNotifUrl($n->url) ?: route('admin.dashboard.index', [], false),
                        'created_at' => $n->created_at ?? now(),
                    ];
                });
        }

        $notifications = $txNotifs->concat($appNotifs)->sortByDesc('created_at')->take(8)->values()->map(function ($n) {
            unset($n['created_at']);

            return $n;
        });

        $notificationSignature = $notifications->map(function ($n) {
            return $n['token'] ?? (($n['id'] ?? '').':'.($n['status'] ?? ''));
        })->implode('|');

        // Backward compatibility for existing Blade references
        $earningsPerMonth = collect($monthlyTelemetry)->map(function ($item, $idx) {
            return (object) ['month' => $idx + 1, 'total' => $item['revenue']];
        });
        $productCountsByCategory = Category::withCount('products')->get();

        $latestTx = Transaction::latest('id')->first();
        $latestTransaction = $latestTx ? [
            'id' => $latestTx->id,
            'order_id' => $latestTx->order_id,
            'customer_name' => $latestTx->customer_name ?? 'Pelanggan',
            'gross_amount' => (int) $latestTx->gross_amount,
            'gross_amount_formatted' => 'Rp '.number_format($latestTx->gross_amount, 0, ',', '.'),
            'transaction_status' => $latestTx->transaction_status ?? 'pending',
            'payment_type' => $latestTx->payment_type ?? 'online',
            'courier' => trim(($latestTx->courier ?? '').' '.($latestTx->courier_service ?? '')),
            'created_at' => $latestTx->created_at ? $latestTx->created_at->diffForHumans() : 'baru saja',
            'url' => route('admin.transactions.show', $latestTx),
        ] : null;
        $totalTransactionsCount = Transaction::count();

        return compact(
            'earningsThisMonth',
            'earningsThisYear',
            'pendingRequests',
            'monthlyTarget',
            'earningsPercentage',
            'weeklyTelemetry',
            'monthlyTelemetry',
            'totalItems',
            'categoryList',
            'activityFeed',
            'notifications',
            'notificationSignature',
            'earningsPerMonth',
            'productCountsByCategory',
            'latestTransaction',
            'totalTransactionsCount'
        );
    }
}
