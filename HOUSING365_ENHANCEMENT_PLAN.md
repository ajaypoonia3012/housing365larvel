# Housing365 Master Enhancement Plan
## Performance, UX, Responsive Design, Accessibility, SEO & Production Quality

**Project:** Housing365 India / Housing365.ca  
**Target:** Lighthouse Mobile 90+, Desktop 90+, Accessibility 95+, Best Practices 100, SEO 95+  
**Execution Philosophy:** Incremental, non-destructive, locally verified first, zero regression of security and business rules.

---

## Phase 1: Completed Audit & Verified Baseline
- [x] Full source code inspection completed.
- [x] Verified existing test suite: 91 tests, 426 assertions passing.
- [x] Verified production Vite build: completes in ~9 seconds with Tailwind 4.
- [x] Produced `HOUSING365_PERFORMANCE_BASELINE.md`.

---

## Phase 2: Critical Rendering & CSS Optimization
1. **Tailwind CSS Compilation:**
   - Migrate design system tokens from inline layout scripts into `resources/css/app.css` using Tailwind v4 `@theme` block:
     - Brand colors: `brand-navy` (#03234B), `brand-navy-light` (#0D3261), `brand-navy-dark` (#021630), `brand-navy-muted` (#1E3A5F), `brand-cyan` (#00AEEF), `brand-cyan-hover` (#0096C7), `brand-cyan-dark` (#0284C7), `brand-cyan-light` (#38BDF8), `brand-cyan-muted` (#E0F2FE).
     - Typography: `font-sans`, `font-heading`, `font-display` with DM Sans and system font fallbacks.
   - Replace `<script src="https://cdn.tailwindcss.com">` in `resources/views/layouts/app.blade.php` with `@vite(['resources/css/app.css', 'resources/js/app.js'])`.
   - Run `npm run build` and inspect the generated CSS asset to verify full selector inclusion and zero visual breakage.
2. **Icon & Font Delivery:**
   - Optimize Font Awesome 6 loading: load with non-render-blocking stylesheet pattern (`media="print" onload="this.media='all'"`) with `<noscript>` fallback.
   - Retain DM Sans with Google Fonts preconnect and `display=swap` to eliminate FOIT (Flash of Invisible Text).

---

## Phase 3: Homepage LCP & Image Optimization
1. **LCP Hero Image Optimization (`home.blade.php`):**
   - Apply `fetchpriority="high"` to hero image.
   - Add explicit intrinsic dimensions (`width="1600" height="640"`) to prevent CLS.
   - Implement responsive `srcset` and `sizes` attribute:
     - Mobile (360px-480px): `w=640`
     - Tablet (768px-1024px): `w=1080`
     - Desktop (1280px+): `w=1600`
     - Set `sizes="(max-width: 1024px) 100vw, 50vw"`.
   - Ensure `loading="lazy"` is NOT present on the hero LCP element.
2. **Below-The-Fold Images:**
   - Audit all secondary images across `home.blade.php`, `about.blade.php`, `tenants.blade.php`, `pricing.blade.php`.
   - Add `loading="lazy"` and `decoding="async"`.
   - Add explicit `width` and `height` to prevent layout shifts.

---

## Phase 4: JavaScript & Third-Party Performance
1. **Script Audit:**
   - Verify GA4 / GTM script is only loaded when `google_analytics_id` is set.
   - Ensure WhatsApp widget script is optimized, deferred, and lightweight.
   - Verify no duplicate analytics or external tracking scripts exist.
2. **Interactivity Preservation:**
   - Ensure mobile navigation drawer, dropdown menus, and WhatsApp drawer work smoothly without layout lag.

---

## Phase 5: Caching, Compression & Network Headers
1. **HTTP Caching Strategy:**
   - Verify versioned hashed assets from `public/build/assets` are configured for immutable caching (`max-age=31536000, immutable`).
   - Keep dynamic HTML and paywalled routes marked `no-cache, private`.
2. **Compression:**
   - Document Nginx gzip/brotli configurations for CSS, JS, SVG, and JSON.

---

## Phase 6: Responsive Layout Integrity
- Verify all target viewport breakpoints:
  - 320px (compact mobile)
  - 360px–390px (standard mobile)
  - 430px (large mobile / iPhone Pro Max)
  - 768px (tablet)
  - 1024px (small laptop / iPad landscape)
  - 1280px / 1440px / 1920px (desktop)
- Check header branding SVG, sticky mobile CTA bar, property cards, and pricing table for zero horizontal overflow.

---

## Phase 7: Layout Stability (CLS <= 0.1)
- Reserve layout dimensions on floating performance dashboard and video containers.
- Use CSS `aspect-ratio` on image containers.
- Prevent dynamic widget popups from moving document flow.

---

## Phase 8: Accessibility (WCAG 2.1 AA)
- Provide accessible name (`aria-label`, `aria-expanded`) for `#mobile-toggle-btn`.
- Provide accessible labels for all form inputs in `inquiry`, contact forms, and modal dialogs.
- Maintain keyboard focus visibility (`focus-visible:ring-2`).
- Ensure contrast on text elements meets 4.5:1 ratio.
- Ensure correct heading hierarchies (h1 -> h2 -> h3).

---

## Phase 9: Technical SEO & Discoverability
1. **Master Layout Meta:**
   - Add `<link rel="canonical" href="{{ url()->current() }}">`.
   - Add Open Graph (`og:title`, `og:description`, `og:image`, `og:url`, `og:type`, `og:site_name`).
   - Add Twitter Cards (`summary_large_image`).
2. **Robots.txt & Sitemap:**
   - Update `public/robots.txt` with `Sitemap: https://housing365.ca/sitemap.xml`.
   - Add `Disallow: /admin/` and `Disallow: /property-discovery/` to protect gated interfaces.
   - Implement dynamic XML sitemap controller and route (`/sitemap.xml`) covering all public pages, locations, services, and public active property listings.
3. **llms.txt Preservation:**
   - Keep `public/llms.txt` and `public/llms-full.txt` updated and accurate.

---

## Phase 10: Security & Business Rule Invariants
- Verify that owner contact paywall remains intact.
- Verify DDF isolated gates remain locked.
- Verify CSRF protection on all forms.
- Run complete automated regression test suite.

---

## Phase 11: Testing & Deliverables
- Execute full PHPUnit test suite.
- Execute Vite production build.
- Record before/after metrics in `HOUSING365_PERFORMANCE_RESULTS.md`.
