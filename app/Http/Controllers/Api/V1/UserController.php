<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Support\ClientContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('users.view');

        $users = User::with('roles')
            ->search($request->query('q'))
            ->sortBy($request->query('sort'), $request->query('dir'))
            ->paginate(min((int) $request->query('per_page', 15), 100));

        return UserResource::collection($users);
    }

    public function show(User $user)
    {
        Gate::authorize('users.view');

        return new UserResource($user->load('roles'));
    }

    public function store(Request $request)
    {
        Gate::authorize('users.create');

        // super client users must choose the client with the X-Client-Id header
        $clientId = app(ClientContext::class)->scopedClientId();
        abort_if($clientId === null, 422, __('admin.select_client_first'));

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'min:8'],
            'role' => ['required', Rule::exists('roles', 'name')->where('client_id', $clientId)],
        ]);

        $user = User::create(collect($data)->except('role')->all()); // client_id comes from the current client
        $user->syncClientRoles($data['role']);

        return (new UserResource($user->load('roles')))->response()->setStatusCode(201);
    }

    public function update(Request $request, User $user)
    {
        Gate::authorize('users.update');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', "unique:users,email,{$user->id}"],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $user->update($data);

        return new UserResource($user->load('roles'));
    }

    public function destroy(User $user)
    {
        Gate::authorize('users.delete');
        $user->delete();

        return response()->noContent();
    }
}
