<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Role;
use App\Support\ClientContext;
use App\Support\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;

/**
 * Every client manages its own roles. Access is limited by the
 * `can:roles.manage` route middleware and by the current client context.
 */
class RoleController extends Controller
{
    private const PROTECTED = [PermissionCatalog::SUPER_ADMIN_ROLE];

    public function __construct(private ClientContext $context) {}

    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::query()->inClientContext()->with('client')->withCount(['users', 'permissions'])->orderBy('client_id')->orderBy('name')->get(),
            'showClientName' => $this->context->isViewingAll(),
        ]);
    }

    public function create()
    {
        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.roles.index')->with('error', __('admin.select_client_first'));
        }

        $client = $this->context->viewingClient();

        return view('admin.roles.form', [
            'role' => new Role,
            'client' => $client,
            'permissions' => $this->permissionGroups($client),
        ]);
    }

    public function store(Request $request)
    {
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        $client = $this->context->viewingClient();
        $data = $this->validated($request, $client);

        Role::create(['name' => $data['name'], 'guard_name' => 'web', 'client_id' => $client->id])
            ->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('status', __('admin.saved'));
    }

    public function edit(Role $role)
    {
        $this->ensureEditable($role);

        return view('admin.roles.form', [
            'role' => $role,
            'client' => $role->client,
            'permissions' => $this->permissionGroups($role->client),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        $this->ensureEditable($role);

        $data = $this->validated($request, $role->client, $role);

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions'] ?? []);

        return redirect()->route('admin.roles.index')->with('status', __('admin.saved'));
    }

    public function destroy(Role $role)
    {
        $this->ensureVisible($role);
        abort_if(in_array($role->name, self::PROTECTED, true) || $role->users()->exists(), 422);

        $role->delete();

        return back()->with('status', __('admin.deleted'));
    }

    /** Roles of other clients answer 404 so their existence is not revealed. */
    private function ensureVisible(Role $role): void
    {
        abort_unless($this->context->canAccess($role->client_id), 404);
    }

    private function ensureEditable(Role $role): void
    {
        $this->ensureVisible($role);
        abort_if(in_array($role->name, self::PROTECTED, true), 403);
    }

    /**
     * @return array{name: string, permissions?: list<string>}
     */
    private function validated(Request $request, Client $client, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required', 'string', 'max:50',
                Rule::notIn(self::PROTECTED),
                Rule::unique('roles', 'name')->where('client_id', $client->id)->ignore($role?->id),
            ],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in(PermissionCatalog::assignableTo($client->is_super))],
        ]);
    }

    /** Permissions this client's roles may hold, grouped by prefix (users, roles, ...). */
    private function permissionGroups(Client $client)
    {
        return Permission::query()
            ->whereIn('name', PermissionCatalog::assignableTo($client->is_super))
            ->orderBy('name')
            ->get()
            ->groupBy(fn ($p) => explode('.', $p->name)[0]);
    }
}
