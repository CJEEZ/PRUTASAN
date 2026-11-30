<script>
    document.addEventListener('DOMContentLoaded', function () {
        const contactItems = Array.from(document.querySelectorAll('[data-contact-item]'));
        const list = document.querySelector('[data-contact-index] .space-y-2');
        const inboxCount = document.querySelector('[data-inbox-count]');

        if (!list) {
            return;
        }

        const updatesUrl = @json(route('inquiries.inbox.updates'));
        const messagesUrl = @json(url('/inquiries/contacts'));

        const loadContactMessages = function (item) {
            const userId = (item.dataset.userId || '').trim();
            const thread = document.querySelector('[data-chat-thread]');
            if (!userId || !thread || item.dataset.needsMessages !== 'true') {
                return;
            }

            fetch(messagesUrl + '/' + encodeURIComponent(userId) + '/messages', {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Could not load this conversation.');
                    }
                    return response.json();
                })
                .then(function (payload) {
                    if (document.querySelector('[data-chat-form]')?.dataset.recipientId !== userId) {
                        return;
                    }

                    const messages = Array.isArray(payload.messages) ? payload.messages : [];
                    item.dataset.threadMessages = JSON.stringify(messages);
                    item.dataset.needsMessages = 'false';
                    window.fruitExpressCacheThreadMessages?.(messages);
                    thread.innerHTML = '';

                    if (!messages.length) {
                        const empty = document.createElement('div');
                        empty.className = 'flex min-h-[180px] items-center justify-center text-sm text-slate-500';
                        empty.textContent = 'No messages yet.';
                        thread.appendChild(empty);
                        return;
                    }

                    messages.forEach(function (message) {
                        const incoming = message.direction === 'incoming';
                        const row = document.createElement('div');
                        row.className = 'flex ' + (incoming ? 'justify-start' : 'justify-end');
                        const bubble = document.createElement('div');
                        bubble.className = 'max-w-[80%] rounded-2xl px-4 py-3 shadow-sm ' + (incoming ? 'bg-slate-100 text-slate-700' : 'bg-emerald-600 text-white');

                        if (message.is_auto_reply) {
                            const label = document.createElement('span');
                            label.className = 'mb-1 block text-[10px] font-semibold uppercase tracking-wide opacity-75';
                            label.textContent = 'Automatic reply';
                            bubble.appendChild(label);
                        }

                        const text = document.createElement('p');
                        text.className = 'whitespace-pre-line break-words text-sm leading-6';
                        text.textContent = message.text || '';
                        bubble.appendChild(text);

                        if (message.arindo && window.appendArindoMessageContext) {
                            window.appendArindoMessageContext(bubble, message.arindo);
                        }

                        const time = document.createElement('span');
                        time.className = 'mt-2 block text-[10px] font-medium ' + (incoming ? 'text-slate-500' : 'text-emerald-100');
                        time.textContent = message.time || 'Now';
                        bubble.appendChild(time);
                        row.appendChild(bubble);
                        thread.appendChild(row);
                    });

                    thread.scrollTop = thread.scrollHeight;
                })
                .catch(function (error) {
                    console.error(error);
                });
        };

        const addContact = function (userId, contact) {
            if (!contact || !contact.id) {
                return null;
            }

            const item = document.createElement('button');
            item.type = 'button';
            item.dataset.contactItem = '';
            item.dataset.userId = String(contact.id);
            item.dataset.name = contact.name || 'User';
            item.dataset.email = contact.email || '';
            item.dataset.role = contact.role || 'Member';
            item.dataset.presence = 'away';
            item.dataset.awayMinutes = '';
            item.dataset.score = '0';
            item.dataset.avatarImage = contact.profile_photo || '';
            item.dataset.threadMessages = '[]';
            item.dataset.needsMessages = 'true';
            item.className = 'flex w-full items-center gap-3 rounded-2xl bg-transparent px-3 py-3 text-left transition hover:bg-white/60';

            const avatarWrapper = document.createElement('div');
            avatarWrapper.className = 'relative';
            if (contact.profile_photo) {
                const image = document.createElement('img');
                image.src = contact.profile_photo;
                image.alt = contact.name || 'User';
                image.className = 'h-11 w-11 rounded-full object-cover';
                avatarWrapper.appendChild(image);
            } else {
                const avatar = document.createElement('div');
                avatar.className = 'flex h-11 w-11 items-center justify-center rounded-full bg-gradient-to-br from-emerald-600 to-amber-500 text-xs font-bold text-white';
                avatar.textContent = (contact.name || 'User').substring(0, 2).toUpperCase();
                avatarWrapper.appendChild(avatar);
            }

            const presence = document.createElement('span');
            presence.className = 'absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white bg-black';
            avatarWrapper.appendChild(presence);
            item.appendChild(avatarWrapper);

            const details = document.createElement('div');
            details.className = 'min-w-0 flex-1';
            const name = document.createElement('p');
            name.className = 'truncate text-sm font-semibold text-slate-800';
            name.textContent = contact.name || 'User';
            const role = document.createElement('p');
            role.className = 'truncate text-xs text-slate-500';
            role.textContent = contact.role || 'Member';
            details.appendChild(name);
            details.appendChild(role);
            item.appendChild(details);

            list.querySelector('[data-inbox-empty-state]')?.remove();
            if (typeof window.fruitExpressAddInboxContact !== 'function') {
                throw new Error('Inbox contact handler is unavailable.');
            }
            window.fruitExpressAddInboxContact(item);
            item.addEventListener('click', function () {
                loadContactMessages(item);
            });
            if (inboxCount) {
                inboxCount.textContent = String(contactItems.length);
            }
            return item;
        };

        const updateBadge = function (item, count) {
            let badge = item.querySelector('[data-message-count]');
            if (!badge) {
                const avatarWrapper = item.querySelector('.relative');
                if (!avatarWrapper) {
                    return;
                }
                badge = document.createElement('span');
                badge.dataset.messageCount = '';
                badge.className = 'absolute -right-1 -top-1 hidden h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-red-600 px-1 text-[10px] font-bold leading-none text-white shadow';
                badge.setAttribute('aria-label', '0 messages sent');
                avatarWrapper.appendChild(badge);
            }

            const messageCount = Number(count) || 0;
            badge.textContent = String(messageCount);
            badge.setAttribute('aria-label', messageCount + ' messages sent');
            badge.classList.toggle('hidden', messageCount === 0);
            badge.classList.toggle('flex', messageCount > 0);
        };

        const sortContacts = function () {
            contactItems
                .sort(function (first, second) {
                    return Number(second.dataset.score || 0) - Number(first.dataset.score || 0);
                })
                .forEach(function (item) {
                    list.appendChild(item);
                });
        };

        const refreshInbox = function () {
            fetch(updatesUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Could not refresh message inbox.');
                    }
                    return response.json();
                })
                .then(function (payload) {
                    const updates = payload.updates || {};

                    Object.keys(updates).forEach(function (userId) {
                        const update = updates[userId];
                        let item = contactItems.find(function (contactItem) {
                            return (contactItem.dataset.userId || '').trim() === userId;
                        });
                        if (!item) {
                            item = Array.from(list.querySelectorAll('[data-contact-item]')).find(function (contactItem) {
                                return (contactItem.dataset.userId || '').trim() === userId;
                            });
                            if (item) {
                                contactItems.push(item);
                            } else {
                                item = addContact(userId, update.contact);
                            }
                        }
                        if (!item) return;

                        const lastMessageAt = Date.parse(update.last_message_at || '');
                        if (Number.isFinite(lastMessageAt)) {
                            item.dataset.score = String(lastMessageAt);
                        }
                        updateBadge(item, update.message_count);
                    });

                    sortContacts();
                    if (inboxCount) {
                        inboxCount.textContent = String(contactItems.length);
                    }
                })
                .catch(function (error) {
                    console.error(error);
                });
        };

        refreshInbox();
        window.addEventListener('fruitexpress:message-sent', refreshInbox);
        window.setInterval(refreshInbox, 8000);
    });
</script>
