<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\Auth;

class SettingsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $sessionRole = strtolower((string) session('role'));
        $sessionIsAdmin = in_array($sessionRole, ['admin', 'superadmin', 'super admin', 'super_admin'], true);
        $roleByMethod = $user && method_exists($user, 'hasRole') && (
            $user->hasRole('admin') ||
            $user->hasRole('Admin') ||
            $user->hasRole('superadmin') ||
            $user->hasRole('super admin') ||
            $user->hasRole('super_admin') ||
            $user->hasRole('Super Admin') ||
            $user->hasRole('SuperAdmin')
        );

        if (!$user || (!$sessionIsAdmin && !$roleByMethod)) {
            abort(403, 'Unauthorized access');
        }

        $promotionAcademicYears = AcademicYear::query()
            ->orderBy('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'start_date', 'end_date', 'is_active']);

        $activeAcademicYearId = (int) ($promotionAcademicYears->firstWhere('is_active', 1)->id ?? 0);
        $defaultFromYearId = (int) old('from_academic_year_id', $activeAcademicYearId);

        return view('settings.index', compact(
            'promotionAcademicYears',
            'activeAcademicYearId',
            'defaultFromYearId'
        ));
    }
}
