@extends('software.layout.app')

@php
    $page_title = isset($modules['title']) ? $modules['title'] : 'Student Early Going';
    $route = isset($modules['route']) ? $modules['route'] : 'student-early-going';
@endphp
@section('title', $page_title)

@section('page_style_file')
    <link rel="stylesheet" href="{{ asset('admin/assets/cdn.datatables.net/1.11.5/css/dataTables.bootstrap5.min.css') }}">
    <link rel="stylesheet"
        href="{{ asset('admin/assets/cdn.datatables.net/responsive/2.2.9/css/responsive.bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css') }}">
@endsection

@section('breadcrumb')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Communication', 'url' => ''],
                ['title' => $page_title, 'url' => ''],
            ],
            'page_title' => $page_title,
            'route' => $route,
            'show_add_btn' => isset($modules['permission_add']) ? $modules['permission_add'] : false,
            'show_filter_btn' => false,
            'show_export_btns' => true,
            'show_excal_btn' => true,
            'show_print_btn' => true,
            'show_back_btn' => false,
        ])
    </div>
@endsection

@section('content')
    <div class="card my-2">
        <div class="card-body py-3">
            <div class="row align-items-end">
                <div class="col-md-3 col-sm-6 mb-2">
                    <label for="filter_date" class="form-label">Date</label>
                    <input type="date" id="filter_date" class="form-control">
                </div>
                <div class="col-md-3 col-sm-6 mb-2">
                    <button type="button" id="clear_filter" class="btn btn-outline-danger" title="Clear Filter">
                        Clear
                    </button>
                </div>
            </div>
        </div>
    </div>

    <div class="row my-2">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="yajra-datatables" class="table table-hover dt-responsive nowrap" style="width: 100%">
                            @if (isset($columns))
                                <thead>
                                    <tr>
                                        @foreach ($columns as $item)
                                            <th class="{{ $item?->className ?? '' }}">
                                                {{ ucfirst($item?->td_label ?? $item?->name) ?? '' }}</th>
                                        @endforeach
                                    </tr>
                                </thead>
                            @endif
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('page_script_file')
    <script src="{{ asset('admin/assets/cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js') }}"></script>
    <script src="{{ asset('admin/assets/cdn.datatables.net/1.11.5/js/dataTables.bootstrap5.min.js') }}"></script>
    <script src="{{ asset('admin/assets/cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js') }}"></script>
@endsection

@section('page_leavel_script')
    <script type="text/javascript">
        $.ajaxSetup({
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            }
        });

        var dtable = null;
        $(document).ready(function() {
            dtable = $('#yajra-datatables').DataTable({
                searching: true,
                processing: true,
                serverSide: true,
                order: [],
                ajax: {
                    url: "{{ route($route . '.index') }}",
                    type: "GET",
                    data: function(data) {
                        data.filter_date = $('#filter_date').val();
                    },
                },
                columns: {!! json_encode($columns) !!},
                language: {
                    searchPlaceholder: 'Search GR No, Student, Reason, Faculty...',
                    emptyTable: "No early going records found"
                },
            });

            $('#filter_date').on('change', function() {
                dtable.draw();
            });

            $('#clear_filter').on('click', function() {
                $('#filter_date').val('');
                dtable.draw();
            });

            function buildExportParams() {
                const params = new URLSearchParams();
                const filterDate = $('#filter_date').val();
                const searchVal = dtable ? (dtable.search() || '') : '';
                if (filterDate) {
                    params.append('filter_date', filterDate);
                }
                if (searchVal.trim() !== '') {
                    params.append('search', searchVal.trim());
                }
                return params.toString();
            }

            $('#exportExcelBtn').on('click', function(e) {
                e.preventDefault();
                const qs = buildExportParams();
                const url = "{{ route($route . '.export-excel') }}";
                window.location.href = qs ? (url + '?' + qs) : url;
            });

            $('#print_btn').on('click', function(e) {
                e.preventDefault();
                const qs = buildExportParams();
                const url = "{{ route($route . '.print') }}";
                window.open(qs ? (url + '?' + qs) : url, '_blank');
            });
        });
    </script>
    @include('software.includes.script-delete-record')
@endsection

