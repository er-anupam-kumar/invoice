<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

class StaffController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user->vendor_id, 403);
        $staff = User::where('vendor_id', $user->vendor_id)->with(['roles', 'businesses'])->paginate(15);
        $businesses = Business::where('vendor_id', $user->vendor_id)->get();
        $roles = Role::where('guard_name', 'web')->where(function ($q) use ($user) {
            $q->whereNull('vendor_id')->orWhere('vendor_id', $user->vendor_id);
        })->get();
        return view('vendor.staff.index', compact('staff', 'businesses', 'roles'));
    }

    public function store(Request $request)
    {
        $owner = $request->user();
        abort_unless($owner->vendor_id && $owner->hasRole('Vendor Owner'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'unique:users,email'],
            'mobile' => ['nullable', 'string', 'max:20'],
            'role' => ['required', 'string', Rule::exists('roles', 'name')],
            'business_ids' => ['required', 'array', 'min:1'],
            'business_ids.*' => ['integer', Rule::exists('businesses', 'id')],
        ]);

        foreach ($validated['business_ids'] as $businessId) {
            abort_unless(Business::whereKey($businessId)->where('vendor_id', $owner->vendor_id)->exists(), 403);
        }

        $temporaryPassword = Str::random(16).'A1!';
        DB::transaction(function () use ($owner, $validated, $temporaryPassword): void {
            $vendor = Vendor::query()->lockForUpdate()->findOrFail($owner->vendor_id);
            $staffLimit = $vendor->currentSubscription()?->plan?->max_staff;
            $activeStaffCount = User::query()
                ->where('vendor_id', $owner->vendor_id)
                ->where('is_active', true)
                ->where('id', '<>', $owner->id)
                ->count();
            if ($staffLimit !== null && $activeStaffCount >= $staffLimit) {
                throw ValidationException::withMessages([
                    'subscription' => "Your current plan allows up to {$staffLimit} active staff accounts.",
                ]);
            }

            $staff = User::create([
                'vendor_id' => $owner->vendor_id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'mobile' => $validated['mobile'] ?? null,
                'password' => Hash::make($temporaryPassword),
                'must_change_password' => true,
                'is_active' => true,
            ]);
            $staff->assignRole($validated['role']);
            $staff->businesses()->sync($validated['business_ids']);
        });

        return back()->with(['success' => 'Staff account created.', 'temporary_password' => $temporaryPassword]);
    }

    public function destroy(Request $request, User $staff)
    {
        $owner = $request->user();
        abort_unless($owner->vendor_id && $staff->vendor_id === $owner->vendor_id, 403);
        $staff->update(['is_active' => false]);
        $staff->businesses()->detach();
        return back()->with('success', 'Staff account deactivated.');
    }
}
