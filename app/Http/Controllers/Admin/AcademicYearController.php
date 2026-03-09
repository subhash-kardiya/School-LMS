<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\AcademicYear;
use App\Services\PromotionEngine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

// app/Http/Controllers/Admin/AcademicYearController.php

class AcademicYearController extends Controller
{
    private function isPromotionAjax(Request $request): bool
    {
        return $request->ajax() || $request->expectsJson() || $request->wantsJson();
    }

    private function validateAcademicYearPayload(Request $request, ?AcademicYear $currentYear = null): array
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'regex:/^\d{4}-\d{4}$/',
                Rule::unique('academic_years', 'name')->ignore($currentYear?->id),
            ],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
        ], [
            'name.required' => 'Academic year name is required.',
            'name.regex' => 'Academic year name must be in YYYY-YYYY format (example: 2025-2026).',
            'name.unique' => 'This academic year name already exists.',
            'start_date.required' => 'Start date is required.',
            'start_date.date' => 'Start date must be a valid date.',
            'end_date.required' => 'End date is required.',
            'end_date.date' => 'End date must be a valid date.',
            'end_date.after' => 'End date must be after start date.',
        ]);

        [$nameStartYear, $nameEndYear] = array_map('intval', explode('-', (string) $data['name']));
        if ($nameEndYear !== ($nameStartYear + 1)) {
            throw ValidationException::withMessages([
                'name' => 'Academic year must be continuous and exactly one year apart (example: 2025-2026).',
            ]);
        }

        $startDate = Carbon::parse((string) $data['start_date'])->startOfDay();
        $endDate = Carbon::parse((string) $data['end_date'])->startOfDay();

        $totalDays = $startDate->diffInDays($endDate) + 1;
        if ($totalDays < 300 || $totalDays > 370) {
            throw ValidationException::withMessages([
                'end_date' => 'Academic year duration must be realistic (between 300 and 370 days).',
            ]);
        }

        $overlap = AcademicYear::query()
            ->when($currentYear, fn($q) => $q->where('id', '!=', $currentYear->id))
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->first(['name', 'start_date', 'end_date']);

        if ($overlap) {
            throw ValidationException::withMessages([
                'start_date' => 'Date range overlaps with existing academic year ' . $overlap->name
                    . ' (' . $overlap->start_date . ' to ' . $overlap->end_date . ').',
            ]);
        }

        return $data;
    }

    private function hasLinkedRecords(int $academicYearId): bool
    {
        $tables = [
            'classes',
            'students',
            'timetables',
            'homeworks',
            'exams',
            'certificates',
        ];

        foreach ($tables as $table) {
            if (
                Schema::hasTable($table)
                && Schema::hasColumn($table, 'academic_year_id')
                && DB::table($table)->where('academic_year_id', $academicYearId)->exists()
            ) {
                return true;
            }
        }

        return false;
    }

    public function index(Request $request) {
        if ($request->ajax()) {
            $query = AcademicYear::latest();
            return datatables()->of($query)
                ->addIndexColumn()
                ->addColumn('status', function ($row) {
                    $active = $row->is_active ? '<span class="badge bg-success">Active</span>' : '<span class="badge bg-light text-dark">Inactive</span>';
                    $locked = $row->is_locked ? '<span class="badge bg-danger ms-1">Locked</span>' : '<span class="badge bg-light text-dark ms-1">Open</span>';
                    return $active . $locked;
                })
                ->addColumn('action', function ($row) {
                    $setInactive = $row->is_active ? '<a href="' . route('academic.year.inactive', $row->id) . '"
                            class="btn-action btn-delete-soft js-confirm-link"
                            title="Set Inactive"
                            data-confirm-title="Set Inactive"
                            data-confirm-message="Set this academic year inactive?"
                            data-confirm-class="btn btn-warning">
                                <i class="fas fa-toggle-off"></i>
                            </a>' : '';

                    $setActive = (!$row->is_active && !$row->is_locked) ? '<a href="' . route('academic.year.active', $row->id) . '"
                            class="btn-action btn-edit-soft js-confirm-link"
                            title="Set Active"
                            data-confirm-title="Set Active"
                            data-confirm-message="Set this academic year active?"
                            data-confirm-class="btn btn-success">
                                <i class="fas fa-check"></i>
                            </a>' : '';
                    $lockToggle = $row->is_active ? '' : ($row->is_locked
                        ? '<a href="' . route('academic.year.unlock', $row->id) . '"
                            class="btn-action btn-edit-soft js-confirm-link"
                            title="Unlock"
                            data-confirm-title="Unlock Year"
                            data-confirm-message="Unlock this academic year?"
                            data-confirm-class="btn btn-success">
                                <i class="fas fa-unlock"></i>
                           </a>'
                        : '<a href="' . route('academic.year.lock', $row->id) . '"
                            class="btn-action btn-delete-soft js-confirm-link"
                            title="Lock"
                            data-confirm-title="Lock Year"
                            data-confirm-message="Lock this academic year?"
                            data-confirm-class="btn btn-warning">
                                <i class="fas fa-lock"></i>
                           </a>');

                    $editButton = $row->is_locked ? '' : '<a href="' . route('academic.year.edit', $row->id) . '"
                            class="btn-action btn-edit-soft"
                            title="Edit">
                                <i class="fas fa-pen"></i>
                            </a>';

                    return '<div class="d-flex justify-content-end">
                            ' . $setInactive . '
                            ' . $setActive . '
                            ' . $lockToggle . '
                            ' . $editButton . '
                        </div>';
                })
                ->rawColumns(['action', 'status', 'DT_RowIndex'])
                ->make(true);
        }
        return view('academic-year.index');
    }

    public function create()
    {
        return view('academic-year.create');
    }

    public function store(Request $request) {
        $validated = $this->validateAcademicYearPayload($request);

        AcademicYear::create($validated);
        return redirect()->route('academic.year.index')->with('success','Academic Year Added');
    }

    public function setActive($id) {
        $year = AcademicYear::findOrFail($id);
        if ($year->is_locked) {
            return back()->with('error', 'Locked academic year cannot be set active.');
        }
        DB::transaction(function () use ($year, $id) {
            AcademicYear::where('id', '!=', $id)->update(['is_active' => 0]);
            $year->update(['is_active' => 1, 'is_locked' => 0]);
        });

        session([
            'selected_academic_year_id' => $year->id,
            'selected_class_id' => null,
            'selected_section_id' => null,
        ]);
        return back()->with('success', 'Academic year set active. Other years are now inactive.');
    }

    public function runPromotionFromSettings(Request $request)
    {
        $validated = $request->validate([
            'from_academic_year_id' => 'required|exists:academic_years,id',
            'to_academic_year_id' => 'required|exists:academic_years,id|different:from_academic_year_id',
        ], [
            'from_academic_year_id.required' => 'Source academic year is required.',
            'from_academic_year_id.exists' => 'Source academic year not found.',
            'to_academic_year_id.required' => 'Target academic year is required.',
            'to_academic_year_id.exists' => 'Target academic year not found.',
            'to_academic_year_id.different' => 'Source and target academic year cannot be the same.',
        ]);

        try {
            $engine = new PromotionEngine();
            $result = null;
            DB::transaction(function () use ($validated, $engine, &$result) {
                $result = $engine->run(
                    (int) $validated['from_academic_year_id'],
                    (int) $validated['to_academic_year_id']
                );
            });
            $summary = $result['summary'] ?? [];
        } catch (ValidationException $e) {
            $message = (string) collect($e->errors())->flatten()->first();
            \Illuminate\Support\Facades\Log::error('Validation error during promotion: ' . $message, [
                'validated_data' => $validated,
                'exception' => $e
            ]);
            $friendly = $message !== ''
                ? ('Promotion could not be completed: ' . $message)
                : 'Promotion could not be completed because required checks failed.';
            if ($this->isPromotionAjax($request)) {
                return response()->json([
                    'message' => $friendly,
                ], 422);
            }
            return back()->with('error', $friendly);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Database error during promotion', [
                'error_message' => $e->getMessage(),
                'stack_trace' => $e->getTraceAsString(),
                'validated_data' => $validated
            ]);
            if ($this->isPromotionAjax($request)) {
                return response()->json([
                    'message' => 'Promotion process failed while saving data. Please check class/section setup and try again.',
                ], 500);
            }
            return back()->with(
                'error',
                'Promotion process failed while saving data. Please check class/section setup and try again.'
            );
        }

        $fromYear = AcademicYear::find((int) $validated['from_academic_year_id']);
        $toYear = AcademicYear::find((int) $validated['to_academic_year_id']);

        $rows = DB::table('student_promotions as sp')
            ->leftJoin('classes as fc', 'fc.id', '=', 'sp.from_class_id')
            ->leftJoin('sections as fs', 'fs.id', '=', 'sp.from_section_id')
            ->leftJoin('classes as tc', 'tc.id', '=', 'sp.to_class_id')
            ->leftJoin('sections as ts', 'ts.id', '=', 'sp.to_section_id')
            ->where('sp.from_academic_year_id', (int) $validated['from_academic_year_id'])
            ->where('sp.to_academic_year_id', (int) $validated['to_academic_year_id'])
            ->orderByRaw("FIELD(sp.decision, 'promoted','detained','graduated','skipped')")
            ->orderBy('sp.student_name')
            ->select([
                'sp.student_name',
                'sp.roll_no',
                'sp.result_status',
                'sp.decision',
                'sp.message',
                'fc.name as from_class_name',
                'fs.name as from_section_name',
                'tc.name as to_class_name',
                'ts.name as to_section_name',
            ])
            ->get()
            ->map(function ($row) {
                $decisionMap = [
                    'promoted' => 'Promoted',
                    'detained' => 'Detained',
                    'graduated' => 'Promoted',
                    'skipped' => 'Skipped',
                ];

                $resultMap = [
                    'pass' => 'Pass',
                    'fail' => 'Fail',
                    'unknown' => 'N/A',
                ];

                $row->decision_label = $decisionMap[$row->decision] ?? ucfirst((string) $row->decision);
                $row->result_label = $resultMap[$row->result_status] ?? strtoupper((string) $row->result_status);
                $row->from_label = trim((string) ($row->from_class_name ?? '')) !== ''
                    ? trim((string) $row->from_class_name) . ' - ' . trim((string) ($row->from_section_name ?? '-'))
                    : '-';
                $row->to_label = trim((string) ($row->to_class_name ?? '')) !== ''
                    ? trim((string) $row->to_class_name) . ' - ' . trim((string) ($row->to_section_name ?? '-'))
                    : '-';
                return $row;
            });

        $message = 'Promotion completed. ' . (int) ($summary['promoted'] ?? 0)
            . ' students promoted out of ' . (int) ($summary['total'] ?? 0) . '.';
        $reportUrl = route('settings.promotion.report.print', [
            'from_academic_year_id' => (int) $validated['from_academic_year_id'],
            'to_academic_year_id' => (int) $validated['to_academic_year_id'],
        ]);

        if ($this->isPromotionAjax($request)) {
            return response()->json([
                'message' => $message,
                'summary' => $summary,
                'report_url' => $reportUrl,
                'from_year_name' => (string) ($fromYear->name ?? ''),
                'to_year_name' => (string) ($toYear->name ?? ''),
            ]);
        }

        return back()->with('success', $message)->with('promotion_report_url', $reportUrl);
    }

    public function promotionReportPrint(Request $request)
    {
        $validated = $request->validate([
            'from_academic_year_id' => 'required|exists:academic_years,id',
            'to_academic_year_id' => 'required|exists:academic_years,id',
        ]);

        $fromYear = AcademicYear::find((int) $validated['from_academic_year_id']);
        $toYear = AcademicYear::find((int) $validated['to_academic_year_id']);

        $rows = DB::table('student_promotions as sp')
            ->leftJoin('classes as fc', 'fc.id', '=', 'sp.from_class_id')
            ->leftJoin('sections as fs', 'fs.id', '=', 'sp.from_section_id')
            ->leftJoin('classes as tc', 'tc.id', '=', 'sp.to_class_id')
            ->leftJoin('sections as ts', 'ts.id', '=', 'sp.to_section_id')
            ->where('sp.from_academic_year_id', (int) $validated['from_academic_year_id'])
            ->where('sp.to_academic_year_id', (int) $validated['to_academic_year_id'])
            ->orderByRaw("FIELD(sp.decision, 'promoted','detained','graduated','skipped')")
            ->orderBy('sp.student_name')
            ->select([
                'sp.student_name',
                'sp.roll_no',
                'sp.result_status',
                'sp.decision',
                'sp.message',
                'fc.name as from_class_name',
                'fs.name as from_section_name',
                'tc.name as to_class_name',
                'ts.name as to_section_name',
            ])
            ->get()
            ->map(function ($row) {
                $decisionMap = [
                    'promoted' => 'Promoted',
                    'detained' => 'Detained',
                    'graduated' => 'Promoted',
                    'skipped' => 'Skipped',
                ];

                $resultMap = [
                    'pass' => 'Pass',
                    'fail' => 'Fail',
                    'unknown' => 'N/A',
                ];

                $row->decision_label = $decisionMap[$row->decision] ?? ucfirst((string) $row->decision);
                $row->result_label = $resultMap[$row->result_status] ?? strtoupper((string) $row->result_status);
                $row->from_label = trim((string) ($row->from_class_name ?? '')) !== ''
                    ? trim((string) $row->from_class_name) . ' - ' . trim((string) ($row->from_section_name ?? '-'))
                    : '-';
                $row->to_label = trim((string) ($row->to_class_name ?? '')) !== ''
                    ? trim((string) $row->to_class_name) . ' - ' . trim((string) ($row->to_section_name ?? '-'))
                    : '-';
                return $row;
            });

        $summary = [
            'total' => (int) $rows->count(),
            'promoted' => (int) $rows->where('decision', 'promoted')->count(),
            'detained' => (int) $rows->where('decision', 'detained')->count(),
            'graduated' => (int) $rows->where('decision', 'graduated')->count(),
            'skipped' => (int) $rows->where('decision', 'skipped')->count(),
        ];

        return view('academic-year.promotion-report-print', [
            'summary' => $summary,
            'rows' => $rows,
            'fromYear' => $fromYear,
            'toYear' => $toYear,
            'generatedAt' => now(),
        ]);
    }

    public function promotionStatus(Request $request)
    {
        $validated = $request->validate([
            'from_academic_year_id' => 'nullable|exists:academic_years,id',
            'to_academic_year_id' => 'nullable|exists:academic_years,id',
        ]);

        $engine = new PromotionEngine();
        $state = $engine->describePreconditions(
            $validated['from_academic_year_id'] ?? null,
            $validated['to_academic_year_id'] ?? null
        );

        return response()->json($state);
    }

    public function setInactive($id)
    {
        $year = AcademicYear::findOrFail($id);
        if (!$year->is_active) {
            return back()->with('error', 'Academic year is already inactive.');
        }

        $year->update(['is_active' => 0]);
        session()->forget(['selected_academic_year_id', 'selected_class_id', 'selected_section_id']);

        return back()->with('success', 'Academic year set inactive.');
    }

    public function edit($id)
    {
        $year = AcademicYear::findOrFail($id);
        return view('academic-year.edit', compact('year'));
    }

    public function update(Request $request, $id)
    {
        $year = AcademicYear::findOrFail($id);
        if ($year->is_locked) {
            return back()->with('error', 'Locked academic year cannot be edited.');
        }

        $validated = $this->validateAcademicYearPayload($request, $year);

        $year->update($validated);
        return redirect()->route('academic.year.index')->with('success','Academic Year Updated');
    }

    public function destroy($id)
    {
        $year = AcademicYear::findOrFail($id);
        if ($year->is_locked) {
            return back()->with('error', 'Locked academic year cannot be deleted.');
        }
        if ($year->is_active) {
            return back()->with('error', 'Active academic year cannot be deleted.');
        }
        if ($this->hasLinkedRecords((int) $year->id)) {
            return back()->with('error', 'Cannot delete this academic year because related records exist.');
        }
        $year->delete();
        return redirect()->route('academic.year.index')->with('success','Academic Year Deleted');
    }

    public function lock($id)
    {
        $year = AcademicYear::findOrFail($id);
        if ($year->is_active) {
            return back()->with('error', 'Active academic year cannot be locked.');
        }
        $year->update(['is_locked' => 1]);
        return back()->with('success', 'Academic year locked.');
    }

    public function unlock($id)
    {
        $year = AcademicYear::findOrFail($id);
        $year->update(['is_locked' => 0]);
        return back()->with('success', 'Academic year unlocked.');
    }

}
