<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\StaffOrderAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class StaffOrderAccessController extends Controller
{
    /**
     * Dedicated admin page to grant / revoke Staff Orders Access.
     */
    public function index(Request $request)
    {
        $_SERVER['REQUEST_URI'] = '/admin/staff-order-access';

        $search = trim((string) $request->input('q', ''));

        $grantedIds = Schema::hasTable('staff_order_access')
            ? StaffOrderAccess::query()->pluck('customer_id')->map(function ($id) {
                return (int) $id;
            })->all()
            : [];

        $grantedCustomers = collect();
        if (!empty($grantedIds)) {
            $grantedCustomers = Customer::query()
                ->whereIn('id', $grantedIds)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();
        }

        $searchResults = collect();
        if ($search !== '') {
            $terms = preg_split('/\s+/', $search) ?: [];
            $query = Customer::query();
            $query->where(function ($q) use ($terms, $search) {
                $q->where('email', 'LIKE', '%' . $search . '%')
                    ->orWhere('phone', 'LIKE', '%' . $search . '%');
                foreach ($terms as $term) {
                    if ($term === '') {
                        continue;
                    }
                    $q->orWhere('first_name', 'LIKE', '%' . $term . '%')
                        ->orWhere('last_name', 'LIKE', '%' . $term . '%');
                }
            });
            $searchResults = $query->orderByDesc('id')->limit(40)->get();
        }

        return view('Admin.staff_order_access.index', [
            'grantedCustomers' => $grantedCustomers,
            'grantedIds' => $grantedIds,
            'searchResults' => $searchResults,
            'search' => $search,
        ]);
    }

    /**
     * Grant or revoke staff_order_access for a customer (AJAX or form POST).
     */
    public function toggle(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer|min:1',
            'enabled' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'code' => 422,
                'msg' => 'Customer id and enabled flag are required.',
            ], 422);
        }

        if (!Schema::hasTable('staff_order_access')) {
            return response()->json([
                'code' => 503,
                'msg' => 'staff_order_access table is missing. Run migrations first.',
            ], 503);
        }

        $customerId = (int) $request->input('customer_id');
        $customer = Customer::find($customerId);
        if (!$customer) {
            return response()->json([
                'code' => 404,
                'msg' => 'Customer not found.',
            ], 404);
        }

        $enabled = filter_var($request->input('enabled'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($enabled === null) {
            $raw = (string) $request->input('enabled');
            $enabled = in_array($raw, ['1', 'true', 'on', 'yes'], true);
        }

        if ($enabled) {
            StaffOrderAccess::query()->firstOrCreate(['customer_id' => $customerId]);
            $msg = 'Staff Orders Access granted.';
        } else {
            StaffOrderAccess::query()->where('customer_id', $customerId)->delete();
            $msg = 'Staff Orders Access revoked.';
        }

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'code' => 200,
                'msg' => $msg,
                'enabled' => $enabled,
                'customer_id' => $customerId,
            ]);
        }

        return redirect()
            ->to('/admin/staff-order-access')
            ->with('success', $msg);
    }
}
