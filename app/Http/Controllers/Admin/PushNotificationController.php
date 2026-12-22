<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MobilePushLog;
use App\Models\MobilePushToken;
use App\Services\FirebasePushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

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
        $audienceCounts = $this->firebase->audienceDeviceCounts();
        $customerTypes = FirebasePushService::CUSTOMER_TYPES;
        $recentLogs = MobilePushLog::query()
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return view('Admin.push_notifications.index', compact(
            'status',
            'deviceCount',
            'audienceCounts',
            'customerTypes',
            'recentLogs'
        ));
    }

    /**
     * Send a notification (broadcast or Customer Type targeted) and log the result.
     *
     * POST /admin/push-notifications/send
     */
    public function send(Request $request)
    {
        $allowedAudiences = $this->firebase->allowedAudiences();

        // Also accept any live customers.user_type that appeared in the counts map.
        $liveTypes = array_keys($this->firebase->audienceDeviceCounts()['types'] ?? []);
        $allowedAudiences = array_values(array_unique(array_merge($allowedAudiences, $liveTypes)));

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:100',
            'body' => 'required|string|max:500',
            'target_url' => 'nullable|string|max:500',
            'image_url' => 'nullable|string|max:500',
            'audience' => ['required', 'string', 'max:50', Rule::in($allowedAudiences)],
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
        $audience = trim((string) $request->input('audience', FirebasePushService::AUDIENCE_ALL));

        $result = $this->firebase->sendToAudience([
            'title' => $title,
            'body' => $body,
            'target_url' => $targetUrl,
            'image_url' => $imageUrl,
            'audience' => $audience,
        ]);

        $loggedAudience = $result['audience'] ?? $audience;

        MobilePushLog::create([
            'title' => $title,
            'body' => $body,
            'target_url' => $targetUrl !== '' ? $targetUrl : null,
            'image_url' => $imageUrl !== '' ? $imageUrl : null,
            'audience' => $loggedAudience,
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

    /**
     * Delete one notification from history (and from the app Bell inbox).
     *
     * POST /admin/push-notifications/{id}/delete
     */
    public function destroy($id)
    {
        $log = MobilePushLog::query()->find($id);
        if ($log) {
            $log->delete();
        }

        return redirect()
            ->to('/admin/push-notifications')
            ->with('success', 'Notification removed from history.');
    }

    /**
     * Clear all notification history (and empty the app Bell inbox for everyone).
     *
     * POST /admin/push-notifications/clear
     */
    public function clearAll()
    {
        MobilePushLog::query()->delete();

        return redirect()
            ->to('/admin/push-notifications')
            ->with('success', 'Notification history cleared.');
    }
}
