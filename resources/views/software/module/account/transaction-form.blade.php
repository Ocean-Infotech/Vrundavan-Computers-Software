@extends('software.layout.app')

@php
    $isEdit = !empty($editTransaction);
    $page_title = $isEdit ? 'Edit Transaction' : 'Add Transaction';
    $route = $modules['route'] ?? 'view-transaction';
    $backDate = $filterDate
        ?? ($editTransaction ? \Carbon\Carbon::parse($editTransaction->t_date)->format('Y-m-d') : null)
        ?? $selectedDate
        ?? null;
    $currentType = old('t_type', $editTransaction->t_type ?? 'expense');
    $currentBank = old('bank_name', $selectedBank ?? '');
@endphp
@section('title', $page_title)

@section('content')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Account', 'url' => ''],
                ['title' => 'View Transaction', 'url' => route('view-transaction.index', array_filter(['date' => $backDate]))],
                ['title' => $page_title, 'url' => ''],
            ],
            'route' => $route,
            'show_add_btn' => false,
            'show_filter_btn' => false,
            'show_export_btns' => false,
            'show_back_btn' => true,
        ])
    </div>

    <div class="card my-3">
        <div class="card-body">
            <form method="post" id="transaction_form" novalidate
                action="{{ $isEdit ? route('view-transaction.update', $editTransaction->t_id) : route('add-transaction.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row">
                    <div class="col-12 mb-3">
                        <label class="form-label" for="t_date">Date <span class="text-danger">*</span></label>
                        <input type="date" id="t_date" name="t_date"
                            class="form-control @error('t_date') is-invalid @enderror"
                            value="{{ old('t_date', $isEdit ? \Carbon\Carbon::parse($editTransaction->t_date)->format('Y-m-d') : $selectedDate) }}"
                            required>
                        @error('t_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label" for="t_type">Income/Expense <span class="text-danger">*</span></label>
                        <select id="t_type" name="t_type"
                            class="form-select select2 @error('t_type') is-invalid @enderror" required>
                            <option value="income" {{ $currentType === 'income' ? 'selected' : '' }}>income</option>
                            <option value="expense" {{ $currentType === 'expense' ? 'selected' : '' }}>expense</option>
                        </select>
                        @error('t_type')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label" for="t_amount">Amount <span class="text-danger">*</span></label>
                        <input type="number" id="t_amount" name="t_amount" min="0"
                            class="form-control @error('t_amount') is-invalid @enderror"
                            value="{{ old('t_amount', $isEdit ? (int) $editTransaction->t_amount : '') }}"
                            required>
                        @error('t_amount')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3">
                        <label class="form-label" for="t_details">Details</label>
                        <input type="text" id="t_details" name="t_details" maxlength="255"
                            class="form-control @error('t_details') is-invalid @enderror"
                            value="{{ old('t_details', $editTransaction->t_details ?? '') }}">
                        @error('t_details')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 mb-3" id="bank_name_wrap">
                        <label class="form-label" for="bank_name">From/By <span class="text-danger">*</span></label>
                        <select id="bank_name" name="bank_name"
                            class="form-select select2 @error('bank_name') is-invalid @enderror" required>
                            <option value="">Select From/By</option>
                            <option value="Cash" {{ $currentBank === 'Cash' ? 'selected' : '' }}>Cash</option>
                            @foreach ($banks ?? [] as $bank)
                                <option value="{{ $bank->bank_name }}"
                                    {{ $currentBank === $bank->bank_name ? 'selected' : '' }}>
                                    {{ $bank->bank_name }}
                                </option>
                            @endforeach
                        </select>
                        @error('bank_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center flex-wrap">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
                    <a href="{{ route('view-transaction.index', array_filter(['date' => $backDate])) }}"
                        class="btn btn-outline-secondary">Cancel</a>
                    @directCan('rojmed-list')
                    <a href="{{ route('rojmed.index', array_filter(['date' => $backDate])) }}"
                        class="btn btn-outline-primary">View Rojmed</a>
                    @enddirectCan
                    @directCan('view-transaction-list')
                    <a href="{{ route('view-transaction.index', array_filter(['date' => $backDate])) }}"
                        class="btn btn-outline-info">View Transaction</a>
                    @enddirectCan
                </div>
            </form>
        </div>
    </div>
@endsection

@section('page_leavel_script')
    <script>
        $(document).ready(function() {
            if ($.fn.select2) {
                $('#t_type, #bank_name').select2({
                    width: '100%',
                    minimumResultsForSearch: Infinity
                });
            }

            $('#bank_name_wrap').show();

            $('#transaction_form').on('submit', function(e) {
                var dateVal = $.trim($('#t_date').val() || '');
                var typeVal = $.trim($('#t_type').val() || '');
                var amountVal = $.trim($('#t_amount').val() || '');
                var bankVal = $.trim($('#bank_name').val() || '');

                if (!dateVal) {
                    e.preventDefault();
                    toastr.error('Please select date.');
                    return false;
                }
                if (!typeVal) {
                    e.preventDefault();
                    toastr.error('Please select income or expense.');
                    return false;
                }
                if (amountVal === '') {
                    e.preventDefault();
                    toastr.error('Please enter amount.');
                    return false;
                }
                if (!bankVal) {
                    e.preventDefault();
                    toastr.error('Please select From/By.');
                    $('#bank_name').select2('open');
                    return false;
                }
            });
        });
    </script>
@endsection
