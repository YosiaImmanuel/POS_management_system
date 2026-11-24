<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private ReportService $reportService
    ) {}

    /**
     * GET /api/v1/reports/dashboard-summary
     */
    public function dashboardSummary(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getDashboardSummary($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/sales
     */
    public function sales(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getSalesReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/products
     */
    public function products(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id', 'category_id']);
        $data = $this->reportService->getProductReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/payments
     */
    public function payments(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getPaymentReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/staff
     */
    public function staff(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getStaffReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/inventory
     */
    public function inventory(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getInventoryReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/financial
     */
    public function financial(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getFinancialReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/exceptions
     */
    public function exceptions(Request $request): JsonResponse
    {
        $user = Auth::user();
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id']);
        $data = $this->reportService->getExceptionReport($user, $filters);

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    /**
     * GET /api/v1/reports/export
     *
     * Permission dicek per tipe laporan sebelum stream dibuat, supaya pemegang
     * report:export tanpa report:view_financial tidak bisa mengunduh HPP/margin
     * lewat ?type=financial atau ?type=products.
     */
    public function export(Request $request): JsonResponse|StreamedResponse
    {
        $user = Auth::user();
        $type = (string) $request->query('type', 'sales');
        $filters = $request->only(['start_date', 'end_date', 'outlet_id', 'brand_id', 'region_id', 'category_id']);

        if (! $this->reportService->isExportable($type)) {
            return response()->json([
                'success'    => false,
                'message'    => 'Tipe laporan tidak dikenal.',
                'error_code' => 'INVALID_REPORT_TYPE',
            ], 422);
        }

        if (! $this->reportService->canExport($user, $type)) {
            return response()->json([
                'success'    => false,
                'message'    => 'Anda tidak memiliki hak akses untuk mengekspor laporan ini.',
                'error_code' => 'FORBIDDEN',
            ], 403);
        }

        return $this->reportService->exportCsv($user, $type, $filters);
    }
}
