@extends('panel.layout')

@section('content')
    <div class="header">
        <h1>{{ __('User Groups / Departments') }}</h1>
        <div class="user-menu">
            <a href="{{ route('panel.groups.create') }}" class="btn btn-primary">
                <span aria-hidden="true">＋</span> {{ __('Create Group') }}
            </a>
        </div>
    </div>

    <div class="content-section full-width ui-directory">
        <form method="GET" action="{{ route('panel.groups.index') }}"
            class="directory-filters">
            <div style="flex: 1;">
                <input type="text" name="search" aria-label="{{ __('Search') }}" placeholder="{{ __('Search groups by name or description...') }}"
                    value="{{ request('search') }}">
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
        </form>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>{{ __('Name') }}</th>
                        <th>{{ __('Description') }}</th>
                        <th>{{ __('Users') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groups as $group)
                        <tr>
                            <td style="font-weight: 600;"><span class="table-name"><x-interface-icon name="group" tone="blue" /> {{ $group->name }}</span></td>
                            <td style="color: var(--text-muted);">{{ $group->description ?? __('No description') }}</td>
                            <td>
                                <span class="badge badge-editor">
                                    {{ trans_choice(':count users', $group->users_count) }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('panel.groups.edit', $group) }}" class="btn btn-sm btn-primary">
                                        {{ __('Edit / Permissions') }}
                                    </a>
                                    <form action="{{ route('panel.groups.destroy', $group) }}" method="POST"
                                        onsubmit="return confirm('{{ __('Are you sure? This will NOT delete users, only the group.') }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            {{ __('Delete') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="directory-empty">{{ __('No groups found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="directory-footer">
            <span>{{ trans_choice(':count results', $groups->total()) }}</span>
            {{ $groups->withQueryString()->links() }}
        </div>
    </div>
@endsection
