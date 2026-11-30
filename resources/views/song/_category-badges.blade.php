@if (auth()->check() && auth()->user()->show_category_badges && $song->categories->isNotEmpty())
    <span class="d-inline-flex flex-wrap gap-1">
        @foreach ($song->categories as $category)
            <a class="badge text-bg-light text-decoration-none" href="{{ route('categories.show', $category) }}">{{ $category->name }}</a>
        @endforeach
    </span>
@endif
