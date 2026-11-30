@php($selectedCategoryIds = old('category_ids', isset($song) ? $song->categories->modelKeys() : []))
@php($selectedCategoryIds = is_array($selectedCategoryIds) ? $selectedCategoryIds : [])
<fieldset class="mb-3">
    <legend class="fs-6">{{ __('ui.categories') }}</legend>
    @forelse ($categories as $category)
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="category-{{ $category->id }}"
                name="category_ids[]" value="{{ $category->id }}"
                @checked(in_array($category->id, $selectedCategoryIds))>
            <label class="form-check-label" for="category-{{ $category->id }}">
                {{ $category->name }}
                @unless ($category->isVisibleToday())
                    <span class="text-body-secondary">({{ __('ui.category_not_currently_visible') }})</span>
                @endunless
            </label>
        </div>
    @empty
        <p class="form-text">{{ __('ui.no_categories_create_first') }}</p>
    @endforelse
    @can('manage-songs')
        <a class="d-inline-block mt-2" href="{{ route('admin.categories.create') }}">{{ __('ui.create_category') }}</a>
    @endcan
</fieldset>
