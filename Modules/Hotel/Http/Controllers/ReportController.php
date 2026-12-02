<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Hotel\Exports\ReportExport;
use Modules\Hotel\Http\Controllers\Concerns\RendersHotelDocuments;
use Modules\Hotel\Services\ReportService;
use Modules\Hotel\Services\StayCalculator;
use Symfony\Component\HttpFoundation\Response;

/**
 * Occupancy, income, dues, item sales, stock and cash book reports for the
 * selected client, on screen or as Excel / PDF.
 */
class ReportController extends Controller
{
    use RendersHotelDocuments;

    public function __construct(private ClientContext $context, private ReportService $reports, private StayCalculator $stay) {}

    public function index(): RedirectResponse
    {
        return redirect()->route('admin.hotel.reports.show', 'occupancy');
    }

    public function show(Request $request, string $report): View|RedirectResponse|Response
    {
        Gate::authorize('hotel_reports.view');
        abort_unless(in_array($report, ReportService::REPORTS, true), 404);

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.dashboard')->with('error', __('admin.select_client_first'));
        }

        $clientId = $this->context->scopedClientId();
        [$from, $to, $group] = $this->range($request, $clientId);

        if ($request->input('format') === 'pdf') {
            app()->setLocale('en'); // dompdf cannot shape Bangla, so PDF headings are built in English
        }

        $table = $this->reports->build($report, $clientId, $from, $to, $group);
        $fileName = "{$report}-{$from->format('Ymd')}-{$to->format('Ymd')}";

        return match ($request->input('format')) {
            'xlsx' => Excel::download(new ReportExport($table), "{$fileName}.xlsx"),
            'pdf' => $this->pdfDownload('hotel::reports.pdf', $clientId, ['table' => $table, 'from' => $from, 'to' => $to, 'dated' => in_array($report, ReportService::DATED, true)], "{$fileName}.pdf"),
            default => view('hotel::reports.show', [
                'report' => $report,
                'reports' => ReportService::REPORTS,
                'table' => $table,
                'from' => $from,
                'to' => $to,
                'group' => $group,
                'dated' => in_array($report, ReportService::DATED, true),
            ]),
        };
    }

    /**
     * The date range: this month up to today by default, at most a year.
     *
     * @return array{0: CarbonImmutable, 1: CarbonImmutable, 2: string}
     */
    private function range(Request $request, int $clientId): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'group' => ['nullable', 'in:day,month'],
            'format' => ['nullable', 'in:xlsx,pdf'],
        ]);

        $today = $this->stay->today($clientId);
        $from = isset($validated['from']) ? CarbonImmutable::parse($validated['from']) : $today->startOfMonth();
        $to = isset($validated['to']) ? CarbonImmutable::parse($validated['to']) : $today;

        if ($from->diffInDays($to) > 366) {
            $from = $to->subDays(366);
        }

        return [$from, $to, $validated['group'] ?? 'day'];
    }
}
