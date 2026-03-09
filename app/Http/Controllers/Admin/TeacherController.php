<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Teacher;
use App\Models\TeacherMapping;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

class TeacherController extends Controller
{
    // LIST
    public function index(Request $request)
    {
        if ($request->ajax()) {
            $query = Teacher::query()
                ->addSelect([
                    'teacher_mappings_count' => TeacherMapping::query()
                        ->selectRaw('COUNT(*)')
                        ->whereColumn('teacher_id', 'teachers.id'),
                ])
                ->latest();
            if ($request->filled('status')) {
                $query->where('status', $request->status);
            }

            return DataTables::of($query)
                ->addIndexColumn()

                ->addColumn('teacher_info', function ($row) {

                    $avatar = 'https://ui-avatars.com/api/?name=' . urlencode($row->name) . '&background=5D59E0&color=fff';

                    if ($row->profile_image) {
                        $avatar = asset('uploads/teachers/' . $row->profile_image);
                    }

                    return '
                    <div class="d-flex align-items-center gap-3">
                        <img src="' . $avatar . '" class="faculty-avatar">
                        <div>
                            <div class="fw-semibold">' . $row->name . '</div>
                            <div class="text-muted small">Faculty</div>
                        </div>
                    </div>';
                })

                ->addColumn('username', function ($row) {
                    return '<span class="teacher-username">' . e($row->username) . '</span>';
                })

                ->addColumn('email', function ($row) {
                    return '
                    <div class="teacher-email">
                        <i class="fas fa-envelope text-muted"></i>
                        <span>' . e($row->email) . '</span>
                    </div>';
                })

                ->addColumn('status', function ($row) {
                    return $row->status == 1
                        ? '<span class="badge badge-soft-success">Active</span>'
                        : '<span class="badge badge-soft-danger">Inactive</span>';
                })

                ->addColumn('action', function ($row) {
                    $user = auth()->user();
                    $actions = '<div class="d-flex justify-content-end gap-1">';

                    if ($user && $user->hasPermission('teacher_view')) {
                        $actions .= '
                        <a href="' . route('teachers.show', $row->id) . '" class="btn-action btn-view-soft" title="View">
                            <i class="fas fa-eye"></i>
                        </a>';
                    }

                    if ($user && $user->hasPermission('teacher_edit')) {
                        $actions .= '
                        <a href="' . route('teachers.edit', $row->id) . '" class="btn-action btn-edit-soft" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>';
                    }

                    if ($user && $user->hasPermission('teacher_delete')) {
                        $hasMapping = (int) ($row->teacher_mappings_count ?? 0) > 0;
                        if ($hasMapping) {
                            $actions .= '
                            <button type="button" class="btn-action btn-delete-soft js-warning-toast" title="Cannot delete: mapping exists" data-warning-message="Cannot delete this teacher because class mapping already exists. Please remove mapping first." style="opacity:.6;cursor:not-allowed;">
                                <i class="fas fa-trash"></i>
                            </button>';
                        } else {
                            $actions .= '
                            <form action="' . route('teachers.destroy', $row->id) . '" method="POST" class="js-confirm-form" data-confirm-title="Delete Faculty" data-confirm-message="Delete this faculty?" style="display:inline">
                                ' . csrf_field() . method_field('DELETE') . '
                                <button type="submit" class="btn-action btn-delete-soft" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>';
                        }
                    }

                    $actions .= '</div>';
                    return $actions;
                })

                ->filterColumn('teacher_info', function ($query, $keyword) {
                    $query->where(function ($q) use ($keyword) {
                        $q->where('name', 'like', "%{$keyword}%")
                            ->orWhere('email', 'like', "%{$keyword}%");
                    });
                })

                ->filterColumn('username', function ($query, $keyword) {
                    $query->where('username', 'like', "%{$keyword}%");
                })

                ->filterColumn('email', function ($query, $keyword) {
                    $query->where('email', 'like', "%{$keyword}%");
                })

                // ✅ ONLY real HTML columns
                ->rawColumns(['teacher_info', 'username', 'email', 'status', 'action'])

                ->make(true);
        }

        return view('teachers.index');
    }

    // CREATE
    public function create()
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('teacher_add')) {
            abort(403, 'Unauthorized access');
        }
        return view('teachers.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('teacher_add')) {
            abort(403, 'Unauthorized access');
        }
         $request->validate([
        // Professional Identity
        'name' => 'required|string|max:255',
        'username' => 'required|string|max:100|unique:teachers,username',
        'email' => 'required|email|unique:teachers,email',
        'password' => 'required|min:8',
        'mobile_no' => 'required|digits_between:10,15',
        'gender' => 'required|in:male,female,other',

        // Personal Details
        'date_of_birth' => 'required|date|before:today',
        'join_date' => 'required|date|after_or_equal:date_of_birth',

        // Address
        'address' => 'required|string|max:500',
        'city' => 'required|string|max:100',
        'state' => 'required|string|max:100',
        'pincode' => 'required|digits:6',

        // Qualification & Experience
        'qualification' => 'required|string|max:255',
        'exp' => 'required|integer|min:0|max:50',

        // Status
        'status' => 'required|boolean',

        // Profile Image
        'profile_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
    ]);

        $data = $request->all();
        $data['password'] = Hash::make($request->password);

        if ($request->hasFile('profile_image')) {
            $img = $request->file('profile_image');
            $name = time() . '.' . $img->getClientOriginalExtension();
            $img->move(public_path('uploads/teachers'), $name);
            $data['profile_image'] = $name;
        }

        $teacher = Teacher::create($data);

        return redirect()->route('teachers.index')->with('success', 'Teacher Added Successfully');
    }

    // EDIT
    public function edit($id)
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('teacher_edit')) {
            abort(403, 'Unauthorized access');
        }
        $teacher = Teacher::findOrFail($id);
        return view('teachers.edit', compact('teacher'));
    }

    // UPDATE
    public function update(Request $request, $id)
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('teacher_edit')) {
            abort(403, 'Unauthorized access');
        }
        $teacher = Teacher::findOrFail($id);

        $request->validate([
            // Professional Identity
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:100|unique:teachers,username,' . $id,
            'email' => 'required|email|unique:teachers,email,' . $id,
            'password' => 'nullable|min:8',
            'mobile_no' => 'required|digits_between:10,15',
            'gender' => 'required|in:male,female,other',

            // Personal Details
            'date_of_birth' => 'required|date|before:today',
            'join_date' => 'required|date|after_or_equal:date_of_birth',

            // Address
            'address' => 'required|string|max:500',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'pincode' => 'required|digits:6',

            // Qualification & Experience
            'qualification' => 'required|string|max:255',
            'exp' => 'required|integer|min:0|max:50',

            // Status
            'status' => 'required|boolean',

            // Profile Image
            'profile_image' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        $data = $request->all();

        if ((int) ($data['status'] ?? 1) === 0 && (int) $teacher->status !== 0) {
            $mappingCount = (int) TeacherMapping::query()->where('teacher_id', $teacher->id)->count();
            if ($mappingCount > 0) {
                throw ValidationException::withMessages([
                    'status' => "Teacher cannot be set inactive because {$mappingCount} class mapping(s) exist. Please remove mapping first.",
                ]);
            }
        }

        if ($request->password) {
            $data['password'] = Hash::make($request->password);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('profile_image')) {
            if ($teacher->profile_image && file_exists(public_path('uploads/teachers/' . $teacher->profile_image))) {
                unlink(public_path('uploads/teachers/' . $teacher->profile_image));
            }

            $img = $request->file('profile_image');
            $name = time() . '.' . $img->getClientOriginalExtension();
            $img->move(public_path('uploads/teachers'), $name);
            $data['profile_image'] = $name;
        }

        $teacher->update($data);

        return redirect()->route('teachers.index')->with('success', 'Teacher Updated');
    }

    // SHOW
    public function show($id)
    {
        $teacher = Teacher::with(['subjects'])->findOrFail($id);
        return view('teachers.show', compact('teacher'));
    }

    // DELETE
    public function destroy($id)
    {
        $user = auth()->user();
        if (!$user || !$user->hasPermission('teacher_delete')) {
            abort(403, 'Unauthorized access');
        }

        $teacher = Teacher::findOrFail($id);
        $mappingCount = TeacherMapping::where('teacher_id', $teacher->id)->count();
        if ($mappingCount > 0) {
            return back()->with('warning', "Cannot delete this teacher because {$mappingCount} mapping(s) exist. Please remove mapping first.");
        }

        $teacher->delete();
        return back()->with('success', 'Teacher Deleted');
    }

    // TEACHER DASHBOARD
   
}
