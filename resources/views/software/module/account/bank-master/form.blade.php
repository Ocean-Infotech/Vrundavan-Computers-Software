@extends('software.layout.app')

@php
    $isEdit = isset($edit) && $edit?->id;
    $page_title = ($isEdit ? 'Edit' : 'Add') . ' ' . ($modules['title'] ?? 'Bank Master');
    $route = $modules['route'] ?? 'bank-master';
@endphp
@section('title', $page_title)

@section('content')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Account', 'url' => ''],
                ['title' => 'Bank Master', 'url' => route('bank-master.index')],
                ['title' => $page_title, 'url' => ''],
            ],
            'route' => $route,
            'show_add_btn' => false,
            'show_filter_btn' => false,
            'show_back_btn' => true,
        ])
    </div>

    <div class="card my-3">
        <div class="card-body">
            <form method="post"
                action="{{ $isEdit ? route('bank-master.update', $edit->id) : route('bank-master.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Bank Name <span class="text-danger">*</span></label>
                        <input type="text" name="bank_name"
                            class="form-control @error('bank_name') is-invalid @enderror"
                            value="{{ old('bank_name', $edit->bank_name ?? '') }}" required>
                        @error('bank_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Account No</label>
                        <input type="text" name="account_number"
                            class="form-control @error('account_number') is-invalid @enderror"
                            value="{{ old('account_number', $edit->account_number ?? '') }}">
                        @error('account_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">IFSC No</label>
                        <input type="text" name="ifsc"
                            class="form-control @error('ifsc') is-invalid @enderror"
                            value="{{ old('ifsc', $edit->ifsc ?? '') }}">
                        @error('ifsc')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label">Details</label>
                        <input type="text" name="details"
                            class="form-control @error('details') is-invalid @enderror"
                            value="{{ old('details', $edit->details ?? '') }}">
                        @error('details')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
                    <a href="{{ route('bank-master.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
