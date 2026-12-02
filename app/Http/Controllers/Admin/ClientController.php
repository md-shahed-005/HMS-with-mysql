<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ResolveClientContext;
use App\Http\Requests\Admin\ClientRequest;
use App\Models\Client;
use App\Services\ClientProvisioner;
use App\Services\FileUploadService;
use App\Support\ClientContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Client (tenant) management for the super client. Access is limited by the
 * `can:clients.manage` route middleware, which only super client users can pass.
 */
class ClientController extends Controller
{
    public function __construct(private FileUploadService $files) {}

    public function index(Request $request)
    {
        $clients = Client::query()
            ->withCount('users')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.$request->input('q').'%')
                ->orWhere('email', 'like', '%'.$request->input('q').'%')))
            ->when($request->filled('status'), fn ($q) => $q->where('is_active', $request->input('status') === 'active'))
            ->orderByDesc('is_super')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.clients.index', compact('clients'));
    }

    public function create()
    {
        return view('admin.clients.form', ['client' => new Client]);
    }

    public function store(ClientRequest $request, ClientProvisioner $provisioner)
    {
        $data = $request->safe();

        $client = $provisioner->create(
            $data->except(['logo', 'admin_name', 'admin_email', 'admin_password', 'admin_password_confirmation']),
            ['name' => $data['admin_name'], 'email' => $data['admin_email'], 'password' => $data['admin_password']],
        );

        if ($request->hasFile('logo')) {
            $client->update(['logo' => $this->files->store($request->file('logo'), 'clients/'.$client->id)]);
        }

        return redirect()->route('admin.clients.index')->with('status', __('admin.saved'));
    }

    public function edit(Client $client)
    {
        return view('admin.clients.form', ['client' => $client->loadCount('users')]);
    }

    public function update(ClientRequest $request, Client $client)
    {
        $data = $request->safe()->except('logo');

        if ($client->is_super) {
            $data['is_active'] = true; // the super client can never be switched off
        }

        if ($request->hasFile('logo')) {
            $data['logo'] = $this->files->replace($request->file('logo'), $client->logo, 'clients/'.$client->id);
        }

        $client->update($data);

        return redirect()->route('admin.clients.index')->with('status', __('admin.saved'));
    }

    public function destroy(Client $client)
    {
        abort_if($client->is_super, 422, 'The super client cannot be deleted.');

        $client->delete(); // soft delete: its users can no longer sign in

        return back()->with('status', __('admin.deleted'));
    }

    /**
     * Choose which client a super user is looking at ("all" clears the filter).
     */
    public function switch(Request $request, ClientContext $context)
    {
        abort_unless($context->isSuper(), 403);

        $data = $request->validate([
            'client_id' => ['nullable', Rule::exists('clients', 'id')->whereNull('deleted_at')],
        ]);

        if (blank($data['client_id'] ?? null)) {
            $request->session()->forget(ResolveClientContext::SESSION_KEY);
        } else {
            $request->session()->put(ResolveClientContext::SESSION_KEY, (int) $data['client_id']);
        }

        // A record page (e.g. /admin/users/5/edit) belongs to the previous client
        // and would answer 404 now, so go to the dashboard instead.
        $previousPath = (string) parse_url(url()->previous(), PHP_URL_PATH);

        if (preg_match('#/\d+(/|$)#', $previousPath) === 1) {
            return redirect()->route('admin.dashboard');
        }

        return back();
    }
}
