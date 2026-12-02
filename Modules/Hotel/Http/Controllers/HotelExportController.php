<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Support\ClientContext;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Hotel\Exports\ReportExport;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Models\Booking;
use Modules\Hotel\Support\ReportTable;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Excel downloads of the boarder and booking lists (current client only). */
class HotelExportController extends Controller
{
    public function __construct(private ClientContext $context) {}

    public function boarders(): BinaryFileResponse
    {
        Gate::authorize('boarders.view');

        $rows = Boarder::query()->with('client')->orderBy('code')->get()->map(fn (Boarder $boarder) => [
            'code' => $boarder->code,
            'name' => $boarder->name,
            'phone' => $boarder->phone,
            'alt_phone' => $boarder->alt_phone,
            'email' => $boarder->email,
            'id' => $boarder->id_type ? $boarder->id_type->label().' '.$boarder->id_number : null,
            'address' => $boarder->present_address,
            'blacklisted' => $boarder->is_blacklisted ? $boarder->blacklist_reason : null,
            'client' => $boarder->client?->name,
        ])->all();

        $columns = [
            'code' => __('hotel::hotel.code'),
            'name' => __('admin.name'),
            'phone' => __('admin.phone'),
            'alt_phone' => __('hotel::hotel.alt_phone'),
            'email' => __('admin.email'),
            'id' => __('hotel::hotel.id_document'),
            'address' => __('hotel::hotel.present_address'),
            'blacklisted' => __('hotel::hotel.blacklisted'),
        ] + ($this->context->isViewingAll() ? ['client' => __('admin.client')] : []);

        return Excel::download(new ReportExport(new ReportTable(__('hotel::hotel.boarders'), $columns, $rows)), 'boarders.xlsx');
    }

    public function bookings(): BinaryFileResponse
    {
        Gate::authorize('bookings.view');

        $rows = Booking::query()->with(['primaryBoarder', 'activeBookingRooms.room', 'client'])->latest('check_in_date')->get()->map(fn (Booking $booking) => [
            'booking_no' => $booking->booking_no,
            'boarder' => $booking->primaryBoarder?->name,
            'phone' => $booking->primaryBoarder?->phone,
            'rooms' => $booking->activeBookingRooms->map(fn ($span) => $span->room?->room_number)->implode(', '),
            'check_in' => $booking->check_in_date->format('Y-m-d'),
            'check_out' => $booking->check_out_date?->format('Y-m-d'),
            'status' => $booking->status->label(),
            'client' => $booking->client?->name,
        ])->all();

        $columns = [
            'booking_no' => __('hotel::hotel.booking_no'),
            'boarder' => __('hotel::hotel.boarder'),
            'phone' => __('admin.phone'),
            'rooms' => __('hotel::hotel.rooms'),
            'check_in' => __('hotel::hotel.check_in'),
            'check_out' => __('hotel::hotel.check_out'),
            'status' => __('admin.status'),
        ] + ($this->context->isViewingAll() ? ['client' => __('admin.client')] : []);

        return Excel::download(new ReportExport(new ReportTable(__('hotel::hotel.bookings'), $columns, $rows)), 'bookings.xlsx');
    }
}
