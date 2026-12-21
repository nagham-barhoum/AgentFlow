<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreStaffRequest;
use App\Services\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffController extends Controller
{
    public function __construct(private StaffService $staffService) {}

    public function create(Request $request): Response
    {
        return Inertia::render('admin/staff/create', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(StoreStaffRequest $request): RedirectResponse
    {
        $this->staffService->create($request->validated());

        return to_route('admin.staff.create')->with('status', __('Staff account created.'));
    }
}
