<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Admin panel accounts and the activity log. Only the owner gets here. */
class StaffController extends Controller
{
    public function index()
    {
        return view('admin.staff.index', ['staff' => User::whereIn('role', ['admin', 'staff'])->orderBy('role')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('admin.staff.form', ['member' => new User(['role' => 'staff', 'permissions' => ['orders']])]);
    }

    public function store(Request $request)
    {
        $member = User::create($this->validated($request));

        return redirect()->route('admin.staff.index')->with('success', $member->name.' can now sign in at /admin.');
    }

    public function edit(User $member)
    {
        abort_unless($member->isStaff(), 404);

        return view('admin.staff.form', compact('member'));
    }

    public function update(Request $request, User $member)
    {
        abort_unless($member->isStaff(), 404);
        $data = $this->validated($request, $member);
        if ($member->isAdmin() && $data['role'] !== 'admin' && $this->lastOwner($member)) {
            return back()->withInput()->with('error', 'At least one owner must remain.');
        }
        $member->update($data);
        if ($request->boolean('reset_two_factor')) {
            $member->forceFill(['two_factor_secret' => null, 'two_factor_codes' => null])->save();
        }
        if (isset($data['password']) && $member->id !== auth()->id()) {
            $member->signOutEverywhere();
        }

        return redirect()->route('admin.staff.index')->with('success', 'Account of '.$member->name.' saved.');
    }

    public function destroy(User $member)
    {
        abort_unless($member->isStaff(), 404);
        if ($member->id === auth()->id() || $this->lastOwner($member)) {
            return back()->with('error', 'You cannot remove your own account or the last owner.');
        }
        $member->signOutEverywhere();
        $member->delete();

        return back()->with('success', 'Account of '.$member->name.' removed.');
    }

    public function activity(Request $request)
    {
        return view('admin.staff.activity', [
            'logs' => ActivityLog::when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('text', 'like', '%'.$request->search.'%')->orWhere('name', 'like', '%'.$request->search.'%')))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    private function lastOwner(User $member): bool
    {
        return $member->isAdmin() && User::where('role', 'admin')->whereNull('blocked_at')->count() <= 1;
    }

    private function validated(Request $request, ?User $member = null): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($member?->id)],
            'role' => ['required', Rule::in(['admin', 'staff'])],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => [Rule::in(array_keys(User::AREAS))],
            'password' => [$member ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], ['email.unique' => 'An account with this email already exists. A customer account cannot also be a staff account.']);

        $data['permissions'] = array_values($data['permissions'] ?? []);

        return $member && ! filled($data['password'] ?? null) ? array_diff_key($data, ['password' => 1]) : $data;
    }
}
