@extends('layouts.app')

@section('title', 'Mensajen Internu - SIKK DNPCC')

@push('styles')
<style>
    /* WhatsApp Web Style Messaging Container */
    .chat-layout {
        height: calc(100vh - 120px);
        min-height: 580px;
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 16px rgba(0,0,0,0.06);
        overflow: hidden;
        display: flex;
        position: relative;
    }

    /* Left Sidebar */
    .chat-sidebar {
        width: 380px;
        min-width: 320px;
        max-width: 420px;
        background: #f8fafc;
        border-right: 1px solid #e2e8f0;
        display: flex;
        flex-direction: column;
        height: 100%;
        transition: all 0.3s ease;
    }

    .chat-sidebar-header {
        background: #0e2238;
        color: #ffffff;
        padding: 0.85rem 1rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .user-avatar-circle {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        object-fit: cover;
        background: #1e3a8a;
        color: #ffffff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 15px;
        position: relative;
        flex-shrink: 0;
    }

    .online-indicator-dot {
        position: absolute;
        bottom: 1px;
        right: 1px;
        width: 11px;
        height: 11px;
        border-radius: 50%;
        border: 2px solid #ffffff;
    }

    .chat-search-bar {
        padding: 0.65rem 0.85rem;
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
    }

    .chat-tabs-nav {
        display: flex;
        gap: 4px;
        padding: 0.4rem 0.85rem;
        background: #f1f5f9;
        border-bottom: 1px solid #e2e8f0;
        overflow-x: auto;
    }

    .chat-tab-btn {
        font-size: 0.78rem;
        font-weight: 600;
        padding: 0.3rem 0.65rem;
        border-radius: 20px;
        border: none;
        background: transparent;
        color: #64748b;
        white-space: nowrap;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .chat-tab-btn.active {
        background: #0e2238;
        color: #ffffff;
    }

    .chat-list-scroll {
        flex: 1;
        overflow-y: auto;
        padding: 0;
        margin: 0;
        list-style: none;
    }

    .chat-list-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 0.75rem 1rem;
        border-bottom: 1px solid #f1f5f9;
        cursor: pointer;
        transition: background 0.15s ease;
        position: relative;
    }

    .chat-list-item:hover {
        background: #f1f5f9;
    }

    .chat-list-item.active {
        background: #e2e8f0;
        border-left: 4px solid var(--accent-gold);
    }

    .chat-list-info {
        flex: 1;
        min-width: 0;
    }

    .chat-list-title-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 2px;
    }

    .chat-list-name {
        font-size: 0.9rem;
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
        overflow: hidden;
        text-truncate: ellipsis;
    }

    .chat-list-time {
        font-size: 0.72rem;
        color: #94a3b8;
        white-space: nowrap;
    }

    .chat-list-preview-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
    }

    .chat-list-snippet {
        font-size: 0.8rem;
        color: #64748b;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        flex: 1;
    }

    /* Right Chat Window */
    .chat-window {
        flex: 1;
        display: flex;
        flex-direction: column;
        height: 100%;
        background: #efeae2;
        position: relative;
    }

    /* WhatsApp Wallpaper Style Background */
    .chat-messages-container {
        flex: 1;
        overflow-y: auto;
        padding: 1.25rem 1.5rem;
        background-color: #f0f2f5;
        background-image: radial-gradient(#d1d5db 1px, transparent 1px);
        background-size: 20px 20px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .chat-window-header {
        background: #ffffff;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 1.25rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        z-index: 10;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }

    /* Empty State */
    .chat-empty-state {
        flex: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 2rem;
        background: #f8fafc;
        color: #64748b;
    }

    .chat-empty-icon {
        width: 100px;
        height: 100px;
        border-radius: 50%;
        background: #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 42px;
        color: #0e2238;
        margin-bottom: 1.5rem;
    }

    /* Message Bubbles */
    .message-row {
        display: flex;
        width: 100%;
        margin-bottom: 4px;
    }

    .message-row.outgoing {
        justify-content: flex-end;
    }

    .message-row.incoming {
        justify-content: flex-start;
    }

    .message-bubble {
        max-width: 72%;
        padding: 0.55rem 0.85rem;
        border-radius: 8px;
        position: relative;
        box-shadow: 0 1px 2px rgba(0,0,0,0.08);
        font-size: 0.88rem;
        word-wrap: break-word;
    }

    .message-row.outgoing .message-bubble {
        background-color: #d9fdd3; /* WhatsApp Outgoing Green */
        color: #111b21;
        border-top-right-radius: 2px;
    }

    .message-row.incoming .message-bubble {
        background-color: #ffffff;
        color: #111b21;
        border-top-left-radius: 2px;
    }

    .message-sender-name {
        font-size: 0.75rem;
        font-weight: 700;
        color: #0b6bcb;
        margin-bottom: 2px;
    }

    .message-text {
        white-space: pre-wrap;
        line-height: 1.45;
    }

    .message-meta {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        font-size: 0.68rem;
        color: #667781;
        margin-top: 3px;
        float: right;
        margin-left: 10px;
    }

    .tick-read {
        color: #53bdeb; /* Double blue tick */
    }

    .tick-delivered {
        color: #8696a0;
    }

    .date-separator {
        align-self: center;
        background: #ffffff;
        border-radius: 12px;
        padding: 0.25rem 0.85rem;
        font-size: 0.72rem;
        font-weight: 600;
        color: #54656f;
        box-shadow: 0 1px 2px rgba(0,0,0,0.06);
        margin: 10px 0;
    }

    /* Reply preview inside message */
    .message-reply-quote {
        background: rgba(0,0,0,0.05);
        border-left: 3px solid #00a884;
        padding: 0.35rem 0.6rem;
        border-radius: 4px;
        margin-bottom: 5px;
        font-size: 0.78rem;
    }

    .message-reply-quote-sender {
        font-weight: 700;
        color: #00a884;
        margin-bottom: 1px;
    }

    /* Attachment card inside bubble */
    .attachment-preview-card {
        background: rgba(0,0,0,0.04);
        border: 1px solid rgba(0,0,0,0.08);
        border-radius: 8px;
        padding: 0.5rem 0.75rem;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .attachment-image-thumb {
        max-width: 280px;
        max-height: 240px;
        border-radius: 6px;
        object-fit: cover;
        cursor: pointer;
        display: block;
        margin-bottom: 4px;
    }

    /* Reactions pill */
    .message-reactions-row {
        display: flex;
        gap: 3px;
        margin-top: -6px;
        margin-bottom: 4px;
        z-index: 2;
    }

    .message-row.outgoing .message-reactions-row {
        justify-content: flex-end;
    }

    .reaction-pill {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 1px 6px;
        font-size: 0.75rem;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        cursor: pointer;
    }

    /* Input Footer */
    .chat-window-footer {
        background: #f0f2f5;
        border-top: 1px solid #e2e8f0;
        padding: 0.65rem 1rem;
        position: relative;
    }

    .replying-banner {
        background: #ffffff;
        border-left: 4px solid var(--accent-gold);
        border-radius: 6px;
        padding: 0.4rem 0.75rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.8rem;
    }

    .attachment-staging-box {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 8px;
        padding: 0.4rem 0.75rem;
        margin-bottom: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 0.82rem;
    }

    .chat-input-row {
        display: flex;
        align-items: flex-end;
        gap: 8px;
    }

    .chat-textarea {
        flex: 1;
        border-radius: 20px;
        border: 1px solid #cbd5e1;
        padding: 0.55rem 1rem;
        font-size: 0.88rem;
        resize: none;
        max-height: 120px;
        min-height: 40px;
        outline: none;
        background: #ffffff;
    }

    .chat-textarea:focus {
        border-color: #0e2238;
        box-shadow: 0 0 0 2px rgba(14, 34, 56, 0.15);
    }

    .btn-chat-send {
        width: 42px;
        height: 42px;
        border-radius: 50%;
        background: #0e2238;
        color: #ffffff;
        border: none;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        transition: transform 0.15s ease, background 0.15s ease;
    }

    .btn-chat-send:hover {
        background: #173254;
        transform: scale(1.05);
    }

    /* Mobile Responsive */
    @media (max-width: 768px) {
        .chat-sidebar {
            width: 100%;
            max-width: 100%;
        }
        .chat-window {
            display: none;
        }
        .chat-layout.chat-open .chat-sidebar {
            display: none;
        }
        .chat-layout.chat-open .chat-window {
            display: flex;
        }
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">
    <div class="chat-layout" id="chatLayout">
        <!-- ================= LEFT SIDEBAR ================= -->
        <div class="chat-sidebar" id="chatSidebar">
            <!-- Sidebar Header with current user profile and presence toggle -->
            <div class="chat-sidebar-header">
                <div class="d-flex align-items-center gap-2">
                    <div class="user-avatar-circle" title="{{ $user->name }}">
                        @if($user->avatar)
                            <img src="{{ asset('storage/' . $user->avatar) }}" class="rounded-circle w-100 h-100 object-fit-cover">
                        @else
                            {{ strtoupper(substr($user->name, 0, 1)) }}
                        @endif
                        <span class="online-indicator-dot {{ $user->presence_display['dot'] }}" id="myPresenceDot"></span>
                    </div>
                    <div>
                        <div class="fw-bold text-truncate" style="font-size: 0.88rem; max-width: 140px;">{{ $user->name }}</div>
                        <!-- Status dropdown picker -->
                        <div class="dropdown">
                            <button class="btn btn-link btn-sm p-0 text-white-50 text-decoration-none dropdown-toggle" style="font-size: 0.72rem;" type="button" data-bs-toggle="dropdown" id="myStatusLabel">
                                {{ $user->presence_display['label'] }}
                            </button>
                            <ul class="dropdown-menu shadow border-0" style="font-size: 0.8rem;">
                                <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="setMyStatus('online')"><i class="bi bi-circle-fill text-success me-2"></i> Online</a></li>
                                <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="setMyStatus('busy')"><i class="bi bi-circle-fill text-danger me-2"></i> Ocupadu (Busy)</a></li>
                                <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="setMyStatus('away')"><i class="bi bi-circle-fill text-warning me-2"></i> Ausente (Away)</a></li>
                                <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="setMyStatus('offline')"><i class="bi bi-circle-fill text-secondary me-2"></i> Offline</a></li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Action icons -->
                <div class="d-flex align-items-center gap-1">
                    <button class="btn btn-outline-light btn-sm rounded-circle p-1" style="width:32px; height:32px;" title="{{ __('messages.new_group') }}" data-bs-toggle="modal" data-bs-target="#createGroupModal">
                        <i class="bi bi-people-fill"></i>
                    </button>
                    <button class="btn btn-outline-light btn-sm rounded-circle p-1" style="width:32px; height:32px;" title="{{ __('messages.inbox') }}" data-bs-toggle="modal" data-bs-target="#contactsModal">
                        <i class="bi bi-chat-plus-fill"></i>
                    </button>
                    <button class="btn btn-outline-light btn-sm rounded-circle p-1" style="width:32px; height:32px;" title="{{ __('app.update') }}" onclick="loadConversations()">
                        <i class="bi bi-arrow-clockwise"></i>
                    </button>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="chat-search-bar">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control bg-light border-start-0" id="searchConversationInput" placeholder="{{ __('messages.search') }}">
                </div>
            </div>

            <!-- Quick Filter Tabs -->
            <div class="chat-tabs-nav">
                <button class="chat-tab-btn active" data-tab="all" onclick="filterTab('all', this)">{{ __('app.all') }}</button>
                <button class="chat-tab-btn" data-tab="direct" onclick="filterTab('direct', this)">{{ __('messages.inbox') }}</button>
                <button class="chat-tab-btn" data-tab="group" onclick="filterTab('group', this)">{{ __('messages.groups') }}</button>
                <button class="chat-tab-btn" data-tab="starred" onclick="filterTab('starred', this)">⭐ {{ __('messages.starred') }}</button>
                <button class="chat-tab-btn" data-tab="archived" onclick="filterTab('archived', this)">🗄️ {{ __('messages.archived') }}</button>
            </div>

            <!-- Conversation List -->
            <ul class="chat-list-scroll" id="conversationList">
                <li class="p-4 text-center text-muted">
                    <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                    <div class="small">Karrega hela lista mensajen...</div>
                </li>
            </ul>
        </div>

        <!-- ================= RIGHT CHAT WINDOW ================= -->
        <div class="chat-window" id="chatWindow">
            <!-- Empty state when no chat is open -->
            <div class="chat-empty-state" id="chatEmptyState">
                <div class="chat-empty-icon">
                    <i class="bi bi-chat-quote-fill"></i>
                </div>
                <h4 class="fw-bold text-dark mb-2">Mensajen Internu - SIKK DNPCC</h4>
                <p class="text-muted small mb-4" style="max-width: 480px;">
                    Plataforma komunikasaun direta, seguru no privadu entre Lideransa, Departamentu no Funsionáriu hotu iha Ministério do Interior. Haruka mensajen, fahe dokumentu no kria grupu servisu.
                </p>
                <div class="d-flex gap-2">
                    <button class="btn btn-primary btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#contactsModal">
                        <i class="bi bi-chat-dots me-1"></i> Hahú Chat Foun
                    </button>
                    <button class="btn btn-outline-secondary btn-sm px-3" data-bs-toggle="modal" data-bs-target="#createGroupModal">
                        <i class="bi bi-people me-1"></i> Kria Grupu
                    </button>
                </div>
            </div>

            <!-- Active chat pane (hidden initially) -->
            <div class="d-none flex-column h-100" id="activeChatPane">
                <!-- Header -->
                <div class="chat-window-header">
                    <div class="d-flex align-items-center gap-3">
                        <button class="btn btn-light btn-sm d-md-none border-0 p-1" onclick="closeChatMobile()">
                            <i class="bi bi-arrow-left fs-5"></i>
                        </button>
                        <div class="user-avatar-circle" id="chatHeaderAvatar">
                            <!-- Injected by JS -->
                        </div>
                        <div>
                            <div class="fw-bold text-dark d-flex align-items-center gap-2" style="font-size: 0.95rem;">
                                <span id="chatHeaderTitle">Titulu Chat</span>
                                <span class="badge bg-warning text-dark d-none" id="chatHeaderGroupBadge" style="font-size: 0.65rem;">Grupu</span>
                            </div>
                            <div class="text-muted small" style="font-size: 0.75rem;" id="chatHeaderSubtitle">
                                Status online ka membru...
                            </div>
                        </div>
                    </div>

                    <!-- Header Action Tools -->
                    <div class="d-flex align-items-center gap-1">
                        <button class="btn btn-light btn-sm rounded-circle p-2" title="⭐ Favoritu" id="btnToggleStar" onclick="toggleCurrentStar()">
                            <i class="bi bi-star"></i>
                        </button>
                        <button class="btn btn-light btn-sm rounded-circle p-2" title="🔕 Mute Notifikasaun" id="btnToggleMute" onclick="toggleCurrentMute()">
                            <i class="bi bi-bell"></i>
                        </button>
                        <button class="btn btn-light btn-sm rounded-circle p-2" title="🗄️ Arkiva Chat" id="btnToggleArchive" onclick="toggleCurrentArchive()">
                            <i class="bi bi-archive"></i>
                        </button>
                        <button class="btn btn-light btn-sm rounded-circle p-2" title="Informasaun Chat / Membru" onclick="openChatInfoModal()">
                            <i class="bi bi-info-circle"></i>
                        </button>
                    </div>
                </div>

                <!-- Messages Container -->
                <div class="chat-messages-container" id="messagesContainer">
                    <!-- Messages injected dynamically by JS -->
                </div>

                <!-- Footer / Input Form -->
                <div class="chat-window-footer">
                    <!-- Replying quote banner -->
                    <div class="replying-banner d-none" id="replyingBanner">
                        <div>
                            <div class="fw-bold text-primary" style="font-size: 0.75rem;" id="replyingToName">Responde ba...</div>
                            <div class="text-muted text-truncate" style="font-size: 0.75rem; max-width: 500px;" id="replyingToSnippet">...</div>
                        </div>
                        <button type="button" class="btn-close" style="font-size: 0.65rem;" onclick="cancelReply()"></button>
                    </div>

                    <!-- Staged file attachment preview -->
                    <div class="attachment-staging-box d-none" id="attachmentStagingBox">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-paperclip fs-5 text-primary"></i>
                            <div>
                                <span class="fw-bold text-dark" id="stagedFileName">file.pdf</span>
                                <span class="text-muted ms-2" id="stagedFileSize">(1.2 MB)</span>
                            </div>
                        </div>
                        <button type="button" class="btn-close" style="font-size: 0.65rem;" onclick="removeStagedAttachment()"></button>
                    </div>

                    <!-- Typing indicator line -->
                    <div class="text-muted small ps-2 pb-1 d-none fst-italic" style="font-size: 0.72rem;" id="activeTypingIndicator">
                        <i class="bi bi-pencil-fill me-1"></i> <span></span>
                    </div>

                    <!-- Input Controls -->
                    <form id="sendMessageForm" onsubmit="handleSendMessage(event)">
                        <input type="file" id="chatFileInput" class="d-none" onchange="handleFileSelected(event)">
                        
                        <div class="chat-input-row">
                            <!-- Attachment Button -->
                            <div class="dropdown">
                                <button class="btn btn-light rounded-circle p-2 border" type="button" data-bs-toggle="dropdown" title="Anexa Arkivu">
                                    <i class="bi bi-paperclip fs-5 text-secondary"></i>
                                </button>
                                <ul class="dropdown-menu shadow border-0 p-2" style="font-size: 0.82rem;">
                                    <li>
                                        <a class="dropdown-item rounded py-1 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="triggerFileInput('*')">
                                            <i class="bi bi-file-earmark-text text-primary fs-6"></i>
                                            <span>Dokumentu (PDF, Word, Excel, PPT, ZIP)</span>
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item rounded py-1 d-flex align-items-center gap-2" href="javascript:void(0)" onclick="triggerFileInput('image/*')">
                                            <i class="bi bi-image text-success fs-6"></i>
                                            <span>Fotografia / Imajen (JPG, PNG, WEBP)</span>
                                        </a>
                                    </li>
                                </ul>
                            </div>

                            <!-- Text Area -->
                            <textarea class="chat-textarea" id="chatTextInput" placeholder="Hakerek mensajen iha ne'e... (Enter atu haruka, Shift+Enter ba liña foun)" rows="1" onkeydown="handleTextareaKeydown(event)" oninput="handleTypingEvent()"></textarea>

                            <!-- Send Button -->
                            <button type="submit" class="btn-chat-send" id="btnSendMessage" title="Haruka Mensajen">
                                <i class="bi bi-send-fill fs-5"></i>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODALS ================= -->

<!-- 1. Modal: Kontaktu Foun (Start Direct Chat) -->
<div class="modal fade" id="contactsModal" tabindex="-1" aria-labelledby="contactsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white" style="background:#0e2238;">
                <h6 class="modal-title fw-bold" id="contactsModalLabel"><i class="bi bi-person-lines-fill me-2"></i> Lista Kontaktu Funsionáriu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <div class="mb-3">
                    <input type="text" class="form-control form-control-sm" id="searchContactInput" placeholder="Buka tuir naran, kargu ka departamentu..." oninput="filterContactsList()">
                </div>
                <div class="mb-2 d-flex gap-1 overflow-auto pb-1" id="deptFilterPills">
                    <button class="btn btn-xs btn-outline-dark active rounded-pill px-2 py-0" style="font-size:0.75rem;" onclick="filterContactDept('', this)">Hotu</button>
                    @foreach($departments as $dept)
                        <button class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-0" style="font-size:0.75rem;" onclick="filterContactDept('{{ $dept }}', this)">{{ Str::limit($dept, 18) }}</button>
                    @endforeach
                </div>
                <div class="list-group list-group-flush border-top" id="contactsListContainer">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 2. Modal: Kria Grupu Foun -->
<div class="modal fade" id="createGroupModal" tabindex="-1" aria-labelledby="createGroupModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white" style="background:#0e2238;">
                <h6 class="modal-title fw-bold" id="createGroupModalLabel"><i class="bi bi-people-fill me-2"></i> Kria Grupu Komunikasaun Foun</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="createGroupForm" onsubmit="handleCreateGroup(event)" enctype="multipart/form-data">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Naran Grupu <span class="text-danger">*</span></label>
                                <input type="text" name="title" class="form-control form-control-sm" placeholder="Ezemplu: Departamentu Finansas / Ekipa Monitorizasaun" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Deskrisaun Grupu</label>
                                <textarea name="description" class="form-control form-control-sm" rows="2" placeholder="Objetivu ka finalidade husi grupu ida-ne'e..."></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Fotografia Grupu (Opsionál)</label>
                                <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*">
                            </div>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-bold">Hili Membru Grupu <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-sm mb-2" id="searchGroupMemberInput" placeholder="Filtra funsionáriu..." oninput="filterGroupMemberList()">
                            <div class="border rounded p-2 overflow-auto" style="max-height: 220px;" id="groupMembersCheckboxList">
                                <!-- Populated dynamically -->
                            </div>
                            <small class="text-muted" style="font-size: 0.7rem;">Membru bele aumenta ka hasai fali husi administradór grupu.</small>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-light p-2">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnSubmitCreateGroup"><i class="bi bi-check2-circle me-1"></i> Kria Grupu Agora</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- 3. Modal: Informasaun Chat / Membru Grupu -->
<div class="modal fade" id="chatInfoModal" tabindex="-1" aria-labelledby="chatInfoModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white" style="background:#0e2238;">
                <h6 class="modal-title fw-bold" id="chatInfoModalLabel"><i class="bi bi-info-circle me-2"></i> Informasaun Komunikasaun</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4" id="chatInfoModalBody">
                <!-- Injected dynamically -->
            </div>
        </div>
    </div>
</div>

<!-- 4. Modal: Forward Mensajen -->
<div class="modal fade" id="forwardModal" tabindex="-1" aria-labelledby="forwardModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white" style="background:#0e2238;">
                <h6 class="modal-title fw-bold" id="forwardModalLabel"><i class="bi bi-forward me-2"></i> Forward Mensajen</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-3">
                <input type="hidden" id="forwardMessageId">
                <div class="mb-3">
                    <input type="text" class="form-control form-control-sm" id="forwardSearchInput" placeholder="Buka konversasaun destinatáriu..." oninput="filterForwardList()">
                </div>
                <div class="list-group list-group-flush border-top" style="max-height: 300px; overflow-y: auto;" id="forwardConversationList">
                    <!-- Populated by JS -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- 5. Modal: Image & PDF Lightbox Preview -->
<div class="modal fade" id="previewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content bg-transparent border-0 shadow-none">
            <div class="modal-header border-0 pb-0 justify-content-end">
                <button type="button" class="btn btn-light rounded-circle p-2 shadow" data-bs-dismiss="modal"><i class="bi bi-x-lg"></i></button>
            </div>
            <div class="modal-body text-center p-2" id="previewModalBody">
                <!-- Injected by JS -->
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // App State
    let currentConversationId = {{ $initialConversationId ? (int)$initialConversationId : 'null' }};
    let initialUserId = {{ $initialUserId ? (int)$initialUserId : 'null' }};
    let currentTab = 'all';
    let currentConversations = [];
    let currentMessages = [];
    let activeChatData = null;
    let replyingMessage = null;
    let stagedAttachmentFile = null;
    let chatPollingTimer = null;
    let conversationsPollingTimer = null;
    let typingDebounceTimer = null;
    let isUserTyping = false;
    let allContacts = [];

    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

    // Document Ready
    $(document).ready(function() {
        loadConversations();
        fetchAllContacts();

        // If initial user provided, start direct chat
        if (initialUserId) {
            startDirectWithUser(initialUserId);
        }

        // Search conversations input
        $('#searchConversationInput').on('input', function() {
            renderConversationsList();
        });

        // Background polling for conversations
        conversationsPollingTimer = setInterval(loadConversations, 6000);
    });

    // 1. Load Conversations for sidebar
    function loadConversations() {
        const search = $('#searchConversationInput').val() || '';
        $.ajax({
            url: "{{ route('messages.conversations') }}",
            type: 'GET',
            data: { tab: currentTab, search: search },
            success: function(res) {
                if (res.success) {
                    currentConversations = res.conversations;
                    renderConversationsList();

                    // If we have an active conversation, update its typing status or snippet in real-time
                    if (currentConversationId) {
                        const activeConv = currentConversations.find(c => c.id === currentConversationId);
                        if (activeConv && activeConv.typing_text) {
                            $('#activeTypingIndicator').removeClass('d-none').find('span').text(activeConv.typing_text);
                        } else {
                            $('#activeTypingIndicator').addClass('d-none');
                        }
                    }
                }
            }
        });
    }

    // Render Conversation List
    function renderConversationsList() {
        const container = $('#conversationList');
        const search = ($('#searchConversationInput').val() || '').toLowerCase();

        let filtered = currentConversations;
        if (search) {
            filtered = currentConversations.filter(c => 
                c.display_name.toLowerCase().includes(search) || 
                (c.subtitle && c.subtitle.toLowerCase().includes(search))
            );
        }

        if (filtered.length === 0) {
            container.html(`
                <li class="p-4 text-center text-muted small">
                    <i class="bi bi-chat-left-dots fs-3 d-block mb-1 text-secondary"></i>
                    La iha konversasaun hetan iha aba ida-ne'e.
                </li>
            `);
            return;
        }

        let html = '';
        filtered.forEach(c => {
            const isActive = (c.id === currentConversationId) ? 'active' : '';
            const unreadBadge = (c.unread_count > 0) ? `<span class="badge bg-success rounded-pill">${c.unread_count}</span>` : '';
            const starIcon = c.is_starred ? `<i class="bi bi-star-fill text-warning ms-1" style="font-size:0.75rem;"></i>` : '';
            const muteIcon = c.is_muted ? `<i class="bi bi-bell-slash text-muted ms-1" style="font-size:0.75rem;"></i>` : '';
            
            // Checkmark icon for outgoing snippet
            let tickHtml = '';
            if (c.last_message && c.last_message.is_me) {
                if (c.last_message.status === 'read') {
                    tickHtml = '<i class="bi bi-check2-all text-info me-1" title="Lee ona"></i>';
                } else if (c.last_message.status === 'delivered') {
                    tickHtml = '<i class="bi bi-check2-all text-muted me-1" title="To\'o ona"></i>';
                } else {
                    tickHtml = '<i class="bi bi-check2 text-muted me-1" title="Haruka ona"></i>';
                }
            }

            // Online indicator dot for direct chats
            let onlineDot = '';
            if (!c.is_group && c.is_online) {
                onlineDot = '<span class="online-indicator-dot bg-success"></span>';
            }

            // Avatar representation
            let avatarHtml = '';
            if (c.avatar) {
                avatarHtml = `<img src="${c.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">`;
            } else {
                avatarHtml = c.is_group ? '<i class="bi bi-people-fill"></i>' : c.display_name.charAt(0).toUpperCase();
            }

            const previewText = c.typing_text ? `<span class="text-success fw-bold">${c.typing_text}</span>` : `${tickHtml}${c.last_message ? c.last_message.snippet : ''}`;

            html += `
                <li class="chat-list-item ${isActive}" onclick="openConversation(${c.id})">
                    <div class="user-avatar-circle" style="${c.is_group ? 'background:#d97706;' : ''}">
                        ${avatarHtml}
                        ${onlineDot}
                    </div>
                    <div class="chat-list-info">
                        <div class="chat-list-title-row">
                            <span class="chat-list-name">${c.display_name} ${starIcon} ${muteIcon}</span>
                            <span class="chat-list-time">${c.last_message ? c.last_message.time : ''}</span>
                        </div>
                        <div class="chat-list-preview-row">
                            <span class="chat-list-snippet">${previewText}</span>
                            ${unreadBadge}
                        </div>
                    </div>
                </li>
            `;
        });

        container.html(html);
    }

    // 2. Filter Tab
    function filterTab(tab, el) {
        currentTab = tab;
        $('.chat-tab-btn').removeClass('active');
        $(el).addClass('active');
        loadConversations();
    }

    // 3. Open Conversation
    function openConversation(id) {
        currentConversationId = id;
        $('#chatLayout').addClass('chat-open');
        $('#chatEmptyState').addClass('d-none');
        $('#activeChatPane').removeClass('d-none').addClass('d-flex');

        // Stop previous polling
        if (chatPollingTimer) clearInterval(chatPollingTimer);

        renderConversationsList();

        $('#messagesContainer').html(`
            <div class="text-center p-4 text-muted">
                <div class="spinner-border spinner-border-sm text-primary mb-1"></div>
                <div class="small">Karrega hela mensajen...</div>
            </div>
        `);

        // Fetch messages and conversation metadata
        $.ajax({
            url: `{{ url('/mensajen-internu/conversations') }}/${id}/messages`,
            type: 'GET',
            success: function(res) {
                if (res.success) {
                    activeChatData = res.conversation;
                    currentMessages = res.messages;
                    renderChatHeader();
                    renderMessages();

                    // Start active chat polling (every 2.5s)
                    chatPollingTimer = setInterval(pollChatUpdates, 2500);

                    // Sync global unread count
                    if (window.syncGlobalUnreadMessages) syncGlobalUnreadMessages();
                }
            },
            error: function(err) {
                alert('Erro karrega konversasaun: ' + (err.responseJSON ? err.responseJSON.message : ''));
            }
        });
    }

    // Render Chat Header
    function renderChatHeader() {
        if (!activeChatData) return;

        // Avatar
        const avatarContainer = $('#chatHeaderAvatar');
        if (activeChatData.avatar) {
            avatarContainer.html(`<img src="${activeChatData.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">`);
        } else {
            avatarContainer.html(activeChatData.is_group ? '<i class="bi bi-people-fill"></i>' : activeChatData.display_name.charAt(0).toUpperCase());
            avatarContainer.css('background', activeChatData.is_group ? '#d97706' : '#1e3a8a');
        }

        $('#chatHeaderTitle').text(activeChatData.display_name);

        if (activeChatData.is_group) {
            $('#chatHeaderGroupBadge').removeClass('d-none');
            $('#chatHeaderSubtitle').text(activeChatData.subtitle);
        } else {
            $('#chatHeaderGroupBadge').addClass('d-none');
            const other = activeChatData.other_user;
            if (other) {
                const presenceText = other.is_online ? '<span class="text-success fw-bold">Online</span>' : (other.presence ? other.presence.label : 'Offline');
                $('#chatHeaderSubtitle').html(`${activeChatData.subtitle ? activeChatData.subtitle + ' • ' : ''}${presenceText}`);
            } else {
                $('#chatHeaderSubtitle').text(activeChatData.subtitle);
            }
        }

        // Action icons status
        $('#btnToggleStar i').attr('class', activeChatData.is_starred ? 'bi bi-star-fill text-warning' : 'bi bi-star');
        $('#btnToggleMute i').attr('class', activeChatData.is_muted ? 'bi bi-bell-slash-fill text-danger' : 'bi bi-bell');
        $('#btnToggleArchive i').attr('class', activeChatData.is_archived ? 'bi bi-archive-fill text-primary' : 'bi bi-archive');
    }

    // Render Messages inside Chat Area
    function renderMessages() {
        const container = $('#messagesContainer');
        container.empty();

        if (currentMessages.length === 0) {
            container.html(`
                <div class="text-center p-4 text-muted small my-auto">
                    <i class="bi bi-chat-square-text fs-2 text-secondary d-block mb-2"></i>
                    Seidauk iha mensajen iha konversasaun ida-ne'e.<br>Hakerek mensajen foun iha kraik atu hahú komunikasaun!
                </div>
            `);
            return;
        }

        let lastDate = null;

        currentMessages.forEach(m => {
            // Date separator
            if (m.date !== lastDate) {
                container.append(`<div class="date-separator">${m.date}</div>`);
                lastDate = m.date;
            }

            // Message Bubble
            if (m.type === 'system') {
                container.append(`
                    <div class="text-center my-2">
                        <span class="badge bg-secondary-subtle text-secondary border px-3 py-1" style="font-size:0.75rem; border-radius:12px;">
                            <i class="bi bi-info-circle me-1"></i> ${m.body}
                        </span>
                    </div>
                `);
                return;
            }

            const rowClass = m.is_me ? 'outgoing' : 'incoming';
            
            // Delivery checkmark for outgoing
            let tickHtml = '';
            if (m.is_me) {
                if (m.status === 'read') {
                    tickHtml = '<i class="bi bi-check2-all tick-read ms-1" title="Lee ona"></i>';
                } else if (m.status === 'delivered') {
                    tickHtml = '<i class="bi bi-check2-all tick-delivered ms-1" title="To\'o ona"></i>';
                } else {
                    tickHtml = '<i class="bi bi-check2 tick-delivered ms-1" title="Haruka ona"></i>';
                }
            }

            // Sender name (only for incoming in groups)
            let senderNameHtml = '';
            if (!m.is_me && activeChatData && activeChatData.is_group) {
                senderNameHtml = `<div class="message-sender-name">${m.sender_name}</div>`;
            }

            // Reply quote preview
            let replyQuoteHtml = '';
            if (m.reply_to) {
                replyQuoteHtml = `
                    <div class="message-reply-quote" onclick="scrollToMessage(${m.reply_to.id})">
                        <div class="message-reply-quote-sender">${m.reply_to.sender_name}</div>
                        <div class="text-truncate text-muted">${m.reply_to.body}</div>
                    </div>
                `;
            }

            // Forwarded tag
            let forwardTagHtml = '';
            if (m.forward_from) {
                forwardTagHtml = `<div class="text-muted small fst-italic mb-1" style="font-size:0.68rem;"><i class="bi bi-forward me-1"></i> Haruka hikas (Forwarded)</div>`;
            }

            // Attachments
            let attachmentsHtml = '';
            if (m.attachments && m.attachments.length > 0) {
                m.attachments.forEach(att => {
                    if (att.is_image) {
                        attachmentsHtml += `
                            <img src="${att.url}" class="attachment-image-thumb img-fluid" onclick="openImagePreview('${att.url}', '${att.file_name}')">
                        `;
                    } else {
                        attachmentsHtml += `
                            <div class="attachment-preview-card">
                                <i class="${att.icon_class} fs-2"></i>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-bold text-dark text-truncate" style="font-size:0.82rem;">${att.file_name}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">${att.file_size} • ${att.file_type.toUpperCase()}</div>
                                </div>
                                <div class="d-flex gap-1">
                                    ${att.is_pdf ? `<button class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size:0.72rem;" onclick="openPdfPreview('${att.url}', '${att.file_name}')">Haree</button>` : ''}
                                    <a href="${att.download_url}" class="btn btn-primary btn-sm py-0 px-2" style="font-size:0.72rem;" download><i class="bi bi-download"></i></a>
                                </div>
                            </div>
                        `;
                    }
                });
            }

            // Actions Dropdown Menu for message
            const actionDropdown = `
                <div class="dropdown d-inline-block float-end ms-2">
                    <button class="btn btn-link btn-sm p-0 text-muted border-0 opacity-50 hover-opacity-100" data-bs-toggle="dropdown" style="font-size:0.75rem;">
                        <i class="bi bi-chevron-down"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="font-size:0.78rem;">
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="startReply(${m.id}, '${escapeJs(m.sender_name)}', '${escapeJs(m.body || 'Arkivu')}')"><i class="bi bi-reply me-2 text-primary"></i> Responde</a></li>
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="copyMessageText('${escapeJs(m.body)}')"><i class="bi bi-copy me-2 text-secondary"></i> Kopia Testu</a></li>
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="openForwardModal(${m.id})"><i class="bi bi-forward me-2 text-info"></i> Forward</a></li>
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="reactToMessage(${m.id}, '👍')">👍 Like</a></li>
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="reactToMessage(${m.id}, '❤️')">❤️ Love</a></li>
                        <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="reactToMessage(${m.id}, '🙏')">🙏 Obrigadu</a></li>
                        ${m.is_me && !m.deleted_for_all ? `
                            <li><hr class="dropdown-divider my-1"></li>
                            <li><a class="dropdown-item py-1" href="javascript:void(0)" onclick="startEditMessage(${m.id}, '${escapeJs(m.body)}')"><i class="bi bi-pencil me-2 text-warning"></i> Hadia (Edit)</a></li>
                        ` : ''}
                        <li><hr class="dropdown-divider my-1"></li>
                        ${(m.is_me || (activeChatData && activeChatData.is_admin)) && !m.deleted_for_all ? `
                            <li><a class="dropdown-item py-1 text-danger" href="javascript:void(0)" onclick="deleteMessagePrompt(${m.id}, 'for_everyone')"><i class="bi bi-trash3 me-2"></i> Apaga ba ema hotu</a></li>
                        ` : ''}
                        <li><a class="dropdown-item py-1 text-danger" href="javascript:void(0)" onclick="deleteMessagePrompt(${m.id}, 'for_me')"><i class="bi bi-trash me-2"></i> Apaga ba ha'u</a></li>
                    </ul>
                </div>
            `;

            // Edited indicator
            const editedTag = m.is_edited ? '<span class="text-muted fst-italic me-1" style="font-size:0.68rem;">(editadu)</span>' : '';

            // Reactions row
            let reactionsHtml = '';
            if (m.reactions && m.reactions.length > 0) {
                let pills = '';
                m.reactions.forEach(r => {
                    pills += `<span class="reaction-pill ${r.has_reacted ? 'border-primary' : ''}" onclick="reactToMessage(${m.id}, '${r.emoji}')" title="${r.users}">${r.emoji} ${r.count}</span>`;
                });
                reactionsHtml = `<div class="message-reactions-row">${pills}</div>`;
            }

            container.append(`
                <div class="message-row ${rowClass}" id="msg-${m.id}">
                    <div class="message-bubble">
                        ${actionDropdown}
                        ${senderNameHtml}
                        ${forwardTagHtml}
                        ${replyQuoteHtml}
                        ${attachmentsHtml}
                        <div class="message-text">${formatMessageText(m.body || '')}</div>
                        <div class="message-meta">
                            ${editedTag}
                            <span>${m.time}</span>
                            ${tickHtml}
                        </div>
                    </div>
                </div>
                ${reactionsHtml}
            `);
        });

        scrollMessagesToBottom();
    }

    // Scroll chat to bottom
    function scrollMessagesToBottom() {
        const container = document.getElementById('messagesContainer');
        if (container) {
            container.scrollTop = container.scrollHeight;
        }
    }

    // Poll updates for active conversation
    function pollChatUpdates() {
        if (!currentConversationId) return;

        const lastId = currentMessages.length > 0 ? currentMessages[currentMessages.length - 1].id : 0;

        $.ajax({
            url: `{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/updates`,
            type: 'GET',
            data: { last_message_id: lastId },
            success: function(res) {
                if (res.success) {
                    // 1. If new messages arrived
                    if (res.new_messages && res.new_messages.length > 0) {
                        res.new_messages.forEach(nm => {
                            if (!currentMessages.some(m => m.id === nm.id)) {
                                currentMessages.push(nm);
                            }
                        });
                        renderMessages();
                        playMessagePing();
                    }

                    // 2. Typing indicator
                    if (res.typing_text) {
                        $('#activeTypingIndicator').removeClass('d-none').find('span').text(res.typing_text);
                    } else {
                        $('#activeTypingIndicator').addClass('d-none');
                    }

                    // 3. Status updates for sent messages (e.g. read receipts)
                    if (res.status_updates && res.status_updates.length > 0) {
                        res.status_updates.forEach(su => {
                            const found = currentMessages.find(m => m.id === su.id);
                            if (found && found.status !== su.status) {
                                found.status = su.status;
                                // update tick icon in DOM
                                const tick = $(`#msg-${su.id} .message-meta i`);
                                if (su.status === 'read') {
                                    tick.attr('class', 'bi bi-check2-all tick-read ms-1').attr('title', 'Lee ona');
                                } else if (su.status === 'delivered') {
                                    tick.attr('class', 'bi bi-check2-all tick-delivered ms-1').attr('title', 'To\'o ona');
                                }
                            }
                        });
                    }

                    // 4. Other user online status
                    if (activeChatData && !activeChatData.is_group && res.other_user_presence) {
                        const presenceText = res.other_user_online ? '<span class="text-success fw-bold">Online</span>' : res.other_user_presence.label;
                        $('#chatHeaderSubtitle').html(`${activeChatData.subtitle ? activeChatData.subtitle + ' • ' : ''}${presenceText}`);
                    }
                }
            }
        });
    }

    // Handle Send Message
    function handleSendMessage(e) {
        e.preventDefault();
        if (!currentConversationId) return;

        const textInput = $('#chatTextInput');
        const text = textInput.val().trim();
        const replyId = replyingMessage ? replyingMessage.id : null;

        if (!text && !stagedAttachmentFile) {
            return;
        }

        const formData = new FormData();
        if (text) formData.append('body', text);
        if (replyId) formData.append('reply_to_id', replyId);
        if (stagedAttachmentFile) formData.append('attachment', stagedAttachmentFile);

        // Clear input immediately for snappy UX
        textInput.val('').css('height', '40px');
        cancelReply();
        removeStagedAttachment();

        $('#btnSendMessage').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');

        $.ajax({
            url: `{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/messages`,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                $('#btnSendMessage').prop('disabled', false).html('<i class="bi bi-send-fill fs-5"></i>');
                if (res.success) {
                    currentMessages.push(res.message);
                    renderMessages();
                    loadConversations();
                }
            },
            error: function(err) {
                $('#btnSendMessage').prop('disabled', false).html('<i class="bi bi-send-fill fs-5"></i>');
                alert('Erro durante haruka mensajen: ' + (err.responseJSON ? err.responseJSON.message : ''));
            }
        });
    }

    // Textarea Keydown (Enter to send, Shift+Enter for new line)
    function handleTextareaKeydown(e) {
        if (e.key === 'Enter' && !e.shiftKey) {
            e.preventDefault();
            $('#sendMessageForm').submit();
        }
    }

    // Typing Event Debounce
    function handleTypingEvent() {
        if (!currentConversationId) return;

        if (!isUserTyping) {
            isUserTyping = true;
            sendTypingStatus(true);
        }

        clearTimeout(typingDebounceTimer);
        typingDebounceTimer = setTimeout(() => {
            isUserTyping = false;
            sendTypingStatus(false);
        }, 3000);
    }

    function sendTypingStatus(typing) {
        if (!currentConversationId) return;
        $.ajax({
            url: `{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/typing`,
            type: 'POST',
            data: { is_typing: typing ? 1 : 0 },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
        });
    }

    // Trigger File Input
    function triggerFileInput(accept) {
        const input = $('#chatFileInput');
        input.attr('accept', accept);
        input.click();
    }

    // Handle File Selected
    function handleFileSelected(e) {
        const file = e.target.files[0];
        if (!file) return;

        const maxMb = {{ $maxFileSizeMb }};
        if (file.size > maxMb * 1024 * 1024) {
            alert(`Tamanhu arkivu boot liu limitasaun (${maxMb} MB).`);
            e.target.value = '';
            return;
        }

        stagedAttachmentFile = file;
        $('#stagedFileName').text(file.name);
        $('#stagedFileSize').text('(' + formatBytes(file.size) + ')');
        $('#attachmentStagingBox').removeClass('d-none');
        $('#chatTextInput').focus();
    }

    function removeStagedAttachment() {
        stagedAttachmentFile = null;
        $('#chatFileInput').val('');
        $('#attachmentStagingBox').addClass('d-none');
    }

    // Reply Management
    function startReply(msgId, senderName, snippet) {
        replyingMessage = { id: msgId, name: senderName, text: snippet };
        $('#replyingToName').text(`Responde ba ${senderName}:`);
        $('#replyingToSnippet').text(snippet);
        $('#replyingBanner').removeClass('d-none');
        $('#chatTextInput').focus();
    }

    function cancelReply() {
        replyingMessage = null;
        $('#replyingBanner').addClass('d-none');
    }

    // Edit Message
    function startEditMessage(msgId, currentText) {
        const newText = prompt('Hadia mensajen:', currentText);
        if (newText !== null && newText.trim() !== '' && newText !== currentText) {
            $.ajax({
                url: `{{ url('/mensajen-internu/messages') }}/${msgId}`,
                type: 'PUT',
                data: { body: newText },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: function(res) {
                    if (res.success) {
                        const m = currentMessages.find(item => item.id === msgId);
                        if (m) {
                            m.body = res.body;
                            m.is_edited = true;
                            renderMessages();
                        }
                    }
                },
                error: function(err) {
                    alert('Erro durante hadia: ' + (err.responseJSON ? err.responseJSON.message : ''));
                }
            });
        }
    }

    // Delete Message
    function deleteMessagePrompt(msgId, type) {
        const confirmText = (type === 'for_everyone') 
            ? "Ita-boot hakarak apaga mensajen ne'e ba ema hotu?" 
            : "Ita-boot hakarak apaga mensajen ne'e ba ita-boot nia an de'it?";
        
        if (confirm(confirmText)) {
            $.ajax({
                url: `{{ url('/mensajen-internu/messages') }}/${msgId}`,
                type: 'DELETE',
                data: { delete_type: type },
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: function(res) {
                    if (res.success) {
                        if (type === 'for_everyone') {
                            const m = currentMessages.find(item => item.id === msgId);
                            if (m) {
                                m.body = '🚫 Mensajen ida-ne\'e apaga ona.';
                                m.deleted_for_all = true;
                                renderMessages();
                            }
                        } else {
                            currentMessages = currentMessages.filter(item => item.id !== msgId);
                            renderMessages();
                        }
                        loadConversations();
                    }
                }
            });
        }
    }

    // React to Message
    function reactToMessage(msgId, emoji) {
        $.ajax({
            url: `{{ url('/mensajen-internu/messages') }}/${msgId}/react`,
            type: 'POST',
            data: { reaction: emoji },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                if (res.success) {
                    const m = currentMessages.find(item => item.id === msgId);
                    if (m) {
                        m.reactions = res.reactions;
                        renderMessages();
                    }
                }
            }
        });
    }

    // Copy Message Text
    function copyMessageText(text) {
        navigator.clipboard.writeText(text).then(() => {
            alert('Mensajen kopia ona ba clipboard!');
        });
    }

    // Forward Modal
    function openForwardModal(msgId) {
        $('#forwardMessageId').val(msgId);
        renderForwardList();
        const modal = new bootstrap.Modal(document.getElementById('forwardModal'));
        modal.show();
    }

    function renderForwardList() {
        const container = $('#forwardConversationList');
        const search = ($('#forwardSearchInput').val() || '').toLowerCase();

        let list = currentConversations;
        if (search) {
            list = currentConversations.filter(c => c.display_name.toLowerCase().includes(search));
        }

        let html = '';
        list.forEach(c => {
            html += `
                <a href="javascript:void(0)" class="list-group-item list-group-item-action d-flex align-items-center justify-content-between p-2" onclick="executeForward(${c.id})">
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar-circle" style="width:32px; height:32px; font-size:12px;">
                            ${c.is_group ? '<i class="bi bi-people-fill"></i>' : c.display_name.charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size:0.85rem;">${c.display_name}</div>
                            <div class="text-muted" style="font-size:0.72rem;">${c.subtitle || ''}</div>
                        </div>
                    </div>
                    <span class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">Forward</span>
                </a>
            `;
        });
        container.html(html || '<div class="p-3 text-center text-muted small">La iha konversasaun disponivel.</div>');
    }

    function filterForwardList() {
        renderForwardList();
    }

    function executeForward(targetConvId) {
        const msgId = $('#forwardMessageId').val();
        $.ajax({
            url: `{{ url('/mensajen-internu/messages') }}/${msgId}/forward`,
            type: 'POST',
            data: { target_conversation_id: targetConvId },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                bootstrap.Modal.getInstance(document.getElementById('forwardModal')).hide();
                alert('Mensajen forward ona ho susesu!');
                loadConversations();
                if (targetConvId === currentConversationId) {
                    openConversation(targetConvId);
                }
            },
            error: function(err) {
                alert('Erro durante forward: ' + (err.responseJSON ? err.responseJSON.message : ''));
            }
        });
    }

    // Toggle Star, Mute, Archive
    function toggleCurrentStar() {
        if (!currentConversationId) return;
        $.post(`{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/toggle-star`, { _token: CSRF_TOKEN }, function(res) {
            activeChatData.is_starred = res.is_starred;
            $('#btnToggleStar i').attr('class', res.is_starred ? 'bi bi-star-fill text-warning' : 'bi bi-star');
            loadConversations();
        });
    }

    function toggleCurrentMute() {
        if (!currentConversationId) return;
        $.post(`{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/toggle-mute`, { _token: CSRF_TOKEN }, function(res) {
            activeChatData.is_muted = res.is_muted;
            $('#btnToggleMute i').attr('class', res.is_muted ? 'bi bi-bell-slash-fill text-danger' : 'bi bi-bell');
            loadConversations();
        });
    }

    function toggleCurrentArchive() {
        if (!currentConversationId) return;
        $.post(`{{ url('/mensajen-internu/conversations') }}/${currentConversationId}/toggle-archive`, { _token: CSRF_TOKEN }, function(res) {
            activeChatData.is_archived = res.is_archived;
            $('#btnToggleArchive i').attr('class', res.is_archived ? 'bi bi-archive-fill text-primary' : 'bi bi-archive');
            loadConversations();
        });
    }

    // Chat Info Modal
    function openChatInfoModal() {
        if (!activeChatData) return;

        const body = $('#chatInfoModalBody');
        let html = '';

        if (activeChatData.is_group) {
            let membersList = '';
            if (activeChatData.members) {
                activeChatData.members.forEach(m => {
                    const adminBadge = m.role === 'admin' ? '<span class="badge bg-warning text-dark ms-1">Admin Grupu</span>' : '';
                    membersList += `
                        <div class="d-flex align-items-center justify-content-between py-2 border-bottom">
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar-circle" style="width:34px; height:34px; font-size:13px;">
                                    ${m.avatar ? `<img src="${m.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">` : m.name.charAt(0).toUpperCase()}
                                </div>
                                <div>
                                    <div class="fw-bold" style="font-size:0.85rem;">${m.name} ${adminBadge}</div>
                                    <div class="text-muted" style="font-size:0.72rem;">${m.position || ''} • ${m.department || ''}</div>
                                </div>
                            </div>
                            ${activeChatData.is_admin && m.user_id !== {{ $user->id }} ? `
                                <button class="btn btn-outline-danger btn-xs" onclick="removeMemberFromGroup(${m.user_id})">Hasai</button>
                            ` : ''}
                        </div>
                    `;
                });
            }

            html = `
                <div class="text-center mb-3">
                    <div class="user-avatar-circle mx-auto mb-2" style="width:64px; height:64px; font-size:24px; background:#d97706;">
                        ${activeChatData.avatar ? `<img src="${activeChatData.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">` : '<i class="bi bi-people-fill"></i>'}
                    </div>
                    <h5 class="fw-bold mb-1">${activeChatData.title}</h5>
                    <p class="text-muted small">${activeChatData.description || 'La iha deskrisaun.'}</p>
                </div>
                <div class="mb-3">
                    <h6 class="fw-bold small border-bottom pb-1"><i class="bi bi-people me-1"></i> Lista Membru (${activeChatData.members ? activeChatData.members.length : 0})</h6>
                    <div style="max-height: 200px; overflow-y: auto;">
                        ${membersList}
                    </div>
                </div>
                <div class="text-center pt-2">
                    <button class="btn btn-outline-danger btn-sm" onclick="leaveGroup()"><i class="bi bi-box-arrow-right me-1"></i> Sai Husi Grupu</button>
                </div>
            `;
        } else {
            const other = activeChatData.other_user;
            html = `
                <div class="text-center mb-3">
                    <div class="user-avatar-circle mx-auto mb-2" style="width:64px; height:64px; font-size:24px;">
                        ${other && other.avatar ? `<img src="${other.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">` : (other ? other.name.charAt(0).toUpperCase() : 'U')}
                    </div>
                    <h5 class="fw-bold mb-1">${other ? other.name : activeChatData.display_name}</h5>
                    <div class="badge bg-primary px-3 py-1 mb-2">${other ? other.position : ''}</div>
                    <div class="text-muted small">${other ? other.department : ''}</div>
                </div>
                <div class="border rounded p-3 bg-light text-start small">
                    <div class="mb-2"><strong>Telefone:</strong> ${other && other.phone ? other.phone : '-'}</div>
                    <div class="mb-2"><strong>E-mail:</strong> ${other && other.email ? other.email : '-'}</div>
                    <div><strong>Status:</strong> ${other && other.presence ? other.presence.label : '-'}</div>
                </div>
            `;
        }

        body.html(html);
        const modal = new bootstrap.Modal(document.getElementById('chatInfoModal'));
        modal.show();
    }

    function removeMemberFromGroup(userId) {
        if (confirm("Ita-boot hakarak duni hasai membru ne'e husi grupu?")) {
            $.ajax({
                url: `{{ url('/mensajen-internu/groups') }}/${currentConversationId}/members/${userId}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: function(res) {
                    alert(res.message);
                    bootstrap.Modal.getInstance(document.getElementById('chatInfoModal')).hide();
                    openConversation(currentConversationId);
                }
            });
        }
    }

    function leaveGroup() {
        if (confirm("Ita-boot hakarak duni sai husi grupu ida-ne'e?")) {
            $.ajax({
                url: `{{ url('/mensajen-internu/groups') }}/${currentConversationId}/members/{{ $user->id }}`,
                type: 'DELETE',
                headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
                success: function(res) {
                    alert(res.message);
                    bootstrap.Modal.getInstance(document.getElementById('chatInfoModal')).hide();
                    location.reload();
                }
            });
        }
    }

    // 4. Fetch All Contacts for Start Chat modal & Group modal
    function fetchAllContacts() {
        $.ajax({
            url: "{{ route('messages.contacts') }}",
            type: 'GET',
            success: function(res) {
                if (res.success) {
                    allContacts = res.contacts;
                    renderContactsList();
                    renderGroupMemberList();
                }
            }
        });
    }

    let contactDeptFilter = '';

    function filterContactDept(dept, el) {
        contactDeptFilter = dept;
        $('#deptFilterPills button').removeClass('btn-outline-dark active').addClass('btn-outline-secondary');
        $(el).removeClass('btn-outline-secondary').addClass('btn-outline-dark active');
        renderContactsList();
    }

    function renderContactsList() {
        const container = $('#contactsListContainer');
        const search = ($('#searchContactInput').val() || '').toLowerCase();

        let list = allContacts;
        if (contactDeptFilter) {
            list = list.filter(c => c.department === contactDeptFilter);
        }
        if (search) {
            list = list.filter(c => 
                c.name.toLowerCase().includes(search) || 
                c.position.toLowerCase().includes(search) || 
                c.department.toLowerCase().includes(search)
            );
        }

        if (list.length === 0) {
            container.html('<div class="p-3 text-center text-muted small">La iha funsionáriu hetan.</div>');
            return;
        }

        let html = '';
        list.forEach(c => {
            const onlineDot = c.is_online ? '<span class="online-indicator-dot bg-success"></span>' : '';
            html += `
                <div class="list-group-item d-flex align-items-center justify-content-between p-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="user-avatar-circle" style="width:36px; height:36px; font-size:13px;">
                            ${c.avatar ? `<img src="${c.avatar}" class="rounded-circle w-100 h-100 object-fit-cover">` : c.name.charAt(0).toUpperCase()}
                            ${onlineDot}
                        </div>
                        <div>
                            <div class="fw-bold text-dark" style="font-size:0.85rem;">${c.name}</div>
                            <div class="text-muted" style="font-size:0.72rem;">${c.position} • ${c.department}</div>
                        </div>
                    </div>
                    <button class="btn btn-sm btn-primary py-1 px-3 rounded-pill" style="font-size:0.75rem;" onclick="startDirectWithUser(${c.id})">
                        <i class="bi bi-chat-fill me-1"></i> Chat
                    </button>
                </div>
            `;
        });
        container.html(html);
    }

    function filterContactsList() {
        renderContactsList();
    }

    // Start direct chat with user
    function startDirectWithUser(userId) {
        $.ajax({
            url: "{{ route('messages.direct') }}",
            type: 'POST',
            data: { user_id: userId },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                if (res.success) {
                    const modalEl = document.getElementById('contactsModal');
                    const modal = bootstrap.Modal.getInstance(modalEl);
                    if (modal) modal.hide();

                    loadConversations();
                    openConversation(res.conversation_id);
                }
            },
            error: function(err) {
                alert('Erro: ' + (err.responseJSON ? err.responseJSON.message : ''));
            }
        });
    }

    // Render Group Member Checkboxes in Group Modal
    function renderGroupMemberList() {
        const container = $('#groupMembersCheckboxList');
        const search = ($('#searchGroupMemberInput').val() || '').toLowerCase();

        let list = allContacts;
        if (search) {
            list = list.filter(c => c.name.toLowerCase().includes(search) || c.department.toLowerCase().includes(search));
        }

        let html = '';
        list.forEach(c => {
            html += `
                <div class="form-check py-1 border-bottom">
                    <input class="form-check-input" type="checkbox" name="member_ids[]" value="${c.id}" id="grpMem_${c.id}">
                    <label class="form-check-label small" for="grpMem_${c.id}">
                        <strong>${c.name}</strong> <span class="text-muted">(${c.position} - ${c.department})</span>
                    </label>
                </div>
            `;
        });
        container.html(html);
    }

    function filterGroupMemberList() {
        renderGroupMemberList();
    }

    // Handle Create Group Form Submit
    function handleCreateGroup(e) {
        e.preventDefault();
        const form = document.getElementById('createGroupForm');
        const formData = new FormData(form);

        $('#btnSubmitCreateGroup').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Kria hela...');

        $.ajax({
            url: "{{ route('messages.groups.store') }}",
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                $('#btnSubmitCreateGroup').prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Kria Grupu Agora');
                if (res.success) {
                    bootstrap.Modal.getInstance(document.getElementById('createGroupModal')).hide();
                    form.reset();
                    alert(res.message);
                    loadConversations();
                    openConversation(res.conversation_id);
                }
            },
            error: function(err) {
                $('#btnSubmitCreateGroup').prop('disabled', false).html('<i class="bi bi-check2-circle me-1"></i> Kria Grupu Agora');
                alert('Erro kria grupu: ' + (err.responseJSON ? err.responseJSON.message : ''));
            }
        });
    }

    // Set my presence status
    function setMyStatus(status) {
        $.ajax({
            url: "{{ route('messages.presence') }}",
            type: 'POST',
            data: { status: status },
            headers: { 'X-CSRF-TOKEN': CSRF_TOKEN },
            success: function(res) {
                if (res.success) {
                    $('#myStatusLabel').text(res.presence.label);
                    $('#myPresenceDot').attr('class', 'online-indicator-dot ' + res.presence.dot);
                }
            }
        });
    }

    // Lightbox image preview
    function openImagePreview(url, title) {
        $('#previewModalBody').html(`
            <img src="${url}" class="img-fluid rounded shadow" style="max-height:85vh;">
            <div class="text-white mt-2 small fw-bold">${title}</div>
        `);
        new bootstrap.Modal(document.getElementById('previewModal')).show();
    }

    // PDF Preview
    function openPdfPreview(url, title) {
        $('#previewModalBody').html(`
            <div class="bg-white rounded p-2" style="height:85vh;">
                <iframe src="${url}" width="100%" height="100%" style="border:none;"></iframe>
            </div>
        `);
        new bootstrap.Modal(document.getElementById('previewModal')).show();
    }

    // Mobile back button
    function closeChatMobile() {
        $('#chatLayout').removeClass('chat-open');
        currentConversationId = null;
        if (chatPollingTimer) clearInterval(chatPollingTimer);
    }

    // Utility: Format bytes
    function formatBytes(bytes) {
        if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
        if (bytes >= 1024) return (bytes / 1024).toFixed(0) + ' KB';
        return bytes + ' B';
    }

    // Utility: Format message text (URLs into clickable links)
    function formatMessageText(text) {
        if (!text) return '';
        const urlRegex = /(https?:\/\/[^\s]+)/g;
        return text.replace(urlRegex, url => `<a href="${url}" target="_blank" rel="noopener" class="text-primary text-decoration-underline">${url}</a>`);
    }

    function escapeJs(str) {
        return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }

    function scrollToMessage(msgId) {
        const el = document.getElementById(`msg-${msgId}`);
        if (el) {
            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            el.style.transition = 'background 0.5s';
            el.style.backgroundColor = 'rgba(255, 235, 59, 0.4)';
            setTimeout(() => { el.style.backgroundColor = ''; }, 1500);
        }
    }

    // Message incoming sound (subtle beep using AudioContext)
    function playMessagePing() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            gain.gain.setValueAtTime(0.08, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + 0.25);
            osc.start();
            osc.stop(ctx.currentTime + 0.25);
        } catch(e) {}
    }
</script>
@endpush
