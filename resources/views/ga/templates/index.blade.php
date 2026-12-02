@extends('layouts.app')

@section('title', 'Manage Form Templates')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 26px; font-weight: 800; color: #1e293b;">Official Form Templates</h1>
        <p style="color: #64748b; font-size: 14px;">Upload, replace, and distribute the 4 official General Affairs PDF/Word form templates for student and staff downloads.</p>
    </div>

    <div style="display: flex; flex-direction: column; gap: 20px;">
        @foreach($templates as $tmpl)
            <div class="card" style="padding: 24px; display: flex; align-items: center; justify-content: space-between; gap: 20px;">
                <div style="flex: 1;">
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <span class="badge" style="background: #ede9fe; color: #6f1be2; font-family: monospace;">{{ $tmpl->template_key }}</span>
                        @if($tmpl->file_path && \Illuminate\Support\Facades\Storage::disk('local')->exists($tmpl->file_path))
                            <span class="badge badge-approved">Available</span>
                        @else
                            <span class="badge" style="background: #fee2e2; color: #991b1b;">Not Uploaded</span>
                        @endif
                    </div>
                    <h3 style="font-size: 18px; font-weight: 700; color: #1e293b; margin: 6px 0 2px;">{{ $tmpl->display_name }}</h3>
                    <div style="font-size: 12px; color: #64748b;">
                        @if($tmpl->uploaded_at)
                            Last updated: {{ $tmpl->uploaded_at->format('d M Y, H:i') }} WIB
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
                    <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">Select the latest PDF, Word (.docx), or image template file (Max 10 MB).</p>

                    <form autocomplete="off" action="{{ route('ga.templates.update', $tmpl) }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <div class="form-group">
                            <label for="file_{{ $tmpl->id }}">Select Template File <span style="color: #ef4444;">*</span></label>
                            <input autocomplete="off" type="file" id="file_{{ $tmpl->id }}" name="file" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png" required>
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
@endsection
