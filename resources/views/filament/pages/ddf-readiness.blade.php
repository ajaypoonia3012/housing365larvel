<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        
        <!-- TOP BANNER: Status & Readiness -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: {{ ($report['operational_readiness']['passed'] ?? false) ? '#10B981' : '#F59E0B' }};"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: {{ ($report['operational_readiness']['passed'] ?? false) ? '#34D399' : '#FCD34D' }};">
                        CREA REALTOR.ca DDF® &middot; {{ ($report['operational_readiness']['passed'] ?? false) ? 'OPERATIONAL' : (($report['master_switch']['passed'] ?? false) ? 'BLOCKED BY READINESS GATES' : 'PRE-APPROVAL DORMANT MODE') }}
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    DDF® Overview &amp; Readiness Dashboard
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Central operational control for the isolated CREA DDF® module. All public listing feeds, inquiries, analytics, and sync operations remain gated until technical and legal conditions pass.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button wire:click="testAuth" type="button"
                   style="background: #00AEEF; color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1.15rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 2px 8px rgba(0,174,239,0.3);">
                    <i class="fa-solid fa-key" style="font-size: 11px;"></i>
                    <span>Test OAuth Connection</span>
                </button>
                <a href="{{ route('ddf.index') }}" target="_blank"
                   style="background: rgba(255,255,255,0.1); color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1.15rem; border-radius: 0.5rem; text-decoration: none; border: 1px solid rgba(255,255,255,0.15); display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span>View Public Route</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
                </a>
            </div>
        </div>

        <!-- WARNINGS SECTION (Incomplete configuration / Anomaly alerts) -->
        @if(!empty($inventory['warnings']) && count($inventory['warnings']) > 0)
            <div style="background: #FFFBEB; border: 1px solid #FCD34D; border-radius: 0.875rem; padding: 1rem 1.25rem;">
                <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.825rem; font-weight: 800; color: #92400E; margin-bottom: 0.4rem;">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    <span>Configuration &amp; Readiness Warnings</span>
                </div>
                <ul style="margin: 0; padding-left: 1.25rem; font-size: 0.775rem; color: #B45309; line-height: 1.5;">
                    @foreach($inventory['warnings'] as $warning)
                        <li>{{ $warning }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- TOP KPI STATS -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem;">
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Active Environment</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #03234B; margin-top: 0.25rem;">
                    <span style="text-transform: uppercase; padding: 0.2rem 0.6rem; border-radius: 6px; font-size: 0.85rem; background: {{ ($inventory['environment'] ?? 'test') === 'production' ? '#FEE2E2' : '#E0F2FE' }}; color: {{ ($inventory['environment'] ?? 'test') === 'production' ? '#991B1B' : '#0369A1' }};">
                        {{ $inventory['environment'] ?? 'test' }}
                    </span>
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.35rem;">Credentials strictly partitioned</div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Credentials Status</div>
                <div style="font-size: 1.25rem; font-weight: 800; margin-top: 0.35rem; color: {{ ($report['credentials']['passed'] ?? false) ? '#10B981' : '#F59E0B' }};">
                    {{ ($report['credentials']['passed'] ?? false) ? 'Configured' : 'Not Configured' }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">Stored securely at rest</div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Operational Status</div>
                <div style="font-size: 1.15rem; font-weight: 800; margin-top: 0.35rem; color: {{ ($report['operational_readiness']['passed'] ?? false) ? '#10B981' : (($report['master_switch']['passed'] ?? false) ? '#F59E0B' : '#64748B') }};">
                    {{ ($report['operational_readiness']['passed'] ?? false) ? 'OPERATIONAL' : (($report['master_switch']['passed'] ?? false) ? 'BLOCKED' : 'DORMANT') }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    {{ ($report['operational_readiness']['passed'] ?? false) ? 'Server-side gates passed' : (($report['master_switch']['passed'] ?? false) ? 'Gates pending' : 'Pre-approval isolation') }}
                </div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Total DDF Listings</div>
                <div style="font-size: 1.5rem; font-weight: 800; color: #03234B; margin-top: 0.25rem;">
                    {{ number_format($inventory['total_listings'] ?? 0) }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    Published: {{ $inventory['published_listings'] ?? 0 }} &middot; Withdrawn: {{ $inventory['withdrawn_listings'] ?? 0 }}
                </div>
            </div>
        </div>

        <!-- OPERATIONAL STATUS SUMMARY (Sync, Leads, Analytics, Thresholds) -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
            <!-- Feed Synchronization Status -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                    <span style="font-size: 0.825rem; font-weight: 800; color: #03234B;">Feed Synchronization</span>
                    <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: {{ ($inventory['auto_sync_enabled'] ?? false) ? '#DCFCE7' : '#F1F5F9' }}; color: {{ ($inventory['auto_sync_enabled'] ?? false) ? '#15803D' : '#64748B' }};">
                        Auto-Sync: {{ ($inventory['auto_sync_enabled'] ?? false) ? 'ACTIVE' : 'PAUSED' }}
                    </span>
                </div>
                <div style="font-size: 0.775rem; color: #475569; display: flex; flex-direction: column; gap: 0.35rem;">
                    <div><strong>Manual Sync Allowed:</strong> {{ ($inventory['manual_sync_allowed'] ?? false) ? 'Yes' : 'No' }}</div>
                    <div><strong>Latest Feed Sync Status:</strong> 
                        @if(!empty($inventory['last_actual_sync']))
                            <code style="background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 3px;">{{ $inventory['last_actual_sync']->operation_type }}</code> &middot; 
                            <span style="font-weight: 700; text-transform: uppercase; color: {{ $inventory['last_actual_sync']->status === 'completed' ? '#15803D' : '#991B1B' }};">{{ $inventory['last_actual_sync']->status }}</span> 
                            ({{ $inventory['last_actual_sync']->started_at?->diffForHumans() }})
                        @else
                            <span style="color: #64748B; font-weight: 600;">Never executed</span>
                        @endif
                    </div>
                    <div><strong>Last Successful Feed Sync:</strong> 
                        @if(!empty($inventory['last_successful_sync']))
                            <span style="color: #15803D; font-weight: 600;">{{ $inventory['last_successful_sync']->completed_at?->diffForHumans() }}</span>
                        @else
                            <span style="color: #64748B; font-weight: 600;">Never executed</span>
                        @endif
                    </div>
                    <div><strong>Last Administrative Action:</strong> 
                        @if(!empty($inventory['last_admin_audit']))
                            <strong>{{ $inventory['last_admin_audit']->metadata['action'] ?? 'audit_action' }}</strong> by {{ $inventory['last_admin_audit']->metadata['admin_name'] ?? 'Admin' }} ({{ $inventory['last_admin_audit']->started_at?->diffForHumans() }})
                        @else
                            <span style="color: #64748B;">None recorded</span>
                        @endif
                    </div>
                    @if(!empty($inventory['latest_error']))
                        <div style="color: #DC2626; font-size: 0.725rem; margin-top: 0.25rem; background: #FEF2F2; padding: 0.35rem 0.5rem; border-radius: 4px;">
                            <strong>Latest Error:</strong> {{ Str::limit($inventory['latest_error']->error_message, 80) }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Reconciliation & Anomaly Thresholds -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                    <span style="font-size: 0.825rem; font-weight: 800; color: #03234B;">Reconciliation &amp; Safety</span>
                    <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: {{ ($inventory['reconciliation_enabled'] ?? false) ? '#DCFCE7' : '#F1F5F9' }}; color: {{ ($inventory['reconciliation_enabled'] ?? false) ? '#15803D' : '#64748B' }};">
                        {{ ($inventory['reconciliation_enabled'] ?? false) ? 'ENABLED' : 'DISABLED' }}
                    </span>
                </div>
                <div style="font-size: 0.775rem; color: #475569; display: flex; flex-direction: column; gap: 0.35rem;">
                    <div><strong>Anomaly Check Threshold:</strong> Min {{ $inventory['reconcile_min_records'] ?? 10 }} records</div>
                    <div><strong>Max Allowed Drop Ratio:</strong> {{ round(($inventory['reconcile_max_drop_ratio'] ?? 0.50) * 100) }}%</div>
                    <div><strong>Safety Override:</strong> Explicit admin reason required for force unpublish</div>
                </div>
            </div>

            <!-- Lead & Analytics Status -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.75rem;">
                    <span style="font-size: 0.825rem; font-weight: 800; color: #03234B;">Leads &amp; Analytics Delivery</span>
                </div>
                <div style="font-size: 0.775rem; color: #475569; display: flex; flex-direction: column; gap: 0.35rem;">
                    <div><strong>Leads:</strong> {{ $inventory['leads_total'] ?? 0 }} total ({{ $inventory['leads_sent'] ?? 0 }} sent, {{ $inventory['leads_disabled'] ?? 0 }} captured safely in pre-approval)</div>
                    <div><strong>Analytics:</strong> {{ $inventory['analytics_total'] ?? 0 }} events ({{ $inventory['analytics_sent'] ?? 0 }} sent, {{ $inventory['analytics_disabled'] ?? 0 }} pre-approval)</div>
                    <div><strong>PII Protection:</strong> Active (Plain user contact details are never stored or logged)</div>
                </div>
            </div>
        </div>

        <!-- READINESS CHECKLIST -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        CREA DDF® Readiness &amp; Governance Checklist
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Every item must pass before live publication can be legally or technically authorized.
                    </p>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                @foreach($report as $key => $item)
                    @php
                        $isPassed = $item['passed'] ?? false;
                    @endphp
                    <div style="border: 1px solid {{ $isPassed ? '#BBF7D0' : '#FED7AA' }}; background: {{ $isPassed ? '#F0FDF4' : '#FFFBEB' }}; border-radius: 0.75rem; padding: 1rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
                            <span style="font-size: 0.825rem; font-weight: 700; color: #0F172A;">{{ $item['label'] }}</span>
                            <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: {{ $isPassed ? '#DCFCE7' : '#FEE2E2' }}; color: {{ $isPassed ? '#15803D' : '#991B1B' }};">
                                {{ $item['status'] }}
                            </span>
                        </div>
                        <p style="font-size: 0.75rem; color: #475569; margin: 0; line-height: 1.4;">
                            {{ $item['detail'] }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- RECENT SYNCHRONIZATION RUNS (ACTUAL FEED RUNS ONLY) -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Recent Feed Synchronization Runs
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Operational replication and reconciliation runs from <code>ddf_sync_runs</code>.
                    </p>
                </div>
            </div>

            @php
                $recentSyncRuns = $this->recentSyncRuns;
            @endphp

            @if($recentSyncRuns->count() > 0)
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #E2E8F0; color: #64748B;">
                                <th style="padding: 0.5rem;">ID</th>
                                <th style="padding: 0.5rem;">Type</th>
                                <th style="padding: 0.5rem;">Status</th>
                                <th style="padding: 0.5rem;">Started</th>
                                <th style="padding: 0.5rem;">Processed</th>
                                <th style="padding: 0.5rem;">Created</th>
                                <th style="padding: 0.5rem;">Updated</th>
                                <th style="padding: 0.5rem;">Removed</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentSyncRuns as $run)
                                <tr style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.5rem; font-weight: 700;">#{{ $run->id }}</td>
                                    <td style="padding: 0.5rem;"><code style="background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 4px;">{{ $run->operation_type }}</code></td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: {{ $run->status === 'completed' ? '#DCFCE7' : '#FEE2E2' }}; color: {{ $run->status === 'completed' ? '#15803D' : '#991B1B' }};">
                                            {{ $run->status }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B;">{{ $run->started_at?->diffForHumans() }}</td>
                                    <td style="padding: 0.5rem;">{{ $run->records_processed }}</td>
                                    <td style="padding: 0.5rem; color: #10B981;">+{{ $run->records_created }}</td>
                                    <td style="padding: 0.5rem; color: #0284C7;">~{{ $run->records_updated }}</td>
                                    <td style="padding: 0.5rem; color: #EF4444;">-{{ $run->records_removed }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 2rem; color: #64748B; font-size: 0.85rem; background: #F8FAFC; border-radius: 0.5rem;">
                    <i class="fa-solid fa-clock-rotate-left" style="font-size: 24px; margin-bottom: 0.5rem; display: block; color: #94A3B8;"></i>
                    <strong>Never executed</strong> &mdash; No feed synchronization jobs have run yet. Safe pre-approval isolation active.
                </div>
            @endif
        </div>

        <!-- RECENT ADMINISTRATIVE AUDIT ACTIONS -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 1rem; margin-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Recent Administrative Actions &amp; Audit Ledger
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Configuration changes, credential updates, and governance audit events.
                    </p>
                </div>
            </div>

            @php
                $recentAuditRuns = $this->recentAuditRuns;
            @endphp

            @if($recentAuditRuns->count() > 0)
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #E2E8F0; color: #64748B;">
                                <th style="padding: 0.5rem;">ID</th>
                                <th style="padding: 0.5rem;">Action</th>
                                <th style="padding: 0.5rem;">Administrator</th>
                                <th style="padding: 0.5rem;">IP Address</th>
                                <th style="padding: 0.5rem;">Recorded</th>
                                <th style="padding: 0.5rem;">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentAuditRuns as $audit)
                                <tr style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.5rem; font-weight: 700;">#{{ $audit->id }}</td>
                                    <td style="padding: 0.5rem;">
                                        <code style="background: #FEF3C7; color: #92400E; padding: 0.15rem 0.4rem; border-radius: 4px; font-weight: 700;">
                                            {{ $audit->metadata['action'] ?? 'audit_action' }}
                                        </code>
                                    </td>
                                    <td style="padding: 0.5rem; color: #0F172A;">
                                        {{ $audit->metadata['admin_name'] ?? 'System' }}
                                        <span style="font-size: 0.7rem; color: #64748B; display: block;">{{ $audit->metadata['admin_email'] ?? '' }}</span>
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B; font-family: monospace; font-size: 0.75rem;">
                                        {{ $audit->metadata['ip_address'] ?? '127.0.0.1' }}
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B;">{{ $audit->started_at?->diffForHumans() }}</td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: #DCFCE7; color: #15803D;">
                                            {{ $audit->status }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 2rem; color: #94A3B8; font-size: 0.85rem;">
                    No administrative audit actions recorded yet.
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
