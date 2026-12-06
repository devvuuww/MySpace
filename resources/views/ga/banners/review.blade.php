@extends('layouts.app')

@section('title', 'Review Banner: ' . $banner->reference_no)

@section('content')
<div style="max-width: 1000px; margin: 0 auto;">
    <div>
        <x-back-link :href="route('ga.dashboard', ['tab' => 'banners'])" label="Back to GA Review Dashboard" />
    </div>

    <!-- Header Summary Card -->
    <div class="card" style="padding: 24px; margin-bottom: 24px; display: flex; align-items: flex-start; justify-content: space-between;">
        <div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                <h1 style="font-size: 24px; font-weight: 800; color: #1e293b; font-family: monospace;">{{ $banner->reference_no }}</h1>
                <span class="badge badge-{{ $banner->status }}" style="font-size: 12px; padding: 4px 12px;">
                    {{ strtoupper($banner->status) }}
                </span>
            </div>
            <p style="color: #64748b; font-size: 14px;">
                Campaign Title: <strong style="color: #1e293b;">{{ $banner->title }}</strong> &bull; Submitted by {{ $banner->user->name }}
            </p>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
        <!-- Left: Banner Placement Specifications & Documents -->
        <div>
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Placement Details
                </h3>

                <div style="margin-bottom: 16px;">
                    <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Placement Location</div>
                    <div style="font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $banner->placement_location }}</div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Display Period</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">
                            {{ $banner->start_date->format('d M Y') }} - {{ $banner->end_date->format('d M Y') }}
                        </div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Banner Format / Size</div>
                        <div style="font-size: 14px; font-weight: 600; color: #334155; margin-top: 2px;">{{ $banner->banner_size }}</div>
                    </div>
                </div>
            </div>

            <!-- Attached Documents -->
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Attached Artwork & Approval Letters
                </h3>

                @if($banner->documents->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic;">No attached files found.</p>
                @else
                    <table class="table" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>Original File Name</th>
                                <th>Size</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($banner->documents as $doc)
                                <tr>
                                    <td>
                                        <span class="badge" style="background: #f1f5f9; color: #334155;">
                                            {{ ucwords(str_replace('_', ' ', $doc->document_type)) }}
                                        </span>
                                    </td>
                                    <td>{{ $doc->original_name }}</td>
                                    <td>{{ round($doc->size_bytes / 1024, 1) }} KB</td>
                                    <td style="text-align: right;">
                                        <a href="{{ route('documents.download', $doc) }}" class="btn btn-secondary btn-sm">
                                            Download
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>

        <!-- Right: Decision Panel & History -->
        <div>
            <!-- Decision Panel -->
            <div class="card" style="padding: 24px; margin-bottom: 24px; border: 2px solid #6f1be2;">
                <h3 style="font-size: 16px; font-weight: 800; color: #1e293b; margin-bottom: 14px;">
                    GA Decision & Approval
                </h3>

                <form autocomplete="off" action="{{ route('ga.banners.status', $banner) }}" method="POST" novalidate>
                    @csrf

                    <div class="form-group">
                        <label for="status">Decision Status <span style="color: #ef4444;">*</span></label>
                        <select autocomplete="off" id="status" name="status" onchange="toggleRejectionReason(this.value)" style="font-weight: 600;" required>
                            <option value="APPROVED" {{ old('status', $banner->status) === 'APPROVED' ? 'selected' : '' }}>Approve Banner Request</option>
                            <option value="REJECTED" {{ old('status', $banner->status) === 'REJECTED' ? 'selected' : '' }}>Reject Banner Request</option>
                            <option value="PENDING" {{ old('status', $banner->status) === 'PENDING' ? 'selected' : '' }}>Keep Pending</option>
                        </select>
                    </div>

                    <div class="form-group" id="rejection-reason-group" style="display: {{ $errors->has('rejection_reason') || old('status', $banner->status) === 'REJECTED' ? 'block' : 'none' }};">
                        <label for="rejection_reason">Rejection Reason <span style="color: #ef4444;">*</span></label>
                        <textarea autocomplete="off" id="rejection_reason" name="rejection_reason" rows="3" placeholder="Provide clear explanation for rejection...">{{ old('rejection_reason', $banner->rejection_reason) }}</textarea>
                        @error('rejection_reason')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 15px;">
                        Save Decision
                    </button>
                </form>
            </div>

            <!-- Requester Info -->
            <div class="card" style="padding: 20px; margin-bottom: 24px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">Applicant Information</h4>
                <div style="font-size: 13px; display: flex; flex-direction: column; gap: 6px;">
                    <div><strong>Name:</strong> {{ $banner->user->name }}</div>
                    <div><strong>Email:</strong> {{ $banner->user->email }}</div>
                    <div><strong>NPM/NIK:</strong> {{ $banner->user->npm_nik ?? '-' }}</div>
                    <div><strong>Faculty/Unit:</strong> {{ $banner->user->faculty_unit ?? '-' }}</div>
                    <div><strong>Phone:</strong> {{ $banner->user->phone ?? '-' }}</div>
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="card" style="padding: 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 14px;">Status Timeline</h4>
                <div style="padding-left: 14px; border-left: 2px solid #e2e8f0; margin-left: 6px;">
                    @foreach($banner->statusHistories->sortByDesc('created_at') as $h)
                        <div style="margin-bottom: 14px; font-size: 12px;">
                            <strong>Changed to <span class="badge badge-{{ $h->to_status }}">{{ ucfirst($h->to_status) }}</span></strong><br>
                            <span style="color: #64748b;">{{ $h->changed_at?->format('d M Y, H:i') }} by {{ $h->changedByUser->name ?? 'System' }}</span>
                            @if($h->reason)
                                <div style="color: #475569; font-style: italic; margin-top: 2px;">"{{ $h->reason }}"</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function toggleRejectionReason(status) {
        var group = document.getElementById('rejection-reason-group');
        var textarea = document.getElementById('rejection_reason');
        if (status === 'REJECTED') {
            group.style.display = 'block';
            textarea.setAttribute('required', 'required');
        } else {
            group.style.display = 'none';
            textarea.removeAttribute('required');
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        toggleRejectionReason(document.getElementById('status').value);
    });
</script>
@endsection
