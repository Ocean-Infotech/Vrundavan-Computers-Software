@extends('software.layout.app')

@php
    $page_title = 'Transaction';
    $route = $modules['route'] ?? 'view-transaction';
@endphp
@section('title', 'View Transaction')

@section('breadcrumb')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Account', 'url' => ''],
                ['title' => 'View Transaction', 'url' => ''],
            ],
            'route' => $route,
            'show_add_btn' => true,
            'show_filter_btn' => true,
            'show_export_btns' => true,
            'show_excal_btn' => true,
            'show_print_btn' => true,
            'show_back_btn' => false,
        ])
    </div>
@endsection

@section('content')
    <div class="row">
        <div class="col-12 mb-3" id="filter_section" style="{{ $filterDate ? '' : 'display: none;' }}">
            <div class="card">
                <div class="card-body">
                    <form method="get" action="{{ route('view-transaction.index') }}">
                        <div class="row align-items-end">
                            <div class="col-md-3 col-sm-6 mb-2">
                                <label class="form-label" for="filter_date">Date</label>
                                <input type="date" id="filter_date" name="date" class="form-control" value="{{ $filterDate }}">
                            </div>
                            <div class="col-md-3 col-sm-6 mb-2">
                                <button type="submit" class="btn btn-primary">Search</button>
                                <a href="{{ route('view-transaction.index') }}" class="btn btn-outline-danger" title="Clear Filter">Clear</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Income/Expense</th>
                            <th>Details</th>
                            <th class="text-end">Amount</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($transactions as $transaction)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($transaction->t_date)->format('Y-m-d') }}</td>
                                <td>{{ strtolower((string) $transaction->t_type) !== '' ? strtolower((string) $transaction->t_type) : '-' }}</td>
                                <td>{{ $transaction->t_details !== '' ? $transaction->t_details : '-' }}</td>
                                <td class="text-end">{{ (int) $transaction->t_amount }}</td>
                                <td class="text-center">
                                    <div class="d-flex gap-2 justify-content-center">
                                        <a href="{{ route('view-transaction.edit', ['id' => $transaction->t_id]) }}"
                                            class="btn btn-info btn-icon" title="Edit">
                                            <i class="bx bx-edit-alt"></i>
                                        </a>
                                        <form method="post" action="{{ route('view-transaction.destroy', $transaction->t_id) }}" class="d-inline txn-delete">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="date" value="{{ $filterDate }}">
                                            <button type="submit" class="btn btn-danger btn-icon" title="Delete">
                                                <i class="bx bx-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No transactions found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($transactions->hasPages())
                <div class="mt-3">
                    {{ $transactions->links('pagination::bootstrap-5') }}
                </div>
            @endif
        </div>
    </div>
@endsection

@section('page_leavel_script')
    <script>
        $(document).on('submit', '.txn-delete', function(event) {
            if (!confirm('Are you sure you want to delete this transaction?')) {
                event.preventDefault();
            }
        });

        $('#show_filter').on('click', function() {
            $('#filter_section').slideToggle();
        });

        $('#exportExcelBtn').on('click', function(event) {
            event.preventDefault();
            var date = $('#filter_date').val();
            window.location = "{{ route('view-transaction.export-excel') }}" + (date ? ('?date=' + date) : '');
        });

        $('#print_btn').on('click', function(event) {
            event.preventDefault();
            var date = $('#filter_date').val();
            window.open("{{ route('view-transaction.print') }}" + (date ? ('?date=' + date) : ''), '_blank');
        });
    </script>
@endsection
