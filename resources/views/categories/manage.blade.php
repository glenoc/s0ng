@extends('layout')

@section('content')
<div class="card mt-2">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
        <h1 class="h2 card-title mb-0">{{ __('ui.manage_categories') }}</h1>
        <a class="btn btn-outline-success" href="{{ route('admin.categories.create') }}">{{ __('ui.create_category') }}</a>
    </div>
    <div class="card-body">
        <ul class="list-unstyled mb-0">
            @forelse ($categories as $category)
                <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <span>
                        <strong>{{ $category->name }}</strong>
                        <small class="d-block text-body-secondary">
                            {{ __('ui.category_visibility_period', [
                                'from' => $category->visible_from?->format('Y-m-d') ?? __('ui.no_date_limit'),
                                'until' => $category->visible_until?->format('Y-m-d') ?? __('ui.no_date_limit'),
                            ]) }}
                        </small>
                    </span>
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-primary" href="{{ route('admin.categories.songs', $category) }}">{{ __('ui.manage_category_songs') }}</a>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.categories.edit', $category) }}">{{ __('ui.edit') }}</a>
                        @can('isSuperAdmin')
                            <form method="POST" action="{{ route('admin.categories.destroy', $category) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger" type="submit">{{ __('ui.delete') }}</button>
                            </form>
                        @endcan
                    </div>
                </li>
            @empty
                <li>{{ __('ui.no_categories') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
