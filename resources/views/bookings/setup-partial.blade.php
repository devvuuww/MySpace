@php
    $setupResp = $booking->setupResponse;
    $proposedSetupName = $setupResp?->proposed_room_setup ?: ucfirst($booking->room_setup);
    $gaSetupNote = $setupResp?->proposed_note ?: 'Please review the proposed floor arrangement.';
    $submitUrl = \Illuminate\Support\Facades\Route::has('bookings.setup.store')
        ? route('bookings.setup.store', $booking)
        : (\Illuminate\Support\Facades\Route::has('bookings.setup') ? route('bookings.setup', $booking) : '#');
@endphp

<div class="max-w-[720px] mx-auto">
    <x-back-link :href="route('bookings.show', $booking)" label="Back to booking detail" />

    <div class="mb-6">
        <h1 class="text-2xl sm:text-[28px] font-extrabold text-[#1F0B3D] tracking-tight">Room setup</h1>
        <p class="text-sm text-[#6B7280] mt-0.5">
            {{ $booking->room?->name }} · <span class="font-mono font-semibold">Ref: {{ $booking->reference_no }}</span>
        </p>
    </div>

    <x-card padding="p-6">
        {{-- Info box with three rows: CURRENT SETUP, PROPOSED SETUP, GA NOTE --}}
        <div class="rounded-xl border border-[#E6E8F0] bg-[#F9FAFC] p-4 divide-y divide-[#E6E8F0] text-sm mb-6">
            <div class="py-2.5 first:pt-0 flex items-center justify-between gap-4">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[#6B7280]">CURRENT SETUP</span>
                <span class="font-bold text-[#1F0B3D] text-right">{{ ucfirst($booking->room_setup) }}</span>
            </div>
            <div class="py-2.5 flex items-center justify-between gap-4">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[#FF6B1A]">PROPOSED SETUP</span>
                <span class="font-extrabold text-[#1F0B3D] text-right">{{ $proposedSetupName }}</span>
            </div>
            <div class="py-2.5 last:pb-0 flex items-start justify-between gap-4">
                <span class="text-xs font-extrabold uppercase tracking-wider text-[#6B7280] shrink-0">GA NOTE</span>
                <span class="text-xs italic text-[#1F0B3D] text-right">"{{ $gaSetupNote }}"</span>
            </div>
        </div>

        <form autocomplete="off" action="{{ $submitUrl }}" method="POST" id="setupResponseForm" onsubmit="return handleSetupFormSubmit(event)">
            @csrf
            <input autocomplete="off" type="hidden" name="decision" id="setup_decision_input" value="">

            {{-- YOUR RESPONSE * with two radio cards side by side --}}
            <div class="mb-5">
                <label class="block text-xs font-extrabold uppercase tracking-wider text-[#1F0B3D] mb-2.5">
                    YOUR RESPONSE <span class="text-[#FF6B1A]">*</span>
                </label>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <label id="cardResponseAgree"
                           class="flex items-start gap-3 p-4 rounded-xl border border-[#E6E8F0] bg-white hover:border-gray-300 cursor-pointer transition-all">
                        <input autocomplete="off" type="radio" name="setup_response" value="agree" required
                               onchange="selectSetupResponse('agree')"
                               class="mt-1 w-4 h-4 text-[#FF6B1A] border-gray-300">
                        <div>
                            <div class="text-sm font-extrabold text-[#1F0B3D]">Agree to setup</div>
                            <p class="text-xs text-[#6B7280] mt-0.5">Proceed with GA's suggested setup.</p>
                        </div>
                    </label>

                    <label id="cardResponseDisagree"
                           class="flex items-start gap-3 p-4 rounded-xl border border-[#E6E8F0] bg-white hover:border-gray-300 cursor-pointer transition-all">
                        <input autocomplete="off" type="radio" name="setup_response" value="disagree" required
                               onchange="selectSetupResponse('disagree')"
                               class="mt-1 w-4 h-4 text-[#5B2BD6] border-gray-300">
                        <div>
                            <div class="text-sm font-extrabold text-[#1F0B3D]">Disagree</div>
                            <p class="text-xs text-[#6B7280] mt-0.5">Keep original or request alternative.</p>
                        </div>
                    </label>
                </div>
                @error('response')
                    <div class="mt-2">
                        <x-inline-error :message="$message" />
                    </div>
                @enderror
                <div id="setupChoiceError" class="hidden mt-2">
                    <x-inline-error message="Please choose whether you agree or disagree with the proposed setup." />
                </div>
            </div>

            {{-- Note (optional) textarea --}}
            <div class="mb-6">
                <label for="setup_response_note" class="block text-xs font-bold text-[#1F0B3D] mb-1.5">
                    Note (optional)
                </label>
                <textarea autocomplete="off" id="setup_response_note" name="setup_note" rows="3"
                          placeholder="Provide any additional setup instructions or rationale."
                          class="w-full p-3.5 rounded-xl border border-[#E6E8F0] bg-white text-sm font-medium text-[#1F0B3D]">{{ old('setup_note', $booking->setup_note) }}</textarea>
            </div>

            {{-- Single orange full-width Submit button (disabled until a radio card is selected) --}}
            <div>
                <button type="submit" id="setupSubmitBtn" disabled
                        class="w-full h-11 px-6 rounded-xl bg-[#FF6B1A] hover:bg-[#E85A0C] disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-extrabold transition-colors cursor-pointer">
                    Submit
                </button>
            </div>

            <p class="text-xs text-[#6B7280] text-center mt-4">
                Booking stays Pending until GA decides.
            </p>
        </form>
    </x-card>
</div>

<script>
function selectSetupResponse(choice) {
    document.getElementById('setup_decision_input').value = choice;
    var agreeCard = document.getElementById('cardResponseAgree');
    var disagreeCard = document.getElementById('cardResponseDisagree');
    var submitBtn = document.getElementById('setupSubmitBtn');
    var errEl = document.getElementById('setupChoiceError');
    if (errEl) errEl.classList.add('hidden');
    if (submitBtn) submitBtn.disabled = false;

    if (choice === 'agree') {
        agreeCard.className = 'flex items-start gap-3 p-4 rounded-xl border-2 border-[#FF6B1A] bg-[#FFF3EC]/50 cursor-pointer transition-all';
        disagreeCard.className = 'flex items-start gap-3 p-4 rounded-xl border border-[#E6E8F0] bg-white hover:border-gray-300 cursor-pointer transition-all';
    } else {
        disagreeCard.className = 'flex items-start gap-3 p-4 rounded-xl border-2 border-[#5B2BD6] bg-[#F3EEFF]/50 cursor-pointer transition-all';
        agreeCard.className = 'flex items-start gap-3 p-4 rounded-xl border border-[#E6E8F0] bg-white hover:border-gray-300 cursor-pointer transition-all';
    }
}

document.addEventListener('DOMContentLoaded', function () {
    var checked = document.querySelector('input[name="setup_response"]:checked');
    var submitBtn = document.getElementById('setupSubmitBtn');
    if (submitBtn) {
        submitBtn.disabled = !checked;
    }
    if (checked) {
        selectSetupResponse(checked.value);
    }
});

function handleSetupFormSubmit(e) {
    var checked = document.querySelector('input[name="setup_response"]:checked');
    if (!checked) {
        e.preventDefault();
        document.getElementById('setupChoiceError').classList.remove('hidden');
        return false;
    }
    var form = document.getElementById('setupResponseForm');
    if (form.getAttribute('action') === '#') {
        e.preventDefault();
        window.location.href = @json(route('bookings.show', $booking));
        return false;
    }
    return true;
}
</script>
