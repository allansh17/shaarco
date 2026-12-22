@extends('layouts/contentNavbarLayout')
@section('title', 'Push Notifications')
@section('content')

@php
    $selectedAudience = old('audience', 'all_users');
    $audienceLabels = [
        'all_users' => 'All app users',
        'guests' => 'Guests (not logged in)',
    ];
    foreach (($customerTypes ?? []) as $typeKey => $typeLabel) {
        $audienceLabels[$typeKey] = $typeLabel;
    }
@endphp

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h3 class="mb-1">Push Notifications</h3>
                    <p class="mb-0 text-muted">إشعارات التطبيق — broadcast to everyone, or target a Customer Type.</p>
                </div>
                @if (!empty($status['connected']))
                    <span class="badge bg-success" style="font-size: 0.9rem; white-space: normal; text-align: left;">
                        Firebase Connected
                    </span>
                @else
                    <span class="badge bg-warning text-dark" style="font-size: 0.9rem; white-space: normal; text-align: left;">
                        Setup needed: upload <code>storage/app/firebase-service-account.json</code> on your server
                    </span>
                @endif
            </div>
            <div class="card-body">
                <div class="row g-3 mb-4">
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small mb-1">Registered devices</div>
                            <div class="fs-3 fw-semibold mb-0">{{ number_format($deviceCount) }}</div>
                            <div class="small text-muted">Rows in <code>mobile_push_tokens</code></div>
                        </div>
                    </div>
                    <div class="col-md-8">
                        <div class="border rounded p-3 h-100">
                            <div class="text-muted small mb-1">Firebase status</div>
                            <div class="mb-0">{{ $status['label'] ?? '' }}</div>
                            @if (!empty($status['detail']))
                                <div class="small text-muted mt-1">{{ $status['detail'] }}</div>
                            @endif
                        </div>
                    </div>
                </div>

                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="/admin/push-notifications/send" id="pushNotificationForm">
                    @csrf
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="title">Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="title" name="title" maxlength="100"
                                   value="{{ old('title') }}" required placeholder="Flash sale this weekend">
                            <div class="form-text">Max 100 characters.</div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="audience">Target Audience / Customer Type <span class="text-danger">*</span></label>
                            <select class="form-select" id="audience" name="audience" required>
                                <option value="all_users" @if ($selectedAudience === 'all_users') selected @endif>
                                    All app users ({{ number_format($audienceCounts['all'] ?? $deviceCount) }} devices)
                                </option>
                                @foreach (($audienceCounts['types'] ?? []) as $type)
                                    <option value="{{ $type['key'] }}" @if ($selectedAudience === $type['key']) selected @endif>
                                        {{ $type['label'] }} ({{ number_format($type['count']) }} devices)
                                    </option>
                                @endforeach
                                <option value="guests" @if ($selectedAudience === 'guests') selected @endif>
                                    Guests (not logged in) ({{ number_format($audienceCounts['guests'] ?? 0) }} devices)
                                </option>
                            </select>
                            <div class="form-text">
                                Customer Types come from <code>customers.user_type</code>
                                (Normal, Loyal, Wholesaler). “All app users” uses the fast <code>all_users</code> topic.
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="target_url">Link URL (optional)</label>
                            <input type="url" class="form-control" id="target_url" name="target_url" maxlength="500"
                                   value="{{ old('target_url') }}" placeholder="https://shaar.ps/product/...">
                            <div class="form-text">Tapping the notification opens this URL in the app.</div>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label" for="body">Message <span class="text-danger">*</span></label>
                            <textarea class="form-control" id="body" name="body" rows="4" maxlength="500" required
                                      placeholder="Tell customers what’s new…">{{ old('body') }}</textarea>
                            <div class="form-text">Max 500 characters.</div>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label" for="image_url">Image URL (optional)</label>
                            <input type="url" class="form-control" id="image_url" name="image_url" maxlength="500"
                                   value="{{ old('image_url') }}" placeholder="https://shaar.ps/uploads/...">
                            <div class="form-text">Optional product or promo image shown with the notification.</div>
                        </div>
                        <div class="col-md-12">
                            <button type="submit" class="btn btn-primary" id="sendPushBtn"
                                @if (empty($status['connected'])) disabled title="Upload the Firebase service account JSON first" @endif>
                                Send Notification
                            </button>
                            @if (empty($status['connected']))
                                <span class="text-muted ms-2 small">Sending is disabled until Firebase is connected.</span>
                            @endif
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                <h4 class="mb-0">Recent notifications</h4>
                @if ($recentLogs->isNotEmpty())
                    <form method="POST" action="/admin/push-notifications/clear" class="mb-0"
                          onsubmit="return window.confirm('Clear all notification history? This also removes them from the app Bell inbox for all customers.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm">Clear all</button>
                    </form>
                @endif
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Title</th>
                                <th>Message</th>
                                <th>Audience</th>
                                <th>Status</th>
                                <th>Sent at</th>
                                <th>Response</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentLogs as $log)
                                @php
                                    $logAudienceKey = $log->audience;
                                    $logAudienceLabel = $audienceLabels[$logAudienceKey]
                                        ?? ($logAudienceKey === 'guests'
                                            ? 'Guests (not logged in)'
                                            : ($logAudienceKey === 'all_users'
                                                ? 'All app users'
                                                : ucfirst((string) $logAudienceKey)));
                                @endphp
                                <tr>
                                    <td>{{ $log->id }}</td>
                                    <td>{{ $log->title }}</td>
                                    <td style="max-width: 280px;">{{ \Illuminate\Support\Str::limit($log->body, 120) }}</td>
                                    <td>
                                        <div>{{ $logAudienceLabel }}</div>
                                        <code class="small">{{ $log->audience }}</code>
                                    </td>
                                    <td>
                                        @if ($log->status === 'sent')
                                            <span class="badge bg-success">{{ $log->status }}</span>
                                        @else
                                            <span class="badge bg-danger">{{ $log->status }}</span>
                                        @endif
                                    </td>
                                    <td>{{ optional($log->created_at)->format('Y-m-d H:i') }}</td>
                                    <td style="max-width: 260px;">
                                        <span class="small text-muted">{{ \Illuminate\Support\Str::limit($log->response_summary, 140) }}</span>
                                    </td>
                                    <td>
                                        <form method="POST" action="/admin/push-notifications/{{ $log->id }}/delete" class="mb-0"
                                              onsubmit="return window.confirm('Remove this notification from history? It will also disappear from the app Bell inbox.');">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">No notifications sent yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('pushNotificationForm');
    var audienceSelect = document.getElementById('audience');
    if (!form || !audienceSelect) return;

    var labels = @json($audienceLabels);

    form.addEventListener('submit', function (event) {
        var key = audienceSelect.value || 'all_users';
        var label = labels[key] || audienceSelect.options[audienceSelect.selectedIndex].text;
        var confirmed = window.confirm(
            'Send this notification to: ' + label + '?\n\nThis cannot be undone.'
        );
        if (!confirmed) {
            event.preventDefault();
        }
    });
});
</script>
@endsection
