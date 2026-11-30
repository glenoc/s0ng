<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index()
    {
        $showInactive = $this->showInactiveCategories();
        $categories = Category::query()
            ->when(!$showInactive, fn ($query) => $query->visibleOn(now()->toDateString()))
            ->withCount(['songs' => function ($query) use ($showInactive) {
                $query->when(Auth::guest(), fn ($query) => $query->visibleToGuests())
                    ->when(!$showInactive, fn ($query) => $query->visibleByCategories());
            }])
            ->orderBy('name')
            ->get();

        return view('categories.index', ['categories' => $categories]);
    }

    public function show(Category $category)
    {
        $showInactive = $this->showInactiveCategories();
        abort_if(!$showInactive && !$category->isVisibleToday(), 404);

        $categories = fn ($query) => $query->when(
            !$showInactive,
            fn ($query) => $query->visibleOn(now()->toDateString())
        );
        $songs = $category->songs()
            ->with(['artist', 'categories' => $categories])
            ->when(Auth::guest(), fn ($query) => $query->visibleToGuests())
            ->when(!$showInactive, fn ($query) => $query->visibleByCategories())
            ->orderBy('songs.name')
            ->get();
        $assignableSongs = collect();
        $assignedSongIds = [];
        if (Auth::user() !== null && Auth::user()->canManageSongs()) {
            $assignableSongs = Song::query()
                ->with('artist:id,name')
                ->orderBy('songs.name')
                ->get(['songs.id', 'songs.artist_id', 'songs.name']);
            $assignedSongIds = $category->songs()->pluck('songs.id')->all();
        }

        return view('categories.show', [
            'category' => $category,
            'songs' => $songs,
            'assignableSongs' => $assignableSongs,
            'assignedSongIds' => $assignedSongIds,
        ]);
    }

    public function updateSongs(Request $request, Category $category)
    {
        $validated = $request->validate([
            'song_ids' => ['sometimes', 'array'],
            'song_ids.*' => ['integer', 'distinct', 'exists:songs,id'],
        ]);

        $category->songs()->sync($validated['song_ids'] ?? []);

        return redirect()
            ->route('categories.show', $category)
            ->with('status', __('ui.category_songs_updated'));
    }

    public function manageIndex()
    {
        return view('categories.manage', ['categories' => Category::orderBy('name')->get()]);
    }

    public function create()
    {
        return view('categories.form', ['category' => new Category()]);
    }

    public function store(Request $request)
    {
        Category::create($this->validatedCategory($request));

        return redirect()->route('admin.categories.index');
    }

    public function edit(Category $category)
    {
        return view('categories.form', ['category' => $category]);
    }

    public function update(Request $request, Category $category)
    {
        $category->update($this->validatedCategory($request, $category));

        return redirect()->route('admin.categories.index');
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('admin.categories.index');
    }

    public function toggleSeasonalVisibility(Request $request)
    {
        $request->session()->put(
            'show_inactive_categories',
            !$this->showInactiveCategories()
        );

        return redirect()->back();
    }

    private function showInactiveCategories(): bool
    {
        $user = Auth::user();

        return $user !== null
            && $user->canManageSongs()
            && (bool) session('show_inactive_categories', false);
    }

    private function validatedCategory(Request $request, ?Category $category = null): array
    {
        $nameRule = Rule::unique('categories', 'name');
        if ($category) {
            $nameRule->ignore($category->id);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', $nameRule],
            'visible_from' => ['nullable', 'date_format:Y-m-d'],
            'visible_until' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if (
            !empty($validated['visible_from'])
            && !empty($validated['visible_until'])
            && $validated['visible_until'] < $validated['visible_from']
        ) {
            throw ValidationException::withMessages([
                'visible_until' => __('ui.category_end_before_start'),
            ]);
        }

        return $validated;
    }
}
