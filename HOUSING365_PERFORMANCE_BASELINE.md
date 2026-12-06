# Housing365 Performance, UX, Responsive Design & Production Baseline Audit

**Project:** Housing365 India / Housing365.ca  
**Environment Audited:** Local Laravel 12 on Windows / PHP 8.2.12 CLI (Target Production: AWS EC2, Ubuntu 24.04, Nginx, PHP 8.5 FPM, MySQL)  
**Date of Audit:** October 2026  
**Auditor:** Antigravity Advanced Agentic Pair Programmer  

---

## 1. Executive Summary & Verification of Stated Metrics

A comprehensive deep audit of the local repository at `d:\housing365-laravel` was conducted prior to making any code modifications. Every reported issue from the audit prompt was verified against actual application code.

### Summary of Audit Findings:
1. **Critical Render-Blocking Tailwind CDN:**  
   The primary layout (`resources/views/layouts/app.blade.php`) loaded `https://cdn.tailwindcss.com` with inline JavaScript configuration, forcing the browser to compile CSS in client-side JS on every request. Vite's production build (`@vite(['resources/css/app.css', 'resources/js/app.js'])`) was completely bypassed on public routes.
2. **Missing Brand Tokens in Compiled CSS:**  
   `resources/css/app.css` lacked `@theme` tokens for Housing365 brand colors (`--color-brand-navy`, `--color-brand-cyan`, etc.) and typography (`--font-heading`, `--font-display`), causing compiled builds to miss utility classes if the CDN script was removed without updating CSS.
3. **LCP Image Bottlenecks:**  
   The homepage hero image (`resources/views/home.blade.php`) loaded an Unsplash photo with fixed parameters `w=1600&auto=format&fit=crop&q=80` for all screen viewports without `srcset`, `sizes`, `fetchpriority="high"`, or explicit width/height dimensions.
4. **Render-Blocking External Assets:**  
   Font Awesome 6 (`cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css`) and Google Fonts DM Sans were loaded synchronously in `<head>` without non-blocking display strategies.
5. **Accessibility Deficits:**  
   - Header mobile navigation toggle button (`#mobile-toggle-btn`) lacked `aria-label` and `aria-expanded` state.
   - Contrast between pure cyan `#00AEEF` and white text or backgrounds does not meet WCAG AA 4.5:1 ratio for normal body copy.
   - Non-descriptive links and missing labels on certain form controls.
6. **SEO Gaps:**  
   - Missing canonical `<link rel="canonical" href="...">` in master layout.
   - Missing Open Graph (`og:*`) and Twitter Card meta tags in master layout.
   - `robots.txt` lacked sitemap location directive and disallow rules for sensitive/administrative routes (`/admin`, `/property-discovery`).
   - Missing native XML sitemap generator for properties, services, and location hubs.
7. **Security Invariants & Test Health:**  
   - Existing automated test suite runs **91 tests with 426 assertions**.
   - All 91 baseline tests pass (`OK (91 tests, 426 assertions)`).
   - CREA DDF® isolation and security rules remain strictly enforced with locked dormant gates.

---

## 2. Resource & Asset Inventory (Homepage)

| Resource | Origin | Current Type | Finding / Bottleneck |
| :--- | :--- | :--- | :--- |
| `https://cdn.tailwindcss.com` | External CDN | Blocking Script | Runtime compiler compiling CSS on main thread on every visit |
| `font-awesome/6.5.1/all.min.css` | cdnjs CDN | Blocking CSS (~70 KB gzip) | Synchronous `<link rel="stylesheet">` blocks First Contentful Paint |
| Google Fonts (DM Sans) | `fonts.googleapis.com` | External CSS | Render-blocking stylesheet; requires `font-display: swap` fallback |
| Unsplash Hero Image | `images.unsplash.com` | Hero LCP Image | Unresponsive `w=1600` on mobile, missing `fetchpriority="high"` and aspect ratio |
| Google Tag Manager / GA4 | `googletagmanager.com` | Third-party script | Loaded conditionally via Setting model, async script |
| WhatsApp Chatbot Widget | Internal Blade partial | Inline JS & CSS | Floating interactive widget with client-side CRM inquiry hook |

---

## 3. Automated Test Baseline

Ran `php vendor/bin/phpunit` on baseline codebase:
- **Test Suites:** Unit, Feature (Careers, DdfApiClient, DdfDiscovery, DdfIsolation, DdfLeads, DdfManagement, DdfSecurityAudit, DdfSync, PropertyListing, PropertyManagementAndGallery)
- **Total Tests:** 91
- **Total Assertions:** 426
- **Failures:** 0
- **Errors:** 0
- **Status:** **PASS (100%)**

---

## 4. Vite Frontend Build Baseline

Ran `npm run build` using Vite 7.3.6 and `@tailwindcss/vite`:
- `public/build/manifest.json`: 0.33 kB (gzip: 0.17 kB)
- `public/build/assets/app-DZptcb3g.css`: 123.94 kB (gzip: 19.94 kB)
- `public/build/assets/app-DMsN-rLE.js`: 51.52 kB (gzip: 19.51 kB)
- **Build Duration:** 9.21s
- **Status:** **PASS**

---

## 5. Prioritized Verified Defects & Evidence Matrix

| Priority | Issue / Defect | Evidence File / Line | Root Cause | Proposed Solution |
| :--- | :--- | :--- | :--- | :--- |
| **P0 (Critical)** | Runtime Tailwind CDN in production | `layouts/app.blade.php:57-97` | `<script src="https://cdn.tailwindcss.com">` used instead of Vite | Define `@theme` tokens in `app.css`, compile via Vite, replace CDN with `@vite` in layout |
| **P0 (Critical)** | Homepage Hero LCP latency & bandwidth waste | `home.blade.php:82-86` | Unsplash image loaded at fixed 1600px with no `fetchpriority` or `srcset` | Add `fetchpriority="high"`, responsive `srcset`/`sizes`, explicit width/height, modern format hints |
| **P1 (High)** | Render-blocking Font Awesome CDN | `layouts/app.blade.php:54` | Synchronous `<link rel="stylesheet">` | Defer non-critical icon CSS using media swap pattern or optimized preload |
| **P1 (High)** | Missing Canonical & Open Graph SEO tags | `layouts/app.blade.php:1-40` | No `<link rel="canonical">` or social cards | Inject canonical URL, Open Graph, and Twitter metadata defaults with view override `@yield` |
| **P1 (High)** | Inadequate `robots.txt` & missing sitemap | `public/robots.txt` | Only `Disallow:` with no sitemap or route exclusions | Add `sitemap.xml` route, update `robots.txt` with sitemap reference and protected path disallows |
| **P2 (Medium)** | Mobile toggle button missing accessible name | `layouts/app.blade.php:259` | `<button id="mobile-toggle-btn">` has no `aria-label` or `aria-expanded` | Add `aria-label="Toggle navigation menu"`, `aria-expanded="false"`, update JS toggle logic |
| **P2 (Medium)** | Low contrast on cyan text elements | Multiple views | `#00AEEF` text on white is ~2.3:1 ratio (fails WCAG AA) | Introduce accessible high-contrast text utility (`text-brand-navy`, `text-brand-cyan-dark` #0084B4) for text |
| **P2 (Medium)** | Below-the-fold images missing lazy loading | `home.blade.php:491`, `about.blade.php:80`, `tenants.blade.php:93` | Images lack `loading="lazy"` and `decoding="async"` | Add `loading="lazy"` and `decoding="async"` to all below-the-fold imagery |
