<div style="display:flex; flex-direction:column; gap:0.85rem; font-size:0.82rem; color:#1E293B;">
    <div style="padding:0.75rem; border-radius:0.65rem; background:#ECFDF5; border:1px solid #A7F3D0;">
        <strong>Tamper-Proof Raw Submission Snapshot</strong><br>
        <span style="font-size:0.75rem; color:#065F46;">
            Signed Electronically by: <strong>{{ $application->applicant_signature_text ?? 'N/A' }}</strong>
            @if($application->applicant_signed_at)
                on {{ $application->applicant_signed_at->format('M d, Y h:i A') }}
            @endif
            @if($application->applicant_signed_ip)
                (IP: {{ $application->applicant_signed_ip }})
            @endif
        </span>
    </div>

    @if(!empty($application->raw_snapshot))
        <div style="border:1px solid #E2E8F0; border-radius:0.65rem; padding:0.85rem; background:#F8FAFC;">
            <table style="width:100%; border-collapse:collapse; font-size:0.78rem;">
                @foreach($application->raw_snapshot as $key => $val)
                    <tr style="border-bottom:1px solid #E2E8F0;">
                        <td style="padding:0.35rem 0.5rem; font-weight:700; color:#475569; width:35%; text-transform:capitalize;">
                            {{ str_replace('_', ' ', $key) }}
                        </td>
                        <td style="padding:0.35rem 0.5rem; color:#0F172A;">
                            {{ is_array($val) ? json_encode($val) : (is_bool($val) ? ($val ? 'Yes' : 'No') : ($val ?? '—')) }}
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>
    @else
        <div style="color:#64748B;">No raw snapshot captured (application was created manually in CRM).</div>
    @endif
</div>
