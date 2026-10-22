<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- TOP BANNER: Audit Log -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        IMMUTABLE OPERATIONAL TRAIL &middot; NO SECRETS LOGGED
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    DDF® Sync History, API Errors &amp; Audit Log
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Audited ledger of replication runs, reconciliation passes, API errors, and administrative actions. Secrets and sensitive personal data are never written to audit records.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button wire:click="openUnlockModal" type="button"
                   style="background: rgba(255,255,255,0.1); color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1.15rem; border-radius: 0.5rem; text-decoration: none; border: 1px solid rgba(255,255,255,0.15); cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid fa-lock-open" style="font-size: 11px;"></i>
                    <span>Clear Stalled Sync Lock</span>
                </button>
            </div>
        </div>

        <!-- STALLED-LOCK RECOVERY CONFIRMATION MODAL -->
        @if($show_unlock_modal)
            <div style="position: fixed; inset: 0; background: rgba(3, 35, 75, 0.6); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; z-index: 9999; padding: 1.5rem;">
                <div style="background: #FFFFFF; border-radius: 1rem; max-width: 520px; width: 100%; padding: 1.75rem; box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2); border: 1px solid #E2E8F0;">
                    <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1rem;">
                        <div style="width: 2.5rem; height: 2.5rem; border-radius: 0.5rem; background: #FEF3C7; color: #D97706; display: flex; align-items: center; justify-content: center; font-size: 1.25rem;">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div>
                            <h3 style="font-size: 1.1rem; font-weight: 800; color: #03234B; margin: 0;">
                                Confirm Stalled-Lock Recovery
                            </h3>
                            <p style="font-size: 0.775rem; color: #64748B; margin: 0.15rem 0 0 0;">
                                Security Check: Only clear locks from crashed or terminated workers.
                            </p>
                        </div>
                    </div>

                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.5rem; padding: 0.85rem; margin-bottom: 1rem; font-size: 0.8rem; color: #334155;">
                        @if($stalled_job_id)
                            <div><strong>Stalled Run Detected:</strong> #{{ $stalled_job_id }} (Started {{ $stalled_job_started }})</div>
                        @else
                            <div><strong>Current State:</strong> Lock is marked active in <code>ddf_sync_state</code> with no active job run.</div>
                        @endif
                        <div style="margin-top: 0.35rem; font-size: 0.75rem; color: #64748B;">
                            Active sync operations (&lt; 15 mins) are strictly protected and cannot be cleared to prevent race conditions.
                        </div>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display: block; font-size: 0.8rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">
                            Mandatory Justification Reason:
                        </label>
                        <textarea wire:model="unlock_reason" rows="3" placeholder="e.g. Worker process timed out and crashed during incremental sync..."
                                  style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.5rem; padding: 0.5rem 0.75rem; font-size: 0.8rem;"></textarea>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                        <button type="button" wire:click="closeUnlockModal"
                                style="background: #F1F5F9; color: #475569; border: 1px solid #CBD5E1; font-size: 0.8rem; font-weight: 700; padding: 0.5rem 1rem; border-radius: 0.4rem; cursor: pointer;">
                            Cancel
                        </button>
                        <button type="button" wire:click="confirmUnlockSyncState"
                                style="background: #DC2626; color: #FFFFFF; border: none; font-size: 0.8rem; font-weight: 700; padding: 0.5rem 1.2rem; border-radius: 0.4rem; cursor: pointer; box-shadow: 0 2px 8px rgba(220, 38, 38, 0.3);">
                            Confirm &amp; Clear Lock
                        </button>
                    </div>
                </div>
            </div>
        @endif

        <!-- SELECTED RUN DETAIL PANEL (If clicked) -->
        @if($selected_run)
            <div style="background: #F8FAFC; border: 2px solid #00AEEF; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 4px 15px rgba(0, 174, 239, 0.1);">
                <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #E2E8F0; padding-bottom: 0.75rem; margin-bottom: 1rem;">
                    <div>
                        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; color: #00AEEF;">
                            Run Inspector &middot; #{{ $selected_run->id }}
                        </span>
                        <h3 style="font-size: 1.1rem; font-weight: 800; color: #03234B; margin: 0.2rem 0 0 0;">
                            {{ ucwords(str_replace('_', ' ', $selected_run->operation_type)) }}
                        </h3>
                    </div>
                    <button type="button" wire:click="clearSelectedRun"
                            style="background: #E2E8F0; color: #475569; border: none; font-size: 0.75rem; font-weight: 700; padding: 0.4rem 0.8rem; border-radius: 0.4rem; cursor: pointer;">
                        Close Details &times;
                    </button>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 1rem; font-size: 0.8rem;">
                    <div><strong>Status:</strong> <span style="font-weight: 700; text-transform: uppercase;">{{ $selected_run->status }}</span></div>
                    <div><strong>Started At:</strong> {{ $selected_run->started_at?->toIso8601String() }}</div>
                    <div><strong>Completed At:</strong> {{ $selected_run->completed_at?->toIso8601String() ?? 'N/A' }}</div>
                    <div><strong>Duration:</strong> {{ $selected_run->completed_at ? $selected_run->started_at?->diffInSeconds($selected_run->completed_at) . 's' : 'Running' }}</div>
                </div>

                @if(!empty($selected_run->error_message))
                    <div style="background: #FEF2F2; border: 1px solid #FCA5A5; border-radius: 0.5rem; padding: 0.75rem; margin-bottom: 1rem; font-size: 0.8rem; color: #991B1B;">
                        <strong>Recorded Error Message:</strong>
                        <div style="margin-top: 0.25rem; font-family: monospace;">{{ $selected_run->error_message }}</div>
                    </div>
                @endif

                <div>
                    <label style="display: block; font-size: 0.775rem; font-weight: 700; color: #334155; margin-bottom: 0.35rem;">
                        Operation Metadata &amp; Audit Payload:
                    </label>
                    <pre style="background: #03234B; color: #E2E8F0; padding: 1rem; border-radius: 0.5rem; font-size: 0.75rem; overflow-x: auto; margin: 0; max-height: 250px;">{{ json_encode($selected_run->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                </div>
            </div>
        @endif

        <!-- RUNS & AUDIT LOG TABLE -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Operational History
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Chronological record from <code>ddf_sync_runs</code>.
                    </p>
                </div>

                <!-- FILTER TABS -->
                <div style="display: flex; align-items: center; gap: 0.5rem;">
                    <button type="button" wire:click="$set('filter_type', 'all')"
                            style="font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.4rem; cursor: pointer; border: 1px solid {{ $filter_type === 'all' ? '#00AEEF' : '#E2E8F0' }}; background: {{ $filter_type === 'all' ? '#E0F2FE' : '#FFFFFF' }}; color: {{ $filter_type === 'all' ? '#0369A1' : '#475569' }};">
                        All
                    </button>
                    <button type="button" wire:click="$set('filter_type', 'sync')"
                            style="font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.4rem; cursor: pointer; border: 1px solid {{ $filter_type === 'sync' ? '#00AEEF' : '#E2E8F0' }}; background: {{ $filter_type === 'sync' ? '#E0F2FE' : '#FFFFFF' }}; color: {{ $filter_type === 'sync' ? '#0369A1' : '#475569' }};">
                        Syncs
                    </button>
                    <button type="button" wire:click="$set('filter_type', 'audit')"
                            style="font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.4rem; cursor: pointer; border: 1px solid {{ $filter_type === 'audit' ? '#00AEEF' : '#E2E8F0' }}; background: {{ $filter_type === 'audit' ? '#E0F2FE' : '#FFFFFF' }}; color: {{ $filter_type === 'audit' ? '#0369A1' : '#475569' }};">
                        Admin Audits
                    </button>
                    <button type="button" wire:click="$set('filter_type', 'error')"
                            style="font-size: 0.75rem; font-weight: 700; padding: 0.35rem 0.75rem; border-radius: 0.4rem; cursor: pointer; border: 1px solid {{ $filter_type === 'error' ? '#EF4444' : '#E2E8F0' }}; background: {{ $filter_type === 'error' ? '#FEE2E2' : '#FFFFFF' }}; color: {{ $filter_type === 'error' ? '#991B1B' : '#475569' }};">
                        Failures / Errors
                    </button>
                </div>
            </div>

            @php
                $runs = $this->runs;
            @endphp

            @if($runs->count() > 0)
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #E2E8F0; color: #64748B;">
                                <th style="padding: 0.5rem;">ID</th>
                                <th style="padding: 0.5rem;">Operation</th>
                                <th style="padding: 0.5rem;">Status</th>
                                <th style="padding: 0.5rem;">Started</th>
                                <th style="padding: 0.5rem;">Records</th>
                                <th style="padding: 0.5rem;">Summary / Action</th>
                                <th style="padding: 0.5rem; text-align: right;">Inspect</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($runs as $run)
                                <tr style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.5rem; font-weight: 700;">#{{ $run->id }}</td>
                                    <td style="padding: 0.5rem;">
                                        <code style="background: {{ $run->operation_type === 'admin_audit' ? '#FEF3C7' : '#F1F5F9' }}; color: {{ $run->operation_type === 'admin_audit' ? '#92400E' : '#0F172A' }}; padding: 0.15rem 0.4rem; border-radius: 4px;">
                                            {{ $run->operation_type }}
                                        </code>
                                    </td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: {{ $run->status === 'completed' ? '#DCFCE7' : ($run->status === 'running' ? '#FEF3C7' : '#FEE2E2') }}; color: {{ $run->status === 'completed' ? '#15803D' : ($run->status === 'running' ? '#B45309' : '#991B1B') }};">
                                            {{ $run->status }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B;">{{ $run->started_at?->diffForHumans() }}</td>
                                    <td style="padding: 0.5rem;">
                                        @if($run->operation_type === 'admin_audit')
                                            <span style="color: #94A3B8;">&mdash;</span>
                                        @else
                                            <span title="Processed: {{ $run->records_processed }}, Created: +{{ $run->records_created }}, Updated: ~{{ $run->records_updated }}, Removed: -{{ $run->records_removed }}">
                                                P:{{ $run->records_processed }} &middot; <span style="color: #10B981;">+{{ $run->records_created }}</span> &middot; <span style="color: #0284C7;">~{{ $run->records_updated }}</span> &middot; <span style="color: #EF4444;">-{{ $run->records_removed }}</span>
                                            </span>
                                        @endif
                                    </td>
                                    <td style="padding: 0.5rem; color: {{ $run->status === 'failed' ? '#DC2626' : '#475569' }}; font-size: 0.75rem;">
                                        @if($run->operation_type === 'admin_audit')
                                            <strong>{{ $run->metadata['action'] ?? 'Admin Event' }}</strong> by {{ $run->metadata['admin_name'] ?? 'System' }}
                                        @elseif($run->status === 'failed')
                                            {{ Str::limit($run->error_message, 45) }}
                                        @else
                                            Success
                                        @endif
                                    </td>
                                    <td style="padding: 0.5rem; text-align: right;">
                                        <button type="button"
                                                wire:click="selectRun({{ $run->id }})"
                                                style="background: #F1F5F9; color: #03234B; border: 1px solid #CBD5E1; font-size: 0.725rem; font-weight: 700; padding: 0.25rem 0.6rem; border-radius: 0.35rem; cursor: pointer;">
                                            Inspect
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 1rem;">
                    {{ $runs->links() }}
                </div>
            @else
                <div style="text-align: center; padding: 2rem; color: #94A3B8; font-size: 0.85rem;">
                    No operational or audit runs found matching this filter.
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
