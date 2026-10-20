<x-filament-widgets::widget>
    <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 4px 12px rgba(0, 0, 0, 0.02);">
        <!-- Widget Header -->
        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 1.25rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-bottom: 0.25rem;">
                    <span style="display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background-color: {{ ($gaActive && $gscActive) ? '#10B981' : '#F59E0B' }}; box-shadow: 0 0 0 3px {{ ($gaActive && $gscActive) ? 'rgba(16, 185, 129, 0.2)' : 'rgba(245, 158, 11, 0.2)' }};"></span>
                    <h3 style="font-size: 1rem; font-weight: 700; color: #03234B; margin: 0; font-family: 'Plus Jakarta Sans', sans-serif;">
                        Google Analytics &amp; Search Console Integration
                    </h3>
                </div>
                <p style="font-size: 0.8rem; color: #64748B; margin: 0;">
                    Live verification and measurement tags injected into Housing365 public layouts.
                </p>
            </div>

            <div>
                <a href="{{ url('/admin/analytics-settings') }}" 
                   style="background: #00AEEF; color: #FFFFFF; font-size: 0.775rem; font-weight: 700; padding: 0.55rem 1.1rem; border-radius: 0.5rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 2px 8px rgba(0, 174, 239, 0.25); transition: all 0.2s ease;"
                   onmouseover="this.style.background='#0096C7'; this.style.transform='translateY(-1px)';"
                   onmouseout="this.style.background='#00AEEF'; this.style.transform='none';">
                    <i class="fa-solid fa-sliders" style="font-size: 13px;"></i>
                    <span>Configure Analytics &amp; SEO Keys</span>
                </a>
            </div>
        </div>

        <!-- 2-Card Status Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-top: 1.25rem;">
            <!-- Google Analytics 4 Card -->
            <div style="display: flex; align-items: flex-start; gap: 1rem; padding: 1.15rem; border-radius: 0.75rem; border: 1px solid {{ $gaActive ? '#A7F3D0' : '#FDE68A' }}; background: {{ $gaActive ? 'rgba(240, 253, 250, 0.6)' : 'rgba(254, 252, 232, 0.6)' }};">
                <div style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: {{ $gaActive ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' }}; color: {{ $gaActive ? '#059669' : '#D97706' }};">
                    <i class="fa-solid fa-chart-simple" style="font-size: 19px;"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <h4 style="font-size: 0.875rem; font-weight: 700; color: #03234B; margin: 0;">Google Analytics 4 (GA4)</h4>
                        <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; background: {{ $gaActive ? '#D1FAE5' : '#FEF3C7' }}; color: {{ $gaActive ? '#065F46' : '#92400E' }};">
                            {{ $gaActive ? 'Connected' : 'Pending Setup' }}
                        </span>
                    </div>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.35rem 0 0 0; line-height: 1.4;">
                        @if($gaActive)
                            Tracking ID: <code style="font-family: monospace; font-size: 0.75rem; font-weight: 700; color: #059669; background: rgba(16, 185, 129, 0.1); padding: 0.1rem 0.35rem; border-radius: 4px;">{{ $gaId }}</code>
                        @else
                            Add your Google Analytics Measurement ID (e.g. <code style="font-family: monospace; font-size: 0.725rem; color: #B45309;">G-XXXXXXXXXX</code>) to activate visitor analytics.
                        @endif
                    </p>
                </div>
            </div>

            <!-- Google Search Console Card -->
            <div style="display: flex; align-items: flex-start; gap: 1rem; padding: 1.15rem; border-radius: 0.75rem; border: 1px solid {{ $gscActive ? '#A7F3D0' : '#FDE68A' }}; background: {{ $gscActive ? 'rgba(240, 253, 250, 0.6)' : 'rgba(254, 252, 232, 0.6)' }};">
                <div style="width: 42px; height: 42px; min-width: 42px; min-height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; background: {{ $gscActive ? 'rgba(16, 185, 129, 0.15)' : 'rgba(245, 158, 11, 0.15)' }}; color: {{ $gscActive ? '#059669' : '#D97706' }};">
                    <i class="fa-solid fa-magnifying-glass-location" style="font-size: 19px;"></i>
                </div>
                <div style="flex: 1; min-width: 0;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
                        <h4 style="font-size: 0.875rem; font-weight: 700; color: #03234B; margin: 0;">Google Search Console</h4>
                        <span style="display: inline-block; padding: 0.15rem 0.5rem; border-radius: 9999px; font-size: 0.65rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; background: {{ $gscActive ? '#D1FAE5' : '#FEF3C7' }}; color: {{ $gscActive ? '#065F46' : '#92400E' }};">
                            {{ $gscActive ? 'Tag Installed' : 'Pending Verification' }}
                        </span>
                    </div>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.35rem 0 0 0; line-height: 1.4;">
                        @if($gscActive)
                            Site verification meta tag is active in public layout head.
                        @else
                            Paste your Google site verification token or meta tag to index and rank Canadian and US pages.
                        @endif
                    </p>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
