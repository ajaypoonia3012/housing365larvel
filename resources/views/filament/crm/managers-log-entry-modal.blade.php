<div style="display:flex; flex-direction:column; gap:1rem; font-size:0.85rem; color:#1E293B;">
    <div style="padding:0.85rem; border-radius:0.65rem; background:#F8FAFC; border:1px solid #E2E8F0;">
        <div style="font-size:0.72rem; font-weight:700; text-transform:uppercase; color:#64748B; margin-bottom:0.35rem;">
            Locked Timestamp: {{ $log->logged_at?->format('M d, Y h:i:s A') }} &bull; Author: {{ $log->author?->name ?? 'System' }}
        </div>
        <div style="white-space:pre-wrap; line-height:1.5;">{{ $log->entry_body }}</div>
        <div style="margin-top:0.65rem; padding-top:0.5rem; border-top:1px dashed #CBD5E1; font-family:monospace; font-size:0.7rem; color:#475569; word-break:break-all;">
            SHA-256 Integrity Seal: {{ $log->entry_hash }}
        </div>
    </div>

    @if($log->addenda->isNotEmpty())
        <div style="font-size:0.75rem; font-weight:800; text-transform:uppercase; color:#03234B;">Follow-Up Addenda</div>
        @foreach($log->addenda as $addendum)
            <div style="padding:0.75rem; border-radius:0.65rem; background:#F0F9FF; border:1px solid #BAE6FD;">
                <div style="font-size:0.7rem; font-weight:700; color:#0369A1; margin-bottom:0.25rem;">
                    {{ $addendum->logged_at?->format('M d, Y h:i A') }} &bull; {{ $addendum->author?->name ?? 'Staff' }}
                </div>
                <div style="white-space:pre-wrap;">{{ $addendum->entry_body }}</div>
            </div>
        @endforeach
    @endif
</div>
