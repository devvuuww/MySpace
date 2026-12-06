@extends('layouts.app')

@section('title', 'Manage Form Templates')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Official Form Templates</h1>
        <p style="color: #64748b; font-size: 14px;">Upload, replace, and distribute the 4 official General Affairs form templates (PDF, Word, Excel, JPG, or PNG · Max 5 MB) for student and staff downloads.</p>
    </div>

    @if($errors->any())
        <x-inline-error :message="$errors->first()" :box="true" class="mb-5" />
    @endif

    <div style="display: flex; flex-direction: column; gap: 20px;">
        @foreach($templates as $tmpl)
            @php
                $isAvail = $tmpl->isAvailable();
                $fmtLabel = $tmpl->fileFormatUpper();
                $sizeLabel = $tmpl->formattedFileSize();
            @endphp
            <div class="card" style="padding: 24px; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
                <div style="flex: 1; min-width: 220px;">
                    <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <span class="badge" style="background: #ede9fe; color: #6f1be2; font-family: monospace;">{{ $tmpl->template_key }}</span>
                        @if($isAvail)
                            <span class="badge badge-approved">Available</span>
                            @if($fmtLabel || $sizeLabel)
                                <span class="badge" style="background: #f1f5f9; color: #334155; font-weight: 700;">
                                    {{ $fmtLabel }}{{ ($fmtLabel && $sizeLabel) ? ' · ' : '' }}{{ $sizeLabel }}
                                </span>
                            @endif
                        @else
                            <span class="badge" style="background: #fee2e2; color: #991b1b;">Not Uploaded</span>
                        @endif
                    </div>
                    <h3 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 6px 0 2px;">{{ $tmpl->display_name }}</h3>
                    <div style="font-size: 12px; color: #64748b;">
                        @if($tmpl->uploaded_at)
                            Last updated: {{ $tmpl->uploaded_at->format('d M Y, H:i') }} WIB
                        @elseif($isAvail)
                            Default template active ({{ $fmtLabel }}{{ $sizeLabel ? ' · ' . $sizeLabel : '' }}).
                        @else
                            No official file uploaded yet.
                        @endif
                    </div>
                </div>

                <div class="whitespace-nowrap shrink-0" style="display: flex; align-items: center; gap: 10px; flex-shrink: 0; white-space: nowrap;">
                    <a href="{{ route('templates.download', $tmpl->template_key) }}" target="_blank" class="btn btn-secondary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 156px; justify-content: center;">
                        Download Current File
                    </a>

                    <button type="button" class="btn btn-primary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 132px; justify-content: center;" onclick="document.getElementById('upload-modal-{{ $tmpl->id }}').style.display='flex'">
                        Upload / Replace
                    </button>
                </div>
            </div>

            <!-- Upload Modal for Template -->
            <div id="upload-modal-{{ $tmpl->id }}" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div class="card" style="width: 100%; max-width: 480px; padding: 24px; margin: 20px; background: #fff;">
                    <h3 style="font-size: 18px; font-weight: 800; color: #1e293b; margin-bottom: 8px;">Upload Template: {{ $tmpl->display_name }}</h3>
                    <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">Select the latest PDF, Word (.doc, .docx), Excel (.xls, .xlsx), JPG, or PNG template file (Max 5 MB).</p>

                    <form autocomplete="off" action="{{ route('ga.templates.update', $tmpl) }}" method="POST" enctype="multipart/form-data" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label for="file_{{ $tmpl->id }}">Select Template File <span style="color: #ef4444;">*</span></label>
                            <input autocomplete="off" type="file" id="file_{{ $tmpl->id }}" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png" onchange="validateGaTemplateUpload(this, 'tmpl_err_{{ $tmpl->id }}')" required>
                            <div id="tmpl_err_{{ $tmpl->id }}" class="hidden mt-1.5">
                                <x-inline-error message="" />
                            </div>
                            @error('file')
                                <x-inline-error :message="$message" />
                            @enderror
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                            <button type="button" class="btn btn-secondary" onclick="document.getElementById('upload-modal-{{ $tmpl->id }}').style.display='none'">Cancel</button>
                            <button type="submit" class="btn btn-primary">Upload File</button>
                        </div>
                    </form>
                </div>
            </div>
        @endforeach
    </div>
</div>

<script>
function validateGaTemplateUpload(inputEl, errContainerId) {
    var wrap = document.getElementById(errContainerId);
    var span = wrap ? wrap.querySelector('[data-inline-error-text]') : null;
    function showErr(msg) {
        if (!wrap) return;
        if (span) span.textContent = msg;
        wrap.classList.remove('hidden');
        wrap.classList.add('block');
    }
    if (!inputEl.files || inputEl.files.length === 0) {
        if (wrap) { wrap.classList.add('hidden'); wrap.classList.remove('block'); }
        return;
    }
    var allowedExts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];
    var f = inputEl.files[0];
    var parts = f.name.split('.');
    var ext = parts.length > 1 ? (parts.pop() || '').toLowerCase() : '';
    if (allowedExts.indexOf(ext) === -1) {
        showErr(@json(__('errors_myspace.documents.wrong_file_type')));
        inputEl.value = '';
        return;
    }
    if (f.size > 5242880) {
        showErr(@json(__('errors_myspace.documents.file_too_large')));
        inputEl.value = '';
        return;
    }
    if (wrap) { wrap.classList.add('hidden'); wrap.classList.remove('block'); }
}
</script>
@endsection
