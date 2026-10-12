<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $orgId = Auth::user()->organization_id;

        $customers = Customer::where('organization_id', $orgId)
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $s = mb_strtolower($request->search);
                $q->whereRaw('LOWER(name) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(phone) LIKE ?', ["%{$s}%"])
                  ->orWhereRaw('LOWER(customer_code) LIKE ?', ["%{$s}%"]);
            }))
            ->when($request->is_active !== null, fn($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')
            ->paginate(50);

        return response()->json($customers);
    }

    public function store(Request $request): JsonResponse
    {
        $orgId = Auth::user()->organization_id;

        $validated = $request->validate([
            'name'                 => 'required|string|max:100',
            'phone'                => "required|string|max:20|unique:customers,phone,NULL,id,organization_id,{$orgId}",
            'email'                => 'nullable|email',
            'gender'               => 'nullable|in:MALE,FEMALE,OTHER',
            'birth_date'           => 'nullable|date',
            'address'              => 'nullable|string',
            'notes'                => 'nullable|string',
            'consent_data_privacy' => 'boolean',
        ]);

        $validated['organization_id'] = $orgId;
        $validated['customer_code']   = $this->generateCustomerCode($orgId);

        $customer = Customer::create($validated);

        return response()->json(['data' => $customer], 201);
    }

    public function show(int $id): JsonResponse
    {
        $customer = Customer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        return response()->json(['data' => $customer]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $orgId    = Auth::user()->organization_id;
        $customer = Customer::where('organization_id', $orgId)->findOrFail($id);

        $validated = $request->validate([
            'name'                 => 'sometimes|string|max:100',
            'phone'                => "sometimes|string|max:20|unique:customers,phone,{$id},id,organization_id,{$orgId}",
            'email'                => 'nullable|email',
            'gender'               => 'nullable|in:MALE,FEMALE,OTHER',
            'birth_date'           => 'nullable|date',
            'address'              => 'nullable|string',
            'notes'                => 'nullable|string',
            'consent_data_privacy' => 'boolean',
            'is_active'            => 'boolean',
        ]);

        $customer->update($validated);

        return response()->json(['data' => $customer->fresh()]);
    }

    public function destroy(int $id): JsonResponse
    {
        $customer = Customer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);
        $customer->delete();

        return response()->json(['message' => 'Pelanggan dihapus.']);
    }

    /**
     * Quick lookup for POS terminal (by phone, name, or code).
     */
    public function search(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string|min:2']);
        $orgId = Auth::user()->organization_id;
        $q     = $request->q;

        $customers = Customer::where('organization_id', $orgId)
            ->where('is_active', true)
            ->where(function ($query) use ($q) {
                $term = mb_strtolower($q);
                $query->whereRaw('LOWER(phone) LIKE ?', ["%{$term}%"])
                      ->orWhereRaw('LOWER(name) LIKE ?', ["%{$term}%"])
                      ->orWhereRaw('LOWER(customer_code) LIKE ?', ["%{$term}%"]);
            })
            ->limit(10)
            ->get(['id', 'customer_code', 'name', 'phone', 'email']);

        return response()->json(['data' => $customers]);
    }

    /**
     * Customer order history.
     */
    public function orders(int $id): JsonResponse
    {
        $customer = Customer::where('organization_id', Auth::user()->organization_id)->findOrFail($id);

        $orders = $customer->orders()
            ->with(['items.product', 'outlet'])
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    private function generateCustomerCode(int $orgId): string
    {
        $prefix = 'CST';
        $count  = Customer::where('organization_id', $orgId)->withTrashed()->count() + 1;
        return $prefix . str_pad($count, 6, '0', STR_PAD_LEFT);
    }
}
