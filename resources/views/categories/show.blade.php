@extends('layout')

@section('content')
<div class="card mt-2">
    <div class="card-header">
        <h1 class="h2 card-title mb-0">{{ $category->name }}</h1>
        @can('manage-songs')
            @unless ($category->isVisibleToday())
                <span class="badge text-bg-warning">{{ __('ui.category_not_currently_visible') }}</span>
            @endunless
        @endcan
    </div>
    <div class="card-body">
        <ul class="list-unstyled mb-0">
            @auth
                @php($songTranspositions = auth()->user()->transpositionSongs->keyBy('id'))
            @endauth
            @forelse ($songs as $song)
                <li class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <span>
                        <a href="{{ route('song.show', $song) }}">{{ $song->name }} - {{ $song->artist->name }}</a>
                        @include('song._category-badges', ['song' => $song])
                    </span>
                    @include('song.playability')
                </li>
            @empty
                <li>{{ __('ui.no_songs_in_category') }}</li>
            @endforelse
        </ul>
    </div>
</div>
@endsection
