@extends('software.layout.app')

@php
    $page_title = $modules['title'] ?? 'Rojmed';
    $route = $modules['route'] ?? 'rojmed';
@endphp
@section('title', $page_title)

@section('breadcrumb')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Account', 'url' => ''],
                ['title' => $page_title, 'url' => ''],
            ],
            'route' => $route,
            'show_add_btn' => false,
            'show_filter_btn' => false,
            'show_back_btn' => false,
        ])
    </div>
@endsection

@section('content')
    <div class="card mb-3 my-3">
        <div class="card-body">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label class="form-label" for="filter_date">Date</label>
                    <input type="date" id="filter_date" class="form-control" value="{{ $filterDate }}">
                </div>
                <div class="col-md-9 col-sm-12 mb-2">
                    <button type="button" id="rojmed-refresh" class="btn btn-primary">Refresh</button>
                    <button type="button" id="rojmed-prev" class="btn btn-outline-primary"
                        data-date="{{ $prevDate }}">Previous</button>
                    <button type="button" id="rojmed-next" class="btn btn-outline-primary"
                        data-date="{{ $nextDate }}">Next</button>
                    @directCanAny(['add-transaction-list', 'view-transaction-list'])
                    <a id="rojmed-add-txn" href="{{ route('view-transaction.create') }}"
                        class="btn btn-outline-primary">Add Transaction</a>
                    @enddirectCanAny
                    <a id="rojmed-excel" href="{{ route('rojmed.export-excel', ['date' => $filterDate]) }}"
                        class="btn btn-success">Excel</a>
                    <a id="rojmed-print" href="{{ route('rojmed.print', ['date' => $filterDate]) }}" target="_blank"
                        class="btn btn-info text-white">Print</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-3" id="rojmed-ledger-card">
        <div class="card-body p-0 position-relative">
            <div id="rojmed-ledger-loading"
                class="position-absolute top-0 start-0 w-100 h-100 d-none align-items-center justify-content-center"
                style="background: rgba(255,255,255,.65); z-index: 2;">
                <div class="spinner-border text-primary" role="status"></div>
            </div>
            @include('software.module.account.partials.rojmed-ledger')
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body" id="rojmed-denomination-wrap">
            <form method="post" action="{{ route('rojmed.denomination.save') }}" id="denominationForm">
                @csrf
                @include('software.module.account.partials.rojmed-denomination')
            </form>
        </div>
    </div>
@endsection

@section('page_leavel_script')
    <script>
        $(function() {
        var rojmedIndexUrl = @json(route('rojmed.index'));
        var rojmedExcelUrl = @json(route('rojmed.export-excel'));
        var rojmedPrintUrl = @json(route('rojmed.print'));
        var rojmedLoading = false;

        function setRojmedLoading(on) {
            rojmedLoading = !!on;
            var $box = $('#rojmed-ledger-loading');
            if (on) {
                $box.removeClass('d-none').addClass('d-flex');
            } else {
                $box.addClass('d-none').removeClass('d-flex');
            }
            $('#rojmed-prev, #rojmed-next, #rojmed-refresh, #filter_date').prop('disabled', on);
        }

        function loadRojmed(date) {
            if (!date || rojmedLoading) {
                return;
            }

            setRojmedLoading(true);

            $.ajax({
                url: rojmedIndexUrl,
                method: 'GET',
                dataType: 'json',
                data: {
                    date: date,
                    ajax: 1
                },
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            }).done(function(res) {
                if (!res || !res.ledger_html) {
                    alert('Rojmed load failed. Please try again.');
                    return;
                }

                $('#rojmed-ledger-wrap').replaceWith(res.ledger_html);
                var csrf = $('meta[name="csrf-token"]').attr('content') || '';
                $('#denominationForm').html(
                    '<input type="hidden" name="_token" value="' + csrf + '">' + res.denomination_html
                );

                $('#filter_date').val(res.filterDate);
                $('#rojmed-prev').attr('data-date', res.prevDate);
                $('#rojmed-next').attr('data-date', res.nextDate);
                $('#rojmed-excel').attr('href', rojmedExcelUrl + '?date=' + res.filterDate);
                $('#rojmed-print').attr('href', rojmedPrintUrl + '?date=' + res.filterDate);

                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', rojmedIndexUrl + '?date=' + res.filterDate);
                }

                calcDenominationGrandTotal();
            }).fail(function(xhr) {
                console.error('Rojmed AJAX error', xhr);
                alert('Rojmed load failed. Please try again.');
            }).always(function() {
                setRojmedLoading(false);
            });
        }

        $(document).on('change', '#filter_date', function() {
            loadRojmed($(this).val());
        });

        $(document).on('click', '#rojmed-refresh', function(e) {
            e.preventDefault();
            loadRojmed($('#filter_date').val());
        });

        $(document).on('click', '#rojmed-prev, #rojmed-next', function(e) {
            e.preventDefault();
            loadRojmed($(this).attr('data-date'));
        });


        function calcDenominationRow($row) {
            var note = parseFloat($row.find('.note-value').val()) || 0;
            var count = parseFloat($row.find('.note-count').val()) || 0;
            var total = note * count;
            $row.find('.note-total').val(total ? total : '');
            return total;
        }

        function calcDenominationGrandTotal() {
            var grand = 0;
            $('#cashDenominationTable tbody .denomination-row').each(function() {
                grand += calcDenominationRow($(this));
            });
            $('#denominationGrandTotal').val(grand);
        }

        $(document).on('input change', '#cashDenominationTable .note-count', function() {
            calcDenominationGrandTotal();
        });

        $(document).on('keydown', '#cashDenominationTable .note-count', function(e) {
            if (e.key !== 'Tab' && e.key !== 'Enter') {
                return;
            }
            if (e.key === 'Tab' && e.shiftKey) {
                var $inputs = $('#cashDenominationTable .note-count');
                var index = $inputs.index(this);
                if (index > 0) {
                    e.preventDefault();
                    $inputs.eq(index - 1).focus().select();
                }
                return;
            }

            e.preventDefault();
            var $inputs = $('#cashDenominationTable .note-count');
            var index = $inputs.index(this);
            var nextIndex = index + 1;
            if (nextIndex < $inputs.length) {
                $inputs.eq(nextIndex).focus().select();
            } else {
                $('#denominationForm button[type="submit"]').focus();
            }
        });

        calcDenominationGrandTotal();
        });
    </script>
@endsection
