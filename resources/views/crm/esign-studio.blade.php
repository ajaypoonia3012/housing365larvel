<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>DigiSign Studio — {{ $envelope->title }} | Housing365 CRM</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #EEF2F6;
            color: #0F172A;
            height: 100vh;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .studio-topbar {
            background: #03234B;
            color: #FFFFFF;
            padding: 0.65rem 1.25rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            box-shadow: 0 2px 10px rgba(3, 35, 75, 0.25);
            z-index: 30;
        }
        .studio-title-group { display: flex; align-items: center; gap: 0.85rem; min-width: 0; }
        .studio-back {
            color: #CBD5E1;
            text-decoration: none;
            font-size: 0.76rem;
            font-weight: 700;
            padding: 0.4rem 0.7rem;
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 0.5rem;
            white-space: nowrap;
        }
        .studio-back:hover { background: rgba(255,255,255,0.12); color: #FFFFFF; }
        .studio-title { font-size: 0.92rem; font-weight: 800; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .studio-sub { font-size: 0.7rem; color: #94A3B8; }
        .studio-actions { display: flex; align-items: center; gap: 0.6rem; flex-shrink: 0; }
        .btn {
            border: none;
            border-radius: 0.5rem;
            padding: 0.48rem 0.9rem;
            font-size: 0.76rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }
        .btn-outline { background: rgba(255,255,255,0.12); color: #FFFFFF; border: 1px solid rgba(255,255,255,0.25); }
        .btn-outline:hover { background: rgba(255,255,255,0.22); }
        .btn-primary { background: #00AEEF; color: #FFFFFF; box-shadow: 0 2px 8px rgba(0, 174, 239, 0.35); }
        .btn-primary:hover { background: #0096C7; }
        .btn-sm { padding: 0.3rem 0.6rem; font-size: 0.7rem; border-radius: 0.4rem; }
        .btn-light { background: #F1F5F9; color: #03234B; border: 1px solid #CBD5E1; }
        .btn-light:hover { background: #E2E8F0; }
        .btn-danger { background: #FEE2E2; color: #B91C1C; border: 1px solid #FECACA; }
        .btn-danger:hover { background: #FECACA; }

        /* 3-Panel Studio Grid */
        .studio-body {
            flex: 1;
            display: grid;
            grid-template-columns: 295px 1fr 305px;
            overflow: hidden;
        }
        .studio-sidebar, .studio-inspector {
            background: #FFFFFF;
            padding: 1rem;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .studio-sidebar { border-right: 1px solid #E2E8F0; }
        .studio-inspector { border-left: 1px solid #E2E8F0; }

        .side-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.45rem; }
        .side-label { font-size: 0.68rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.07em; color: #64748B; }

        .recipient-card {
            background: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-radius: 0.6rem;
            padding: 0.55rem 0.65rem;
            margin-bottom: 0.45rem;
            cursor: pointer;
            transition: border-color 0.14s ease, background 0.14s ease;
        }
        .recipient-card.is-selected { background: #F0F9FF; border-color: #00AEEF; box-shadow: 0 1px 4px rgba(0, 174, 239, 0.15); }
        .recipient-card-top { display: flex; align-items: center; gap: 0.5rem; }
        .rec-dot { width: 10px; height: 10px; border-radius: 9999px; flex-shrink: 0; }
        .rec-name { font-size: 0.78rem; font-weight: 700; color: #03234B; }
        .rec-role { font-size: 0.68rem; color: #64748B; word-break: break-all; }
        .recipient-card-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.35rem;
            margin-top: 0.45rem;
            padding-top: 0.4rem;
            border-top: 1px solid #E2E8F0;
        }
        .order-select {
            border: 1px solid #CBD5E1;
            border-radius: 0.35rem;
            font-size: 0.68rem;
            font-weight: 700;
            padding: 0.2rem 0.35rem;
            background: #FFFFFF;
            color: #03234B;
        }
        .copy-link-btn {
            border: 1px solid #CBD5E1;
            background: #FFFFFF;
            color: #0088CC;
            border-radius: 0.35rem;
            padding: 0.2rem 0.45rem;
            font-size: 0.67rem;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
        }
        .copy-link-btn:hover { background: #E0F2FE; border-color: #00AEEF; }

        .tool-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem; }
        .tool-btn {
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 0.55rem;
            padding: 0.55rem 0.4rem;
            font-size: 0.73rem;
            font-weight: 700;
            color: #03234B;
            cursor: pointer;
            text-align: center;
        }
        .tool-btn:hover { border-color: #00AEEF; }
        .tool-btn.is-active { background: #00AEEF; color: #FFFFFF; border-color: #00AEEF; }

        .studio-canvas-area {
            overflow-y: auto;
            padding: 1.5rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 1.25rem;
        }
        .doc-page {
            position: relative;
            width: 790px;
            min-height: 1020px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
            border-radius: 0.25rem;
            overflow: hidden;
            cursor: crosshair;
        }
        .doc-page.is-select-mode { cursor: default; }
        .doc-html-inner { padding: 3rem; pointer-events: none; user-select: none; }
        .doc-page canvas { display: block; width: 100%; height: auto; pointer-events: none; }

        .selection-toolbar {
            position: sticky;
            top: 0;
            z-index: 40;
            width: 790px;
            max-width: 100%;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(8px);
            border: 1px solid #CBD5E1;
            border-radius: 0.65rem;
            padding: 0.45rem 0.75rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.45rem;
            box-shadow: 0 4px 14px rgba(15, 23, 42, 0.08);
        }
        .sel-pill {
            font-size: 0.7rem;
            font-weight: 800;
            padding: 0.22rem 0.6rem;
            border-radius: 9999px;
            background: #E0F2FE;
            color: #0369A1;
        }
        .marquee-rect {
            position: absolute;
            border: 1.5px dashed #00AEEF;
            background: rgba(0, 174, 239, 0.14);
            pointer-events: none;
            z-index: 45;
            border-radius: 2px;
        }
        .studio-context-menu {
            position: fixed;
            z-index: 80;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            border-radius: 0.6rem;
            box-shadow: 0 14px 32px rgba(15, 23, 42, 0.2);
            padding: 0.35rem;
            min-width: 215px;
            display: none;
        }
        .studio-ctx-item {
            width: 100%;
            text-align: left;
            border: none;
            background: transparent;
            padding: 0.45rem 0.65rem;
            font-size: 0.76rem;
            font-weight: 600;
            color: #03234B;
            border-radius: 0.4rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
        }
        .studio-ctx-item:hover:not(:disabled) { background: #F0F9FF; color: #0088CC; }
        .studio-ctx-item.is-danger { color: #B91C1C; }
        .studio-ctx-item.is-danger:hover:not(:disabled) { background: #FEF2F2; color: #991B1B; }
        .studio-ctx-item:disabled { opacity: 0.45; cursor: not-allowed; }
        .ctx-kbd { font-size: 0.64rem; color: #64748B; font-family: monospace; }

        /* 60fps Hardware-Friendly Placed Fields (no transition lag during drag) */
        .placed-field {
            position: absolute;
            border: 1.5px solid #00AEEF;
            background: rgba(0, 174, 239, 0.14);
            border-radius: 3px;
            display: flex;
            align-items: center;
            justify-content: flex-start;
            padding: 0 0.35rem;
            font-weight: 700;
            color: #03234B;
            cursor: grab;
            user-select: none;
            overflow: visible;
            line-height: 1.1;
            will-change: left, top, width, height;
        }
        .placed-field:active { cursor: grabbing; }
        .placed-field.is-selected {
            outline: 2px solid #03234B;
            outline-offset: 1px;
            z-index: 25;
        }
        .placed-field-text {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            width: 100%;
            pointer-events: none;
        }
        .placed-field-del {
            position: absolute;
            top: -8px;
            right: -8px;
            border: none;
            background: #0F172A;
            color: #FFFFFF;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            font-size: 11px;
            line-height: 1;
            cursor: pointer;
            display: none;
            align-items: center;
            justify-content: center;
        }
        .placed-field:hover .placed-field-del,
        .placed-field.is-selected .placed-field-del { display: flex; }
        .placed-field-resize {
            position: absolute;
            right: -5px;
            bottom: -5px;
            width: 11px;
            height: 11px;
            background: #FFFFFF;
            border: 2px solid #03234B;
            border-radius: 2px;
            cursor: nwse-resize;
            display: none;
        }
        .placed-field:hover .placed-field-resize,
        .placed-field.is-selected .placed-field-resize { display: block; }

        /* Inspector Controls */
        .insp-tabs { display: grid; grid-template-columns: 1fr 1fr; gap: 0.35rem; background: #F1F5F9; padding: 0.25rem; border-radius: 0.55rem; }
        .insp-tab { border: none; background: transparent; padding: 0.45rem; font-size: 0.72rem; font-weight: 700; color: #475569; border-radius: 0.4rem; cursor: pointer; }
        .insp-tab.is-active { background: #FFFFFF; color: #03234B; box-shadow: 0 1px 2px rgba(0,0,0,0.08); }
        .field-group { display: flex; flex-direction: column; gap: 0.3rem; margin-bottom: 0.75rem; }
        .field-group label { font-size: 0.7rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.04em; }
        .inp {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 0.45rem;
            padding: 0.45rem 0.6rem;
            font-size: 0.78rem;
            font-family: inherit;
            color: #0F172A;
            background: #F8FAFC;
        }
        .inp:focus { outline: none; border-color: #00AEEF; background: #FFFFFF; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 0.5rem; }
        .save-toast { font-size: 0.74rem; color: #34D399; font-weight: 700; }

        /* Signer Modal */
        .modal-backdrop {
            position: fixed;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 60;
            padding: 1rem;
        }
        .modal-backdrop.is-open { display: flex; }
        .modal-card {
            background: #FFFFFF;
            border-radius: 0.875rem;
            width: 100%;
            max-width: 720px;
            max-height: 88vh;
            overflow-y: auto;
            padding: 1.5rem;
            box-shadow: 0 20px 45px rgba(15, 23, 42, 0.25);
        }
        .signer-row {
            display: grid;
            grid-template-columns: 1.2fr 1.4fr 0.9fr 65px 34px;
            gap: 0.45rem;
            align-items: center;
            margin-bottom: 0.5rem;
        }
    </style>
</head>
<body>
    <header class="studio-topbar">
        <div class="studio-title-group">
            <a href="{{ url('/crm') }}" style="text-decoration:none; display:inline-flex; align-items:center;">
                <x-brand-logo variant="dark" badge="DigiSign" height="34px" />
            </a>
            <a href="{{ url('/crm/crm-esign-envelopes') }}" class="studio-back">&larr; Back to E-Sign</a>
            <div style="min-width:0;">
                <div class="studio-title">{{ $envelope->title }}</div>
                <div class="studio-sub">
                    {{ $envelope->envelope_number }} &bull;
                    <span id="headerModeLabel">{{ ucfirst($envelope->signing_mode ?? 'parallel') }}</span> Signing
                </div>
            </div>
        </div>
        <div class="studio-actions">
            <span id="saveStatus" class="save-toast"></span>
            <button type="button" id="openSaveTemplateModalBtn" class="btn btn-outline">Save as Library Template</button>
            <button type="button" id="saveFieldsBtn" class="btn btn-outline">Save Layout &amp; Email</button>
            <form method="POST" action="{{ route('crm.esign-studio.send', $envelope) }}" id="sendEnvelopeForm" style="margin:0;">
                @csrf
                <button type="submit" class="btn btn-primary">Send Email &amp; Activate Links &rarr;</button>
            </form>
        </div>
    </header>

    <div class="studio-body">
        <!-- LEFT PANEL: SIGNERS, ORDER & DIRECT SHARE LINKS -->
        <aside class="studio-sidebar">
            <div>
                <div class="side-head">
                    <span class="side-label">1. Who Signs 1st / 2nd / 3rd</span>
                    <button type="button" id="openSignersModalBtn" class="btn btn-light btn-sm">+ Edit / Add</button>
                </div>

                <div class="field-group" style="margin-bottom:0.6rem;">
                    <select id="signingModeSelect" class="inp" style="font-size:0.74rem; font-weight:700;">
                        <option value="parallel" @selected(($envelope->signing_mode ?? 'parallel') === 'parallel')>Parallel (All Sign Together)</option>
                        <option value="sequential" @selected(($envelope->signing_mode ?? 'parallel') === 'sequential')>Sequential (1st &rarr; 2nd &rarr; 3rd)</option>
                    </select>
                </div>

                <div id="recipientsList"></div>
            </div>

            <div>
                <div class="side-head">
                    <span class="side-label">2. Place Field (Click Page)</span>
                </div>
                <div class="tool-grid">
                    <button type="button" class="tool-btn" data-tool="select" style="grid-column: span 2;">&#9713; Select / Multi-Select</button>
                    <button type="button" class="tool-btn is-active" data-tool="signature">Signature</button>
                    <button type="button" class="tool-btn" data-tool="initials">Initials</button>
                    <button type="button" class="tool-btn" data-tool="date">Date Signed</button>
                    <button type="button" class="tool-btn" data-tool="text">Text / Edit</button>
                    <button type="button" class="tool-btn" data-tool="checkbox">Checkbox (&#9745;)</button>
                    <button type="button" class="tool-btn" data-tool="logo">Brand Logo (&#128444;)</button>
                </div>
            </div>

            <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:0.6rem; padding:0.75rem; font-size:0.71rem; color:#475569; line-height:1.45;">
                <strong>Quick Guide:</strong><br>
                &bull; Use <strong>Select / Multi-Select</strong> (or hold <strong>Shift/Ctrl + Click</strong>) to drag a box around multiple fields.<br>
                &bull; <strong>Ctrl+C / Ctrl+V</strong> copies &amp; pastes multiple fields with all assigned signers &amp; values preserved.<br>
                &bull; Press <strong>Delete</strong> to remove selected fields or drag corners to resize.
            </div>
        </aside>

        <!-- CENTER PANEL: DOCUMENT PAGES -->
        <main class="studio-canvas-area" id="pagesContainer">
            <div class="selection-toolbar" id="selectionToolbar">
                <div style="display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                    <span class="sel-pill" id="selectionCountBadge">0 Selected</span>
                    <button type="button" id="tbSelectAllBtn" class="btn btn-light btn-sm" title="Select all fields (Ctrl+A)">Select All</button>
                    <button type="button" id="tbClearSelBtn" class="btn btn-light btn-sm" style="display:none;" title="Clear selection (Esc)">Deselect</button>
                </div>
                <div style="display:flex; align-items:center; gap:0.35rem; flex-wrap:wrap;">
                    <button type="button" id="tbCopyBtn" class="btn btn-light btn-sm" disabled title="Copy selected fields (Ctrl+C)">Copy</button>
                    <select id="pasteTargetPageSelect" class="order-select" title="Choose target page for Paste">
                        <option value="active">Paste: Active Page</option>
                    </select>
                    <button type="button" id="tbPasteBtn" class="btn btn-light btn-sm" disabled title="Paste copied fields preserving values & signer (Ctrl+V)">Paste</button>
                    <button type="button" id="tbPasteExactBtn" class="btn btn-light btn-sm" disabled title="Paste at exact copied X/Y position">Paste Same Spot</button>
                    <button type="button" id="tbDeleteSelBtn" class="btn btn-danger btn-sm" disabled title="Delete selected fields (Del)">Delete</button>
                </div>
            </div>
            @if($envelope->rendered_html)
                <div class="doc-page" data-page="1">
                    <div class="doc-html-inner">
                        <div id="docLetterheadBar" style="display: {{ ($envelope->metadata['show_header_logo'] ?? false) ? 'flex' : 'none' }}; align-items:center; justify-content:space-between; border-bottom:1px solid #E2E8F0; padding-bottom:12px; margin-bottom:16px;">
                            <img id="docLetterheadImg" src="{{ collect($brandLogos)->firstWhere('id', $envelope->metadata['header_logo_id'] ?? '')['url'] ?? ($activeBrandLogo['url'] ?? '') }}" alt="Brand Logo" style="height:46px; width:auto; object-fit:contain;">
                            <span style="font-size:11px; color:#64748B; font-weight:700;">{{ $envelope->envelope_number }}</span>
                        </div>
                        {!! $envelope->rendered_html !!}
                    </div>
                </div>
            @elseif($envelope->sourceDocument)
                <div id="pdfPagesHost" style="display:flex; flex-direction:column; gap:1.25rem;">
                    <div class="doc-page" data-page="1" id="fallbackPage1">
                        <div class="doc-html-inner">
                            <h3 style="color:#03234B; margin-top:0;">{{ $envelope->sourceDocument->title }}</h3>
                            <p style="font-size:13px; color:#64748B;">Loading PDF pages ({{ $envelope->sourceDocument->original_name }})...</p>
                        </div>
                    </div>
                </div>
            @else
                <div class="doc-page" data-page="1">
                    <div class="doc-html-inner">
                        <h2 style="color:#03234B;">{{ $envelope->title }}</h2>
                        <p>Click anywhere on this document to place Signature, Initials, Date, Text, or Checkbox fields.</p>
                    </div>
                </div>
            @endif
        </main>

        <!-- RIGHT PANEL: FIELD PROPERTIES & OUTGOING EMAIL INSPECTOR -->
        <aside class="studio-inspector">
            <div class="insp-tabs">
                <button type="button" class="insp-tab is-active" id="tabFieldBtn">Properties</button>
                <button type="button" class="insp-tab" id="tabEmailBtn">Email</button>
                <button type="button" class="insp-tab" id="tabBrandBtn">Brand Logo</button>
            </div>

            <div id="panelField">
                <div id="noFieldSelected" style="padding:1.5rem 0.5rem; text-align:center; font-size:0.78rem; color:#64748B;">
                    Click any placed field on the document to resize, edit text, reassign signer, or adjust font size.
                </div>

                <div id="fieldEditor" style="display:none;">
                    <div class="field-group">
                        <label>Assigned Signer</label>
                        <select id="propRecipient" class="inp"></select>
                    </div>

                    <div class="field-group">
                        <label>Field Type</label>
                        <select id="propType" class="inp">
                            <option value="signature">Signature</option>
                            <option value="initials">Initials</option>
                            <option value="date">Date Signed</option>
                            <option value="text">Text / Edit</option>
                            <option value="checkbox">Checkbox</option>
                            <option value="logo">Brand Logo</option>
                        </select>
                    </div>

                    <div class="field-group">
                        <label>Field Label</label>
                        <input type="text" id="propLabel" class="inp" placeholder="e.g. Vehicle Make or Signature">
                    </div>

                    <div class="field-group" id="propLogoWrap" style="display:none;">
                        <label>Select Brand Logo (From Library)</label>
                        <select id="propLogoSelect" class="inp"></select>
                    </div>

                    <div class="field-group" id="propValueWrap">
                        <label>Text Value / Pre-Fill Content</label>
                        <select id="insertClauseSelect" class="inp" style="margin-bottom:0.35rem; font-size:0.72rem;">
                            <option value="">-- Insert Saved Clause (Clause Manager) --</option>
                            @foreach($clauses as $cl)
                                <option value="{{ $cl->body }}">[{{ strtoupper($cl->category) }}] {{ $cl->title }}</option>
                            @endforeach
                        </select>
                        <textarea id="propValue" rows="3" class="inp" placeholder="Type text to appear on document (supports &#123;&#123;property_address&#125;&#125;, etc.)..."></textarea>
                    </div>

                    <div class="grid-2">
                        <div class="field-group">
                            <label>Width (%)</label>
                            <input type="number" step="0.5" min="2" max="90" id="propWidth" class="inp">
                        </div>
                        <div class="field-group">
                            <label>Height (%)</label>
                            <input type="number" step="0.5" min="1.5" max="40" id="propHeight" class="inp">
                        </div>
                    </div>

                    <div class="grid-2">
                        <div class="field-group">
                            <label>Font Size (px)</label>
                            <input type="number" min="7" max="28" id="propFontSize" class="inp">
                        </div>
                        <div class="field-group" style="justify-content:center; padding-top:1rem;">
                            <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; text-transform:none;">
                                <input type="checkbox" id="propRequired"> Required Field
                            </label>
                        </div>
                    </div>

                    <div class="field-group">
                        <label style="display:flex; align-items:center; gap:0.4rem; cursor:pointer; text-transform:none;">
                            <input type="checkbox" id="propPrefilled"> Lock / Show as Pre-filled Text
                        </label>
                    </div>

                    <div style="display:flex; gap:0.35rem; margin-top:0.5rem; flex-wrap:wrap;">
                        <button type="button" id="copyFieldBtn" class="btn btn-light btn-sm" style="flex:1;">Copy (Ctrl+C)</button>
                        <button type="button" id="duplicateFieldBtn" class="btn btn-light btn-sm" style="flex:1;">Duplicate</button>
                        <button type="button" id="deleteFieldBtn" class="btn btn-danger btn-sm" style="width:100%; justify-content:center;">Delete Field</button>
                    </div>
                </div>

                <div id="multiFieldEditor" style="display:none;">
                    <div style="background:#F0F9FF; border:1px solid #BAE6FD; border-radius:0.65rem; padding:0.75rem; margin-bottom:0.85rem;">
                        <div style="font-size:0.85rem; font-weight:800; color:#03234B;" id="multiSelHeading">0 Fields Selected</div>
                        <div style="font-size:0.72rem; color:#475569; margin-top:0.2rem;" id="multiSelBreakdown"></div>
                    </div>

                    <div class="field-group">
                        <label>Bulk Reassign Signer</label>
                        <div style="display:flex; gap:0.35rem;">
                            <select id="bulkRecipientSelect" class="inp"></select>
                            <button type="button" id="bulkApplyRecipientBtn" class="btn btn-light btn-sm">Apply</button>
                        </div>
                    </div>

                    <div class="field-group">
                        <label>Bulk Font Size (px)</label>
                        <div style="display:flex; gap:0.35rem;">
                            <input type="number" min="7" max="28" value="11" id="bulkFontSizeInput" class="inp">
                            <button type="button" id="bulkApplyFontBtn" class="btn btn-light btn-sm">Apply</button>
                        </div>
                    </div>

                    <div class="grid-2" style="margin-top:0.75rem;">
                        <button type="button" id="multiCopyBtn" class="btn btn-primary btn-sm" style="justify-content:center;">Copy Group</button>
                        <button type="button" id="multiPasteBtn" class="btn btn-light btn-sm" style="justify-content:center;">Paste Copy</button>
                        <button type="button" id="multiDuplicateBtn" class="btn btn-light btn-sm" style="justify-content:center;">Duplicate Group</button>
                        <button type="button" id="multiDeleteBtn" class="btn btn-danger btn-sm" style="justify-content:center;">Delete All</button>
                    </div>
                </div>
            </div>

            <div id="panelEmail" style="display:none;">
                <div class="field-group">
                    <label>Outgoing Email Subject</label>
                    <input type="text" id="emailSubjectInput" class="inp"
                           value="{{ $envelope->email_subject ?? ('Signature Requested: ' . $envelope->title . ' (' . $envelope->envelope_number . ')') }}"
                           placeholder="Signature Requested: ...">
                </div>
                <div class="field-group">
                    <label>Email Body Message</label>
                    <textarea id="emailMessageInput" rows="7" class="inp"
                              placeholder="Please review and sign the attached document at your earliest convenience.">{{ $envelope->email_message ?? "Please review and sign {$envelope->title} electronically using the secure link below." }}</textarea>
                </div>
                <button type="button" id="saveEmailBtn" class="btn btn-primary btn-sm" style="width:100%; justify-content:center;">
                    Save Email Message
                </button>
            </div>

            <div id="panelBrand" style="display:none;">
                <div class="field-group">
                    <label style="display:flex; align-items:center; gap:0.45rem; text-transform:none; cursor:pointer;">
                        <input type="checkbox" id="showHeaderLogoInput" @checked((bool) ($envelope->metadata['show_header_logo'] ?? false))>
                        Show Brand Logo Letterhead on Document Header
                    </label>
                </div>

                <div class="field-group">
                    <label>Letterhead &amp; Stamp Default Logo</label>
                    <select id="headerLogoSelect" class="inp"></select>
                </div>

                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:0.65rem; padding:0.75rem; text-align:center; margin-bottom:0.85rem;">
                    <img id="studioBrandPreviewImg" src="{{ $activeBrandLogo['url'] ?? '' }}" alt="Active Brand Logo" style="max-height:68px; width:auto; margin:0 auto; object-fit:contain; display:block;">
                </div>

                <button type="button" id="dropLogoCenterBtn" class="btn btn-primary btn-sm" style="width:100%; justify-content:center; margin-bottom:0.9rem;">
                    + Add Selected Logo to Page 1
                </button>

                <div style="border-top:1px solid #E2E8F0; padding-top:0.85rem; margin-top:0.5rem;">
                    <div style="font-size:0.72rem; font-weight:800; text-transform:uppercase; color:#03234B; margin-bottom:0.5rem;">
                        Upload New Logo to Library
                    </div>
                    <div class="field-group">
                        <label>Logo Name *</label>
                        <input type="text" id="studioNewLogoName" class="inp" placeholder="e.g. Co-Broker Crest">
                    </div>
                    <div class="field-group">
                        <label>Logo Image (PNG/JPG/SVG/WebP)</label>
                        <input type="file" id="studioNewLogoFile" class="inp" accept=".png,.jpg,.jpeg,.svg,.webp">
                    </div>
                    <button type="button" id="studioUploadLogoBtn" class="btn btn-light btn-sm" style="width:100%; justify-content:center;">
                        Upload &amp; Add to Studio
                    </button>
                </div>
            </div>
        </aside>
    </div>

    <!-- RIGHT-CLICK CONTEXT MENU -->
    <div id="studioContextMenu" class="studio-context-menu">
        <button type="button" class="studio-ctx-item" id="ctxCopyBtn"><span>Copy Selected</span><span class="ctx-kbd">Ctrl+C</span></button>
        <button type="button" class="studio-ctx-item" id="ctxPasteHereBtn"><span>Paste Here (Cursor Spot)</span><span class="ctx-kbd"></span></button>
        <button type="button" class="studio-ctx-item" id="ctxPasteExactBtn"><span>Paste Exact Copied Spot</span><span class="ctx-kbd">Same X/Y</span></button>
        <button type="button" class="studio-ctx-item" id="ctxSelectAllBtn"><span>Select All on Page</span><span class="ctx-kbd">Ctrl+A</span></button>
        <button type="button" class="studio-ctx-item is-danger" id="ctxDeleteBtn"><span>Delete Selected</span><span class="ctx-kbd">Del</span></button>
    </div>

    <!-- MANAGE SIGNERS & ORDER MODAL -->
    <div class="modal-backdrop" id="signersModal">
        <div class="modal-card">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">
                <div>
                    <h3 style="margin:0; font-size:1.05rem; color:#03234B;">Edit Signers, Roles &amp; Signing Order</h3>
                    <p style="margin:0.2rem 0 0; font-size:0.75rem; color:#64748B;">Change who signs 1st, 2nd, 3rd or add new signers directly.</p>
                </div>
                <button type="button" id="closeSignersModalBtn" class="btn btn-light btn-sm">&times;</button>
            </div>

            <div style="margin-bottom:0.85rem; display:flex; gap:0.5rem; align-items:center;">
                <select id="quickAddContactSelect" class="inp" style="max-width:340px;">
                    <option value="">-- Quick-Add CRM Contact --</option>
                    @foreach($crmContacts as $c)
                        <option value="{{ $c->id }}" data-name="{{ $c->full_name }}" data-email="{{ $c->email }}" data-role="{{ ucfirst((string) $c->contact_type) }}">
                            {{ $c->full_name }} ({{ $c->email }})
                        </option>
                    @endforeach
                </select>
                <button type="button" id="addBlankSignerBtn" class="btn btn-light btn-sm">+ Add Custom Signer</button>
            </div>

            <div class="signer-row" style="font-size:0.68rem; font-weight:800; color:#64748B; text-transform:uppercase;">
                <div>Name</div>
                <div>Email</div>
                <div>Role / Group</div>
                <div>Order</div>
                <div></div>
            </div>
            <div id="signerEditorRows"></div>

            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1.15rem; padding-top:0.85rem; border-top:1px solid #E2E8F0;">
                <button type="button" id="cancelSignersBtn" class="btn btn-light btn-sm">Cancel</button>
                <button type="button" id="saveSignersBtn" class="btn btn-primary btn-sm">Save Signers &amp; Order</button>
            </div>
        </div>
    </div>

    <!-- SAVE AS REUSABLE LIBRARY TEMPLATE MODAL -->
    <div class="modal-backdrop" id="saveTemplateModal">
        <div class="modal-card" style="max-width:480px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:1rem;">
                <div>
                    <h3 style="margin:0; font-size:1.02rem; color:#03234B;">Save as Reusable Library Template</h3>
                    <p style="margin:0.2rem 0 0; font-size:0.74rem; color:#64748B;">Saves this PDF, signer roles, and all placed fields to your Forms &amp; PDF Library.</p>
                </div>
                <button type="button" id="closeSaveTemplateBtn" class="btn btn-light btn-sm">&times;</button>
            </div>
            <div class="field-group">
                <label>Template Name</label>
                <input type="text" id="tplNameInput" class="inp" value="{{ $envelope->title }} Template">
            </div>
            <div class="field-group">
                <label>Category</label>
                <select id="tplCategorySelect" class="inp">
                    <option value="leasing">Leasing &amp; Tenancy Forms</option>
                    <option value="management">Property Management Agreements</option>
                    <option value="sales">Purchase &amp; Sale Forms</option>
                    <option value="compliance">Brokerage Disclosures &amp; Addenda</option>
                </select>
            </div>
            <div class="field-group">
                <label>Description</label>
                <textarea id="tplDescInput" rows="2" class="inp" placeholder="e.g. Pre-tagged Oregon Rental Agreement with Tenant &amp; Landlord fields"></textarea>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:1rem;">
                <button type="button" id="cancelSaveTemplateBtn" class="btn btn-light btn-sm">Cancel</button>
                <button type="button" id="confirmSaveTemplateBtn" class="btn btn-primary btn-sm">Save to Library</button>
            </div>
        </div>
    </div>

    @if(!$envelope->rendered_html && $envelope->sourceDocument)
        <script src="{{ asset('vendor/pdfjs/pdf.min.js') }}"></script>
    @endif

    <script>
    document.addEventListener('DOMContentLoaded', async () => {
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        const saveFieldsUrl = @json(route('crm.esign-studio.fields.save', $envelope));
        const saveRecipientsUrl = @json(route('crm.esign-studio.recipients.save', $envelope));
        const saveTemplateUrl = @json(route('crm.esign-studio.save-template', $envelope));
        const uploadLogoUrl = @json(route('crm.esign-studio.upload-logo', $envelope));
        const signBaseUrl = @json(url('/esign/sign'));

        let recipients = @json($envelope->recipients->values());
        let fields = @json($envelope->fields->values());
        let brandLogos = @json($brandLogos);
        let activeRecipientId = recipients[0]?.id ?? null;
        let activeTool = 'signature';
        let selectedIndices = [];
        let clipboardFields = [];
        let activePageNumber = 1;
        let justFinishedMarquee = false;
        let ctxTarget = { pageNumber: 1, xPct: 12, yPct: 12 };

        const saveStatus = document.getElementById('saveStatus');
        const recipientsListEl = document.getElementById('recipientsList');
        const signingModeSelect = document.getElementById('signingModeSelect');
        const emailSubjectInput = document.getElementById('emailSubjectInput');
        const emailMessageInput = document.getElementById('emailMessageInput');

        const getRecipient = (id) => recipients.find(r => Number(r.id) === Number(id)) || recipients[0];
        const shortSignerLabel = (rec) => {
            if (!rec) return 'Signer';
            const parts = (rec.name || 'Signer').trim().split(/\s+/);
            const short = parts.length > 1 ? `${parts[0]} ${parts[1][0]}.` : parts[0];
            return `#${rec.signing_order} ${short}`;
        };

        const ordinal = (n) => {
            const s = ['th', 'st', 'nd', 'rd'];
            const v = n % 100;
            return n + (s[(v - 20) % 10] || s[v] || s[0]);
        };

        const showToast = (msg) => {
            saveStatus.textContent = msg;
            setTimeout(() => { if (saveStatus.textContent === msg) saveStatus.textContent = ''; }, 2600);
        };

        const tabFieldBtn = document.getElementById('tabFieldBtn');
        const tabEmailBtn = document.getElementById('tabEmailBtn');
        const tabBrandBtn = document.getElementById('tabBrandBtn');
        const panelField = document.getElementById('panelField');
        const panelEmail = document.getElementById('panelEmail');
        const panelBrand = document.getElementById('panelBrand');
        const showHeaderLogoInput = document.getElementById('showHeaderLogoInput');
        const headerLogoSelect = document.getElementById('headerLogoSelect');
        const propLogoSelect = document.getElementById('propLogoSelect');
        const studioBrandPreviewImg = document.getElementById('studioBrandPreviewImg');
        const docLetterheadBar = document.getElementById('docLetterheadBar');
        const docLetterheadImg = document.getElementById('docLetterheadImg');

        const populateBrandLogoSelects = () => {
            const currentHeaderId = headerLogoSelect.value || @json($envelope->metadata['header_logo_id'] ?? ($activeBrandLogo['id'] ?? ''));
            const options = brandLogos.map(l => `<option value="${l.url}" data-id="${l.id}">${l.name}</option>`).join('');
            propLogoSelect.innerHTML = options;
            headerLogoSelect.innerHTML = brandLogos.map(l => `<option value="${l.id}" data-url="${l.url}" ${l.id === currentHeaderId ? 'selected' : ''}>${l.name}</option>`).join('');
            const chosen = brandLogos.find(l => l.id === headerLogoSelect.value) || brandLogos[0];
            if (chosen) {
                studioBrandPreviewImg.src = chosen.url;
                if (docLetterheadImg) docLetterheadImg.src = chosen.url;
            }
        };

        const showInspectorTab = (tab) => {
            tabFieldBtn.classList.toggle('is-active', tab === 'field');
            tabEmailBtn.classList.toggle('is-active', tab === 'email');
            tabBrandBtn.classList.toggle('is-active', tab === 'brand');
            panelField.style.display = tab === 'field' ? 'block' : 'none';
            panelEmail.style.display = tab === 'email' ? 'block' : 'none';
            panelBrand.style.display = tab === 'brand' ? 'block' : 'none';
        };
        tabFieldBtn.addEventListener('click', () => showInspectorTab('field'));
        tabEmailBtn.addEventListener('click', () => showInspectorTab('email'));
        tabBrandBtn.addEventListener('click', () => showInspectorTab('brand'));

        const syncLetterheadPreview = () => {
            const chosen = brandLogos.find(l => l.id === headerLogoSelect.value) || brandLogos[0];
            if (chosen) {
                studioBrandPreviewImg.src = chosen.url;
                if (docLetterheadImg) docLetterheadImg.src = chosen.url;
            }
            if (docLetterheadBar) {
                docLetterheadBar.style.display = showHeaderLogoInput.checked ? 'flex' : 'none';
            }
        };
        showHeaderLogoInput.addEventListener('change', syncLetterheadPreview);
        headerLogoSelect.addEventListener('change', syncLetterheadPreview);

        const persistRecipientsOrder = async () => {
            const res = await fetch(saveRecipientsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    signing_mode: signingModeSelect.value,
                    email_subject: emailSubjectInput.value,
                    email_message: emailMessageInput.value,
                    recipients,
                }),
            });
            if (res.ok) {
                const json = await res.json();
                recipients = json.recipients;
                renderRecipientsSidebar();
                updateAllPlacedFieldLabels();
                showToast('Signing order saved!');
            }
        };

        const renderRecipientsSidebar = () => {
            recipients.sort((a, b) => Number(a.signing_order) - Number(b.signing_order));
            recipientsListEl.innerHTML = '';
            const maxOrder = Math.max(recipients.length, 4);

            recipients.forEach(rec => {
                const card = document.createElement('div');
                card.className = 'recipient-card' + (Number(rec.id) === Number(activeRecipientId) ? ' is-selected' : '');

                const optionsHtml = Array.from({ length: maxOrder }, (_, i) => i + 1)
                    .map(n => `<option value="${n}" ${Number(rec.signing_order) === n ? 'selected' : ''}>${ordinal(n)} to Sign</option>`)
                    .join('');

                const signUrl = `${signBaseUrl}/${rec.signing_token}`;

                card.innerHTML = `
                    <div class="recipient-card-top">
                        <span class="rec-dot" style="background:${rec.color};"></span>
                        <div style="min-width:0; flex:1;">
                            <div class="rec-name">${rec.name}</div>
                            <div class="rec-role">${rec.role_label} &bull; ${rec.email}</div>
                        </div>
                    </div>
                    <div class="recipient-card-bar">
                        <select class="order-select" title="Change signing order">${optionsHtml}</select>
                        <div style="display:flex; gap:0.3rem;">
                            <button type="button" class="copy-link-btn" data-url="${signUrl}">Copy Link</button>
                            <a href="${signUrl}" target="_blank" class="copy-link-btn">Open</a>
                        </div>
                    </div>
                `;

                card.addEventListener('click', (ev) => {
                    if (ev.target.closest('.order-select') || ev.target.closest('.copy-link-btn')) return;
                    activeRecipientId = Number(rec.id);
                    renderRecipientsSidebar();
                });

                card.querySelector('.order-select').addEventListener('change', async (ev) => {
                    ev.stopPropagation();
                    rec.signing_order = Number(ev.target.value);
                    await persistRecipientsOrder();
                });

                card.querySelector('button.copy-link-btn').addEventListener('click', async (ev) => {
                    ev.stopPropagation();
                    const url = ev.currentTarget.dataset.url;
                    try {
                        await navigator.clipboard.writeText(url);
                        ev.currentTarget.textContent = 'Copied!';
                        setTimeout(() => { ev.currentTarget.textContent = 'Copy Link'; }, 1800);
                    } catch {
                        window.prompt('Copy signing link:', url);
                    }
                });

                recipientsListEl.appendChild(card);
            });

            const propRec = document.getElementById('propRecipient');
            const recOpts = recipients.map(r => `<option value="${r.id}">#${r.signing_order} ${r.name} (${r.role_label})</option>`).join('');
            propRec.innerHTML = recOpts;
            const bulkRec = document.getElementById('bulkRecipientSelect');
            if (bulkRec) bulkRec.innerHTML = recOpts;
        };

        const populatePastePages = () => {
            const pages = Array.from(document.querySelectorAll('.doc-page')).map(el => Number(el.dataset.page || 1));
            const uniquePages = [...new Set(pages.length ? pages : [1])].sort((a, b) => a - b);
            const sel = document.getElementById('pasteTargetPageSelect');
            if (!sel) return;
            const prev = sel.value;
            let opts = `<option value="active">Paste: Active Page (P${activePageNumber})</option>`;
            uniquePages.forEach(p => {
                opts += `<option value="page:${p}">Paste to Page ${p} (Same X/Y)</option>`;
            });
            if (uniquePages.length > 1) {
                opts += `<option value="all">Paste to All Pages (Same X/Y)</option>`;
            }
            sel.innerHTML = opts;
            if (Array.from(sel.options).some(o => o.value === prev)) {
                sel.value = prev;
            }
        };

        document.querySelectorAll('.tool-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelectorAll('.tool-btn').forEach(b => b.classList.remove('is-active'));
                btn.classList.add('is-active');
                activeTool = btn.dataset.tool;
                document.querySelectorAll('.doc-page').forEach(p => {
                    p.classList.toggle('is-select-mode', activeTool === 'select');
                });
            });
        });

        @if(!$envelope->rendered_html && $envelope->sourceDocument)
        if (window.pdfjsLib) {
            try {
                pdfjsLib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/pdfjs/pdf.worker.min.js'));
                const pdf = await pdfjsLib.getDocument(@json(route('crm.esign-studio.pdf', $envelope))).promise;
                const host = document.getElementById('pdfPagesHost');
                host.innerHTML = '';
                for (let p = 1; p <= pdf.numPages; p++) {
                    const page = await pdf.getPage(p);
                    const viewport = page.getViewport({ scale: 1.32 });
                    const wrap = document.createElement('div');
                    wrap.className = 'doc-page' + (activeTool === 'select' ? ' is-select-mode' : '');
                    wrap.dataset.page = String(p);
                    wrap.style.width = viewport.width + 'px';
                    wrap.style.minHeight = viewport.height + 'px';
                    const canvas = document.createElement('canvas');
                    canvas.width = viewport.width;
                    canvas.height = viewport.height;
                    wrap.appendChild(canvas);
                    host.appendChild(wrap);
                    await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
                }
                populatePastePages();
            } catch (e) {
                console.warn('PDF.js fallback active:', e);
            }
        }
        @endif

        const getSingleSelectedIdx = () => selectedIndices.length === 1 ? selectedIndices[0] : null;
        const getSingleSelectedField = () => {
            const idx = getSingleSelectedIdx();
            return idx !== null ? (fields[idx] ?? null) : null;
        };

        const highlightSelectedOnly = () => {
            const selSet = new Set(selectedIndices);
            document.querySelectorAll('.placed-field').forEach(el => {
                const idx = Number(el.dataset.fieldIdx);
                el.classList.toggle('is-selected', selSet.has(idx));
            });
        };

        const syncInspectorFromSelected = () => {
            selectedIndices = selectedIndices.filter(i => i >= 0 && i < fields.length);

            const noSel = document.getElementById('noFieldSelected');
            const editor = document.getElementById('fieldEditor');
            const multiEditor = document.getElementById('multiFieldEditor');

            document.getElementById('selectionCountBadge').textContent = `${selectedIndices.length} Selected`;
            document.getElementById('tbClearSelBtn').style.display = selectedIndices.length > 0 ? 'inline-flex' : 'none';
            document.getElementById('tbCopyBtn').disabled = selectedIndices.length === 0;
            document.getElementById('tbDeleteSelBtn').disabled = selectedIndices.length === 0;
            document.getElementById('tbPasteBtn').disabled = clipboardFields.length === 0;
            document.getElementById('tbPasteExactBtn').disabled = clipboardFields.length === 0;

            const multiPasteBtn = document.getElementById('multiPasteBtn');
            if (multiPasteBtn) multiPasteBtn.disabled = clipboardFields.length === 0;

            if (selectedIndices.length === 0) {
                noSel.style.display = 'block';
                editor.style.display = 'none';
                multiEditor.style.display = 'none';
                return;
            }

            if (selectedIndices.length > 1) {
                noSel.style.display = 'none';
                editor.style.display = 'none';
                multiEditor.style.display = 'block';

                const counts = {};
                selectedIndices.forEach(i => {
                    const t = fields[i]?.field_type || 'field';
                    counts[t] = (counts[t] || 0) + 1;
                });
                document.getElementById('multiSelHeading').textContent = `${selectedIndices.length} Fields Selected`;
                document.getElementById('multiSelBreakdown').textContent = Object.entries(counts)
                    .map(([t, c]) => `${c} ${t}`)
                    .join(', ');
                return;
            }

            const f = fields[selectedIndices[0]];
            noSel.style.display = 'none';
            multiEditor.style.display = 'none';
            editor.style.display = 'block';

            document.getElementById('propRecipient').value = String(f.recipient_id);
            document.getElementById('propType').value = f.field_type;
            document.getElementById('propLabel').value = f.label || '';
            document.getElementById('propValue').value = f.value || '';
            document.getElementById('propWidth').value = f.width_percent;
            document.getElementById('propHeight').value = f.height_percent;
            document.getElementById('propFontSize').value = f.font_size || 11;
            document.getElementById('propRequired').checked = f.is_required !== false;
            document.getElementById('propPrefilled').checked = Boolean(f.is_prefilled);
            document.getElementById('propValueWrap').style.display = (f.field_type === 'text' || f.field_type === 'checkbox') ? 'flex' : 'none';
            const logoWrap = document.getElementById('propLogoWrap');
            if (logoWrap) {
                logoWrap.style.display = f.field_type === 'logo' ? 'flex' : 'none';
                if (f.field_type === 'logo' && f.value) {
                    propLogoSelect.value = f.value;
                }
            }
        };

        const formatBoxDisplayText = (f) => {
            const rec = getRecipient(f.recipient_id);
            if (f.field_type === 'checkbox') {
                return (f.value === 'checked' ? '☑' : '☐');
            }
            if (f.field_type === 'text' && f.value) {
                return f.value;
            }
            return `${f.field_type.toUpperCase()} (${shortSignerLabel(rec)})`;
        };

        const updateAllPlacedFieldLabels = () => {
            document.querySelectorAll('.placed-field').forEach(el => {
                const idx = Number(el.dataset.fieldIdx);
                const f = fields[idx];
                if (!f) return;
                const rec = getRecipient(f.recipient_id);
                const color = rec?.color || '#00AEEF';
                el.style.borderColor = f.field_type === 'logo' ? '#00AEEF' : color;
                el.style.background = (f.field_type === 'logo' || (f.is_prefilled && f.field_type === 'text')) ? 'rgba(255,255,255,0.95)' : color + '20';
                el.style.fontSize = (f.font_size || 11) + 'px';
                const imgEl = el.querySelector('.placed-logo-img');
                if (imgEl && f.field_type === 'logo') {
                    imgEl.src = f.value || (brandLogos[0]?.url ?? '');
                }
                const textSpan = el.querySelector('.placed-field-text');
                if (textSpan) textSpan.textContent = formatBoxDisplayText(f);
            });
        };

        const renderPlacedFields = () => {
            document.querySelectorAll('.placed-field').forEach(el => el.remove());

            const selSet = new Set(selectedIndices);

            fields.forEach((f, idx) => {
                const pageEl = document.querySelector(`.doc-page[data-page="${f.page_number}"]`) || document.querySelector('.doc-page');
                if (!pageEl) return;

                const rec = getRecipient(f.recipient_id);
                const color = rec?.color || '#00AEEF';
                const box = document.createElement('div');
                box.className = 'placed-field' + (selSet.has(idx) ? ' is-selected' : '');
                box.dataset.fieldIdx = String(idx);
                box.style.left = f.x_percent + '%';
                box.style.top = f.y_percent + '%';
                box.style.width = f.width_percent + '%';
                box.style.height = f.height_percent + '%';
                box.style.borderColor = f.field_type === 'logo' ? '#00AEEF' : color;
                box.style.background = (f.field_type === 'logo' || (f.is_prefilled && f.field_type === 'text')) ? 'rgba(255,255,255,0.95)' : color + '20';
                box.style.fontSize = (f.font_size || 11) + 'px';

                if (f.field_type === 'logo') {
                    box.style.justifyContent = 'center';
                    box.style.padding = '2px';
                    const logoImg = document.createElement('img');
                    logoImg.className = 'placed-logo-img';
                    logoImg.src = f.value || (brandLogos[0]?.url ?? '');
                    logoImg.alt = f.label || 'Brand Logo';
                    logoImg.style.maxWidth = '100%';
                    logoImg.style.maxHeight = '100%';
                    logoImg.style.objectFit = 'contain';
                    logoImg.style.pointerEvents = 'none';
                    box.appendChild(logoImg);
                } else {
                    const textSpan = document.createElement('span');
                    textSpan.className = 'placed-field-text';
                    textSpan.textContent = formatBoxDisplayText(f);
                    if (f.field_type === 'checkbox') {
                        box.style.justifyContent = 'center';
                        box.style.padding = '0';
                    }
                    box.appendChild(textSpan);
                }

                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'placed-field-del';
                delBtn.innerHTML = '&times;';
                delBtn.addEventListener('click', (ev) => {
                    ev.stopPropagation();
                    fields.splice(idx, 1);
                    selectedIndices = [];
                    renderPlacedFields();
                    syncInspectorFromSelected();
                });
                box.appendChild(delBtn);

                const resizeHandle = document.createElement('div');
                resizeHandle.className = 'placed-field-resize';
                resizeHandle.title = 'Drag to resize';
                resizeHandle.addEventListener('mousedown', (ev) => {
                    ev.stopPropagation();
                    ev.preventDefault();
                    selectedIndices = [idx];
                    highlightSelectedOnly();

                    const pageRect = pageEl.getBoundingClientRect();
                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    const origW = Number(f.width_percent);
                    const origH = Number(f.height_percent);
                    let rafId = null;

                    const onResize = (mv) => {
                        const dwPct = ((mv.clientX - startX) / pageRect.width) * 100;
                        const dhPct = ((mv.clientY - startY) / pageRect.height) * 100;
                        f.width_percent = Math.max(2, Math.min(90, +(origW + dwPct).toFixed(2)));
                        f.height_percent = Math.max(1.5, Math.min(40, +(origH + dhPct).toFixed(2)));
                        if (!rafId) {
                            rafId = requestAnimationFrame(() => {
                                box.style.width = f.width_percent + '%';
                                box.style.height = f.height_percent + '%';
                                rafId = null;
                            });
                        }
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onResize);
                        window.removeEventListener('mouseup', onUp);
                        syncInspectorFromSelected();
                    };
                    window.addEventListener('mousemove', onResize);
                    window.addEventListener('mouseup', onUp);
                });
                box.appendChild(resizeHandle);

                // 60fps Single or Multi-Field Group Drag + Shift/Ctrl Multi-Select!
                box.addEventListener('mousedown', (ev) => {
                    if (ev.target === delBtn || ev.target === resizeHandle || ev.button === 2) return;
                    ev.stopPropagation();
                    ev.preventDefault();
                    activePageNumber = Number(pageEl.dataset.page || 1);

                    if (ev.shiftKey || ev.ctrlKey || ev.metaKey) {
                        if (selectedIndices.includes(idx)) {
                            selectedIndices = selectedIndices.filter(i => i !== idx);
                        } else {
                            selectedIndices = [...selectedIndices, idx];
                        }
                        showInspectorTab('field');
                        highlightSelectedOnly();
                        syncInspectorFromSelected();
                        return;
                    }

                    if (!selectedIndices.includes(idx)) {
                        selectedIndices = [idx];
                    }
                    showInspectorTab('field');
                    highlightSelectedOnly();
                    syncInspectorFromSelected();

                    const pageRect = pageEl.getBoundingClientRect();
                    const startX = ev.clientX;
                    const startY = ev.clientY;
                    const dragItems = selectedIndices
                        .map(i => ({
                            i,
                            f: fields[i],
                            el: document.querySelector(`.placed-field[data-field-idx="${i}"]`),
                            origX: Number(fields[i]?.x_percent ?? 0),
                            origY: Number(fields[i]?.y_percent ?? 0),
                        }))
                        .filter(d => d.f && d.el && Number(d.f.page_number) === Number(pageEl.dataset.page || 1));

                    let rafId = null;

                    const onMove = (mv) => {
                        const dxPct = ((mv.clientX - startX) / pageRect.width) * 100;
                        const dyPct = ((mv.clientY - startY) / pageRect.height) * 100;
                        dragItems.forEach(item => {
                            item.f.x_percent = Math.max(0, Math.min(97, +(item.origX + dxPct).toFixed(2)));
                            item.f.y_percent = Math.max(0, Math.min(97, +(item.origY + dyPct).toFixed(2)));
                        });
                        if (!rafId) {
                            rafId = requestAnimationFrame(() => {
                                dragItems.forEach(item => {
                                    item.el.style.left = item.f.x_percent + '%';
                                    item.el.style.top = item.f.y_percent + '%';
                                });
                                rafId = null;
                            });
                        }
                    };
                    const onUp = () => {
                        window.removeEventListener('mousemove', onMove);
                        window.removeEventListener('mouseup', onUp);
                    };
                    window.addEventListener('mousemove', onMove);
                    window.addEventListener('mouseup', onUp);
                });

                box.addEventListener('dblclick', (ev) => {
                    ev.stopPropagation();
                    selectedIndices = [idx];
                    highlightSelectedOnly();
                    if (f.field_type === 'checkbox') {
                        f.value = f.value === 'checked' ? '' : 'checked';
                        f.is_prefilled = true;
                        updateAllPlacedFieldLabels();
                        syncInspectorFromSelected();
                    } else if (f.field_type === 'text') {
                        showInspectorTab('field');
                        syncInspectorFromSelected();
                        document.getElementById('propValue').focus();
                    }
                });

                pageEl.appendChild(box);
            });
        };

        const copySelectedFields = () => {
            if (!selectedIndices.length) return;
            clipboardFields = selectedIndices
                .map(i => fields[i])
                .filter(Boolean)
                .map(f => ({ ...f }));
            syncInspectorFromSelected();
            showToast(`Copied ${clipboardFields.length} field${clipboardFields.length > 1 ? 's' : ''}!`);
        };

        const pasteClipboardFields = (mode = 'smart', anchor = null) => {
            if (!clipboardFields.length) return;
            const pasteChoice = document.getElementById('pasteTargetPageSelect')?.value || 'active';
            let targetPages = [activePageNumber];
            if (!anchor && pasteChoice.startsWith('page:')) {
                targetPages = [Number(pasteChoice.split(':')[1] || activePageNumber)];
            } else if (!anchor && pasteChoice === 'all') {
                targetPages = Array.from(document.querySelectorAll('.doc-page')).map(el => Number(el.dataset.page || 1));
                if (!targetPages.length) targetPages = [1];
            }

            const minX = Math.min(...clipboardFields.map(c => Number(c.x_percent)));
            const minY = Math.min(...clipboardFields.map(c => Number(c.y_percent)));
            const newlySelected = [];

            targetPages.forEach(targetPage => {
                clipboardFields.forEach(src => {
                    const clone = { ...src };
                    delete clone.id;
                    const samePage = Number(src.page_number) === Number(targetPage);

                    let nx = Number(src.x_percent);
                    let ny = Number(src.y_percent);

                    if (mode === 'cursor' && anchor) {
                        nx = anchor.xPct + (Number(src.x_percent) - minX);
                        ny = anchor.yPct + (Number(src.y_percent) - minY);
                    } else if (mode === 'smart' && samePage) {
                        nx = Number(src.x_percent) + 2;
                        ny = Number(src.y_percent) + 2;
                    }
                    // For 'exact' OR smart across different pages: keep exact identical (x_percent, y_percent)!

                    clone.page_number = Number(targetPage);
                    clone.x_percent = Math.max(0, Math.min(96, +nx.toFixed(2)));
                    clone.y_percent = Math.max(0, Math.min(96, +ny.toFixed(2)));
                    fields.push(clone);
                    newlySelected.push(fields.length - 1);
                });
            });

            selectedIndices = newlySelected;
            showInspectorTab('field');
            renderPlacedFields();
            syncInspectorFromSelected();
            showToast(`Pasted ${newlySelected.length} field${newlySelected.length > 1 ? 's' : ''} (values preserved)!`);
        };

        const deleteSelectedFields = () => {
            if (!selectedIndices.length) return;
            const count = selectedIndices.length;
            const delSet = new Set(selectedIndices);
            fields = fields.filter((_, i) => !delSet.has(i));
            selectedIndices = [];
            renderPlacedFields();
            syncInspectorFromSelected();
            showToast(`Deleted ${count} field${count > 1 ? 's' : ''}`);
        };

        const selectAllFieldsOnPage = (pageNum = null) => {
            const p = pageNum ?? activePageNumber;
            selectedIndices = fields
                .map((f, i) => Number(f.page_number) === Number(p) ? i : -1)
                .filter(i => i >= 0);
            if (!selectedIndices.length && fields.length) {
                selectedIndices = fields.map((_, i) => i);
            }
            showInspectorTab('field');
            highlightSelectedOnly();
            syncInspectorFromSelected();
        };

        // Marquee Drag Selection when activeTool === 'select'
        const pagesContainerEl = document.getElementById('pagesContainer');
        pagesContainerEl.addEventListener('mousedown', (ev) => {
            if (ev.button !== 0 || activeTool !== 'select' || ev.target.closest('.placed-field') || ev.target.closest('#selectionToolbar')) return;
            const pageEl = ev.target.closest('.doc-page');
            if (!pageEl) return;

            ev.preventDefault();
            activePageNumber = Number(pageEl.dataset.page || 1);
            const pageRect = pageEl.getBoundingClientRect();
            const startX = ev.clientX - pageRect.left;
            const startY = ev.clientY - pageRect.top;

            const marquee = document.createElement('div');
            marquee.className = 'marquee-rect';
            marquee.style.left = startX + 'px';
            marquee.style.top = startY + 'px';
            marquee.style.width = '0px';
            marquee.style.height = '0px';
            pageEl.appendChild(marquee);

            let moved = false;

            const onMove = (mv) => {
                const curX = Math.max(0, Math.min(pageRect.width, mv.clientX - pageRect.left));
                const curY = Math.max(0, Math.min(pageRect.height, mv.clientY - pageRect.top));
                const left = Math.min(startX, curX);
                const top = Math.min(startY, curY);
                const w = Math.abs(curX - startX);
                const h = Math.abs(curY - startY);
                if (w > 4 || h > 4) moved = true;
                marquee.style.left = left + 'px';
                marquee.style.top = top + 'px';
                marquee.style.width = w + 'px';
                marquee.style.height = h + 'px';
            };

            const onUp = (upEv) => {
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                const mRect = marquee.getBoundingClientRect();
                marquee.remove();

                if (moved) {
                    justFinishedMarquee = true;
                    setTimeout(() => { justFinishedMarquee = false; }, 60);
                    const matched = [];
                    pageEl.querySelectorAll('.placed-field').forEach(box => {
                        const bRect = box.getBoundingClientRect();
                        const overlaps = !(bRect.right < mRect.left || bRect.left > mRect.right || bRect.bottom < mRect.top || bRect.top > mRect.bottom);
                        if (overlaps) matched.push(Number(box.dataset.fieldIdx));
                    });
                    if (upEv.shiftKey || upEv.ctrlKey || upEv.metaKey) {
                        selectedIndices = Array.from(new Set([...selectedIndices, ...matched]));
                    } else {
                        selectedIndices = matched;
                    }
                    showInspectorTab('field');
                    highlightSelectedOnly();
                    syncInspectorFromSelected();
                }
            };

            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        });

        pagesContainerEl.addEventListener('click', (ev) => {
            if (justFinishedMarquee || ev.target.closest('#selectionToolbar')) return;
            const pageEl = ev.target.closest('.doc-page');
            if (!pageEl || ev.target.closest('.placed-field')) return;

            activePageNumber = Number(pageEl.dataset.page || 1);
            populatePastePages();

            if (activeTool === 'select') {
                selectedIndices = [];
                highlightSelectedOnly();
                syncInspectorFromSelected();
                return;
            }

            if (!activeRecipientId) return;

            const rect = pageEl.getBoundingClientRect();
            const xPct = Math.max(0, Math.min(92, +(((ev.clientX - rect.left) / rect.width) * 100).toFixed(2)));
            const yPct = Math.max(0, Math.min(95, +(((ev.clientY - rect.top) / rect.height) * 100).toFixed(2)));

            const defaults = {
                signature: { w: 20, h: 4.8 },
                initials: { w: 8, h: 4.0 },
                date: { w: 14, h: 3.2 },
                text: { w: 18, h: 3.2 },
                checkbox: { w: 2.8, h: 2.4 },
                logo: { w: 18, h: 7.5 },
            }[activeTool] || { w: 18, h: 3.5 };

            const chosenHeaderLogo = brandLogos.find(l => l.id === headerLogoSelect.value) || brandLogos[0];
            const defaultVal = activeTool === 'checkbox'
                ? 'checked'
                : (activeTool === 'logo' ? (chosenHeaderLogo?.url || '') : '');

            fields.push({
                recipient_id: activeRecipientId,
                field_type: activeTool,
                label: activeTool === 'logo' ? (chosenHeaderLogo?.name || 'Brand Logo') : (activeTool.charAt(0).toUpperCase() + activeTool.slice(1)),
                value: defaultVal,
                is_required: activeTool === 'logo' ? false : true,
                is_prefilled: activeTool === 'logo' ? true : false,
                font_size: 11,
                page_number: activePageNumber,
                x_percent: xPct,
                y_percent: yPct,
                width_percent: defaults.w,
                height_percent: defaults.h,
            });
            selectedIndices = [fields.length - 1];
            showInspectorTab('field');
            renderPlacedFields();
            syncInspectorFromSelected();
        });

        const bindFieldProp = (elId, prop, transform = (v) => v, rebuild = false) => {
            document.getElementById(elId).addEventListener('input', (ev) => {
                const idx = getSingleSelectedIdx();
                const field = getSingleSelectedField();
                if (idx === null || !field) return;
                const val = ev.target.type === 'checkbox' ? ev.target.checked : transform(ev.target.value);
                field[prop] = val;
                if (rebuild) {
                    renderPlacedFields();
                } else {
                    const box = document.querySelector(`.placed-field[data-field-idx="${idx}"]`);
                    if (box) {
                        box.style.width = field.width_percent + '%';
                        box.style.height = field.height_percent + '%';
                    }
                    updateAllPlacedFieldLabels();
                }
                if (prop === 'field_type') {
                    syncInspectorFromSelected();
                }
            });
        };
        bindFieldProp('propRecipient', 'recipient_id', Number);
        bindFieldProp('propType', 'field_type', (v) => v, true);
        bindFieldProp('propLabel', 'label');
        bindFieldProp('propValue', 'value');
        bindFieldProp('propWidth', 'width_percent', Number);
        bindFieldProp('propHeight', 'height_percent', Number);
        bindFieldProp('propFontSize', 'font_size', Number);
        bindFieldProp('propRequired', 'is_required');
        bindFieldProp('propPrefilled', 'is_prefilled');

        propLogoSelect.addEventListener('change', (ev) => {
            const field = getSingleSelectedField();
            if (!field) return;
            field.value = ev.target.value;
            const opt = ev.target.selectedOptions[0];
            if (opt) {
                field.label = opt.textContent;
                document.getElementById('propLabel').value = opt.textContent;
            }
            updateAllPlacedFieldLabels();
        });

        document.getElementById('dropLogoCenterBtn').addEventListener('click', () => {
            if (!activeRecipientId) return;
            const chosen = brandLogos.find(l => l.id === headerLogoSelect.value) || brandLogos[0];
            fields.push({
                recipient_id: activeRecipientId,
                field_type: 'logo',
                label: chosen?.name || 'Brand Logo',
                value: chosen?.url || '',
                is_required: false,
                is_prefilled: true,
                font_size: 11,
                page_number: activePageNumber,
                x_percent: 6,
                y_percent: 4,
                width_percent: 18,
                height_percent: 7.5,
            });
            selectedIndices = [fields.length - 1];
            showInspectorTab('field');
            renderPlacedFields();
            syncInspectorFromSelected();
        });

        document.getElementById('studioUploadLogoBtn').addEventListener('click', async () => {
            const nameInp = document.getElementById('studioNewLogoName');
            const fileInp = document.getElementById('studioNewLogoFile');
            if (!nameInp.value.trim() || !fileInp.files?.[0]) {
                showToast('Enter logo name & pick an image');
                return;
            }
            const fd = new FormData();
            fd.append('name', nameInp.value.trim());
            fd.append('logo_file', fileInp.files[0]);

            saveStatus.textContent = 'Uploading logo...';
            const res = await fetch(uploadLogoUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                body: fd,
            });
            if (res.ok) {
                const json = await res.json();
                brandLogos = json.logos || brandLogos;
                populateBrandLogoSelects();
                headerLogoSelect.value = json.logo.id;
                syncLetterheadPreview();
                nameInp.value = '';
                fileInp.value = '';
                showToast('Logo added to Library!');
            } else {
                showToast('Upload failed (max 4MB image)');
            }
        });

        document.getElementById('copyFieldBtn').addEventListener('click', copySelectedFields);
        document.getElementById('duplicateFieldBtn').addEventListener('click', () => {
            copySelectedFields();
            pasteClipboardFields('smart');
        });
        document.getElementById('deleteFieldBtn').addEventListener('click', deleteSelectedFields);

        // Toolbar & Multi-Field Bulk Actions
        document.getElementById('tbSelectAllBtn').addEventListener('click', () => selectAllFieldsOnPage());
        document.getElementById('tbClearSelBtn').addEventListener('click', () => {
            selectedIndices = [];
            highlightSelectedOnly();
            syncInspectorFromSelected();
        });
        document.getElementById('tbCopyBtn').addEventListener('click', copySelectedFields);
        document.getElementById('tbPasteBtn').addEventListener('click', () => pasteClipboardFields('smart'));
        document.getElementById('tbPasteExactBtn').addEventListener('click', () => pasteClipboardFields('exact'));
        document.getElementById('tbDeleteSelBtn').addEventListener('click', deleteSelectedFields);

        document.getElementById('multiCopyBtn').addEventListener('click', copySelectedFields);
        document.getElementById('multiPasteBtn').addEventListener('click', () => pasteClipboardFields('smart'));
        document.getElementById('multiDuplicateBtn').addEventListener('click', () => {
            copySelectedFields();
            pasteClipboardFields('smart');
        });
        document.getElementById('multiDeleteBtn').addEventListener('click', deleteSelectedFields);

        document.getElementById('bulkApplyRecipientBtn').addEventListener('click', () => {
            const newRecId = Number(document.getElementById('bulkRecipientSelect').value);
            if (!newRecId) return;
            selectedIndices.forEach(i => {
                if (fields[i]) fields[i].recipient_id = newRecId;
            });
            updateAllPlacedFieldLabels();
            showToast(`Reassigned ${selectedIndices.length} field(s)`);
        });

        document.getElementById('bulkApplyFontBtn').addEventListener('click', () => {
            const sz = Math.max(7, Math.min(28, Number(document.getElementById('bulkFontSizeInput').value || 11)));
            selectedIndices.forEach(i => {
                if (fields[i]) fields[i].font_size = sz;
            });
            updateAllPlacedFieldLabels();
            showToast(`Updated font size to ${sz}px`);
        });

        // Right-Click Context Menu
        const ctxMenu = document.getElementById('studioContextMenu');
        const closeCtxMenu = () => { ctxMenu.style.display = 'none'; };
        document.addEventListener('click', (ev) => {
            if (!ev.target.closest('#studioContextMenu')) closeCtxMenu();
        });

        pagesContainerEl.addEventListener('contextmenu', (ev) => {
            const pageEl = ev.target.closest('.doc-page');
            if (!pageEl) return;
            ev.preventDefault();

            const box = ev.target.closest('.placed-field');
            if (box) {
                const idx = Number(box.dataset.fieldIdx);
                if (!selectedIndices.includes(idx)) {
                    selectedIndices = [idx];
                    highlightSelectedOnly();
                    syncInspectorFromSelected();
                }
            }

            const rect = pageEl.getBoundingClientRect();
            ctxTarget = {
                pageNumber: Number(pageEl.dataset.page || 1),
                xPct: Math.max(0, Math.min(92, +(((ev.clientX - rect.left) / rect.width) * 100).toFixed(2))),
                yPct: Math.max(0, Math.min(95, +(((ev.clientY - rect.top) / rect.height) * 100).toFixed(2))),
            };
            activePageNumber = ctxTarget.pageNumber;

            document.getElementById('ctxCopyBtn').disabled = selectedIndices.length === 0;
            document.getElementById('ctxPasteHereBtn').disabled = clipboardFields.length === 0;
            document.getElementById('ctxPasteExactBtn').disabled = clipboardFields.length === 0;
            document.getElementById('ctxDeleteBtn').disabled = selectedIndices.length === 0;

            ctxMenu.style.left = Math.min(window.innerWidth - 225, ev.clientX) + 'px';
            ctxMenu.style.top = Math.min(window.innerHeight - 190, ev.clientY) + 'px';
            ctxMenu.style.display = 'block';
        });

        document.getElementById('ctxCopyBtn').addEventListener('click', () => { closeCtxMenu(); copySelectedFields(); });
        document.getElementById('ctxPasteHereBtn').addEventListener('click', () => { closeCtxMenu(); pasteClipboardFields('cursor', ctxTarget); });
        document.getElementById('ctxPasteExactBtn').addEventListener('click', () => { closeCtxMenu(); pasteClipboardFields('exact'); });
        document.getElementById('ctxSelectAllBtn').addEventListener('click', () => { closeCtxMenu(); selectAllFieldsOnPage(ctxTarget.pageNumber); });
        document.getElementById('ctxDeleteBtn').addEventListener('click', () => { closeCtxMenu(); deleteSelectedFields(); });

        // Global Studio Keyboard Shortcuts (when not typing in inputs)
        document.addEventListener('keydown', (ev) => {
            const tag = document.activeElement?.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;

            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'c') {
                if (selectedIndices.length) {
                    ev.preventDefault();
                    copySelectedFields();
                }
            } else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'v') {
                if (clipboardFields.length) {
                    ev.preventDefault();
                    pasteClipboardFields('smart');
                }
            } else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'a') {
                ev.preventDefault();
                selectAllFieldsOnPage();
            } else if (ev.key === 'Delete' || ev.key === 'Backspace') {
                if (selectedIndices.length) {
                    ev.preventDefault();
                    deleteSelectedFields();
                }
            } else if (ev.key === 'Escape') {
                selectedIndices = [];
                closeCtxMenu();
                highlightSelectedOnly();
                syncInspectorFromSelected();
            } else if (selectedIndices.length && ['ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].includes(ev.key)) {
                ev.preventDefault();
                const step = ev.shiftKey ? 2 : 0.5;
                selectedIndices.forEach(i => {
                    const f = fields[i];
                    if (!f) return;
                    if (ev.key === 'ArrowLeft') f.x_percent = Math.max(0, +(Number(f.x_percent) - step).toFixed(2));
                    if (ev.key === 'ArrowRight') f.x_percent = Math.min(96, +(Number(f.x_percent) + step).toFixed(2));
                    if (ev.key === 'ArrowUp') f.y_percent = Math.max(0, +(Number(f.y_percent) - step).toFixed(2));
                    if (ev.key === 'ArrowDown') f.y_percent = Math.min(96, +(Number(f.y_percent) + step).toFixed(2));
                });
                renderPlacedFields();
            }
        });

        const signersModal = document.getElementById('signersModal');
        const signerRowsEl = document.getElementById('signerEditorRows');
        let draftSigners = [];

        const renderSignerModalRows = () => {
            signerRowsEl.innerHTML = '';
            draftSigners.forEach((s, idx) => {
                const row = document.createElement('div');
                row.className = 'signer-row';
                row.innerHTML = `
                    <input type="text" class="inp s-name" value="${s.name || ''}" placeholder="Full Name">
                    <input type="email" class="inp s-email" value="${s.email || ''}" placeholder="email@example.com">
                    <input type="text" class="inp s-role" value="${s.role_label || 'Signer'}" placeholder="Tenant / Landlord">
                    <input type="number" min="1" class="inp s-order" value="${s.signing_order || (idx + 1)}">
                    <button type="button" class="btn btn-danger btn-sm s-del">&times;</button>
                `;
                row.querySelector('.s-name').addEventListener('input', e => s.name = e.target.value);
                row.querySelector('.s-email').addEventListener('input', e => s.email = e.target.value);
                row.querySelector('.s-role').addEventListener('input', e => s.role_label = e.target.value);
                row.querySelector('.s-order').addEventListener('input', e => s.signing_order = Number(e.target.value || 1));
                row.querySelector('.s-del').addEventListener('click', () => {
                    if (draftSigners.length <= 1) return;
                    draftSigners.splice(idx, 1);
                    renderSignerModalRows();
                });
                signerRowsEl.appendChild(row);
            });
        };

        document.getElementById('openSignersModalBtn').addEventListener('click', () => {
            draftSigners = recipients.map(r => ({ ...r }));
            renderSignerModalRows();
            signersModal.classList.add('is-open');
        });
        document.getElementById('closeSignersModalBtn').addEventListener('click', () => signersModal.classList.remove('is-open'));
        document.getElementById('cancelSignersBtn').addEventListener('click', () => signersModal.classList.remove('is-open'));

        document.getElementById('addBlankSignerBtn').addEventListener('click', () => {
            draftSigners.push({ name: '', email: '', role_label: 'Signer', signing_order: draftSigners.length + 1 });
            renderSignerModalRows();
        });

        document.getElementById('quickAddContactSelect').addEventListener('change', (ev) => {
            const opt = ev.target.selectedOptions[0];
            if (!opt || !opt.value) return;
            draftSigners.push({
                contact_id: Number(opt.value),
                name: opt.dataset.name,
                email: opt.dataset.email,
                role_label: opt.dataset.role || 'Signer',
                signing_order: draftSigners.length + 1,
            });
            ev.target.value = '';
            renderSignerModalRows();
        });

        document.getElementById('saveSignersBtn').addEventListener('click', async () => {
            const res = await fetch(saveRecipientsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    signing_mode: signingModeSelect.value,
                    email_subject: emailSubjectInput.value,
                    email_message: emailMessageInput.value,
                    recipients: draftSigners,
                }),
            });
            if (res.ok) {
                const json = await res.json();
                recipients = json.recipients;
                if (!recipients.some(r => Number(r.id) === Number(activeRecipientId))) {
                    activeRecipientId = recipients[0]?.id ?? null;
                }
                const validIds = new Set(recipients.map(r => Number(r.id)));
                fields = fields.filter(f => validIds.has(Number(f.recipient_id)));
                signersModal.classList.remove('is-open');
                renderRecipientsSidebar();
                renderPlacedFields();
                showToast('Signers updated!');
            }
        });

        signingModeSelect.addEventListener('change', async () => {
            document.getElementById('headerModeLabel').textContent =
                signingModeSelect.value.charAt(0).toUpperCase() + signingModeSelect.value.slice(1);
            await persistAll();
        });

        const persistAll = async () => {
            saveStatus.textContent = 'Saving...';
            const res = await fetch(saveFieldsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    signing_mode: signingModeSelect.value,
                    email_subject: emailSubjectInput.value,
                    email_message: emailMessageInput.value,
                    show_header_logo: showHeaderLogoInput.checked,
                    header_logo_id: headerLogoSelect.value,
                    fields,
                }),
            });
            if (res.ok) {
                showToast('Saved!');
            }
        };

        document.getElementById('saveFieldsBtn').addEventListener('click', persistAll);
        document.getElementById('saveEmailBtn').addEventListener('click', persistAll);
        document.getElementById('sendEnvelopeForm').addEventListener('submit', async (ev) => {
            ev.preventDefault();
            await persistAll();
            ev.target.submit();
        });

        // Insert Clause into Text field
        document.getElementById('insertClauseSelect').addEventListener('change', (ev) => {
            const text = ev.target.value;
            const field = getSingleSelectedField();
            if (!text || !field) return;
            const current = (field.value || '').trim();
            field.value = current !== '' ? `${current}\n${text}` : text;
            document.getElementById('propValue').value = field.value;
            updateAllPlacedFieldLabels();
            ev.target.value = '';
        });

        // Save as Library Template modal
        const saveTplModal = document.getElementById('saveTemplateModal');
        document.getElementById('openSaveTemplateModalBtn').addEventListener('click', () => saveTplModal.classList.add('is-open'));
        document.getElementById('closeSaveTemplateBtn').addEventListener('click', () => saveTplModal.classList.remove('is-open'));
        document.getElementById('cancelSaveTemplateBtn').addEventListener('click', () => saveTplModal.classList.remove('is-open'));
        document.getElementById('confirmSaveTemplateBtn').addEventListener('click', async () => {
            await persistAll();
            const res = await fetch(saveTemplateUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({
                    name: document.getElementById('tplNameInput').value,
                    category: document.getElementById('tplCategorySelect').value,
                    description: document.getElementById('tplDescInput').value,
                }),
            });
            if (res.ok) {
                const json = await res.json();
                saveTplModal.classList.remove('is-open');
                showToast(`Saved to Library (${json.code})!`);
            }
        });

        populateBrandLogoSelects();
        populatePastePages();
        renderRecipientsSidebar();
        renderPlacedFields();
        syncInspectorFromSelected();
    });
    </script>
</body>
</html>
