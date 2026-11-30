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
@can('manage-songs')
    @php($selectedSongIds = old('song_ids', $assignedSongIds))
    @php($selectedSongIds = is_array($selectedSongIds) ? array_map('intval', $selectedSongIds) : $assignedSongIds)
    <div class="card mt-3">
        <div class="card-header">
            <h2 class="h5 card-title mb-0">{{ __('ui.assign_songs_to_category') }}</h2>
        </div>
        <div class="card-body">
            <p>{{ __('ui.category_songs_help') }}</p>
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            <form id="category-song-form" method="POST" action="{{ route('admin.categories.songs.update', $category) }}">
                @csrf
                <div id="category-song-tools" class="mb-3" hidden>
                    <label class="visually-hidden" for="category-song-filter">{{ __('ui.search_songs_to_assign') }}</label>
                    <input id="category-song-filter" class="form-control mb-2" type="search" placeholder="{{ __('ui.search_songs_to_assign') }}">
                    <div class="d-flex flex-wrap gap-2">
                        <button id="category-song-select-visible" class="btn btn-sm btn-outline-secondary" type="button">{{ __('ui.select_visible_songs') }}</button>
                        <button id="category-song-deselect-visible" class="btn btn-sm btn-outline-secondary" type="button">{{ __('ui.deselect_visible_songs') }}</button>
                    </div>
                </div>
                <div class="list-group mb-3">
                    @forelse ($assignableSongs as $assignableSong)
                        <label class="list-group-item d-flex align-items-center gap-2" data-category-song-option data-search="{{ $assignableSong->name }} {{ $assignableSong->artist->name }}">
                            <input class="form-check-input mt-0" type="checkbox" name="song_ids[]" value="{{ $assignableSong->id }}"
                                @checked(in_array($assignableSong->id, $selectedSongIds, true))>
                            <span>{{ $assignableSong->name }} <span class="text-body-secondary">- {{ $assignableSong->artist->name }}</span></span>
                        </label>
                    @empty
                        <p class="list-group-item mb-0">{{ __('ui.no_songs_to_assign') }}</p>
                    @endforelse
                </div>
                @error('song_ids')
                    <div class="text-danger mb-2" role="alert">{{ $message }}</div>
                @enderror
                @error('song_ids.*')
                    <div class="text-danger mb-2" role="alert">{{ $message }}</div>
                @enderror
                <button class="btn btn-primary" type="submit">{{ __('ui.save') }}</button>
            </form>
        </div>
    </div>
@endcan
@endsection
