<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Modules\Admin\Actions\DeleteRecord;
use Modules\Admin\Http\Requests\StaffRequest;
use Modules\Admin\Repositories\UserRepository;
use Modules\Admin\Support\StaffPermissions;

class StaffController extends Controller
{
    public function __construct(private readonly UserRepository $users) {}

    public function index(): View
    {
        return view('admin.staff.index', ['staffMembers' => $this->users->staff()]);
    }

    public function create(): View
    {
        return view('admin.staff.create', ['permissions' => StaffPermissions::LABELS]);
    }

    public function store(StaffRequest $request): RedirectResponse
    {
        $this->users->create(['role' => 'staff', 'permissions' => $request->validated('permissions') ?? []] + $request->validated());

        return redirect()->route('admin.staff.index')->with('success', 'Staff member created successfully.');
    }

    public function edit(User $staff): View
    {
        $this->onlyStaff($staff);

        return view('admin.staff.edit', ['staff' => $staff, 'permissions' => StaffPermissions::LABELS]);
    }

    public function update(StaffRequest $request, User $staff): RedirectResponse
    {
        $this->onlyStaff($staff);
        $this->users->update($staff, ['permissions' => $request->validated('permissions') ?? []] + $request->safe()->only(['name', 'email']));

        if ($request->filled('password')) {
            $this->users->changePassword($staff, $request->validated('password'));
        }

        return redirect()->route('admin.staff.index')->with('success', 'Staff member updated successfully.');
    }

    public function destroy(User $staff, DeleteRecord $delete): RedirectResponse
    {
        $this->onlyStaff($staff);
        $delete->handle($staff);

        return redirect()->route('admin.staff.index')->with('success', 'Staff member deleted successfully.');
    }

    /** Admin accounts can never be changed or deleted from the staff screens. */
    private function onlyStaff(User $user): void
    {
        abort_unless($user->isStaff(), 403, 'Unauthorized.');
    }
}
