<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Song;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except('superAdminSetup');
        $this->middleware('can:manage-users')->only(['index', 'create', 'store']);
        $this->middleware('can:isSuperAdmin')->only('destroy');
    }

    function superAdminSetup(){
        if (User::count() == 0 && $_GET['password'] <> ''){
            $user = new User();
            $user->name = 'goc';
            $user->username = 'goc';
            $user->email = 'goc';
            $user->password = Hash::make($_GET['password']);
            $user->isSuperAdmin = 1;
            $user->save();
        }
        return abort(404);
    }

    function index(){
        $users = User::query()
            ->when(!Auth::user()->isSuperAdmin(), fn ($query) => $query->where('isSuperAdmin', false))
            ->orderBy('username')
            ->get();
        return view('users.index')->with(['users' => $users]);
    }

    function show(User $user){
        Gate::authorize('manage-user', $user);

        return $user;
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $rules = [
            'username' => 'required|string|max:191|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ];
        if ($request->user()->isSuperAdmin()) {
            $rules += $this->permissionRules();
        }
        $validated = $request->validate($rules);

        $user = new User();
        $user->name = $request->username;
        $user->username = $request->username;
        $user->email = $request->username;
        $user->password = Hash::make($validated['password']);
        $this->assignPermissions($user, $request);
        $user->save();

        return redirect()->route('users.index')->with('notificationSuccess', __('ui.user_created'));
    }


    public function edit(User $user)
    {
        Gate::authorize('manage-user', $user);

        $isMe = (Auth::user()->id == $user->id);
        $songNotation = $isMe
            ? Song::select('text')->get()->map(fn ($song) => $song->chordNotation())->all()
            : [];
        return view('users.edit', ['user' => $user, 'isMe' => $isMe, 'songNotation' => $songNotation]);
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('manage-user', $user);

        $rules = [
            'username' => 'required|string|max:191|unique:users,username,' . $user->id,
            'password' => 'sometimes|nullable|string|min:6|confirmed',
        ];
        if ($request->user()->isSuperAdmin()) {
            $rules += $this->permissionRules();
        }
        $validated = $request->validate($rules);

        $user->name = $request->username;
        $user->username = $request->username;
        $user->email = $request->username;
        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        $this->assignPermissions($user, $request);
        $user->save();

        return redirect($user->is($request->user()) ? route('home') : route('users.index'));
    }

    private function permissionRules(): array
    {
        return [
            'can_manage_users' => 'sometimes|boolean',
            'can_manage_songs' => 'sometimes|boolean',
            'can_transpose_songs' => 'sometimes|boolean',
        ];
    }

    private function assignPermissions(User $user, Request $request): void
    {
        if (!$request->user()->isSuperAdmin()) {
            return;
        }

        foreach (array_keys($this->permissionRules()) as $permission) {
            $user->{$permission} = $request->boolean($permission);
        }
    }

    public function updateChords(Request $request)
    {
        $validated = $request->validate([
            'known_chords' => 'nullable|array|max:200',
            'known_chords.*' => 'required|string|max:80',
        ]);
        $chords = $validated['known_chords'] ?? [];
        $pattern = '/^[A-GH][#b♯♭]?(?:(?:m|min|maj|M|dim|aug|sus|add|no|omit|alt|[0-9+#b♯♭°øo-]|\([^)]*\))*)(?:\/[A-GHa-gh][#b♯♭]?)?$/u';
        foreach ($chords as $chord) {
            if (!preg_match($pattern, $chord)) {
                throw ValidationException::withMessages(['known_chords' => __('ui.invalid_chord', ['chord' => $chord])]);
            }
        }

        $request->user()->known_chords = array_values(array_unique($chords));
        $request->user()->save();

        return redirect()->route('users.edit', $request->user())->with('chords_saved', true);
    }

    public function toggleCategoryBadges(Request $request)
    {
        $user = $request->user();
        $user->show_category_badges = !$user->show_category_badges;
        $user->save();

        return redirect()->back();
    }

    public function destroy(User $user)
    {
        if (Auth::user() != $user) {
            $user->delete();
        }
        return redirect()->route('users.index');
    }
}
