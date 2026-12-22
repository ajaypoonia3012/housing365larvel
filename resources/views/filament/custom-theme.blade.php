<!-- Fonts: Plus Jakarta Sans, Inter -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">

<!-- Font Awesome 6 -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

<style>
    /* ── HOUSING365 MODERN CLEAN SAAS DESIGN SYSTEM ── */
    :root {
        --brand-navy: #03234B;
        --brand-navy-light: #0D3261;
        --brand-cyan: #00AEEF;
        --brand-cyan-hover: #0096C7;
        --brand-cyan-light: rgba(0, 174, 239, 0.08);
        --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        --font-heading: 'Plus Jakarta Sans', var(--font-sans);
    }

    body, .fi-body {
        font-family: var(--font-sans) !important;
        background-color: #F8FAFC !important;
        color: #1E293B !important;
    }

    /* Modern Typography & Headings */
    h1, h2, h3, h4, .fi-header-heading, .fi-ta-header-heading {
        font-family: var(--font-heading) !important;
        color: #03234B !important;
        font-weight: 800 !important;
        letter-spacing: -0.025em !important;
    }

    .fi-header-subheading {
        color: #64748B !important;
        font-size: 0.875rem !important;
    }

    /* ── MODERN CLEAN SAAS SIDEBAR (WHITE & SLATE WITH CYAN ACCENTS) ── */
    aside.fi-sidebar,
    .fi-sidebar,
    .fi-main-sidebar {
        background-color: #FFFFFF !important;
        border-right: 1px solid #E2E8F0 !important;
        box-shadow: 2px 0 16px rgba(0, 0, 0, 0.03) !important;
    }

    /* Sidebar Header & Brand */
    .fi-sidebar-header,
    .fi-sidebar-header-ctn {
        background-color: #FFFFFF !important;
        border-bottom: 1px solid #F1F5F9 !important;
        padding-top: 1.15rem !important;
        padding-bottom: 1.15rem !important;
        padding-left: 1.25rem !important;
        padding-right: 1.25rem !important;
    }

    .fi-logo,
    .fi-sidebar-header a,
    .fi-sidebar-header span {
        color: #03234B !important;
        font-family: var(--font-heading) !important;
        font-weight: 800 !important;
        text-decoration: none !important;
    }

    .fi-sidebar-header .fi-logo,
    .fi-simple-header .fi-logo {
        height: auto !important;
        max-height: none !important;
    }

    .fi-simple-header {
        align-items: center !important;
        margin-bottom: 1rem !important;
    }

    .fi-simple-main {
        border: 1px solid #E2E8F0 !important;
        box-shadow: 0 12px 32px -8px rgba(3, 35, 75, 0.08) !important;
    }

    /* Sidebar Navigation Items */
    .fi-sidebar-item {
        margin-bottom: 0.15rem !important;
    }

    .fi-sidebar-item-btn,
    .fi-sidebar-item a,
    .fi-sidebar-item button {
        color: #475569 !important;
        font-size: 0.85rem !important;
        font-weight: 600 !important;
        border-radius: 0.625rem !important;
        padding: 0.55rem 0.85rem !important;
        margin: 0.1rem 0.5rem !important;
        transition: all 0.18s ease-in-out !important;
        border-left: 3px solid transparent !important;
    }

    .fi-sidebar-item-btn:hover,
    .fi-sidebar-item a:hover,
    .fi-sidebar-item button:hover {
        background-color: #F1F5F9 !important;
        color: #0F172A !important;
    }

    .fi-sidebar-item-icon {
        color: #64748B !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
        transition: color 0.18s ease-in-out !important;
    }

    .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #00AEEF !important;
    }

    /* Active Navigation Item (Clean SaaS Cyan Pill) */
    .fi-sidebar-item.fi-active .fi-sidebar-item-btn,
    .fi-sidebar-item-active .fi-sidebar-item-btn,
    .fi-sidebar-item.fi-active a,
    .fi-sidebar-item.fi-active button {
        background: rgba(0, 174, 239, 0.09) !important;
        color: #0088CC !important;
        font-weight: 700 !important;
        border-left: 3px solid #00AEEF !important;
        border-radius: 0.25rem 0.625rem 0.625rem 0.25rem !important;
    }

    .fi-sidebar-item.fi-active .fi-sidebar-item-icon,
    .fi-sidebar-item.fi-active svg {
        color: #00AEEF !important;
    }

    /* Sidebar Group Labels */
    .fi-sidebar-group-label,
    .fi-sidebar-group-btn span {
        color: #94A3B8 !important;
        font-size: 0.68rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.08em !important;
        padding-left: 0.85rem !important;
    }

    /* ── TOPBAR STYLING ── */
    header.fi-topbar,
    .fi-topbar {
        background-color: #FFFFFF !important;
        border-bottom: 1px solid #E2E8F0 !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02) !important;
    }

    /* ── CARDS & WIDGETS ── */
    .fi-section,
    .fi-wi-stats-overview-stat,
    .fi-ta-ctn,
    .fi-card {
        border: 1px solid #E2E8F0 !important;
        border-radius: 0.875rem !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02) !important;
        background-color: #FFFFFF !important;
        transition: box-shadow 0.2s ease, border-color 0.2s ease !important;
    }

    .fi-wi-stats-overview-stat:hover {
        border-color: #CBD5E1 !important;
        box-shadow: 0 4px 16px rgba(0, 0, 0, 0.05) !important;
    }

    .fi-wi-stats-overview-stat-val {
        font-family: var(--font-heading) !important;
        font-weight: 800 !important;
        font-size: 1.65rem !important;
        color: #03234B !important;
        letter-spacing: -0.03em !important;
    }

    .fi-wi-stats-overview-stat-label {
        font-size: 0.8rem !important;
        font-weight: 600 !important;
        color: #64748B !important;
        text-transform: uppercase !important;
        letter-spacing: 0.04em !important;
    }

    /* ── BUTTONS (BRAND CYAN) ── */
    .fi-btn-primary,
    button[type="submit"]:not([class*="fi-btn-secondary"]):not([class*="fi-btn-danger"]):not(.fi-sign-out-btn),
    .fi-btn.fi-color-primary {
        background: #00AEEF !important;
        border-color: #00AEEF !important;
        color: #FFFFFF !important;
        font-weight: 700 !important;
        border-radius: 0.5rem !important;
        box-shadow: 0 2px 8px rgba(0, 174, 239, 0.25) !important;
        transition: all 0.2s ease !important;
    }

    .fi-btn-primary:hover,
    button[type="submit"]:hover:not([class*="fi-btn-secondary"]):not([class*="fi-btn-danger"]):not(.fi-sign-out-btn),
    .fi-btn.fi-color-primary:hover {
        background: #0096C7 !important;
        border-color: #0096C7 !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(0, 174, 239, 0.35) !important;
    }

    /* ── TABLES (MODERN CLEAN SAAS ROWS) ── */
    .fi-ta-header {
        background-color: #FFFFFF !important;
        border-bottom: 1px solid #E2E8F0 !important;
    }

    .fi-ta-table thead th {
        background-color: #F8FAFC !important;
        color: #475569 !important;
        font-size: 0.725rem !important;
        font-weight: 700 !important;
        text-transform: uppercase !important;
        letter-spacing: 0.05em !important;
        border-bottom: 1px solid #E2E8F0 !important;
    }

    .fi-ta-table tbody tr:hover {
        background-color: #F8FAFC !important;
    }

    /* ── SVG SIZING & LIVEWIRE / ALPINE LOADING STATES ── */
    svg {
        max-width: 100%;
    }

    .fi-icon:not(.fi-loading-indicator),
    .fi-sidebar-item svg,
    .fi-topbar svg,
    .fi-btn > svg:not(.fi-loading-indicator) {
        max-width: 1.25rem !important;
        max-height: 1.25rem !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
        flex-shrink: 0 !important;
    }

    /* Keep loading spinners hidden by default until Livewire or Alpine triggers them */
    .fi-loading-indicator[wire\:loading\.delay],
    .fi-loading-indicator[wire\:loading],
    .fi-loading-indicator[x-show] {
        display: none;
    }

    /* Global link styling */
    a.text-primary-600,
    a.text-brand-cyan,
    .fi-link {
        color: #00AEEF !important;
    }

    a.text-primary-600:hover,
    a.text-brand-cyan:hover,
    .fi-link:hover {
        color: #0096C7 !important;
    }

    /* ── HOUSING365 VERTICAL PROPERTY NAVIGATION TABS ── */
    .fi-sc-tabs.fi-vertical {
        display: flex !important;
        flex-direction: row !important;
        align-items: flex-start !important;
        border: 1px solid #E2E8F0 !important;
        border-radius: 0.875rem !important;
        background-color: #FFFFFF !important;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03), 0 4px 12px rgba(0, 0, 0, 0.02) !important;
        overflow: visible !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical {
        width: 18rem !important;
        min-width: 18rem !important;
        max-width: 18rem !important;
        flex-shrink: 0 !important;
        background-color: #F8FAFC !important;
        border-right: 1px solid #E2E8F0 !important;
        border-bottom: none !important;
        border-top: none !important;
        border-left: none !important;
        border-radius: 0.875rem 0 0 0.875rem !important;
        padding: 0.875rem 0.625rem !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 0.25rem !important;
        box-shadow: none !important;
        overflow-x: hidden !important;
        position: sticky !important;
        top: 5rem !important;
        align-self: flex-start !important;
        max-height: calc(100vh - 6.5rem) !important;
        overflow-y: auto !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical::-webkit-scrollbar {
        width: 4px;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical::-webkit-scrollbar-thumb {
        background-color: #CBD5E1;
        border-radius: 4px;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item {
        display: flex !important;
        align-items: center !important;
        justify-content: flex-start !important;
        width: 100% !important;
        text-align: left !important;
        padding: 0.65rem 0.85rem !important;
        border-radius: 0.5rem !important;
        font-size: 0.85rem !important;
        font-weight: 600 !important;
        color: #475569 !important;
        background: transparent !important;
        border: none !important;
        border-left: 3.5px solid transparent !important;
        transition: all 0.18s ease-in-out !important;
        box-sizing: border-box !important;
        cursor: pointer !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item:hover {
        background-color: #EDF2F7 !important;
        color: #0F172A !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item > .fi-icon {
        color: #64748B !important;
        width: 1.25rem !important;
        height: 1.25rem !important;
        margin-right: 0.65rem !important;
        flex-shrink: 0 !important;
        transition: color 0.18s ease-in-out !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item:hover > .fi-icon {
        color: #00AEEF !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item .fi-tabs-item-label {
        color: inherit !important;
        font-weight: inherit !important;
        white-space: normal !important;
        text-align: left !important;
        line-height: 1.3 !important;
    }

    /* Active section indicator */
    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item.fi-active,
    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item[aria-selected="true"] {
        background: rgba(0, 174, 239, 0.09) !important;
        color: #0088CC !important;
        font-weight: 700 !important;
        border-left: 3.5px solid #00AEEF !important;
        border-radius: 0.25rem 0.5rem 0.5rem 0.25rem !important;
        box-shadow: 0 1px 2px rgba(0, 174, 239, 0.05) !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item.fi-active > .fi-icon,
    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item[aria-selected="true"] > .fi-icon {
        color: #00AEEF !important;
    }

    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item.fi-active .fi-tabs-item-label,
    .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item[aria-selected="true"] .fi-tabs-item-label {
        color: #0088CC !important;
        font-weight: 700 !important;
    }

    /* Content panel to the right */
    .fi-sc-tabs.fi-vertical > .fi-sc-tabs-tab {
        flex: 1 1 0% !important;
        min-width: 0 !important;
        margin-inline-start: 0 !important;
    }

    .fi-sc-tabs.fi-vertical > .fi-sc-tabs-tab.fi-active {
        padding: 1.5rem 1.75rem !important;
    }

    /* Responsive: Tablet & Mobile (< 1024px) */
    @media (max-width: 1023px) {
        .fi-sc-tabs.fi-vertical {
            flex-direction: column !important;
            border-radius: 0.75rem !important;
        }

        .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical {
            width: 100% !important;
            min-width: 100% !important;
            max-width: 100% !important;
            position: static !important;
            border-right: none !important;
            border-bottom: 1px solid #E2E8F0 !important;
            border-radius: 0.75rem 0.75rem 0 0 !important;
            padding: 0.625rem !important;
            max-height: none !important;
            overflow-y: visible !important;
            overflow-x: hidden !important;
            gap: 0.15rem !important;
        }

        .fi-sc-tabs.fi-vertical > nav.fi-tabs.fi-vertical .fi-tabs-item {
            padding: 0.45rem 0.65rem !important;
            font-size: 0.8rem !important;
        }

        .fi-sc-tabs.fi-vertical > .fi-sc-tabs-tab.fi-active {
            padding: 1.25rem 1rem !important;
        }
    }
</style>
