<?php

namespace App\Http\Controllers\admin_acc;

use App\Http\Controllers\Controller;
use App\Services\DoctorComparisonService;
use Illuminate\Http\Request;

class DoctorComparisonController extends Controller
{
    public function index(Request $request, DoctorComparisonService $service)
    {
        return response()->view('admin_acc.doctor_comparison', ['data' => $service->page($request)])
            ->header('Cache-Control', 'private, no-store');
    }
}