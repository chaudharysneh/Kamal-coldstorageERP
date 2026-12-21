<a href="{{ route('branch-chat.index') }}" class="nav-link position-relative" data-branch-chat-link
    aria-label="Team Chat" title="Team Chat" @if (request()->routeIs('branch-chat.*')) aria-current="page" @endif>
    <i class="fas fa-comments" aria-hidden="true"></i>
    <span class="notification-badge d-none" data-branch-chat-count aria-hidden="true"></span>
</a>
