<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Outlet;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Shift;
use App\Models\ShiftCashTransaction;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\User;
use App\Models\Warehouse;
use App\Scopes\OutletScope;
use App\Support\RoleScope;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportService
{
    /**
     * Permission minimum per tipe ekspor. Harus sejalan dengan middleware route
     * GET /reports/* agar ekspor tidak pernah lebih luas dari halaman asalnya.
     */
    public const EXPORT_PERMISSIONS = [
        'sales'      => ['report:view_sales'],
        'products'   => ['report:view_sales'],
        'payments'   => ['report:view_financial'],
        'staff'      => ['report:view_sales'],
        'inventory'  => ['inventory:view', 'report:view_financial'],
        'financial'  => ['report:view_financial'],
        'exceptions' => ['report:view_financial'],
    ];

    /** Tipe laporan yang boleh diekspor. */
    public function isExportable(string $type): bool
    {
        return array_key_exists($type, self::EXPORT_PERMISSIONS);
    }

    /** Apakah user berhak mengekspor tipe laporan tersebut (logika OR). */
    public function canExport(User $user, string $type): bool
    {
        foreach (self::EXPORT_PERMISSIONS[$type] ?? [] as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve the allowed outlet IDs based on user permissions and requested filters (BRU-12).
     *
     * Aturan role → outlet didelegasikan ke RoleScope agar tidak ada dua sumber
     * kebenaran yang bisa menyimpang saat role baru ditambahkan.
     */
    public function resolveScope(User $user, array $filters = []): array
    {
        $orgId = $user->organization_id;

        $outletQuery = Outlet::query();
        if ($orgId !== null) {
            $outletQuery->where('organization_id', $orgId);
        }

        // null = org-wide (HQ/Finance/Auditor) atau platform admin.
        $readableOutletIds = $user->isPlatformAdmin() ? null : RoleScope::readableOutletIds($user);

        if ($readableOutletIds === null) {
            // Org-wide: filter dimensi tetap dihormati.
            if (!empty($filters['brand_id'])) {
                $outletQuery->where('brand_id', $filters['brand_id']);
            }
            if (!empty($filters['region_id'])) {
                $outletQuery->where('region_id', $filters['region_id']);
            }
        } else {
            // Brand/region/outlet-scoped: batas sudah ditentukan RoleScope.
            $outletQuery->whereIn('id', $readableOutletIds);
        }

        $allowedOutletIds = $outletQuery->pluck('id')->toArray();

        // Outlet yang diminta harus berada dalam scope; jika tidak, kembalikan
        // daftar kosong (lapis kedua setelah CheckActiveOutlet).
        if (!empty($filters['outlet_id'])) {
            $reqOutletId = (int) $filters['outlet_id'];
            $targetOutletIds = in_array($reqOutletId, $allowedOutletIds, true) ? [$reqOutletId] : [];
        } else {
            $targetOutletIds = $allowedOutletIds;
        }

        return [
            'organization_id' => $orgId,
            'outlet_ids'      => $targetOutletIds,
        ];
    }

    /**
     * Resolve date range from filters.
     */
    public function resolveDateRange(array $filters = []): array
    {
        $startDate = !empty($filters['start_date'])
            ? Carbon::parse($filters['start_date'])->startOfDay()
            : Carbon::now()->startOfMonth();

        $endDate = !empty($filters['end_date'])
            ? Carbon::parse($filters['end_date'])->endOfDay()
            : Carbon::now()->endOfDay();

        return [$startDate, $endDate];
    }

    /**
     * SC-RPT-01/02: HQ & Outlet Dashboard Summary
     */
    public function getDashboardSummary(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);

        $outletIds = $scope['outlet_ids'];

        // Orders metrics
        $ordersQuery = Order::whereIn('orders.outlet_id', $outletIds)
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate]);

        if ($scope['organization_id']) {
            $ordersQuery->where('orders.organization_id', $scope['organization_id']);
        }

        $completedOrdersQuery = (clone $ordersQuery)->where('orders.status', 'COMPLETED');

        $metrics = $completedOrdersQuery->select([
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('COALESCE(SUM(orders.subtotal), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(orders.discount_amount), 0) as total_discount'),
            DB::raw('COALESCE(SUM(orders.tax_amount), 0) as total_tax'),
            DB::raw('COALESCE(SUM(orders.service_charge_amount), 0) as total_service_charge'),
            // Net Sales = omzet bruto - diskon (sebelum pajak & service charge).
            DB::raw('COALESCE(SUM(orders.subtotal - orders.discount_amount), 0) as net_sales'),
            // Total penerimaan yang benar-benar ditagihkan (termasuk pajak, service, pembulatan).
            DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_revenue'),
            DB::raw('COALESCE(AVG(orders.subtotal - orders.discount_amount), 0) as average_order_value'),
        ])->first();

        // HPP, laba kotor, dan margin adalah data finansial (report:view_financial).
        // Pemegang report:view_sales tidak boleh menerimanya sama sekali.
        $canViewFinancial = $user->hasPermission('report:view_financial');

        $cogs = 0.0;
        $grossProfit = null;
        $grossMarginPercent = null;

        if ($canViewFinancial) {
            $grossProfitData = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
                ->whereIn('orders.outlet_id', $outletIds)
                ->where('orders.status', 'COMPLETED')
                ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate])
                ->where('order_items.status', 'ACTIVE')
                ->select([
                    DB::raw('COALESCE(SUM(order_items.total_price), 0) as total_revenue'),
                    DB::raw('COALESCE(SUM(order_items.cost_price * order_items.quantity), 0) as total_cogs'),
                ])->first();

            $cogs = (float) ($grossProfitData->total_cogs ?? 0);
            $revenueFromItems = (float) ($grossProfitData->total_revenue ?? 0);
            $grossProfit = $revenueFromItems - $cogs;
            $grossMarginPercent = $revenueFromItems > 0 ? round(($grossProfit / $revenueFromItems) * 100, 2) : 0;
        }

        // Customer count
        $customerCount = Order::whereIn('outlet_id', $outletIds)
            ->whereBetween(DB::raw('COALESCE(transaction_time, created_at)'), [$startDate, $endDate])
            ->whereNotNull('customer_id')
            ->distinct('customer_id')
            ->count('customer_id');

        // Status operasional per outlet (FR-RPT-02): outlet dalam scope + transaksi terakhir.
        // Sengaja tanpa angka penjualan — rincian performa per outlet sudah ada di Sales Report.
        $lastTransactions = Order::whereIn('outlet_id', $outletIds)
            ->where('status', 'COMPLETED')
            ->select('outlet_id', DB::raw('MAX(COALESCE(transaction_time, created_at)) as last_transaction_at'))
            ->groupBy('outlet_id')
            ->pluck('last_transaction_at', 'outlet_id');

        $outlets = Outlet::whereIn('id', $outletIds)
            ->orderBy('name')
            ->get(['id', 'name', 'status'])
            ->map(function (Outlet $outlet) use ($lastTransactions) {
                $lastAt = $lastTransactions[$outlet->id] ?? null;
                $lastAt = $lastAt ? Carbon::parse($lastAt) : null;

                return [
                    'id'                   => $outlet->id,
                    'name'                 => $outlet->name,
                    'status'               => $outlet->status,
                    'is_active'            => $outlet->status === 'ACTIVE',
                    'last_transaction_at'  => $lastAt?->toIso8601String(),
                    'has_transaction_today' => $lastAt?->isToday() ?? false,
                ];
            })
            ->values()
            ->all();

        // Recent orders (freshness monitor). Samakan basis waktu dengan laporan: transaction_time.
        $latestOrder = Order::whereIn('outlet_id', $outletIds)
            ->orderByRaw('COALESCE(transaction_time, created_at) DESC')
            ->first();
        $lastTransactionAt = $latestOrder
            ? ($latestOrder->transaction_time ?? $latestOrder->created_at)
            : null;

        $lastUpdated = Carbon::now()->toIso8601String();
        $hasTransactionToday = $lastTransactionAt?->isToday() ?? false;
        $isDelayed = false;
        if ($lastTransactionAt) {
            $diffMinutes = Carbon::now()->diffInMinutes($lastTransactionAt);
            // KPI-01: Delay threshold of 5 minutes
            $isDelayed = $diffMinutes > 5 && $hasTransactionToday;
        }

        return [
            'can_view_financial' => $canViewFinancial,
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'metrics' => [
                'total_orders'         => (int) ($metrics->total_orders ?? 0),
                'gross_sales'          => (float) ($metrics->gross_sales ?? 0),
                'total_discount'       => (float) ($metrics->total_discount ?? 0),
                'total_tax'            => (float) ($metrics->total_tax ?? 0),
                'total_service_charge' => (float) ($metrics->total_service_charge ?? 0),
                'net_sales'            => (float) ($metrics->net_sales ?? 0),
                'total_revenue'        => (float) ($metrics->total_revenue ?? 0),
                'average_order_value'  => round((float) ($metrics->average_order_value ?? 0), 2),
                'total_cogs'           => $canViewFinancial ? $cogs : null,
                'gross_profit'         => $grossProfit,
                'gross_margin_percent' => $grossMarginPercent,
                'total_customers'      => $customerCount,
                'active_outlets'       => count($outletIds),
            ],
            'outlets' => $outlets,
            'freshness' => [
                'last_transaction_at'  => $lastTransactionAt?->toIso8601String(),
                'last_updated_at'      => $lastUpdated,
                'has_transaction_today' => $hasTransactionToday,
                'is_delayed'           => $isDelayed,
                'status_label'         => !$hasTransactionToday
                    ? 'Belum ada transaksi hari ini'
                    : ($isDelayed ? 'Data tertunda (> 5 mnt)' : 'Data terbaru'),
            ],
        ];
    }

    /**
     * SC-RPT-03: Sales Report with Daily Trend and Order Types
     */
    public function getSalesReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        $baseQuery = Order::whereIn('orders.outlet_id', $outletIds)
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate]);

        if ($scope['organization_id']) {
            $baseQuery->where('orders.organization_id', $scope['organization_id']);
        }

        // Summary
        $summary = (clone $baseQuery)->where('orders.status', 'COMPLETED')
            ->select([
                DB::raw('COUNT(*) as total_completed_orders'),
                DB::raw('COALESCE(SUM(orders.subtotal), 0) as total_subtotal'),
                DB::raw('COALESCE(SUM(orders.discount_amount), 0) as total_discount'),
                DB::raw('COALESCE(SUM(orders.tax_amount), 0) as total_tax'),
                DB::raw('COALESCE(SUM(orders.service_charge_amount), 0) as total_service_charge'),
                // Net Sales = omzet bruto - diskon (sebelum pajak & service charge).
                DB::raw('COALESCE(SUM(orders.subtotal - orders.discount_amount), 0) as net_sales'),
                // Total penerimaan yang ditagihkan (termasuk pajak, service, pembulatan).
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_revenue'),
                DB::raw('COALESCE(AVG(orders.subtotal - orders.discount_amount), 0) as average_order_value'),
            ])->first();

        // Breakdown by Order Type
        $orderTypeBreakdown = (clone $baseQuery)->where('orders.status', 'COMPLETED')
            ->select([
                'orders.order_type',
                DB::raw('COUNT(*) as count'),
                DB::raw('COALESCE(SUM(orders.subtotal - orders.discount_amount), 0) as net_sales'),
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_amount'),
            ])
            ->groupBy('orders.order_type')
            ->get();

        // Breakdown by Outlet
        $outletBreakdown = (clone $baseQuery)->where('orders.status', 'COMPLETED')
            ->join('outlets', 'orders.outlet_id', '=', 'outlets.id')
            ->select([
                'outlets.id as outlet_id',
                'outlets.name as outlet_name',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(orders.subtotal - orders.discount_amount), 0) as net_sales'),
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_revenue'),
            ])
            ->groupBy('outlets.id', 'outlets.name')
            ->orderByDesc('net_sales')
            ->get();

        $driver = DB::connection()->getDriverName();

        $dateExpr = match ($driver) {
            'pgsql'  => 'CAST(COALESCE(orders.transaction_time, orders.created_at) AS DATE)',
            default  => 'DATE(COALESCE(orders.transaction_time, orders.created_at))',
        };

        // Daily Trend (Group by Date)
        $dailyTrend = (clone $baseQuery)->where('orders.status', 'COMPLETED')
            ->select([
                DB::raw("{$dateExpr} as order_date"),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('COALESCE(SUM(orders.subtotal), 0) as gross_sales'),
                DB::raw('COALESCE(SUM(orders.discount_amount), 0) as discount_amount'),
                DB::raw('COALESCE(SUM(orders.subtotal - orders.discount_amount), 0) as net_sales'),
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_revenue'),
            ])
            ->groupBy(DB::raw($dateExpr))
            ->orderBy(DB::raw($dateExpr), 'ASC')
            ->get();

        // Hourly Sales Trend (for Heatmap / peak hour analysis)
        $hourExpr = match ($driver) {
            'sqlite' => 'CAST(strftime(\'%H\', COALESCE(orders.transaction_time, orders.created_at)) AS INTEGER)',
            'pgsql'  => 'CAST(EXTRACT(HOUR FROM COALESCE(orders.transaction_time, orders.created_at)) AS INTEGER)',
            default  => 'HOUR(COALESCE(orders.transaction_time, orders.created_at))',
        };

        $hourlyTrend = (clone $baseQuery)->where('orders.status', 'COMPLETED')
            ->select([
                DB::raw("{$hourExpr} as hour_of_day"),
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('COALESCE(SUM(orders.total_amount), 0) as total_revenue'),
            ])
            ->groupBy(DB::raw($hourExpr))
            ->orderBy(DB::raw($hourExpr), 'ASC')
            ->get();

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'summary' => [
                'total_orders'         => (int) ($summary->total_completed_orders ?? 0),
                'gross_sales'          => (float) ($summary->total_subtotal ?? 0),
                'total_discount'       => (float) ($summary->total_discount ?? 0),
                'total_tax'            => (float) ($summary->total_tax ?? 0),
                'total_service_charge' => (float) ($summary->total_service_charge ?? 0),
                'net_sales'            => (float) ($summary->net_sales ?? 0),
                'total_revenue'        => (float) ($summary->total_revenue ?? 0),
                'average_order_value'  => round((float) ($summary->average_order_value ?? 0), 2),
            ],
            'order_type_breakdown' => $orderTypeBreakdown,
            'outlet_breakdown'     => $outletBreakdown,
            'daily_trend'          => $dailyTrend,
            'hourly_trend'         => $hourlyTrend,
        ];
    }

    /**
     * SC-RPT-04: Product & Menu Report (Best Sellers, Categories, Profitability)
     */
    public function getProductReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        $categoryId = !empty($filters['category_id']) ? (int) $filters['category_id'] : null;

        // HPP & margin hanya untuk pemegang report:view_financial.
        $canViewFinancial = $user->hasPermission('report:view_financial');

        $itemsQuery = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where('orders.status', 'COMPLETED')
            ->where('order_items.status', 'ACTIVE')
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate]);

        if ($categoryId) {
            $itemsQuery->where('products.category_id', $categoryId);
        }

        // Product Best Sellers & Profitability
        $select = [
            'products.id as product_id',
            'products.name as product_name',
            'products.sku as product_sku',
            'categories.name as category_name',
            DB::raw('SUM(order_items.quantity) as total_quantity_sold'),
            DB::raw('SUM(order_items.total_price) as total_revenue'),
        ];

        if ($canViewFinancial) {
            $select[] = DB::raw('SUM(order_items.cost_price * order_items.quantity) as total_cost');
            $select[] = DB::raw('SUM(order_items.total_price - (order_items.cost_price * order_items.quantity)) as gross_profit');
        }

        $products = (clone $itemsQuery)
            ->select($select)
            ->groupBy('products.id', 'products.name', 'products.sku', 'categories.name')
            ->orderByDesc('total_revenue')
            ->get()
            ->map(function ($item) use ($canViewFinancial) {
                $revenue = (float) $item->total_revenue;

                $row = [
                    'product_id'          => $item->product_id,
                    'product_name'        => $item->product_name,
                    'product_sku'         => $item->product_sku,
                    'category_name'       => $item->category_name ?? 'Tanpa Kategori',
                    'total_quantity_sold' => (int) $item->total_quantity_sold,
                    'total_revenue'       => $revenue,
                ];

                if ($canViewFinancial) {
                    $profit = (float) $item->gross_profit;
                    $row['total_cost']     = (float) $item->total_cost;
                    $row['gross_profit']   = $profit;
                    $row['margin_percent'] = $revenue > 0 ? round(($profit / $revenue) * 100, 2) : 0;
                }

                return $row;
            });

        // Category breakdown
        $categories = (clone $itemsQuery)
            ->select([
                DB::raw("COALESCE(categories.name, 'Tanpa Kategori') as category_name"),
                DB::raw('SUM(order_items.quantity) as total_quantity_sold'),
                DB::raw('SUM(order_items.total_price) as total_revenue'),
            ])
            ->groupBy(DB::raw("COALESCE(categories.name, 'Tanpa Kategori')"))
            ->orderByDesc('total_revenue')
            ->get();

        $totalRevenueAll = $products->sum('total_revenue');
        $totalQuantityAll = $products->sum('total_quantity_sold');

        return [
            'can_view_financial' => $canViewFinancial,
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'summary' => [
                'total_products_sold' => $products->count(),
                'total_quantity'      => $totalQuantityAll,
                'total_revenue'       => $totalRevenueAll,
                'total_gross_profit'  => $canViewFinancial ? $products->sum('gross_profit') : null,
            ],
            'products'   => $products,
            'categories' => $categories,
        ];
    }

    /**
     * SC-RPT-08: Payment & Settlement Report
     */
    public function getPaymentReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        $paymentsQuery = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
            ->join('payment_methods', 'payments.payment_method_id', '=', 'payment_methods.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->whereBetween(DB::raw('COALESCE(payments.paid_at, payments.created_at)'), [$startDate, $endDate]);

        // Breakdown by Payment Method
        $methodsBreakdown = (clone $paymentsQuery)
            ->where('payments.status', 'SUCCESS')
            ->select([
                'payment_methods.id as payment_method_id',
                'payment_methods.name as payment_method_name',
                'payment_methods.code as payment_method_code',
                'payment_methods.is_cash',
                DB::raw('COUNT(payments.id) as transaction_count'),
                DB::raw('COALESCE(SUM(payments.amount_paid), 0) as total_amount_paid'),
                DB::raw('COALESCE(SUM(payments.change_returned), 0) as total_change_returned'),
                DB::raw('COALESCE(SUM(payments.amount_paid - payments.change_returned), 0) as net_amount'),
            ])
            ->groupBy(
                'payment_methods.id',
                'payment_methods.name',
                'payment_methods.code',
                'payment_methods.is_cash'
            )
            ->get();

        $totalNetAmount = $methodsBreakdown->sum('net_amount');

        $methodsWithShare = $methodsBreakdown->map(function ($item) use ($totalNetAmount) {
            $net = (float) $item->net_amount;
            $share = $totalNetAmount > 0 ? round(($net / $totalNetAmount) * 100, 2) : 0;
            return [
                'id'                   => $item->payment_method_id,
                'name'                 => $item->payment_method_name,
                'code'                 => $item->payment_method_code,
                'is_cash'              => (bool) $item->is_cash,
                'transaction_count'    => (int) $item->transaction_count,
                'total_amount_paid'    => (float) $item->total_amount_paid,
                'total_change_returned'=> (float) $item->total_change_returned,
                'net_amount'           => $net,
                'share_percent'        => $share,
            ];
        });

        // Cash vs Cashless
        $totalCash = $methodsWithShare->where('is_cash', true)->sum('net_amount');
        $totalCashless = $methodsWithShare->where('is_cash', false)->sum('net_amount');

        // Refund Summary
        $refundSummary = (clone $paymentsQuery)
            ->where(function ($q) {
                $q->where('payments.status', 'REFUNDED')
                  ->orWhere('payments.refunded_amount', '>', 0);
            })
            ->select([
                DB::raw('COUNT(*) as total_refund_count'),
                DB::raw('COALESCE(SUM(payments.refunded_amount), 0) as total_refunded_amount'),
            ])
            ->first();

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'summary' => [
                'total_net_amount'      => $totalNetAmount,
                'total_cash'            => $totalCash,
                'total_cashless'        => $totalCashless,
                'cash_ratio_percent'    => $totalNetAmount > 0 ? round(($totalCash / $totalNetAmount) * 100, 2) : 0,
                'cashless_ratio_percent'=> $totalNetAmount > 0 ? round(($totalCashless / $totalNetAmount) * 100, 2) : 0,
                'total_refund_count'    => (int) ($refundSummary->total_refund_count ?? 0),
                'total_refunded_amount' => (float) ($refundSummary->total_refunded_amount ?? 0),
            ],
            'methods' => $methodsWithShare,
        ];
    }

    /**
     * SC-RPT-05: Staff & Cashier Operational Report
     */
    public function getStaffReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        // Cashier Sales & Transactions
        $cashiers = Order::join('users', 'orders.cashier_id', '=', 'users.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate])
            ->select([
                'users.id as user_id',
                'users.name as user_name',
                'users.email as user_email',
                DB::raw('COUNT(orders.id) as total_orders'),
                DB::raw("COALESCE(SUM(CASE WHEN orders.status = 'COMPLETED' THEN orders.total_amount ELSE 0 END), 0) as total_sales"),
                DB::raw("COALESCE(SUM(CASE WHEN orders.status = 'COMPLETED' THEN 1 ELSE 0 END), 0) as completed_orders"),
                DB::raw("COALESCE(SUM(CASE WHEN orders.status = 'CANCELLED' THEN 1 ELSE 0 END), 0) as cancelled_orders"),
                DB::raw("COALESCE(SUM(CASE WHEN orders.status = 'REFUNDED' THEN 1 ELSE 0 END), 0) as refunded_orders"),
            ])
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_sales')
            ->get();

        // Cashier Voids Count & Value
        $voidsPerCashier = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where('order_items.status', 'VOIDED')
            ->whereBetween('order_items.created_at', [$startDate, $endDate])
            ->select([
                'orders.cashier_id',
                DB::raw('COUNT(order_items.id) as void_item_count'),
                DB::raw('COALESCE(SUM(order_items.total_price), 0) as total_void_value'),
            ])
            ->groupBy('orders.cashier_id')
            ->get()
            ->keyBy('cashier_id');

        // Nilai void adalah nominal uang (domain audit & exception) → hanya untuk
        // report:view_financial atau pos:void_item (Outlet Manager berwenang
        // membatalkan item di outletnya). Jumlah item tetap dikirim ke semua.
        $canViewVoidValue = $user->hasPermission('report:view_financial')
            || $user->hasPermission('pos:void_item');

        $staffPerformance = $cashiers->map(function ($c) use ($voidsPerCashier, $canViewVoidValue) {
            $voidData = $voidsPerCashier->get($c->user_id);
            $totalSales = (float) $c->total_sales;
            $completed = (int) $c->completed_orders;
            return [
                'user_id'            => $c->user_id,
                'user_name'          => $c->user_name,
                'user_email'         => $c->user_email,
                'total_orders'       => (int) $c->total_orders,
                'completed_orders'   => $completed,
                'cancelled_orders'   => (int) $c->cancelled_orders,
                'refunded_orders'    => (int) $c->refunded_orders,
                'total_sales'        => $totalSales,
                'average_sale_value' => $completed > 0 ? round($totalSales / $completed, 2) : 0,
                'void_item_count'    => (int) ($voidData->void_item_count ?? 0),
                'total_void_value'   => $canViewVoidValue ? (float) ($voidData->total_void_value ?? 0) : null,
            ];
        });

        // Rekonsiliasi kas shift (X/Z report) bukan data laporan penjualan:
        // izinnya dipegang shift:view_summary, sedangkan Finance/Auditor
        // melihatnya lewat report:view_financial. Role laporan penjualan murni
        // (mis. Brand/Area Manager) tidak boleh menerima selisih kas outlet.
        $canViewShiftReconciliation = $user->hasPermission('shift:view_summary')
            || $user->hasPermission('report:view_financial');

        // Shift memakai OutletScope (terminal aktif), sedangkan laporan ini
        // mencakup seluruh outlet dalam scope pengguna. Lepas scope global agar
        // filter outlet eksplisit di bawah yang menentukan batas datanya.
        $shifts = Shift::withoutGlobalScope(OutletScope::class)
            ->join('users', 'shifts.user_id', '=', 'users.id')
            ->join('outlets', 'shifts.outlet_id', '=', 'outlets.id')
            ->whereIn('shifts.outlet_id', $outletIds)
            ->whereBetween('shifts.opened_at', [$startDate, $endDate])
            ->select([
                'shifts.id as shift_id',
                'outlets.name as outlet_name',
                'users.name as cashier_name',
                'shifts.opened_at',
                'shifts.closed_at',
                'shifts.starting_cash',
                'shifts.expected_ending_cash',
                'shifts.actual_ending_cash',
                'shifts.difference_amount',
                'shifts.difference_reason',
                'shifts.status',
            ])
            ->orderByDesc('shifts.opened_at')
            ->get();

        $shiftsWithDifference = $canViewShiftReconciliation
            ? $shifts->where('difference_amount', '!=', 0)->count()
            : null;
        $totalDifferenceAmount = $canViewShiftReconciliation
            ? (float) $shifts->sum('difference_amount')
            : null;

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'can_view_shift_reconciliation' => $canViewShiftReconciliation,
            'summary' => [
                'total_cashiers'           => $staffPerformance->count(),
                'total_shifts'             => $shifts->count(),
                'shifts_with_discrepancy'  => $shiftsWithDifference,
                'total_difference_amount'  => $totalDifferenceAmount,
            ],
            'staff_performance' => $staffPerformance,
            'recent_shifts'     => $canViewShiftReconciliation ? $shifts->take(15) : [],
        ];
    }

    /**
     * SC-RPT-06: Inventory Valuation & Stock Opname Discrepancy Report
     */
    public function getInventoryReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        $outletIds = $scope['outlet_ids'];

        // Find warehouses for scoped outlets
        $warehouses = Warehouse::whereIn('outlet_id', $outletIds)
            ->where('is_active', true)
            ->get();

        $warehouseIds = $warehouses->pluck('id')->toArray();

        // Current Stock Valuation
        $stockValuation = Stock::join('warehouses', 'stocks.warehouse_id', '=', 'warehouses.id')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->whereIn('stocks.warehouse_id', $warehouseIds)
            ->select([
                'warehouses.id as warehouse_id',
                'warehouses.name as warehouse_name',
                DB::raw('COUNT(DISTINCT stocks.product_id) as total_sku'),
                DB::raw('COALESCE(SUM(stocks.quantity), 0) as total_units'),
                DB::raw('COALESCE(SUM(stocks.quantity * products.base_cost), 0) as total_asset_value'),
                DB::raw('COALESCE(SUM(CASE WHEN stocks.quantity <= stocks.min_stock_alert THEN 1 ELSE 0 END), 0) as low_stock_items'),
            ])
            ->groupBy('warehouses.id', 'warehouses.name')
            ->get();

        // Opname Variance (KPI-04: Selisih sistem vs fisik)
        [$startDate, $endDate] = $this->resolveDateRange($filters);

        $opnames = StockOpname::join('warehouses', 'stock_opnames.warehouse_id', '=', 'warehouses.id')
            ->whereIn('stock_opnames.warehouse_id', $warehouseIds)
            ->whereBetween('stock_opnames.scheduled_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->select([
                'stock_opnames.id',
                'stock_opnames.opname_number',
                'warehouses.name as warehouse_name',
                'stock_opnames.scheduled_date',
                'stock_opnames.status',
            ])
            ->with(['items' => function ($q) {
                $q->join('products', 'stock_opname_items.product_id', '=', 'products.id')
                  ->select([
                      'stock_opname_items.*',
                      'products.name as product_name',
                      'products.base_cost',
                  ]);
            }])
            ->orderByDesc('stock_opnames.scheduled_date')
            ->get();

        $totalSystemUnits = 0;
        $totalDifferenceUnits = 0;
        $totalVarianceValue = 0;

        foreach ($opnames as $opname) {
            foreach ($opname->items as $item) {
                $sys = (float) $item->system_quantity;
                $diff = (float) $item->difference_quantity;
                $cost = (float) $item->base_cost;
                $totalSystemUnits += $sys;
                $totalDifferenceUnits += abs($diff);
                $totalVarianceValue += abs($diff) * $cost;
            }
        }

        // KPI-04: Variance rate = |difference| / system_units * 100
        $varianceRate = $totalSystemUnits > 0 ? round(($totalDifferenceUnits / $totalSystemUnits) * 100, 2) : 0;
        $kpiTargetMet = $varianceRate <= 1.5; // BRD KPI-04 target: <= 1.5%

        return [
            'summary' => [
                'total_warehouses'       => $warehouses->count(),
                'total_asset_value'      => (float) $stockValuation->sum('total_asset_value'),
                'total_low_stock_alerts' => (int) $stockValuation->sum('low_stock_items'),
                'opname_variance_rate'   => $varianceRate,
                'kpi_04_target_met'      => $kpiTargetMet,
                'total_variance_value'   => $totalVarianceValue,
            ],
            'warehouse_valuation' => $stockValuation,
            'recent_opnames'      => $opnames->take(10),
        ];
    }

    /**
     * SC-RPT-09: Financial Operational Report (HPP, Margin, PB1, Service Charge)
     */
    public function getFinancialReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        // Order Financials
        $orders = Order::whereIn('orders.outlet_id', $outletIds)
            ->where('orders.status', 'COMPLETED')
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate]);

        if ($scope['organization_id']) {
            $orders->where('orders.organization_id', $scope['organization_id']);
        }

        $financials = $orders->select([
            DB::raw('COUNT(*) as total_orders'),
            DB::raw('COALESCE(SUM(subtotal), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(discount_amount), 0) as total_discount'),
            // Definisi kanonik Net Sales: omzet bruto - diskon (sebelum pajak & service).
            DB::raw('COALESCE(SUM(subtotal - discount_amount), 0) as net_sales'),
            DB::raw('COALESCE(SUM(tax_amount), 0) as total_tax'),
            DB::raw('COALESCE(SUM(service_charge_amount), 0) as total_service_charge'),
            DB::raw('COALESCE(SUM(rounding_amount), 0) as total_rounding'),
            DB::raw('COALESCE(SUM(total_amount), 0) as total_revenue'),
        ])->first();

        // HPP / COGS calculation
        $cogsData = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where('orders.status', 'COMPLETED')
            ->where('order_items.status', 'ACTIVE')
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate])
            ->select([
                DB::raw('COALESCE(SUM(order_items.cost_price * order_items.quantity), 0) as total_cogs'),
            ])->first();

        $netSales = (float) ($financials->net_sales ?? 0);
        $totalCogs = (float) ($cogsData->total_cogs ?? 0);
        $grossProfit = $netSales - $totalCogs;
        $grossMarginPercent = $netSales > 0 ? round(($grossProfit / $netSales) * 100, 2) : 0;

        // Operational Shift Cash In / Cash Out
        $shiftCashOps = ShiftCashTransaction::join('shifts', 'shift_cash_transactions.shift_id', '=', 'shifts.id')
            ->whereIn('shifts.outlet_id', $outletIds)
            ->whereBetween('shift_cash_transactions.created_at', [$startDate, $endDate])
            ->select([
                'shift_cash_transactions.type',
                DB::raw('COALESCE(SUM(shift_cash_transactions.amount), 0) as total_amount'),
            ])
            ->groupBy('shift_cash_transactions.type')
            ->pluck('total_amount', 'type');

        $cashIn = (float) ($shiftCashOps['CASH_IN'] ?? 0);
        $cashOut = (float) ($shiftCashOps['CASH_OUT'] ?? 0);

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'financial_summary' => [
                'gross_sales'          => (float) ($financials->gross_sales ?? 0),
                'total_discount'       => (float) ($financials->total_discount ?? 0),
                'net_sales'            => $netSales,
                'total_cogs'           => $totalCogs,
                'gross_profit'         => $grossProfit,
                'gross_margin_percent' => $grossMarginPercent,
                'total_tax'            => (float) ($financials->total_tax ?? 0),
                'total_service_charge' => (float) ($financials->total_service_charge ?? 0),
                'total_rounding'       => (float) ($financials->total_rounding ?? 0),
                'total_revenue'        => (float) ($financials->total_revenue ?? 0),
                'shift_cash_in'        => $cashIn,
                'shift_cash_out'       => $cashOut,
                'net_shift_cash_flow'  => $cashIn - $cashOut,
            ],
        ];
    }

    /**
     * SC-RPT-10: Audit & Exception Report (Void, Refund, Approvals, Shift Differences)
     */
    public function getExceptionReport(User $user, array $filters = []): array
    {
        $scope = $this->resolveScope($user, $filters);
        [$startDate, $endDate] = $this->resolveDateRange($filters);
        $outletIds = $scope['outlet_ids'];

        // 1. Void Items
        $voidItems = OrderItem::join('orders', 'order_items.order_id', '=', 'orders.id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->leftJoin('users as void_users', 'order_items.void_by', '=', 'void_users.id')
            ->leftJoin('users as cashiers', 'orders.cashier_id', '=', 'cashiers.id')
            ->join('outlets', 'orders.outlet_id', '=', 'outlets.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where('order_items.status', 'VOIDED')
            ->whereBetween('order_items.created_at', [$startDate, $endDate])
            ->select([
                'order_items.id',
                'orders.order_number',
                'outlets.name as outlet_name',
                'products.name as product_name',
                'order_items.quantity',
                'order_items.unit_price',
                'order_items.total_price',
                'order_items.void_reason',
                'void_users.name as voided_by_user',
                'cashiers.name as cashier_name',
                'order_items.created_at as voided_at',
            ])
            ->orderByDesc('order_items.created_at')
            ->get();

        // 2. Void / Cancelled Orders
        $cancelledOrders = Order::join('outlets', 'orders.outlet_id', '=', 'outlets.id')
            ->leftJoin('users as cashiers', 'orders.cashier_id', '=', 'cashiers.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where('orders.status', 'CANCELLED')
            ->whereBetween(DB::raw('COALESCE(orders.transaction_time, orders.created_at)'), [$startDate, $endDate])
            ->select([
                'orders.id',
                'orders.order_number',
                'outlets.name as outlet_name',
                'cashiers.name as cashier_name',
                'orders.total_amount',
                'orders.notes as cancel_reason',
                'orders.created_at as cancelled_at',
            ])
            ->orderByDesc('orders.created_at')
            ->get();

        // 3. Refunded Payments
        $refundedPayments = Payment::join('orders', 'payments.order_id', '=', 'orders.id')
            ->join('payment_methods', 'payments.payment_method_id', '=', 'payment_methods.id')
            ->join('outlets', 'orders.outlet_id', '=', 'outlets.id')
            ->leftJoin('users as refund_users', 'payments.refunded_by', '=', 'refund_users.id')
            ->whereIn('orders.outlet_id', $outletIds)
            ->where(function ($q) {
                $q->where('payments.status', 'REFUNDED')
                  ->orWhere('payments.refunded_amount', '>', 0);
            })
            ->whereBetween(DB::raw('COALESCE(payments.refunded_at, payments.created_at)'), [$startDate, $endDate])
            ->select([
                'payments.id',
                'orders.order_number',
                'outlets.name as outlet_name',
                'payment_methods.name as payment_method',
                'payments.amount_paid',
                'payments.refunded_amount',
                'payments.refund_reason',
                'refund_users.name as refunded_by_user',
                'payments.refunded_at',
            ])
            ->orderByDesc('payments.refunded_at')
            ->get();

        // 4. Shift Cash Discrepancies
        // Sama seperti staff report: lepas OutletScope agar selisih kas dari
        // seluruh outlet dalam scope ikut terhitung, bukan hanya terminal aktif.
        $shiftDiscrepancies = Shift::withoutGlobalScope(OutletScope::class)
            ->join('outlets', 'shifts.outlet_id', '=', 'outlets.id')
            ->join('users', 'shifts.user_id', '=', 'users.id')
            ->whereIn('shifts.outlet_id', $outletIds)
            ->where('shifts.status', 'CLOSED')
            ->where('shifts.difference_amount', '!=', 0)
            ->whereBetween('shifts.opened_at', [$startDate, $endDate])
            ->select([
                'shifts.id',
                'outlets.name as outlet_name',
                'users.name as cashier_name',
                'shifts.opened_at',
                'shifts.closed_at',
                'shifts.expected_ending_cash',
                'shifts.actual_ending_cash',
                'shifts.difference_amount',
                'shifts.difference_reason',
            ])
            ->orderByDesc('shifts.closed_at')
            ->get();

        // 5. Supervisor Approval Requests (KPI-05, BRU-08)
        $approvalRequests = ApprovalRequest::join('outlets', 'approval_requests.outlet_id', '=', 'outlets.id')
            ->leftJoin('users as requesters', 'approval_requests.requested_by', '=', 'requesters.id')
            ->leftJoin('users as approvers', 'approval_requests.approved_by', '=', 'approvers.id')
            ->whereIn('approval_requests.outlet_id', $outletIds)
            ->whereBetween('approval_requests.created_at', [$startDate, $endDate])
            ->select([
                'approval_requests.id',
                'outlets.name as outlet_name',
                'approval_requests.action_type',
                'approval_requests.status',
                'approval_requests.reason',
                'approval_requests.rejected_reason',
                'requesters.name as requested_by_user',
                'approvers.name as approved_by_user',
                'approval_requests.created_at',
            ])
            ->orderByDesc('approval_requests.created_at')
            ->get();

        return [
            'period' => [
                'start_date' => $startDate->toDateString(),
                'end_date'   => $endDate->toDateString(),
            ],
            'summary' => [
                'total_void_items'          => $voidItems->count(),
                'total_void_value'          => (float) $voidItems->sum('total_price'),
                'total_cancelled_orders'    => $cancelledOrders->count(),
                'total_refund_transactions' => $refundedPayments->count(),
                'total_refund_amount'       => (float) $refundedPayments->sum('refunded_amount'),
                'shifts_with_discrepancy'   => $shiftDiscrepancies->count(),
                'total_approvals_requested' => $approvalRequests->count(),
            ],
            'void_items'          => $voidItems,
            'cancelled_orders'    => $cancelledOrders,
            'refunded_payments'   => $refundedPayments,
            'shift_discrepancies' => $shiftDiscrepancies,
            'approval_requests'   => $approvalRequests,
        ];
    }

    /**
     * SC-RPT-14: Export CSV Stream
     */
    public function exportCsv(User $user, string $type, array $filters = []): StreamedResponse
    {
        $filename = "laporan_{$type}_" . Carbon::now()->format('Ymd_His') . ".csv";
        $headers = [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Cache-Control'       => 'must-revalidate, post-check=0, pre-check=0',
            'Expires'             => '0',
        ];

        return response()->stream(function () use ($user, $type, $filters) {
            $handle = fopen('php://output', 'w');
            // Write UTF-8 BOM for Excel compatibility
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            switch ($type) {
                case 'sales':
                    $data = $this->getSalesReport($user, $filters);
                    fputcsv($handle, ['Tanggal', 'Jumlah Transaksi', 'Omzet Bruto (Rp)', 'Diskon (Rp)', 'Omzet Bersih (Rp)']);
                    foreach ($data['daily_trend'] as $row) {
                        fputcsv($handle, [
                            $row->order_date,
                            $row->total_orders,
                            number_format($row->gross_sales, 2, '.', ''),
                            number_format($row->discount_amount, 2, '.', ''),
                            number_format($row->net_sales, 2, '.', ''),
                        ]);
                    }
                    break;

                case 'products':
                    $data = $this->getProductReport($user, $filters);
                    // HPP & margin adalah data finansial (report:view_financial).
                    // Pemegang report:view_sales hanya menerima performa penjualan.
                    $canViewFinancial = $user->hasPermission('report:view_financial');
                    $header = ['SKU', 'Nama Produk', 'Kategori', 'Qty Terjual', 'Total Omzet (Rp)'];
                    if ($canViewFinancial) {
                        $header = array_merge($header, ['Total HPP (Rp)', 'Laba Kotor (Rp)', 'Margin (%)']);
                    }
                    fputcsv($handle, $header);
                    foreach ($data['products'] as $p) {
                        $row = [
                            $p['product_sku'],
                            $p['product_name'],
                            $p['category_name'],
                            $p['total_quantity_sold'],
                            number_format($p['total_revenue'], 2, '.', ''),
                        ];
                        if ($canViewFinancial) {
                            $row = array_merge($row, [
                                number_format($p['total_cost'], 2, '.', ''),
                                number_format($p['gross_profit'], 2, '.', ''),
                                $p['margin_percent'] . '%',
                            ]);
                        }
                        fputcsv($handle, $row);
                    }
                    break;

                case 'payments':
                    $data = $this->getPaymentReport($user, $filters);
                    fputcsv($handle, ['Metode Pembayaran', 'Kode', 'Tipe', 'Jumlah Transaksi', 'Total Bayar (Rp)', 'Kembalian (Rp)', 'Penerimaan Bersih (Rp)', 'Pangsa (%)']);
                    foreach ($data['methods'] as $m) {
                        fputcsv($handle, [
                            $m['name'],
                            $m['code'],
                            $m['is_cash'] ? 'Tunai' : 'Non-Tunai',
                            $m['transaction_count'],
                            number_format($m['total_amount_paid'], 2, '.', ''),
                            number_format($m['total_change_returned'], 2, '.', ''),
                            number_format($m['net_amount'], 2, '.', ''),
                            $m['share_percent'] . '%',
                        ]);
                    }
                    break;

                case 'staff':
                    $data = $this->getStaffReport($user, $filters);
                    // Nilai void adalah data finansial → jangan ikut terekspor
                    // tanpa report:view_financial atau pos:void_item.
                    $canViewVoidValue = $user->hasPermission('report:view_financial')
                        || $user->hasPermission('pos:void_item');
                    $header = ['Nama Kasir / Staf', 'Email', 'Total Pesanan', 'Pesanan Selesai', 'Pesanan Batal', 'Pesanan Refund', 'Total Penjualan (Rp)', 'Rata-rata Nilai (Rp)', 'Jumlah Void'];
                    if ($canViewVoidValue) {
                        $header[] = 'Total Nilai Void (Rp)';
                    }
                    fputcsv($handle, $header);
                    foreach ($data['staff_performance'] as $s) {
                        $row = [
                            $s['user_name'],
                            $s['user_email'],
                            $s['total_orders'],
                            $s['completed_orders'],
                            $s['cancelled_orders'],
                            $s['refunded_orders'],
                            number_format($s['total_sales'], 2, '.', ''),
                            number_format($s['average_sale_value'], 2, '.', ''),
                            $s['void_item_count'],
                        ];
                        if ($canViewVoidValue) {
                            $row[] = number_format($s['total_void_value'], 2, '.', '');
                        }
                        fputcsv($handle, $row);
                    }
                    break;

                case 'inventory':
                    $data = $this->getInventoryReport($user, $filters);
                    fputcsv($handle, ['Nama Gudang/Outlet', 'Total SKU', 'Total Unit Fisik', 'Total Nilai Aset (Rp)', 'Item Stok Menipis']);
                    foreach ($data['warehouse_valuation'] as $w) {
                        fputcsv($handle, [
                            $w->warehouse_name,
                            $w->total_sku,
                            $w->total_units,
                            number_format($w->total_asset_value, 2, '.', ''),
                            $w->low_stock_items,
                        ]);
                    }
                    break;

                case 'financial':
                    $data = $this->getFinancialReport($user, $filters);
                    fputcsv($handle, ['Komponen Finansial', 'Nilai (Rp)']);
                    $fin = $data['financial_summary'];
                    fputcsv($handle, ['Omzet Bruto', number_format($fin['gross_sales'], 2, '.', '')]);
                    fputcsv($handle, ['Total Diskon', number_format($fin['total_discount'], 2, '.', '')]);
                    fputcsv($handle, ['Penjualan Bersih (Net Sales)', number_format($fin['net_sales'], 2, '.', '')]);
                    fputcsv($handle, ['Total HPP (COGS)', number_format($fin['total_cogs'], 2, '.', '')]);
                    fputcsv($handle, ['Laba Kotor (Gross Profit)', number_format($fin['gross_profit'], 2, '.', '')]);
                    fputcsv($handle, ['Margin Laba Kotor', $fin['gross_margin_percent'] . '%']);
                    fputcsv($handle, ['Total Pajak (PB1)', number_format($fin['total_tax'], 2, '.', '')]);
                    fputcsv($handle, ['Total Service Charge', number_format($fin['total_service_charge'], 2, '.', '')]);
                    fputcsv($handle, ['Total Penerimaan Kas/Pendapatan', number_format($fin['total_revenue'], 2, '.', '')]);
                    fputcsv($handle, ['Kas Masuk Shift Operasional', number_format($fin['shift_cash_in'], 2, '.', '')]);
                    fputcsv($handle, ['Kas Keluar Shift Operasional', number_format($fin['shift_cash_out'], 2, '.', '')]);
                    fputcsv($handle, ['Arus Kas Bersih Shift', number_format($fin['net_shift_cash_flow'], 2, '.', '')]);
                    break;

                case 'exceptions':
                    $data = $this->getExceptionReport($user, $filters);
                    fputcsv($handle, ['Tipe Anomali', 'No Order / Referensi', 'Outlet', 'Item / Alasan', 'Nominal (Rp)', 'Kasir / Pemohon', 'Supervisor / Penyetuju', 'Waktu']);
                    foreach ($data['void_items'] as $v) {
                        fputcsv($handle, ['Void Item', $v->order_number, $v->outlet_name, "{$v->product_name} ({$v->quantity}x) - {$v->void_reason}", number_format($v->total_price, 2, '.', ''), $v->cashier_name, $v->voided_by_user, $v->voided_at]);
                    }
                    foreach ($data['cancelled_orders'] as $c) {
                        fputcsv($handle, ['Batal Order', $c->order_number, $c->outlet_name, $c->cancel_reason ?: 'Dibatalkan', number_format($c->total_amount, 2, '.', ''), $c->cashier_name, '-', $c->cancelled_at]);
                    }
                    foreach ($data['refunded_payments'] as $r) {
                        fputcsv($handle, ['Refund', $r->order_number, $r->outlet_name, "{$r->payment_method} - {$r->refund_reason}", number_format($r->refunded_amount, 2, '.', ''), '-', $r->refunded_by_user, $r->refunded_at]);
                    }
                    foreach ($data['shift_discrepancies'] as $sd) {
                        fputcsv($handle, ['Selisih Kas Shift', "Shift #{$sd->id}", $sd->outlet_name, $sd->difference_reason ?: 'Selisih cash closing', number_format($sd->difference_amount, 2, '.', ''), $sd->cashier_name, '-', $sd->closed_at]);
                    }
                    break;
            }

            fclose($handle);
        }, 200, $headers);
    }
}
