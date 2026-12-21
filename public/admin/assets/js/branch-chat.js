(() => {
    const root = document.getElementById('branchChat');
    if (!root) return;

    const el = id => document.getElementById('branchChat' + id);
    const base = root.dataset.base;
    const list = el('List');
    const feed = el('Feed');
    const messages = el('Messages');
    const composer = el('Body');
    const createForm = el('Create');
    const csrf = document.querySelector('meta[name="csrf-token"]').content;
    let chats = [];
    let activeId = null;
    let activeVersion = 0;
    let groupChat = false;
    let receipts = [];
    let readers = [];
    let oldest = null;
    let latest = null;
    let loaded = false;
    let polling = false;
    let listRequestVersion = 0;
    let appliedListRequestVersion = 0;
    let messagePollVersion = 0;
    let appliedMessagePollVersion = 0;
    const readThrough = new Map();
    const pendingReads = new Set();
    let sharedProduct = null;
    let productSearchTimer;
    let productSearchVersion = 0;

    function node(tag, classes, text) {
        const element = document.createElement(tag);
        element.className = classes;
        if (text != null) element.textContent = text;
        return element;
    }

    async function request(path, data) {
        const options = { cache: 'no-store', headers: { Accept: 'application/json' } };
        if (data !== undefined) {
            options.method = 'POST';
            options.headers['Content-Type'] = 'application/json';
            options.headers['X-CSRF-TOKEN'] = csrf;
            options.body = JSON.stringify(data);
        }
        const response = await fetch(base + path, options);
        const result = await response.json().catch(() => null);
        if (!response.ok || result === null) {
            throw new Error(result?.message || 'Unable to load Team Chat.');
        }
        return result;
    }

    function error(message, target = el('Error')) {
        target.textContent = message;
        target.classList.toggle('d-none', !message);
        if (target === el('Error')) root.classList.toggle('has-chat-error', Boolean(message));
    }

    function avatar(chat) {
        const isGroup = chat.kind === 'Group';
        const badge = node('span', 'branch-chat-avatar' + (isGroup ? ' is-group' : ''));
        badge.setAttribute('aria-hidden', 'true');
        if (isGroup) {
            badge.append(node('i', 'fas fa-users'));
        } else {
            badge.textContent = chat.name.trim().split(/\s+/).slice(0, 2).map(word => word[0]).join('').toUpperCase();
        }
        return badge;
    }

    function renderList() {
        const focusedId = list.contains(document.activeElement) ? document.activeElement.dataset.chatId : null;
        const search = el('Search').value.trim().toLowerCase();
        const matches = chats.filter(chat => chat.name.toLowerCase().includes(search));
        list.replaceChildren();
        matches.forEach(chat => {
            const selected = Number(chat.id) === activeId;
            const button = node('button', 'branch-chat-row' + (selected ? ' active' : ''));
            button.type = 'button';
            button.dataset.chatId = chat.id;
            if (selected) button.setAttribute('aria-current', 'true');
            const copy = node('span', 'branch-chat-row-copy');
            const fallback = chat.kind === 'Group' ? 'Group' : 'Start a conversation';
            copy.append(node('strong', '', chat.name), node('small', '', chat.preview || fallback));
            button.append(avatar(chat), copy);
            const meta = node('span', 'branch-chat-row-meta');
            if (chat.last_message_at) {
                const time = node('time', '', chat.last_message_time);
                time.dateTime = chat.last_message_at;
                meta.append(time);
            }
            if (chat.unread_count > 0) {
                const count = node('span', 'branch-chat-unread', chat.unread_count > 99 ? '99+' : chat.unread_count);
                count.setAttribute('aria-label', chat.unread_count + ' unread messages');
                meta.append(count);
            }
            if (meta.childElementCount) button.append(meta);
            button.addEventListener('click', () => openChat(Number(chat.id), true));
            list.append(button);
            if (button.dataset.chatId === focusedId) button.focus({ preventScroll: true });
        });
        if (!matches.length) list.append(node('p', 'branch-chat-state', search ? 'No matching conversations.' : 'No conversations yet.'));
    }

    async function refreshList() {
        const version = ++listRequestVersion;
        const updated = await request('/conversations');
        if (version < appliedListRequestVersion) return;
        appliedListRequestVersion = version;
        if (JSON.stringify(chats) !== JSON.stringify(updated) || !list.querySelector('button')) {
            chats = updated;
            renderList();
        }
    }

    function messageNode(message) {
        const card = node('article', 'branch-chat-message' + (message.mine ? ' mine' : ''));
        if (!message.mine) card.dataset.incomingMessageId = message.id;
        if (!message.mine) card.append(node('div', 'branch-chat-message-author', message.branch_name + ' · ' + message.sender_name));
        if (message.body) card.append(node('p', 'branch-chat-message-text', message.body));
        if (message.product) {
            const shared = node('div', 'border rounded p-2 my-1 bg-light');
            shared.append(node('strong', 'd-block', message.product.name));
            const sku = message.product.sku ? 'SKU ' + message.product.sku + ' · ' : '';
            const quantity = Number(message.product.quantity).toLocaleString('en-IN');
            shared.append(node('small', 'text-muted', sku + 'Stock at time shared: ' + quantity));
            card.append(shared);
        }
        const timestamp = node('time', '', message.created_at);
        const match = message.created_at.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
        if (match) {
            const [, year, month, day, hour, minute] = match;
            const time = new Date(Number(year), Number(month) - 1, Number(day), Number(hour), Number(minute));
            const today = time.toDateString() === new Date().toDateString();
            timestamp.textContent = (today ? '' : time.toLocaleDateString('en-IN', { day: 'numeric', month: 'short' }) + ' · ')
                + time.toLocaleTimeString('en-IN', { hour: 'numeric', minute: '2-digit' });
            timestamp.dateTime = `${year}-${month}-${day}T${hour}:${minute}`;
            timestamp.title = message.created_at;
        }
        if (message.mine) {
            const meta = node('div', 'branch-chat-message-meta');
            const tick = node('span', 'branch-chat-tick');
            tick.dataset.messageId = message.id;
            tick.append(node('i', 'fas fa-check'));
            tick.firstElementChild.setAttribute('aria-hidden', 'true');
            updateTick(tick);
            meta.append(timestamp, tick);
            card.append(meta);
        } else {
            card.append(timestamp);
        }
        if (!message.show_readers) return card;

        const row = node('div', 'branch-chat-message-with-readers');
        const names = node('div', 'branch-chat-reader-names');
        names.dataset.readersFor = message.id;
        updateReaderNames(names);
        row.append(card, names);
        return row;
    }

    function updateTick(tick) {
        const messageId = Number(tick.dataset.messageId);
        const read = receipts.length > 0 && receipts.every(receipt => receipt.read_through >= messageId);
        const status = read ? (groupChat ? 'Read by all branches' : 'Read') : 'Sent';
        tick.classList.toggle('is-read', read);
        tick.firstElementChild.className = read ? 'fas fa-check-double' : 'fas fa-check';
        tick.title = status;
        tick.setAttribute('aria-label', tick.title);
    }

    function updateReaderNames(element) {
        const messageId = Number(element.dataset.readersFor);
        const names = readers.filter(reader => reader.read_through >= messageId)
            .map(reader => reader.name || 'Branch #' + reader.branch_id);
        element.hidden = names.length === 0;
        element.textContent = names.length ? 'Seen by ' + names.join(', ') : '';
    }

    function refreshReadStatus(result) {
        if (JSON.stringify(receipts) !== JSON.stringify(result.receipts)) {
            receipts = result.receipts;
            messages.querySelectorAll('.branch-chat-tick').forEach(updateTick);
        }
        if (JSON.stringify(readers) !== JSON.stringify(result.readers)) {
            readers = result.readers;
            messages.querySelectorAll('[data-readers-for]').forEach(updateReaderNames);
        }
    }

    function setProduct(product) {
        sharedProduct = product;
        el('Attached').hidden = product === null;
        el('AttachedName').textContent = product?.name ?? '';
    }

    async function acknowledgeMessages() {
        const id = activeId;
        if (!loaded || document.hidden || pendingReads.has(id)) return;
        const viewport = feed.getBoundingClientRect();
        const unreadAfter = readThrough.get(id) ?? 0;
        const visible = Array.from(messages.querySelectorAll('[data-incoming-message-id]')).findLast(card => {
            if (Number(card.dataset.incomingMessageId) <= unreadAfter) return false;
            const bounds = card.getBoundingClientRect();
            const overlap = Math.min(bounds.bottom, viewport.bottom) - Math.max(bounds.top, viewport.top);
            return overlap >= Math.min(bounds.height, 24) && overlap > 0;
        });
        if (!visible) return;

        pendingReads.add(id);
        try {
            const through = Number(visible.dataset.incomingMessageId);
            const result = await request('/conversations/' + id + '/read', { through });
            readThrough.set(id, through);
            window.setBranchChatUnread?.(result.unread_count);
            await refreshList();
        } catch {
            // The next poll can retry an unacknowledged message.
        } finally {
            pendingReads.delete(id);
        }
    }

    async function openChat(id, focusThread = false) {
        const chat = chats.find(item => Number(item.id) === id);
        if (!chat) {
            error('This conversation is unavailable for the selected branch.');
            return;
        }
        if (activeId === id && loaded) return;

        activeId = id;
        const version = ++activeVersion;
        groupChat = chat.kind === 'Group';
        receipts = [];
        readers = [];
        oldest = latest = null;
        loaded = false;
        composer.value = '';
        setProduct(null);
        error('');
        renderList();
        el('Title').textContent = chat.name;
        el('Members').textContent = chat.kind === 'Group' ? chat.members.join(' · ') : 'Branch conversation';
        el('Avatar').replaceWith(Object.assign(avatar(chat), { id: 'branchChatAvatar' }));
        el('Empty').hidden = true;
        el('Panel').hidden = false;
        root.classList.add('has-active-chat');
        if (focusThread) el('Title').focus({ preventScroll: true });
        el('Older').hidden = true;
        el('Older').disabled = false;
        el('SendButton').disabled = true;
        composer.disabled = false;
        el('Share').disabled = false;
        messages.replaceChildren(node('p', 'branch-chat-state text-center', 'Loading messages…'));
        const pageUrl = new URL(window.location.href);
        pageUrl.searchParams.set('chat', id);
        window.history.replaceState(null, '', pageUrl);

        try {
            const result = await request('/conversations/' + id + '/messages');
            if (activeVersion !== version) return;
            receipts = result.receipts;
            readers = result.readers;
            messages.replaceChildren(...result.messages.map(messageNode));
            oldest = result.messages[0]?.id ?? null;
            latest = result.messages.at(-1)?.id ?? null;
            if (!latest) messages.append(node('p', 'branch-chat-state text-center', 'No messages yet.'));
            el('Older').hidden = !result.more;
            feed.scrollTop = feed.scrollHeight;
            loaded = true;
            void acknowledgeMessages();
        } catch (failure) {
            if (activeVersion === version) {
                messages.replaceChildren();
                error(failure.message);
            }
        } finally {
            if (activeVersion === version) el('SendButton').disabled = !loaded;
        }
    }

    async function loadNewMessages() {
        if (!loaded) return;
        const id = activeId;
        const version = activeVersion;
        const cursor = latest;
        const pollVersion = ++messagePollVersion;
        const result = await request('/conversations/' + id + '/messages?after=' + (cursor ?? 0));
        if (activeVersion !== version || latest !== cursor || pollVersion < appliedMessagePollVersion) return;
        appliedMessagePollVersion = pollVersion;
        refreshReadStatus(result);
        if (!result.messages.length) return;

        const nearBottom = feed.scrollHeight - feed.scrollTop - feed.clientHeight < 60;
        if (cursor === null) messages.replaceChildren();
        messages.append(...result.messages.map(messageNode));
        oldest ??= result.messages[0].id;
        latest = result.messages.at(-1).id;
        if (nearBottom || result.messages.some(message => message.mine)) feed.scrollTop = feed.scrollHeight;
    }

    el('Search').addEventListener('input', renderList);
    el('Back').addEventListener('click', () => {
        activeId = null;
        activeVersion++;
        loaded = false;
        oldest = latest = null;
        root.classList.remove('has-active-chat');
        el('Panel').hidden = true;
        el('Empty').hidden = false;
        error('');
        const pageUrl = new URL(window.location.href);
        pageUrl.searchParams.delete('chat');
        window.history.replaceState(null, '', pageUrl);
        renderList();
        el('Search').focus({ preventScroll: true });
    });
    feed.addEventListener('scroll', acknowledgeMessages, { passive: true });

    el('Older').addEventListener('click', async () => {
        const id = activeId;
        const version = activeVersion;
        el('Older').disabled = true;
        try {
            const result = await request('/conversations/' + id + '/messages?before=' + oldest);
            if (activeVersion !== version) return;
            const height = feed.scrollHeight;
            messages.prepend(...result.messages.map(messageNode));
            oldest = result.messages[0]?.id ?? oldest;
            el('Older').hidden = !result.more;
            feed.scrollTop += feed.scrollHeight - height;
        } catch (failure) {
            if (activeVersion === version) error(failure.message);
        } finally {
            if (activeVersion === version) el('Older').disabled = false;
        }
    });

    el('NewGroup').addEventListener('click', () => {
        createForm.reset();
        error('', el('CreateError'));
        bootstrap.Modal.getOrCreateInstance(el('CreateModal')).show();
    });

    createForm.addEventListener('submit', async event => {
        event.preventDefault();
        const button = createForm.querySelector('button[type="submit"]');
        const form = new FormData(createForm);
        const branches = form.getAll('branches[]').map(Number);
        if (!branches.length) {
            error('Choose at least one branch.', el('CreateError'));
            return;
        }
        button.disabled = true;
        error('', el('CreateError'));
        try {
            const result = await request('/conversations', { name: form.get('name'), branches });
            el('Search').value = '';
            await refreshList();
            bootstrap.Modal.getInstance(el('CreateModal')).hide();
            await openChat(Number(result.id), true);
        } catch (failure) {
            error(failure.message, el('CreateError'));
        } finally {
            button.disabled = false;
        }
    });

    el('Send').addEventListener('submit', async event => {
        event.preventDefault();
        const id = activeId;
        const version = activeVersion;
        const body = composer.value.trim();
        if (!loaded || el('SendButton').disabled) return;
        if (!body && !sharedProduct) {
            composer.focus();
            return;
        }
        el('SendButton').disabled = true;
        composer.disabled = true;
        el('Share').disabled = true;
        error('');
        try {
            await request('/conversations/' + id + '/messages', { body, product_id: sharedProduct?.id ?? null });
            if (activeVersion !== version) return;
            composer.value = '';
            setProduct(null);
            await loadNewMessages();
            void acknowledgeMessages();
        } catch (failure) {
            if (activeVersion === version) error(failure.message);
        } finally {
            if (activeVersion === version) {
                el('SendButton').disabled = false;
                composer.disabled = false;
                el('Share').disabled = false;
            }
        }
    });

    el('ProductModal').addEventListener('shown.bs.modal', () => el('ProductSearch').focus());
    el('ProductModal').addEventListener('hidden.bs.modal', () => {
        productSearchVersion++;
        clearTimeout(productSearchTimer);
        el('ProductSearch').value = '';
        el('ProductResults').replaceChildren();
    });
    el('RemoveProduct').addEventListener('click', () => setProduct(null));
    el('ProductSearch').addEventListener('input', () => {
        clearTimeout(productSearchTimer);
        const search = el('ProductSearch').value.trim();
        const version = ++productSearchVersion;
        const results = el('ProductResults');
        results.replaceChildren();
        if (search.length < 2) return;
        productSearchTimer = setTimeout(async () => {
            try {
                const products = await request('/products?search=' + encodeURIComponent(search));
                if (version !== productSearchVersion) return;
                results.replaceChildren(...products.map(product => {
                    const button = node('button', 'list-group-item list-group-item-action', product.name + (product.sku ? ' · ' + product.sku : ''));
                    button.type = 'button';
                    button.addEventListener('click', () => {
                        setProduct(product);
                        bootstrap.Modal.getInstance(el('ProductModal')).hide();
                    });
                    return button;
                }));
                if (!products.length) results.append(node('p', 'text-muted small', 'No products found.'));
            } catch (failure) {
                if (version === productSearchVersion) results.textContent = failure.message;
            }
        }, 250);
    });

    async function poll() {
        if (document.hidden || polling) return;
        polling = true;
        try {
            await Promise.allSettled([refreshList(), loadNewMessages().then(acknowledgeMessages)]);
        } finally {
            polling = false;
        }
    }

    refreshList().then(() => {
        const requested = new URLSearchParams(window.location.search).get('chat');
        if (requested) return openChat(Number(requested));
    }).catch(failure => {
        list.replaceChildren(node('p', 'branch-chat-state', failure.message));
    });
    document.addEventListener('visibilitychange', poll);
    setInterval(poll, 3000);
})();
