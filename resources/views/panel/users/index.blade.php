@extends('panel.layout')

@section('content')
    <div class="header">
        <h1>{{ __('User Management') }}</h1>
        <div class="user-menu">
            <a href="{{ route('panel.users.create') }}" class="btn btn-primary">
                <span aria-hidden="true">＋</span> {{ __('Create User') }}
            </a>
        </div>
    </div>

    <div class="content-section full-width ui-directory">
        <form method="GET" action="{{ route('panel.users') }}" class="directory-filters">
            <div style="flex: 1;">
                <input type="text" name="search" aria-label="{{ __('Search') }}" placeholder="{{ __('Search by name or email...') }}"
                    value="{{ request('search') }}">
            </div>
            <div style="width: 200px;">
                <select name="role" aria-label="{{ __('Role') }}" onchange="this.form.submit()">
                    <option value="">{{ __('All Roles') }}</option>
                    <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>{{ __('Admin') }}</option>
                    <option value="editor" {{ request('role') == 'editor' ? 'selected' : '' }}>{{ __('Editor') }}</option>
                    <option value="user" {{ request('role') == 'user' ? 'selected' : '' }}>{{ __('User') }}</option>
                </select>
            </div>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Email Address') }}</th>
                        <th>{{ __('Role') }}</th>
                        <th>{{ __('Joined') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td style="font-weight: 500;">
                                <div class="table-name"><x-interface-icon name="users" tone="blue" /> <div>{{ $user->name }}</div></div>
                            </td>
                            <td style="color: var(--text-muted);">{{ $user->email }}</td>
                            <td>
                                <span class="badge badge-{{ $user->role }}">
                                    {{ ucfirst($user->role) }}
                                </span>
                            </td>
                            <td style="color: var(--text-muted); font-size: 0.875rem;">
                                {{ $user->created_at->format('M d, Y') }}
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('panel.users.edit', $user) }}" class="btn btn-sm btn-primary">
                                        {{ __('Edit') }}
                                    </a>
                                    <a href="{{ route('panel.users.permissions', $user) }}" class="btn btn-sm"
                                        style="background: var(--bg-dark); border: 1px solid var(--border);">
                                        {{ __('Permissions') }}
                                    </a>
                                    @if($user->id !== auth()->id())
                                        <form action="{{ route('panel.users.delete', $user) }}" method="POST"
                                            onsubmit="return confirm('{{ __('Are you sure you want to delete this user?') }}');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                {{ __('Delete') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="directory-empty">{{ __('No users found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="directory-footer">
            <span>{{ trans_choice(':count results', $users->total()) }}</span>
            {{ $users->withQueryString()->links() }}
        </div>
    </div>
@endsection
