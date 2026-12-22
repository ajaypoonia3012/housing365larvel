<x-filament-panels::page>
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.75rem; margin-bottom:0.85rem;">
        <div style="font-size:0.82rem; color:#475569;">
            View synced emails, notices, and direct messages with Housing365 management.
        </div>
        <button type="button"
                wire:click="$set('showNewModal', true)"
                style="background:#00AEEF; color:#FFFFFF; border:none; border-radius:0.55rem; padding:0.5rem 1rem; font-size:0.78rem; font-weight:800; cursor:pointer;">
            + Message Management
        </button>
    </div>

    {{-- Instant Scoped Portal AI Concierge --}}
    <div style="background:linear-gradient(135deg,#F8FAFF,#F0F9FF); border:1px solid #C7D2FE; border-radius:0.85rem; padding:0.85rem 1rem; margin-bottom:0.85rem;">
        <form wire:submit="askPortalAi" style="display:flex; gap:0.5rem; align-items:center; flex-wrap:wrap;">
            <span style="font-size:0.75rem; font-weight:800; color:#312E81;">&#10024; Instant Portal AI Help</span>
            <input type="text"
                   wire:model="portalAiQuestion"
                   placeholder="Ask about your lease status, rent balance, statements, or open maintenance tickets..."
                   style="flex:1; min-width:220px; background:#FFFFFF; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.42rem 0.7rem; font-size:0.78rem;">
            <button type="submit"
                    wire:loading.attr="disabled"
                    wire:target="askPortalAi"
                    style="background:#312E81; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.45rem 0.9rem; font-size:0.76rem; font-weight:700; cursor:pointer;">
                <span wire:loading.remove wire:target="askPortalAi">Ask AI</span>
                <span wire:loading wire:target="askPortalAi">Checking...</span>
            </button>
        </form>
        @error('portalAiQuestion') <div style="color:#DC2626;font-size:0.72rem;margin-top:0.3rem;">{{ $message }}</div> @enderror
        @if($portalAiAnswer !== '')
            <div style="margin-top:0.55rem; background:#FFFFFF; border:1px solid #E0E7FF; border-radius:0.55rem; padding:0.65rem 0.8rem; font-size:0.8rem; color:#1E293B; line-height:1.5; white-space:pre-line;">
                {{ $portalAiAnswer }}
            </div>
        @endif
    </div>

    <div style="display:grid; grid-template-columns:300px minmax(0, 1fr); min-height:540px; background:#FFFFFF; border:1px solid #E2E8F0; border-radius:1rem; overflow:hidden;">
        <aside style="border-right:1px solid #E2E8F0; overflow-y:auto; max-height:640px;">
            @forelse($this->threads as $t)
                <div wire:key="pt-{{ $t->id }}"
                     wire:click="selectThread({{ $t->id }})"
                     style="padding:0.85rem 1rem; border-bottom:1px solid #F1F5F9; cursor:pointer; background:{{ (int) $selectedThreadId === $t->id ? '#F0F9FF' : '#FFFFFF' }}; border-left:{{ (int) $selectedThreadId === $t->id ? '3px solid #00AEEF' : 'none' }};">
                    <div style="font-size:0.8rem; font-weight:800; color:#03234B;">{{ $t->subject }}</div>
                    <div style="font-size:0.72rem; color:#64748B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:0.2rem;">{{ $t->snippet }}</div>
                    <div style="font-size:0.68rem; color:#94A3B8; margin-top:0.25rem;">{{ $t->last_message_at?->format('M d, Y h:i A') }}</div>
                </div>
            @empty
                <div style="padding:2rem 1rem; text-align:center; font-size:0.8rem; color:#64748B;">
                    No messages yet.
                </div>
            @endforelse
        </aside>

        <section style="display:flex; flex-direction:column; max-height:640px;">
            @php $active = $this->selectedThread; @endphp
            @if($active)
                <div style="padding:1rem 1.25rem; border-bottom:1px solid #E2E8F0;">
                    <h3 style="margin:0; font-size:1rem; font-weight:800; color:#03234B;">{{ $active->subject }}</h3>
                    <div style="font-size:0.74rem; color:#64748B; margin-top:0.2rem;">
                        @if($active->property) {{ $active->property->title }} &bull; @endif
                        @if($active->lease) Lease {{ $active->lease->lease_number }} &bull; @endif
                        @if($active->workOrder) Ticket {{ $active->workOrder->ticket_number }} @endif
                    </div>
                </div>

                <div style="flex:1; overflow-y:auto; padding:1rem 1.25rem; background:#F8FAFC; display:flex; flex-direction:column; gap:0.75rem;">
                    @foreach($active->messages as $msg)
                        <div style="background:#FFFFFF; border:1px solid #E2E8F0; border-radius:0.7rem; padding:0.85rem 1rem;">
                            <div style="display:flex; justify-content:space-between; font-size:0.75rem; margin-bottom:0.35rem;">
                                <strong style="color:#03234B;">{{ $msg->from_name ?: $msg->from_email }}</strong>
                                <span style="color:#64748B;">{{ ($msg->sent_at ?? $msg->received_at ?? $msg->created_at)?->format('M d, Y h:i A') }}</span>
                            </div>
                            <div style="font-size:0.82rem; color:#1E293B; line-height:1.5; white-space:pre-line;">{{ $msg->body_text }}</div>
                        </div>
                    @endforeach
                </div>

                <form wire:submit="sendReply" style="padding:0.9rem 1.25rem; border-top:1px solid #E2E8F0; background:#FFFFFF;">
                    <textarea wire:model="replyBody" rows="3" placeholder="Reply to Housing365..." style="width:100%; border:1px solid #CBD5E1; border-radius:0.55rem; padding:0.5rem 0.7rem; font-size:0.8rem; margin-bottom:0.5rem;"></textarea>
                    @error('replyBody') <div style="color:#DC2626;font-size:0.72rem;margin-bottom:0.35rem;">{{ $message }}</div> @enderror
                    <div style="display:flex; justify-content:flex-end;">
                        <button type="submit" style="background:#03234B; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.5rem 1.1rem; font-size:0.78rem; font-weight:700; cursor:pointer;">Send Reply &rarr;</button>
                    </div>
                </form>
            @else
                <div style="flex:1; display:flex; align-items:center; justify-content:center; color:#64748B; font-size:0.85rem;">
                    Select a thread or start a new message with Housing365.
                </div>
            @endif
        </section>
    </div>

    @if($showNewModal)
        <div style="position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem;">
            <div style="background:#FFFFFF; border-radius:1rem; width:100%; max-width:520px; padding:1.5rem; box-shadow:0 24px 50px rgba(15,23,42,0.25);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <h3 style="margin:0; font-size:1.05rem; font-weight:800; color:#03234B;">Message Housing365 Team</h3>
                    <button type="button" wire:click="$set('showNewModal', false)" style="border:none; background:#F1F5F9; border-radius:0.45rem; padding:0.35rem 0.65rem; font-weight:700; cursor:pointer;">&times;</button>
                </div>
                <form wire:submit="createMessage" style="display:flex; flex-direction:column; gap:0.75rem;">
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Subject *</label>
                        <input type="text" wire:model="newSubject" required style="width:100%; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.7rem; font-size:0.82rem;">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Message *</label>
                        <textarea wire:model="newBody" rows="5" required style="width:100%; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.7rem; font-size:0.82rem;"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                        <button type="button" wire:click="$set('showNewModal', false)" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.9rem; font-size:0.78rem; font-weight:700; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#00AEEF; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.5rem 1.15rem; font-size:0.78rem; font-weight:800; cursor:pointer;">Send Message</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
