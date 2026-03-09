@extends('layouts.admin')

@section('title', 'Admin Dashboard')

@section('content')
    @php
        $lineLabels = collect($attendanceWeekLabels ?? [])->values();
        $lineDataA = collect($attendancePresentWeekData ?? [])->values();
        $lineDataB = collect($attendanceAbsentWeekData ?? [])->values();
        $gradeLabels = collect($gradeClassLabels ?? [])->values();
        $gradeData = collect($gradeClassData ?? [])->values();
        $recentHomework = collect($recentHomework ?? [])->values();
        $topToppers = collect($topToppers ?? [])->values();
    @endphp


    <div class="adminx-dashboard">
        <div class="adminx-kpis">
            <a href="{{ route('student.attendance') }}" class="adminx-kpi-link" title="Go to Attendance">
                <div class="adminx-kpi-item is-highlight">
                    <small><i class="bi bi-mortarboard-fill me-1"></i>Daily Attendance</small>
                    <strong class="kpi-animated"
                        data-value="{{ (int) ($dailyAttendanceCount ?? 0) }}">{{ number_format((int) ($dailyAttendanceCount ?? 0)) }}</strong>
                </div>
            </a>
            <a href="{{ route('student.homework.list') }}" class="adminx-kpi-link" title="Go to Homework">
                <div class="adminx-kpi-item">
                    <small><i class="bi bi-person-badge-fill me-1"></i>Assign Homework</small>
                    <strong class="kpi-animated"
                        data-value="{{ (int) ($assignedHomeworkCount ?? 0) }}">{{ number_format((int) ($assignedHomeworkCount ?? 0)) }}</strong>
                </div>
            </a>

            <a href="{{ route('student.results') }}" class="adminx-kpi-link" title="Go to Performance">
                <div class="adminx-kpi-item">
                    <small><i class="bi bi-person-plus-fill me-1"></i>Today lecture</small>
                    <strong class="kpi-animated"
                        data-value="{{ (int) ($todaysLecturesCount ?? 0) }}">{{ number_format((int) ($todaysLecturesCount ?? 0)) }}</strong>
                </div>
            </a>
            <a href="{{ route('exams.schedule') }}" class="adminx-kpi-link" title="Go to Exams Overview">
                <div class="adminx-kpi-item">
                    <small><i class="bi bi-award-fill me-1"></i>Exam Grade</small>
                    <strong>{{ $academicAverage ?? 'B+' }}</strong>
                </div>
            </a>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="row g-3">
                    <div class="col-12">
                        <!-- Student Performance -->
                        <a href="{{ route('student.results') }}" class="card-clickable-link">
                            <div class="adminx-card p-3 mb-3 clickable-card">
                                <div class="adminx-card-head">
                                    <h5>Student Performance</h5>
                                    <p class="small text-muted">{{ !empty($performanceData) ? 'Avg percentage: ' . $latestExamName : 'No results yet' }}</p>
                                </div>
                                <div class="adminx-chart-wrap adminx-chart-wrap-bar"><canvas id="gradeTrendChart"></canvas></div>
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <!-- Student Attendance -->
                        <a href="{{ route('student.attendance') }}" class="card-clickable-link">
                            <div class="adminx-card p-3 mb-3 clickable-card">
                                <div class="adminx-card-head">
                                    <h5>Student Attendance</h5>
                                    <p class="text-muted small">Last 3 weeks</p>
                                </div>
                                @if(isset($attendanceSeries) && array_sum($attendanceSeries) > 0)
                                    <div class="adminx-chart-wrap-bar" style="height: 250px;"><canvas id="attendancebarChart"></canvas></div>
                                @else
                                    <div class="d-flex flex-column align-items-center justify-content-center py-5">
                                        <i class="bi bi-calendar-x text-muted mb-2" style="font-size: 2.5rem;"></i>
                                        <h6 class="text-muted small">No Data</h6>
                                    </div>
                                @endif
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <!-- Topper Performance -->
                        <div class="adminx-card p-3 mb-3">
                            <div class="adminx-card-head d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Top 3 Final Exam Toppers</h5>
                                <div class="text-muted small">Top 3 Students</div>
                            </div>
                            <div class="topper-summary-row mt-3">
                                @forelse($topToppers as $topper)
                                    <div class="topper-summary-card">
                                        <div class="topper-rank">
                                            <span class="topper-icon">{{ ['🥇','🥈','🥉'][$loop->index] ?? '🏅' }}</span>
                                            Rank {{ $loop->iteration }}
                                        </div>
                                        <div class="topper-details">
                                            <span class="topper-name">{{ $topper['name'] }}</span>
                                            <span class="topper-marks">Total: {{ $topper['total_obtained'] }} / {{ $topper['total_max'] }}</span>
                                        </div>
                                        <div class="topper-percentage">{{ $topper['percentage'] }}%</div>
                                    </div>
                                @empty
                                    <div class="text-center py-4 border rounded" style="border-style: dashed !important; background: #fafafa;">
                                        <p class="text-muted mb-0">No Final Exam Topper Data Available</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="row g-3">
                    <div class="col-12">
                        <!-- Exams Overview -->
                        <a href="{{ route('exams.schedule') }}" class="card-clickable-link">
                            <div class="adminx-card p-3 mb-3 clickable-card adminx-upcoming-card">
                                <div class="adminx-card-head d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Exams Overview</h5>
                                    <div class="text-muted small">3 Created & 3 Declared</div>
                                </div>
                                <div class="adminx-exams-viewport mt-2" id="examsViewport">
                                    <!-- Upcoming Exams Section -->
                                    <div class="exam-group-header d-flex align-items-center mb-2 px-1">
                                        <i class="bi bi-calendar-event me-2 text-primary"></i>
                                        <span class="fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: #1f43b5;">Created Exams (3 Max)</span>
                                    </div>
                                    @forelse($upcomingDashboardExams as $exam)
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

                                    <!-- Declaring/Declared Exams Section -->
                                    <div class="exam-group-header d-flex align-items-center mt-3 mb-2 px-1">
                                        <i class="bi bi-patch-check me-2 text-success"></i>
                                        <span class="fw-bold small text-uppercase" style="letter-spacing: 0.5px; color: #10b981;">Declared Exams (3 Max)</span>
                                    </div>
                                    @forelse($declaredDashboardExams as $exam)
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
                                </div>
                            </div>
                        </a>
                    </div>
                    <div class="col-12">
                        <!-- Recent Homework -->
                        <a href="{{ route('student.homework.list') }}" class="card-clickable-link">
                            <div class="adminx-card p-3 mb-3 clickable-card adminx-homework-card">
                                <div class="adminx-card-head d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0">Recent Homework</h5>
                                    <div class="text-muted small">Created & Submitted</div>
                                </div>
                                <div class="adminx-homework-viewport mt-2">
                                    @forelse($recentHomework as $hw)
                                        <div class="homework-card-modern">
                                            <div class="hw-icon-box {{ $hw['type'] === 'submitted' ? 'hw-icon-submitted' : ($hw['status'] === 'Overdue' ? 'hw-icon-overdue' : 'hw-icon-created') }}">
                                                <i class="bi {{ $hw['type'] === 'submitted' ? 'bi-check2-circle' : ($hw['status'] === 'Overdue' ? 'bi-exclamation-octagon' : 'bi-plus-circle') }}"></i>
                                            </div>
                                            <div class="hw-card-info">
                                                <strong>{{ $hw['title'] }}</strong>
                                                <p class="hw-subj-name mb-1">{{ $hw['subject'] }}</p>
                                                <div class="hw-dates">
                                                    <small><i class="bi bi-calendar-check me-1"></i>Assigned: {{ $hw['assigned_date'] }}</small><br>
                                                    @if($hw['type'] === 'submitted')
                                                        <small><i class="bi bi-send me-1"></i>Submitted: {{ $hw['submission_date'] }}</small>
                                                    @else
                                                        <small class="{{ $hw['status'] === 'Overdue' ? 'text-danger fw-bold' : '' }}">
                                                            <i class="bi bi-calendar-x me-1"></i>Due: {{ $hw['due_date'] }}
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="ms-auto">
                                                @if($hw['type'] === 'submitted')
                                                    <span class="hw-badge badge-submitted">Submitted</span>
                                                @elseif($hw['status'] === 'Overdue')
                                                    <span class="hw-badge badge-overdue">Overdue</span>
                                                @else
                                                    <span class="hw-badge badge-created">Created</span>
                                                @endif
                                            </div>
                                        </div>
                                    @empty
                                        <div class="text-center py-5">
                                            <i class="bi bi-journal-x text-muted" style="font-size: 2.5rem;"></i>
                                            <h6 class="text-muted mt-2">No Recent Homework Available</h6>
                                        </div>
                                    @endforelse
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>

        </div>

    </div>
@endsection

@push('css')
    <link rel="stylesheet" href="{{ asset('css/admindeshboard.css') }}">
    <link rel="stylesheet" href="{{ asset('css/student-dashboard.css') }}">
    <style>
        .adminx-chart-wrap-bar {
            min-height: 250px !important;
            height: 250px !important;
        }

        /* Clickable Cards Stylings */
        .card-clickable-link {
            text-decoration: none !important;
            color: inherit !important;
            display: block;
            height: 100%;
        }

        .adminx-card.clickable-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .adminx-card.clickable-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
            border-color: rgba(0, 0, 0, 0.1) !important;
        }
        #gradeTrendChart {
            height: 250px !important;
            width: 100% !important;
        }
        .adminx-exams-viewport {
            max-height: 420px;
            overflow-y: auto;
            padding-right: 8px;
            scrollbar-width: thin;
            scrollbar-color: #e2e8f0 transparent;
        }
        .adminx-exams-viewport::-webkit-scrollbar {
            width: 4px;
        }
        .adminx-exams-viewport::-webkit-scrollbar-thumb {
            background: #e2e8f0;
            border-radius: 10px;
        }
        .exam-card-modern {
            background: #fdfdfd;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 12px;
            border: 1px solid #f1f5f9;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            gap: 14px;
            position: relative;
        }
        .exam-card-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.06);
            border-color: #cbd5e1;
            background: #fff;
        }
        .exam-icon-box {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            flex-shrink: 0;
        }
        .exam-icon-upcoming {
            background: rgba(31, 67, 181, 0.08);
            color: #1f43b5;
        }
        .exam-icon-declared {
            background: rgba(16, 185, 129, 0.08);
            color: #10b981;
        }
        .exam-card-info {
            flex-grow: 1;
        }
        .exam-card-info strong {
            display: block;
            font-size: 0.95rem;
            color: #1e293b;
            margin-bottom: 2px;
        }
        .exam-card-info small {
            color: #64748b;
            font-size: 0.8rem;
        }
        .exam-badge {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-upcoming {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #dbeafe;
        }
        .badge-declared {
            background: #f0fdf4;
            color: #15803d;
            border: 1px solid #dcfce7;
        }

        /* Recent Homework Styles */
        .adminx-homework-viewport {
            max-height: 400px;
            overflow-y: auto;
            padding-right: 5px;
        }
        .homework-card-modern {
            display: flex;
            align-items: center;
            padding: 12px;
            background: #f8fafc;
            border-radius: 10px;
            margin-bottom: 10px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        .homework-card-modern:hover {
            background: #fff;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transform: translateY(-2px);
        }
        .hw-icon-box {
            width: 40px;
            height: 40px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 12px;
            flex-shrink: 0;
            font-size: 1.2rem;
        }
        .hw-icon-created { background: rgba(31, 67, 181, 0.1); color: #1f43b5; }
        .hw-icon-submitted { background: rgba(16, 185, 129, 0.1); color: #10b981; }
        .hw-icon-overdue { background: rgba(239, 68, 68, 0.1); color: #ef4444; }
        
        .hw-card-info strong {
            display: block;
            font-size: 0.9rem;
            color: #1e293b;
        }
        .hw-subj-name {
            font-size: 0.8rem;
            color: #64748b;
            font-weight: 600;
        }
        .hw-dates small {
            display: inline-block;
            font-size: 0.75rem;
            color: #94a3b8;
        }
        .hw-badge {
            font-size: 0.65rem;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .badge-created { background: #eff6ff; color: #1d4ed8; border: 1px solid #dbeafe; }
        .badge-submitted { background: #f0fdf4; color: #15803d; border: 1px solid #dcfce7; }
        .badge-overdue { background: #fef2f2; color: #dc2626; border: 1px solid #fee2e2; }

        /* Topper Performance Styles */
        .adminx-topper-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 15px;
        }
        .topper-card-horizontal {
            display: flex;
            align-items: center;
            padding: 14px;
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #eef2f6;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .topper-first-highlight {
            border: 2px solid #fbbf24;
            background: linear-gradient(to right, #ffffff, #fffbeb);
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.1);
        }
        .topper-card-horizontal:hover {
            transform: scale(1.01);
            box-shadow: 0 5px 15px rgba(0,0,0,0.04);
        }
        .topper-avatar-wrap {
            position: relative;
            margin-right: 15px;
            flex-shrink: 0;
        }
        .topper-img {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid #fff;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .topper-initial {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: #fff;
            font-size: 1.2rem;
            text-shadow: 0 1px 2px rgba(0,0,0,0.1);
        }
        .crown-icon {
            position: absolute;
            top: -8px;
            right: -5px;
            background: #fbbf24;
            color: #fff;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            border: 2px solid #fff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }
        .topper-info {
            flex-grow: 1;
        }
        .rank-badge-item {
            font-size: 0.7rem;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
            text-transform: uppercase;
        }
        .rank-gold { background: #fef3c7; color: #92400e; }
        .rank-silver { background: #f1f5f9; color: #475569; }
        .rank-bronze { background: #ffedd5; color: #9a3412; }
        
        .topper-stats .progress {
            background-color: #f1f5f9;
            border-radius: 10px;
            overflow: hidden;
        }
    </style>
@endpush

@push('scripts')
    <script>
        (function() {
            function loadScript(src, onLoad) {
                const s = document.createElement('script');
                s.src = src;
                s.async = true;
                s.onload = onLoad;
                document.head.appendChild(s);
            }

            function animateKpis() {
                const nodes = document.querySelectorAll('.kpi-animated');
                nodes.forEach((node) => {
                    const target = Number(node.dataset.value || 0);
                    const decimals = Number(node.dataset.decimals || 0);
                    const suffix = node.dataset.suffix || '';
                    const duration = 900;
                    const start = performance.now();

                    function draw(now) {
                        const progress = Math.min((now - start) / duration, 1);
                        const eased = 1 - Math.pow(1 - progress, 3);
                        const current = target * eased;
                        const text = decimals > 0 ?
                            current.toFixed(decimals) :
                            Math.round(current).toLocaleString();
                        node.textContent = text + suffix;
                        if (progress < 1) requestAnimationFrame(draw);
                    }

                    requestAnimationFrame(draw);
                });
            }

            function initCharts() {
                if (typeof Chart === 'undefined') return;

                const performanceLabels = @json($performanceLabels ?? []);
                const performanceData = @json($performanceData ?? []);
                
                const lineLabels = @json($lineLabels ?? []);
                const lineDataA = @json($lineDataA ?? []);
                const lineDataB = @json($lineDataB ?? []);

                const attendanceLineCanvas = document.getElementById('attendancebarChart');
                const gradeCanvas = document.getElementById('gradeTrendChart');
                const upcomingExamList = document.getElementById('upcomingExamList');
                const enrollmentCanvas = document.getElementById('enrollmentChart');
                const enrollmentShortLabels = [];
                const enrollmentData = [];
                const enrollmentLabels = [];

                const grid = {
                    color: '#e4e8ef'
                };

                const attendanceLabels = @json($attendanceLabels ?? []);
                const weeklyAttendancePresent = @json($weeklyAttendancePresent ?? []);
                const weeklyAttendanceAbsent = @json($weeklyAttendanceAbsent ?? []);

                const examsViewport = document.getElementById('examsViewport');

                if (examsViewport && examsViewport.scrollHeight > examsViewport.clientHeight) {
                    let scrollSpeed = 0.5;
                    let scrollPos = 0;
                    
                    function autoScroll() {
                        scrollPos += scrollSpeed;
                        if (scrollPos >= examsViewport.scrollHeight / 2) {
                            scrollPos = 0;
                        }
                        examsViewport.scrollTop = scrollPos;
                        requestAnimationFrame(autoScroll);
                    }

                    // Duplicate content for seamless loop
                    examsViewport.innerHTML += examsViewport.innerHTML;
                    requestAnimationFrame(autoScroll);

                    // Pause on hover
                    examsViewport.addEventListener('mouseenter', () => scrollSpeed = 0);
                    examsViewport.addEventListener('mouseleave', () => scrollSpeed = 0.5);
                }

                if (attendanceLineCanvas) {
                    new Chart(attendanceLineCanvas, {
                        type: 'bar',
                        data: {
                            labels: attendanceLabels,
                            datasets: [
                                {
                                    label: 'Present',
                                    data: weeklyAttendancePresent,
                                    backgroundColor: '#22c55e',
                                    borderRadius: 6,
                                    barPercentage: 0.55,
                                    categoryPercentage: 0.55
                                },
                                {
                                    label: 'Absent',
                                    data: weeklyAttendanceAbsent,
                                    backgroundColor: '#f87171',
                                    borderRadius: 6,
                                    barPercentage: 0.55,
                                    categoryPercentage: 0.55
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    labels: {
                                        padding: 8,
                                        boxWidth: 12
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (context) => `${context.dataset.label}: ${context.parsed.y}`
                                    }
                                }
                            },
                            scales: {
                                x: {
                                    grid
                                },
                                y: {
                                    grid,
                                    beginAtZero: true,
                                    ticks: {
                                        precision: 0
                                    },
                                    title: {
                                        display: true,
                                        text: 'Days'
                                    }
                                }
                            }
                        }
                    });
                }

                if (gradeCanvas) {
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
                                    grid
                                },
                                y: {
                                    grid,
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

                if (enrollmentCanvas) {
                    new Chart(enrollmentCanvas, {
                        type: 'pie',
                        data: {
                            labels: enrollmentShortLabels.length ? enrollmentShortLabels : ['No Data'],
                            datasets: [{
                                data: enrollmentData.length ? enrollmentData : [1],
                                backgroundColor: ['#1f3fa8', '#55b6ec', '#6fd9c3'],
                                borderColor: '#f8f9fb',
                                borderWidth: 2
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'bottom',
                                    maxHeight: 58,
                                    labels: {
                                        boxWidth: 10,
                                        font: {
                                            size: 10
                                        },
                                        usePointStyle: true,
                                        pointStyle: 'rectRounded',
                                        padding: 12,
                                        generateLabels: (chart) => {
                                            const labels = chart.data.labels || [];
                                            const values = chart.data.datasets?.[0]?.data || [];
                                            const colors = chart.data.datasets?.[0]?.backgroundColor || [];
                                            return labels.map((label, idx) => ({
                                                text: `${label} (${Number(values[idx] || 0)})`,
                                                fillStyle: colors[idx] || '#94a3b8',
                                                strokeStyle: colors[idx] || '#94a3b8',
                                                hidden: false,
                                                index: idx
                                            }));
                                        }
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: (context) => {
                                            const value = Number(context.parsed || 0);
                                            const fullLabel = enrollmentLabels[context.dataIndex] || context
                                                .label;
                                            return `${fullLabel}: ${value} students`;
                                        }
                                    }
                                }
                            }
                        },
                        plugins: [{
                            id: 'pieSliceLabels',
                            afterDatasetsDraw(chart) {
                                const {
                                    ctx
                                } = chart;
                                const dataset = chart.data.datasets[0];
                                const meta = chart.getDatasetMeta(0);
                                if (!dataset || !meta || !meta.data?.length) return;

                                const values = (dataset.data || []).map((v) => Number(v || 0));
                                const total = values.reduce((sum, v) => sum + v, 0);
                                if (total <= 0) return;

                                ctx.save();
                                ctx.font = '700 12px Manrope, Segoe UI, sans-serif';
                                ctx.fillStyle = '#ffffff';
                                ctx.textAlign = 'center';
                                ctx.textBaseline = 'middle';

                                meta.data.forEach((arc, idx) => {
                                    const value = values[idx] || 0;
                                    if (value <= 0) return;
                                    const label = String(chart.data.labels?.[idx] || '');
                                    const shortLabel = label.includes('High School') ?
                                        'High' :
                                        (label.includes('Middle School') ? 'Middle' : 'Elementary');
                                    const pos = arc.tooltipPosition();
                                    ctx.fillText(shortLabel, pos.x, pos.y - 7);
                                    ctx.fillText(String(value), pos.x, pos.y + 8);
                                });

                                ctx.restore();
                            }
                        }]
                    });
                }
            }

            animateKpis();

            if (typeof Chart !== 'undefined') {
                initCharts();
                return;
            }

            loadScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', function () {
                if (typeof Chart !== 'undefined') {
                    initCharts();
                    return;
                }
                loadScript('https://unpkg.com/chart.js@4.4.1/dist/chart.umd.min.js', function () {
                    initCharts();
                });
            });
        })();
    </script>
@endpush
