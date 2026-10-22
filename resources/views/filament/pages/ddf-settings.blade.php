<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- TOP BANNER: Server-Side Enforced Controls -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        SERVER-SIDE GATES &middot; MULTI-LAYER COMPLIANCE
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    DDF Feature Controls &amp; General Settings
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Configure granular operational switches for the DDF module. All flags default to OFF. Backend services, scheduled commands, controllers, and APIs strictly enforce these flags server-side.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button type="submit"
                   style="background: #00AEEF; color: #FFFFFF; font-size: 0.85rem; font-weight: 700; padding: 0.65rem 1.5rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 14px rgba(0,174,239,0.35);">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Save Feature Controls</span>
                </button>
            </div>
        </div>

        <!-- SECTION 1: MASTER FEATURE FLAGS -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Core Feature Controls
                </h3>
                <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Individual gates for each external capability. All flags default to OFF for safe pre-approval isolation.
                </p>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1rem;">
                <!-- Master DDF Enabled -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Master DDF® Integration Enabled</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            When OFF, all outbound API calls, synchronization jobs, and live feed requests are blocked.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- Public Listing Publication -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Public Listing Publication Enabled</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Permits DDF listings to appear on public web routes (<code>/listings/ddf</code>). In addition to this switch, all technical and legal checklist gates must pass before publication goes live.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_publication_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- Lead Submission -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Listing Inquiries &amp; Lead Transmission</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Allows forwarding listing inquiries to the listing brokerage via CREA Leads API. When disabled, inquiries are captured locally in pre-approval dormant state without outbound network calls.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_leads_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- CREA Analytics -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">CREA Compliance Analytics Submission</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Submits listing view, click, and contact events to CREA Analytics API. When disabled, events are logged locally without outbound transmission.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_analytics_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- Automatic Sync -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Automatic Scheduled Synchronization</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Permits background cron jobs (<code>ddf:sync</code>) to poll and replicate feed modifications automatically.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_auto_sync_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- Manual Sync -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Manual Admin-Triggered Synchronization Allowed</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Authorizes administrators to execute on-demand sync batches directly from the Feed Synchronization panel.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_manual_sync_allowed" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>

                <!-- Reconciliation -->
                <div style="display: flex; align-items: flex-start; justify-content: space-between; padding: 0.75rem; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem;">
                    <div>
                        <div style="font-size: 0.875rem; font-weight: 700; color: #03234B;">Feed Reconciliation Enabled</div>
                        <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                            Permits comparing local active listings against CREA active master keys to unpublish and mark withdrawn listings.
                        </div>
                    </div>
                    <label style="position: relative; display: inline-flex; align-items: center; cursor: pointer;">
                        <input type="checkbox" wire:model="ddf_reconciliation_enabled" style="width: 1.25rem; height: 1.25rem; cursor: pointer;">
                    </label>
                </div>
            </div>
        </div>

        <!-- SECTION 2: ENVIRONMENT & LEGAL GOVERNANCE -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Environment Selection &amp; Legal Governance
                </h3>
                <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Changing environment switches active credential profile. Switching to Production never activates features automatically.
                </p>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div>
                    <label style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Active DDF Operating Environment
                    </label>
                    <div style="display: flex; gap: 1.5rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; font-weight: 600; color: #334155; cursor: pointer;">
                            <input type="radio" wire:model="ddf_environment" value="test">
                            <span>Test / Sandbox Profile (Safe mode)</span>
                        </label>
                        <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; font-weight: 600; color: #334155; cursor: pointer;">
                            <input type="radio" wire:model="ddf_environment" value="production">
                            <span>Production Profile (Live CREA feed)</span>
                        </label>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 1rem;">
                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem; padding: 1rem;">
                        <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer;">
                            <input type="checkbox" wire:model="ddf_agreement_confirmed" style="width: 1.25rem; height: 1.25rem; margin-top: 0.15rem; cursor: pointer;">
                            <div>
                                <div style="font-size: 0.85rem; font-weight: 700; color: #03234B;">CREA Legal Agreement Executed</div>
                                <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                                    Confirm that the official CREA DDF® Agreement has been formally reviewed, signed, and approved by CREA.
                                </div>
                            </div>
                        </label>
                    </div>

                    <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 0.625rem; padding: 1rem;">
                        <label style="display: flex; align-items: flex-start; gap: 0.75rem; cursor: pointer;">
                            <input type="checkbox" wire:model="ddf_feed_access_confirmed" style="width: 1.25rem; height: 1.25rem; margin-top: 0.15rem; cursor: pointer;">
                            <div>
                                <div style="font-size: 0.85rem; font-weight: 700; color: #03234B;">Feed Access Provisioned by CREA</div>
                                <div style="font-size: 0.75rem; color: #64748B; margin-top: 0.2rem;">
                                    Confirm that CREA has provisioned and confirmed feed access for this website category.
                                </div>
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Verified Approval Record Inputs (Mandatory for Production Activation) -->
                <div style="background: #F1F5F9; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 1rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem; font-size: 0.825rem; font-weight: 800; color: #0F172A; margin-bottom: 0.35rem;">
                        <i class="fa-solid fa-stamp" style="color: #0284C7;"></i>
                        <span>Verified CREA Approval Record (Mandatory for Production)</span>
                    </div>
                    <p style="font-size: 0.75rem; color: #64748B; margin: 0 0 0.75rem 0;">
                        Confirmation checkboxes alone are strictly provisional and do not constitute proof of approval without an official CREA approval reference number on file.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.75rem;">
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem;">
                                Approval Reference / Agreement ID
                            </label>
                            <input type="text" wire:model="ddf_approval_reference" placeholder="e.g. CREA-DDF-2026-XXXXX"
                                   style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.375rem; padding: 0.45rem 0.65rem; font-size: 0.8rem;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem;">
                                CREA Signatory / Officer
                            </label>
                            <input type="text" wire:model="ddf_approved_by" placeholder="e.g. Jane Doe, CREA Operations"
                                   style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.375rem; padding: 0.45rem 0.65rem; font-size: 0.8rem;">
                        </div>
                        <div>
                            <label style="display: block; font-size: 0.75rem; font-weight: 700; color: #334155; margin-bottom: 0.25rem;">
                                Approval / Execution Date
                            </label>
                            <input type="text" wire:model="ddf_approved_at" placeholder="YYYY-MM-DD"
                                   style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.375rem; padding: 0.45rem 0.65rem; font-size: 0.8rem;">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- SECTION 3: RECONCILIATION ANOMALY SAFEGUARDS -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.75rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Reconciliation Safeguards &amp; Scheduled Interval
                </h3>
                <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Prevent mass-unpublishing or accidental data loss caused by incomplete upstream feed responses.
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem;">
                <div>
                    <label for="min_records" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Minimum Records for Anomaly Check
                    </label>
                    <input type="number"
                           id="min_records"
                           wire:model="ddf_reconcile_min_records"
                           min="1"
                           max="10000"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none; font-family: monospace;">
                    <p style="font-size: 0.725rem; color: #64748B; margin: 0.35rem 0 0 0;">
                        Threshold count before anomaly percentage checks are enforced.
                    </p>
                </div>

                <div>
                    <label for="max_drop" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Max Allowed Drop Ratio (0.05 - 0.95)
                    </label>
                    <input type="number"
                           id="max_drop"
                           wire:model="ddf_reconcile_max_drop_ratio"
                           step="0.05"
                           min="0.05"
                           max="0.95"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none; font-family: monospace;">
                    <p style="font-size: 0.725rem; color: #64748B; margin: 0.35rem 0 0 0;">
                        e.g. 0.50 means if master set drops by &gt;50%, reconciliation aborts safely.
                    </p>
                </div>

                <div>
                    <label for="sync_interval" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Scheduled Sync Interval (Hours)
                    </label>
                    <input type="number"
                           id="sync_interval"
                           wire:model="ddf_sync_interval_hours"
                           min="1"
                           max="48"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none; font-family: monospace;">
                    <p style="font-size: 0.725rem; color: #64748B; margin: 0.35rem 0 0 0;">
                        Recommended: 4 hours (within CREA's replication rate guidelines).
                    </p>
                </div>
            </div>
        </div>

        <!-- SAVE BUTTON BAR -->
        <div style="display: flex; align-items: center; justify-content: flex-end; padding-top: 0.5rem;">
            <button type="submit"
                    style="background: #00AEEF; color: #FFFFFF; font-weight: 700; font-size: 0.875rem; padding: 0.75rem 1.75rem; border-radius: 0.625rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 14px rgba(0, 174, 239, 0.35);">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Save Feature Controls &amp; Settings</span>
            </button>
        </div>

    </form>
</x-filament-panels::page>
