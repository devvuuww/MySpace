<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Models\FormTemplate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class TemplateDownloadController extends Controller
{
    public function download($template): Response
    {
        if ($template instanceof FormTemplate) {
            $templateModel = $template;
        } else {
            $normalized = match (strtoupper((string) $template)) {
                'ROOM_PERMISSION', 'ROOM_PERMISSION_FORM' => FormTemplate::ROOM_PERMISSION_FORM,
                'WORK_PERMIT', 'WORK_PERMIT_FORM' => FormTemplate::WORK_PERMIT_FORM,
                'JSA' => FormTemplate::JSA,
                'GOODS_IN_OUT', 'GOODS_IN_OUT_FORM' => FormTemplate::GOODS_IN_OUT_FORM,
                default => (string) $template,
            };

            $templateModel = FormTemplate::where('document_type', $normalized)
                ->orWhere('id', $template)
                ->first();
        }

        if (! $templateModel || ! $templateModel->file_name) {
            return response('Template not yet available.', 404, ['Content-Type' => 'text/plain']);
        }

        $ext = strtolower(pathinfo((string) $templateModel->file_name, PATHINFO_EXTENSION) ?: 'pdf');
        $safeBaseName = trim((string) preg_replace('/[\/\\\\:*?"<>|]+/', '-', (string) ($templateModel->template_name ?: $templateModel->document_type)));
        $downloadName = $safeBaseName . '.' . $ext;
        $contentType = FormTemplate::DOWNLOAD_CONTENT_TYPES[$ext] ?? 'application/octet-stream';
        $headers = ['Content-Type' => $contentType];

        if (Storage::disk('local')->exists($templateModel->file_name)) {
            return Storage::disk('local')->download($templateModel->file_name, $downloadName, $headers);
        }

        $demoPath = base_path('database/myspace_db/storage/' . ltrim((string) $templateModel->file_name, '/'));
        if (file_exists($demoPath)) {
            return response()->download($demoPath, $downloadName, $headers);
        }

        return response('Template not yet available.', 404, ['Content-Type' => 'text/plain']);
    }
}
