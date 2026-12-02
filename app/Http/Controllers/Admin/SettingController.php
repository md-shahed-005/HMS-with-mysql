<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandingRequest;
use App\Services\FileUploadService;
use App\Support\ClientContext;
use Illuminate\Support\Facades\Gate;

/**
 * Lets a client edit its own profile and branding (name, logo, color, ...).
 * A super user edits whichever client is selected in the switcher.
 */
class SettingController extends Controller
{
    public function __construct(private ClientContext $context) {}

    public function edit()
    {
        Gate::authorize('settings.manage');

        return view('admin.settings.edit', ['client' => $this->context->brandingClient()]);
    }

    public function update(BrandingRequest $request, FileUploadService $files)
    {
        Gate::authorize('settings.manage');

        $client = $this->context->brandingClient();
        $data = $request->safe()->except('logo');

        if ($request->hasFile('logo')) {
            $data['logo'] = $files->replace($request->file('logo'), $client->logo, 'clients/'.$client->id);
        }

        $client->update($data);

        activity('settings')->performedOn($client)->causedBy($request->user())->log('Branding updated');

        return back()->with('status', __('admin.saved'));
    }
}
