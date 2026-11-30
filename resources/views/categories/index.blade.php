@extends('layout')

@section('content')
<div class="card mt-2">
    <div class="card-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h1 class="h2 card-title mb-0">{{ __('ui.categories') }}</h1>
            @can('manage-songs')
                <a class="btn btn-outline-secondary" href="{{ route('admin.categories.index') }}">{{ __('ui.manage_categories') }}</a>
            @endcan
        </div>
    </div>
    <div class="card-body">
        <ul class="list-unstyled mb-0">
            @forelse ($categories as $category)
                <li class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <a href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
                    <span class="badge rounded-pill text-bg-secondary">{{ trans_choice('ui.song_count', $category->songs_count) }}</span>
                    @can('manage-songs')
                        @unless ($category->isVisibleToday())
                            <span class="badge text-bg-warning">{{ __('ui.category_not_currently_visible') }}</span>
                        @endunless
                    @endcan
                </li>
            @empty
                <li>{{ __('ui.no_categories') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
