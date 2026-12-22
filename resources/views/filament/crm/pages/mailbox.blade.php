<x-filament-panels::page>
    <style>
        .h365-mail-shell {
            display: grid;
            grid-template-columns: 205px 320px minmax(0, 1fr);
            height: calc(100vh - 12.25rem);
            min-height: 540px;
            max-height: 820px;
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(3, 35, 75, 0.05);
        }
        @media (max-width: 1180px) {
            .h365-mail-shell { grid-template-columns: 1fr; height: auto; max-height: none; }
        }
        .mail-col-nav {
            background: #F8FAFC;
            border-right: 1px solid #E2E8F0;
            padding: 0.85rem;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            overflow-y: auto;
        }
        .mail-compose-btn {
            width: 100%;
            background: #00AEEF;
            color: #FFFFFF;
            border: none;
            border-radius: 0.65rem;
            padding: 0.6rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 800;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            box-shadow: 0 2px 8px rgba(0, 174, 239, 0.25);
        }
        .mail-compose-btn:hover { background: #0096C7; }
        .mail-folder-btn {
            width: 100%;
            background: transparent;
            border: none;
            border-radius: 0.55rem;
            padding: 0.45rem 0.65rem;
            font-size: 0.79rem;
            font-weight: 600;
            color: #475569;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: space-between;
            text-align: left;
        }
        .mail-folder-btn.is-active {
            background: #E0F2FE;
            color: #03234B;
            font-weight: 800;
        }
        .mail-count-pill {
            font-size: 0.66rem;
            font-weight: 800;
            padding: 0.08rem 0.45rem;
            border-radius: 9999px;
            background: #E2E8F0;
            color: #334155;
        }
        .mail-folder-btn.is-active .mail-count-pill { background: #00AEEF; color: #FFFFFF; }
        .mail-col-list {
            border-right: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }
        .mail-list-head {
            padding: 0.75rem;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            background: #FFFFFF;
            flex-shrink: 0;
        }
        .mail-role-pills { display: flex; flex-wrap: wrap; gap: 0.28rem; }
        .mail-role-pill {
            border: 1px solid #CBD5E1;
            background: #F8FAFC;
            color: #475569;
            font-size: 0.67rem;
            font-weight: 700;
            padding: 0.2rem 0.5rem;
            border-radius: 9999px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        .mail-role-pill:hover { border-color: #94A3B8; color: #03234B; }
        .mail-role-pill.is-active {
            background: #03234B;
            border-color: #03234B;
            color: #FFFFFF;
        }
        .mail-role-pill.is-amber {
            background: #FEF3C7;
            border-color: #F59E0B;
            color: #92400E;
        }
        .mail-threads-scroll { overflow-y: auto; flex: 1; min-height: 0; }
        .mail-thread-row {
            padding: 0.75rem 0.85rem;
            border-bottom: 1px solid #F1F5F9;
            cursor: pointer;
            transition: background 0.12s;
        }
        .mail-thread-row:hover { background: #F8FAFC; }
        .mail-thread-row.is-selected { background: #F0F9FF; border-left: 3px solid #00AEEF; }
        .mail-thread-row.is-unread { background: #FAFDFEFF; }
        .mail-col-detail {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 265px;
            min-height: 0;
            overflow: hidden;
        }
        @media (max-width: 1380px) {
            .mail-col-detail { grid-template-columns: 1fr; }
        }
        .mail-convo-pane {
            display: flex;
            flex-direction: column;
            min-width: 0;
            min-height: 0;
            overflow: hidden;
        }
        .mail-convo-head {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            gap: 0.55rem;
            flex-shrink: 0;
            background: #FFFFFF;
        }
        .mail-messages-scroll {
            flex: 1;
            min-height: 0;
            overflow-y: auto;
            padding: 0.85rem 1rem;
            background: #F8FAFC;
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
        }
        .mail-bubble {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.75rem;
            padding: 0.8rem 0.95rem;
        }
        .mail-bubble.is-outbound { border-left: 3px solid #00AEEF; }
        .mail-bubble.is-inbound { border-left: 3px solid #10B981; }
        .mail-bubble.is-internal {
            background: #FFFBEB;
            border-color: #FDE68A;
            border-left: 3px solid #F59E0B;
        }
        .mail-reply-box {
            padding: 0.75rem 1rem;
            border-top: 1px solid #E2E8F0;
            background: #FFFFFF;
            flex-shrink: 0;
        }
        .mail-reply-box.is-note-mode {
            background: #FFFDF5;
            border-top-color: #FCD34D;
        }
        .mail-context-pane {
            border-left: 1px solid #E2E8F0;
            background: #F8FAFC;
            padding: 0.85rem;
            overflow-y: auto;
            min-height: 0;
            display: flex;
            flex-direction: column;
            gap: 0.65rem;
        }
        .mail-inp {
            width: 100%;
            border: 1px solid #CBD5E1;
            border-radius: 0.5rem;
            padding: 0.4rem 0.6rem;
            font-size: 0.76rem;
            color: #0F172A;
            background: #FFFFFF;
        }
        .mail-badge {
            display: inline-block;
            font-size: 0.6rem;
            font-weight: 800;
            text-transform: uppercase;
            padding: 0.12rem 0.42rem;
            border-radius: 9999px;
        }
        .mail-ctx-card {
            background: #FFFFFF;
            border: 1px solid #E2E8F0;
            border-radius: 0.65rem;
            padding: 0.65rem 0.75rem;
            font-size: 0.72rem;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }
        .mail-att-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-size: 0.69rem;
            padding: 0.25rem 0.55rem;
            border-radius: 0.45rem;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            color: #03234B;
        }
    </style>

    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.6rem; margin-bottom:0.65rem;">
        <div style="font-size:0.78rem; color:#475569;">
            Synced <strong>Tenant</strong>, <strong>Owner</strong> &amp; <strong>Vendor</strong> communications linked across Contacts, Units, Leases, Work Orders &amp; SkySlope.
        </div>
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="{{ url('/crm/crm-mail-accounts') }}"
               style="font-size:0.74rem; font-weight:700; color:#03234B; background:#FFFFFF; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.4rem 0.8rem; text-decoration:none;">
                Configure SMTP / IMAP Accounts
            </a>
            <button type="button"
                    wire:click="syncAllAccounts"
                    style="font-size:0.74rem; font-weight:700; color:#FFFFFF; background:#03234B; border:none; border-radius:0.5rem; padding:0.4rem 0.85rem; cursor:pointer;">
                <span wire:loading.remove wire:target="syncAllAccounts">Sync Inbox Now</span>
                <span wire:loading wire:target="syncAllAccounts">Syncing...</span>
            </button>
        </div>
    </div>

    <div class="h365-mail-shell">
        {{-- PANE 1: FOLDERS & CONNECTED ACCOUNTS --}}
        <aside class="mail-col-nav">
            <button type="button" wire:click="openCompose" class="mail-compose-btn">
                + Compose Email
            </button>

            <div style="display:flex; flex-direction:column; gap:0.18rem;">
                @foreach([
                    ['inbox', 'Inbox', $this->folderCounts['inbox_unread'] > 0 ? $this->folderCounts['inbox_unread'] . ' new' : $this->folderCounts['inbox']],
                    ['portal', 'Portal Messages', $this->folderCounts['portal']],
                    ['sent', 'Sent & Automated', $this->folderCounts['sent']],
                    ['starred', 'Starred', $this->folderCounts['starred']],
                    ['archived', 'Archived', $this->folderCounts['archived']],
                    ['trash', 'Trash', $this->folderCounts['trash']],
                ] as [$key, $label, $badge])
                    <button type="button"
                            wire:click="setFolder('{{ $key }}')"
                            class="mail-folder-btn {{ $folder === $key ? 'is-active' : '' }}">
                        <span>{{ $label }}</span>
                        <span class="mail-count-pill">{{ $badge }}</span>
                    </button>
                @endforeach
            </div>

            <div style="border-top:1px solid #E2E8F0; padding-top:0.75rem;">
                <div style="font-size:0.64rem; font-weight:800; text-transform:uppercase; color:#64748B; letter-spacing:0.06em; margin-bottom:0.35rem;">
                    Connected Mailboxes
                </div>
                <select wire:model.live="accountFilter" class="mail-inp">
                    <option value="all">All Mailboxes</option>
                    @foreach($this->accounts as $acc)
                        <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->email }})</option>
                    @endforeach
                </select>
            </div>
        </aside>

        {{-- PANE 2: THREAD LIST, ROLE & TRIAGE FILTERS --}}
        <section class="mail-col-list">
            <div class="mail-list-head">
                <input type="text"
                       wire:model.live.debounce.250ms="search"
                       placeholder="Search email, contact, ticket, or lease..."
                       class="mail-inp">

                <div class="mail-role-pills">
                    @foreach([
                        'all' => 'All',
                        'tenant' => 'Tenants',
                        'owner' => 'Owners',
                        'vendor' => 'Vendors',
                    ] as $rKey => $rLabel)
                        <button type="button"
                                wire:click="setRoleFilter('{{ $rKey }}')"
                                class="mail-role-pill {{ $roleFilter === $rKey ? 'is-active' : '' }}">
                            {{ $rLabel }}
                        </button>
                    @endforeach
                    <button type="button"
                            wire:click="setTriageFilter('{{ $triageFilter === 'unread' ? 'all' : 'unread' }}')"
                            class="mail-role-pill {{ $triageFilter === 'unread' ? 'is-active' : '' }}">
                        Unread
                    </button>
                    <button type="button"
                            wire:click="setTriageFilter('{{ $triageFilter === 'unlinked' ? 'all' : 'unlinked' }}')"
                            class="mail-role-pill {{ $triageFilter === 'unlinked' ? 'is-amber' : '' }}">
                        Unlinked
                    </button>
                </div>
            </div>

            <div class="mail-threads-scroll">
                @forelse($this->threads as $t)
                    @php
                        $contactType = $t->contact?->contact_type;
                        $roleBadgeStyle = match ($contactType) {
                            'owner' => 'background:#E0F2FE;color:#0369A1;',
                            'tenant' => 'background:#DCFCE7;color:#15803D;',
                            'vendor' => 'background:#FEF3C7;color:#B45309;',
                            default => 'background:#F1F5F9;color:#475569;',
                        };
                    @endphp
                    <div wire:key="thread-{{ $t->id }}"
                         wire:click="selectThread({{ $t->id }})"
                         class="mail-thread-row {{ (int) $selectedThreadId === $t->id ? 'is-selected' : '' }} {{ ! $t->is_read ? 'is-unread' : '' }}">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:0.4rem; margin-bottom:0.15rem;">
                            <div style="font-size:0.78rem; font-weight:{{ $t->is_read ? '700' : '900' }}; color:#03234B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                @if(! $t->is_read)<span style="color:#00AEEF;">&#9679;</span> @endif
                                {{ $t->participant_name ?: $t->participant_email }}
                            </div>
                            <span style="font-size:0.65rem; color:#64748B; flex-shrink:0;">
                                {{ $t->last_message_at?->diffForHumans(short: true) }}
                            </span>
                        </div>
                        <div style="font-size:0.75rem; font-weight:{{ $t->is_read ? '600' : '800' }}; color:#1E293B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $t->subject }}
                        </div>
                        <div style="font-size:0.69rem; color:#64748B; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:0.12rem;">
                            {{ $t->snippet }}
                        </div>
                        <div style="display:flex; gap:0.25rem; flex-wrap:wrap; margin-top:0.3rem;">
                            @if($contactType)
                                <span class="mail-badge" style="{{ $roleBadgeStyle }}">{{ $contactType }}</span>
                            @endif
                            @if($t->channel === 'portal_message')
                                <span class="mail-badge" style="background:#EDE9FE;color:#6D28D9;">Portal</span>
                            @endif
                            @if($t->unit)
                                <span class="mail-badge" style="background:#F1F5F9;color:#334155;">Unit {{ $t->unit->unit_number }}</span>
                            @endif
                            @if($t->workOrder)
                                <span class="mail-badge" style="background:#FEF3C7;color:#92400E;">{{ $t->workOrder->ticket_number }}</span>
                            @endif
                            @if($t->lease)
                                <span class="mail-badge" style="background:#DBEAFE;color:#1E40AF;">{{ $t->lease->lease_number }}</span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div style="padding:2.25rem 1rem; text-align:center; font-size:0.78rem; color:#64748B;">
                        No conversations match this filter in {{ ucfirst($folder) }}.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- PANE 3: CONVERSATION & SYNC CONTEXT --}}
        <section class="mail-col-detail">
            @php
                $activeThread = $this->selectedThread;
                $ctxSummary = $this->threadContextSummary;
            @endphp

            @if($activeThread)
                <div class="mail-convo-pane">
                    <div class="mail-convo-head">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.5rem;">
                            <div style="min-width:0;">
                                <h3 style="margin:0; font-size:0.96rem; font-weight:800; color:#03234B; line-height:1.25;">{{ $activeThread->subject }}</h3>
                                <div style="font-size:0.72rem; color:#64748B; margin-top:0.15rem;">
                                    <strong>{{ $activeThread->participant_name }}</strong> &lt;{{ $activeThread->participant_email }}&gt;
                                    @if($activeThread->account)
                                        &bull; via {{ $activeThread->account->email }}
                                    @endif
                                </div>
                            </div>
                            <div style="display:flex; gap:0.28rem; flex-shrink:0; flex-wrap:wrap; justify-content:flex-end;">
                                <button type="button" wire:click="markUnread({{ $activeThread->id }})" class="mail-role-pill">Unread</button>
                                <button type="button" wire:click="toggleStar({{ $activeThread->id }})" class="mail-role-pill">
                                    {{ $activeThread->is_starred ? '★ Starred' : '☆ Star' }}
                                </button>
                                @if($activeThread->folder !== 'archived')
                                    <button type="button" wire:click="moveToFolder({{ $activeThread->id }}, 'archived')" class="mail-role-pill">Archive</button>
                                @endif
                                @if($activeThread->folder !== 'trash')
                                    <button type="button" wire:click="moveToFolder({{ $activeThread->id }}, 'trash')" class="mail-role-pill" style="color:#B91C1C;">Trash</button>
                                @endif
                            </div>
                        </div>

                        {{-- 1-Click CRM Conversion Toolbar --}}
                        <div style="display:flex; gap:0.35rem; flex-wrap:wrap; padding-top:0.35rem; border-top:1px dashed #E2E8F0; align-items:center;">
                            <button type="button" wire:click="openTaskModal" class="mail-role-pill" style="background:#F0F9FF; border-color:#BAE6FD; color:#0369A1;">
                                + Create Task
                            </button>
                            <button type="button" wire:click="openWorkOrderModal" class="mail-role-pill" style="background:#FFFBEB; border-color:#FDE68A; color:#B45309;">
                                + Work Order
                            </button>
                            <button type="button" wire:click="openEsignModal" class="mail-role-pill" style="background:#F0FDF4; border-color:#BBF7D0; color:#15803D;">
                                Send E-Sign
                            </button>
                            <button type="button"
                                    wire:click="summarizeSelectedThread"
                                    wire:loading.attr="disabled"
                                    wire:target="summarizeSelectedThread"
                                    class="mail-role-pill"
                                    style="margin-left:auto; background:linear-gradient(135deg,#EEF2FF,#E0F2FE); border-color:#818CF8; color:#312E81;">
                                <span wire:loading.remove wire:target="summarizeSelectedThread">&#10024; AI Summarize Thread</span>
                                <span wire:loading wire:target="summarizeSelectedThread">Summarizing...</span>
                            </button>
                        </div>

                        @if($aiSummary)
                            @php
                                $sentBadge = match ($aiSummary['sentiment'] ?? 'neutral') {
                                    'urgent' => 'background:#FEE2E2;color:#B91C1C;',
                                    'frustrated' => 'background:#FEF3C7;color:#B45309;',
                                    'positive' => 'background:#DCFCE7;color:#15803D;',
                                    default => 'background:#E0F2FE;color:#0369A1;',
                                };
                                $recLabel = match ($aiSummary['recommended_next_action'] ?? 'reply') {
                                    'create_task' => '+ Create Suggested Task',
                                    'create_work_order' => '+ Create Suggested Work Order',
                                    'send_esign' => 'Send Suggested E-Sign',
                                    'escalate' => 'Draft Escalation Reply',
                                    default => 'Draft Suggested Reply',
                                };
                            @endphp
                            <div style="margin-top:0.35rem; background:linear-gradient(135deg,#F8FAFF,#F0F9FF); border:1px solid #C7D2FE; border-radius:0.65rem; padding:0.65rem 0.8rem; font-size:0.74rem; color:#1E293B;">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.3rem;">
                                    <div style="display:flex; align-items:center; gap:0.4rem;">
                                        <span style="font-weight:800; color:#312E81;">&#10024; Gemini Thread Brief</span>
                                        <span class="mail-badge" style="{{ $sentBadge }}">{{ $aiSummary['sentiment'] ?? 'neutral' }}</span>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:0.35rem;">
                                        <button type="button" wire:click="runAiRecommendedAction" class="mail-role-pill" style="background:#312E81; border-color:#312E81; color:#FFFFFF;">
                                            {{ $recLabel }}
                                        </button>
                                        <button type="button" wire:click="dismissAiSummary" style="border:none; background:transparent; color:#64748B; font-weight:800; cursor:pointer;">&times;</button>
                                    </div>
                                </div>
                                <div style="line-height:1.45; margin-bottom:0.35rem;">{{ $aiSummary['summary'] ?? '' }}</div>
                                @if(! empty($aiSummary['key_points']))
                                    <ul style="margin:0 0 0.3rem 1.1rem; padding:0; display:flex; flex-direction:column; gap:0.15rem; color:#334155;">
                                        @foreach($aiSummary['key_points'] as $pt)
                                            <li>{{ $pt }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                                @if(! empty($aiSummary['action_reason']))
                                    <div style="font-size:0.69rem; color:#4338CA; font-weight:600;">
                                        Recommended next step: {{ $aiSummary['action_reason'] }}
                                    </div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <div class="mail-messages-scroll">
                        @foreach($activeThread->messages as $msg)
                            @php
                                $isNote = $msg->channel === \App\Crm\Mailbox\Models\CrmMailThread::CHANNEL_INTERNAL_NOTE;
                            @endphp
                            <div wire:key="msg-{{ $msg->id }}" class="mail-bubble {{ $isNote ? 'is-internal' : ($msg->direction === 'outbound' ? 'is-outbound' : 'is-inbound') }}">
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.35rem; flex-wrap:wrap;">
                                    <div style="font-size:0.76rem; font-weight:800; color:#03234B;">
                                        {{ $msg->from_name ?: $msg->from_email }}
                                        @if($isNote)
                                            <span class="mail-badge" style="margin-left:0.35rem; background:#FEF3C7; color:#92400E;">Internal Staff Note</span>
                                        @else
                                            <span class="mail-badge" style="margin-left:0.35rem; background:{{ $msg->direction === 'outbound' ? '#E0F2FE;color:#0369A1;' : '#DCFCE7;color:#15803D;' }}">
                                                {{ $msg->direction === 'outbound' ? 'Sent' : 'Received' }}
                                            </span>
                                        @endif
                                    </div>
                                    <span style="font-size:0.68rem; color:#64748B;">
                                        {{ ($msg->sent_at ?? $msg->received_at ?? $msg->created_at)?->format('M d, Y h:i A') }}
                                    </span>
                                </div>
                                @if(! empty($msg->cc_emails))
                                    <div style="font-size:0.68rem; color:#64748B; margin-bottom:0.3rem;">
                                        CC: {{ implode(', ', (array) $msg->cc_emails) }}
                                    </div>
                                @endif
                                <div style="font-size:0.8rem; color:#1E293B; line-height:1.5; white-space:pre-line;">{{ $msg->body_text }}</div>
                                @if(! empty($msg->attachments))
                                    <div style="margin-top:0.5rem; display:flex; gap:0.4rem; flex-wrap:wrap;">
                                        @foreach(array_values((array) $msg->attachments) as $attIdx => $att)
                                            <div class="mail-att-chip">
                                                <a href="{{ route('crm.mailbox.attachment.download', ['message' => $msg->id, 'index' => $attIdx]) }}"
                                                   target="_blank"
                                                   style="color:#03234B; font-weight:700; text-decoration:none;">
                                                    &#128206; {{ $att['name'] ?? 'Attachment' }}
                                                </a>
                                                <button type="button"
                                                        wire:click="saveAttachmentToVault({{ $msg->id }}, {{ $attIdx }})"
                                                        style="border:none; background:#E0F2FE; color:#0369A1; border-radius:0.35rem; padding:0.12rem 0.4rem; font-size:0.65rem; font-weight:800; cursor:pointer;">
                                                    Save to Vault
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    {{-- DUAL-MODE INLINE REPLY / INTERNAL NOTE COMPOSER --}}
                    <form wire:submit="sendReply" class="mail-reply-box {{ $replyMode === 'note' ? 'is-note-mode' : '' }}">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.4rem; margin-bottom:0.45rem;">
                            <div style="display:flex; gap:0.3rem;">
                                <button type="button"
                                        wire:click="setReplyMode('reply')"
                                        class="mail-role-pill {{ $replyMode === 'reply' ? 'is-active' : '' }}">
                                    Reply to Contact
                                </button>
                                <button type="button"
                                        wire:click="setReplyMode('note')"
                                        class="mail-role-pill {{ $replyMode === 'note' ? 'is-amber' : '' }}">
                                    Internal Note (Staff Only)
                                </button>
                                @if($replyMode === 'reply')
                                    <button type="button"
                                            wire:click="$toggle('showReplyCc')"
                                            class="mail-role-pill">
                                        + CC
                                    </button>
                                @endif
                            </div>

                            @if($this->clausesList->isNotEmpty())
                                <select onchange="if(this.value){ @this.insertClauseIntoReply(this.value); this.value=''; }"
                                        class="mail-inp"
                                        style="width:auto; max-width:190px; font-size:0.7rem; padding:0.2rem 0.45rem;">
                                    <option value="">+ Insert Saved Clause</option>
                                    @foreach($this->clausesList as $cl)
                                        <option value="{{ $cl->body }}">{{ $cl->title }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>

                        @if($replyMode === 'reply' && $showReplyCc)
                            <div style="margin-bottom:0.4rem;">
                                <input type="text"
                                       wire:model="replyCc"
                                       placeholder="CC emails (comma-separated, e.g. owner@example.com, broker@housing365.com)"
                                       class="mail-inp"
                                       style="font-size:0.72rem;">
                            </div>
                        @endif

                        <div style="display:flex; gap:0.35rem; align-items:center; flex-wrap:wrap; margin-bottom:0.45rem;">
                            <select wire:model="aiTone" class="mail-inp" style="width:auto; font-size:0.7rem; padding:0.22rem 0.45rem;">
                                @foreach($this->aiTones as $tKey => $tLabel)
                                    <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                @endforeach
                            </select>
                            <input type="text"
                                   wire:model="aiInstructions"
                                   placeholder="Optional AI cue (e.g. confirm plumber Tue 10am, attach ledger)..."
                                   class="mail-inp"
                                   style="flex:1; min-width:170px; font-size:0.71rem; padding:0.24rem 0.55rem;">
                            <button type="button"
                                    wire:click="draftReplyWithAi"
                                    wire:loading.attr="disabled"
                                    wire:target="draftReplyWithAi"
                                    class="mail-role-pill"
                                    style="background:linear-gradient(135deg,#EEF2FF,#E0F2FE); border-color:#818CF8; color:#312E81;">
                                <span wire:loading.remove wire:target="draftReplyWithAi">&#10024; AI Draft {{ $replyMode === 'note' ? 'Note' : 'Reply' }}</span>
                                <span wire:loading wire:target="draftReplyWithAi">Drafting...</span>
                            </button>
                        </div>

                        <textarea wire:model="replyBody"
                                  rows="2"
                                  placeholder="{{ $replyMode === 'note' ? 'Write a private team note (never sent to Tenant/Owner/Vendor and hidden from Portal)...' : 'Write a reply to ' . $activeThread->participant_email . '...' }}"
                                  class="mail-inp"
                                  style="margin-bottom:0.45rem; resize:vertical;"></textarea>
                        @error('replyBody') <div style="color:#DC2626;font-size:0.71rem;margin-bottom:0.3rem;">{{ $message }}</div> @enderror

                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:0.5rem;">
                            <div>
                                @if($replyMode === 'reply')
                                    <input type="file" wire:model="replyAttachment" style="font-size:0.7rem;">
                                @else
                                    <span style="font-size:0.69rem; font-weight:700; color:#92400E;">Internal audit log only &bull; Not visible in Portal</span>
                                @endif
                            </div>
                            <button type="submit"
                                    style="background:{{ $replyMode === 'note' ? '#D97706' : '#00AEEF' }}; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.45rem 0.95rem; font-size:0.76rem; font-weight:800; cursor:pointer;">
                                {{ $replyMode === 'note' ? 'Save Internal Note' : 'Send Reply →' }}
                            </button>
                        </div>
                    </form>
                </div>

                {{-- RIGHT SYNC CONTEXT DRAWER --}}
                <aside class="mail-context-pane">
                    @if($ctxSummary)
                        <div class="mail-ctx-card">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <span style="font-weight:800; color:#03234B; text-transform:uppercase; font-size:0.66rem; letter-spacing:0.05em;">Contact Snapshot</span>
                                <span class="mail-badge" style="background:#E0F2FE; color:#0369A1;">{{ $ctxSummary['contact_type'] }}</span>
                            </div>
                            @if($ctxSummary['phone'])
                                <div style="color:#475569;">Phone: <strong style="color:#0F172A;">{{ $ctxSummary['phone'] }}</strong></div>
                            @endif
                            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.35rem; margin-top:0.2rem;">
                                <div style="background:#F8FAFC; padding:0.35rem 0.45rem; border-radius:0.4rem;">
                                    <div style="font-size:0.62rem; color:#64748B;">Receivables Due</div>
                                    <div style="font-weight:800; color:{{ $ctxSummary['balance_due'] > 0 ? '#DC2626' : '#059669' }};">
                                        ${{ number_format($ctxSummary['balance_due'], 2) }}
                                    </div>
                                </div>
                                <div style="background:#F8FAFC; padding:0.35rem 0.45rem; border-radius:0.4rem;">
                                    <div style="font-size:0.62rem; color:#64748B;">Open Tickets</div>
                                    <div style="font-weight:800; color:#03234B;">{{ $ctxSummary['open_work_orders'] }}</div>
                                </div>
                            </div>
                            @if($ctxSummary['lease_number'])
                                <div style="font-size:0.69rem; color:#475569;">
                                    Active Lease: <strong>{{ $ctxSummary['lease_number'] }}</strong> (${{ number_format((float) $ctxSummary['monthly_rent'], 0) }}/mo)
                                </div>
                            @endif
                        </div>
                    @endif

                    <div style="font-size:0.68rem; font-weight:800; text-transform:uppercase; color:#03234B; letter-spacing:0.06em;">
                        Cross-Platform Sync Links
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">Contact (Tenant / Owner / Vendor)</label>
                        <select wire:model="linkContactId" class="mail-inp">
                            <option value="">-- Unlinked --</option>
                            @foreach($this->contactsList as $c)
                                <option value="{{ $c->id }}">{{ $c->full_name }} ({{ ucfirst((string) $c->contact_type) }})</option>
                            @endforeach
                        </select>
                        @if($activeThread->contact)
                            <a href="{{ url('/crm/crm-contacts/' . $activeThread->contact->id . '/edit') }}" style="font-size:0.68rem; color:#0088CC; font-weight:700; text-decoration:none;">Open Contact &rarr;</a>
                        @endif
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">Property</label>
                        <select wire:model="linkPropertyId" class="mail-inp">
                            <option value="">-- None --</option>
                            @foreach($this->propertiesList as $p)
                                <option value="{{ $p->id }}">{{ $p->title }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">Unit / Suite</label>
                        <select wire:model="linkUnitId" class="mail-inp">
                            <option value="">-- None --</option>
                            @foreach($this->unitsList as $u)
                                <option value="{{ $u->id }}">Unit {{ $u->unit_number }} ({{ $u->property?->title }})</option>
                            @endforeach
                        </select>
                        @if($activeThread->unit)
                            <a href="{{ url('/crm/crm-units/' . $activeThread->unit->id . '/edit') }}" style="font-size:0.68rem; color:#0088CC; font-weight:700; text-decoration:none;">Open Unit &rarr;</a>
                        @endif
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">Lease</label>
                        <select wire:model="linkLeaseId" class="mail-inp">
                            <option value="">-- None --</option>
                            @foreach($this->leasesList as $l)
                                <option value="{{ $l->id }}">{{ $l->lease_number }}</option>
                            @endforeach
                        </select>
                        @if($activeThread->lease)
                            <a href="{{ url('/crm/leases/' . $activeThread->lease->id . '/edit') }}" style="font-size:0.68rem; color:#0088CC; font-weight:700; text-decoration:none;">Open Lease &rarr;</a>
                        @endif
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">Work Order</label>
                        <select wire:model="linkWorkOrderId" class="mail-inp">
                            <option value="">-- None --</option>
                            @foreach($this->workOrdersList as $w)
                                <option value="{{ $w->id }}">{{ $w->ticket_number }} — {{ $w->title }}</option>
                            @endforeach
                        </select>
                        @if($activeThread->workOrder)
                            <a href="{{ url('/crm/work-orders/' . $activeThread->workOrder->id . '/edit') }}" style="font-size:0.68rem; color:#0088CC; font-weight:700; text-decoration:none;">Open Ticket &rarr;</a>
                        @endif
                    </div>

                    <div>
                        <label style="display:block; font-size:0.66rem; font-weight:700; color:#64748B; margin-bottom:0.15rem;">SkySlope Transaction</label>
                        <select wire:model="linkTransactionId" class="mail-inp">
                            <option value="">-- None --</option>
                            @foreach($this->transactionsList as $tx)
                                <option value="{{ $tx->id }}">{{ $tx->file_number }} — {{ $tx->title }}</option>
                            @endforeach
                        </select>
                        @if($activeThread->transaction)
                            <a href="{{ url('/crm/crm-transactions/' . $activeThread->transaction->id . '/edit') }}" style="font-size:0.68rem; color:#0088CC; font-weight:700; text-decoration:none;">Open File &rarr;</a>
                        @endif
                    </div>

                    <button type="button"
                            wire:click="saveThreadLinks"
                            style="background:#03234B; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.45rem; font-size:0.73rem; font-weight:700; cursor:pointer; margin-top:0.2rem;">
                        Save Sync Links
                    </button>
                </aside>
            @else
                <div style="grid-column:span 2; display:flex; flex-direction:column; align-items:center; justify-content:center; padding:3rem; color:#64748B; text-align:center;">
                    <div style="font-size:1rem; font-weight:800; color:#03234B; margin-bottom:0.35rem;">Select a Conversation</div>
                    <div style="font-size:0.82rem; max-width:360px;">Choose any email or portal thread on the left, or click <strong>+ Compose Email</strong> to message a Tenant, Owner, or Vendor.</div>
                </div>
            @endif
        </section>
    </div>

    {{-- COMPOSE MODAL --}}
    @if($showComposeModal)
        <div style="position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem;">
            <div style="background:#FFFFFF; border-radius:1rem; width:100%; max-width:640px; max-height:90vh; overflow-y:auto; padding:1.5rem; box-shadow:0 24px 50px rgba(15,23,42,0.25);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1rem;">
                    <h3 style="margin:0; font-size:1.1rem; font-weight:800; color:#03234B;">Compose CRM Email</h3>
                    <button type="button" wire:click="$set('showComposeModal', false)" style="border:none; background:#F1F5F9; border-radius:0.45rem; padding:0.35rem 0.65rem; font-weight:700; cursor:pointer;">&times;</button>
                </div>

                <form wire:submit="sendNewEmail" style="display:flex; flex-direction:column; gap:0.75rem;">
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">From Mailbox Account</label>
                            <select wire:model="composeAccountId" class="mail-inp">
                                <option value="">Default System Mailer</option>
                                @foreach($this->accounts as $acc)
                                    <option value="{{ $acc->id }}">{{ $acc->name }} ({{ $acc->email }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Pick Contact (Optional)</label>
                            <select wire:model.live="composeContactId" class="mail-inp">
                                <option value="">-- Enter Custom Email --</option>
                                @foreach($this->contactsList as $c)
                                    <option value="{{ $c->id }}">{{ $c->full_name }} ({{ ucfirst((string) $c->contact_type) }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">To Email *</label>
                            <input type="email" wire:model="composeToEmail" required class="mail-inp" placeholder="tenant@example.com">
                            @error('composeToEmail') <div style="color:#DC2626;font-size:0.72rem;">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">CC Emails (Optional)</label>
                            <input type="text" wire:model="composeCc" class="mail-inp" placeholder="comma-separated CC">
                        </div>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Subject *</label>
                        <input type="text" wire:model="composeSubject" required class="mail-inp" placeholder="e.g. Notice Regarding Lease LSE-DEMO-101">
                        @error('composeSubject') <div style="color:#DC2626;font-size:0.72rem;">{{ $message }}</div> @enderror
                    </div>

                    <div>
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.25rem;">
                            <label style="font-size:0.72rem; font-weight:700; color:#475569;">Message Body *</label>
                            <select onchange="if(this.value){ @this.insertClauseIntoCompose(this.value); this.value=''; }" class="mail-inp" style="width:auto; font-size:0.7rem; padding:0.2rem 0.45rem;">
                                <option value="">+ Insert Saved Clause</option>
                                @foreach($this->clausesList as $cl)
                                    <option value="{{ $cl->body }}">{{ $cl->title }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div style="display:flex; gap:0.35rem; align-items:center; flex-wrap:wrap; margin-bottom:0.35rem; padding:0.4rem; background:#F8FAFF; border:1px solid #E0E7FF; border-radius:0.5rem;">
                            <select wire:model="composeAiTone" class="mail-inp" style="width:auto; font-size:0.7rem; padding:0.22rem 0.45rem;">
                                @foreach($this->aiTones as $tKey => $tLabel)
                                    <option value="{{ $tKey }}">{{ $tLabel }}</option>
                                @endforeach
                            </select>
                            <input type="text"
                                   wire:model="composeAiInstructions"
                                   placeholder="AI draft prompt (e.g. welcome new tenant & share move-in checklist)..."
                                   class="mail-inp"
                                   style="flex:1; min-width:170px; font-size:0.71rem; padding:0.24rem 0.5rem;">
                            <button type="button"
                                    wire:click="draftComposeWithAi"
                                    wire:loading.attr="disabled"
                                    wire:target="draftComposeWithAi"
                                    class="mail-role-pill"
                                    style="background:#312E81; border-color:#312E81; color:#FFFFFF;">
                                <span wire:loading.remove wire:target="draftComposeWithAi">&#10024; Draft with Gemini</span>
                                <span wire:loading wire:target="draftComposeWithAi">Drafting...</span>
                            </button>
                        </div>
                        <textarea wire:model="composeBody" rows="6" required class="mail-inp"></textarea>
                        @error('composeBody') <div style="color:#DC2626;font-size:0.72rem;">{{ $message }}</div> @enderror
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.75rem;">
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Link Lease (Optional)</label>
                            <select wire:model="composeLeaseId" class="mail-inp">
                                <option value="">-- Auto-Match --</option>
                                @foreach($this->leasesList as $l)
                                    <option value="{{ $l->id }}">{{ $l->lease_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Link Work Order (Optional)</label>
                            <select wire:model="composeWorkOrderId" class="mail-inp">
                                <option value="">-- Auto-Match --</option>
                                @foreach($this->workOrdersList as $w)
                                    <option value="{{ $w->id }}">{{ $w->ticket_number }} — {{ $w->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div>
                        <label style="display:block; font-size:0.72rem; font-weight:700; color:#475569; margin-bottom:0.25rem;">Attachment (Optional)</label>
                        <input type="file" wire:model="composeAttachment" style="font-size:0.75rem;">
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.5rem;">
                        <button type="button" wire:click="$set('showComposeModal', false)" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.55rem 1rem; font-size:0.78rem; font-weight:700; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#00AEEF; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.55rem 1.25rem; font-size:0.78rem; font-weight:800; cursor:pointer;">Send Email &amp; Sync &rarr;</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 1-CLICK + TASK MODAL --}}
    @if($showTaskModal)
        <div style="position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem;">
            <div style="background:#FFFFFF; border-radius:1rem; width:100%; max-width:500px; padding:1.4rem; box-shadow:0 24px 50px rgba(15,23,42,0.25);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
                    <h3 style="margin:0; font-size:1.02rem; font-weight:800; color:#03234B;">Create Follow-Up Task from Thread</h3>
                    <button type="button" wire:click="$set('showTaskModal', false)" style="border:none; background:#F1F5F9; border-radius:0.45rem; padding:0.3rem 0.6rem; font-weight:700; cursor:pointer;">&times;</button>
                </div>
                <form wire:submit="createTaskFromThread" style="display:flex; flex-direction:column; gap:0.65rem;">
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Task Title *</label>
                        <input type="text" wire:model="taskTitle" required class="mail-inp">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem;">
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Priority *</label>
                            <select wire:model="taskPriority" class="mail-inp">
                                <option value="low">Low</option>
                                <option value="normal">Normal</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Assign To</label>
                            <select wire:model="taskAssignedTo" class="mail-inp">
                                @foreach($this->staffList as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Due Date</label>
                        <input type="datetime-local" wire:model="taskDueAt" class="mail-inp">
                    </div>
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Notes</label>
                        <textarea wire:model="taskNotes" rows="3" class="mail-inp"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                        <button type="button" wire:click="$set('showTaskModal', false)" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.9rem; font-size:0.76rem; font-weight:700; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#00AEEF; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.5rem 1.1rem; font-size:0.76rem; font-weight:800; cursor:pointer;">Create Task</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 1-CLICK + WORK ORDER MODAL --}}
    @if($showWorkOrderModal)
        <div style="position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem;">
            <div style="background:#FFFFFF; border-radius:1rem; width:100%; max-width:540px; padding:1.4rem; box-shadow:0 24px 50px rgba(15,23,42,0.25);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
                    <h3 style="margin:0; font-size:1.02rem; font-weight:800; color:#03234B;">Create Work Order from Email</h3>
                    <button type="button" wire:click="$set('showWorkOrderModal', false)" style="border:none; background:#F1F5F9; border-radius:0.45rem; padding:0.3rem 0.6rem; font-weight:700; cursor:pointer;">&times;</button>
                </div>
                <form wire:submit="createWorkOrderFromThread" style="display:flex; flex-direction:column; gap:0.65rem;">
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Work Order Title *</label>
                        <input type="text" wire:model="woTitle" required class="mail-inp">
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem;">
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Property *</label>
                            <select wire:model="woPropertyId" required class="mail-inp">
                                <option value="">-- Select Property --</option>
                                @foreach($this->propertiesList as $p)
                                    <option value="{{ $p->id }}">{{ $p->title }}</option>
                                @endforeach
                            </select>
                            @error('woPropertyId') <div style="color:#DC2626;font-size:0.7rem;">{{ $message }}</div> @enderror
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Unit (Optional)</label>
                            <select wire:model="woUnitId" class="mail-inp">
                                <option value="">-- None --</option>
                                @foreach($this->unitsList as $u)
                                    <option value="{{ $u->id }}">Unit {{ $u->unit_number }} ({{ $u->property?->title }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.65rem;">
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Category</label>
                            <select wire:model="woCategory" class="mail-inp">
                                @foreach(\App\Crm\Leasing\Models\WorkOrder::categories() as $catKey => $catLabel)
                                    <option value="{{ $catKey }}">{{ $catLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Priority</label>
                            <select wire:model="woPriority" class="mail-inp">
                                @foreach(\App\Crm\Leasing\Models\WorkOrder::priorities() as $pKey => $pLabel)
                                    <option value="{{ $pKey }}">{{ $pLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Description *</label>
                        <textarea wire:model="woDescription" rows="4" required class="mail-inp"></textarea>
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                        <button type="button" wire:click="$set('showWorkOrderModal', false)" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.9rem; font-size:0.76rem; font-weight:700; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#D97706; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.5rem 1.1rem; font-size:0.76rem; font-weight:800; cursor:pointer;">Create &amp; Link Ticket</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- 1-CLICK SEND E-SIGN MODAL --}}
    @if($showEsignModal)
        <div style="position:fixed; inset:0; background:rgba(15,23,42,0.55); z-index:80; display:flex; align-items:center; justify-content:center; padding:1rem;">
            <div style="background:#FFFFFF; border-radius:1rem; width:100%; max-width:480px; padding:1.4rem; box-shadow:0 24px 50px rgba(15,23,42,0.25);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:0.85rem;">
                    <h3 style="margin:0; font-size:1.02rem; font-weight:800; color:#03234B;">Send E-Sign Request from Thread</h3>
                    <button type="button" wire:click="$set('showEsignModal', false)" style="border:none; background:#F1F5F9; border-radius:0.45rem; padding:0.3rem 0.6rem; font-weight:700; cursor:pointer;">&times;</button>
                </div>
                <form wire:submit="sendEsignFromThread" style="display:flex; flex-direction:column; gap:0.65rem;">
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Recipient Contact *</label>
                        <select wire:model="esignContactId" required class="mail-inp">
                            <option value="">-- Select Contact --</option>
                            @foreach($this->contactsList->whereNotNull('email') as $c)
                                <option value="{{ $c->id }}">{{ $c->full_name }} ({{ $c->email }})</option>
                            @endforeach
                        </select>
                        @error('esignContactId') <div style="color:#DC2626;font-size:0.7rem;">{{ $message }}</div> @enderror
                    </div>
                    <div>
                        <label style="display:block; font-size:0.7rem; font-weight:700; color:#475569; margin-bottom:0.2rem;">Document / Agreement Title *</label>
                        <input type="text" wire:model="esignTitle" required class="mail-inp">
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem;">
                        <button type="button" wire:click="$set('showEsignModal', false)" style="background:#F1F5F9; border:1px solid #CBD5E1; border-radius:0.5rem; padding:0.5rem 0.9rem; font-size:0.76rem; font-weight:700; cursor:pointer;">Cancel</button>
                        <button type="submit" style="background:#059669; color:#FFFFFF; border:none; border-radius:0.5rem; padding:0.5rem 1.1rem; font-size:0.76rem; font-weight:800; cursor:pointer;">Send E-Sign Envelope</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</x-filament-panels::page>
