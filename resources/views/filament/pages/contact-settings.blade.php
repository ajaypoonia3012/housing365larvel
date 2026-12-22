<x-filament-panels::page>
    <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">

        <div style="background: linear-gradient(135deg, #03234B 0%, #0D3261 100%); border-radius: 1rem; padding: 1.5rem 1.75rem; color: #FFFFFF; box-shadow: 0 4px 20px rgba(3, 35, 75, 0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(0, 174, 239, 0.2); border: 1px solid rgba(0, 174, 239, 0.4); border-radius: 9999px; padding: 0.25rem 0.75rem; margin-bottom: 0.5rem;">
                    <span style="width: 6px; height: 6px; border-radius: 9999px; background: #00AEEF;"></span>
                    <span style="font-size: 0.7rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.08em; color: #00AEEF;">
                        HOUSING365 GLOBAL CONTACT CONTROL
                    </span>
                </div>
                <h2 style="font-size: 1.35rem; font-weight: 800; margin: 0; color: #FFFFFF;">
                    Company Phone, WhatsApp &amp; Office Address
                </h2>
                <p style="font-size: 0.825rem; color: #CBD5E1; margin: 0.35rem 0 0 0; max-width: 680px; line-height: 1.45;">
                    Updating values here immediately updates the Hero bar, Contact page, FAQs, WhatsApp Concierge widget, Blog CTAs, Mobile call button, and Footer across the entire platform.
                </p>
            </div>

            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <a href="{{ route('contact') }}" target="_blank"
                   style="background: rgba(255,255,255,0.12); color: #FFFFFF; font-size: 0.75rem; font-weight: 700; padding: 0.55rem 1rem; border-radius: 0.5rem; text-decoration: none; border: 1px solid rgba(255,255,255,0.2); display: inline-flex; align-items: center; gap: 0.45rem;">
                    <span>Preview /contact</span>
                    <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 10px;"></i>
                </a>
            </div>
        </div>

        <!-- Phone & WhatsApp Card -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03); display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
            <div>
                <label for="contact_phone" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                    Primary Contact Phone *
                </label>
                <input id="contact_phone" type="text" wire:model="contact_phone" placeholder="+1 (417) 804-3904"
                       style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                @error('contact_phone') <p style="color:#DC2626; font-size:0.75rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
                <p style="font-size: 0.72rem; color: #64748B; margin: 0.35rem 0 0 0;">Used in hero, footer, contact cards, emergency FAQ, mobile call bar, and blog CTAs.</p>
            </div>

            <div>
                <label for="whatsapp_number" style="display: flex; align-items: center; justify-content: space-between; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                    <span>WhatsApp Number *</span>
                    <button type="button" wire:click="syncWhatsAppWithPrimaryPhone" style="font-size: 0.7rem; font-weight: 700; color: #00AEEF; background: transparent; border: none; cursor: pointer; text-decoration: underline;">
                        Copy from Primary Phone
                    </button>
                </label>
                <input id="whatsapp_number" type="text" wire:model="whatsapp_number" placeholder="+1 (417) 804-3904"
                       style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                @error('whatsapp_number') <p style="color:#DC2626; font-size:0.75rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
                <p style="font-size: 0.72rem; color: #64748B; margin: 0.35rem 0 0 0;">Normalized automatically to <code>wa.me/{{ \App\Core\Models\Setting::whatsappDigits($whatsapp_number) }}</code>.</p>
            </div>

            <div>
                <label for="contact_phone_alt" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                    Secondary Phone (Optional)
                </label>
                <input id="contact_phone_alt" type="text" wire:model="contact_phone_alt" placeholder="Leave blank to show only Primary Phone"
                       style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                @error('contact_phone_alt') <p style="color:#DC2626; font-size:0.75rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="contact_email" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                    Public Contact Email *
                </label>
                <input id="contact_email" type="email" wire:model="contact_email" placeholder="contact@housing365.ca"
                       style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                @error('contact_email') <p style="color:#DC2626; font-size:0.75rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
            </div>
        </div>

        <!-- Office Address & WhatsApp Display Card -->
        <div style="background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 1px 3px rgba(0,0,0,0.03); display: flex; flex-direction: column; gap: 1.25rem;">
            <div>
                <label for="office_address" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                    Company / Head Office Address *
                </label>
                <input id="office_address" type="text" wire:model="office_address" placeholder="1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada"
                       style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                @error('office_address') <p style="color:#DC2626; font-size:0.75rem; margin-top:0.25rem;">{{ $message }}</p> @enderror
                <p style="font-size: 0.72rem; color: #64748B; margin: 0.35rem 0 0 0;">Used across Homepage hero strip, Global Footer, Contact page Head Office card, and legal correspondence FAQ.</p>
            </div>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem; align-items: end;">
                <div>
                    <label for="whatsapp_agent_name" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                        WhatsApp Concierge Display Name *
                    </label>
                    <input id="whatsapp_agent_name" type="text" wire:model="whatsapp_agent_name"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                </div>

                <div>
                    <label for="footer_copyright" style="display: block; font-size: 0.8rem; font-weight: 700; color: #03234B; margin-bottom: 0.4rem;">
                        Footer Copyright Text
                    </label>
                    <input id="footer_copyright" type="text" wire:model="footer_copyright"
                           style="width: 100%; border: 1px solid #CBD5E1; border-radius: 0.625rem; padding: 0.65rem 0.85rem; font-size: 0.875rem; color: #0F172A;">
                </div>
            </div>

            <label style="display: inline-flex; align-items: center; gap: 0.6rem; cursor: pointer; font-size: 0.85rem; font-weight: 600; color: #0F172A;">
                <input type="checkbox" wire:model="whatsapp_enabled" style="width: 1rem; height: 1rem; accent-color: #00AEEF;">
                <span>Enable Floating WhatsApp Chat Widget &amp; Direct WhatsApp Contact Links</span>
            </label>
        </div>

        <div style="display: flex; justify-content: flex-end; gap: 0.75rem;">
            <button type="submit"
                    style="background: #00AEEF; color: #FFFFFF; font-size: 0.85rem; font-weight: 700; padding: 0.75rem 1.5rem; border-radius: 0.75rem; border: none; cursor: pointer; box-shadow: 0 6px 18px rgba(0, 174, 239, 0.25);">
                Save Contact &amp; Address Settings
            </button>
        </div>
    </form>
</x-filament-panels::page>
