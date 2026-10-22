<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- TOP BANNER: Analytics & Compliance -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        CREA COMPLIANCE &middot; PRIVACY-FIRST TELEMETRY
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    CREA DDF® Analytics &amp; Compliance Hub
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Monitors listing impressions, outbound brokerage clicks, and lead generation events for CREA compliance reporting. All personal data is strictly stripped and token-free.
                </p>
            </div>
        </div>

        @php
            $stats = $this->summaryStats;
        @endphp

        <!-- KPI SUMMARY STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Total Events</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #03234B; margin-top: 0.25rem;">{{ number_format($stats['total']) }}</div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">Recorded in ddf_analytics_events</div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Listing Views</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #0284C7; margin-top: 0.25rem;">{{ number_format($stats['views']) }}</div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">Property detail impressions</div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Outbound Clicks</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #10B981; margin-top: 0.25rem;">{{ number_format($stats['clicks']) }}</div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">Referrals to brokerage / REALTOR.ca</div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Delivery Status</div>
                <div style="font-size: 1rem; font-weight: 800; margin-top: 0.35rem; color: {{ $stats['analytics_enabled'] ? '#10B981' : '#F59E0B' }};">
                    {{ $stats['analytics_enabled'] ? 'LIVE TRANSMISSION' : 'PRE-APPROVAL DORMANT' }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    Sent: {{ $stats['sent'] }} &middot; Pre-approval: {{ $stats['disabled'] }} &middot; Failed: {{ $stats['failed'] }}
                </div>
            </div>
        </div>

        <!-- RECENT EVENTS TABLE WITH FILTER -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Analytics Events Stream
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Recent compliance events recorded locally and queued for CREA.
                    </p>
                </div>

                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <label style="font-size: 0.775rem; font-weight: 700; color: #475569;">Filter Type:</label>
                    <select wire:model.live="filter_type"
                            style="border: 1px solid #CBD5E1; border-radius: 0.5rem; padding: 0.35rem 0.75rem; font-size: 0.775rem; color: #0F172A; outline: none;">
                        <option value="all">All Events</option>
                        <option value="view">Listing Views</option>
                        <option value="outbound_click">Outbound Clicks</option>
                        <option value="lead">Lead Submissions</option>
                    </select>
                </div>
            </div>

            @php
                $recentEvents = $this->recentEvents;
            @endphp

            @if($recentEvents->count() > 0)
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #E2E8F0; color: #64748B;">
                                <th style="padding: 0.5rem;">ID</th>
                                <th style="padding: 0.5rem;">Listing Key</th>
                                <th style="padding: 0.5rem;">Event Type</th>
                                <th style="padding: 0.5rem;">Status</th>
                                <th style="padding: 0.5rem;">Timestamp</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentEvents as $event)
                                <tr style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.5rem; font-weight: 700;">#{{ $event->id }}</td>
                                    <td style="padding: 0.5rem;"><code style="background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 4px;">{{ $event->listing_key }}</code></td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.7rem; font-weight: 700; text-transform: uppercase;">
                                            {{ str_replace('_', ' ', $event->event_type) }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: {{ $event->status === 'sent' ? '#DCFCE7' : ($event->status === 'failed' ? '#FEE2E2' : '#F1F5F9') }}; color: {{ $event->status === 'sent' ? '#15803D' : ($event->status === 'failed' ? '#991B1B' : '#64748B') }};">
                                            {{ $event->status }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B;">{{ $event->created_at?->diffForHumans() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 2rem; color: #94A3B8; font-size: 0.85rem;">
                    No analytics events recorded yet. Events trigger upon public listing views and interaction.
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
