@extends('layouts.admin')

@section('title', 'Teacher Dashboard')

@push('css')
    <link rel="stylesheet" href="{{ asset('css/teacher-dashboard.css') }}">
@endpush

@section('content')
    @php
        $performanceLabels = collect($classAttendanceLabels ?? [])->values();
        $studyData = collect($classAttendancePresentData ?? [])->values();
        $assessmentData = collect($classAttendanceAbsentData ?? [])->values();
        if ($performanceLabels->isEmpty()) {
            $performanceLabels = collect(['Std 5-A', 'Std 6-B', 'Std 7-A', 'Std 8-C'])->values();
            $studyData = collect([28, 24, 31, 26])->values();
            $assessmentData = collect([6, 5, 4, 7])->values();
        }

        $teacherAssignedClasses = (int) ($assignedClassesCount ?? 0);
        $teacherStudents = (int) ($myStudentsCount ?? 0);
        $teacherLecturesToday = (int) ($todaysLecturesCount ?? 0);
        $teacherAttendanceStatus = (string) ($attendanceStatusSummary ?? '0/0 Completed');
        $teacherPendingReview = (int) ($pendingReviewCount ?? 0);
        $teacherTopCards = collect($teacherTopCards ?? [])->values();

        $teacherTodaySchedule = collect($todaySchedule ?? [])->values();
        $teacherMyClasses = collect($myClassRows ?? [])->values();
        $teacherRecentSubmissions = collect($recentSubmissions ?? [])->values();
        $teacherAnnouncements = collect($latestAnnouncements ?? [])->values();
        $teacherQuickActions = collect($quickActions ?? [])->values();
        $teacherActionRequired = collect($actionRequired ?? [])->values();
        $teacherTopStudents = collect($topStudents ?? [])->values();
        $teacherHomeworkClassLabels = collect($homeworkClassLabels ?? [])->values();
        $teacherHomeworkClassSubmitted = collect($homeworkClassSubmittedData ?? [])->values();
        $teacherHomeworkClassPending = collect($homeworkClassPendingData ?? [])->values();
        $teacherHomeworkPendingTotal = (int) $teacherHomeworkClassPending->sum();
        $teacherActiveHomework = (int) ($activeHomeworkCount ?? 0);
        $teacherAnnouncementsCount = (int) $teacherAnnouncements->count();
        $teacherMyClassCount = (int) $teacherMyClasses->count();
        $teacherTodayScheduleCount = (int) $teacherTodaySchedule->count();
    @endphp

    <div class="td2-shell">
        <div class="td2-top">
            @foreach ($teacherTopCards as $card)
                <a href="{{ route($card['route']) }}" class="td2-top-link">
                    <div class="td2-top-card c{{ ($loop->index % 4) + 1 }}">
                        <div class="td2-top-head">
                            <i class="bi {{ $card['icon'] ?? 'bi-grid' }}"></i>
                            <span class="td2-top-title">{{ $card['label'] ?? '-' }}</span>
                        </div>
                        <strong class="td2-top-value">{{ (int) ($card['value'] ?? 0) }}</strong>
                    </div>
                </a>
            @endforeach
        </div>

        <div class="td2-main">
            <div class="td2-card td2-performance">
                <div class="td2-head">
                    <h6>Today Present vs Absent (Assigned Classes)</h6>
                    <a href="#">View All</a>
                </div>
                <canvas id="tdStudentPerformance"></canvas>
            </div>
            <div class="td2-card td2-attendance">
                <div class="td2-head">
                    <h6>Today's Lectures</h6>
                    <a href="#">View All</a>
                </div>
                <div class="td2-lecture-meta">
                    <span>{{ $teacherLecturesToday }} lectures today</span>
                </div>
                @if ($teacherTodaySchedule->isNotEmpty())
                    <div class="td2-lecture-scroll">
                        <div class="td2-lecture-track">
                            <div class="td2-lecture-group">
                                @foreach ($teacherTodaySchedule as $lecture)
                                    <article class="td2-lecture-item">
                                        <div class="td2-lecture-title">{{ $lecture['subject'] }}</div>
                                        <div class="td2-lecture-sub">{{ $lecture['class'] }} | Room {{ $lecture['room'] }}
                                        </div>
                                        <div class="td2-lecture-time">{{ $lecture['time'] }}</div>
                                    </article>
                                @endforeach
                            </div>
                            <div class="td2-lecture-group" aria-hidden="true">
                                @foreach ($teacherTodaySchedule as $lecture)
                                    <article class="td2-lecture-item">
                                        <div class="td2-lecture-title">{{ $lecture['subject'] }}</div>
                                        <div class="td2-lecture-sub">{{ $lecture['class'] }} | Room {{ $lecture['room'] }}
                                        </div>
                                        <div class="td2-lecture-time">{{ $lecture['time'] }}</div>
                                    </article>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @else
                    <div class="td2-lecture-empty">No lectures scheduled for today.</div>
                @endif
            </div>
        </div>

        <div class="td2-bottom td2-bottom-pro">



            <div class="td2-card td2-submissions td2-panel td2-panel-submissions">
                <div class="td2-head">
                    <div class="td2-head-main">
                        <h6>Recent Submissions</h6>
                        <small>Latest homework activity feed</small>
                    </div>
                    <a href="#">View All</a>
                </div>
                <ul class="td2-sub-list">
                    @forelse ($teacherRecentSubmissions as $row)
                        <li>
                            <div>
                                <strong>{{ $row['student'] }}</strong>
                                <small>{{ $row['homework'] }}</small>
                            </div>
                            <span>{{ $row['submitted'] }}</span>
                        </li>
                    @empty
                        <li class="empty">No recent submissions.</li>
                    @endforelse
                </ul>
            </div>

            <div class="td2-card td2-panel td2-homework-pipeline-card">
                <div class="td2-head">
                    <div class="td2-head-main">
                        <h6>Homework Pipeline by Class</h6>
                        <small>Submitted vs pending workload</small>
                    </div>
                </div>
                <div class="td2-homework-pipeline-chart">
                    <canvas id="tdHomeworkClassChart"></canvas>
                </div>
            </div>
        </div>

        <div class="td2-analytics">
            <div class="td2-card td2-panel td2-analytics-card">
                <div class="td2-head">
                    <div class="td2-head-main">
                        <h6>Project Modules Snapshot</h6>
                        <small>Same style blocks like admin dashboard</small>
                    </div>
                </div>
                <div class="td2-module-grid">
                    <article class="td2-module-card is-attendance">
                        <div class="td2-module-head">
                            <h6>Attendance</h6>
                            <span class="td2-module-badge">Live</span>
                        </div>
                        <div class="td2-module-value">{{ $teacherAttendanceStatus }}</div>
                        <ul class="td2-module-meta">
                            <li><span>Assigned Classes</span><strong>{{ $teacherAssignedClasses }}</strong></li>
                            <li><span>Today's Lectures</span><strong>{{ $teacherLecturesToday }}</strong></li>
                            <li><span>Scheduled Today</span><strong>{{ $teacherTodayScheduleCount }}</strong></li>
                        </ul>
                        <a href="{{ route('teacher.attendance.mark') }}" class="td2-module-link">Open Attendance</a>
                    </article>
                    <article class="td2-module-card is-homework">
                        <div class="td2-module-head">
                            <h6>Homework</h6>
                            <span class="td2-module-badge">Review</span>
                        </div>
                        <div class="td2-module-value">{{ $teacherHomeworkPendingTotal }}</div>
                        <ul class="td2-module-meta">
                            <li><span>Pending Reviews</span><strong>{{ $teacherPendingReview }}</strong></li>
                            <li><span>Active Homework</span><strong>{{ $teacherActiveHomework }}</strong></li>
                            <li><span>Recent Submissions</span><strong>{{ $teacherRecentSubmissions->count() }}</strong></li>
                        </ul>
                        <a href="{{ route('teacher.homework.list') }}" class="td2-module-link">Open Homework</a>
                    </article>
                    <article class="td2-module-card is-exams">
                        <div class="td2-module-head">
                            <h6>Exams</h6>
                            <span class="td2-module-badge">Plan</span>
                        </div>
                        <div class="td2-module-value">{{ $teacherMyClassCount }}</div>
                        <ul class="td2-module-meta">
                            <li><span>Classes Handled</span><strong>{{ $teacherMyClassCount }}</strong></li>
                            <li><span>Announcements</span><strong>{{ $teacherAnnouncementsCount }}</strong></li>
                            <li><span>Quick Actions</span><strong>{{ $teacherQuickActions->count() }}</strong></li>
                        </ul>
                        <a href="{{ route('teacher.exams.schedule') }}" class="td2-module-link">Open Exams</a>
                    </article>
                </div>
            </div>
        </div>

        <div class="td2-bottom td2-bottom-pro td2-bottom-pro-extended">
            <div class="td2-card td2-panel td2-panel-actions">
                <div class="td2-head">
                    <div class="td2-head-main">
                        <h6>Quick Actions</h6>
                        <small>Daily teacher workflow shortcuts</small>
                    </div>
                </div>
                <div class="td2-action-grid">
                    @forelse ($teacherQuickActions as $action)
                        <a href="{{ $action['url'] ?? '#' }}" class="td2-action-btn">
                            <i class="bi {{ $action['icon'] ?? 'bi-lightning-charge' }}"></i>
                            <span>{{ $action['label'] ?? '-' }}</span>
                        </a>
                    @empty
                        <div class="td2-req-empty">No quick actions available.</div>
                    @endforelse
                </div>
            </div>

            <div class="td2-card td2-panel">
                <div class="td2-action-required">
                    <h6>Action Required</h6>
                    <ul class="td2-action-required-list">
                        @forelse ($teacherActionRequired as $item)
                            <li>
                                <a href="{{ $item['url'] ?? '#' }}" class="td2-req-link">
                                    <div class="td2-req-main">
                                        <strong>{{ $item['label'] ?? '-' }}</strong>
                                        <small>{{ $item['hint'] ?? '' }}</small>
                                    </div>
                                    <span
                                        class="td2-req-pill is-{{ $item['severity'] ?? 'low' }}">{{ (int) ($item['count'] ?? 0) }}</span>
                                </a>
                            </li>
                        @empty
                            <li class="td2-req-empty">No pending actions right now.</li>
                        @endforelse
                    </ul>
                </div>
            </div>

            <div class="td2-card td2-panel td2-panel-classes">
                <div class="td2-head">
                    <div class="td2-head-main">
                        <h6>Class Toppers</h6>
                        <small>Simple class-wise topper list</small>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 td2-class-table">
                        <thead>
                            <tr>
                                <th>Class</th>
                                <th>Topper</th>
                                <th>Avg %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teacherTopStudents->take(3) as $row)
                                <tr>
                                    <td>{{ data_get($row, 'class_name', '-') }}</td>
                                    <td>{{ data_get($row, 'student_name', '-') }}</td>
                                    <td><span class="td2-metric-chip">{{ number_format((float) data_get($row, 'avg_pct', 0), 1) }}%</span></td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-3">No topper data found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="td2-lower">
            <div class="td2-card td2-table">
                <div class="td2-head">
                    <h6>Today's Time Table</h6>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Class</th>
                                <th>Subject</th>
                                <th>Room</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($teacherTodaySchedule as $row)
                                <tr>
                                    <td>{{ $row['time'] }}</td>
                                    <td>{{ $row['class'] }}</td>
                                    <td>{{ $row['subject'] }}</td>
                                    <td>{{ $row['room'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-3">No timetable for today.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="td2-card td2-notice">
                <div class="td2-head">
                    <h6>Announcements</h6>
                    <a href="#">View All</a>
                </div>
                <ul class="td2-notice-list">
                    @forelse ($teacherAnnouncements as $announcement)
                        <li>
                            <strong>{{ $announcement->title }}</strong>
                            <small>{{ \Illuminate\Support\Str::limit(strip_tags((string) $announcement->message), 90) }}</small>
                        </li>
                    @empty
                        <li class="empty">No announcements.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
@endsection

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

            function initCharts() {
                if (typeof Chart === 'undefined') return;

                const performanceLabels = @json($performanceLabels);
                const studyData = @json($studyData);
                const assessmentData = @json($assessmentData);
                const homeworkClassLabels = @json($teacherHomeworkClassLabels);
                const homeworkClassSubmitted = @json($teacherHomeworkClassSubmitted);
                const homeworkClassPending = @json($teacherHomeworkClassPending);
                const perf = document.getElementById('tdStudentPerformance');
                const hwClassCanvas = document.getElementById('tdHomeworkClassChart');
                if (perf) {
                    new Chart(perf, {
                        type: 'bar',
                        data: {
                            labels: performanceLabels,
                            datasets: [{
                                    label: 'Present',
                                    data: studyData,
                                    backgroundColor: '#5b6bfa',
                                    borderRadius: 4,
                                    categoryPercentage: 0.62,
                                    barPercentage: 0.9
                                },
                                {
                                    label: 'Absent',
                                    data: assessmentData,
                                    backgroundColor: '#f9b8c7',
                                    borderRadius: 4,
                                    categoryPercentage: 0.62,
                                    barPercentage: 0.9
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'start'
                                },
                                tooltip: {
                                    enabled: true
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#eef2f8'
                                    }
                                }
                            }
                        }
                    });
                }

                if (hwClassCanvas) {
                    new Chart(hwClassCanvas, {
                        type: 'bar',
                        data: {
                            labels: homeworkClassLabels,
                            datasets: [{
                                    label: 'Submitted',
                                    data: homeworkClassSubmitted,
                                    backgroundColor: '#3b82f6',
                                    borderRadius: 8,
                                    categoryPercentage: 0.7,
                                    barPercentage: 0.78
                                },
                                {
                                    label: 'Pending',
                                    data: homeworkClassPending,
                                    backgroundColor: '#f59e0b',
                                    borderRadius: 8,
                                    categoryPercentage: 0.7,
                                    barPercentage: 0.78
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    position: 'top',
                                    align: 'end'
                                }
                            },
                            scales: {
                                x: {
                                    grid: {
                                        display: false
                                    }
                                },
                                y: {
                                    beginAtZero: true,
                                    grid: {
                                        color: '#eef2f8'
                                    }
                                }
                            }
                        }
                    });
                }
            }

            if (typeof Chart !== 'undefined') return initCharts();
            loadScript('https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js', initCharts);
        })();
    </script>
@endpush
