@extends('layouts.app')

@section('title', 'Decision Detail: ' . $requestModel->reference_no)
@section('topbar-title', 'Decision History')

@php
    $requester = $requestModel->requester;
    $statusUpper = strtoupper((string) $requestModel->status);

    $badgeStyle = function (string $st): string {
        return match (strtoupper($st)) {
            'APPROVED' => 'background: #E0F2FE; color: #0369A1;',
            'PENDING' => 'background: #FEF3C7; color: #B45309;',
            'REJECTED' => 'background: #FEE2E2; color: #B91C1C;',
            'CANCELLED' => 'background: #F3F4F6; color: #4B5563;',
            'RELEASED' => 'background: #F3E8FF; color: #6D28D9;',
            default => 'background: #E2E8F0; color: #334155;',
        };
    };

    $badgeLabel = function (?string $st): string {
        $trimmed = trim((string) $st);
        if ($trimmed === '') {
            return 'Submitted';
        }
        return ucfirst(strtolower($trimmed));
    };
@endphp

@section('content')
<div style="max-width: 1100px; margin: 0 auto; min-width: 0; width: 100%;">
    <div>
        <x-back-link :href="route('ga.decision-history.index')" label="Back to Decision History" />
    </div>

    {{-- Read-only Header Summary Card --}}
    <div class="card" style="padding: 24px; margin-bottom: 24px; display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 16px;">
        <div>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px; margin-bottom: 8px;">
                <h1 style="font-size: 24px; font-weight: 800; color: #1e293b; font-family: monospace; margin: 0;">
                    {{ $requestModel->reference_no }}
                </h1>
                <span class="badge" style="{{ $isRoomBooking ? 'background: #EDE9FE; color: #5B21B6;' : 'background: #FFF3EC; color: #C2410C;' }}">
                    {{ $isRoomBooking ? 'Room Booking' : 'Banner Request' }}
                </span>
                <span class="badge" style="{{ $badgeStyle($statusUpper) }} font-size: 12px; padding: 4px 12px;">
                    {{ $statusUpper }}
                </span>
                <span class="badge" style="background: #F1F5F9; color: #475569; border: 1px solid #E2E8F0;">
                    Read-Only Audit Record
                </span>
            </div>

            @if($isRoomBooking && $booking)
                <p style="color: #64748b; font-size: 14px; margin: 0;">
                    Event: <strong style="color: #1e293b;">{{ $booking->event_name }}</strong>
                    &bull; Room: <strong style="color: #1e293b;">{{ $booking->room?->name ?? '—' }}</strong>
                    @if($booking->room?->building)
                        ({{ $booking->room->building }})
                    @endif
                </p>
            @elseif($banner)
                <p style="color: #64748b; font-size: 14px; margin: 0;">
                    Banner Title: <strong style="color: #1e293b;">{{ $banner->title }}</strong>
                    &bull; Location: <strong style="color: #1e293b;">{{ $banner->bannerLocation?->name ?? $banner->placement_location ?? '—' }}</strong>
                </p>
            @endif
        </div>

        <div style="font-size: 12.5px; color: #64748b; text-align: right;">
            <div><strong>Submitted:</strong> {{ $requestModel->submitted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') ?? '—' }} WIB</div>
            @if($requestModel->reviewer)
                <div><strong>Last Reviewed By:</strong> {{ $requestModel->reviewer->name }}</div>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        {{-- Left Column (2/3 width): Full Submission Details --}}
        <div class="lg:col-span-2 space-y-6">
            @if($isRoomBooking && $booking)
                {{-- 1. Event Data & Room Setup --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Event & Room Setup Details
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Name</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $booking->event_name }}</div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Type</div>
                            <div style="font-size: 14px; color: #334155; margin-top: 2px;">{{ $booking->eventType?->name ?: ($booking->event_type ?: '—') }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Event Date</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $booking->event_date?->format('l, d F Y') ?? '—' }}</div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Time Window</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ substr((string) $booking->start_time, 0, 5) }} - {{ substr((string) $booking->end_time, 0, 5) }} WIB</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Room Space</div>
                            <div style="font-size: 14px; font-weight: 600; color: #1e293b; margin-top: 2px;">
                                {{ $booking->room?->name ?? '—' }}
                                @if($booking->room)
                                    ({{ $booking->room->building }} &bull; {{ $booking->room->category?->name ?? 'Room' }})
                                @endif
                            </div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Participants & Requester Type</div>
                            <div style="font-size: 14px; color: #334155; margin-top: 2px;">
                                {{ $booking->participant_count }} persons
                                @if($booking->room)
                                    (Max: {{ $booking->room->capacity }})
                                @endif
                                &bull; {{ ucfirst(strtolower((string) $booking->requester_type)) }}
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Room Setup</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ ucfirst((string) $booking->room_setup) }}</div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Setup Note</div>
                            <div style="font-size: 13.5px; color: #334155; margin-top: 2px;">{{ $booking->setup_note ?: '—' }}</div>
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600; margin-bottom: 6px;">Activities</div>
                        @if($booking->activities && $booking->activities->isNotEmpty())
                            <div style="display: flex; flex-wrap: wrap; gap: 6px;">
                                @foreach($booking->activities as $act)
                                    <span class="badge" style="background: #f3e8ff; color: #6f1be2;">{{ is_object($act) ? $act->name : $act }}</span>
                                @endforeach
                            </div>
                        @else
                            <span style="font-size: 13px; color: #94a3b8;">—</span>
                        @endif
                    </div>

                    <div>
                        <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Description</div>
                        <p style="font-size: 14px; color: #334155; margin-top: 4px; line-height: 1.5;">{{ $booking->description ?: '—' }}</p>
                    </div>
                </div>

                {{-- 2. Equipment with Quantity and Location --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Requested Equipment
                    </h2>
                    @if($booking->bookingEquipments->isEmpty())
                        <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">No equipment requested.</p>
                    @else
                        <div style="overflow-x: auto;">
                            <table class="table" style="font-size: 13px;">
                                <thead>
                                    <tr>
                                        <th>Equipment Item</th>
                                        <th>Quantity</th>
                                        <th>Usage Location</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($booking->bookingEquipments as $eq)
                                        <tr>
                                            <td><strong>{{ $eq->equipmentItem?->standard_name ?? 'Equipment #' . $eq->equipment_item_id }}</strong></td>
                                            <td><span class="badge" style="background: #e0f2fe; color: #0369a1;">{{ $eq->quantity }} {{ \Illuminate\Support\Str::plural('unit', $eq->quantity) }}</span></td>
                                            <td>{{ $eq->usage_location ?: '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>

                {{-- 3. Auditorium Requirements --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Auditorium Requirements
                    </h2>
                    @if($booking->auditoriumRequirement)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div><strong>Multimedia Needs:</strong> {{ ucfirst(strtolower(str_replace('_', ' ', (string) $booking->auditoriumRequirement->multimedia_needs))) }}</div>
                            <div><strong>Catering Needed:</strong> {{ $booking->auditoriumRequirement->catering_needed ? 'Yes' : 'No' }}</div>
                            <div><strong>Musical Instruments:</strong> {{ $booking->auditoriumRequirement->musical_instruments ? 'Yes' : 'No' }}</div>
                            <div><strong>VIP Guests:</strong> {{ $booking->auditoriumRequirement->vip_guests ? 'Yes' : 'No' }}</div>
                        </div>
                    @else
                        <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">Not applicable / no auditorium requirements submitted.</p>
                    @endif
                </div>

                {{-- 4. Vendor Info --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Vendor Information
                    </h2>
                    @if($booking->vendorInfo)
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div><strong>Vendor Company:</strong> {{ $booking->vendorInfo->vendor_company }}</div>
                            <div><strong>PIC Name:</strong> {{ $booking->vendorInfo->pic_name }}</div>
                            <div><strong>Goods In / Out:</strong> {{ $booking->vendorInfo->has_goods_in_out ? 'Yes' : 'No' }}</div>
                            <div><strong>Safety Rules Confirmed:</strong> {{ $booking->vendorInfo->rules_confirmed ? 'Yes' : 'No' }}</div>
                        </div>
                    @else
                        <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">No external vendor involved.</p>
                    @endif
                </div>

                {{-- 5. Setup Responses --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Setup Responses
                    </h2>
                    @if($booking->setupResponse)
                        @php $sr = $booking->setupResponse; @endphp
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div><strong>Proposed Setup:</strong> {{ $sr->proposed_room_setup ?: '—' }}</div>
                            <div>
                                <strong>Response Status:</strong>
                                <span class="badge" style="{{ $sr->response === 'AGREED' ? 'background: #dcfce7; color: #15803d;' : ($sr->response === 'DISAGREED' ? 'background: #fee2e2; color: #b91c1c;' : 'background: #fef3c7; color: #b45309;') }}">
                                    {{ $sr->response }}
                                </span>
                            </div>
                            <div><strong>Proposed By:</strong> {{ $sr->proposer?->name ?? 'GA Staff' }} @if($sr->proposed_at) ({{ $sr->proposed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB) @endif</div>
                            <div><strong>Responded At:</strong> {{ $sr->responded_at ? $sr->responded_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB' : 'Awaiting response' }}</div>
                            <div class="sm:col-span-2"><strong>GA Proposed Note:</strong> {{ $sr->proposed_note ?: '—' }}</div>
                            <div class="sm:col-span-2"><strong>Requester Response Note:</strong> {{ $sr->response_note ?: '—' }}</div>
                        </div>
                    @else
                        <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">No setup change proposals recorded for this booking.</p>
                    @endif
                </div>
            @elseif($banner)
                {{-- Banner Request Details: title, location, dates, size --}}
                <div class="card" style="padding: 24px;">
                    <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                        Banner Placement Details
                    </h2>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Banner Title</div>
                            <div style="font-size: 15px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $banner->title }}</div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Placement Location</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">{{ $banner->bannerLocation?->name ?? $banner->placement_location ?? '—' }}</div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Display Dates</div>
                            <div style="font-size: 14px; font-weight: 700; color: #1e293b; margin-top: 2px;">
                                {{ $banner->start_date?->format('d M Y') }} – {{ $banner->end_date?->format('d M Y') }}
                            </div>
                        </div>
                        <div>
                            <div style="color: #64748b; font-size: 12px; text-transform: uppercase; font-weight: 600;">Banner Type & Size</div>
                            <div style="font-size: 14px; font-weight: 600; color: #334155; margin-top: 2px;">
                                {{ $banner->bannerType?->name ?? 'Banner' }}
                                @if($banner->getRawOriginal('banner_size'))
                                    ({{ $banner->getRawOriginal('banner_size') }})
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Uploaded Documents (Room Booking Documents OR Banner Artwork & Approval Letter) --}}
            <div class="card" style="padding: 24px;">
                <h2 style="font-size: 16px; font-weight: 700; color: #1e293b; margin-bottom: 16px; border-bottom: 1px solid #f1f5f9; padding-bottom: 8px;">
                    {{ $isRoomBooking ? 'Uploaded Documents' : 'Banner Artwork & Approval Letter' }}
                </h2>

                @if($requestModel->documents->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">No documents attached.</p>
                @else
                    <div style="overflow-x: auto;">
                        <table class="table" style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>Document Type</th>
                                    <th>Filename</th>
                                    <th>Size</th>
                                    <th class="whitespace-nowrap" style="text-align: right; min-width: 110px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($requestModel->documents as $doc)
                                    <tr>
                                        <td>
                                            <span class="badge" style="background: #f1f5f9; color: #334155;">
                                                {{ ucwords(strtolower(str_replace('_', ' ', $doc->document_type))) }}
                                            </span>
                                        </td>
                                        <td>{{ $doc->original_name }}</td>
                                        <td>{{ round($doc->size_bytes / 1024, 1) }} KB</td>
                                        <td class="whitespace-nowrap" style="text-align: right; white-space: nowrap; min-width: 110px;">
                                            <a href="{{ route('documents.download', $doc) }}" class="btn btn-secondary btn-sm whitespace-nowrap" style="white-space: nowrap; min-width: 90px; justify-content: center;">
                                                Download
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        {{-- Right Column (1/3 width): Requester Info & Full Status History --}}
        <div class="space-y-6">
            {{-- Requester Profile --}}
            <div class="card" style="padding: 20px;">
                <h2 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 12px;">Requester Information</h2>
                <div style="font-size: 13px; display: flex; flex-direction: column; gap: 6px;">
                    <div><strong>Name:</strong> {{ $requester?->name ?? '—' }}</div>
                    <div><strong>Email:</strong> {{ $requester?->email ?? '—' }}</div>
                    <div><strong>NPM/NIK:</strong> {{ $requester?->npm_nik ?? '—' }}</div>
                    <div><strong>Faculty/Unit:</strong> {{ $requester?->faculty_unit ?? '—' }}</div>
                    <div><strong>Phone:</strong> {{ $requester?->phone ?? '—' }}</div>
                </div>
            </div>

            {{-- Full Status History --}}
            <div class="card" style="padding: 20px;">
                <h2 style="font-size: 14px; font-weight: 700; color: #1e293b; margin-bottom: 14px;">Full Status History</h2>

                @if($statusHistories->isEmpty())
                    <p style="color: #94a3b8; font-size: 13px; font-style: italic; margin: 0;">No status changes recorded.</p>
                @else
                    <div style="padding-left: 14px; border-left: 2px solid #e2e8f0; margin-left: 6px;">
                        @foreach($statusHistories as $h)
                            @php
                                $fromLabel = $badgeLabel($h->from_status);
                                $toLabel = $badgeLabel($h->to_status);
                                $actorName = $h->changed_by ? ($h->changedByUser?->name ?: 'System') : 'System';
                                $timeWib = $h->changed_at
                                    ? $h->changed_at->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                                    : '—';
                            @endphp
                            <div style="margin-bottom: 16px; font-size: 12.5px;">
                                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 4px;">
                                    <span class="badge" style="{{ $badgeStyle((string) $h->from_status) }}">{{ $fromLabel }}</span>
                                    <span style="color: #64748b; font-weight: 700;" aria-hidden="true">→</span>
                                    <span class="badge" style="{{ $badgeStyle((string) $h->to_status) }}">{{ $toLabel }}</span>
                                </div>
                                <div style="color: #64748b;">
                                    {{ $timeWib }} &bull; By <strong style="color: #1e293b;">{{ $actorName }}</strong>
                                </div>
                                @if($h->reason)
                                    <div style="color: #475569; font-style: italic; margin-top: 3px;">"{{ $h->reason }}"</div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
