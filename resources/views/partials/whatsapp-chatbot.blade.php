@php
    $waFallback = \App\Core\Models\Setting::get('contact_phone', '+14178043904') ?: '+14178043904';
    $waRaw = \App\Core\Models\Setting::get('whatsapp_number', $waFallback) ?: $waFallback;
    $waClean = \App\Core\Models\Setting::whatsappDigits($waRaw, $waFallback);
    $agentName = \App\Core\Models\Setting::get('whatsapp_agent_name', 'Housing365 Concierge');
    $enabled = filter_var(\App\Core\Models\Setting::get('whatsapp_enabled', '1'), FILTER_VALIDATE_BOOLEAN);
@endphp

@if($enabled)
<div id="housing365-whatsapp-container" class="fixed bottom-20 right-4 sm:bottom-6 sm:right-6 z-50 font-sans text-slate-800">

    <!-- Floating Chat Window (Initially Hidden) -->
    <div id="housing365-wa-drawer" class="hidden mb-4 w-[92vw] sm:w-[380px] max-w-[420px] rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden transform transition-all duration-300 origin-bottom-right">
        
        <!-- Chatbot Header -->
        <div class="bg-gradient-to-r from-[#03234B] via-[#04336c] to-[#00AEEF] p-4 text-white flex items-center justify-between shadow-sm">
            <div class="flex items-center gap-3">
                <div class="relative">
                    <div class="size-10 rounded-full bg-white/10 ring-2 ring-white/30 flex items-center justify-center text-white backdrop-blur-md">
                        <i class="fa-brands fa-whatsapp text-xl text-[#25D366]"></i>
                    </div>
                    <span class="absolute bottom-0 right-0 size-3 rounded-full bg-[#25D366] ring-2 ring-[#03234B] animate-pulse"></span>
                </div>
                <div>
                    <h4 class="font-bold text-sm tracking-tight leading-tight">{{ $agentName }}</h4>
                    <p class="text-[11px] text-cyan-200 flex items-center gap-1.5 mt-0.5">
                        <span class="size-1.5 rounded-full bg-[#25D366]"></span>
                        <span>Online &bull; Instant Reply</span>
                    </p>
                </div>
            </div>
            <button id="housing365-wa-close" type="button" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition" aria-label="Close chat">
                <i class="fa-solid fa-xmark text-sm"></i>
            </button>
        </div>

        <!-- Chat Conversation Body -->
        <div class="p-4 bg-[#F8FAFC] max-h-[460px] overflow-y-auto space-y-3.5 text-xs">
            
            <div class="text-center text-[10px] uppercase tracking-wider text-slate-400 font-semibold my-1">
                Housing365 Live Concierge
            </div>

            <!-- Bot Message 1 -->
            <div class="flex items-start gap-2 max-w-[90%]">
                <div class="size-6 rounded-full bg-brand-cyan/20 text-brand-navy flex items-center justify-center text-[10px] shrink-0 font-bold">
                    H
                </div>
                <div class="rounded-2xl rounded-tl-sm bg-white p-3.5 shadow-sm border border-slate-100 text-slate-700 leading-relaxed">
                    👋 <strong>Hello!</strong> Welcome to <strong>Housing365</strong>. How can our Canadian & US property team assist you today?
                </div>
            </div>

            <!-- Interactive Intent Options -->
            <div id="wa-intent-buttons" class="space-y-2 pt-1">
                <button type="button" onclick="selectWaOption('owner', 'I am a Property Owner looking for full-service leasing and property management in Ontario / North America.')" class="w-full text-left p-3 rounded-xl bg-white hover:bg-sky-50 border border-slate-200 hover:border-brand-cyan text-brand-navy font-medium transition shadow-xs flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="size-7 rounded-lg bg-sky-100 text-brand-cyan flex items-center justify-center text-xs group-hover:bg-brand-cyan group-hover:text-white transition">
                            <i class="fa-solid fa-building-user"></i>
                        </span>
                        <span>I am a <strong>Property Owner</strong> (Landlord)</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-brand-cyan transition-transform group-hover:translate-x-0.5"></i>
                </button>

                <button type="button" onclick="selectWaOption('tenant', 'I am a Renter / Tenant looking for an apartment or rental home.')" class="w-full text-left p-3 rounded-xl bg-white hover:bg-emerald-50 border border-slate-200 hover:border-emerald-500 text-brand-navy font-medium transition shadow-xs flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="size-7 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs group-hover:bg-emerald-600 group-hover:text-white transition">
                            <i class="fa-solid fa-key"></i>
                        </span>
                        <span>I am a <strong>Renter / Tenant</strong> (Rentals)</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-emerald-600 transition-transform group-hover:translate-x-0.5"></i>
                </button>

                <button type="button" onclick="selectWaOption('owner', 'I would like a Free Market Rent Appraisal / Property Valuation for my rental unit.')" class="w-full text-left p-3 rounded-xl bg-white hover:bg-amber-50 border border-slate-200 hover:border-amber-500 text-brand-navy font-medium transition shadow-xs flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="size-7 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center text-xs group-hover:bg-amber-600 group-hover:text-white transition">
                            <i class="fa-solid fa-chart-line"></i>
                        </span>
                        <span>Book <strong>Free Rental Valuation</strong></span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-amber-600 transition-transform group-hover:translate-x-0.5"></i>
                </button>

                <button type="button" onclick="selectWaOption('general', 'I have a general question about Housing365 services.')" class="w-full text-left p-3 rounded-xl bg-white hover:bg-purple-50 border border-slate-200 hover:border-purple-500 text-brand-navy font-medium transition shadow-xs flex items-center justify-between group">
                    <span class="flex items-center gap-2.5">
                        <span class="size-7 rounded-lg bg-purple-100 text-purple-600 flex items-center justify-center text-xs group-hover:bg-purple-600 group-hover:text-white transition">
                            <i class="fa-solid fa-circle-question"></i>
                        </span>
                        <span>General Question / Other</span>
                    </span>
                    <i class="fa-solid fa-chevron-right text-[10px] text-slate-400 group-hover:text-purple-600 transition-transform group-hover:translate-x-0.5"></i>
                </button>
            </div>

            <!-- Interactive Step Form (Hidden until an option is selected or user types) -->
            <div id="wa-lead-form" class="hidden rounded-2xl bg-white p-3.5 border border-slate-200 shadow-sm space-y-2.5">
                <div class="flex items-center justify-between pb-1.5 border-b border-slate-100">
                    <span id="wa-selected-badge" class="inline-flex items-center rounded-md bg-sky-100 px-2 py-0.5 text-[10px] font-bold text-brand-navy">
                        Owner Inquiry
                    </span>
                    <button type="button" onclick="resetWaOptions()" class="text-[10px] text-slate-400 hover:text-slate-600 underline">Change</button>
                </div>

                <div>
                    <label for="wa-input-name" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Your Name</label>
                    <input id="wa-input-name" type="text" placeholder="e.g. Michael Smith" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-brand-cyan">
                </div>

                <div>
                    <label for="wa-input-phone" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Phone / WhatsApp Number (Optional)</label>
                    <input id="wa-input-phone" type="tel" placeholder="+1 417-000-0000" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-brand-cyan">
                </div>

                <div>
                    <label for="wa-input-message" class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1">Message or Unit Details</label>
                    <textarea id="wa-input-message" rows="2" class="w-full px-3 py-2 text-xs rounded-lg border border-slate-200 focus:outline-none focus:border-brand-cyan"></textarea>
                </div>

                <button id="wa-submit-btn" type="button" onclick="submitWaLead()" class="w-full py-2.5 px-4 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white font-bold text-xs flex items-center justify-center gap-2 shadow-md shadow-[#25D366]/30 transition">
                    <i class="fa-brands fa-whatsapp text-sm" aria-hidden="true"></i>
                    <span>Start Chat on WhatsApp</span>
                </button>
                
                <p class="text-[9px] text-center text-slate-400">
                    <i class="fa-solid fa-lock text-[8px] mr-0.5" aria-hidden="true"></i> Opens directly in WhatsApp. Your privacy is protected.
                </p>
            </div>

        </div>

        <!-- Chat Input Footer -->
        <div class="p-3 bg-white border-t border-slate-100 flex items-center gap-2">
            <input id="wa-quick-msg" type="text" placeholder="Type a message..." aria-label="Type message for WhatsApp concierge" class="flex-1 px-3 py-2 text-xs rounded-xl bg-slate-50 border border-slate-200 focus:outline-none focus:border-brand-cyan focus:bg-white" onkeydown="if(event.key === 'Enter') handleQuickSend();">
            <button type="button" onclick="handleQuickSend()" class="w-9 h-9 rounded-xl bg-[#25D366] hover:bg-[#20ba59] text-white flex items-center justify-center transition shadow-xs" title="Send via WhatsApp" aria-label="Send message via WhatsApp">
                <i class="fa-solid fa-paper-plane text-xs" aria-hidden="true"></i>
            </button>
        </div>

    </div>

    <!-- Floating WhatsApp Trigger Button & Teaser -->
    <div class="flex items-center gap-3">
        
        <!-- Teaser Popup Badge -->
        <div id="housing365-wa-teaser" class="hidden sm:flex items-center gap-2 bg-white px-3.5 py-2 rounded-2xl shadow-xl border border-slate-100 text-xs text-brand-navy font-semibold animate-bounce cursor-pointer" onclick="toggleWaDrawer()">
            <span class="size-2 rounded-full bg-[#25D366] animate-pulse"></span>
            <span>Questions? Chat on WhatsApp</span>
            <button type="button" onclick="event.stopPropagation(); document.getElementById('housing365-wa-teaser').remove();" class="text-slate-300 hover:text-slate-500 ml-1">
                &times;
            </button>
        </div>

        <!-- Main Button -->
        <button id="housing365-wa-btn" type="button" onclick="toggleWaDrawer()" class="relative size-14 sm:size-16 rounded-full bg-gradient-to-tr from-[#25D366] to-[#128C7E] text-white flex items-center justify-center shadow-xl shadow-[#25D366]/40 hover:scale-105 active:scale-95 transition-all duration-300 focus:outline-none group ring-4 ring-white" aria-label="Open WhatsApp Chat">
            <i class="fa-brands fa-whatsapp text-3xl"></i>
            <span class="absolute top-0 right-0 size-4 rounded-full bg-red-500 border-2 border-white flex items-center justify-center text-[9px] font-extrabold text-white">1</span>
        </button>

    </div>

</div>

<script>
    const WA_NUMBER = "{{ $waClean }}";
    let selectedLeadType = 'general';

    function toggleWaDrawer() {
        const drawer = document.getElementById('housing365-wa-drawer');
        const teaser = document.getElementById('housing365-wa-teaser');
        if (drawer.classList.contains('hidden')) {
            drawer.classList.remove('hidden');
            if (teaser) teaser.style.display = 'none';
        } else {
            drawer.classList.add('hidden');
        }
    }

    document.getElementById('housing365-wa-close').addEventListener('click', function() {
        document.getElementById('housing365-wa-drawer').classList.add('hidden');
    });

    function selectWaOption(leadType, defaultMessage) {
        selectedLeadType = leadType;
        document.getElementById('wa-intent-buttons').classList.add('hidden');
        const form = document.getElementById('wa-lead-form');
        form.classList.remove('hidden');
        
        const badge = document.getElementById('wa-selected-badge');
        if (leadType === 'owner') {
            badge.innerText = '🏢 Property Owner Lead';
            badge.className = 'inline-flex items-center rounded-md bg-sky-100 px-2 py-0.5 text-[10px] font-bold text-sky-800';
        } else if (leadType === 'tenant') {
            badge.innerText = '🔑 Tenant / Renter Lead';
            badge.className = 'inline-flex items-center rounded-md bg-emerald-100 px-2 py-0.5 text-[10px] font-bold text-emerald-800';
        } else {
            badge.innerText = '💬 General Inquiry';
            badge.className = 'inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold text-slate-800';
        }

        document.getElementById('wa-input-message').value = defaultMessage;
        document.getElementById('wa-input-name').focus();
    }

    function resetWaOptions() {
        document.getElementById('wa-lead-form').classList.add('hidden');
        document.getElementById('wa-intent-buttons').classList.remove('hidden');
    }

    function submitWaLead() {
        const name = document.getElementById('wa-input-name').value.trim() || 'Website Visitor';
        const phone = document.getElementById('wa-input-phone').value.trim();
        const message = document.getElementById('wa-input-message').value.trim();
        const btn = document.getElementById('wa-submit-btn');

        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin text-sm"></i> <span>Connecting...</span>';

        // 1. Asynchronously log inquiry into Housing365 CRM Pipeline
        fetch("{{ route('inquiry.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: name,
                phone: phone,
                lead_type: selectedLeadType,
                source: 'WhatsApp Chatbot',
                subject: selectedLeadType === 'owner' ? 'Owner WhatsApp Inquiry' : 'Tenant WhatsApp Inquiry',
                message: message
            })
        }).catch(err => console.log('Inquiry log note: ' + err))
        .finally(() => {
            // 2. Open WhatsApp Web / App with pre-filled greeting
            const fullText = `Hi Housing365 Concierge,\n\nMy name is ${name}${phone ? ' (' + phone + ')' : ''}.\n\n${message}`;
            const waUrl = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(fullText)}`;
            window.open(waUrl, '_blank');

            // Reset UI
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-brands fa-whatsapp text-sm"></i> <span>Start Chat on WhatsApp</span>';
            document.getElementById('housing365-wa-drawer').classList.add('hidden');
            resetWaOptions();
        });
    }

    function handleQuickSend() {
        const quick = document.getElementById('wa-quick-msg').value.trim();
        if (!quick) return;

        // Log to pipeline
        fetch("{{ route('inquiry.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                name: 'WhatsApp Quick Chat Visitor',
                lead_type: 'general',
                source: 'WhatsApp Chatbot',
                subject: 'WhatsApp Quick Inquiry',
                message: quick
            })
        }).catch(err => console.log('Inquiry log: ' + err));

        const waUrl = `https://wa.me/${WA_NUMBER}?text=${encodeURIComponent(quick)}`;
        window.open(waUrl, '_blank');
        document.getElementById('wa-quick-msg').value = '';
        document.getElementById('housing365-wa-drawer').classList.add('hidden');
    }

    // Teaser popup trigger
    window.addEventListener('load', function() {
        setTimeout(function() {
            const teaser = document.getElementById('housing365-wa-teaser');
            if (teaser) teaser.classList.remove('hidden');
        }, 3500);
    });
</script>
@endif
