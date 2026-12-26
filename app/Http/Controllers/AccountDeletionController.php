<?php

namespace App\Http\Controllers;

use App\Models\AccountDeletionRequest;
use App\Models\Brands;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountDeletionController extends Controller
{
    public function show()
    {
        $brands = Brands::all();
        $categorys = Category::all();

        $prefillName = '';
        $prefillEmail = '';
        $prefillPhone = '';

        if (Auth::guard('local')->check()) {
            $customer = Auth::guard('local')->user();
            $prefillName = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
            $prefillEmail = $customer->email ?? '';
            $prefillPhone = $customer->phone ?? '';
        }

        return view('stc_products.account_deletion', compact(
            'brands',
            'categorys',
            'prefillName',
            'prefillEmail',
            'prefillPhone'
        ));
    }

    public function submit(Request $request)
    {
        // Honeypot — silently accept bots so they do not learn the form was rejected.
        if (!empty($request->input('website'))) {
            return redirect()->back()->with('success', __('shop.deletion_sent'));
        }

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255|required_without:phone',
            'phone' => 'nullable|string|max:32|required_without:email',
            'note' => 'nullable|string|max:1000',
        ]);

        $ipAddress = $request->ip();
        $email = $validatedData['email'] ?? null;
        $phone = $validatedData['phone'] ?? null;
        $fifteenMinutesAgo = Carbon::now()->subMinutes(15);

        $recentSubmission = AccountDeletionRequest::where('created_at', '>=', $fifteenMinutesAgo)
            ->where(function ($query) use ($email, $phone, $ipAddress) {
                if ($email) {
                    $query->orWhere('email', $email);
                }
                if ($phone) {
                    $query->orWhere('phone', $phone);
                }
                if ($ipAddress) {
                    $query->orWhere('ip_address', $ipAddress);
                }
            })
            ->first();

        if ($recentSubmission) {
            return redirect()->back()->with('error', __('shop.deletion_wait'))->withInput();
        }

        $customerId = Auth::guard('local')->check()
            ? Auth::guard('local')->id()
            : null;

        $deletionRequest = new AccountDeletionRequest();
        $deletionRequest->name = $validatedData['name'];
        $deletionRequest->email = $email;
        $deletionRequest->phone = $phone;
        $deletionRequest->note = $validatedData['note'] ?? null;
        $deletionRequest->customer_id = $customerId;
        $deletionRequest->ip_address = $ipAddress;
        $deletionRequest->status = 'pending';
        $deletionRequest->save();

        return redirect()->back()->with('success', __('shop.deletion_sent'));
    }
}
