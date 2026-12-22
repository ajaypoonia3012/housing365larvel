<x-filament-panels::page>
    <style>
        .h365-kanban-wrap {
            display: flex;
            flex-direction: column;
            gap: 1.25rem;
        }
        .h365-kanban-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.875rem;
            padding: 0.75rem 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        }
        .h365-kanban-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            background: #F1F5F9;
            padding: 0.3rem;
            border-radius: 0.75rem;
        }
        .h365-kanban-tab {
            border: none;
            background: transparent;
            color: #475569;
            font-size: 0.8rem;
            font-weight: 700;
            padding: 0.5rem 0.95rem;
            border-radius: 0.55rem;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .h365-kanban-tab:hover {
            color: #03234B;
            background: rgba(255, 255, 255, 0.6);
        }
        .h365-kanban-tab.is-active {
            background: #00AEEF;
            color: #FFFFFF;
            box-shadow: 0 2px 8px rgba(0, 174, 239, 0.28);
        }
        .h365-kanban-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(220px, 1fr));
            gap: 1rem;
            overflow-x: auto;
            padding-bottom: 0.5rem;
            align-items: start;
        }
        .h365-kanban-col {
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            border-radius: 0.875rem;
            padding: 0.85rem;
            min-height: 360px;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .h365-kanban-col-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.5rem;
            padding-bottom: 0.65rem;
            border-bottom: 2px solid #E2E8F0;
        }
        .h365-kanban-col-title {
            font-size: 0.72rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #03234B;
        }
        .h365-kanban-count {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 1.5rem;
            height: 1.5rem;
            padding: 0 0.45rem;
            border-radius: 9999px;
            background: #FFFFFF;
            border: 1px solid #CBD5E1;
            font-size: 0.72rem;
            font-weight: 800;
            color: #03234B;
        }
        .h365-kanban-cards {
            display: flex;
            flex-direction: column;
            gap: 0.7rem;
            flex: 1;
        }
        .h365-kanban-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            padding: 0.85rem;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }
        .h365-kanban-card:hover {
            transform: translateY(-1px);
            border-color: rgba(0, 174, 239, 0.45);
            box-shadow: 0 6px 14px rgba(3, 35, 75, 0.08);
        }
        .h365-kanban-card-top {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.5rem;
        }
        .h365-kanban-card-title {
            font-size: 0.85rem;
            font-weight: 700;
            color: #03234B;
            text-decoration: none;
            line-height: 1.3;
        }
        .h365-kanban-card-title:hover {
            color: #00AEEF;
        }
        .h365-kanban-badge {
            flex-shrink: 0;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.2rem 0.45rem;
            border-radius: 0.4rem;
            background: rgba(0, 174, 239, 0.1);
            color: #0088CC;
            border: 1px solid rgba(0, 174, 239, 0.2);
            white-space: nowrap;
        }
        .h365-kanban-sub {
            font-size: 0.75rem;
            color: #475569;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .h365-kanban-meta {
            font-size: 0.7rem;
            color: #94A3B8;
        }
        .h365-kanban-foot {
            margin-top: 0.25rem;
            padding-top: 0.5rem;
            border-top: 1px solid #F1F5F9;
            display: flex;
            justify-content: flex-end;
        }
        .h365-kanban-move {
            border: none;
            background: rgba(0, 174, 239, 0.08);
            color: #0088CC;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.3rem 0.6rem;
            border-radius: 0.45rem;
            cursor: pointer;
            transition: background 0.15s ease, color 0.15s ease;
        }
        .h365-kanban-move:hover {
            background: #00AEEF;
            color: #FFFFFF;
        }
        .h365-kanban-empty {
            text-align: center;
            padding: 2.25rem 0.75rem;
            font-size: 0.75rem;
            color: #94A3B8;
            border: 1px dashed #CBD5E1;
            border-radius: 0.65rem;
            background: rgba(255, 255, 255, 0.55);
        }
    </style>

    <div class="h365-kanban-wrap">
        <div class="h365-kanban-toolbar">
            <div class="h365-kanban-tabs">
                <button
                    type="button"
                    wire:click="setBoard('applications')"
                    class="h365-kanban-tab {{ $board === 'applications' ? 'is-active' : '' }}">
                    Rental Applications
                </button>
                <button
                    type="button"
                    wire:click="setBoard('transactions')"
                    class="h365-kanban-tab {{ $board === 'transactions' ? 'is-active' : '' }}">
                    SkySlope Transactions
                </button>
                <button
                    type="button"
                    wire:click="setBoard('inquiries')"
                    class="h365-kanban-tab {{ $board === 'inquiries' ? 'is-active' : '' }}">
                    Website Leads
                </button>
            </div>

            <div style="display: flex; align-items: center; gap: 0.5rem;">
                @if($board === 'applications')
                    <a href="{{ url('/crm/rental-applications/create') }}" style="font-size: 0.75rem; font-weight: 700; color: #FFFFFF; background: #00AEEF; padding: 0.45rem 0.85rem; border-radius: 0.5rem; text-decoration: none;">
                        + New Application
                    </a>
                @elseif($board === 'transactions')
                    <a href="{{ url('/crm/crm-transactions/create') }}" style="font-size: 0.75rem; font-weight: 700; color: #FFFFFF; background: #00AEEF; padding: 0.45rem 0.85rem; border-radius: 0.5rem; text-decoration: none;">
                        + New Transaction
                    </a>
                @endif
            </div>
        </div>

        <div class="h365-kanban-grid" style="grid-template-columns: repeat({{ max(1, count($this->columns)) }}, minmax(230px, 1fr));">
            @foreach($this->columns as $colIdx => $column)
                @php
                    $nextCol = $this->columns[$colIdx + 1] ?? null;
                @endphp
                <div class="h365-kanban-col">
                    <div class="h365-kanban-col-head">
                        <span class="h365-kanban-col-title">{{ $column['label'] }}</span>
                        <span class="h365-kanban-count">{{ count($column['cards']) }}</span>
                    </div>

                    <div class="h365-kanban-cards">
                        @forelse($column['cards'] as $card)
                            <div class="h365-kanban-card">
                                <div class="h365-kanban-card-top">
                                    <a href="{{ $card['url'] }}" class="h365-kanban-card-title">
                                        {{ $card['title'] }}
                                    </a>
                                    <span class="h365-kanban-badge">{{ $card['badge'] }}</span>
                                </div>
                                <div class="h365-kanban-sub">{{ $card['subtitle'] }}</div>
                                <div class="h365-kanban-meta">{{ $card['meta'] }}</div>

                                @if($nextCol)
                                    <div class="h365-kanban-foot">
                                        @if($board === 'applications')
                                            <button type="button" wire:click="moveApplicationStage({{ $card['id'] }}, '{{ $nextCol['key'] }}')" class="h365-kanban-move">
                                                Move to {{ $nextCol['label'] }} &rarr;
                                            </button>
                                        @elseif($board === 'transactions')
                                            <button type="button" wire:click="moveTransactionStage({{ $card['id'] }}, '{{ $nextCol['key'] }}')" class="h365-kanban-move">
                                                Move to {{ $nextCol['label'] }} &rarr;
                                            </button>
                                        @else
                                            <button type="button" wire:click="moveInquiryStage({{ $card['id'] }}, '{{ $nextCol['key'] }}')" class="h365-kanban-move">
                                                Move to {{ $nextCol['label'] }} &rarr;
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div class="h365-kanban-empty">No records in this stage</div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
