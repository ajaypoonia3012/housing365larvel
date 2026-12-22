<div style="display:flex; flex-direction:column; gap:0.75rem;">
    <div style="font-size:0.8rem; color:#475569;">
        Share these unique signing links directly with each recipient or use <strong>Resend</strong> to email them:
    </div>
    @foreach($envelope->recipients as $rec)
        @php $url = route('esign.sign.show', $rec->signing_token); @endphp
        <div style="border:1px solid #E2E8F0; border-radius:0.75rem; padding:0.75rem; background:#F8FAFC;">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.35rem;">
                <div style="font-size:0.85rem; font-weight:700; color:#03234B;">
                    #{{ $rec->signing_order }} {{ $rec->name }} ({{ $rec->role_label }})
                </div>
                <span style="font-size:0.7rem; font-weight:700; padding:0.15rem 0.5rem; border-radius:9999px; background:#E0F2FE; color:#0369A1;">
                    {{ strtoupper($rec->status) }}
                </span>
            </div>
            <div style="font-size:0.75rem; color:#64748B; margin-bottom:0.45rem;">{{ $rec->email }}</div>
            <div style="display:flex; align-items:center; gap:0.5rem;">
                <input type="text" readonly value="{{ $url }}" onclick="this.select()" style="flex:1; font-size:0.74rem; padding:0.4rem 0.6rem; border:1px solid #CBD5E1; border-radius:0.45rem; background:#FFFFFF;">
                <button type="button" onclick="navigator.clipboard.writeText('{{ $url }}'); this.textContent='Copied!';" style="padding:0.4rem 0.75rem; border:none; border-radius:0.45rem; background:#00AEEF; color:#FFFFFF; font-size:0.74rem; font-weight:700; cursor:pointer;">
                    Copy
                </button>
                <a href="{{ $url }}" target="_blank" style="padding:0.4rem 0.75rem; border:1px solid #CBD5E1; border-radius:0.45rem; background:#FFFFFF; color:#03234B; font-size:0.74rem; font-weight:700; text-decoration:none;">
                    Open
                </a>
            </div>
        </div>
    @endforeach
</div>
