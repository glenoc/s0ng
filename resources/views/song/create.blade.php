@extends('layout')

@section('style')
<style>
    #textInput {
        font-family: 'PT Mono', monospace;
    }
</style>
@endsection

@section('content')

<div class="card mt-2">
    <div class="card-header d-flex justify-content-between">
        <span class="h2 card-title">{{ __('ui.create_song') }}</span>
    </div>
    <div class="card-body">
        <form action="{{route('song.store')}}" method="POST">
        {{ csrf_field() }}
        <div class="mb-3">
        <label for="titleInput" class="form-label">{{ __('ui.name') }}</label>
        <input type="text" class="form-control" id="titleInput" name="name">
        </div>
        <div class="mb-3">
            <label for="artistInput" class="form-label">{{ __('ui.artist') }}</label>
            <input type="text" class="form-control" id="artistInput" name="artist" list="artistInputData">
            <datalist id="artistInputData">
                @foreach ($artists as $artist)
                    <option value="{{$artist->name}}">
                @endforeach
            </datalist>
            {{-- <select class="form-select" id="artistInput" name="artist" aria-label="Default select example">
                @foreach ($artists as $artist)
                    <option value="{{$artist->id}}">{{$artist->name}}</option>
                @endforeach
            </select> --}}
        </div>
        @include('song._category-selection')
        <div class="mb-3">
        <label for="textInput" class="form-label">{{ __('ui.text') }}</label>
        <textarea class="form-control" id="textInput" name="text" rows="50"></textarea>
        </div>
        <div class="form-check mb-3">
            <input type="hidden" name="hidden_from_guests" value="0">
            <input class="form-check-input" type="checkbox" id="hiddenFromGuests" name="hidden_from_guests" value="1" @checked(old('hidden_from_guests', false))>
            <label class="form-check-label" for="hiddenFromGuests">{{ __('ui.hide_song_from_guests') }}</label>
            @error('hidden_from_guests') <div class="text-danger" role="alert">{{ $message }}</div> @enderror
        </div>
        <input type="submit" value="{{ __('ui.create') }}" class="btn btn-primary">
        </form>
    </div>
</div>
@endsection
