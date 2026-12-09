@extends('software.layout.app')

@php
    $isEdit = isset($edit) && $edit?->id;
    $page_title = ($isEdit ? 'Edit' : 'Add') . ' ' . ($modules['title'] ?? 'Student Early Going');
    $route = $modules['route'] ?? 'student-early-going';
@endphp
@section('title', $page_title)

@section('content')
    <div class="d-flex justify-content-lg-between px-1">
        @include('software.includes.breadcrumb', [
            'breadcrumbArray' => [
                ['title' => 'Communication', 'url' => ''],
                ['title' => 'Student Early Going', 'url' => route($route . '.index')],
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
                action="{{ $isEdit ? route($route . '.update', $edit->id) : route($route . '.store') }}">
                @csrf
                @if ($isEdit)
                    @method('PUT')
                @endif

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="student_id">Student (GR No) <span class="text-danger">*</span></label>
                        <select id="student_id" name="student_id"
                            class="form-select select2 @error('student_id') is-invalid @enderror" required>
                            <option value="">Select Student (GR No)</option>
                            @foreach ($students as $student)
                                @php
                                    $fullName = trim(($student->first_name ?? '') . ' ' . ($student->last_name ?? '') . ' ' . ($student->father_name ?? ''));
                                    $grLabel = $student->gr_no ? $student->gr_no : ('ID ' . $student->id);
                                    $selectedId = old('student_id', $edit->student_id ?? '');
                                @endphp
                                <option value="{{ $student->id }}" {{ (string) $selectedId === (string) $student->id ? 'selected' : '' }}>
                                    {{ $grLabel }} - {{ $fullName }}
                                </option>
                            @endforeach
                        </select>
                        @error('student_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="date">Date <span class="text-danger">*</span></label>
                        <input type="date" id="date" name="date"
                            class="form-control @error('date') is-invalid @enderror"
                            value="{{ old('date', $isEdit ? \Carbon\Carbon::parse($edit->date)->format('Y-m-d') : date('Y-m-d')) }}"
                            required>
                        @error('date')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label class="form-label" for="time">Time <span class="text-danger">*</span></label>
                        <input type="time" id="time" name="time"
                            class="form-control @error('time') is-invalid @enderror"
                            value="{{ old('time', $isEdit && !empty($edit->time) ? \Carbon\Carbon::parse($edit->time)->format('H:i') : date('H:i')) }}"
                            required>
                        @error('time')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if ($isEdit && $edit->faculty)
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Faculty (Entered By)</label>
                            <input type="text" class="form-control" value="{{ $edit->faculty->name }}" readonly disabled>
                        </div>
                    @endif

                    <div class="col-md-12 mb-3">
                        <label class="form-label" for="reason">Reason <span class="text-danger">*</span></label>
                        <textarea id="reason" name="reason" rows="3"
                            class="form-control @error('reason') is-invalid @enderror"
                            placeholder="Enter early going reason..." required>{{ old('reason', $edit->reason ?? '') }}</textarea>
                        @error('reason')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="d-flex gap-2 justify-content-center">
                    <button type="submit" class="btn btn-primary">{{ $isEdit ? 'Update' : 'Save' }}</button>
                    <a href="{{ route($route . '.index') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection

