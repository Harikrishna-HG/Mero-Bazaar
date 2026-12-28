<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdministratorController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.administrators.index', [
            'administrators' => User::admins()
                ->when($request->filled('q'), fn ($q) => $q->whereAny(['name', 'email'], 'like', '%'.$request->string('q').'%'))
                ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
                ->orderBy('name')->paginate(20)->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.administrators.form', ['administrator' => (new User)->forceFill(['role' => UserRole::Admin->value, 'is_active' => true])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $administrator = new User($request->safe()->only(['name', 'email', 'phone', 'password']));
        $administrator->forceFill([
            'role' => $request->validated('role'),
            'is_active' => $request->boolean('is_active'),
            'email_verified_at' => now(),
        ])->save();
        log_activity('administrator.created', $administrator, 'Administrator created', ['role' => $request->validated('role')]);

        return redirect()->route('admin.administrators.index')->with('success', 'Administrator created.');
    }

    public function edit(User $administrator): View
    {
        abort_unless($administrator->isAdmin(), 404);

        return view('admin.administrators.form', compact('administrator'));
    }

    public function update(UserRequest $request, User $administrator): RedirectResponse
    {
        abort_unless($administrator->isAdmin(), 404);

        $keepsAccess = $request->validated('role') === UserRole::SuperAdmin->value && $request->boolean('is_active');
        if ($administrator->isSuperAdmin() && ! $keepsAccess) {
            $this->guardSuperAdmin($request->user(), $administrator);
        }

        $administrator->fill($request->safe()->only(['name', 'email', 'phone']));
        if ($request->filled('password')) {
            $administrator->password = $request->validated('password');
        }
        $administrator->forceFill(['role' => $request->validated('role'), 'is_active' => $request->boolean('is_active')])->save();
        log_activity('administrator.updated', $administrator, 'Administrator updated', [
            'role' => $request->validated('role'), 'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.administrators.index')->with('success', 'Administrator updated.');
    }

    public function destroy(Request $request, User $administrator): RedirectResponse
    {
        abort_unless($administrator->isAdmin(), 404);
        $this->guardSuperAdmin($request->user(), $administrator);

        $administrator->forceFill(['is_active' => false])->save();
        log_activity('administrator.deactivated', $administrator, 'Administrator deactivated');

        return back()->with('success', 'Administrator deactivated.');
    }

    /**
     * Nobody may remove their own access, and one active Super Admin must always remain.
     */
    private function guardSuperAdmin(User $actor, User $administrator): void
    {
        $others = User::where('role', UserRole::SuperAdmin->value)->where('is_active', true)->whereKeyNot($administrator->id)->exists();

        if ($actor->is($administrator) || ($administrator->isSuperAdmin() && ! $others)) {
            throw ValidationException::withMessages(['role' => 'You cannot remove your own access or the last active Super Admin.']);
        }
    }
}
