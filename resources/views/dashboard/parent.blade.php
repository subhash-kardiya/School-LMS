    @extends('layouts.admin')

    @section('title', 'Parent Dashboard (' . ($globalAcademicYears->firstWhere('id', $selectedAcademicYearId)->name ??
        'Demo') . ')')

    @section('content')
        <div id="dashboard-content">
            <div class="row g-4 mb-4">
                <div class="col-md-3">
                    <a href="{{ route('parent.homework.list') }}" class="stats-card-link">
                        <div class="stats-card h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Assign Homework</h6>
                                    <h3 class="fw-bold mb-0">{{ number_format($assignHomeworkCount ?? 0) }}</h3>
                                </div>
                                <div class="icon-box bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-pen-nib fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('parent.homework.list') }}" class="stats-card-link">
                        <div class="stats-card h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Homework Not Submitted</h6>
                                    <h3 class="fw-bold mb-0 text-danger">{{ number_format($pendingHomeworkCount ?? 0) }}
                                    </h3>
                                </div>
                                <div class="icon-box bg-danger bg-opacity-10 text-danger">
                                    <i class="fas fa-exclamation-circle fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('parent.timetable') }}" class="stats-card-link">
                        <div class="stats-card h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Today Lecture</h6>
                                    <h3 class="fw-bold mb-0">{{ number_format($todayLecturesCount ?? 0) }}</h3>
                                </div>
                                <div class="icon-box bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-chalkboard-teacher fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="{{ route('parent.results') }}" class="stats-card-link">
                        <div class="stats-card h-100">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-2">Exam Grade</h6>
                                    <h3 class="fw-bold mb-0">{{ $examGrade ?? 'N/A' }}</h3>
                                </div>
                                <div class="icon-box bg-warning bg-opacity-10 text-warning">
                                    <i class="fas fa-graduation-cap fs-4"></i>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="card parent-dashboard-card h-100">
                        <div class="card-header bg-white px-4 pt-3 border-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h5 class="fw-bold mb-1">Student Attendance</h5>
                                    <p class="text-muted small mb-0">Week-wise summary</p>
                                </div>
                                <small class="text-muted text-nowrap">Last 3 weeks</small>
                            </div>
                        </div>
                        <div class="card-body px-4 pb-4 pt-2">
                            <div class="parent-attendance-chart-wrap">
                                <canvas id="parentAttendanceChart" style="height:300px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="adminx-card parent-dashboard-card h-100">
                        <div class="adminx-card-head d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h5 class="mb-0">Exams Overview</h5>
                                <p class="small text-muted mb-0">Created & Declared</p>
                            </div>
                        </div>
                        <div class="adminx-exams-viewport mt-2" id="parentExamsViewport">
                            <div class="exam-group-header d-flex align-items-center mb-2 px-1">
                                <i class="bi bi-calendar-event me-2 text-primary"></i>
                                <span class="fw-bold small text-uppercase"
                                    style="letter-spacing: 0.5px; color: #1f43b5;">Created Exams (3 Max)</span>
                            </div>
                            @forelse($upcomingChildExams as $exam)
                                <div class="exam-card-modern">
                                    <div class="exam-icon-box exam-icon-upcoming">
                                        <i class="bi bi-calendar-event"></i>
                                    </div>
                                    <div class="exam-card-info">
                                        <strong>{{ $exam->name }}</strong>
                                        <small><i
                                                class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($exam->start_date)->format('d M, Y') }}</small>
                                    </div>
                                    <div class="ms-auto text-end">
                                        <span class="exam-badge badge-upcoming">Exam Created</span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 border rounded mb-3"
                                    style="border-style: dashed !important; background: #fafafa;">
                                    <p class="text-muted small mb-0">No upcoming exams scheduled.</p>
                                </div>
                            @endforelse

                            <div class="exam-group-header d-flex align-items-center mt-3 mb-2 px-1">
                                <i class="bi bi-patch-check me-2 text-success"></i>
                                <span class="fw-bold small text-uppercase"
                                    style="letter-spacing: 0.5px; color: #10b981;">Declared Exams (3 Max)</span>
                            </div>
                            @forelse($declaredChildExams as $exam)
                                <div class="exam-card-modern">
                                    <div class="exam-icon-box exam-icon-declared">
                                        <i class="bi bi-patch-check"></i>
                                    </div>
                                    <div class="exam-card-info">
                                        <strong>{{ $exam->name }}</strong>
                                        <small><i
                                                class="bi bi-clock me-1"></i>{{ \Carbon\Carbon::parse($exam->start_date)->format('d M, Y') }}</small>
                                    </div>
                                    <div class="ms-auto text-end">
                                        @if (isset($exam->student_percentage))
                                            <div class="d-flex flex-column align-items-end">
                                                <span class="exam-badge badge-declared mb-1">Result:
                                                    {{ $exam->student_percentage }}%</span>
                                                <small class="text-muted" style="font-size: 0.65rem;">Score:
                                                    {{ $exam->student_score }}</small>
                                            </div>
                                        @else
                                            <span class="exam-badge badge-declared">Result Declared</span>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-3 border rounded"
                                    style="border-style: dashed !important; background: #fafafa;">
                                    <p class="text-muted small mb-0">No exam results declared yet.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="adminx-card parent-dashboard-card h-100">
                        <div class="adminx-card-head d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h5 class="mb-0">Recent Homework</h5>
                                <p class="small text-muted mb-0">Latest updates</p>
                            </div>
                        </div>
                        <div class="parent-homework-viewport mt-2">
                            @forelse($recentHomework ?? [] as $hw)
                                <div class="homework-card-modern">
                                    <div class="hw-card-info">
                                        <strong>{{ $hw['title'] }}</strong>
                                        <p class="hw-subj-name mb-1">{{ $hw['subject'] }}</p>
                                        <div class="d-flex flex-wrap gap-2 small text-muted">
                                            <span><i class="bi bi-calendar-check me-1"></i>Assigned:
                                                {{ $hw['assigned_date'] }}</span>
                                            <span><i class="bi bi-calendar-days me-1"></i>Due:
                                                {{ $hw['due_date'] }}</span>
                                            @if (!empty($hw['submission_date']))
                                                <span><i class="bi bi-send me-1"></i>Submitted:
                                                    {{ $hw['submission_date'] }}</span>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="ms-auto text-end">
                                        <span class="hw-badge {{ $hw['badge_class'] }}">{{ $hw['status'] }}</span>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center py-4">
                                    <i class="bi bi-journal-x text-muted" style="font-size: 2.5rem;"></i>
                                    <p class="text-muted mt-2 mb-0">No Recent Homework Available</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="adminx-card parent-dashboard-card h-100">
                        <div class="adminx-card-head d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h5 class="mb-1">Student Performance</h5>
                                <p class="text-muted small mb-0">
                                    {{ !empty($performanceData) ? 'Avg percentage: ' . $latestExamName : 'No results yet' }}
                                </p>
                            </div>
                        </div>
                        <div class="adminx-chart-wrap adminx-chart-wrap-bar">
                            <canvas id="parentGradeTrendChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="adminx-card parent-dashboard-card h-100">
                        <div class="adminx-card-head d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h5 class="mb-0">Exam Toppers</h5>
                                <p class="small text-muted mb-0">Final Exam Total Marks</p>
                            </div>
                        </div>
                        <div class="topper-summary-row mt-3">
                            @forelse($topToppers ?? [] as $topper)
                                <div class="topper-summary-card">
                                    <div class="topper-rank">
                                        <span class="topper-icon">{{ ['🥇', '🥈', '🥉'][$loop->index] ?? '🏅' }}</span>
                                        Rank {{ $loop->iteration }}
                                    </div>
                                    <div class="topper-details">
                                        <span class="topper-name">{{ $topper['name'] }}</span>
                                        <span class="topper-marks">Total: {{ $topper['total_obtained'] }} /
                                            {{ $topper['total_max'] }}</span>
                                    </div>
                                    <div class="topper-percentage">{{ $topper['percentage'] }}%</div>
                                </div>
                            @empty
                                <div class="text-center py-4 border rounded"
                                    style="border-style: dashed !important; background: #fafafa;">
                                    <p class="text-muted small mb-0">No topper data available.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="adminx-card parent-dashboard-card h-100">
                        <div class="adminx-card-head d-flex justify-content-between align-items-center pb-2">
                            <div>
                                <h5 class="mb-0">Announcements</h5>
                                <p class="small text-muted mb-0">Latest updates from school</p>
                            </div>
                        </div>
                        <div class="parent-announcement-viewport mt-2">
                            @forelse($latestAnnouncements ?? [] as $announcement)
                                <div class="announcement-card">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <strong>{{ $announcement->title }}</strong>
                                        <span
                                            class="announcement-date">{{ optional($announcement->created_at)->format('d M, Y') ?? '' }}</span>
                                    </div>
                                    <p class="announcement-desc mb-0">
                                        {{ \Illuminate\Support\Str::limit($announcement->description, 120) }}</p>
                                </div>
                            @empty
                                <div class="text-center py-4">
                                    <i class="bi bi-speaker text-muted" style="font-size: 2rem;"></i>
                                    <p class="text-muted mt-2 mb-0">No announcements available.</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            @push('css')
                <link rel="stylesheet" href="{{ asset('css/parent-dashboard.css') }}">
            @endpush

            @push('scripts')
                <script>
                    (function() {
                        const attendanceLabels = @json($attendanceWeekLabels ?? []);
                        const attendancePresent = @json($attendanceWeekPresent ?? []);
                        const attendanceAbsent = @json($attendanceWeekAbsent ?? []);
                        const performanceLabels = @json($performanceLabels ?? []);
                        const performanceData = @json($performanceData ?? []);
                        const canvas = document.getElementById('parentAttendanceChart');
                        const gradeCanvas = document.getElementById('parentGradeTrendChart');

                        function renderChart() {
                            if (!canvas || typeof Chart === 'undefined') return;
                            new Chart(canvas, {
                                type: 'bar',
                                data: {
                                    labels: attendanceLabels,
                                    datasets: [{
                                            label: 'Present',
                                            data: attendancePresent,
                                            backgroundColor: '#16a34a',
                                            borderRadius: 6,
                                            borderSkipped: false,
                                        },
                                        {
                                            label: 'Absent',
                                            data: attendanceAbsent,
                                            backgroundColor: '#ef4444',
                                            borderRadius: 6,
                                            borderSkipped: false,
                                        }
                                    ]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    plugins: {
                                        legend: {
                                            display: true,
                                            position: 'top',
                                            labels: {
                                                boxWidth: 12,
                                                usePointStyle: true,
                                                pointStyle: 'circle'
                                            }
                                        }
                                    },
                                    scales: {
                                        x: {
                                            stacked: false,
                                            grid: {
                                                display: false
                                            }
                                        },
                                        y: {
                                            beginAtZero: true,
                                            stacked: false,
                                            ticks: {
                                                precision: 0
                                            },
                                            grid: {
                                                color: '#e2e8f0'
                                            }
                                        }
                                    },
                                    barPercentage: 0.7,
                                    categoryPercentage: 0.6
                                }
                            });

                            if (gradeCanvas && performanceData.length) {
                                new Chart(gradeCanvas, {
                                    type: 'bar',
                                    data: {
                                        labels: performanceLabels,
                                        datasets: [{
                                            label: 'Average Percentage',
                                            data: performanceData,
                                            backgroundColor: 'rgba(58, 167, 255, 0.85)',
                                            borderColor: '#2a64cc',
                                            borderWidth: 1.5,
                                            borderRadius: 8,
                                            barThickness: 40
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: false
                                            },
                                            tooltip: {
                                                mode: 'index',
                                                intersect: false
                                            }
                                        },
                                        scales: {
                                            x: {
                                                grid: {
                                                    color: '#e4e8ef'
                                                }
                                            },
                                            y: {
                                                grid: {
                                                    color: '#e4e8ef'
                                                },
                                                beginAtZero: true,
                                                max: 100,
                                                title: {
                                                    display: true,
                                                    text: 'Percentage (%)'
                                                }
                                            }
                                        }
                                    }
                                });
                            }
                        }

                        if (typeof Chart === 'undefined') {
                            const script = document.createElement('script');
                            script.src = 'https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js';
                            script.onload = renderChart;
                            document.head.appendChild(script);
                        } else {
                            renderChart();
                        }
                    })();
                </script>
                <script>
                    (function() {
                        const examsViewport = document.getElementById('parentExamsViewport');
                        if (!examsViewport) return;

                        let scrollSpeed = 0.5;
                        let scrollPos = 0;

                        function autoScroll() {
                            scrollPos += scrollSpeed;
                            if (scrollPos >= examsViewport.scrollHeight - examsViewport.clientHeight) {
                                scrollPos = 0;
                            }
                            examsViewport.scrollTop = scrollPos;
                            requestAnimationFrame(autoScroll);
                        }

                        requestAnimationFrame(autoScroll);
                        examsViewport.addEventListener('mouseenter', () => scrollSpeed = 0);
                        examsViewport.addEventListener('mouseleave', () => scrollSpeed = 0.5);
                    })();
                </script>
            @endpush
        </div>
    @endsection
