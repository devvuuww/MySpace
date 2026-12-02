{{-- resources/views/components/confirm-modal.blade.php --}}
<div id="msConfirmModalOverlay"
     class="fixed inset-0 z-[100] hidden items-center justify-center bg-[#1F0B3D]/45 backdrop-blur-sm transition-opacity duration-150 ease-out opacity-0"
     aria-hidden="true">
    <div id="msConfirmModalCard"
         role="dialog"
         aria-modal="true"
         aria-labelledby="msConfirmModalTitle"
         aria-describedby="msConfirmModalMessage"
         class="w-[calc(100%-24px)] max-w-[420px] bg-white rounded-[16px] border border-[#E6E8F0] shadow-xl p-[24px] transform transition-all duration-150 ease-out scale-[0.96] opacity-0">

        {{-- Icon Circle (48px) --}}
        <div id="msConfirmModalIconWrap"
             class="w-[48px] h-[48px] rounded-full bg-[#FEE2E2] text-[#DC2626] flex items-center justify-center mb-4">
            {{-- Destructive Trash Icon --}}
            <svg id="msConfirmIconDanger" class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                <path d="M10 11v6"/>
                <path d="M14 11v6"/>
                <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
            </svg>
            {{-- Non-destructive Purple Info/Check Icon --}}
            <svg id="msConfirmIconDefault" class="w-6 h-6 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="10"/>
                <path d="M12 16v-4"/>
                <path d="M12 8h.01"/>
            </svg>
        </div>

        {{-- Title (bold, 18px, #1F0B3D) --}}
        <h2 id="msConfirmModalTitle" class="text-[18px] font-bold text-[#1F0B3D] leading-snug">
            Confirm action?
        </h2>

        {{-- Message (14px, #6B7280, line-height 1.5) --}}
        <p id="msConfirmModalMessage" class="text-[14px] text-[#6B7280] leading-[1.5] mt-2">
            Are you sure you want to proceed with this action?
        </p>

        {{-- Button Row aligned right with 12px gap --}}
        <div class="flex items-center justify-end gap-[12px] mt-6">
            <button type="button"
                    id="msConfirmModalCancelBtn"
                    class="rounded-[10px] border border-[#D1D5DB] bg-white hover:bg-gray-50 text-[#1F0B3D] text-sm font-medium px-[18px] py-[10px] transition-colors cursor-pointer">
                Cancel
            </button>
            <button type="button"
                    id="msConfirmModalConfirmBtn"
                    class="rounded-[10px] bg-[#DC2626] hover:bg-[#B91C1C] text-white text-sm font-semibold px-[18px] py-[10px] transition-colors cursor-pointer">
                Confirm
            </button>
        </div>
    </div>
</div>
