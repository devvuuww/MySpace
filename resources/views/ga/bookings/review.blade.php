@extends('layouts.app')

@section('title', 'Review Booking: ' . $booking->reference_no)

@section('content')
<div style="max-width: 1100px; margin: 0 auto;">
    <div>
        <x-back-link :href="route('ga.dashboard')" label="Back to GA Review Dashboard" />
    </div>

    <!-- Header Summary Card -->
    <div class="card" style="padding: 24px; margin-bottom: 24px; display: flex; align-items: flex-start; justify-content: space-between;">
        <div>
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                <h1 style="font-size: 24px; font-weight: 800; color: #1e293b; font-family: monospace;">{{ $booking->reference_no }}</h1>
                <span class="badge badge-{{ $booking->status }}" style="font-size: 12px; padding: 4px 12px;">
                    {{ strtoupper($booking->status) }}
                </span>
            </div>
            <p style="color: #64748b; font-size: 14px;">
                Event: <strong style="color: #1e293b;">{{ $booking->event_name }}</strong> &bull; 
                Room: <strong style="color: #1e293b;">{{ $booking->room->name }}</strong> (Building {{ $booking->room->building }})
            </p>
        </div>
    </div>

    <!-- Setup Conflict Alert Banner if applicable -->
    @if($setupConflict)
        <div style="background: #fffbeb; border: 2px solid #f59e0b; border-radius: 10px; padding: 20px; margin-bottom: 24px;">
            <div style="display: flex; align-items: flex-start; justify-content: space-between;">
                <div>
                    <h3 style="font-size: 16px; font-weight: 800; color: #92400e; margin-bottom: 4px;">
                        ⚠️ Room Setup Conflict Detected (BRULE-12)
                    </h3>
                    <p style="font-size: 14px; color: #b45309; line-height: 1.5; margin-bottom: 8px;">
                        Another approved booking on this date (<strong>{{ $setupConflict->reference_no }}</strong>) uses setup: 
                        <strong style="color: #92400e;">"{{ ucfirst($setupConflict->room_setup) }}"</strong>, while this request requires: 
                        <strong style="color: #92400e;">"{{ ucfirst($booking->room_setup) }}"</strong>.
                    </p>
                    <p style="font-size: 13px; color: #78350f;">
                        Approval is blocked unless you confirm that the requester has agreed to use the existing room setup.
                    </p>
                </div>
                <a href="{{ route('ga.compare', $booking) }}" class="btn btn-secondary btn-sm" style="color: #92400e; border-color: #f59e0b; font-weight: 700; white-space: nowrap;">
                    Compare All Bookings &rarr;
                </a>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <!-- Main Left Column (2/3 on lg+, full-width stacked on <lg) -->
        <div class="lg:col-span-2 min-w-0 w-full">
            <!-- Event & Schedule Card -->
            <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Event & Schedule Information
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div class="min-w-0">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Date</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $booking->event_date->format('l, d F Y') }}</div>
                    </div>
                    <div class="min-w-0">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Time Window</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }} WIB</div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div class="min-w-0">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Type</div>
                        <div style="font-size: 14px; color: #334155; margin-top: 2px;">{{ ucfirst($booking->event_type) }}</div>
                    </div>
                    <div class="min-w-0">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Attendees</div>
                        <div style="font-size: 14px; color: #334155; margin-top: 2px;">{{ $booking->participant_count }} persons (Room Max: {{ $booking->room->capacity }})</div>
                    </div>
                </div>

                @if($booking->setupResponse)
                    <div style="margin-bottom: 16px;">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Setup Agreed Status</div>
                        <div style="font-size: 13px; color: #334155; margin-top: 2px;">
                            @if($booking->setupResponse->response === 'AGREED' || $booking->setup_agreed)
                                Agreed to proposed setup ({{ $booking->setupResponse->proposed_room_setup }})
                            @elseif($booking->setupResponse->response === 'DISAGREED')
                                Disagreed with proposed setup ({{ $booking->setupResponse->proposed_room_setup }})
                            @else
                                Pending requester response ({{ $booking->setupResponse->proposed_room_setup }})
                            @endif
                        </div>
                    </div>
                @endif

                <div style="margin-bottom: 16px; background: #f8fafc; padding: 10px; border-radius: 6px;">
                    <strong style="font-size: 12px; color: #475569;">Setup note:</strong>
                    <div style="font-size: 13px; color: #334155; margin-top: 2px;">{{ $booking->setup_note ?: 'None' }}</div>
                </div>

                <div style="margin-bottom: 16px;">
                    <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600; margin-bottom: 4px;">Activities</div>
                    <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                        @foreach($booking->activities ?? [] as $act)
                            <span class="badge" style="background: #f3e8ff; color: #6f1be2;">{{ is_object($act) ? $act->name : $act }}</span>
                        @endforeach
                    </div>
                </div>

                <div>
                    <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Description</div>
                    <p style="font-size: 14px; color: #334155; margin-top: 4px; line-height: 1.5;">{{ $booking->description }}</p>
                </div>
            </div>

            <!-- Setup on this room and date Card (full-width inside main left column, below Event & Schedule) -->
            <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                <div class="flex flex-wrap items-center justify-between gap-2" style="margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin: 0;">
                        Setup on this room and date
                    </h3>
                    @if($hasProposalConflict ?? false)
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300">
                            Setup differs from another booking
                        </span>
                    @elseif(($setupProposalCandidates ?? collect())->isNotEmpty() && !$booking->setupResponse)
                        <span class="badge" style="background: #f1f5f9; color: #334155;">
                            Proposed setups on this room and date
                        </span>
                    @endif
                </div>

                @php
                    $latestSetupResp = $booking->setupResponse;
                    $latestSetupStatus = $latestSetupResp?->response;
                    $isSetupDisagreed = $latestSetupStatus === 'DISAGREED';
                @endphp

                @if($isSetupDisagreed)
                    <div role="alert" style="background: #fee2e2; border: 1px solid #fecaca; border-radius: 10px; padding: 12px 16px; margin-bottom: 16px; color: #991b1b; font-size: 13px; font-weight: 600;">
                        Requester disagreed with this setup. Choose another setup or reject the request.
                    </div>
                @endif

                @if($latestSetupResp)
                    <div style="margin-bottom: 16px; background: #f8fafc; padding: 10px 12px; border-radius: 6px; border: 1px solid #e2e8f0; font-size: 12.5px; color: #475569;">
                        <div class="flex flex-wrap items-center gap-2">
                            <span>
                                Current booking proposal:
                                <strong style="color: #1e293b;">{{ $latestSetupResp->proposed_room_setup }}</strong>
                            </span>
                            @if($latestSetupStatus === 'AGREED')
                                <span class="badge" style="background: #dcfce7; color: #166534;">Requester agreed</span>
                            @elseif($latestSetupStatus === 'DISAGREED')
                                <span class="badge" style="background: #fee2e2; color: #991b1b;">Requester disagreed</span>
                            @elseif($latestSetupStatus === 'PENDING')
                                <span class="badge" style="background: #fef3c7; color: #92400e;">Waiting for requester</span>
                            @endif
                        </div>
                        @if(filled($latestSetupResp->response_note))
                            <div style="margin-top: 6px; font-size: 12.5px; color: #334155;">
                                Requester note: {{ $latestSetupResp->response_note }}
                            </div>
                        @endif
                    </div>
                @endif

                @if(($setupProposalCandidates ?? collect())->isEmpty())
                    <p style="font-size: 13.5px; color: #64748b; margin: 0;">No other setup proposals on this room and date.</p>
                @else
                    <div class="overflow-x-auto w-full">
                        <table class="table" style="font-size: 12.5px; margin: 0;">
                            <thead>
                                <tr>
                                    <th>Reference</th>
                                    <th>Requester</th>
                                    <th>Event</th>
                                    <th>Time</th>
                                    <th>Proposed Setup</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($setupProposalCandidates as $cand)
                                    @php
                                        $candResp = $cand->setupResponse;
                                        $candStatus = $candResp?->response ?? 'PENDING';
                                        $candBadgeStyle = match ($candStatus) {
                                            'AGREED' => 'background: #dcfce7; color: #166534;',
                                            'DISAGREED' => 'background: #fee2e2; color: #991b1b;',
                                            default => 'background: #fef3c7; color: #92400e;',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap">
                                            <a href="{{ route('ga.bookings.review', $cand) }}" class="font-mono font-bold" style="color: #5B2BD6;">
                                                {{ $cand->reference_no }}
                                            </a>
                                        </td>
                                        <td>{{ $cand->user?->name ?? '—' }}</td>
                                        <td>{{ $cand->event_name }}</td>
                                        <td class="whitespace-nowrap">{{ substr($cand->start_time, 0, 5) }}–{{ substr($cand->end_time, 0, 5) }} WIB</td>
                                        <td><strong>{{ $candResp?->proposed_room_setup }}</strong></td>
                                        <td>
                                            <span class="badge" style="{{ $candBadgeStyle }}">{{ $candStatus }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if($booking->status === 'PENDING')
                    @php
                        $defaultSelectedSetup = old(
                            'proposed_room_setup',
                            $booking->setupResponse?->proposed_room_setup
                                ?? ($setupProposalCandidates->first()?->setupResponse?->proposed_room_setup ?? 'Classroom')
                        );
                    @endphp
                    <form autocomplete="off" action="{{ route('ga.bookings.propose-setup', $booking) }}" method="POST" style="margin-top: 16px; padding-top: 16px; border-top: 1px solid #f1f5f9;" novalidate>
                        @csrf
                        <div style="font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">Propose or Match Room Setup</div>

                        <div class="form-group w-full">
                            <label for="proposed_room_setup">Setup Option</label>
                            <select autocomplete="off" id="proposed_room_setup" name="proposed_room_setup" class="w-full">
                                @foreach($setupOptions ?? ['Classroom', 'Stage', 'Theater', 'U-Shape', 'Roundtable', 'Boardroom', 'Open Space'] as $opt)
                                    <option value="{{ $opt }}" {{ strcasecmp((string) $defaultSelectedSetup, $opt) === 0 ? 'selected' : '' }}>
                                        {{ $opt }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group w-full">
                            <label for="proposed_note">Note for Requester (Optional)</label>
                            <input autocomplete="off" type="text" id="proposed_note" name="proposed_note" value="{{ old('proposed_note', $booking->setupResponse?->proposed_note) }}" maxlength="255" placeholder="e.g. Match morning session setup" class="w-full">
                        </div>

                        <button type="submit" class="btn btn-secondary btn-sm">
                            Send Setup Proposal
                        </button>
                    </form>
                @endif
            </div>

            <!-- Equipment Section -->
            <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Requested Equipment
                </h3>
                @if($booking->bookingEquipments->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic;">No equipment requested.</p>
                @else
                    <div class="overflow-x-auto w-full">
                        <table class="table" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Item</th>
                                    <th>Requested</th>
                                    <th>Total Stock</th>
                                    <th>Usage Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($booking->bookingEquipments as $eq)
                                    <tr>
                                        <td><strong>{{ $eq->equipmentItem->standard_name }}</strong></td>
                                        <td><span class="badge" style="background: #e0f2fe; color: #0369a1;">{{ $eq->quantity }} units</span></td>
                                        <td>{{ $eq->equipmentItem->total_stock }} units</td>
                                        <td>{{ $eq->usage_location }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <!-- Auditorium Requirements (if present) -->
            @if($booking->auditoriumRequirement)
                <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Auditorium Technical Services
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
                        <div class="min-w-0"><strong>Multimedia Needs:</strong> {{ ucfirst(str_replace('_', ' ', $booking->auditoriumRequirement->multimedia_needs)) }}</div>
                        <div class="min-w-0"><strong>Catering Needed:</strong> {{ $booking->auditoriumRequirement->catering_needed ? 'Yes' : 'No' }}</div>
                        <div class="min-w-0"><strong>Musical Instruments:</strong> {{ $booking->auditoriumRequirement->musical_instruments ? 'Yes' : 'No' }}</div>
                        <div class="min-w-0"><strong>VIP Guests:</strong> {{ $booking->auditoriumRequirement->vip_guests ? 'Yes' : 'No' }}</div>
                    </div>
                </div>
            @endif

            <!-- Vendor Information (if present) -->
            @if($booking->vendorInfo)
                <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        External Vendor Information
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
                        <div class="min-w-0"><strong>Company:</strong> {{ $booking->vendorInfo->vendor_company }}</div>
                        <div class="min-w-0"><strong>PIC:</strong> {{ $booking->vendorInfo->pic_name }}</div>
                        <div class="min-w-0"><strong>Vehicle Goods In/Out:</strong> {{ $booking->vendorInfo->goods_in_out ? 'Yes' : 'No' }}</div>
                        <div class="min-w-0"><strong>Safety Rules Confirmed:</strong> {{ $booking->vendorInfo->rules_confirmed ? 'Yes' : 'No' }}</div>
                    </div>
                </div>
            @endif

            <!-- Attached Documents -->
            <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Attached Documents (GA Access)
                </h3>
                @if($booking->documents->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic;">No attached documents.</p>
                @else
                    <div class="overflow-x-auto w-full">
                        <table class="table" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Type</th>
                                    <th>Filename</th>
                                    <th>Size</th>
                                    <th style="text-align: right;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($booking->documents as $doc)
                                    <tr>
                                        <td><span class="badge" style="background: #f1f5f9; color: #334155;">{{ ucwords(str_replace('_', ' ', $doc->document_type)) }}</span></td>
                                        <td>{{ $doc->original_name }}</td>
                                        <td>{{ round($doc->size_bytes / 1024, 1) }} KB</td>
                                        <td style="text-align: right;">
                                            <a href="{{ route('documents.download', $doc) }}" class="btn btn-secondary btn-sm">Download</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <!-- Right Column (1/3 on lg+, moves below left column on <lg) -->
        <div class="lg:col-span-1 min-w-0 w-full">
            <!-- Decision Action Panel -->
            <div class="card w-full min-w-0" style="padding: 24px; margin-bottom: 24px; border: 2px solid #6f1be2;">
                <h3 style="font-size: 16px; font-weight: 800; color: #1e293b; margin-bottom: 14px;">
                    GA Decision & Approval
                </h3>

                <form autocomplete="off" action="{{ route('ga.bookings.status', $booking) }}" method="POST" novalidate>
                    @csrf

                    @php
                        $disableApproveForDisagreed = ($booking->setupResponse?->response === 'DISAGREED');
                        $selectedDecisionStatus = old('status', $booking->status);
                        if ($disableApproveForDisagreed && $selectedDecisionStatus === 'APPROVED') {
                            $selectedDecisionStatus = 'PENDING';
                        }
                    @endphp

                    <div class="form-group">
                        <label for="status">Decision Status <span style="color: #ef4444;">*</span></label>
                        <select autocomplete="off" id="status" name="status" onchange="toggleRejectionReason(this.value)" style="font-weight: 600;" required>
                            <option value="APPROVED" {{ $disableApproveForDisagreed ? 'disabled' : '' }} {{ $selectedDecisionStatus === 'APPROVED' ? 'selected' : '' }}>Approve Request</option>
                            <option value="REJECTED" {{ $selectedDecisionStatus === 'REJECTED' ? 'selected' : '' }}>Reject Request</option>
                            <option value="PENDING" {{ $selectedDecisionStatus === 'PENDING' ? 'selected' : '' }}>Keep Pending</option>
                        </select>
                    </div>

                    <!-- Setup agreed checkbox if setup conflict exists -->
                    @if($setupConflict)
                        <div id="setup-agreed-container" style="background: #fef3c7; padding: 12px; border-radius: 6px; margin-bottom: 16px; border: 1px solid #fde68a;">
                            <label style="display: flex; align-items: flex-start; gap: 8px; font-size: 13px; font-weight: 700; color: #92400e; cursor: pointer;">
                                <input autocomplete="off" type="checkbox" name="setup_agreed" value="1" {{ $booking->setup_agreed ? 'checked' : '' }} style="width: auto; margin-top: 3px;">
                                <span>Requester agreed to existing room setup ("{{ $setupConflict->room_setup }}")</span>
                            </label>
                        </div>
                    @endif

                    @if(($hasProposalConflict ?? false) || $setupConflict)
                        <div class="form-group">
                            <label for="override_reason">Override Reason (Optional — if approving despite setup difference)</label>
                            <input autocomplete="off" type="text" id="override_reason" name="override_reason" value="{{ old('override_reason') }}" maxlength="255" placeholder="e.g. Facility crew confirmed 60-minute turnaround">
                        </div>
                    @endif

                    <div class="form-group" id="rejection-reason-group" style="display: {{ $errors->has('rejection_reason') || old('status', $booking->status) === 'REJECTED' ? 'block' : 'none' }};">
                        <label for="rejection_reason">Rejection Reason <span style="color: #ef4444;">*</span></label>
                        <textarea autocomplete="off" id="rejection_reason" name="rejection_reason" rows="3" placeholder="Provide clear explanation for rejection...">{{ old('rejection_reason', $booking->rejection_reason) }}</textarea>
                        @error('rejection_reason')
                            <x-inline-error :message="$message" />
                        @enderror
                    </div>

                    <button type="submit" id="saveDecisionBtn" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 15px;">
                        Save Decision
                    </button>
                    @if($disableApproveForDisagreed)
                        <p style="font-size: 12px; color: #991b1b; margin: 8px 0 0 0; font-weight: 600; text-align: center;">
                            Propose another setup or reject first.
                        </p>
                    @endif
                </form>
            </div>

            <!-- Requester Profile -->
            <div class="card w-full min-w-0" style="padding: 20px; margin-bottom: 24px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">Requester Information</h4>
                <div style="font-size: 13px; display: flex; flex-direction: column; gap: 6px; overflow-wrap: anywhere;">
                    <div><strong>Name:</strong> {{ $booking->user->name }}</div>
                    <div><strong>Email:</strong> {{ $booking->user->email }}</div>
                    <div><strong>NPM/NIK:</strong> {{ $booking->user->npm_nik ?? '-' }}</div>
                    <div><strong>Faculty/Unit:</strong> {{ $booking->user->faculty_unit ?? '-' }}</div>
                    <div><strong>Phone:</strong> {{ $booking->user->phone ?? '-' }}</div>
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="card w-full min-w-0" style="padding: 20px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 14px;">Status Timeline</h4>
                <div style="padding-left: 14px; border-left: 2px solid #e2e8f0; margin-left: 6px;">
                    @foreach($booking->statusHistories->sortByDesc('created_at') as $h)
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
    var isProposalDisagreed = @json($booking->setupResponse?->response === 'DISAGREED');

    function toggleRejectionReason(status) {
        var group = document.getElementById('rejection-reason-group');
        var textarea = document.getElementById('rejection_reason');
        var saveBtn = document.getElementById('saveDecisionBtn');
        if (status === 'REJECTED') {
            group.style.display = 'block';
            textarea.setAttribute('required', 'required');
        } else {
            group.style.display = 'none';
            textarea.removeAttribute('required');
        }
        if (saveBtn) {
            saveBtn.disabled = !!(isProposalDisagreed && status === 'APPROVED');
        }
    }
    // Run on load
    document.addEventListener('DOMContentLoaded', function () {
        toggleRejectionReason(document.getElementById('status').value);
    });
</script>
@endsection
