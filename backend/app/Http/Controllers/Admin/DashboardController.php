<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $usersIcon = '<svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M12 12C14.21 12 16 10.21 16 8S14.21 4 12 4 8 5.79 8 8 9.79 12 12 12M12 14C9.33 14 4 15.34 4 18V20H20V18C20 15.34 14.67 14 12 14Z"/></svg>';

        $metricCards = [
            ['title' => Contact::count(), 'subtitle' => 'Contacts', 'bgColor' => 'bg-success', 'icon' => $usersIcon, 'hasAvatar' => false],
        ];

        $activityLogs = $this->searchActivityLogs($request)->paginate(10)->appends($request->query());

        return view('admin.dashboard', compact('metricCards', 'activityLogs'));
    }

    /**
     * Contacts = people who subscribed to a list through the public website.
     */
    public function users(Request $request)
    {
        $search = $request->input('search');

        $users = Contact::query()
            ->withCount('subscriptions')
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(25)
            ->appends($request->query());

        return view('admin.user', compact('users'));
    }

    public function profile()
    {
        return view('admin.profile');
    }

    public function settings()
    {
        return view('admin.setting');
    }

    /**
     * Update an admin profile (AJAX).
     *
     * Admins can only edit their own profile, unless they hold the
     * "create admins" permission (the admin-list screen edits other admins).
     */
    public function updateProfile(Request $request)
    {
        $current = auth('admin')->user();
        $admin = $current;

        if ($request->filled('admin_id') && (int) $request->admin_id !== $current->id) {
            abort_unless($current->hasPermission('create admins'), 403);
            $admin = Admin::findOrFail($request->admin_id);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:50',
            'last_name'  => 'required|string|max:50',
            'phone'      => 'nullable|string|max:20',
            'location'   => 'nullable|string|max:255',
            'birthday'   => 'nullable|date|before:today|after:1900-01-01',
            'bio'        => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $admin->update($validator->validated());

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully!',
        ]);
    }

    /**
     * Audit-log query with optional search (used by the dashboard).
     */
    private function searchActivityLogs(Request $request)
    {
        $search = $request->input('search');
        $query = AuditLog::with('admin')->latest();

        if ($search) {
            $timestamp = strtotime($search);
            $normalizedDate = $timestamp !== false ? date('Y-m-d', $timestamp) : null;

            $query->where(function ($q) use ($search, $normalizedDate) {
                $q->where('action', 'like', "%{$search}%")
                    ->orWhereHas('admin', function ($adminQuery) use ($search) {
                        $adminQuery->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });

                if ($normalizedDate) {
                    $q->orWhereDate('created_at', $normalizedDate);
                }
            });
        }

        return $query;
    }
}
