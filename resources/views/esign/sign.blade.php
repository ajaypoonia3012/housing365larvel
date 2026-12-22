@extends('layouts.app')

@section('title', 'Sign Document | Housing365 DigiSign')

@section('content')
<style>
@media print {
    header, footer, nav, #adoptSignatureBox, .no-print { display: none !important; }
    body, section { background: #fff !important; padding: 0 !important; margin: 0 !important; }
    #signPagesHost { gap: 16px !important; }
}
</style>
<section class="pt-24 pb-20 bg-[#F1F5F9] min-h-screen">
    <div class="max-w-5xl mx-auto px-4 space-y-5">
        <!-- Sticky DigiSign Header Bar -->
        <div class="no-print bg-[#03234B] text-white rounded-2xl p-4 sm:p-5 shadow-lg flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">
                    Housing365 Built-In E-Signature &bull; {{ $envelope->envelope_number }}
                </div>
                <h1 class="text-lg sm:text-xl font-bold text-white">{{ $envelope->title }}</h1>
                <div class="text-xs text-slate-300 mt-0.5">
                    @if($envelope->status === 'completed')
                        Status: <strong class="text-emerald-300">All Parties Signed &amp; Sealed</strong>
                    @else
                        Signer: <strong>{{ $recipient?->name ?? $envelope->recipient_name }}</strong>
                        ({{ $recipient?->email ?? $envelope->recipient_email }})
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                @if($envelope->sourceDocument && $envelope->status === 'completed')
                    <button type="button" id="downloadSignedPdfBtn" class="px-4 py-2 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs font-bold shadow transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-file-signature"></i> Download Signed PDF
                    </button>
                @endif

                @if($envelope->status === 'completed')
                    <a href="{{ route('esign.sign.certificate', $token) }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-file-pdf"></i> Certificate PDF
                    </a>
                    <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="fa-solid fa-print"></i> Print
                    </button>
                @endif

                @if($envelope->sourceDocument)
                    <a href="{{ route('esign.sign.document', $token) }}" class="px-3.5 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold border border-white/20 transition inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-download"></i> {{ $envelope->status === 'completed' ? 'Original PDF' : 'Download PDF' }}
                    </a>
                @endif

                @if($envelope->status !== 'completed' && ($recipient?->status !== 'completed') && !$waitingForPrevious && !($isExpired ?? false) && !in_array($envelope->status, ['declined', 'voided'], true))
                    @if($recipientFields->isNotEmpty())
                        <button type="button" id="nextFieldBtn" class="px-4 py-2 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs font-bold shadow transition">
                            Start / Next Field ({{ $recipientFields->count() }}) &darr;
                        </button>
                    @endif
                @endif
            </div>
        </div>

        @if(session('success'))
            <div class="no-print p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                <i class="fa-solid fa-circle-check mr-1.5"></i> {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="no-print p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <div>&bull; {{ $error }}</div>
                @endforeach
            </div>
        @endif

        @if($envelope->status === 'completed' || $recipient?->status === 'completed')
            <div class="no-print bg-white rounded-3xl border border-emerald-200 shadow-sm p-6 sm:p-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 text-emerald-700 font-bold text-lg">
                        <i class="fa-solid fa-circle-check text-2xl"></i>
                        <span>{{ $envelope->status === 'completed' ? 'All Parties Signed & Sealed' : 'Your Signature Recorded — Awaiting Other Signers' }}</span>
                    </div>
                    @if($envelope->status === 'completed')
                        <div class="flex flex-wrap items-center gap-2">
                            @if($envelope->sourceDocument)
                                <button type="button" onclick="document.getElementById('downloadSignedPdfBtn')?.click()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs font-bold uppercase tracking-wider shadow transition cursor-pointer">
                                    <i class="fa-solid fa-file-signature"></i> Download Signed Document (PDF)
                                </button>
                            @endif
                            <a href="{{ route('esign.sign.certificate', $token) }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold uppercase tracking-wider shadow transition">
                                <i class="fa-solid fa-file-pdf"></i> Download Signed Execution Certificate (PDF)
                            </a>
                        </div>
                    @endif
                </div>

                <!-- Executed Signer Audit Strip -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                    @foreach($signerSummaries as $signer)
                        <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-brand-navy truncate">
                                    #{{ $signer['order'] }} {{ $signer['name'] }}
                                    <span class="font-normal text-slate-500">({{ $signer['role_label'] }})</span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">{{ $signer['email'] }}</div>
                                @if($signer['status'] === 'completed')
                                    <div class="text-[11px] text-emerald-700 font-semibold mt-1">
                                        Signed {{ $signer['signed_at'] }}
                                    </div>
                                @else
                                    <div class="text-[11px] text-amber-600 font-semibold mt-1">
                                        {{ strtoupper($signer['status']) }}
                                    </div>
                                @endif
                            </div>
                            @if($signer['status'] === 'completed')
                                <div class="shrink-0 text-right">
                                    @if(!empty($signer['signature_image_url']))
                                        <img src="{{ $signer['signature_image_url'] }}" alt="Signature of {{ $signer['name'] }}" class="h-10 max-w-[140px] object-contain bg-white border border-slate-200 rounded-lg px-2 py-0.5 ml-auto">
                                    @endif
                                    <div class="text-xs italic font-semibold text-brand-navy mt-0.5">{{ $signer['signature_text'] ?? $signer['name'] }}</div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                @if($envelope->status === 'completed' && $envelope->document_hash)
                    <div class="text-[11px] font-mono bg-slate-50 p-3 rounded-xl border border-slate-200 break-all text-slate-600">
                        SHA-256 Integrity Seal: {{ $envelope->document_hash }}
                    </div>
                @endif
            </div>
        @endif

        @if($waitingForPrevious)
            <div class="bg-white rounded-3xl border border-amber-200 p-8 text-center space-y-2">
                <div class="text-amber-600 text-2xl"><i class="fa-solid fa-clock"></i></div>
                <h2 class="text-lg font-bold text-brand-navy">Waiting for Previous Signer</h2>
                <p class="text-sm text-slate-600">This document uses sequential signing order. You will receive an email automatically when it is your turn to sign.</p>
            </div>
        @elseif($isExpired ?? false)
            <div class="bg-white rounded-3xl border border-red-200 p-8 text-center space-y-2">
                <div class="text-red-600 text-2xl"><i class="fa-solid fa-hourglass-end"></i></div>
                <h2 class="text-lg font-bold text-brand-navy">Signature Link Expired</h2>
                <p class="text-sm text-slate-600">This signature invitation expired on {{ $envelope->expires_at?->format('M d, Y') }}. Please contact your Housing365 representative to resend a fresh envelope.</p>
            </div>
        @elseif(in_array($envelope->status, ['declined', 'voided'], true))
            <div class="bg-white rounded-3xl border border-red-200 p-8 space-y-2">
                <div class="font-bold text-red-700 text-lg">Envelope {{ ucfirst($envelope->status) }}</div>
                @if($envelope->decline_reason)
                    <div class="text-sm text-slate-700">Reason: {{ $envelope->decline_reason }}</div>
                @endif
            </div>
        @else
            <!-- Document Pages with Pinned / Stamped DigiSign Fields (shown both while signing AND once completed) -->
            <div class="space-y-6 flex flex-col items-center" id="signPagesHost">
                @if($envelope->rendered_html)
                    <div class="relative w-full max-w-[790px] min-h-[960px] bg-white border border-slate-300 shadow-lg rounded-md overflow-hidden" data-page="1">
                        <div class="p-8 sm:p-12">
                            @if(!empty($headerLogoUrl))
                                <div class="flex items-center justify-between border-b border-slate-200 pb-3 mb-4">
                                    <img src="{{ $headerLogoUrl }}" alt="Brand Logo" class="h-12 w-auto object-contain">
                                    <span class="text-xs font-bold text-slate-400">{{ $envelope->envelope_number }}</span>
                                </div>
                            @endif
                            {!! $envelope->rendered_html !!}
                        </div>
                        <div class="page-pins-layer" data-page="1"></div>
                    </div>
                @elseif($envelope->sourceDocument)
                    <div id="pdfSignContainer" class="w-full flex flex-col items-center gap-6">
                        <div class="relative w-full max-w-[790px] min-h-[700px] bg-white border border-slate-300 shadow-lg rounded-md p-8" data-page="1">
                            <h3 class="font-bold text-brand-navy">{{ $envelope->sourceDocument->title }}</h3>
                            <p class="text-xs text-slate-500 mt-1">Document: {{ $envelope->sourceDocument->original_name }}</p>
                            <div class="page-pins-layer" data-page="1"></div>
                        </div>
                    </div>
                @endif
            </div>

            @if($envelope->status !== 'completed' && $recipient?->status !== 'completed')
                <!-- Adopt Signature & Finish Bar -->
                <div id="adoptSignatureBox" class="no-print bg-white rounded-3xl border border-slate-200 shadow-xl p-6 sm:p-8 max-w-[790px] mx-auto">
                    <h2 class="font-display text-xl font-bold text-brand-navy mb-1">Adopt Signature &amp; Complete</h2>
                    <p class="text-xs text-slate-500 mb-5">Draw your signature below (or type your legal name) to populate all placed signature, initials, and date fields.</p>

                    <form id="esignForm" method="POST" action="{{ route('esign.sign.submit', $token) }}" class="space-y-5">
                        @csrf
                        <input type="hidden" name="signature_data_url" id="signatureDataUrl">
                        <div id="hiddenFieldInputs"></div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold uppercase tracking-wider text-slate-700">Draw Signature</label>
                                <button type="button" id="clearSignatureBtn" class="text-xs font-bold text-brand-cyan hover:underline">Clear Pad</button>
                            </div>
                            <div class="rounded-2xl border-2 border-dashed border-slate-300 bg-slate-50 overflow-hidden">
                                <canvas id="signatureCanvas" width="600" height="150" class="w-full h-36 cursor-crosshair touch-none"></canvas>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Full Legal Name *</label>
                            <input type="text" id="signatureTextInput" name="signature_text" value="{{ old('signature_text', $recipient?->name ?? $envelope->recipient_name) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-base font-semibold italic">
                        </div>

                        <div class="flex items-start gap-2.5">
                            <input type="checkbox" id="agree_terms" name="agree_terms" value="1" required class="mt-1 rounded border-slate-300 text-brand-cyan">
                            <label for="agree_terms" class="text-xs text-slate-600 leading-relaxed">
                                I agree to execute this record electronically under Housing365's built-in e-signature system and acknowledge my electronic signature is legally binding.
                            </label>
                        </div>

                        <button type="submit" class="w-full py-3.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow transition cursor-pointer">
                            Finish Signing &amp; Generate Certificate
                        </button>
                    </form>

                    <details class="mt-6 pt-4 border-t border-slate-100">
                        <summary class="text-xs font-bold text-slate-500 hover:text-red-600 cursor-pointer">Need to decline this document?</summary>
                        <form method="POST" action="{{ route('esign.sign.decline', $token) }}" class="mt-3 space-y-3">
                            @csrf
                            <textarea name="decline_reason" rows="2" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs" placeholder="Please explain why you are declining..."></textarea>
                            <button type="submit" class="px-4 py-2 rounded-xl bg-red-600 hover:bg-red-700 text-white text-xs font-bold uppercase tracking-wider">
                                Decline Signature Request
                            </button>
                        </form>
                    </details>
                </div>
            @endif
        @endif
    </div>
</section>

@if(!$envelope->rendered_html && $envelope->sourceDocument)
    <script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
    @if($envelope->status === 'completed')
        <script src="{{ asset('vendor/pdf-lib/pdf-lib.min.js') }}"></script>
    @endif
@endif

@php
    $envelopeMeta = [
        'envelope_number' => $envelope->envelope_number,
        'title' => $envelope->title,
        'status' => $envelope->status,
        'completed_at_utc' => $envelope->completed_at?->utc()->toIso8601String(),
        'document_hash' => $envelope->document_hash,
        'source_document_hash' => $envelope->source_document_hash,
    ];
@endphp

<script>
document.addEventListener('DOMContentLoaded', async () => {
    const allDisplayFields = @json($allDisplayFields);
    const signerSummaries = @json($signerSummaries);
    const envelopeMeta = @json($envelopeMeta);
    const fieldValuesState = {};
    allDisplayFields.forEach(f => {
        if (f.can_edit && f.value !== null && f.value !== undefined) {
            fieldValuesState[f.id] = f.value;
        }
    });

    const canvas = document.getElementById('signatureCanvas');
    const hiddenInput = document.getElementById('signatureDataUrl');
    const hiddenFieldInputs = document.getElementById('hiddenFieldInputs');
    const clearBtn = document.getElementById('clearSignatureBtn');
    const form = document.getElementById('esignForm');
    const nameInput = document.getElementById('signatureTextInput');
    const nextFieldBtn = document.getElementById('nextFieldBtn');

    let drawing = false;
    let hasDrawn = false;
    const activatedPinIds = new Set();

    const deriveInitials = (name) => {
        const parts = (name || '').trim().split(/\s+/).filter(Boolean);
        return parts.length ? parts.map(w => w[0].toUpperCase()).join('') : 'S';
    };

    const refreshActivatedPinVisuals = () => {
        const val = (nameInput?.value || 'Signed').trim();
        const drawnUrl = (hasDrawn && canvas) ? canvas.toDataURL('image/png') : null;
        document.querySelectorAll('button.sign-field-pin[data-field-id]').forEach((btn) => {
            const fid = Number(btn.dataset.fieldId);
            if (!activatedPinIds.has(fid)) return;
            const type = btn.dataset.fieldType;
            btn.style.background = '#DCFCE7';
            btn.style.borderColor = '#16A34A';
            if (type === 'signature' && drawnUrl) {
                btn.innerHTML = `<img src="${drawnUrl}" alt="Signature preview" class="max-h-full max-w-full object-contain pointer-events-none">`;
            } else if (type === 'date') {
                btn.innerHTML = `<span class="pin-label truncate">${new Date().toLocaleDateString()}</span>`;
            } else if (type === 'initials') {
                btn.innerHTML = `<span class="pin-label truncate italic">${deriveInitials(val)}</span>`;
            } else {
                btn.innerHTML = `<span class="pin-label truncate italic" style="font-family: Georgia, serif;">${val}</span>`;
            }
        });
    };

    const mountPinsForPage = (pageNum, container) => {
        if (!container) return;
        allDisplayFields
            .filter(f => Number(f.page_number) === Number(pageNum))
            .forEach(f => {
                const fontSize = (f.font_size || 11) + 'px';
                const recipientColor = f.recipient_color || '#00AEEF';

                if (f.field_type === 'logo') {
                    const img = document.createElement('img');
                    img.src = f.value || '';
                    img.alt = f.label || 'Brand Logo';
                    img.className = 'absolute object-contain pointer-events-none select-none';
                    img.style.left = f.x_percent + '%';
                    img.style.top = f.y_percent + '%';
                    img.style.width = f.width_percent + '%';
                    img.style.height = f.height_percent + '%';
                    container.appendChild(img);
                    return;
                }

                // Completed / Executed Field Stamp (read-only visual overlay on signed PDF/HTML)
                if (f.is_completed_stamp) {
                    const stamp = document.createElement('div');
                    stamp.className = 'completed-field-stamp absolute rounded flex items-center justify-center px-1 overflow-hidden pointer-events-none select-none';
                    stamp.dataset.fieldId = f.id;
                    stamp.dataset.fieldType = f.field_type;
                    stamp.style.left = f.x_percent + '%';
                    stamp.style.top = f.y_percent + '%';
                    stamp.style.width = f.width_percent + '%';
                    stamp.style.height = f.height_percent + '%';
                    stamp.style.border = '1px solid rgba(16, 185, 129, 0.45)';
                    stamp.style.background = 'rgba(236, 253, 245, 0.72)';

                    if (f.field_type === 'signature') {
                        if (f.signature_image_url) {
                            const wrap = document.createElement('div');
                            wrap.className = 'w-full h-full flex flex-col items-center justify-center';
                            const sigImg = document.createElement('img');
                            sigImg.src = f.signature_image_url;
                            sigImg.alt = `Signed by ${f.recipient_name || ''}`;
                            sigImg.className = 'max-h-[82%] max-w-full object-contain';
                            wrap.appendChild(sigImg);
                            const cap = document.createElement('span');
                            cap.className = 'text-[8px] font-semibold text-emerald-900 leading-none truncate max-w-full';
                            cap.textContent = f.value || f.recipient_name || 'Signed';
                            wrap.appendChild(cap);
                            stamp.appendChild(wrap);
                        } else {
                            stamp.style.fontFamily = "'Brush Script MT', 'Segoe Script', Georgia, serif";
                            stamp.style.fontStyle = 'italic';
                            stamp.style.fontWeight = '700';
                            stamp.style.color = '#03234B';
                            stamp.style.fontSize = Math.max(13, (f.font_size || 11) + 3) + 'px';
                            stamp.textContent = f.value || f.recipient_name || 'Signed';
                        }
                    } else if (f.field_type === 'checkbox') {
                        stamp.style.fontSize = Math.max(12, f.font_size || 11) + 'px';
                        stamp.style.color = '#047857';
                        stamp.style.fontWeight = '700';
                        stamp.textContent = f.value === 'checked' ? '☑' : '☐';
                    } else {
                        stamp.style.fontSize = fontSize;
                        stamp.style.color = '#0F172A';
                        stamp.style.fontWeight = '600';
                        if (f.field_type === 'initials') {
                            stamp.style.fontStyle = 'italic';
                            stamp.style.color = '#03234B';
                        }
                        stamp.textContent = f.value ?? '';
                    }

                    container.appendChild(stamp);
                    return;
                }

                // Editable Fields for Current Active Signer
                if (!f.can_edit) {
                    return;
                }

                if (f.field_type === 'text') {
                    const inp = document.createElement('input');
                    inp.type = 'text';
                    inp.className = 'sign-field-pin absolute border rounded px-1.5 font-semibold text-slate-900 bg-white/95 focus:outline-none focus:ring-2 focus:ring-cyan-500';
                    inp.style.left = f.x_percent + '%';
                    inp.style.top = f.y_percent + '%';
                    inp.style.width = f.width_percent + '%';
                    inp.style.height = f.height_percent + '%';
                    inp.style.borderColor = recipientColor;
                    inp.style.fontSize = fontSize;
                    inp.value = fieldValuesState[f.id] ?? '';
                    inp.placeholder = f.label || 'Enter text...';
                    if (f.is_prefilled) inp.readOnly = true;
                    inp.addEventListener('input', (e) => { fieldValuesState[f.id] = e.target.value; });
                    container.appendChild(inp);
                    return;
                }

                if (f.field_type === 'checkbox') {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'sign-field-pin absolute border rounded flex items-center justify-center font-bold bg-white/95 cursor-pointer';
                    btn.style.left = f.x_percent + '%';
                    btn.style.top = f.y_percent + '%';
                    btn.style.width = f.width_percent + '%';
                    btn.style.height = f.height_percent + '%';
                    btn.style.borderColor = recipientColor;
                    btn.style.fontSize = fontSize;
                    btn.textContent = (fieldValuesState[f.id] === 'checked') ? '☑' : '☐';
                    btn.addEventListener('click', () => {
                        fieldValuesState[f.id] = fieldValuesState[f.id] === 'checked' ? '' : 'checked';
                        btn.textContent = fieldValuesState[f.id] === 'checked' ? '☑' : '☐';
                    });
                    container.appendChild(btn);
                    return;
                }

                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'sign-field-pin absolute border-2 rounded px-1.5 font-bold shadow-sm flex items-center justify-center cursor-pointer overflow-hidden';
                btn.dataset.fieldId = f.id;
                btn.dataset.fieldType = f.field_type;
                btn.style.left = f.x_percent + '%';
                btn.style.top = f.y_percent + '%';
                btn.style.width = f.width_percent + '%';
                btn.style.height = f.height_percent + '%';
                btn.style.borderColor = recipientColor;
                btn.style.background = recipientColor + '22';
                btn.style.color = '#03234B';
                btn.style.fontSize = fontSize;
                btn.innerHTML = `<span class="pin-label truncate">${f.field_type.toUpperCase()}</span>`;
                container.appendChild(btn);
            });
    };

    document.querySelectorAll('.page-pins-layer').forEach(layer => {
        mountPinsForPage(layer.dataset.page || 1, layer.parentElement);
    });

    @if(!$envelope->rendered_html && $envelope->sourceDocument)
    if (window.pdfjsLib && document.getElementById('pdfSignContainer')) {
        try {
            pdfjsLib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/pdfjs/pdf.worker.min.js'));
            const pdf = await pdfjsLib.getDocument(@json(route('esign.sign.document', $token))).promise;
            const host = document.getElementById('pdfSignContainer');
            host.innerHTML = '';
            for (let p = 1; p <= pdf.numPages; p++) {
                const page = await pdf.getPage(p);
                const viewport = page.getViewport({ scale: 1.32 });
                const wrap = document.createElement('div');
                wrap.className = 'relative bg-white border border-slate-300 shadow-lg rounded-md overflow-hidden';
                wrap.style.width = 'min(100%, ' + viewport.width + 'px)';
                wrap.dataset.page = String(p);
                const pdfCanvas = document.createElement('canvas');
                pdfCanvas.width = viewport.width;
                pdfCanvas.height = viewport.height;
                pdfCanvas.className = 'w-full h-auto block';
                wrap.appendChild(pdfCanvas);
                mountPinsForPage(p, wrap);
                host.appendChild(wrap);
                await page.render({ canvasContext: pdfCanvas.getContext('2d'), viewport }).promise;
            }
            refreshActivatedPinVisuals();
        } catch (e) {
            console.warn('PDF.js render fallback active:', e);
        }
    }
    @endif

    // Download true flattened Signed PDF (source PDF + stamped PNG/typed signatures + all fields + certificate page)
    const downloadSignedPdfBtn = document.getElementById('downloadSignedPdfBtn');
    const buildAndDownloadSignedPdf = async () => {
        if (!window.PDFLib || !downloadSignedPdfBtn) return;
        const originalHtml = downloadSignedPdfBtn.innerHTML;
        downloadSignedPdfBtn.disabled = true;
        downloadSignedPdfBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Building Signed PDF...';

        try {
            const { PDFDocument, StandardFonts, rgb } = window.PDFLib;
            const sourceRes = await fetch(@json(route('esign.sign.document', $token)), { credentials: 'same-origin' });
            if (!sourceRes.ok) throw new Error('Unable to load source PDF');
            const sourceBytes = await sourceRes.arrayBuffer();
            const pdfDoc = await PDFDocument.load(sourceBytes);
            const pages = pdfDoc.getPages();
            const helvetica = await pdfDoc.embedFont(StandardFonts.Helvetica);
            const helveticaBold = await pdfDoc.embedFont(StandardFonts.HelveticaBold);
            const italicSigFont = await pdfDoc.embedFont(StandardFonts.TimesRomanBoldItalic);

            const embeddedSigImages = {};
            const embedImageFromUrl = async (url) => {
                if (!url) return null;
                if (embeddedSigImages[url]) return embeddedSigImages[url];
                try {
                    const imgRes = await fetch(url, { credentials: 'same-origin' });
                    if (!imgRes.ok) return null;
                    const imgBytes = await imgRes.arrayBuffer();
                    const contentType = (imgRes.headers.get('content-type') || '').toLowerCase();
                    const embedded = (contentType.includes('jpeg') || contentType.includes('jpg') || url.match(/\.jpe?g(\?|$)/i))
                        ? await pdfDoc.embedJpg(imgBytes)
                        : await pdfDoc.embedPng(imgBytes);
                    embeddedSigImages[url] = embedded;
                    return embedded;
                } catch {
                    return null;
                }
            };

            for (const f of allDisplayFields) {
                if (!f.is_completed_stamp && f.field_type !== 'logo') continue;
                const pageIndex = Math.max(0, Math.min(pages.length - 1, Number(f.page_number || 1) - 1));
                const page = pages[pageIndex];
                if (!page) continue;

                const { width: pageW, height: pageH } = page.getSize();
                const boxX = pageW * (Number(f.x_percent) / 100);
                const boxW = Math.max(14, pageW * (Number(f.width_percent) / 100));
                const boxH = Math.max(12, pageH * (Number(f.height_percent) / 100));
                const boxY = pageH - (pageH * (Number(f.y_percent) / 100)) - boxH;

                if (f.field_type === 'logo' && f.value) {
                    const logoImg = await embedImageFromUrl(f.value);
                    if (logoImg) {
                        const scale = Math.min(boxW / logoImg.width, boxH / logoImg.height);
                        const w = logoImg.width * scale;
                        const h = logoImg.height * scale;
                        page.drawImage(logoImg, { x: boxX, y: boxY + (boxH - h) / 2, width: w, height: h });
                    }
                    continue;
                }

                // Subtle stamp border around executed field
                page.drawRectangle({
                    x: boxX,
                    y: boxY,
                    width: boxW,
                    height: boxH,
                    borderColor: rgb(0.06, 0.72, 0.51),
                    borderWidth: 0.6,
                    color: rgb(0.93, 0.99, 0.96),
                    opacity: 0.55,
                    borderOpacity: 0.65,
                });

                if (f.field_type === 'signature') {
                    const sigImg = f.signature_image_url ? await embedImageFromUrl(f.signature_image_url) : null;
                    if (sigImg) {
                        const imgMaxH = boxH * 0.76;
                        const imgMaxW = boxW - 4;
                        const scale = Math.min(imgMaxW / sigImg.width, imgMaxH / sigImg.height);
                        const drawW = sigImg.width * scale;
                        const drawH = sigImg.height * scale;
                        page.drawImage(sigImg, {
                            x: boxX + (boxW - drawW) / 2,
                            y: boxY + boxH - drawH - 2,
                            width: drawW,
                            height: drawH,
                        });
                        const labelText = String(f.value || f.recipient_name || 'Signed');
                        page.drawText(labelText.slice(0, 32), {
                            x: boxX + 3,
                            y: boxY + 2,
                            size: 6.5,
                            font: helvetica,
                            color: rgb(0.01, 0.14, 0.29),
                        });
                    } else {
                        const sigText = String(f.value || f.recipient_name || 'Signed');
                        const fSize = Math.max(10, Math.min(18, boxH * 0.48));
                        page.drawText(sigText.slice(0, 34), {
                            x: boxX + 4,
                            y: boxY + Math.max(4, (boxH - fSize) / 2),
                            size: fSize,
                            font: italicSigFont,
                            color: rgb(0.01, 0.14, 0.29),
                        });
                    }
                    continue;
                }

                if (f.field_type === 'checkbox') {
                    const mark = f.value === 'checked' ? 'X' : '';
                    if (mark) {
                        const fSize = Math.max(9, Math.min(boxH * 0.75, 14));
                        page.drawText(mark, {
                            x: boxX + Math.max(2, (boxW - fSize * 0.65) / 2),
                            y: boxY + Math.max(2, (boxH - fSize) / 2),
                            size: fSize,
                            font: helveticaBold,
                            color: rgb(0.02, 0.47, 0.34),
                        });
                    }
                    continue;
                }

                const textVal = String(f.value ?? '');
                if (textVal) {
                    const fSize = Math.max(7.5, Math.min(Number(f.font_size || 10), boxH * 0.65));
                    page.drawText(textVal.slice(0, 80), {
                        x: boxX + 3,
                        y: boxY + Math.max(3, (boxH - fSize) / 2),
                        size: fSize,
                        font: f.field_type === 'initials' ? italicSigFont : helveticaBold,
                        color: rgb(0.06, 0.09, 0.16),
                    });
                }
            }

            // Append Housing365 Execution Certificate Summary Page
            const certPage = pdfDoc.addPage([612, 792]);
            let cy = 748;
            const writeCertLine = (txt, size = 9, bold = false, color = rgb(0.06, 0.09, 0.16), gap = 15) => {
                certPage.drawText(String(txt), {
                    x: 45,
                    y: cy,
                    size,
                    font: bold ? helveticaBold : helvetica,
                    color,
                });
                cy -= gap;
            };

            writeCertLine('HOUSING365 DIGISIGN — EXECUTED SIGNATURE CERTIFICATE', 13, true, rgb(0.01, 0.14, 0.29), 22);
            writeCertLine(`Envelope #: ${envelopeMeta.envelope_number}   |   Status: ${String(envelopeMeta.status).toUpperCase()}`, 9, false, rgb(0.25, 0.33, 0.42), 15);
            writeCertLine(`Document: ${String(envelopeMeta.title).slice(0, 78)}`, 9, false, rgb(0.25, 0.33, 0.42), 15);
            writeCertLine(`Completed (UTC): ${envelopeMeta.completed_at_utc || 'N/A'}`, 9, false, rgb(0.25, 0.33, 0.42), 20);
            writeCertLine('SIGNERS & AUDIT TRAIL', 11, true, rgb(0.01, 0.14, 0.29), 18);

            for (const s of signerSummaries) {
                writeCertLine(`#${s.order} ${s.name} <${s.email}> [${String(s.status).toUpperCase()}]`, 9.5, true, rgb(0.06, 0.09, 0.16), 14);
                writeCertLine(`    Adopted: ${s.signature_text || s.name}   |   Signed: ${s.signed_at || 'Pending'}   |   IP: ${s.signed_ip || 'N/A'}`, 8, false, rgb(0.3, 0.36, 0.45), 14);
                if (s.signature_image_url) {
                    const sImg = await embedImageFromUrl(s.signature_image_url);
                    if (sImg && cy > 110) {
                        const sh = 34;
                        const sw = Math.min(180, sh * (sImg.width / Math.max(1, sImg.height)));
                        certPage.drawRectangle({ x: 58, y: cy - sh - 2, width: sw + 10, height: sh + 4, borderColor: rgb(0.8, 0.85, 0.9), borderWidth: 0.6 });
                        certPage.drawImage(sImg, { x: 63, y: cy - sh, width: sw, height: sh });
                        cy -= (sh + 14);
                    }
                }
            }

            if (envelopeMeta.document_hash && cy > 80) {
                cy -= 6;
                writeCertLine('TAMPER-EVIDENT SHA-256 INTEGRITY SEAL', 10, true, rgb(0.01, 0.14, 0.29), 15);
                writeCertLine(envelopeMeta.document_hash, 8, true, rgb(0.02, 0.47, 0.34), 16);
            }

            const outBytes = await pdfDoc.save();
            const blob = new Blob([outBytes], { type: 'application/pdf' });
            const blobUrl = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = blobUrl;
            link.download = `Signed-${envelopeMeta.envelope_number}.pdf`;
            document.body.appendChild(link);
            link.click();
            link.remove();
            setTimeout(() => URL.revokeObjectURL(blobUrl), 5000);
        } catch (err) {
            console.error('Signed PDF download error:', err);
            alert('Could not assemble flattened PDF in browser. Opening Certificate PDF instead.');
            window.open(@json(route('esign.sign.certificate', $token)), '_blank');
        } finally {
            downloadSignedPdfBtn.disabled = false;
            downloadSignedPdfBtn.innerHTML = originalHtml;
        }
    };

    downloadSignedPdfBtn?.addEventListener('click', buildAndDownloadSignedPdf);
    if (new URLSearchParams(window.location.search).get('download') === 'signed' && downloadSignedPdfBtn) {
        setTimeout(buildAndDownloadSignedPdf, 400);
    }

    let pinIdx = 0;
    nextFieldBtn?.addEventListener('click', () => {
        const pins = document.querySelectorAll('.sign-field-pin');
        if (!pins.length) {
            document.getElementById('adoptSignatureBox')?.scrollIntoView({ behavior: 'smooth' });
            return;
        }
        const pin = pins[pinIdx % pins.length];
        pin.scrollIntoView({ behavior: 'smooth', block: 'center' });
        pinIdx++;
    });

    document.addEventListener('click', (ev) => {
        const pin = ev.target.closest('button.sign-field-pin[data-field-type]');
        if (!pin) return;
        const fid = Number(pin.dataset.fieldId);
        if (fid) activatedPinIds.add(fid);
        refreshActivatedPinVisuals();
        document.getElementById('adoptSignatureBox')?.scrollIntoView({ behavior: 'smooth' });
    });

    if (!canvas || !form) return;
    const ctx = canvas.getContext('2d');
    ctx.strokeStyle = '#03234B';
    ctx.lineWidth = 2.5;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';

    const getPos = (e) => {
        const rect = canvas.getBoundingClientRect();
        const clientX = e.touches ? e.touches[0].clientX : e.clientX;
        const clientY = e.touches ? e.touches[0].clientY : e.clientY;
        return {
            x: (clientX - rect.left) * (canvas.width / rect.width),
            y: (clientY - rect.top) * (canvas.height / rect.height),
        };
    };

    canvas.addEventListener('mousedown', (e) => { drawing = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('mousemove', (e) => { if (!drawing) return; e.preventDefault(); hasDrawn = true; const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
    window.addEventListener('mouseup', () => { if (drawing) { drawing = false; refreshActivatedPinVisuals(); } });
    canvas.addEventListener('touchstart', (e) => { drawing = true; const p = getPos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); }, { passive: true });
    canvas.addEventListener('touchmove', (e) => { if (!drawing) return; e.preventDefault(); hasDrawn = true; const p = getPos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); }, { passive: false });
    window.addEventListener('touchend', () => { if (drawing) { drawing = false; refreshActivatedPinVisuals(); } });
    nameInput?.addEventListener('input', refreshActivatedPinVisuals);

    clearBtn?.addEventListener('click', () => {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        hasDrawn = false;
        hiddenInput.value = '';
        refreshActivatedPinVisuals();
    });

    form.addEventListener('submit', () => {
        if (hasDrawn) {
            hiddenInput.value = canvas.toDataURL('image/png');
        }
        hiddenFieldInputs.innerHTML = '';
        Object.entries(fieldValuesState).forEach(([id, val]) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = `field_values[${id}]`;
            inp.value = val ?? '';
            hiddenFieldInputs.appendChild(inp);
        });
    });
});
</script>
@endsection
