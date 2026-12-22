<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MobilePushToken;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MobilePushController extends Controller
{
    /**
     * Register or refresh a device FCM token for the ShaarCo mobile app.
     *
     * POST /api/mobile/push/register
     */
    public function register(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required|string|max:255',
            'platform' => 'nullable|string|in:android,ios',
            'lang' => 'nullable|string|max:10',
            'app_version' => 'nullable|string|max:32',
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

        MobilePushToken::updateOrCreate(
            ['token' => $token],
            [
                'platform' => $platform,
                'lang' => $lang !== '' ? $lang : null,
                'app_version' => $appVersion !== '' ? $appVersion : null,
                'last_seen_at' => Carbon::now(),
            ]
        );

        return response()->json(['ok' => true]);
    }
}
