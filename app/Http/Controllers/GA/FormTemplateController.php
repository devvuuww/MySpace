<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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
        $templateName = $request->input('template_name', $request->input('display_name'));

        $request->merge([
            'document_type' => $docType,
            'template_name' => $templateName,
        ]);

        $request->validate([
            'document_type' => [
                'required',
                Rule::in([
                    FormTemplate::ROOM_PERMISSION_FORM,
                    FormTemplate::WORK_PERMIT_FORM,
                    FormTemplate::JSA,
                    FormTemplate::GOODS_IN_OUT_FORM,
                ]),
                'unique:form_templates,document_type',
            ],
            'template_name' => ['required', 'string', 'max:150'],
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        $path = $request->file('file')->store('templates', 'local');

        FormTemplate::create([
            'template_name' => $templateName,
            'document_type' => $docType,
            'file_name' => $path,
            'uploaded_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return redirect()->route('ga.templates.index')
            ->with('success', "Template '{$templateName}' uploaded successfully.");
    }

    public function update(Request $request, FormTemplate $template): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ]);

        if ($template->file_name && Storage::disk('local')->exists($template->file_name)) {
            Storage::disk('local')->delete($template->file_name);
        }

        $path = $request->file('file')->store('templates', 'local');

        $template->update([
            'file_name' => $path,
            'uploaded_at' => Carbon::now('Asia/Jakarta'),
        ]);

        return redirect()->route('ga.templates.index')
            ->with('success', "Template '{$template->template_name}' has been updated with the new file.");
    }
}
