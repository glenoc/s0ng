<?php

namespace App\Http\Controllers;

use App\Models\Artist;
use App\Models\Category;
use Illuminate\Http\Request;
use App\Models\Song;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SongController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->only(['create', 'store', 'edit', 'update', 'destroy']);
        $this->middleware('can:manage-songs')->only(['create', 'store', 'edit', 'update']);
        $this->middleware('can:isSuperAdmin')->only('destroy');
    }
    //
    public function index(){
        $showInactiveCategories = $this->showInactiveCategories();
        $categories = fn ($query) => $query->when(
            !$showInactiveCategories,
            fn ($query) => $query->visibleOn(now()->toDateString())
        );
        $songs = Song::with(['artist', 'categories' => $categories])
            ->when(Auth::guest(), fn ($query) => $query->visibleToGuests())
            ->when(!$showInactiveCategories, fn ($query) => $query->visibleByCategories())
            ->orderBy('name')
            ->get();
        return view('song.index', ['songs' => $songs]);
    }

    public function notationReview()
    {
        $songs = Song::with('artist')->orderBy('name')->get();

        return view('song.notation-review', ['songs' => $songs]);
    }

    public function notationReviewData()
    {
        return response()->json(Song::select('text')->get()->map(fn ($song) => $song->chordNotation()));
    }

    public function printAll()
    {
        $songs = Song::with('artist')->orderBy('name')->get();
        $transpositions = DB::table('song_transpositions')
            ->where('user_id', Auth::id())
            ->get()
            ->keyBy('song_id');

        return view('song.print', ['songs' => $songs, 'transpositions' => $transpositions]);
    }

    public function search(Request $request){
        $request->validate(['search' => 'required|string|max:80']);
        $showInactiveCategories = $this->showInactiveCategories();
        $categories = fn ($query) => $query->when(
            !$showInactiveCategories,
            fn ($query) => $query->visibleOn(now()->toDateString())
        );
        $songs = Song::with(['artist', 'categories' => $categories])
            ->when(Auth::guest(), fn ($query) => $query->visibleToGuests())
            ->when(!$showInactiveCategories, fn ($query) => $query->visibleByCategories())
            ->where('name', 'like', '%'.$request->search.'%')
            ->orderBy('name')
            ->get();
        return view('song.search', ['songs' => $songs, 'search' => $request->search]);
    }

        /**
        * Show the form for creating a new resource.
        *
        * @return Response
        */
        public function create()
        {
            $artists = Artist::get(['id', 'name']);
            $categories = Category::orderBy('name')->get();
            return view('song.create', ['artists' => $artists, 'categories' => $categories]);
        }

        /**
            * Store a newly created resource in storage.
            *
            * @return Response
            */
        public function store(Request $request)
        {
            $validated = $request->validate([
                'name' => 'required|unique:songs,name|max:255',
                'artist' => 'required|max:255',
                'text' => 'required',
                'hidden_from_guests' => 'sometimes|boolean',
                'category_ids' => 'sometimes|array',
                'category_ids.*' => 'integer|distinct|exists:categories,id',
            ]);

            $artist = Artist::where('name', $request->artist)->first();
            if ($artist == null){
                $artist = new Artist();
                $artist->name = $request->artist;
                $artist->save();
            }

            $song = new Song();
            $song->name = $request->name;
            $song->text = $request->text;
            $song->hidden_from_guests = $validated['hidden_from_guests'] ?? false;
            $song->artist()->associate($artist);
            $song->save();
            $song->categories()->sync($validated['category_ids'] ?? []);

            return redirect(route('song.index'));
        }

        /**
            * Display the specified resource.
            *
            * @param  Song $song
            * @return Response
            */
        public function show(Song $song)
        {
            abort_if(Auth::guest() && $song->hidden_from_guests, 404);
            $showInactiveCategories = $this->showInactiveCategories();
            abort_if(!$showInactiveCategories && !$song->isVisibleByCategories(), 404);

            $song->load([
                'artist',
                'categories' => fn ($query) => $query->when(
                    !$showInactiveCategories,
                    fn ($query) => $query->visibleOn(now()->toDateString())
                ),
            ]);

            $lines = $song->lines();

            $transposition = Auth::check()
                ? DB::table('song_transpositions')->where('user_id', Auth::id())->where('song_id', $song->id)->first()
                : null;
            $autoscrollSpeed = Auth::check()
                ? DB::table('song_autoscroll_preferences')->where('user_id', Auth::id())->where('song_id', $song->id)->value('speed')
                : null;

            return view('song.show', ['song' => $song, 'lines' => $lines, 'transposition' => $transposition, 'autoscrollSpeed' => $autoscrollSpeed]);
        }

        public function saveTransposition(Request $request, Song $song)
        {
            $validated = $request->validate([
                'semitones' => 'required|integer|between:-12,12',
                'capo' => 'required|integer|between:0,24',
            ]);

            DB::table('song_transpositions')->upsert(
                [['user_id' => $request->user()->id, 'song_id' => $song->id, 'semitones' => $validated['semitones'], 'capo' => $validated['capo'], 'updated_at' => now(), 'created_at' => now()]],
                ['user_id', 'song_id'],
                ['semitones', 'capo', 'updated_at']
            );

            return redirect()->route('song.show', $song);
        }

        public function saveAutoscroll(Request $request, Song $song)
        {
            $validated = $request->validate([
                'speed' => 'required|integer|between:1,100',
            ]);

            DB::table('song_autoscroll_preferences')->upsert(
                [['user_id' => $request->user()->id, 'song_id' => $song->id, 'speed' => $validated['speed'], 'updated_at' => now(), 'created_at' => now()]],
                ['user_id', 'song_id'],
                ['speed', 'updated_at']
            );

            return response()->noContent();
        }

        /**
            * Show the form for editing the specified resource.
            *
            * @param  Song $song
            * @return Response
            */
        public function edit(Song $song)
        {
            $artists = Artist::get(['id', 'name']);
            $categories = Category::orderBy('name')->get();

            return view('song.edit', [
                'song' => $song->load(['artist', 'categories']),
                'artists' => $artists,
                'categories' => $categories,
            ]);
        }

        /**
            * Update the specified resource in storage.
            *
            * @param  Song $song
            * @param  Request $request
            * @return Response
            */
        public function update(Song $song, Request $request)
        {
            $validated = $request->validate([
                'name' => 'required|unique:songs,name,'.$song->id.'|max:255',
                'artist' => 'required|max:255',
                'text' => 'required',
                'hidden_from_guests' => 'sometimes|boolean',
                'category_ids' => 'sometimes|array',
                'category_ids.*' => 'integer|distinct|exists:categories,id',
            ]);

            $artist = Artist::where('name', $request->artist)->first();
            if ($artist == null){
                $artist = new Artist();
                $artist->name = $request->artist;
                $artist->save();
            }

            $song->name = $request->name;
            $song->text = $request->text;
            $song->hidden_from_guests = $validated['hidden_from_guests'] ?? $song->hidden_from_guests;
            $song->artist()->associate($artist);
            $song->save();
            $song->categories()->sync($validated['category_ids'] ?? []);

            return redirect(route('song.index'));
        }

        /**
            * Remove the specified resource from storage.
            *
            * @param  Song $song
            * @return Response
            */
        public function destroy(Song $song)
        {
            $song->delete();

            return redirect(route('song.index'));
        }

        private function showInactiveCategories(): bool
        {
            $user = Auth::user();

            return $user !== null
                && $user->canManageSongs()
                && (bool) session('show_inactive_categories', false);
        }
}
