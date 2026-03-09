@extends('layouts.admin')

@section('title', 'My Certificates')

@section('content')
    <div class="container-fluid py-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h5 class="mb-1">My Certificates</h5>
                <p class="text-muted small mb-0">Approved certificates are available below.</p>
            </div>
            <a href="{{ route('student.certificate.create') }}" class="btn btn-primary-fancy">
                <i class="fas fa-plus me-1"></i> Request Certificate
            </a>
        </div>

        @if (session('success'))
            <div class="alert alert-success border-0 shadow-sm mb-3">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger border-0 shadow-sm mb-3">{{ session('error') }}</div>
        @endif

        <div class="card shadow-sm">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Certificate No</th>
                                <th>Type</th>
                                <th>Issue Date</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($certificates as $i => $certificate)
                                <tr>
                                    <td>{{ $i + 1 }}</td>
                                    <td>{{ $certificate->certificate_no ?? '-' }}</td>
                                    <td>{{ ucfirst($certificate->certificate_type) }}</td>
                                    <td>{{ $certificate->issue_date ? \Illuminate\Support\Carbon::parse($certificate->issue_date)->format('d-m-Y') : '-' }}</td>
                                    <td class="text-end">
                                        <div class="d-inline-flex gap-1">
                                            <a href="{{ route('student.certificate.show', $certificate->id) }}"
                                                class="btn-action btn-view-soft" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('student.certificate.download', $certificate->id) }}"
                                                class="btn-action btn-edit-soft" title="Download">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted py-4">No approved certificates found.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
