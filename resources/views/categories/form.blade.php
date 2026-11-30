@extends('layout')

@section('content')
<div class="card mt-2">
    <div class="card-header">
        <h1 class="h2 card-title mb-0">{{ $category->exists ? __('ui.edit_category') : __('ui.create_category') }}</h1>
    </div>
    <div class="card-body">
        <form method="POST" action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}">
            @csrf
            @if ($category->exists)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label for="category-name" class="form-label">{{ __('ui.category_name') }}</label>
                <input id="category-name" class="form-control" type="text" name="name" value="{{ old('name', $category->name) }}" required>
                @error('name') <div class="text-danger" role="alert">{{ $message }}</div> @enderror
            </div>
            <fieldset class="mb-3">
                <legend class="fs-6">{{ __('ui.category_visibility_dates') }}</legend>
                <p class="form-text">{{ __('ui.category_visibility_help') }}</p>
                <div class="mb-3">
                    <label for="visible-from" class="form-label">{{ __('ui.visible_from') }}</label>
                    <input id="visible-from" class="form-control" type="date" name="visible_from"
                        value="{{ old('visible_from', $category->visible_from?->format('Y-m-d')) }}">
                    @error('visible_from') <div class="text-danger" role="alert">{{ $message }}</div> @enderror
                </div>
                <div class="mb-3">
                    <label for="visible-until" class="form-label">{{ __('ui.visible_until') }}</label>
                    <input id="visible-until" class="form-control" type="date" name="visible_until"
                        value="{{ old('visible_until', $category->visible_until?->format('Y-m-d')) }}">
                    @error('visible_until') <div class="text-danger" role="alert">{{ $message }}</div> @enderror
                </div>
            </fieldset>
            <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
        </form>
    </div>
</div>
@endsection
