<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- TOP BANNER: Feed Synchronization -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        FEED SYNCHRONIZATION &amp; RECONCILIATION
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    CREA DDF® Feed Synchronization Desk
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Execute approved incremental replication runs, inspect active master listings, and run safeguarded reconciliation to manage the listing lifecycle.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                @php
                    $isAutoSync = app(\App\Website\Ddf\Services\DdfConfigService::class)->isAutoSyncEnabled();
                @endphp
                <button wire:click="toggleAutoSync" type="button"
                   style="background: {{ $isAutoSync ? 'rgba(239, 68, 68, 0.2)' : 'rgba(16, 185, 129, 0.2)' }}; color: {{ $isAutoSync ? '#FCA5A5' : '#6EE7B7' }}; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1.15rem; border-radius: 0.5rem; border: 1px solid {{ $isAutoSync ? 'rgba(239, 68, 68, 0.4)' : 'rgba(16, 185, 129, 0.4)' }}; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <i class="fa-solid {{ $isAutoSync ? 'fa-pause' : 'fa-play' }}"></i>
                    <span>{{ $isAutoSync ? 'Pause Auto-Sync' : 'Resume Auto-Sync' }}</span>
                </button>
            </div>
        </div>

        <!-- SYNC STATE & LOCK STATUS -->
        @php
            $syncState = $this->syncState;
            $isLocked = ($syncState && $syncState->status === 'running');
        @endphp
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Feed Status &amp; Lock</div>
                <div style="font-size: 1.25rem; font-weight: 800; margin-top: 0.25rem; color: {{ $isLocked ? '#F59E0B' : '#10B981' }};">
                    {{ $isLocked ? 'RUNNING (Locked)' : 'IDLE (Ready)' }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    Feed: {{ $syncState->feed_name ?? 'National Shared Pool' }}
                </div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Replication Watermark</div>
                <div style="font-size: 1rem; font-weight: 800; color: #03234B; margin-top: 0.35rem; font-family: monospace;">
                    {{ $syncState?->last_replication_timestamp ? $syncState->last_replication_timestamp->toIso8601String() : 'None (Full Import)' }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    Updated after each successful incremental batch
                </div>
            </div>

            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="font-size: 0.725rem; font-weight: 700; text-transform: uppercase; color: #64748B;">Last Reconciliation</div>
                <div style="font-size: 1rem; font-weight: 800; color: #03234B; margin-top: 0.35rem;">
                    {{ $syncState?->last_reconciled_at ? $syncState->last_reconciled_at->diffForHumans() : 'Never reconciled' }}
                </div>
                <div style="font-size: 0.7rem; color: #94A3B8; margin-top: 0.25rem;">
                    Active master listings verification
                </div>
            </div>
        </div>

        <!-- OPERATIONAL ACTIONS: INCREMENTAL SYNC & RECONCILIATION -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 1.5rem;">
            
            <!-- CARD 1: RUN INCREMENTAL REPLICATION -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Incremental Feed Replication
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Fetch listings modified since the last replication watermark.
                    </p>
                </div>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <div>
                        <label for="batch_size" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                            Batch Size Limit (CREA max recommended: 100)
                        </label>
                        <select id="batch_size" wire:model="batch_size"
                                style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none;">
                            <option value="25">25 listings per batch</option>
                            <option value="50">50 listings per batch (Recommended)</option>
                            <option value="100">100 listings per batch</option>
                        </select>
                    </div>

                    <div style="padding-top: 0.5rem; display: flex; align-items: center; justify-content: space-between;">
                        <button type="button"
                                wire:click="triggerSync"
                                wire:confirm="Execute manual incremental synchronization now? This will query the active CREA endpoint for feed updates."
                                wire:loading.attr="disabled"
                                style="background: #00AEEF; color: #FFFFFF; font-weight: 700; font-size: 0.875rem; padding: 0.65rem 1.5rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 14px rgba(0, 174, 239, 0.35);">
                            <i class="fa-solid fa-play" wire:loading.remove></i>
                            <span wire:loading.remove>Run Approved Sync</span>
                            <span wire:loading>Syncing Batch...</span>
                        </button>

                        @if($isLocked)
                            <button type="button"
                                    wire:click="retryFailedRun"
                                    style="background: #FEF3C7; color: #92400E; font-size: 0.75rem; font-weight: 700; padding: 0.5rem 0.75rem; border-radius: 0.5rem; border: 1px solid #FCD34D; cursor: pointer;">
                                <i class="fa-solid fa-unlock"></i> Clear Stalled Lock
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- CARD 2: RECONCILIATION & SAFEGUARD -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
                <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Feed Reconciliation &amp; Safeguards
                    </h3>
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Compare local listings with CREA active master keys to unpublish withdrawn properties.
                    </p>
                </div>

                <div style="display: flex; flex-direction: column; gap: 1rem;">
                    <p style="font-size: 0.775rem; color: #64748B; margin: 0; line-height: 1.5;">
                        Reconciliation protects against orphaned listings. Safety guards abort automatically if upstream feed drops past the configured anomaly threshold.
                    </p>

                    <!-- Preview Results Display -->
                    @if(!empty($reconcile_preview))
                        <div style="background: {{ $reconcile_preview['is_anomaly'] ? '#FFFBEB' : '#F0FDF4' }}; border: 1px solid {{ $reconcile_preview['is_anomaly'] ? '#FCD34D' : '#BBF7D0' }}; border-radius: 0.625rem; padding: 0.85rem; font-size: 0.775rem;">
                            <div style="font-weight: 800; color: {{ $reconcile_preview['is_anomaly'] ? '#92400E' : '#15803D' }}; margin-bottom: 0.35rem;">
                                {{ $reconcile_preview['is_anomaly'] ? 'ANOMALY DETECTED IN FEED' : 'RECONCILIATION PREVIEW HEALTHY' }}
                            </div>
                            <div>Local Active: <strong>{{ $reconcile_preview['local_active'] }}</strong></div>
                            <div>CREA Master Active: <strong>{{ $reconcile_preview['master_count'] }}</strong></div>
                            <div>Listings to be Withdrawn: <strong>{{ $reconcile_preview['affected_count'] }}</strong></div>
                            @if($reconcile_preview['is_anomaly'])
                                <div style="color: #DC2626; margin-top: 0.25rem; font-weight: 700;">
                                    {{ $reconcile_preview['anomaly_message'] }}
                                </div>
                            @endif
                        </div>
                    @endif

                    <div style="padding-top: 0.5rem; display: flex; align-items: center; gap: 0.75rem;">
                        <button type="button"
                                wire:click="previewReconciliation"
                                style="background: rgba(0, 174, 239, 0.1); color: #00AEEF; font-weight: 700; font-size: 0.85rem; padding: 0.65rem 1.25rem; border-radius: 0.5rem; border: 1px solid rgba(0, 174, 239, 0.3); cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <span>Preview Reconciliation</span>
                        </button>

                        <button type="button"
                                wire:click="runReconciliation"
                                wire:confirm="Are you sure you want to run reconciliation? Properties no longer in the master feed will be unpublished and marked Withdrawn."
                                style="background: #03234B; color: #FFFFFF; font-weight: 700; font-size: 0.85rem; padding: 0.65rem 1.25rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-shield-halved"></i>
                            <span>Run Reconciliation</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- FORCE OVERRIDE DIALOG / MODAL (Triggered when anomaly detected) -->
        @if($show_force_modal)
            <div style="background: #FEF2F2; border: 2px solid #EF4444; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.15);">
                <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem;">
                    <i class="fa-solid fa-triangle-exclamation" style="color: #DC2626; font-size: 24px;"></i>
                    <div>
                        <h3 style="font-size: 1.1rem; font-weight: 800; color: #991B1B; margin: 0;">
                            Explicit Administrator Force Override Required
                        </h3>
                        <p style="font-size: 0.775rem; color: #B91C1C; margin: 0.2rem 0 0 0;">
                            Upstream anomaly threshold exceeded. Scheduled jobs cannot bypass this lock.
                        </p>
                    </div>
                </div>

                <div style="background: #FFFFFF; border: 1px solid #FCA5A5; border-radius: 0.625rem; padding: 1rem; margin-bottom: 1rem; font-size: 0.825rem; color: #7F1D1D;">
                    <div><strong>Detected Anomaly:</strong> {{ $anomaly_message }}</div>
                    <div style="margin-top: 0.35rem;">
                        <strong>Affected Active Records:</strong> {{ $anomaly_affected_count }} listings will be impacted.
                    </div>
                </div>

                <div style="margin-bottom: 1rem;">
                    <label for="force_reason" style="display: block; font-size: 0.825rem; font-weight: 700; color: #991B1B; margin-bottom: 0.4rem;">
                        Mandatory Justification / Operational Reason (Recorded in Audit Log)
                    </label>
                    <textarea id="force_reason"
                              wire:model="force_reason"
                              rows="3"
                              placeholder="e.g., Confirmed with CREA feed manager that large withdrawal of expiring portfolio is legitimate..."
                              style="width: 100%; border: 1px solid #F87171; border-radius: 0.5rem; padding: 0.65rem; font-size: 0.825rem; outline: none;"></textarea>
                </div>

                <div style="display: flex; align-items: center; justify-content: flex-end; gap: 0.75rem;">
                    <button type="button"
                            wire:click="$set('show_force_modal', false)"
                            style="background: #FFFFFF; border: 1px solid #CBD5E1; color: #475569; font-size: 0.825rem; font-weight: 700; padding: 0.55rem 1.25rem; border-radius: 0.5rem; cursor: pointer;">
                        Cancel
                    </button>

                    <button type="button"
                            wire:click="executeForceReconciliation"
                            wire:confirm="CRITICAL: You are about to FORCE reconciliation despite an upstream anomaly. This action is permanently audited with your identity. Confirm execution?"
                            style="background: #DC2626; color: #FFFFFF; border: none; font-size: 0.825rem; font-weight: 800; padding: 0.55rem 1.5rem; border-radius: 0.5rem; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 2px 8px rgba(220, 38, 38, 0.4);">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <span>Confirm Force Override</span>
                    </button>
                </div>
            </div>
        @endif

        <!-- RECENT RUNS TABLE -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Recent Feed Synchronization Runs
                </h3>
                <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Complete history of incremental and reconciliation runs.
                </p>
            </div>

            @php
                $recentRuns = $this->recentRuns;
            @endphp

            @if($recentRuns->count() > 0)
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; font-size: 0.8rem; text-align: left;">
                        <thead>
                            <tr style="border-bottom: 1px solid #E2E8F0; color: #64748B;">
                                <th style="padding: 0.5rem;">ID</th>
                                <th style="padding: 0.5rem;">Operation</th>
                                <th style="padding: 0.5rem;">Status</th>
                                <th style="padding: 0.5rem;">Started</th>
                                <th style="padding: 0.5rem;">Duration</th>
                                <th style="padding: 0.5rem;">Processed</th>
                                <th style="padding: 0.5rem;">Created</th>
                                <th style="padding: 0.5rem;">Updated</th>
                                <th style="padding: 0.5rem;">Withdrawn</th>
                                <th style="padding: 0.5rem;">Errors</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentRuns as $run)
                                <tr style="border-bottom: 1px solid #F1F5F9;">
                                    <td style="padding: 0.5rem; font-weight: 700;">#{{ $run->id }}</td>
                                    <td style="padding: 0.5rem;"><code>{{ $run->operation_type }}</code></td>
                                    <td style="padding: 0.5rem;">
                                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; text-transform: uppercase; background: {{ $run->status === 'completed' ? '#DCFCE7' : ($run->status === 'running' ? '#FEF3C7' : '#FEE2E2') }}; color: {{ $run->status === 'completed' ? '#15803D' : ($run->status === 'running' ? '#B45309' : '#991B1B') }};">
                                            {{ $run->status }}
                                        </span>
                                    </td>
                                    <td style="padding: 0.5rem; color: #64748B;">{{ $run->started_at?->diffForHumans() }}</td>
                                    <td style="padding: 0.5rem; color: #64748B;">
                                        {{ $run->completed_at ? $run->started_at?->diffInSeconds($run->completed_at) . 's' : 'Running...' }}
                                    </td>
                                    <td style="padding: 0.5rem;">{{ $run->records_processed }}</td>
                                    <td style="padding: 0.5rem; color: #10B981;">+{{ $run->records_created }}</td>
                                    <td style="padding: 0.5rem; color: #0284C7;">~{{ $run->records_updated }}</td>
                                    <td style="padding: 0.5rem; color: #EF4444;">-{{ $run->records_removed }}</td>
                                    <td style="padding: 0.5rem; color: #DC2626; font-size: 0.725rem;">
                                        {{ Str::limit($run->error_message ?? 'None', 35) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div style="text-align: center; padding: 2rem; color: #94A3B8; font-size: 0.85rem;">
                    No synchronization runs have executed yet.
                </div>
            @endif
        </div>

    </div>
</x-filament-panels::page>
