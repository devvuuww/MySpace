<?php

namespace App\Http\Requests;

use App\Models\AuditoriumRequirement;
use App\Models\RoomBooking;
use Illuminate\Foundation\Http\FormRequest;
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
        $allowedExts = ['pdf', 'jpg', 'jpeg', 'png'];
        $maxBytes = 5120 * 1024;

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
                if ($file && $file->isValid()) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: '');
                    $size = (int) $file->getSize();
                    if (in_array($ext, $allowedExts, true) && $size <= $maxBytes) {
                        $storedPath = $file->store($draftDir, 'local');
                        $this->session()->put("booking_draft_docs.{$roomId}.{$draftKey}", [
                            'path' => $storedPath,
                            'name' => $file->getClientOriginalName(),
                            'ext' => substr($ext, 0, 10),
                            'size' => $size,
                            'size_kb' => round($size / 1024, 1) . ' KB',
                            'count' => 1,
                        ]);
                    }
                }
            }
        }

        // KTP single or multiple
        $ktpFiles = [];
        if ($this->hasFile('ktp_doc') && $this->file('ktp_doc')->isValid()) {
            $ktpFiles[] = $this->file('ktp_doc');
        }
        if ($this->hasFile('ktp_docs') && is_array($this->file('ktp_docs'))) {
            foreach ($this->file('ktp_docs') as $kf) {
                if ($kf && $kf->isValid()) {
                    $ktpFiles[] = $kf;
                }
            }
        }

        if (! empty($ktpFiles)) {
            $storedItems = [];
            $allValid = true;
            foreach ($ktpFiles as $kf) {
                $ext = strtolower($kf->getClientOriginalExtension() ?: $kf->guessExtension() ?: '');
                $size = (int) $kf->getSize();
                if (! in_array($ext, $allowedExts, true) || $size > $maxBytes) {
                    $allValid = false;
                    break;
                }
                $storedPath = $kf->store($draftDir, 'local');
                $storedItems[] = [
                    'path' => $storedPath,
                    'name' => $kf->getClientOriginalName(),
                    'ext' => substr($ext, 0, 10),
                    'size' => $size,
                ];
            }

            if ($allValid && ! empty($storedItems)) {
                $first = $storedItems[0];
                $this->session()->put("booking_draft_docs.{$roomId}.ktp", [
                    'items' => $storedItems,
                    'path' => $first['path'],
                    'name' => $first['name'],
                    'ext' => $first['ext'],
                    'size' => $first['size'],
                    'size_kb' => round($first['size'] / 1024, 1) . ' KB',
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

    public function rules(): array
    {
        $hasDraftRoomPerm = $this->hasDraftDoc('room_permission');
        $hasDraftWorkPermit = $this->hasDraftDoc('work_permit');
        $hasDraftJsa = $this->hasDraftDoc('jsa');
        $hasDraftGoods = $this->hasDraftDoc('goods_in_out');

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
            'description' => ['nullable', 'string'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'event_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'room_setup' => ['required', 'string', 'max:40'],
            'setup_note' => ['nullable', 'string', 'max:255'],

            // Room permission form document (Mandatory unless already stored in server draft)
            'room_permission_form' => [$hasDraftRoomPerm ? 'nullable' : 'required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'event_layout' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'event_rundown' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],

            // Equipment list
            'equipment' => ['nullable', 'array'],
            'equipment.*.id' => ['required_with:equipment', 'integer', 'exists:equipment_items,id'],
            'equipment.*.quantity' => ['nullable', 'integer', 'min:0'],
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
            'rules_confirmed' => ['required_if:has_vendor,1,true'],
            'work_permit_doc' => [$hasDraftWorkPermit ? 'nullable' : 'required_if:has_vendor,1,true', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'jsa_doc' => [$hasDraftJsa ? 'nullable' : 'required_if:has_vendor,1,true', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ktp_doc' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'ktp_docs' => ['nullable', 'array'],
            'ktp_docs.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'has_goods_in_out' => ['nullable', 'boolean'],
            'goods_in_out_doc' => [$hasDraftGoods ? 'nullable' : 'required_if:has_goods_in_out,1,true', 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $hasVendor = filter_var($this->input('has_vendor'), FILTER_VALIDATE_BOOLEAN);

            if ($hasVendor) {
                $hasSingleKtp = $this->hasFile('ktp_doc') && $this->file('ktp_doc')->isValid();
                $hasMultipleKtps = $this->hasFile('ktp_docs') && is_array($this->file('ktp_docs')) && count($this->file('ktp_docs')) > 0;
                $hasDraftKtp = $this->hasDraftDoc('ktp');

                if (! $hasSingleKtp && ! $hasMultipleKtps && ! $hasDraftKtp) {
                    $validator->errors()->add('ktp_doc', 'The vendor PIC KTP document scan is mandatory.');
                }

                if (! $this->boolean('rules_confirmed')) {
                    $validator->errors()->add('rules_confirmed', 'You must confirm that the vendor has agreed to UPH safety and security rules.');
                }
            }

            if ($this->has('equipment') && is_array($this->input('equipment'))) {
                foreach ($this->input('equipment') as $index => $item) {
                    $qty = (int) ($item['quantity'] ?? 0);
                    if ($qty > 0 && empty(trim($item['usage_location'] ?? ''))) {
                        $validator->errors()->add("equipment.{$index}.usage_location", 'Usage location is required when borrowing equipment.');
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'room_permission_form.required' => 'The Room Permission Form document is mandatory.',
            'room_permission_form.mimes' => 'The Room Permission Form must be a PDF, JPG, or PNG file.',
            'room_permission_form.max' => 'The Room Permission Form may not be larger than 5 MB.',
            'work_permit_doc.required_if' => 'The Work Permit document is mandatory when engaging external vendors.',
            'work_permit_doc.mimes' => 'The Work Permit document must be a PDF, JPG, or PNG file.',
            'work_permit_doc.max' => 'The Work Permit document may not be larger than 5 MB.',
            'jsa_doc.required_if' => 'The Job Safety Analysis (JSA) document is mandatory when engaging external vendors.',
            'jsa_doc.mimes' => 'The Job Safety Analysis (JSA) document must be a PDF, JPG, or PNG file.',
            'jsa_doc.max' => 'The Job Safety Analysis (JSA) document may not be larger than 5 MB.',
            'goods_in_out_doc.required_if' => 'The Goods In/Out Permission document is mandatory when loading goods.',
            'goods_in_out_doc.mimes' => 'The Goods In/Out Permission document must be a PDF, JPG, or PNG file.',
            'goods_in_out_doc.max' => 'The Goods In/Out Permission document may not be larger than 5 MB.',
            'rules_confirmed.required_if' => 'You must confirm that the vendor has read and agreed to UPH safety rules.',
            'end_time.after' => 'The event end time must be after the start time.',
            'activities.min' => 'Please select at least one activity.',
        ];
    }
}
