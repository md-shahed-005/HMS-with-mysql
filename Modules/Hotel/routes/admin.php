<?php

use Illuminate\Support\Facades\Route;
use Modules\Hotel\Http\Controllers\AvailabilityController;
use Modules\Hotel\Http\Controllers\BoarderController;
use Modules\Hotel\Http\Controllers\BoarderDocumentController;
use Modules\Hotel\Http\Controllers\BoarderLookupController;
use Modules\Hotel\Http\Controllers\BookingActionController;
use Modules\Hotel\Http\Controllers\BookingBillingController;
use Modules\Hotel\Http\Controllers\BookingChargeController;
use Modules\Hotel\Http\Controllers\BookingController;
use Modules\Hotel\Http\Controllers\BookingOccupantController;
use Modules\Hotel\Http\Controllers\BookingRoomController;
use Modules\Hotel\Http\Controllers\CheckOutController;
use Modules\Hotel\Http\Controllers\HotelDashboardController;
use Modules\Hotel\Http\Controllers\HotelExportController;
use Modules\Hotel\Http\Controllers\HotelSettingController;
use Modules\Hotel\Http\Controllers\InvoiceController;
use Modules\Hotel\Http\Controllers\ItemCategoryController;
use Modules\Hotel\Http\Controllers\ItemController;
use Modules\Hotel\Http\Controllers\PaymentController;
use Modules\Hotel\Http\Controllers\ReportController;
use Modules\Hotel\Http\Controllers\RoomBoardController;
use Modules\Hotel\Http\Controllers\RoomController;
use Modules\Hotel\Http\Controllers\RoomTypeController;
use Modules\Hotel\Http\Controllers\SmsLogController;
use Modules\Hotel\Http\Controllers\SmsTemplateController;
use Modules\Hotel\Http\Controllers\StockMovementController;

/*
| Prefix /admin/hotel, names admin.hotel.* (see HotelServiceProvider).
| Authorization is checked inside the controllers with Gate.
*/

Route::get('/', HotelDashboardController::class)->name('dashboard');

Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
Route::get('reports/{report}', [ReportController::class, 'show'])->name('reports.show');
Route::get('boarders/export', [HotelExportController::class, 'boarders'])->name('boarders.export');
Route::get('bookings/export', [HotelExportController::class, 'bookings'])->name('bookings.export');

Route::get('sms-templates', [SmsTemplateController::class, 'index'])->name('sms-templates.index');
Route::get('sms-templates/{sms_template}/edit', [SmsTemplateController::class, 'edit'])->name('sms-templates.edit');
Route::put('sms-templates/{sms_template}', [SmsTemplateController::class, 'update'])->name('sms-templates.update');
Route::get('sms-logs', SmsLogController::class)->name('sms-logs.index');

Route::get('settings', [HotelSettingController::class, 'edit'])->name('settings.edit');
Route::put('settings', [HotelSettingController::class, 'update'])->name('settings.update');

Route::get('board', RoomBoardController::class)->name('board');
Route::get('availability', AvailabilityController::class)->name('availability');

Route::resource('room-types', RoomTypeController::class)->except('show');
Route::resource('rooms', RoomController::class);

Route::get('boarders/lookup', BoarderLookupController::class)->name('boarders.lookup');
Route::resource('boarders', BoarderController::class);
Route::get('boarders/{boarder}/documents/{attachment}', [BoarderDocumentController::class, 'show'])
    ->scopeBindings()
    ->name('boarders.documents.show');

Route::resource('item-categories', ItemCategoryController::class)->except('show');
Route::resource('items', ItemController::class)->except('show');
Route::get('stock', [StockMovementController::class, 'index'])->name('stock.index');
Route::post('stock', [StockMovementController::class, 'store'])->name('stock.store');

Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])->name('payments.receipt');
Route::get('payments/{payment}/receipt.pdf', [PaymentController::class, 'receiptPdf'])->name('payments.receipt-pdf');

Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
Route::post('invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');

Route::resource('bookings', BookingController::class)->except('destroy');

Route::prefix('bookings/{booking}')->name('bookings.')->scopeBindings()->group(function () {
    Route::post('check-in', [BookingActionController::class, 'checkIn'])->name('check-in');
    Route::post('cancel', [BookingActionController::class, 'cancel'])->name('cancel');
    Route::post('no-show', [BookingActionController::class, 'noShow'])->name('no-show');

    Route::post('rooms', [BookingRoomController::class, 'store'])->name('rooms.store');
    Route::post('rooms/{bookingRoom}/transfer', [BookingRoomController::class, 'transfer'])->name('rooms.transfer');
    Route::patch('rooms/{bookingRoom}/rate', [BookingRoomController::class, 'updateRate'])->name('rooms.rate');
    Route::delete('rooms/{bookingRoom}', [BookingRoomController::class, 'destroy'])->name('rooms.destroy');

    Route::post('occupants', [BookingOccupantController::class, 'store'])->name('occupants.store');
    Route::delete('occupants/{occupant}', [BookingOccupantController::class, 'destroy'])->name('occupants.destroy');

    Route::post('charges', [BookingChargeController::class, 'storeItem'])->name('charges.store');
    Route::post('charges/manual', [BookingChargeController::class, 'storeManual'])->name('charges.manual');
    Route::post('charges/{charge}/return', [BookingChargeController::class, 'markReturned'])->name('charges.return');
    Route::post('charges/{charge}/void', [BookingChargeController::class, 'void'])->name('charges.void');
    Route::post('charges/{charge}/lost', [CheckOutController::class, 'markLost'])->name('charges.lost');

    Route::post('payments', [BookingBillingController::class, 'storePayment'])->name('payments.store');
    Route::patch('discount', [BookingBillingController::class, 'updateDiscount'])->name('discount');
    Route::post('invoices', [BookingBillingController::class, 'storeInterimInvoice'])->name('invoices.store');

    Route::get('check-out', [CheckOutController::class, 'show'])->name('check-out');
    Route::post('check-out', [CheckOutController::class, 'store'])->name('check-out.store');
});
