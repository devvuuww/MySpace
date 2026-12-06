@extends('layouts.app')

@section('title', 'Manage Users & Roles')

@section('content')
<div style="max-width: 1080px; margin: 0 auto; min-width: 0; width: 100%;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">User & Role Management</h1>
        <p style="color: #64748b; font-size: 14px;">Manage user role privileges, account activation status, and safe account removal across MySpace.</p>
    </div>

    <!-- Search Form -->
    <div class="card" style="padding: 16px 20px; margin-bottom: 24px;">
        <form autocomplete="off" method="GET" action="{{ route('admin.users.index') }}" style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center;">
            <input autocomplete="off" type="text" name="search" value="{{ $search }}" placeholder="Search user by name, email, or NPM/NIK..." style="flex: 1; min-width: 200px; padding: 8px 12px; font-size: 14px; border: 1px solid #cbd5e1; border-radius: 6px;">
            <button type="submit" class="btn btn-primary btn-sm" style="padding: 9px 18px;">Search</button>
            @if($search)
                <a href="{{ route('admin.users.index') }}" class="btn btn-secondary btn-sm" style="padding: 9px 14px;">Reset</a>
            @endif
        </form>
    </div>

    <!-- SECTION 1: Active Users -->
    <div class="card" id="activeUsersSection" style="overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <h2 style="font-size: 17px; font-weight: 800; color: #1e293b; margin: 0;">Active Users</h2>
            <span class="badge" style="background: #ede9fe; color: #5b21b6; font-weight: 700;">{{ $activeUsers->total() }}</span>
        </div>

        <div style="overflow-x: auto; max-width: 100%;">
            <table class="table" style="min-width: 780px;">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 190px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($activeUsers as $user)
                        @php
                            $isOwnRow = (int) $user->id === (int) auth()->id();
                            $initialRoleLabel = match($user->role) {
                                'GA_STAFF' => 'GA Staff',
                                'ITD_ADMIN' => 'ITD Admin',
                                default => 'Requester',
                            };
                        @endphp
                        <tr>
                            <td>
                                <strong style="color: #1e293b;">{{ $user->name }}</strong>
                                @if($user->npm_nik)
                                    <div style="font-size: 11px; color: #64748b;">{{ $user->npm_nik }} @if($user->faculty_unit) &bull; {{ $user->faculty_unit }} @endif</div>
                                @endif
                            </td>
                            <td style="color: #334155;">{{ $user->email }}</td>
                            <td>
                                @if(! $isOwnRow)
                                    <form autocomplete="off" action="{{ route('admin.users.role', $user) }}" method="POST" style="display: inline-flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                        @csrf
                                        @method('PUT')
                                        <select autocomplete="off"
                                                name="role"
                                                data-initial-role="{{ $user->role }}"
                                                onchange="
                                                    var form = this.form;
                                                    var btn = form.querySelector('[data-confirm]');
                                                    var note = form.querySelector('[data-unsaved-note]');
                                                    var changed = this.value !== this.getAttribute('data-initial-role');
                                                    if (note) note.style.display = changed ? 'inline-block' : 'none';
                                                    if (btn) btn.setAttribute('data-confirm-message', btn.getAttribute('data-confirm-role-user') + ' will get the ' + this.options[this.selectedIndex].text.trim() + ' role on the next sign-in.');
                                                "
                                                style="padding: 6px 10px; font-size: 12.5px; border-radius: 6px; border: 1px solid #cbd5e1; background: #fff;">
                                            <option value="REQUESTER" {{ $user->role === 'REQUESTER' ? 'selected' : '' }}>Requester</option>
                                            <option value="GA_STAFF" {{ $user->role === 'GA_STAFF' ? 'selected' : '' }}>GA Staff</option>
                                            <option value="ITD_ADMIN" {{ $user->role === 'ITD_ADMIN' ? 'selected' : '' }}>ITD Admin</option>
                                        </select>
                                        <button type="submit"
                                                class="btn btn-secondary btn-sm whitespace-nowrap"
                                                style="padding: 5px 10px; white-space: nowrap; min-width: 104px; justify-content: center;"
                                                data-confirm
                                                data-confirm-role-user="{{ $user->name }}"
                                                data-confirm-title="Change user role?"
                                                data-confirm-message="{{ $user->name }} will get the {{ $initialRoleLabel }} role on the next sign-in."
                                                data-confirm-label="Save changes"
                                                data-confirm-variant="default">
                                            Save changes
                                        </button>
                                        <span data-unsaved-note style="display: none; font-size: 11px; font-weight: 700; color: #d97706;">1 unsaved change</span>
                                    </form>
                                @else
                                    <span style="color: #334155; font-weight: 600;">{{ $initialRoleLabel }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge" style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0;">Active</span>
                            </td>
                            <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 190px;">
                                @if(! $isOwnRow)
                                    <div class="whitespace-nowrap" style="display: inline-flex; gap: 6px; align-items: center; white-space: nowrap; flex-wrap: nowrap;">
                                        <form autocomplete="off" action="{{ route('admin.users.deactivate', $user) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-secondary btn-sm whitespace-nowrap"
                                                    style="padding: 5px 10px; color: #b45309; border-color: #fcd34d; background: #fffbeb; white-space: nowrap; min-width: 92px; justify-content: center;"
                                                    data-confirm
                                                    data-confirm-title="Deactivate this user?"
                                                    data-confirm-message="{{ $user->name }} will be signed out and cannot sign in until reactivated. Their records are kept."
                                                    data-confirm-label="Deactivate"
                                                    data-confirm-variant="danger">
                                                Deactivate
                                            </button>
                                        </form>

                                        <form autocomplete="off" action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-sm whitespace-nowrap"
                                                    style="padding: 5px 10px; white-space: nowrap; min-width: 72px; justify-content: center;"
                                                    data-confirm
                                                    data-confirm-title="Delete this user?"
                                                    data-confirm-message="This removes the account permanently. Only accounts with no activity can be deleted."
                                                    data-confirm-label="Delete"
                                                    data-confirm-variant="danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span style="font-size: 12px; color: #94a3b8; font-weight: 600;">Current session</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" style="padding: 32px 20px; text-align: center; color: #94a3b8;">
                                No active users found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($activeUsers->hasPages())
            <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                {{ $activeUsers->links() }}
            </div>
        @endif
    </div>

    <!-- SECTION 2: Deactivated Users (at least 32px gap below Active Users) -->
    <div class="card" id="deactivatedUsersSection" style="margin-top: 36px; overflow: hidden;">
        <div style="padding: 16px 20px; border-bottom: 1px solid #e2e8f0; display: flex; align-items: flex-start; justify-content: space-between; gap: 12px;">
            <div>
                <h2 style="font-size: 17px; font-weight: 800; color: #1e293b; margin: 0;">Deactivated Users</h2>
                <p style="font-size: 13px; color: #64748b; margin: 4px 0 0 0;">These accounts cannot sign in. Their records are kept for audit.</p>
            </div>
            <span class="badge" style="background: #f1f5f9; color: #475569; font-weight: 700;">{{ $deactivatedUsers->total() }}</span>
        </div>

        @if($deactivatedUsers->isEmpty())
            <div style="padding: 36px 20px; text-align: center; color: #94a3b8; font-size: 14px;">
                No deactivated users.
            </div>
        @else
            <div style="overflow-x: auto; max-width: 100%;">
                <table class="table" style="min-width: 720px;">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($deactivatedUsers as $user)
                            @php
                                $plainRoleLabel = match($user->role) {
                                    'GA_STAFF' => 'GA Staff',
                                    'ITD_ADMIN' => 'ITD Admin',
                                    default => 'Requester',
                                };
                            @endphp
                            <tr>
                                <td>
                                    <strong style="color: #475569;">{{ $user->name }}</strong>
                                    @if($user->npm_nik)
                                        <div style="font-size: 11px; color: #94a3b8;">{{ $user->npm_nik }} @if($user->faculty_unit) &bull; {{ $user->faculty_unit }} @endif</div>
                                    @endif
                                </td>
                                <td style="color: #64748b;">{{ $user->email }}</td>
                                <td style="color: #334155; font-weight: 600;">
                                    {{ $plainRoleLabel }}
                                </td>
                                <td>
                                    <span class="badge" style="background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0;">Deactivated</span>
                                </td>
                                <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 190px;">
                                    <div class="whitespace-nowrap" style="display: inline-flex; gap: 6px; align-items: center; white-space: nowrap; flex-wrap: nowrap;">
                                        <form autocomplete="off" action="{{ route('admin.users.reactivate', $user) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit"
                                                    class="btn btn-secondary btn-sm whitespace-nowrap"
                                                    style="padding: 5px 10px; white-space: nowrap; min-width: 92px; justify-content: center;"
                                                    data-confirm
                                                    data-confirm-title="Reactivate this user?"
                                                    data-confirm-message="{{ $user->name }} can sign in again with their existing role."
                                                    data-confirm-label="Reactivate"
                                                    data-confirm-variant="default">
                                                Reactivate
                                            </button>
                                        </form>

                                        <form autocomplete="off" action="{{ route('admin.users.destroy', $user) }}" method="POST" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-danger btn-sm whitespace-nowrap"
                                                    style="padding: 5px 10px; white-space: nowrap; min-width: 72px; justify-content: center;"
                                                    data-confirm
                                                    data-confirm-title="Delete this user?"
                                                    data-confirm-message="This removes the account permanently. Only accounts with no activity can be deleted."
                                                    data-confirm-label="Delete"
                                                    data-confirm-variant="danger">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if($deactivatedUsers->hasPages())
                <div style="padding: 16px 20px; border-top: 1px solid #e2e8f0;">
                    {{ $deactivatedUsers->links() }}
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
