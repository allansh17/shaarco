<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobilePushToken;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class MobilePushController extends Controller
{
    /**
     * Register or refresh a device FCM token for the ShaarCo mobile app.
     *
     * Used by:
     * - POST /api/mobile/push/register (API / native, CSRF-exempt by group)
     * - POST /mobile/push/register (WebView with session cookies, CSRF-exempt)
     *
     * When a storefront customer is logged in (local / local-api guard),
     * user_id is set to that customer's id. If no customer session is present,
     * an existing user_id is left untouched unless clear_user=true is passed.
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string|max:255',
            'platform' => 'nullable|string|in:android,ios',
            'lang' => 'nullable|string|max:10',
            'app_version' => 'nullable|string|max:32',
            'clear_user' => 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $token = trim((string) $request->input('token'));
        $platform = strtolower(trim((string) $request->input('platform', 'android')));
        if ($platform === '') {
            $platform = 'android';
        }

        $lang = $request->filled('lang') ? trim((string) $request->input('lang')) : null;
        $appVersion = $request->filled('app_version') ? trim((string) $request->input('app_version')) : null;

        $attributes = [
            'platform' => $platform,
            'lang' => $lang !== '' ? $lang : null,
            'app_version' => $appVersion !== '' ? $appVersion : null,
            'last_seen_at' => Carbon::now(),
        ];

        $clearUser = $this->wantsClearUser($request);
        $customerId = $this->resolveLoggedInCustomerId();

        if ($clearUser) {
            $attributes['user_id'] = null;
        } elseif ($customerId !== null) {
            $attributes['user_id'] = $customerId;
        }
        // else: leave user_id out of the update so existing links are preserved;
        // a brand-new guest token gets null via the nullable column default.

        MobilePushToken::updateOrCreate(
            ['token' => $token],
            $attributes
        );

        return response()->json(['ok' => true]);
    }

    /**
     * Unlink the current (or given) device token from a logged-in customer.
     *
     * POST /mobile/push/unlink
     * Useful on logout so future guest browsing does not keep the old type.
     */
    public function unlink(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $token = $request->filled('token') ? trim((string) $request->input('token')) : null;
        $customerId = $this->resolveLoggedInCustomerId();

        if ($token !== null && $token !== '') {
            MobilePushToken::where('token', $token)->update(['user_id' => null]);
        } elseif ($customerId !== null) {
            MobilePushToken::where('user_id', $customerId)->update(['user_id' => null]);
        } else {
            return response()->json([
                'ok' => false,
                'errors' => ['token' => ['Provide a token or call while logged in.']],
            ], 422);
        }

        return response()->json(['ok' => true]);
    }

    /**
     * Storefront customers authenticate on the `local` (session) / `local-api` guards.
     * Default auth()->id() is the admin/staff web guard and must NOT be used here.
     */
    protected function resolveLoggedInCustomerId(): ?int
    {
        try {
            if (Auth::guard('local')->check()) {
                return (int) Auth::guard('local')->id();
            }
        } catch (\Throwable $e) {
            // Session guard should not throw; keep register resilient.
        }

        // Only touch Passport (local-api) when a bearer token is present.
        // Calling check() without keys throws LogicException in tests / misconfigured envs.
        $bearer = request() ? request()->bearerToken() : null;
        if (is_string($bearer) && $bearer !== '') {
            try {
                if (Auth::guard('local-api')->check()) {
                    return (int) Auth::guard('local-api')->id();
                }
            } catch (\Throwable $e) {
                // Missing oauth-private.key etc. — treat as logged-out for push linking.
            }
        }

        return null;
    }

    /**
     * @return bool
     */
    protected function wantsClearUser(Request $request): bool
    {
        if (!$request->has('clear_user')) {
            return false;
        }

        $value = $request->input('clear_user');

        if (is_bool($value)) {
            return $value;
        }

        $normalized = strtolower(trim((string) $value));

        return in_array($normalized, ['1', 'true', 'yes', 'on'], true);
    }
}
