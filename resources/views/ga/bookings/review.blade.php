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

    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 24px;">
        <!-- Left: Booking Specifications -->
        <div>
            <!-- Event & Schedule Card -->
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Event & Schedule Information
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Date</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $booking->event_date->format('l, d F Y') }}</div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Time Window</div>
                        <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ substr($booking->start_time, 0, 5) }} - {{ substr($booking->end_time, 0, 5) }} WIB</div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Type</div>
                        <div style="font-size: 14px; color: #334155; margin-top: 2px;">{{ ucfirst($booking->event_type) }}</div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Attendees</div>
                        <div style="font-size: 14px; color: #334155; margin-top: 2px;">{{ $booking->participant_count }} persons (Room Max: {{ $booking->room->capacity }})</div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Requested Room Setup</div>
                        <div style="font-size: 14px; font-weight: 600; color: #1e293b; margin-top: 2px;">{{ ucfirst($booking->room_setup) }}</div>
                    </div>
                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Setup Agreed Status</div>
                        <div style="font-size: 13px; color: #334155; margin-top: 2px;">{{ $booking->setup_agreed ? 'Agreed to existing setup' : 'Standard requested setup' }}</div>
                    </div>
                </div>

                @if($booking->setup_note)
                    <div style="margin-bottom: 16px; background: #f8fafc; padding: 10px; border-radius: 6px;">
                        <strong style="font-size: 12px; color: #475569;">Setup Note:</strong>
                        <div style="font-size: 13px; color: #334155; margin-top: 2px;">{{ $booking->setup_note }}</div>
                    </div>
                @endif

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

            <!-- Equipment Section -->
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Requested Equipment
                </h3>
                @if($booking->bookingEquipments->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic;">No equipment requested.</p>
                @else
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
                @endif
            </div>

            <!-- Auditorium Requirements (if present) -->
            @if($booking->auditoriumRequirement)
                <div class="card" style="padding: 24px; margin-bottom: 24px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Auditorium Technical Services
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
                        <div><strong>Multimedia Needs:</strong> {{ ucfirst(str_replace('_', ' ', $booking->auditoriumRequirement->multimedia_needs)) }}</div>
                        <div><strong>Catering Needed:</strong> {{ $booking->auditoriumRequirement->catering_needed ? 'Yes' : 'No' }}</div>
                        <div><strong>Musical Instruments:</strong> {{ $booking->auditoriumRequirement->musical_instruments ? 'Yes' : 'No' }}</div>
                        <div><strong>VIP Guests:</strong> {{ $booking->auditoriumRequirement->vip_guests ? 'Yes' : 'No' }}</div>
                    </div>
                </div>
            @endif

            <!-- Vendor Information (if present) -->
            @if($booking->vendorInfo)
                <div class="card" style="padding: 24px; margin-bottom: 24px;">
                    <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        External Vendor Information
                    </h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; font-size: 13px;">
                        <div><strong>Company:</strong> {{ $booking->vendorInfo->vendor_company }}</div>
                        <div><strong>PIC:</strong> {{ $booking->vendorInfo->pic_name }}</div>
                        <div><strong>Vehicle Goods In/Out:</strong> {{ $booking->vendorInfo->goods_in_out ? 'Yes' : 'No' }}</div>
                        <div><strong>Safety Rules Confirmed:</strong> {{ $booking->vendorInfo->rules_confirmed ? 'Yes' : 'No' }}</div>
                    </div>
                </div>
            @endif

            <!-- Attached Documents -->
            <div class="card" style="padding: 24px; margin-bottom: 24px;">
                <h3 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    Attached Documents (GA Access)
                </h3>
                @if($booking->documents->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic;">No attached documents.</p>
                @else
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
                @endif
            </div>
        </div>

        <!-- Right: Decision Panel & History -->
        <div>
            <!-- Decision Action Panel -->
            <div class="card" style="padding: 24px; margin-bottom: 24px; border: 2px solid #6f1be2;">
                <h3 style="font-size: 16px; font-weight: 800; color: #1e293b; margin-bottom: 14px;">
                    GA Decision & Approval
                </h3>

                <form autocomplete="off" action="{{ route('ga.bookings.status', $booking) }}" method="POST">
                    @csrf

                    <div class="form-group">
                        <label for="status">Decision Status <span style="color: #ef4444;">*</span></label>
                        <select autocomplete="off" id="status" name="status" onchange="toggleRejectionReason(this.value)" style="font-weight: 600;" required>
                            <option value="APPROVED" {{ $booking->status === 'APPROVED' ? 'selected' : '' }}>Approve Request</option>
                            <option value="REJECTED" {{ $booking->status === 'REJECTED' ? 'selected' : '' }}>Reject Request</option>
                            <option value="PENDING" {{ $booking->status === 'PENDING' ? 'selected' : '' }}>Keep Pending</option>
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

                    <div class="form-group" id="rejection-reason-group" style="display: none;">
                        <label for="rejection_reason">Rejection Reason <span style="color: #ef4444;">*</span></label>
                        <textarea autocomplete="off" id="rejection_reason" name="rejection_reason" rows="3" placeholder="Provide clear explanation for rejection...">{{ old('rejection_reason', $booking->rejection_reason) }}</textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="width: 100%; justify-content: center; font-size: 15px;">
                        Save Decision
                    </button>
                </form>
            </div>

            <!-- Requester Profile -->
            <div class="card" style="padding: 20px; margin-bottom: 24px;">
                <h4 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">Requester Information</h4>
                <div style="font-size: 13px; display: flex; flex-direction: column; gap: 6px;">
                    <div><strong>Name:</strong> {{ $booking->user->name }}</div>
                    <div><strong>Email:</strong> {{ $booking->user->email }}</div>
                    <div><strong>NPM/NIK:</strong> {{ $booking->user->npm_nik ?? '-' }}</div>
                    <div><strong>Faculty/Unit:</strong> {{ $booking->user->faculty_unit ?? '-' }}</div>
                    <div><strong>Phone:</strong> {{ $booking->user->phone ?? '-' }}</div>
                </div>
            </div>

            <!-- Status Timeline -->
            <div class="card" style="padding: 20px;">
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
    // Run on load
    document.addEventListener('DOMContentLoaded', function () {
        toggleRejectionReason(document.getElementById('status').value);
    });
</script>
@endsection
