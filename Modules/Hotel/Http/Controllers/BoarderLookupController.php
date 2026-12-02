<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Support\PhoneNumber;

/** Boarder search for the booking forms (name, phone, code or ID number). */
class BoarderLookupController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        Gate::authorize('boarders.view');

        $term = trim((string) $request->input('q'));

        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }

        $term = PhoneNumber::isBangladeshiMobile($term) ? PhoneNumber::normalize($term) : $term;

        $boarders = Boarder::query()
            ->search($term)
            ->orderBy('name')
            ->limit(10)
            ->get(['id', 'code', 'name', 'phone', 'is_blacklisted', 'blacklist_reason']);

        return response()->json($boarders->map(fn (Boarder $boarder) => [
            'id' => $boarder->id,
            'code' => $boarder->code,
            'name' => $boarder->name,
            'phone' => $boarder->phone,
            'is_blacklisted' => $boarder->is_blacklisted,
            'blacklist_reason' => $boarder->blacklist_reason,
        ]));
    }
}
