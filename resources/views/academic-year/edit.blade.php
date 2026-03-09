@extends('layouts.admin')

@section('title', 'Edit Academic Year')

@section('content')
    <div class="container-fluid academic-white py-4 academic-year-compact">

        <!-- PAGE HEADER -->
        <div class="page-header mb-3">
            <div>
                <p class="page-subtitle">Update academic year details used system-wide</p>
            </div>

            <a href="{{ route('academic.year.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left me-1"></i> Back
            </a>
        </div>

        <!-- SUCCESS MESSAGE -->
        <?php if(session('success')): ?>
        <div class="alert alert-success border-0 shadow-sm mb-3">
            <?php echo e(session('success')); ?>

        </div>
        <?php endif; ?>
        <?php if(session('error')): ?>
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <?php echo e(session('error')); ?>

        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-12">

                <div class="card">
                    <div class="card-header">
                        <h5>Academic Year Information</h5>
                    </div>

                    <div class="card-body p-4">

                        @if ($errors->any())
                            <div class="alert alert-danger">
                                Please fix the highlighted fields and try again.
                            </div>
                        @endif

                        <form action="{{ route('academic.year.update', $year->id) }}" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label">Academic Year Name</label>
                                    <input name="name" class="form-control @error('name') is-invalid @enderror"
                                        value="{{ old('name', $year->name) }}" pattern="^\d{4}-\d{4}$"
                                        maxlength="9" required>
                                    <small class="text-muted">Format: YYYY-YYYY (example: 2025-2026)</small>
                                    @error('name')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Start Date</label>
                                    <input type="date" name="start_date"
                                        class="form-control @error('start_date') is-invalid @enderror"
                                        value="{{ old('start_date', $year->start_date) }}" required>
                                    <small class="text-muted">Start year must match first year in name.</small>
                                    @error('start_date')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">End Date</label>
                                    <input type="date" name="end_date"
                                        class="form-control @error('end_date') is-invalid @enderror"
                                        value="{{ old('end_date', $year->end_date) }}" required>
                                    <small class="text-muted">End year must match second year in name.</small>
                                    @error('end_date')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="d-flex justify-content-end gap-2 border-top pt-4 mt-4">
                                <a href="{{ route('academic.year.index') }}" class="btn btn-light px-4">
                                    Cancel
                                </a>
                                <button type="submit" class="btn btn-primary-fancy px-5">
                                    Update Academic Year
                                </button>
                            </div>
                        </form>
                    </div>

                </div>

            </div>
        </div>

    </div>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('css/resize/academic-year-compact.css') }}">
@endpush

@push('scripts')
    <script>
        (function() {
            const start = document.querySelector('input[name="start_date"]');
            const end = document.querySelector('input[name="end_date"]');

            if (!start || !end) return;

            const sync = () => {
                if (start.value) {
                    end.min = start.value;
                } else {
                    end.removeAttribute('min');
                }
            };

            start.addEventListener('change', sync);
            end.addEventListener('change', sync);
            sync();
        })();
    </script>
@endpush
