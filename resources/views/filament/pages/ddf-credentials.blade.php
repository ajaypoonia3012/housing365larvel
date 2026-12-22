<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">

        <!-- TOP BANNER: Security Architecture -->
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        ENCRYPTED AT REST &middot; WRITE-ONLY SECRETS
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    CREA DDF® API Credentials &amp; Connection
                </h2>
                <p style="font-size: 0.825rem; color: #94A3B8; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.4;">
                    Configure official CREA OAuth 2.0 client credentials. Secrets are encrypted using Laravel's maintained key management architecture (<code>APP_KEY</code>). Plain secrets are never returned in page state, API responses, or audit logs.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <button wire:click="testConnection" type="button"
                   style="background: #00AEEF; color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1.15rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 2px 8px rgba(0,174,239,0.3);">
                    <i class="fa-solid fa-satellite-dish" style="font-size: 11px;"></i>
                    <span>Test Handshake Now</span>
                </button>
            </div>
        </div>

        <!-- CREDENTIAL PROFILES STATUS OVERVIEW -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 1rem;">
            <!-- Test Profile Card -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; padding: 0.2rem 0.5rem; border-radius: 4px; background: #E0F2FE; color: #0369A1;">
                            Test Profile
                        </span>
                        <span style="font-size: 0.825rem; font-weight: 700; color: #03234B;">Staging &amp; Sandbox</span>
                    </div>
                    @if(!empty($test_masked_secret))
                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: #DCFCE7; color: #15803D;">CONFIGURED</span>
                    @else
                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: #FEF3C7; color: #B45309;">NOT CONFIGURED</span>
                    @endif
                </div>
                <div style="font-size: 0.775rem; color: #64748B; display: flex; flex-direction: column; gap: 0.25rem; margin-top: 0.5rem;">
                    <div><strong>Client ID:</strong> <code>{{ !empty($test_client_id) ? $test_client_id : 'Not set' }}</code></div>
                    <div><strong>Secret Status:</strong> <span style="font-family: monospace;">{{ $test_masked_secret ?? 'Not set' }}</span></div>
                </div>
            </div>

            <!-- Production Profile Card -->
            <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.875rem; padding: 1.25rem;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.5rem;">
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-size: 0.75rem; font-weight: 800; text-transform: uppercase; padding: 0.2rem 0.5rem; border-radius: 4px; background: #FEE2E2; color: #991B1B;">
                            Production Profile
                        </span>
                        <span style="font-size: 0.825rem; font-weight: 700; color: #03234B;">Live CREA Feed</span>
                    </div>
                    @if(!empty($prod_masked_secret))
                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: #DCFCE7; color: #15803D;">CONFIGURED</span>
                    @else
                        <span style="font-size: 0.65rem; font-weight: 800; padding: 0.15rem 0.5rem; border-radius: 9999px; background: #FEF3C7; color: #B45309;">NOT CONFIGURED</span>
                    @endif
                </div>
                <div style="font-size: 0.775rem; color: #64748B; display: flex; flex-direction: column; gap: 0.25rem; margin-top: 0.5rem;">
                    <div><strong>Client ID:</strong> <code>{{ !empty($prod_client_id) ? $prod_client_id : 'Not set' }}</code></div>
                    <div><strong>Secret Status:</strong> <span style="font-family: monospace;">{{ $prod_masked_secret ?? 'Not set' }}</span></div>
                </div>
            </div>
        </div>

        <!-- CREDENTIAL CONFIGURATION FORM -->
        <form wire:submit="saveCredentials" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 1rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Configure Credentials for Environment
                </h3>
                <p style="font-size: 0.775rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Select the target profile and enter the approved Client ID and Secret issued by CREA.
                </p>
            </div>

            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <!-- Environment Selector -->
                <div>
                    <label style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Target Environment Profile
                    </label>
                    <div style="display: flex; gap: 1rem;">
                        <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; font-weight: 600; color: #334155; cursor: pointer;">
                            <input type="radio" wire:model.live="environment" value="test">
                            <span>Test / Sandbox Profile</span>
                        </label>
                        <label style="display: inline-flex; align-items: center; gap: 0.4rem; font-size: 0.85rem; font-weight: 600; color: #334155; cursor: pointer;">
                            <input type="radio" wire:model.live="environment" value="production">
                            <span>Production Profile</span>
                        </label>
                    </div>
                </div>

                <!-- Client ID -->
                <div>
                    <label for="client_id" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Client ID
                    </label>
                    <input type="text"
                           id="client_id"
                           wire:model="client_id"
                           placeholder="Enter CREA Client ID"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none; transition: border-color 0.15s; font-family: monospace;"
                           onfocus="this.style.borderColor='#00AEEF'"
                           onblur="this.style.borderColor='#CBD5E1'">
                    @error('client_id')
                        <span style="color: #EF4444; font-size: 0.725rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Client Secret (Write-Only) -->
                <div>
                    <label for="client_secret" style="display: block; font-size: 0.825rem; font-weight: 700; color: #1E293B; margin-bottom: 0.4rem;">
                        Client Secret (Write-Only)
                    </label>
                    <div style="position: relative;">
                        <input type="password"
                               id="client_secret"
                               wire:model="client_secret"
                               autocomplete="new-password"
                               placeholder="{{ ($environment === 'production' ? $prod_masked_secret : $test_masked_secret) ? '•••••••••••••••• (Leave blank to keep existing encrypted secret)' : 'Enter client secret' }}"
                               style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 2.75rem 0.65rem 0.85rem; font-size: 0.85rem; color: #0F172A; outline: none; transition: border-color 0.15s; font-family: monospace;"
                               onfocus="this.style.borderColor='#00AEEF'"
                               onblur="this.style.borderColor='#CBD5E1'">
                        <button type="button"
                                aria-label="Show secret"
                                aria-pressed="false"
                                onclick="var el=document.getElementById('client_secret');var r=el.type==='password';el.type=r?'text':'password';this.setAttribute('aria-pressed',r?'true':'false');this.setAttribute('aria-label',r?'Hide secret':'Show secret');this.querySelector('i').className=r?'fa-regular fa-eye-slash':'fa-regular fa-eye';"
                                style="position: absolute; top: 0; bottom: 0; right: 0; padding: 0 0.85rem; display: flex; align-items: center; background: transparent; border: none; color: #64748B; cursor: pointer;">
                            <i class="fa-regular fa-eye"></i>
                        </button>
                    </div>
                    <p style="font-size: 0.725rem; color: #64748B; margin: 0.35rem 0 0 0;">
                        The client secret is encrypted via Laravel's <code>Crypt::encryptString</code> immediately upon saving. It is never rendered into the HTML document, responses, or browser memory.
                    </p>
                    @error('client_secret')
                        <span style="color: #EF4444; font-size: 0.725rem; margin-top: 0.25rem; display: block;">{{ $message }}</span>
                    @enderror
                </div>

                <!-- Action Buttons -->
                <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 0.5rem; flex-wrap: wrap; gap: 0.75rem;">
                    <button type="button"
                            wire:click="clearCredentials"
                            wire:confirm="Are you sure you want to completely remove the credentials for this environment profile? This action will take effect immediately."
                            style="background: #FEE2E2; color: #991B1B; font-weight: 700; font-size: 0.8rem; padding: 0.65rem 1.25rem; border-radius: 0.5rem; border: 1px solid #FCA5A5; cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                        <i class="fa-solid fa-trash-can"></i>
                        <span>Clear Credentials</span>
                    </button>

                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <button type="button"
                                wire:click="testConnection"
                                style="background: rgba(0, 174, 239, 0.1); color: #00AEEF; font-weight: 700; font-size: 0.85rem; padding: 0.65rem 1.25rem; border-radius: 0.5rem; border: 1px solid rgba(0, 174, 239, 0.3); cursor: pointer; display: inline-flex; align-items: center; gap: 0.4rem;">
                            <i class="fa-solid fa-bolt"></i>
                            <span>Test Connection</span>
                        </button>

                        <button type="submit"
                                style="background: #00AEEF; color: #FFFFFF; font-weight: 700; font-size: 0.875rem; padding: 0.65rem 1.5rem; border-radius: 0.5rem; border: none; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem; box-shadow: 0 4px 14px rgba(0, 174, 239, 0.35);">
                            <i class="fa-solid fa-lock"></i>
                            <span>Encrypt &amp; Save Credentials</span>
                        </button>
                    </div>
                </div>
            </div>
        </form>

        <!-- APPROVED FIXED ENDPOINTS CARD -->
        <div style="background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem;">
            <div style="display: flex; align-items: center; gap: 0.5rem; margin-bottom: 0.75rem;">
                <i class="fa-solid fa-shield-halved" style="color: #03234B; font-size: 16px;"></i>
                <h4 style="font-size: 0.9rem; font-weight: 800; color: #03234B; margin: 0;">
                    Approved CREA DDF® Technical Endpoints (Fixed &amp; Enforced)
                </h4>
            </div>
            <p style="font-size: 0.75rem; color: #64748B; margin: 0 0 1rem 0;">
                In accordance with CREA rules, arbitrary token endpoints, API hosts, or OAuth scopes are strictly forbidden. All requests authenticate exclusively against the official CREA infrastructure.
            </p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 0.75rem; font-size: 0.75rem;">
                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.5rem; padding: 0.75rem;">
                    <div style="font-weight: 700; color: #0F172A; margin-bottom: 0.2rem;">Official Identity Token URL</div>
                    <code style="color: #00AEEF; background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 3px;">https://identity.crea.ca/connect/token</code>
                </div>

                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.5rem; padding: 0.75rem;">
                    <div style="font-weight: 700; color: #0F172A; margin-bottom: 0.2rem;">Official RESO OData v4 Base URL</div>
                    <code style="color: #00AEEF; background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 3px;">https://ddfapi.realtor.ca/odata/v1/</code>
                </div>

                <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 0.5rem; padding: 0.75rem;">
                    <div style="font-weight: 700; color: #0F172A; margin-bottom: 0.2rem;">Official OAuth Scope</div>
                    <code style="color: #00AEEF; background: #F1F5F9; padding: 0.1rem 0.3rem; border-radius: 3px;">DDFApi_Read</code>
                </div>
            </div>
        </div>

    </div>
</x-filament-panels::page>
