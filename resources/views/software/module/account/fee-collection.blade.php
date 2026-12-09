@extends('software.layout.app')

@php
    $page_title = isset($modules['title']) ? $modules['title'] : 'Fee Collection';
    $route = isset($modules['route']) ? $modules['route'] : null;
    $isMonthView = !empty($selectedYear);
    $formatAmount = function ($value) {
        $num = (float) $value;
        return number_format($num, fmod($num, 1.0) == 0.0 ? 0 : 2, '.', '');
    };
@endphp
@section('title', $isMonthView ? $page_title . ' - ' . $selectedYear : $page_title)

@section('content')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => $isMonthView
                ? [
                    ['title' => 'Account', 'url' => ''],
                    ['title' => $page_title, 'url' => route('account-fee-collection.index')],
                    ['title' => (string) $selectedYear, 'url' => ''],
                ]
                : [
                    ['title' => 'Account', 'url' => ''],
                    ['title' => $page_title, 'url' => ''],
                ],
            'route' => $route,
            'show_add_btn' => false,
            'show_filter_btn' => false,
            'show_export_btns' => false,
            'show_excal_btn' => false,
            'show_print_btn' => false,
            'show_back_btn' => false,
        ])
    </div>

    <div class="card my-3">
        @if ($isMonthView)
            <div class="card-header d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">Fee Collection - {{ $selectedYear }}</h6>
                <a href="{{ route('account-fee-collection.index') }}" class="btn btn-primary btn-sm">Back</a>
            </div>
        @endif
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th rowspan="2" class="align-middle">{{ $isMonthView ? 'Month' : 'Year' }}</th>
                            <th colspan="{{ max($courses->count(), 1) }}" class="text-center">Course List</th>
                            <th rowspan="2" class="text-end align-middle">Total</th>
                        </tr>
                        <tr>
                            @forelse ($courses as $course)
                                <th class="text-end">{{ $course->course_name }}</th>
                            @empty
                                <th class="text-center">-</th>
                            @endforelse
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="fw-semibold">
                                    @if ($isMonthView)
                                        {{ $row['label'] }}
                                    @else
                                        <a href="{{ route('account-fee-collection.index', ['year' => $row['key']]) }}"
                                            class="text-primary text-decoration-none d-block">
                                            {{ $row['label'] }}
                                        </a>
                                    @endif
                                </td>
                                @forelse ($courses as $course)
                                    <td class="text-end">{{ $formatAmount($row['courses'][$course->id] ?? 0) }}</td>
                                @empty
                                    <td class="text-center">0</td>
                                @endforelse
                                <td class="text-end fw-bold">{{ $formatAmount($row['total']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max($courses->count(), 1) + 2 }}" class="text-center text-muted">
                                    No fee collection records found.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (count($rows) > 0)
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td>Total</td>
                                @forelse ($courses as $course)
                                    <td class="text-end">{{ $formatAmount($courseTotals[$course->id] ?? 0) }}</td>
                                @empty
                                    <td class="text-center">0</td>
                                @endforelse
                                <td class="text-end">{{ $formatAmount($grandTotal) }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>
    </div>
@endsection
