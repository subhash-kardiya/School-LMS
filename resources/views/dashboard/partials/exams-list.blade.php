@forelse($upcomingExams as $exam)
    <div class="exam-card-modern">
        <div class="exam-icon-box exam-icon-upcoming">
            <i class="bi bi-calendar-event"></i>
        </div>
        <div class="exam-card-info">
            <strong>{{ $exam->name }}</strong>
            <small><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($exam->start_date)->format('d M, Y') }}</small>
        </div>
        <div class="ms-auto text-end">
            <span class="exam-badge badge-upcoming">Exam Created</span>
        </div>
    </div>
@empty
    <div class="text-center py-3 border rounded mb-3" style="border-style: dashed !important; background: #fafafa;">
        <p class="text-muted small mb-0">No upcoming exams scheduled.</p>
    </div>
@endforelse

@forelse($declaredExams as $exam)
    <div class="exam-card-modern">
        <div class="exam-icon-box exam-icon-declared">
            <i class="bi bi-patch-check"></i>
        </div>
        <div class="exam-card-info">
            <strong>{{ $exam->name }}</strong>
            <small><i class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($exam->start_date)->format('d M, Y') }}</small>
        </div>
        <div class="ms-auto text-end">
            @if(isset($exam->student_percentage))
                <div class="d-flex flex-column align-items-end">
                    <span class="exam-badge badge-declared mb-1">Result: {{ $exam->student_percentage }}%</span>
                    <small class="text-muted" style="font-size: 0.65rem;">Score: {{ $exam->student_score }}</small>
                </div>
            @else
                <span class="exam-badge badge-declared">Result Declared</span>
            @endif
        </div>
    </div>
@empty
    <div class="text-center py-3 border rounded" style="border-style: dashed !important; background: #fafafa;">
        <p class="text-muted small mb-0">No exam results declared yet.</p>
    </div>
@endforelse
