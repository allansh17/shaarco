<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MobilePushLog;
use App\Models\MobilePushToken;
use App\Services\FirebasePushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class PushNotificationController extends Controller
{
    /** @var FirebasePushService */
    protected $firebase;

    public function __construct(FirebasePushService $firebase)
    {
        $this->firebase = $firebase;
    }

    /**
     * Admin Push Notifications page.
     *
     * GET /admin/push-notifications
     */
    public function index()
    {
        $status = $this->firebase->connectionStatus();
        $deviceCount = MobilePushToken::query()->count();
        $recentLogs = MobilePushLog::query()
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('Admin.push_notifications.index', compact('status', 'deviceCount', 'recentLogs'));
    }

    /**
     * Send a notification to the all_users FCM topic and log the result.
     *
     * POST /admin/push-notifications/send
     */
    public function send(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:100',
            'body' => 'required|string|max:500',
            'target_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->to('/admin/push-notifications')
                ->withErrors($validator)
                ->withInput();
        }

        $title = trim((string) $request->input('title'));
        $body = trim((string) $request->input('body'));
        $targetUrl = $request->filled('target_url') ? trim((string) $request->input('target_url')) : null;
        $imageUrl = $request->filled('image_url') ? trim((string) $request->input('image_url')) : null;

        $result = $this->firebase->sendToTopic([
            'title' => $title,
            'body' => $body,
            'target_url' => $targetUrl,
            'image_url' => $imageUrl,
            'topic' => FirebasePushService::DEFAULT_TOPIC,
        ]);

        MobilePushLog::create([
            'title' => $title,
            'body' => $body,
            'target_url' => $targetUrl !== '' ? $targetUrl : null,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'audience' => FirebasePushService::DEFAULT_TOPIC,
            'sent_by' => Auth::id(),
            'status' => $result['status'],
            'response_summary' => $result['summary'],
        ]);

        if (!empty($result['ok'])) {
            return redirect()
                ->to('/admin/push-notifications')
                ->with('success', $result['summary']);
        }

        return redirect()
            ->to('/admin/push-notifications')
            ->with('error', $result['summary'])
            ->withInput();
    }
}
