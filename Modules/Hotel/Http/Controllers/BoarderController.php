<?php

namespace Modules\Hotel\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Services\FileUploadService;
use App\Support\ClientContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Modules\Hotel\Enums\Gender;
use Modules\Hotel\Enums\IdType;
use Modules\Hotel\Http\Requests\BoarderRequest;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Services\AttachmentManager;
use Modules\Hotel\Services\BookingService;
use Modules\Hotel\Support\PhoneNumber;

/**
 * Boarders are limited to the current client by the BelongsToClient global
 * scope, so a bound {boarder} of another client answers 404.
 */
class BoarderController extends Controller
{
    public function __construct(
        private ClientContext $context,
        private FileUploadService $files,
        private AttachmentManager $attachments,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('boarders.view');

        $boarders = Boarder::query()
            ->with('client')
            ->search($this->searchTerm($request->input('q')))
            ->when($request->input('status') === 'blacklisted', fn ($query) => $query->where('is_blacklisted', true))
            ->when($request->input('status') === 'clear', fn ($query) => $query->where('is_blacklisted', false))
            ->sortBy($request->input('sort', 'id'), $request->input('dir', 'desc'))
            ->paginate(20)
            ->withQueryString();

        return view('hotel::boarders.index', [
            'boarders' => $boarders,
            'showClientColumn' => $this->context->isViewingAll(),
        ]);
    }

    public function create(): View|RedirectResponse
    {
        Gate::authorize('boarders.create');

        if ($this->context->isViewingAll()) {
            return redirect()->route('admin.hotel.boarders.index')->with('error', __('admin.select_client_first'));
        }

        return view('hotel::boarders.form', $this->formData(new Boarder));
    }

    public function store(BoarderRequest $request): RedirectResponse
    {
        Gate::authorize('boarders.create');
        abort_if($this->context->isViewingAll(), 422, __('admin.select_client_first'));

        $boarder = Boarder::create($request->boarderAttributes()); // client_id and code come from the current client

        $this->savePhoto($request, $boarder);
        $this->saveDocuments($request, $boarder);

        return redirect()->route('admin.hotel.boarders.show', $boarder)->with('status', __('admin.saved'));
    }

    public function show(Boarder $boarder): View
    {
        Gate::authorize('boarders.view');

        return view('hotel::boarders.show', ['boarder' => $boarder->load(['attachments', 'client'])]);
    }

    public function edit(Boarder $boarder): View
    {
        Gate::authorize('boarders.update');

        return view('hotel::boarders.form', $this->formData($boarder->load('attachments')));
    }

    public function update(BoarderRequest $request, Boarder $boarder): RedirectResponse
    {
        Gate::authorize('boarders.update');

        $boarder->update($request->boarderAttributes());

        $this->savePhoto($request, $boarder);
        $this->saveDocuments($request, $boarder);

        return redirect()->route('admin.hotel.boarders.show', $boarder)->with('status', __('admin.saved'));
    }

    public function destroy(Boarder $boarder, BookingService $bookings): RedirectResponse
    {
        Gate::authorize('boarders.delete');

        if ($bookings->boarderHasOpenBookings($boarder)) {
            return back()->with('error', __('hotel::hotel.boarder_has_bookings'));
        }

        $boarder->delete(); // soft delete; photo and documents are kept for the record

        return redirect()->route('admin.hotel.boarders.index')->with('status', __('admin.deleted'));
    }

    /** A phone typed as +880… or with spaces is searched in its stored 01… form. */
    private function searchTerm(?string $term): ?string
    {
        return PhoneNumber::isBangladeshiMobile($term) ? PhoneNumber::normalize($term) : $term;
    }

    private function savePhoto(BoarderRequest $request, Boarder $boarder): void
    {
        if ($request->hasFile('photo')) {
            $boarder->update(['photo' => $this->files->replace($request->file('photo'), $boarder->photo, "hotel/{$boarder->client_id}/boarder-photos")]);
        } elseif ($request->boolean('remove_photo') && $boarder->photo) {
            Storage::disk('public')->delete($boarder->photo);
            $boarder->update(['photo' => null]);
        }
    }

    private function saveDocuments(BoarderRequest $request, Boarder $boarder): void
    {
        $this->attachments->sync(
            $boarder,
            $request->uploadedDocuments(),
            $request->documentsToRemove(),
            $boarder->documentDirectory(),
            config('hotel.boarder_documents.disk'),
        );
    }

    /**
     * @return array{boarder: Boarder, genders: list<Gender>, idTypes: list<IdType>}
     */
    private function formData(Boarder $boarder): array
    {
        return [
            'boarder' => $boarder,
            'genders' => Gender::cases(),
            'idTypes' => IdType::cases(),
        ];
    }
}
