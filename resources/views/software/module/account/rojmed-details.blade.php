@extends('software.layout.app')

@php
    $page_title = $modules['title'] ?? 'Details';
    $route = $modules['route'] ?? 'rojmed';
    $amountClass = $type === 'expense' ? 'text-danger' : 'text-success';
    $isIncome = $type === 'income';
@endphp
@section('title', $page_title)

@section('breadcrumb')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Account', 'url' => ''],
                ['title' => 'Rojmed', 'url' => route('rojmed.index', ['date' => $filterDate])],
                ['title' => $page_title, 'url' => ''],
            ],
            'route' => $route,
            'show_add_btn' => false,
            'show_filter_btn' => false,
            'show_back_btn' => false,
        ])
        <a href="{{ route('rojmed.index', ['date' => $filterDate]) }}" class="btn btn-primary btn-sm mt-2 mt-lg-0">Back</a>
    </div>
@endsection

@section('content')
    <div class="card my-3">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span class="fw-semibold">{{ $title }} - {{ \Carbon\Carbon::parse($filterDate)->format('d-m-Y') }}</span>
            <span class="fw-semibold fs-5 {{ $amountClass }}">{{ number_format($total) }}</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>No</th>
                            @if ($isIncome)
                                <th>Student Name</th>
                                <th>Fee</th>
                            @else
                                <th>Details</th>
                            @endif
                            <th class="text-end">Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td>{{ $loop->iteration }}</td>
                                @if ($isIncome)
                                    <td>{{ $row->student_name ?? '-' }}</td>
                                    <td>{{ $row->fee_label ?? $row->details ?? '-' }}</td>
                                @else
                                    <td>{{ $row->details }}</td>
                                @endif
                                <td class="text-end fw-semibold {{ $amountClass }}">{{ number_format($row->amount) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ $isIncome ? 4 : 3 }}" class="text-center text-muted">No {{ strtolower($title) }} on this date.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
