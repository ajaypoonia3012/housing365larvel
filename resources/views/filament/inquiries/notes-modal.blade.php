<div class="space-y-4 py-2">
    @php
        $notes = $inquiry->notes()->latest()->get();
    @endphp

    @if($notes->isEmpty())
        <div class="rounded-xl border border-dashed border-slate-200 p-8 text-center bg-slate-50">
            <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400 mb-2">
                <i class="fa-regular fa-note-sticky text-base"></i>
            </div>
            <p class="text-sm font-semibold text-slate-700">No notes recorded yet</p>
            <p class="text-xs text-slate-400 mt-1">Use the "Add Note" button to log phone call updates, follow-ups, or showing outcomes.</p>
        </div>
    @else
        <div class="relative border-l-2 border-brand-cyan/30 ml-3 space-y-5 pl-4">
            @foreach($notes as $note)
                <div class="relative">
                    <!-- Dot Indicator -->
                    <span class="absolute -left-[23px] top-1.5 h-3 w-3 rounded-full border-2 border-white bg-brand-cyan shadow-sm"></span>

                    <div class="rounded-xl border border-slate-100 bg-white p-4 shadow-sm hover:border-slate-200 transition">
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-2 pb-2 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-xs text-brand-navy">{{ $note->author_name }}</span>
                                @if(!empty($note->stage_at_time))
                                    <span class="inline-flex items-center rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-600">
                                        Stage: {{ ucfirst(str_replace('_', ' ', $note->stage_at_time)) }}
                                    </span>
                                @endif
                            </div>
                            <span class="text-[11px] text-slate-400" title="{{ $note->created_at->format('M d, Y h:i A') }}">
                                {{ $note->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <p class="text-xs leading-relaxed text-slate-700 whitespace-pre-wrap">{{ $note->note }}</p>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
