<?php

namespace Modules\Hotel\Http\Requests;

use App\Services\FileUploadService;
use App\Support\ClientContext;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Hotel\Enums\Gender;
use Modules\Hotel\Enums\IdType;
use Modules\Hotel\Models\Boarder;
use Modules\Hotel\Support\PhoneNumber;

/**
 * Only name and phone are required. An ID number must be unique within the
 * client when given; a national ID (NID) has 10, 13 or 17 digits.
 */
class BoarderRequest extends FormRequest
{
    private const OTHER_PHONE_PATTERN = '/^\+?\d{6,15}$/';

    private const NID_PATTERN = '/^(\d{10}|\d{13}|\d{17})$/';

    public function authorize(): bool
    {
        return true; // permission is enforced in the controller
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $boarder = $this->route('boarder');
        $documents = config('hotel.boarder_documents');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:'.PhoneNumber::BD_MOBILE_PATTERN],
            'alt_phone' => ['nullable', 'string', 'regex:'.self::OTHER_PHONE_PATTERN],
            'email' => ['nullable', 'email', 'max:255'],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'id_type' => ['nullable', 'required_with:id_number', Rule::enum(IdType::class)],
            'id_number' => [
                'nullable', 'required_with:id_type', 'string', 'max:30',
                Rule::when($this->input('id_type') === IdType::Nid->value, ['regex:'.self::NID_PATTERN]),
                Rule::unique('hotel_boarders', 'id_number')
                    ->where('client_id', $this->targetClientId())
                    ->where('id_type', (string) $this->input('id_type'))
                    ->ignore($boarder?->id),
            ],
            'present_address' => ['nullable', 'string', 'max:1000'],
            'permanent_address' => ['nullable', 'string', 'max:1000'],
            'occupation' => ['nullable', 'string', 'max:255'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'regex:'.self::OTHER_PHONE_PATTERN],
            'photo' => ['nullable', ...FileUploadService::IMAGE_RULES],
            'remove_photo' => ['boolean'],
            'is_blacklisted' => ['boolean'],
            'blacklist_reason' => ['nullable', 'required_if:is_blacklisted,true', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'documents' => ['array', 'max:'.$documents['max_files']],
            'documents.*' => ['file', 'mimes:'.implode(',', $documents['mimes']), 'max:'.$documents['max_kb']],
            'remove_documents' => ['array'],
            'remove_documents.*' => ['integer'],
        ];
    }

    /**
     * Kept documents plus new uploads must stay within the limit.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $boarder = $this->route('boarder');

            if (! $boarder instanceof Boarder || $validator->errors()->isNotEmpty()) {
                return;
            }

            $max = config('hotel.boarder_documents.max_files');
            $kept = $boarder->attachments()->whereKeyNot(array_map('intval', $this->input('remove_documents', [])))->count();

            if ($kept + count($this->file('documents', [])) > $max) {
                $validator->errors()->add('documents', __('hotel::hotel.too_many_documents', ['max' => $max]));
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => __('hotel::hotel.invalid_bd_mobile'),
            'alt_phone.regex' => __('hotel::hotel.invalid_phone'),
            'emergency_contact_phone.regex' => __('hotel::hotel.invalid_phone'),
            'id_number.regex' => __('hotel::hotel.invalid_nid'),
            'id_number.unique' => __('hotel::hotel.id_number_taken'),
            'blacklist_reason.required_if' => __('hotel::hotel.blacklist_reason_required'),
        ];
    }

    /**
     * The boarder's own columns (files and removal lists are handled separately).
     *
     * @return array<string, mixed>
     */
    public function boarderAttributes(): array
    {
        $data = collect($this->validated())
            ->except(['photo', 'remove_photo', 'documents', 'remove_documents'])
            ->all();

        if (! $data['is_blacklisted']) {
            $data['blacklist_reason'] = null;
        }

        return $data;
    }

    /** @return list<UploadedFile> */
    public function uploadedDocuments(): array
    {
        return $this->file('documents', []);
    }

    /** @return list<int> */
    public function documentsToRemove(): array
    {
        return array_map('intval', $this->validated('remove_documents', []));
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'phone' => PhoneNumber::normalize($this->input('phone')),
            'alt_phone' => PhoneNumber::normalize($this->input('alt_phone')),
            'emergency_contact_phone' => PhoneNumber::normalize($this->input('emergency_contact_phone')),
            'id_number' => filled($this->input('id_number')) ? preg_replace('/\s+/', '', (string) $this->input('id_number')) : null,
            'id_type' => filled($this->input('id_type')) ? $this->input('id_type') : null,
            'is_blacklisted' => $this->boolean('is_blacklisted'),
            'remove_photo' => $this->boolean('remove_photo'),
        ]);
    }

    /** The client the boarder belongs to (or will be created in). */
    private function targetClientId(): ?int
    {
        return $this->route('boarder')?->client_id ?? app(ClientContext::class)->scopedClientId();
    }
}
