<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        {{-- TOP BANNER + LIVE ACTIVE PREVIEWS --}}
        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 6px 24px rgba(3, 35, 75, 0.14); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.5rem;">
            <div style="flex: 1 1 320px;">
                <div style="display: inline-flex; align-items: center; gap: 0.45rem; background: rgba(0, 174, 239, 0.18); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.2rem 0.7rem; margin-bottom: 0.55rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.68rem; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; color: #38BDF8;">
                        HOUSING365 BRAND STUDIO
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    Internal &amp; Login Logo Switcher
                </h2>
                <p style="font-size: 0.83rem; color: #CBD5E1; margin: 0.35rem 0 0 0; max-width: 620px; line-height: 1.45;">
                    Store multiple company logos and switch instantaneously across <strong>CRM</strong>, <strong>CMS Admin</strong>, <strong>Tenant/Owner Portal</strong>, <strong>DigiSign Studio</strong>, and all <strong>Login Screens</strong>.
                </p>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 0.85rem;">
                <div style="background: #FFFFFF; border-radius: 0.85rem; padding: 0.65rem 0.9rem; min-width: 170px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.12);">
                    <div style="font-size: 0.62rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #64748B; margin-bottom: 0.35rem;">
                        Active Internal Logo
                    </div>
                    <img src="{{ $this->activeInternalLogo['url'] }}" alt="{{ $this->activeInternalLogo['name'] }}" style="height: 52px; width: auto; max-width: 150px; object-fit: contain; margin: 0 auto; display: block;">
                    <div style="font-size: 0.72rem; font-weight: 700; color: #03234B; margin-top: 0.35rem;">
                        {{ $this->activeInternalLogo['name'] }}
                    </div>
                </div>

                <div style="background: #FFFFFF; border-radius: 0.85rem; padding: 0.65rem 0.9rem; min-width: 170px; text-align: center; box-shadow: 0 2px 10px rgba(0,0,0,0.12);">
                    <div style="font-size: 0.62rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.06em; color: #64748B; margin-bottom: 0.35rem;">
                        Active Login Screen Logo
                    </div>
                    <img src="{{ $this->activeLoginLogo['url'] }}" alt="{{ $this->activeLoginLogo['name'] }}" style="height: 52px; width: auto; max-width: 150px; object-fit: contain; margin: 0 auto; display: block;">
                    <div style="font-size: 0.72rem; font-weight: 700; color: #03234B; margin-top: 0.35rem;">
                        {{ $activeLoginLogoId === '' ? 'Same as Internal' : $this->activeLoginLogo['name'] }}
                    </div>
                </div>
            </div>
        </div>

        {{-- STORED LOGO LIBRARY GRID --}}
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem; border-bottom: 1px solid #F1F5F9; padding-bottom: 0.9rem; margin-bottom: 1.25rem;">
                <div>
                    <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                        Stored Logos ({{ count($this->storedLogos) }})
                    </h3>
                    <p style="font-size: 0.78rem; color: #64748B; margin: 0.2rem 0 0 0;">
                        Click any logo below to activate it immediately for internal workspaces or login screens.
                    </p>
                </div>

                @if($activeLoginLogoId !== '')
                    <button type="button"
                            wire:click="selectLoginLogo('')"
                            style="background: #F1F5F9; color: #03234B; border: 1px solid #CBD5E1; border-radius: 0.5rem; padding: 0.45rem 0.85rem; font-size: 0.75rem; font-weight: 700; cursor: pointer;">
                        Sync Login Screens with Internal Logo
                    </button>
                @endif
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 1rem;">
                @foreach($this->storedLogos as $logo)
                    @php
                        $isInternal = $logo['id'] === $activeInternalLogoId;
                        $isLogin = ($activeLoginLogoId === '' ? $isInternal : $logo['id'] === $activeLoginLogoId);
                    @endphp
                    <div wire:key="logo-{{ $logo['id'] }}"
                         style="border: {{ $isInternal ? '2px solid #00AEEF' : '1px solid #E2E8F0' }}; background: {{ $isInternal ? '#F0F9FF' : '#FFFFFF' }}; border-radius: 0.9rem; padding: 1rem; display: flex; flex-direction: column; justify-content: space-between; gap: 0.85rem; transition: border-color 0.15s ease;">
                        <div>
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; margin-bottom: 0.65rem; min-height: 22px;">
                                <span style="font-size: 0.62rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em; padding: 0.18rem 0.5rem; border-radius: 9999px; background: {{ $logo['is_builtin'] ? '#F1F5F9' : '#EDE9FE' }}; color: {{ $logo['is_builtin'] ? '#475569' : '#6D28D9' }};">
                                    {{ $logo['is_builtin'] ? 'Preset' : 'Custom Upload' }}
                                </span>

                                <div style="display: flex; gap: 0.3rem; flex-wrap: wrap;">
                                    @if($isInternal)
                                        <span style="font-size: 0.62rem; font-weight: 800; text-transform: uppercase; padding: 0.18rem 0.5rem; border-radius: 9999px; background: #DCFCE7; color: #15803D;">
                                            Active Internal
                                        </span>
                                    @endif
                                    @if($isLogin && $activeLoginLogoId !== '')
                                        <span style="font-size: 0.62rem; font-weight: 800; text-transform: uppercase; padding: 0.18rem 0.5rem; border-radius: 9999px; background: #E0F2FE; color: #0369A1;">
                                            Login Override
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div style="height: 112px; background: #FFFFFF; border: 1px dashed #CBD5E1; border-radius: 0.75rem; display: flex; align-items: center; justify-content: center; padding: 0.75rem; overflow: hidden;">
                                <img src="{{ $logo['url'] }}"
                                     alt="{{ $logo['name'] }}"
                                     style="max-height: 92px; max-width: 100%; width: auto; object-fit: contain; display: block;">
                            </div>

                            <div style="margin-top: 0.7rem;">
                                <div style="font-size: 0.88rem; font-weight: 800; color: #03234B;">{{ $logo['name'] }}</div>
                                <div style="font-size: 0.74rem; color: #64748B; margin-top: 0.15rem;">{{ $logo['subtitle'] ?? '' }}</div>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 0.45rem; padding-top: 0.6rem; border-top: 1px solid #E2E8F0;">
                            <button type="button"
                                    wire:click="selectInternalLogo('{{ $logo['id'] }}')"
                                    @disabled($isInternal)
                                    style="width: 100%; padding: 0.5rem 0.75rem; border-radius: 0.55rem; font-size: 0.75rem; font-weight: 700; border: none; cursor: {{ $isInternal ? 'default' : 'pointer' }}; background: {{ $isInternal ? '#03234B' : '#00AEEF' }}; color: #FFFFFF;">
                                {{ $isInternal ? 'Selected for CRM / Portal / CMS' : 'Use as Internal Logo' }}
                            </button>

                            <div style="display: flex; gap: 0.4rem;">
                                <button type="button"
                                        wire:click="selectLoginLogo('{{ $logo['id'] }}')"
                                        style="flex: 1; padding: 0.42rem 0.6rem; border-radius: 0.5rem; font-size: 0.7rem; font-weight: 700; border: 1px solid #CBD5E1; background: #FFFFFF; color: #03234B; cursor: pointer;">
                                    Use on Login Screens
                                </button>

                                @if(! ($logo['is_builtin'] ?? true))
                                    <button type="button"
                                            wire:click="deleteCustomLogo('{{ $logo['id'] }}')"
                                            wire:confirm="Delete this uploaded logo from the library?"
                                            style="padding: 0.42rem 0.65rem; border-radius: 0.5rem; font-size: 0.7rem; font-weight: 700; border: 1px solid #FECACA; background: #FEF2F2; color: #B91C1C; cursor: pointer;">
                                        Delete
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- ADD / UPLOAD NEW LOGO FORM --}}
        <form wire:submit="uploadLogo" style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 4px rgba(0,0,0,0.03);">
            <div style="border-bottom: 1px solid #F1F5F9; padding-bottom: 0.85rem; margin-bottom: 1.25rem;">
                <h3 style="font-size: 1.05rem; font-weight: 800; color: #03234B; margin: 0;">
                    Add New Logo to Library
                </h3>
                <p style="font-size: 0.78rem; color: #64748B; margin: 0.2rem 0 0 0;">
                    Upload a PNG, JPG, SVG, or WebP logo (up to 4 MB). It will be saved to your Logo Library so you can switch between variants anytime.
                </p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; align-items: start;">
                <div>
                    <label for="newLogoName" style="display: block; font-size: 0.78rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">
                        Logo Name / Variant Label *
                    </label>
                    <input type="text"
                           id="newLogoName"
                           wire:model="newLogoName"
                           placeholder="e.g. Housing365 Gold Edition or Co-Brand Logo"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.6rem; padding: 0.6rem 0.8rem; font-size: 0.85rem; color: #0F172A;">
                    @error('newLogoName')
                        <div style="color: #DC2626; font-size: 0.72rem; font-weight: 600; margin-top: 0.25rem;">{{ $message }}</div>
                    @enderror
                </div>

                <div>
                    <label for="newLogoFile" style="display: block; font-size: 0.78rem; font-weight: 700; color: #1E293B; margin-bottom: 0.35rem;">
                        Logo Image File (PNG / JPG / SVG / WebP) *
                    </label>
                    <input type="file"
                           id="newLogoFile"
                           wire:model="newLogoFile"
                           accept=".png,.jpg,.jpeg,.svg,.webp"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.6rem; padding: 0.48rem 0.75rem; font-size: 0.8rem; background: #F8FAFC;">
                    <div wire:loading wire:target="newLogoFile" style="font-size: 0.72rem; color: #00AEEF; font-weight: 700; margin-top: 0.25rem;">
                        Uploading preview...
                    </div>
                    @error('newLogoFile')
                        <div style="color: #DC2626; font-size: 0.72rem; font-weight: 600; margin-top: 0.25rem;">{{ $message }}</div>
                    @enderror
                </div>

                @if($newLogoFile && str_starts_with((string) $newLogoFile->getMimeType(), 'image/'))
                    <div style="background: #F8FAFC; border: 1px dashed #94A3B8; border-radius: 0.65rem; padding: 0.65rem; text-align: center;">
                        <div style="font-size: 0.65rem; font-weight: 700; text-transform: uppercase; color: #64748B; margin-bottom: 0.3rem;">Upload Preview</div>
                        <img src="{{ $newLogoFile->temporaryUrl() }}" alt="Preview" style="max-height: 76px; width: auto; margin: 0 auto; display: block; object-fit: contain;">
                    </div>
                @endif
            </div>

            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem; margin-top: 1.25rem; padding-top: 1rem; border-top: 1px solid #F1F5F9;">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; font-size: 0.82rem; font-weight: 600; color: #334155; cursor: pointer;">
                    <input type="checkbox" wire:model="activateImmediately" style="width: 1rem; height: 1rem; accent-color: #00AEEF;">
                    <span>Activate immediately across CMS, CRM, Portal &amp; Login screens</span>
                </label>

                <button type="submit"
                        style="background: #03234B; color: #FFFFFF; border: none; border-radius: 0.6rem; padding: 0.65rem 1.35rem; font-size: 0.82rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 0.5rem;">
                    <span>Save &amp; Add to Logo Library</span>
                </button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
