<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use App\Support\UploadedDocumentValidator;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class FormTemplateController extends Controller
{
    protected function normalizeDocType(?string $key): string
    {
        return match (strtoupper((string) $key)) {
            'ROOM_PERMISSION', 'ROOM_PERMISSION_FORM' => FormTemplate::ROOM_PERMISSION_FORM,
            'WORK_PERMIT', 'WORK_PERMIT_FORM' => FormTemplate::WORK_PERMIT_FORM,
            'JSA' => FormTemplate::JSA,
            'GOODS_IN_OUT', 'GOODS_IN_OUT_FORM' => FormTemplate::GOODS_IN_OUT_FORM,
            default => strtoupper((string) $key),
        };
    }

    protected function validateUploadedTemplate(Request $request, array $extraRules = [], array $extraMessages = []): UploadedFile
    {
        $rules = array_merge($extraRules, [
            'file' => ['required', 'file', 'max:5120'],
        ]);

        $messages = array_merge($extraMessages, [
            'file.required' => __('errors_myspace.ga.template_required'),
            'file.file' => __('errors_myspace.documents.wrong_file_type'),
            'file.max' => __('errors_myspace.documents.file_too_large'),
            'file.uploaded' => __('errors_myspace.documents.file_too_large'),
        ]);

        $validator = Validator::make($request->all(), $rules, $messages);

        $validator->after(function ($v) use ($request) {
            if ($v->errors()->has('file') || ! $request->hasFile('file')) {
                return;
            }

            $err = UploadedDocumentValidator::validate(
                $request->file('file'),
                __('errors_myspace.documents.wrong_file_type'),
                __('errors_myspace.documents.file_too_large')
            );

            if ($err !== null) {
                $v->errors()->add('file', $err);
            }
        });

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $request->file('file');
    }

    protected function storeWithOriginalExtension(UploadedFile $file, string $templateName, string $docType, ?string $previousPath = null): string
    {
        if ($previousPath && Storage::disk('local')->exists($previousPath)) {
            Storage::disk('local')->delete($previousPath);
        }

        $ext = strtolower((string) ($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'pdf'));
        $safeBaseName = trim((string) preg_replace('/[\/\\\\:*?"<>|]+/', '-', $templateName));
        if ($safeBaseName === '') {
            $safeBaseName = $docType;
        }

        $fileNameWithExt = $safeBaseName . '.' . $ext;

        return $file->storeAs('templates', $fileNameWithExt, 'local');
    }

    public function index(): View
    {
        $defaults = [
            FormTemplate::ROOM_PERMISSION_FORM => 'Room Permission Form',
            FormTemplate::WORK_PERMIT_FORM => 'Work Permit Form',
            FormTemplate::JSA => 'Job Safety Analysis (JSA)',
            FormTemplate::GOODS_IN_OUT_FORM => 'Goods In/Out Form (Gate Pass)',
        ];

        foreach ($defaults as $docType => $templateName) {
            FormTemplate::firstOrCreate(
                ['document_type' => $docType],
                ['template_name' => $templateName]
            );
        }

        $templates = FormTemplate::orderBy('id')->get();

        return view('ga.templates.index', compact('templates'));
    }

    public function store(Request $request): RedirectResponse
    {
        $rawType = $request->input('document_type', $request->input('template_key'));
        $docType = $this->normalizeDocType($rawType);
        $templateName = (string) $request->input('template_name', $request->input('display_name', $docType));

        $request->merge([
            'document_type' => $docType,
            'template_name' => $templateName,
        ]);

        $existing = FormTemplate::where('document_type', $docType)->first();

        $file = $this->validateUploadedTemplate($request, [
            'document_type' => [
                'required',
                Rule::in([
                    FormTemplate::ROOM_PERMISSION_FORM,
                    FormTemplate::WORK_PERMIT_FORM,
                    FormTemplate::JSA,
                    FormTemplate::GOODS_IN_OUT_FORM,
                ]),
            ],
            'template_name' => ['required', 'string', 'max:150'],
        ]);

        $path = $this->storeWithOriginalExtension($file, $templateName, $docType, $existing?->file_name);

        FormTemplate::updateOrCreate(
            ['document_type' => $docType],
            [
                'template_name' => $templateName,
                'file_name' => $path,
                'uploaded_at' => Carbon::now('Asia/Jakarta'),
            ]
        );

        return redirect()->route('ga.templates.index')
            ->with('success', "Template '{$templateName}' uploaded successfully.");
    }

    public function update(Request $request, FormTemplate $template): RedirectResponse
    {
        $file = $this->validateUploadedTemplate($request);

        $path = $this->storeWithOriginalExtension(
            $file,
            (string) ($template->template_name ?: $template->document_type),
            (string) $template->document_type,
            $template->file_name
        );

        $template->update([
            'file_name' => $path,
            'uploaded_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return redirect()->route('ga.templates.index')
            ->with('success', "Template '{$template->template_name}' has been updated with the new file.");
    }
}
