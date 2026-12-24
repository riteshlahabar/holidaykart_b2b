@extends('layouts.admin')

@section('title', 'Staff Management')
@section('page-title', 'Staff Management')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h2 class="h5 mb-0 text-gray-800">Manage Staff Members & Permissions</h2>
    <div class="d-flex flex-wrap gap-2">
        @include('admin.partials.master-tools', ['path' => 'staff'])
        <a href="{{ route('admin.staff.create') }}" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus me-1"></i> Add Staff Member
        </a>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Permissions</th>
                        <th>Joined</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staffMembers as $staff)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $staff->name }}</td>
                        <td>{{ $staff->email }}</td>
                        <td>
                            <span class="badge bg-secondary text-uppercase">{{ $staff->role }}</span>
                        </td>
                        <td>
                            @if($staff->permissions && is_array($staff->permissions))
                                @foreach($staff->permissions as $perm)
                                    <span class="badge bg-info text-dark mb-1">{{ ucfirst($perm) }}</span>
                                @endforeach
                            @else
                                <span class="text-muted small">No permissions selected</span>
                            @endif
                        </td>
                        <td>{{ $staff->created_at?->timezone('Asia/Kolkata')->format('d/m/Y') }}</td>
                        <td>@include('admin.partials.master-toggle', ['path' => 'staff', 'record' => $staff, 'name' => $staff->name])</td>
                        <td class="text-end pe-4">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('admin.staff.edit', $staff) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-pencil me-1"></i> Edit
                                </a>
                                <form action="{{ route('admin.staff.destroy', $staff) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this staff member?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">No staff members found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($staffMembers->hasPages())
    <div class="card-footer bg-white">
        {{ $staffMembers->links() }}
    </div>
    @endif
</div>
@endsection
