@extends('layouts.admin')

@section('title', 'Student Admission')

@section('content')
<div class="container-fluid py-4 student-module-compact">
    <div class="student-form-shell card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom px-3 px-lg-4 py-3 d-flex flex-wrap gap-2 justify-content-between align-items-center">
            <div>
                <h5 class="mb-1 fw-semibold">Student Admission</h5>
                <p class="text-muted mb-0 small">Create student profile, academic assignment, and parent account.</p>
            </div>
            <a href="{{ route('students.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left me-1"></i> Back to Students
            </a>
        </div>

        <div class="card-body p-3 p-lg-4">
            @if ($errors->any())
                <div class="alert alert-danger">
                    Please fix the highlighted fields and try again.
                </div>
            @endif

            <form action="{{ route('students.store') }}" method="POST" enctype="multipart/form-data" id="studentCreateForm">
                @csrf

                <div class="student-form-section mb-4">
                    <h6 class="student-form-title">Personal Details</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Student Name</label>
                            <input type="text" name="student_name" class="form-control @error('student_name') is-invalid @enderror" value="{{ old('student_name') }}" placeholder="Enter full name">
                            @error('student_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Roll Number</label>
                            <input type="text" name="roll_no" class="form-control @error('roll_no') is-invalid @enderror" value="{{ old('roll_no') }}" placeholder="Enter roll number">
                            @error('roll_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control @error('username') is-invalid @enderror" value="{{ old('username') }}" placeholder="Enter username">
                            @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email') }}" placeholder="Enter email address">
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control @error('password') is-invalid @enderror" placeholder="Create password">
                            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Mobile No</label>
                            <input type="text" name="mobile_no" class="form-control @error('mobile_no') is-invalid @enderror" value="{{ old('mobile_no') }}" placeholder="Enter mobile number">
                            @error('mobile_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                <option value="">Select</option>
                                <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>Male</option>
                                <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>Female</option>
                                <option value="other" {{ old('gender') == 'other' ? 'selected' : '' }}>Other</option>
                            </select>
                            @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth') }}">
                            @error('date_of_birth') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Profile Image</label>
                            <input type="file" name="profile_image" class="form-control @error('profile_image') is-invalid @enderror">
                            @error('profile_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-8">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="2" placeholder="Enter full address">{{ old('address') }}</textarea>
                            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">City</label>
                            <input type="text" name="city" class="form-control @error('city') is-invalid @enderror" value="{{ old('city') }}" placeholder="Enter city">
                            @error('city') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">State</label>
                            <input type="text" name="state" class="form-control @error('state') is-invalid @enderror" value="{{ old('state') }}" placeholder="Enter state">
                            @error('state') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Pincode</label>
                            <input type="text" name="pincode" class="form-control @error('pincode') is-invalid @enderror" value="{{ old('pincode') }}" placeholder="Enter pincode">
                            @error('pincode') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="student-form-section mb-4">
                    <h6 class="student-form-title">Academic Details</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Class</label>
                            <select name="class_id" id="class_id" class="form-select @error('class_id') is-invalid @enderror">
                                <option value="">Select Class</option>
                                @foreach ($classes as $class)
                                    <option value="{{ $class->id }}" {{ (int) old('class_id') === (int) $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                @endforeach
                            </select>
                            @error('class_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Section</label>
                            <select name="section_id" id="section_id" class="form-select @error('section_id') is-invalid @enderror" disabled>
                                <option value="">Select Section</option>
                            </select>
                            @error('section_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Academic Year</label>
                            <select name="academic_year_id" class="form-select @error('academic_year_id') is-invalid @enderror">
                                @foreach ($globalAcademicYears ?? collect() as $year)
                                    <option value="{{ $year->id }}" {{ (int) old('academic_year_id', $selectedAcademicYearId ?? 0) === (int) $year->id ? 'selected' : '' }}>
                                        {{ $year->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="student-form-section mb-4">
                    <h6 class="student-form-title">Parent Details</h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Parent Name</label>
                            <input type="text" name="parent_name" class="form-control @error('parent_name') is-invalid @enderror" value="{{ old('parent_name') }}" placeholder="Enter parent name">
                            @error('parent_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parent Username</label>
                            <input type="text" name="parent_username" class="form-control @error('parent_username') is-invalid @enderror" value="{{ old('parent_username') }}" placeholder="Enter parent username">
                            @error('parent_username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parent Email</label>
                            <input type="email" name="parent_email" class="form-control @error('parent_email') is-invalid @enderror" value="{{ old('parent_email') }}" placeholder="Enter parent email">
                            @error('parent_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parent Password</label>
                            <input type="password" name="parent_password" class="form-control @error('parent_password') is-invalid @enderror" placeholder="Create parent password">
                            @error('parent_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Parent Mobile No</label>
                            <input type="text" name="parent_mobile_no" class="form-control @error('parent_mobile_no') is-invalid @enderror" value="{{ old('parent_mobile_no') }}" placeholder="Enter parent mobile number">
                            @error('parent_mobile_no') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="1" {{ (string) old('status', '1') === '1' ? 'selected' : '' }}>Active</option>
                                <option value="0" {{ (string) old('status') === '0' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                    <a href="{{ route('students.index') }}" class="btn btn-light border px-4">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4">Save Student</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('css')
<link rel="stylesheet" href="{{ asset('css/resize/student-compact.css') }}">
<style>
    .student-form-shell { border-radius: 16px; overflow: hidden; }
    .student-form-title {
        margin-bottom: 1rem;
        padding-bottom: .5rem;
        border-bottom: 1px solid #e9edf5;
        color: #1f3b8a;
        font-weight: 700;
        letter-spacing: .2px;
    }
    .student-form-section {
        padding: 1rem;
        border: 1px solid #edf1f7;
        border-radius: 12px;
        background: linear-gradient(180deg, #fbfdff 0%, #f7faff 100%);
    }
    .student-module-compact .form-label { font-weight: 600; color: #4b587c; }
    .student-module-compact .form-control, .student-module-compact .form-select { border-radius: 10px; }
</style>
@endpush

@push('scripts')
<script>
    (function() {
        const oldSectionId = "{{ old('section_id') }}";

        function loadSections(classId) {
            if (!classId) {
                $('#section_id').prop('disabled', true).html('<option value="">Select Section</option>');
                return;
            }

            $.get('/admin/get-sections/' + classId, function(data) {
                $('#section_id').prop('disabled', false).empty().append('<option value="">Select Section</option>');

                data.forEach(function(section) {
                    const selected = oldSectionId && String(section.id) === String(oldSectionId) ? ' selected' : '';
                    $('#section_id').append('<option value="' + section.id + '"' + selected + '>' + section.name + '</option>');
                });
            });
        }

        $('#class_id').on('change', function() {
            loadSections($(this).val());
        });

        const initialClassId = $('#class_id').val();
        if (initialClassId) {
            loadSections(initialClassId);
        }

        $('#studentCreateForm').on('submit', function(e) {
            $('.client-error').remove();
            let hasError = false;

            const requiredFields = [
                'student_name', 'roll_no', 'username', 'email', 'password', 'mobile_no', 'gender',
                'date_of_birth', 'address', 'city', 'state', 'pincode', 'class_id', 'section_id',
                'academic_year_id', 'parent_name', 'parent_username', 'parent_email', 'parent_password',
                'parent_mobile_no', 'status', 'profile_image'
            ];

            requiredFields.forEach(function(name) {
                const $field = $('[name="' + name + '"]');
                if (!$field.length) return;

                const type = ($field.attr('type') || '').toLowerCase();
                const isEmpty = type === 'file'
                    ? (!$field[0].files || !$field[0].files.length)
                    : String($field.val() || '').trim() === '';

                if (isEmpty) {
                    hasError = true;
                    $field.addClass('is-invalid');
                    $field.after('<span class="text-danger d-block client-error">This field is required.</span>');
                } else if ($field.hasClass('is-invalid')) {
                    $field.removeClass('is-invalid');
                }
            });

            if (hasError) {
                e.preventDefault();
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    })();
</script>
@endpush

