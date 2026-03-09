@extends('layouts.admin')

@section('title', 'Create Announcement')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/resize/communication-compact.css') }}">
@endpush

@section('content')
    <div class="container-fluid py-3">
        <div class="announce-create-page">
            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="announce-create-shell card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom px-3 px-lg-4 py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1 fw-semibold">Create Announcement</h5>
                        <p class="text-muted mb-0 small">Fill details and publish notice for selected audience.</p>
                    </div>
                    <a href="{{ $role === 'teacher' ? route('teacher.communication.announcements') : route('communication.announcements') }}"
                        class="btn btn-outline-secondary btn-sm">
                        Back to List
                    </a>
                </div>
                <div class="card-body px-3 px-lg-4 pb-4">
                    <form method="POST"
                        class="announce-form"
                        action="{{ $role === 'teacher' ? route('teacher.communication.announcements.store') : route('communication.announcements.store') }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label fw-semibold">Title</label>
                                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                                    value="{{ old('title') }}" placeholder="Enter announcement title" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="description" rows="5" class="form-control @error('description') is-invalid @enderror" placeholder="Write announcement details" required>{{ old('description') }}</textarea>
                                @error('description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Target Audience</label>
                                <select name="target_role" class="form-select @error('target_role') is-invalid @enderror" required>
                                    @if ($role === 'teacher')
                                        <option value="student" {{ old('target_role') === 'student' ? 'selected' : '' }}>Students (Class-wise)</option>
                                        <option value="parent" {{ old('target_role') === 'parent' ? 'selected' : '' }}>Parents (Class-wise)</option>
                                    @else
                                        <option value="all" {{ old('target_role') === 'all' ? 'selected' : '' }}>All Users</option>
                                        <option value="teacher" {{ old('target_role') === 'teacher' ? 'selected' : '' }}>Only Teachers</option>
                                        <option value="student" {{ old('target_role') === 'student' ? 'selected' : '' }}>Only Students</option>
                                        <option value="parent" {{ old('target_role') === 'parent' ? 'selected' : '' }}>Only Parents</option>
                                    @endif
                                </select>
                                @error('target_role')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Class (Optional)</label>
                                <select name="class_id" class="form-select @error('class_id') is-invalid @enderror">
                                    <option value="">All Classes</option>
                                    @foreach ($classes as $class)
                                        <option value="{{ $class->id }}"
                                            {{ old('class_id') == $class->id ? 'selected' : '' }}>
                                            {{ $class->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('class_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Start Date</label>
                                <input type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror"
                                    value="{{ old('start_date', now()->toDateString()) }}" required>
                                @error('start_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">End Date</label>
                                <input type="date" name="end_date" class="form-control @error('end_date') is-invalid @enderror"
                                    value="{{ old('end_date', now()->toDateString()) }}" required>
                                @error('end_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Status</label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex gap-2 justify-content-end mt-4">
                            <a href="{{ $role === 'teacher' ? route('teacher.communication.announcements') : route('communication.announcements') }}"
                                class="btn btn-light border">Cancel</a>
                            <button class="btn btn-primary px-4">Submit Announcement</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
