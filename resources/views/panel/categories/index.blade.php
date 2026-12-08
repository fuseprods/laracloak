@extends('panel.layout')

@section('content')
    <div class="header">
        <h1>{{ __('Page Categories') }}</h1>
        <div class="user-menu">
            <a href="{{ route('panel.categories.create') }}" class="btn btn-primary">
                <span aria-hidden="true">＋</span> {{ __('Create Category') }}
            </a>
        </div>
    </div>

    <div class="content-section full-width ui-directory">
        <form method="GET" action="{{ route('panel.categories.index') }}"
            class="directory-filters">
            <div style="flex: 1;">
                <input type="text" name="search" aria-label="{{ __('Search') }}" placeholder="{{ __('Search categories by name or description...') }}"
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
                        <th>{{ __('Pages') }}</th>
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($categories as $category)
                        <tr>
                            <td style="font-weight: 600;"><span class="table-name"><x-interface-icon name="folder" tone="amber" /> {{ $category->name }}</span></td>
                            <td style="color: var(--text-muted);">{{ $category->description ?? __('No description') }}</td>
                            <td>
                                <span class="badge badge-admin">
                                    {{ trans_choice(':count pages', $category->pages_count) }}
                                </span>
                            </td>
                            <td>
                                <div class="table-actions">
                                    <a href="{{ route('panel.categories.edit', $category) }}" class="btn btn-sm btn-primary">
                                        {{ __('Edit / Permissions') }}
                                    </a>
                                    <form action="{{ route('panel.categories.destroy', $category) }}" method="POST"
                                        onsubmit="return confirm('{{ __('Are you sure? This will NOT delete pages, only the category.') }}');">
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
                        <tr><td colspan="4" class="directory-empty">{{ __('No categories found.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="directory-footer">
            <span>{{ trans_choice(':count results', $categories->total()) }}</span>
            {{ $categories->withQueryString()->links() }}
        </div>
    </div>
@endsection
