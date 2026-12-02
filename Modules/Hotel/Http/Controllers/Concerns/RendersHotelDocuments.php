<?php

namespace Modules\Hotel\Http\Controllers\Concerns;

use App\Models\Client;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Modules\Hotel\Models\HotelSetting;

/**
 * Bills and receipts as a print page (any language, the browser shapes Bangla
 * correctly) or as a PDF download.
 *
 * DEPLOY NOTE: dompdf cannot shape Bangla, so PDFs are rendered in English
 * and a non-Latin currency symbol becomes "Tk". Names typed in Bangla will
 * not render in the PDF; use the print page for those.
 */
trait RendersHotelDocuments
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function printView(string $view, int $clientId, array $data): View
    {
        return view($view, $data + $this->documentContext($clientId, forPdf: false));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function pdfDownload(string $view, int $clientId, array $data, string $fileName): Response
    {
        $locale = app()->getLocale();
        app()->setLocale('en');

        try {
            return Pdf::loadView($view, $data + $this->documentContext($clientId, forPdf: true))
                ->setPaper('a4')
                ->download($fileName);
        } finally {
            app()->setLocale($locale);
        }
    }

    /**
     * @return array{client: ?Client, setting: HotelSetting, currency: string, forPdf: bool}
     */
    private function documentContext(int $clientId, bool $forPdf): array
    {
        $setting = HotelSetting::forClient($clientId);
        $symbol = $setting->currency_symbol;

        return [
            'client' => Client::query()->find($clientId),
            'setting' => $setting,
            'currency' => $forPdf && preg_match('/^[\x20-\x7E]*$/', $symbol) !== 1 ? 'Tk ' : $symbol,
            'forPdf' => $forPdf,
        ];
    }
}
