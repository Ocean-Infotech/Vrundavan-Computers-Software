@extends('software.layout.app')

@php
    $page_title = $modules['title'] ?? 'Account';
    $route = $modules['route'] ?? null;
@endphp
@section('title', $page_title)

@section('content')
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

    <div class="card">
        <div class="card-body">
            <h5 class="mb-1">{{ $page_title }}</h5>
            <p class="mb-0 text-muted">This page is ready. Records will appear here.</p>
        </div>
    </div>
@endsection
