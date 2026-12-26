@extends('layouts/contentNavbarLayout')
@section('title', 'Staff Orders Access')
@section('content')

<div class="row">
    <div class="col-md-12">
        <div class="card mb-4">
            <div class="card-header">
                <h3 class="mb-1">Staff Orders Access</h3>
                <p class="mb-0 text-muted">
                    Grant storefront customer accounts access to <code>/staff/orders</code>
                    and new-order FCM push alerts. Revoking removes both instantly.
                </p>
            </div>
            <div class="card-body">
                @if (session('success'))
                    <div class="alert alert-success" role="alert">{{ session('success') }}</div>
                @endif

                <form method="GET" action="/admin/staff-order-access" class="row g-2 align-items-end mb-4">
                    <div class="col-md-8">
                        <label class="form-label" for="q">Search customers</label>
                        <input type="text" class="form-control" id="q" name="q"
                               value="{{ $search }}"
                               placeholder="Name, email, or phone">
                    </div>
                    <div class="col-md-4">
                        <button type="submit" class="btn btn-primary">Search</button>
                        @if ($search !== '')
                            <a href="/admin/staff-order-access" class="btn btn-outline-secondary">Clear</a>
                        @endif
                    </div>
                </form>

                @if ($search !== '')
                    <h5 class="mb-3">Search results</h5>
                    @if ($searchResults->isEmpty())
                        <p class="text-muted">No customers matched “{{ $search }}”.</p>
                    @else
                        <div class="table-responsive mb-4">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Phone</th>
                                        <th>Email</th>
                                        <th>Staff Orders Access</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($searchResults as $customer)
                                        @php
                                            $enabled = in_array((int) $customer->id, $grantedIds, true);
                                            $fullName = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
                                        @endphp
                                        <tr>
                                            <td>{{ $customer->id }}</td>
                                            <td>{{ $fullName !== '' ? $fullName : '—' }}</td>
                                            <td>{{ $customer->phone ?: '—' }}</td>
                                            <td>{{ $customer->email ?: '—' }}</td>
                                            <td>
                                                <label class="switch mb-0">
                                                    <input type="checkbox"
                                                           class="staff-access-toggle"
                                                           data-id="{{ $customer->id }}"
                                                           {{ $enabled ? 'checked' : '' }}>
                                                    <span class="slider round"></span>
                                                </label>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endif

                <h5 class="mb-3">Currently granted ({{ $grantedCustomers->count() }})</h5>
                @if ($grantedCustomers->isEmpty())
                    <p class="text-muted mb-0">No storefront accounts have Staff Orders Access yet.</p>
                @else
                    <div class="table-responsive">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Name</th>
                                    <th>Phone</th>
                                    <th>Email</th>
                                    <th>Staff Orders Access</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($grantedCustomers as $customer)
                                    @php
                                        $fullName = trim(($customer->first_name ?? '') . ' ' . ($customer->last_name ?? ''));
                                    @endphp
                                    <tr>
                                        <td>{{ $customer->id }}</td>
                                        <td>{{ $fullName !== '' ? $fullName : '—' }}</td>
                                        <td>{{ $customer->phone ?: '—' }}</td>
                                        <td>{{ $customer->email ?: '—' }}</td>
                                        <td>
                                            <label class="switch mb-0">
                                                <input type="checkbox"
                                                       class="staff-access-toggle"
                                                       data-id="{{ $customer->id }}"
                                                       checked>
                                                <span class="slider round"></span>
                                            </label>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).on('change', '.staff-access-toggle', function () {
        var checkbox = this;
        var id = $(checkbox).data('id');
        var enabled = checkbox.checked ? 1 : 0;
        $.ajax({
            type: 'POST',
            url: "{{ route('admin.staff-order-access.toggle') }}",
            data: {
                customer_id: id,
                enabled: enabled,
                _token: '{{ csrf_token() }}'
            },
            success: function (response) {
                if (response.code == 200) {
                    toastr.success(response.msg);
                    if (!enabled) {
                        setTimeout(function () {
                            window.location.reload();
                        }, 600);
                    }
                } else {
                    checkbox.checked = !checkbox.checked;
                    toastr.error(response.msg || 'Update failed');
                }
            },
            error: function () {
                checkbox.checked = !checkbox.checked;
                toastr.error('Update failed');
            }
        });
    });
</script>
@endpush
