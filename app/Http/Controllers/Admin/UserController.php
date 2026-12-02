<?php

namespace App\Http\Controllers\Admin;

use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Models\Role;
use App\Models\User;
use App\Notifications\UserCreatedNotification;
use App\Services\FileUploadService;
use App\Support\ClientContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Users are limited to the current client by the BelongsToClient global scope,
 * so every query and every bound {user} only sees the current client's users.
 */
class UserController extends Controller
{
    public function __construct(private FileUploadService $files, private ClientContext $context) {}

    private function filtered(Request $request)
    {
        return User::query()
            ->with(['roles', 'client'])
            ->search($request->input('q'))
            ->when($request->filled('role'), fn ($q) => $q->whereHas('roles', fn ($r) => $r->where('name', $request->input('role'))))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
            ->sortBy($request->input('sort'), $request->input('dir'));
    }

    public function index(Request $request)
    {
        Gate::authorize('users.view');

        return view('admin.users.index', [
            'users' => $this->filtered($request)->paginate(15)->withQueryString(),
            'roles' => Role::query()->inClientContext()->distinct()->orderBy('name')->pluck('name'),
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create()
    {
        Gate::authorize('users.create');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.users.index')->with('error', __('admin.select_client_first'));
        }

        return view('admin.users.form', [
            'user' => new User,
            'roles' => Role::forClient($this->context->scopedClientId())->orderBy('name')->pluck('name'),
        ]);
    }

    public function store(UserRequest $request)
    {
        Gate::authorize('users.create');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        $data = $request->safe()->except(['role', 'avatar']);
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->files->store($request->file('avatar'), 'avatars');
        }

        $user = User::create($data); // client_id comes from the current client
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->syncClientRoles($request->input('role'));

        User::query()
            ->where('client_id', $user->client_id)
            ->whereHas('roles', fn ($q) => $q->where('name', 'admin'))
            ->get()
            ->each->notify(new UserCreatedNotification($user));

        return redirect()->route('admin.users.index')->with('status', __('admin.saved'));
    }

    public function edit(User $user)
    {
        Gate::authorize('users.update');

        return view('admin.users.form', [
            'user' => $user,
            'roles' => Role::forClient($user->client_id)->orderBy('name')->pluck('name'),
        ]);
    }

    public function update(UserRequest $request, User $user)
    {
        Gate::authorize('users.update');

        $data = $request->safe()->except(['role', 'avatar', 'password']);
        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->files->replace($request->file('avatar'), $user->avatar, 'avatars');
        }

        $user->update($data);
        $user->syncClientRoles($request->input('role'));

        return redirect()->route('admin.users.index')->with('status', __('admin.saved'));
    }

    public function destroy(Request $request, User $user)
    {
        Gate::authorize('users.delete');
        abort_if($user->is($request->user()), 422, 'You cannot delete yourself.');

        $user->delete(); // soft delete

        return back()->with('status', __('admin.deleted'));
    }

    public function export(Request $request, string $format)
    {
        Gate::authorize('users.export');

        if ($format === 'xlsx') {
            return Excel::download(new UsersExport($request->only(['q', 'role', 'status'])), 'users.xlsx');
        }

        // DEPLOY NOTE: dompdf cannot shape Bangla (conjuncts render broken). For Bangla PDFs
        // use mPDF (composer require mpdf/mpdf) or headless Chrome (spatie/browsershot). English is fine here.
        $users = $this->filtered($request)->limit(1000)->get();
        $brandName = $this->context->brandingClient()?->name ?? config('app.name');

        return Pdf::loadView('admin.exports.users', compact('users', 'brandName'))->setPaper('a4')->download('users.pdf');
    }
}
