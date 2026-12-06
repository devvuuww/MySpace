<?php

namespace App\Http\Requests;

use App\Models\AuditoriumRequirement;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\UploadedDocumentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBookingRequest extends FormRequest
{
    public const DOC_KEY_MAP = [
        'room_permission_form' => 'room_permission',
        'event_layout' => 'event_layout',
        'event_rundown' => 'event_rundown',
        'work_permit_doc' => 'work_permit',
        'jsa_doc' => 'jsa',
        'ktp_doc' => 'ktp',
        'ktp_docs' => 'ktp',
        'goods_in_out_doc' => 'goods_in_out',
    ];

    public const KEY_TO_INPUT = [
        'room_permission' => 'room_permission_form',
        'event_layout' => 'event_layout',
        'event_rundown' => 'event_rundown',
        'work_permit' => 'work_permit_doc',
        'jsa' => 'jsa_doc',
        'ktp' => 'ktp_doc',
        'goods_in_out' => 'goods_in_out_doc',
    ];

    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        $rawVendor = $this->has('has_vendor')
            ? $this->input('has_vendor')
            : ($this->has('vendor_involved') ? $this->input('vendor_involved') : false);

        $hasVendor = filter_var($rawVendor, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

        $rawGoods = $this->has('has_goods_in_out')
            ? $this->input('has_goods_in_out')
            : ($this->has('goods_in_out') ? $this->input('goods_in_out') : false);

        $hasGoods = filter_var($rawGoods, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

        $merged = [
            'has_vendor' => $hasVendor,
            'has_goods_in_out' => $hasGoods,
        ];

        if ($this->has('requester_type') && is_string($this->input('requester_type'))) {
            $merged['requester_type'] = strtoupper($this->input('requester_type'));
        }

        if ($this->has('multimedia_needs') && is_string($this->input('multimedia_needs'))) {
            $mm = strtoupper($this->input('multimedia_needs'));
            if ($mm === 'CAMERA_CABLES') {
                $mm = AuditoriumRequirement::CAMERA_AND_CABLES;
            }
            $merged['multimedia_needs'] = $mm;
        }

        $this->merge($merged);

        // Persist any valid uploaded files into the server draft session immediately so they survive validation redirects
        $this->stashValidUploadedFilesToDraft();
    }

    protected function deleteDraftEntryFiles(?array $entry): void
    {
        if (! is_array($entry)) {
            return;
        }

        $paths = [];
        if (! empty($entry['path']) && is_string($entry['path'])) {
            $paths[] = $entry['path'];
        }
        if (! empty($entry['items']) && is_array($entry['items'])) {
            foreach ($entry['items'] as $it) {
                if (! empty($it['path']) && is_string($it['path'])) {
                    $paths[] = $it['path'];
                }
            }
        }

        foreach (array_unique($paths) as $p) {
            if (Storage::disk('local')->exists($p)) {
                Storage::disk('local')->delete($p);
            }
        }
    }

    protected function stashValidUploadedFilesToDraft(): void
    {
        if (! $this->hasSession() || ! auth()->check()) {
            return;
        }

        $roomId = (int) $this->input('room_id', 0);
        if ($roomId <= 0) {
            return;
        }

        $userId = (int) auth()->id();
        $draftDir = "draft_documents/{$userId}/{$roomId}";
        $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
        $tooLargeMsg = __('errors_myspace.documents.file_too_large');

        $singleInputs = [
            'room_permission_form' => 'room_permission',
            'event_layout' => 'event_layout',
            'event_rundown' => 'event_rundown',
            'work_permit_doc' => 'work_permit',
            'jsa_doc' => 'jsa',
            'goods_in_out_doc' => 'goods_in_out',
        ];

        foreach ($singleInputs as $inputName => $draftKey) {
            if ($this->hasFile($inputName)) {
                $file = $this->file($inputName);
                if ($file instanceof UploadedFile && UploadedDocumentValidator::validate($file, $wrongTypeMsg, $tooLargeMsg) === null) {
                    $oldEntry = $this->session()->get("booking_draft_docs.{$roomId}.{$draftKey}");
                    $this->deleteDraftEntryFiles(is_array($oldEntry) ? $oldEntry : null);

                    $ext = strtolower((string) $file->getClientOriginalExtension());
                    $size = (int) $file->getSize();
                    $storedPath = $file->storeAs($draftDir, bin2hex(random_bytes(16)) . '.' . $ext, 'local');

                    $this->session()->put("booking_draft_docs.{$roomId}.{$draftKey}", [
                        'owner_id' => $userId,
                        'path' => $storedPath,
                        'name' => $file->getClientOriginalName(),
                        'ext' => substr($ext, 0, 10),
                        'size' => $size,
                        'size_kb' => UploadedDocumentValidator::formatSizeLabel($size),
                        'count' => 1,
                    ]);
                }
            }
        }

        // KTP single or multiple
        $ktpFiles = [];
        if ($this->hasFile('ktp_doc') && $this->file('ktp_doc') instanceof UploadedFile) {
            $ktpFiles[] = $this->file('ktp_doc');
        }
        if ($this->hasFile('ktp_docs') && is_array($this->file('ktp_docs'))) {
            foreach ($this->file('ktp_docs') as $kf) {
                if ($kf instanceof UploadedFile) {
                    $ktpFiles[] = $kf;
                }
            }
        }

        if (! empty($ktpFiles)) {
            $allValid = true;
            foreach ($ktpFiles as $kf) {
                if (UploadedDocumentValidator::validate($kf, $wrongTypeMsg, $tooLargeMsg) !== null) {
                    $allValid = false;
                    break;
                }
            }

            if ($allValid) {
                $oldKtp = $this->session()->get("booking_draft_docs.{$roomId}.ktp");
                $this->deleteDraftEntryFiles(is_array($oldKtp) ? $oldKtp : null);

                $storedItems = [];
                foreach ($ktpFiles as $kf) {
                    $ext = strtolower((string) $kf->getClientOriginalExtension());
                    $size = (int) $kf->getSize();
                    $storedPath = $kf->storeAs($draftDir, bin2hex(random_bytes(16)) . '.' . $ext, 'local');
                    $storedItems[] = [
                        'path' => $storedPath,
                        'name' => $kf->getClientOriginalName(),
                        'ext' => substr($ext, 0, 10),
                        'size' => $size,
                    ];
                }

                $first = $storedItems[0];
                $this->session()->put("booking_draft_docs.{$roomId}.ktp", [
                    'owner_id' => $userId,
                    'items' => $storedItems,
                    'path' => $first['path'],
                    'name' => $first['name'],
                    'ext' => $first['ext'],
                    'size' => $first['size'],
                    'size_kb' => UploadedDocumentValidator::formatSizeLabel((int) $first['size']),
                    'count' => count($storedItems),
                ]);
            }
        }
    }

    public function hasDraftDoc(string $draftKey): bool
    {
        if (! $this->hasSession()) {
            return false;
        }

        $roomId = (int) $this->input('room_id', 0);
        if ($roomId <= 0) {
            return false;
        }

        $entry = $this->session()->get("booking_draft_docs.{$roomId}.{$draftKey}");
        if (empty($entry) || ! is_array($entry)) {
            return false;
        }

        if (isset($entry['owner_id']) && auth()->check() && (int) $entry['owner_id'] !== (int) auth()->id()) {
            return false;
        }

        if (! empty($entry['items']) && is_array($entry['items'])) {
            foreach ($entry['items'] as $it) {
                if (empty($it['path']) || ! Storage::disk('local')->exists($it['path'])) {
                    return false;
                }
            }

            return true;
        }

        return ! empty($entry['path']) && Storage::disk('local')->exists($entry['path']);
    }

    protected function selectedRoom(): ?Room
    {
        $roomId = (int) $this->input('room_id', 0);

        return $roomId > 0 ? Room::find($roomId) : null;
    }

    public function rules(): array
    {
        $hasDraftRoomPerm = $this->hasDraftDoc('room_permission');
        $hasDraftWorkPermit = $this->hasDraftDoc('work_permit');
        $hasDraftJsa = $this->hasDraftDoc('jsa');
        $hasDraftGoods = $this->hasDraftDoc('goods_in_out');
        $room = $this->selectedRoom();

        $participantRules = ['required', 'integer', 'min:1'];
        if ($room) {
            $participantRules[] = 'max:' . (int) $room->capacity;
        }

        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],

            // Requester profile synchronization fields
            'name' => ['required', 'string', 'max:150'],
            'npm_nik' => ['required', 'string', 'max:50'],
            'faculty_unit' => ['nullable', 'string', 'max:150'],
            'faculty_unit_id' => ['nullable', 'integer', 'exists:faculty_units,id'],
            'phone' => ['required', 'string', 'max:30'],

            // Booking event details
            'requester_type' => [
                'required',
                'string',
                Rule::in([
                    RoomBooking::STUDENT,
                    RoomBooking::ORGANIZATION,
                    RoomBooking::LECTURER,
                    RoomBooking::STAFF,
                ]),
            ],
            'event_name' => ['required', 'string', 'max:150'],
            'event_type' => ['nullable', 'string', 'max:120'],
            'event_type_id' => ['nullable', 'integer', 'exists:event_types,id'],
            'activities' => ['required', 'array', 'min:1'],
            'activities.*' => ['required'],
            'description' => ['required', 'string'],
            'participant_count' => $participantRules,
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'setup_note' => ['nullable', 'string', 'max:500'],

            // Documents (content & size validated via UploadedDocumentValidator in withValidator)
            'room_permission_form' => [$hasDraftRoomPerm ? 'nullable' : 'required', 'file'],
            'event_layout' => ['nullable', 'file'],
            'event_rundown' => ['nullable', 'file'],

            // Equipment list
            'equipment' => ['nullable', 'array'],
            'equipment.*.id' => ['required_with:equipment', 'integer', 'exists:equipment_items,id'],
            'equipment.*.quantity' => ['required_with:equipment', 'integer', 'min:1'],
            'equipment.*.location_mode' => ['nullable', 'string', 'in:in_room,other_campus'],
            'equipment.*.usage_location' => ['nullable', 'string', 'max:150'],

            // Auditorium specific
            'catering_needed' => ['nullable', 'boolean'],
            'musical_instruments' => ['nullable', 'boolean'],
            'multimedia_needs' => [
                'nullable',
                'string',
                Rule::in([
                    AuditoriumRequirement::NONE,
                    AuditoriumRequirement::LIVE_STREAMING,
                    AuditoriumRequirement::BROADCAST,
                    AuditoriumRequirement::CAMERA_AND_CABLES,
                ]),
            ],
            'vip_guests' => ['nullable', 'boolean'],

            // Vendor specifics
            'has_vendor' => ['nullable', 'boolean'],
            'vendor_company' => ['required_if:has_vendor,1,true', 'nullable', 'string', 'max:150'],
            'pic_name' => ['required_if:has_vendor,1,true', 'nullable', 'string', 'max:100'],
            'pic_phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s\-()]{5,24}$/'],
            'rules_confirmed' => ['required_if:has_vendor,1,true'],
            'work_permit_doc' => [$hasDraftWorkPermit ? 'nullable' : 'required_if:has_vendor,1,true', 'nullable', 'file'],
            'jsa_doc' => [$hasDraftJsa ? 'nullable' : 'required_if:has_vendor,1,true', 'nullable', 'file'],
            'ktp_doc' => ['nullable', 'file'],
            'ktp_docs' => ['nullable', 'array'],
            'ktp_docs.*' => ['file'],
            'has_goods_in_out' => ['nullable', 'boolean'],
            'goods_in_out_doc' => [$hasDraftGoods ? 'nullable' : 'required_if:has_goods_in_out,1,true', 'nullable', 'file'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('event_type_id') && ! $this->filled('event_type')) {
                $validator->errors()->add('event_type_id', __('errors_myspace.event.event_type_required'));
            }

            $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
            $tooLargeMsg = __('errors_myspace.documents.file_too_large');

            $docFields = [
                'room_permission_form',
                'event_layout',
                'event_rundown',
                'work_permit_doc',
                'jsa_doc',
                'ktp_doc',
                'goods_in_out_doc',
            ];

            foreach ($docFields as $field) {
                if ($this->hasFile($field)) {
                    $f = $this->file($field);
                    if ($f instanceof UploadedFile) {
                        $err = UploadedDocumentValidator::validate($f, $wrongTypeMsg, $tooLargeMsg);
                        if ($err !== null) {
                            $validator->errors()->forget($field);
                            $validator->errors()->add($field, $err);
                        }
                    }
                }
            }

            if ($this->hasFile('ktp_docs') && is_array($this->file('ktp_docs'))) {
                foreach ($this->file('ktp_docs') as $idx => $kf) {
                    if ($kf instanceof UploadedFile) {
                        $err = UploadedDocumentValidator::validate($kf, $wrongTypeMsg, $tooLargeMsg);
                        if ($err !== null) {
                            $validator->errors()->forget("ktp_docs.{$idx}");
                            $validator->errors()->add("ktp_docs.{$idx}", $err);
                            $validator->errors()->add('ktp_doc', $err);
                        }
                    }
                }
            }

            $hasVendor = filter_var($this->input('has_vendor'), FILTER_VALIDATE_BOOLEAN);

            if ($hasVendor) {
                if (array_key_exists('pic_phone', $this->all()) && trim((string) $this->input('pic_phone')) === '') {
                    $validator->errors()->add('pic_phone', __('errors_myspace.vendor.pic_phone_invalid'));
                }

                $hasSingleKtp = $this->hasFile('ktp_doc') && ! $validator->errors()->has('ktp_doc');
                $hasMultipleKtps = $this->hasFile('ktp_docs')
                    && is_array($this->file('ktp_docs'))
                    && count($this->file('ktp_docs')) > 0
                    && ! $validator->errors()->has('ktp_doc');
                $hasDraftKtp = $this->hasDraftDoc('ktp');

                if (! $hasSingleKtp && ! $hasMultipleKtps && ! $hasDraftKtp && ! $validator->errors()->has('ktp_doc')) {
                    $validator->errors()->add(
                        'ktp_doc',
                        __('errors_myspace.documents.vendor_doc_required', ['document' => 'KTP per worker'])
                    );
                }

                if (! $this->boolean('rules_confirmed') && ! $validator->errors()->has('rules_confirmed')) {
                    $validator->errors()->add('rules_confirmed', __('errors_myspace.vendor.rules_not_confirmed'));
                }
            }

            if ($this->has('equipment') && is_array($this->input('equipment'))) {
                foreach ($this->input('equipment') as $index => $item) {
                    $locMode = trim((string) ($item['location_mode'] ?? ''));
                    $locVal = trim((string) ($item['usage_location'] ?? ''));

                    if ($locMode === 'other_campus' && $locVal === '') {
                        $validator->errors()->add(
                            "equipment.{$index}.usage_location",
                            __('errors_myspace.equipment.other_campus_area_required')
                        );
                    } elseif ($locVal === '') {
                        $validator->errors()->add(
                            "equipment.{$index}.usage_location",
                            __('errors_myspace.equipment.location_required')
                        );
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        $room = $this->selectedRoom();
        $capacity = $room ? (int) $room->capacity : 0;

        return [
            'room_id.required' => __('errors_myspace.event.room_unavailable'),
            'room_id.exists' => __('errors_myspace.event.room_unavailable'),

            'name.required' => __('errors_myspace.profile.name_required'),
            'npm_nik.required' => __('errors_myspace.profile.npm_nik_required'),
            'faculty_unit_id.integer' => __('errors_myspace.profile.faculty_required'),
            'faculty_unit_id.exists' => __('errors_myspace.profile.faculty_required'),
            'phone.required' => __('errors_myspace.profile.phone_required'),

            'requester_type.required' => __('errors_myspace.event.requester_type_required'),
            'requester_type.in' => __('errors_myspace.event.requester_type_required'),
            'event_name.required' => __('errors_myspace.event.event_name_required'),
            'event_type_id.integer' => __('errors_myspace.event.event_type_required'),
            'event_type_id.exists' => __('errors_myspace.event.event_type_required'),
            'activities.required' => __('errors_myspace.event.activity_required'),
            'activities.array' => __('errors_myspace.event.activity_required'),
            'activities.min' => __('errors_myspace.event.activity_required'),
            'activities.*.required' => __('errors_myspace.event.activity_required'),
            'description.required' => __('errors_myspace.event.description_required'),

            'participant_count.required' => __('errors_myspace.event.participants_required'),
            'participant_count.integer' => __('errors_myspace.event.participants_min'),
            'participant_count.min' => __('errors_myspace.event.participants_min'),
            'participant_count.max' => __('errors_myspace.event.participants_max', ['capacity' => $capacity]),

            'event_date.required' => __('errors_myspace.event.date_required'),
            'event_date.date' => __('errors_myspace.event.date_required'),
            'event_date.after_or_equal' => __('errors_myspace.event.date_past'),
            'start_time.required' => __('errors_myspace.event.time_required'),
            'end_time.required' => __('errors_myspace.event.time_required'),
            'end_time.after' => __('errors_myspace.event.end_after_start'),
            'setup_note.max' => __('errors_myspace.event.setup_note_max'),

            'equipment.*.quantity.required_with' => __('errors_myspace.equipment.quantity_min'),
            'equipment.*.quantity.integer' => __('errors_myspace.equipment.quantity_min'),
            'equipment.*.quantity.min' => __('errors_myspace.equipment.quantity_min'),
            'equipment.*.location_mode.in' => __('errors_myspace.equipment.location_required'),

            'vendor_company.required_if' => __('errors_myspace.vendor.company_required'),
            'pic_name.required_if' => __('errors_myspace.vendor.pic_name_required'),
            'pic_phone.regex' => __('errors_myspace.vendor.pic_phone_invalid'),
            'rules_confirmed.required_if' => __('errors_myspace.vendor.rules_not_confirmed'),

            'room_permission_form.required' => __('errors_myspace.documents.room_permission_required'),
            'room_permission_form.file' => __('errors_myspace.documents.wrong_file_type'),
            'room_permission_form.uploaded' => __('errors_myspace.documents.file_too_large'),

            'event_layout.file' => __('errors_myspace.documents.wrong_file_type'),
            'event_layout.uploaded' => __('errors_myspace.documents.file_too_large'),

            'event_rundown.file' => __('errors_myspace.documents.wrong_file_type'),
            'event_rundown.uploaded' => __('errors_myspace.documents.file_too_large'),

            'work_permit_doc.required_if' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'Work Permit Form']),
            'work_permit_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'work_permit_doc.uploaded' => __('errors_myspace.documents.file_too_large'),

            'jsa_doc.required_if' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'JSA']),
            'jsa_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'jsa_doc.uploaded' => __('errors_myspace.documents.file_too_large'),

            'ktp_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'ktp_doc.uploaded' => __('errors_myspace.documents.file_too_large'),

            'ktp_docs.*.file' => __('errors_myspace.documents.wrong_file_type'),
            'ktp_docs.*.uploaded' => __('errors_myspace.documents.file_too_large'),

            'goods_in_out_doc.required_if' => __('errors_myspace.documents.vendor_doc_required', ['document' => 'Goods In/Out Form']),
            'goods_in_out_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'goods_in_out_doc.uploaded' => __('errors_myspace.documents.file_too_large'),
        ];
    }
}
