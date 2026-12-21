@extends('layout.app')

@section('title', 'Team Chat')

@push('css')
    <link rel="stylesheet" href="{{ image_path('admin/assets/css/branch-chat.css') }}?v={{ filemtime(public_path('admin/assets/css/branch-chat.css')) }}">
@endpush

@section('content')
    <div id="branchChat" data-base="{{ route('branch-chat.index') }}">
        <div class="branch-chat-layout">
            <nav class="branch-chat-nav" aria-label="Conversations">
                <div class="branch-chat-nav-header">
                    <div class="branch-chat-nav-title">
                        <div>
                            <h1>Team Chat</h1>
                            <p class="branch-chat-current">{{ $branch->name }}</p>
                        </div>
                        <button type="button" class="branch-chat-group-button" id="branchChatNewGroup" @disabled($branches->isEmpty())>
                            <i class="fas fa-plus" aria-hidden="true"></i> New group
                        </button>
                    </div>
                    <label class="branch-chat-search">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <input type="search" id="branchChatSearch" placeholder="Search conversations" aria-label="Search conversations" autocomplete="off">
                    </label>
                </div>
                <div class="branch-chat-list" id="branchChatList">
                    <p class="branch-chat-state">Loading conversations…</p>
                </div>
            </nav>

            <section class="branch-chat-stage" aria-label="Conversation">
                <div class="branch-chat-error alert alert-danger d-none" id="branchChatError" role="alert"></div>
                <div class="branch-chat-empty" id="branchChatEmpty">
                    <i class="fas fa-comments" aria-hidden="true"></i>
                    <h2>Select a conversation</h2>
                    <p>Choose a branch or group to start chatting.</p>
                </div>
                <div class="branch-chat-panel" id="branchChatPanel" hidden>
                    <header class="branch-chat-thread-header">
                        <button type="button" class="branch-chat-back" id="branchChatBack" aria-label="Back to conversations">
                            <i class="fas fa-arrow-left" aria-hidden="true"></i>
                        </button>
                        <span class="branch-chat-avatar" id="branchChatAvatar" aria-hidden="true"></span>
                        <div class="branch-chat-thread-copy">
                            <h2 id="branchChatTitle" tabindex="-1"></h2>
                            <p id="branchChatMembers"></p>
                        </div>
                    </header>

                    <div class="branch-chat-feed" id="branchChatFeed" tabindex="0" aria-label="Message history">
                        <button type="button" class="branch-chat-older btn btn-outline-secondary btn-sm" id="branchChatOlder" hidden>Load older messages</button>
                        <div id="branchChatMessages"></div>
                    </div>

                    <form id="branchChatSend" class="branch-chat-composer">
                        <div id="branchChatAttached" class="small mb-1" hidden>
                            <span id="branchChatAttachedName"></span>
                            <button type="button" class="btn btn-link btn-sm py-0" id="branchChatRemoveProduct">Remove</button>
                        </div>
                        <div class="branch-chat-compose-row">
                            <button type="button" class="branch-chat-share" id="branchChatShare" data-bs-toggle="modal"
                                data-bs-target="#branchChatProductModal" aria-label="Share product" title="Share product">
                                <i class="fas fa-box" aria-hidden="true"></i> <span>Share product</span>
                            </button>
                            <textarea id="branchChatBody" maxlength="2000" rows="1" placeholder="Write a message…" aria-label="Message"></textarea>
                            <button type="submit" id="branchChatSendButton" class="branch-chat-send-button" aria-label="Send message">
                                <i class="fas fa-paper-plane" aria-hidden="true"></i> <span>Send</span>
                            </button>
                        </div>
                    </form>
                </div>
            </section>
        </div>
        <div class="modal fade" id="branchChatCreateModal" tabindex="-1" aria-labelledby="branchChatCreateTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content" id="branchChatCreate">
                    <div class="modal-header">
                        <h5 class="modal-title" id="branchChatCreateTitle">New group</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">×</button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" id="branchChatCreateError" role="alert"></div>
                        <div class="mb-3">
                            <label for="branchChatName" class="form-label">Group name</label>
                            <input type="text" class="form-control" id="branchChatName" name="name" maxlength="100" required>
                        </div>
                        <fieldset>
                            <legend class="fs-6">Choose member branches</legend>
                            <div class="branch-chat-branches">
                                @forelse ($branches as $otherBranch)
                                    <label class="form-check py-1">
                                        <input class="form-check-input" type="checkbox" name="branches[]" value="{{ $otherBranch->id }}">
                                        <span class="form-check-label">{{ $otherBranch->name }}</span>
                                    </label>
                                @empty
                                    <p class="text-muted mb-0">No other active branches.</p>
                                @endforelse
                            </div>
                        </fieldset>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-submit btn-sm">Create group</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="branchChatProductModal" tabindex="-1" aria-labelledby="branchChatProductTitle" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="branchChatProductTitle">Share Product</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close">×</button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="branchChatProductSearch">Search by product name or SKU</label>
                        <input type="search" class="form-control" id="branchChatProductSearch" autocomplete="off" maxlength="100">
                        <div class="branch-chat-product-results list-group list-group-flush mt-2" id="branchChatProductResults" aria-live="polite"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('js')
    <script src="{{ image_path('admin/assets/js/branch-chat.js') }}?v={{ filemtime(public_path('admin/assets/js/branch-chat.js')) }}"></script>
@endpush
