<?php

namespace App\View\Composers;

use App\Models\Client;
use App\Support\BrandPalette;
use App\Support\ClientContext;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Shares the current client's branding (name, logo, colors) and, for super
 * client users, the list of clients for the switcher.
 */
class ClientBrandingComposer
{
    /** @var Collection<int, Client>|null */
    private ?Collection $switchableClients = null;

    public function __construct(private ClientContext $context) {}

    public function compose(View $view): void
    {
        $brandClient = $this->context->brandingClient();

        $view->with([
            'clientContext' => $this->context,
            'brandClient' => $brandClient,
            'appName' => $brandClient?->name ?? config('app.name', 'Core Foundation'),
            'appLogoUrl' => $brandClient?->logo_url,
            'brandCssVariables' => BrandPalette::cssVariables($brandClient?->primary_color),
            'switchableClients' => $this->switchableClients(),
        ]);
    }

    /**
     * @return Collection<int, Client>
     */
    private function switchableClients(): Collection
    {
        if (! $this->context->isSuper()) {
            return collect();
        }

        return $this->switchableClients ??= Client::query()->orderByDesc('is_super')->orderBy('name')->get(['id', 'name', 'is_super']);
    }
}
