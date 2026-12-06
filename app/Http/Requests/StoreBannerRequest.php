<?php

namespace App\Http\Requests;

use App\Models\BannerType;
use App\Support\UploadedDocumentValidator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Validator;

class StoreBannerRequest extends FormRequest
{
    public const DOC_KEY_MAP = [
        'artwork_doc' => 'artwork',
        'artwork' => 'artwork',
        'approval_letter_doc' => 'approval_letter',
        'approval_letter' => 'approval_letter',
    ];

    public const KEY_TO_INPUT = [
        'artwork' => 'artwork_doc',
        'approval_letter' => 'approval_letter_doc',
    ];

    public function authorize(): bool
    {
        return auth()->check();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('banner_title') && ! $this->has('title')) {
            $this->merge(['title' => $this->input('banner_title')]);
        }

        $this->stashValidUploadedBannerFilesToDraft();
    }

    protected function stashValidUploadedBannerFilesToDraft(): void
    {
        if (! $this->hasSession() || ! auth()->check()) {
            return;
        }

        $userId = (int) auth()->id();
        $draftDir = "draft_banner_documents/{$userId}";
        $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
        $tooLargeMsg = __('errors_myspace.documents.file_too_large');

        $inputs = [
            'artwork_doc' => 'artwork',
            'approval_letter_doc' => 'approval_letter',
        ];

        foreach ($inputs as $inputName => $draftKey) {
            if ($this->hasFile($inputName)) {
                $file = $this->file($inputName);
                if ($file instanceof UploadedFile && UploadedDocumentValidator::validate($file, $wrongTypeMsg, $tooLargeMsg) === null) {
                    $oldEntry = $this->session()->get("banner_draft_docs.{$draftKey}");
                    if (is_array($oldEntry) && ! empty($oldEntry['path']) && Storage::disk('local')->exists($oldEntry['path'])) {
                        Storage::disk('local')->delete($oldEntry['path']);
                    }

                    $ext = strtolower((string) $file->getClientOriginalExtension());
                    $size = (int) $file->getSize();
                    $storedPath = $file->storeAs($draftDir, bin2hex(random_bytes(16)) . '.' . $ext, 'local');

                    $this->session()->put("banner_draft_docs.{$draftKey}", [
                        'owner_id' => $userId,
                        'path' => $storedPath,
                        'name' => $file->getClientOriginalName(),
                        'ext' => substr($ext, 0, 10),
                        'size' => $size,
                        'size_kb' => UploadedDocumentValidator::formatSizeLabel($size),
                    ]);
                }
            }
        }
    }

    public function hasDraftDoc(string $draftKey): bool
    {
        if (! $this->hasSession()) {
            return false;
        }

        $entry = $this->session()->get("banner_draft_docs.{$draftKey}");
        if (empty($entry) || ! is_array($entry)) {
            return false;
        }

        if (isset($entry['owner_id']) && auth()->check() && (int) $entry['owner_id'] !== (int) auth()->id()) {
            return false;
        }

        return ! empty($entry['path']) && Storage::disk('local')->exists($entry['path']);
    }

    public function rules(): array
    {
        $hasDraftArtwork = $this->hasDraftDoc('artwork');
        $hasDraftApproval = $this->hasDraftDoc('approval_letter');

        return [
            'title' => ['required', 'string', 'max:150'],
            'placement_location' => ['required_without:banner_location_id', 'nullable', 'string', 'max:255'],
            'banner_type' => ['nullable', 'string', 'max:100'],
            'banner_type_id' => ['nullable', 'integer', 'exists:banner_types,id'],
            'banner_location_id' => ['nullable', 'integer', 'exists:banner_locations,id'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'banner_size' => ['required', 'string', 'max:50'],
            'artwork_doc' => [$hasDraftArtwork ? 'nullable' : 'required', 'file'],
            'approval_letter_doc' => [$hasDraftApproval ? 'nullable' : 'required', 'file'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            $hasTypeId = $this->filled('banner_type_id');
            $hasTypeStr = $this->filled('banner_type');

            if (! $hasTypeId && ! $hasTypeStr) {
                $sizeFallback = trim((string) $this->input('banner_size', ''));
                $matchesKnownType = false;
                if ($sizeFallback !== '' && ! array_key_exists('banner_type', $this->all()) && ! array_key_exists('banner_type_id', $this->all())) {
                    $matchesKnownType = BannerType::where('name', $sizeFallback)
                        ->orWhere('code', strtoupper(str_replace([' ', '-'], '_', $sizeFallback)))
                        ->exists();
                }

                if (! $matchesKnownType) {
                    $v->errors()->add('banner_type', __('errors_myspace.banner.type_required'));
                }
            }

            $wrongTypeMsg = __('errors_myspace.documents.wrong_file_type');
            $tooLargeMsg = __('errors_myspace.documents.file_too_large');

            foreach (['artwork_doc', 'approval_letter_doc'] as $field) {
                if ($this->hasFile($field)) {
                    $f = $this->file($field);
                    if ($f instanceof UploadedFile) {
                        $err = UploadedDocumentValidator::validate($f, $wrongTypeMsg, $tooLargeMsg);
                        if ($err !== null) {
                            $v->errors()->forget($field);
                            $v->errors()->add($field, $err);
                        }
                    }
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'title.required' => __('errors_myspace.banner.title_required'),
            'banner_size.required' => __('errors_myspace.banner.size_required'),
            'placement_location.required_without' => __('errors_myspace.banner.location_required'),
            'banner_location_id.integer' => __('errors_myspace.banner.location_required'),
            'banner_location_id.exists' => __('errors_myspace.banner.location_required'),
            'banner_type_id.integer' => __('errors_myspace.banner.type_required'),
            'banner_type_id.exists' => __('errors_myspace.banner.type_required'),
            'start_date.required' => __('errors_myspace.event.date_required'),
            'start_date.date' => __('errors_myspace.event.date_required'),
            'start_date.after_or_equal' => __('errors_myspace.event.date_past'),
            'end_date.required' => __('errors_myspace.event.date_required'),
            'end_date.date' => __('errors_myspace.event.date_required'),
            'end_date.after' => __('errors_myspace.banner.end_after_start'),
            'artwork_doc.required' => __('errors_myspace.documents.artwork_required'),
            'artwork_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'artwork_doc.uploaded' => __('errors_myspace.documents.file_too_large'),
            'approval_letter_doc.required' => __('errors_myspace.documents.approval_letter_required'),
            'approval_letter_doc.file' => __('errors_myspace.documents.wrong_file_type'),
            'approval_letter_doc.uploaded' => __('errors_myspace.documents.file_too_large'),
        ];
    }
}
