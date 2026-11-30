<script>
    window.appendArindoMessageContext = function (container, context) {
        if (!container || !context) {
            return;
        }

        const safeUrl = function (value) {
            if (!value) {
                return null;
            }

            try {
                const url = new URL(value, window.location.origin);
                return ['http:', 'https:'].includes(url.protocol) ? url.href : null;
            } catch (error) {
                return null;
            }
        };
        const card = document.createElement('section');
        card.className = 'mt-3 w-full max-w-sm overflow-hidden rounded-xl border border-emerald-200 bg-white text-slate-700 shadow-sm';

        const heading = document.createElement('div');
        heading.className = 'bg-emerald-50 px-3 py-2';
        const eyebrow = document.createElement('p');
        eyebrow.className = 'text-[10px] font-bold uppercase tracking-wide text-emerald-800';
        eyebrow.textContent = 'Arindo property inquiry';
        const title = document.createElement('h5');
        title.className = 'mt-0.5 break-words text-sm font-semibold text-slate-900';
        title.textContent = context.name || 'Arindo property';
        heading.append(eyebrow, title);
        card.appendChild(heading);

        const imageUrl = safeUrl(context.image);
        if (imageUrl) {
            const image = document.createElement('img');
            image.src = imageUrl;
            image.alt = context.name || 'Arindo property';
            image.className = 'max-h-48 w-full object-cover';
            card.appendChild(image);
        } else {
            const noImage = document.createElement('div');
            noImage.className = 'flex h-28 items-center justify-center bg-slate-100 text-xs text-slate-500';
            noImage.textContent = 'No property image';
            card.appendChild(noImage);
        }

        if (context.description) {
            const description = document.createElement('p');
            description.className = 'px-3 pt-3 text-xs leading-5';
            description.textContent = context.description;
            card.appendChild(description);
        }

        const details = [
            ['Price', context.price ? '₱' + context.price : null],
            ['Category', context.category],
            ['Stock', context.stock],
            ['Unit', context.unit],
            ['Status', context.status],
            ['Loan amount', context.loan_amount ? '₱' + context.loan_amount : null],
            ['Term', context.term_years !== null && context.term_years !== '' ? context.term_years + ' years' : null],
            ['Location', context.location],
            ['Postal code', context.postal_code],
            ['Map pin', context.map_location],
            ['Crop/yield details', context.crop_yield_description],
            ['Expiration', context.expiration_date],
            ['Verified', context.verified_at]
        ];
        const list = document.createElement('dl');
        list.className = 'grid grid-cols-2 gap-x-3 gap-y-2 px-3 py-3 text-[11px]';
        details.forEach(function (detail) {
            const item = document.createElement('div');
            item.className = 'min-w-0';
            const label = document.createElement('dt');
            label.className = 'font-semibold text-slate-500';
            label.textContent = detail[0];
            const value = document.createElement('dd');
            value.className = 'break-words';
            value.textContent = detail[1] !== null && detail[1] !== '' ? detail[1] : 'Not provided';
            item.append(label, value);
            list.appendChild(item);
        });
        card.appendChild(list);

        const landPhotos = Array.isArray(context.land_photos)
            ? context.land_photos.map(safeUrl).filter(Boolean)
            : [];
        if (landPhotos.length) {
            const gallery = document.createElement('div');
            gallery.className = 'border-t border-slate-100 px-3 py-3';
            const label = document.createElement('p');
            label.className = 'mb-2 text-[11px] font-semibold text-slate-700';
            label.textContent = 'Land photos';
            const images = document.createElement('div');
            images.className = 'grid grid-cols-2 gap-2';
            landPhotos.forEach(function (photoUrl) {
                const link = document.createElement('a');
                link.href = photoUrl;
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                const photo = document.createElement('img');
                photo.src = photoUrl;
                photo.alt = 'Arindo land photo';
                photo.className = 'h-20 w-full rounded-lg object-cover';
                link.appendChild(photo);
                images.appendChild(link);
            });
            gallery.append(label, images);
            card.appendChild(gallery);
        }

        const documents = [
            ['Soil report', context.soil_report_url],
            ['Legal document', context.legal_document_url]
        ].filter(function (documentLink) {
            return safeUrl(documentLink[1]);
        });
        if (documents.length) {
            const links = document.createElement('div');
            links.className = 'flex flex-wrap gap-2 border-t border-slate-100 px-3 py-3';
            documents.forEach(function (documentLink) {
                const link = document.createElement('a');
                link.href = safeUrl(documentLink[1]);
                link.target = '_blank';
                link.rel = 'noopener noreferrer';
                link.className = 'rounded-lg bg-slate-100 px-2.5 py-1.5 text-[11px] font-semibold text-emerald-800';
                link.textContent = documentLink[0];
                links.appendChild(link);
            });
            card.appendChild(links);
        }

        container.appendChild(card);
    };

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.querySelector('[data-chat-form]');
        const thread = document.querySelector('[data-chat-thread]');
        const endpointBase = @json(url('/inquiries/contacts'));
        const notificationsEndpoint = @json(route('notifications.index'));

        if (!form || !thread) {
            return;
        }

        let lastRecipientId = '';
        let lastMessagesSignature = null;
        let requestInFlight = false;
        let lastMessageNotificationId = null;
        let notificationRequestInFlight = false;

        const getRecipientId = function () {
            return form.dataset.recipientId
                || form.querySelector('input[name="recipient_id"]')?.value
                || '';
        };

        const renderMessages = function (messages) {
            thread.replaceChildren();

            if (messages.length === 0) {
                const emptyState = document.createElement('div');
                emptyState.className = 'flex min-h-[180px] items-center justify-center text-sm text-slate-500';
                emptyState.textContent = 'No messages yet.';
                thread.appendChild(emptyState);
                return;
            }

            messages.forEach(function (message) {
                const isIncoming = message.direction === 'incoming';
                const row = document.createElement('div');
                row.className = 'flex ' + (isIncoming ? 'justify-start' : 'justify-end');

                const bubble = document.createElement('div');
                bubble.className = 'max-w-[80%] rounded-2xl px-4 py-3 shadow-sm '
                    + (isIncoming ? 'bg-slate-100 text-slate-700' : 'bg-emerald-600 text-white');

                if (message.is_auto_reply) {
                    const autoReplyLabel = document.createElement('span');
                    autoReplyLabel.className = 'mb-1 block text-[10px] font-semibold uppercase tracking-wide opacity-75';
                    autoReplyLabel.textContent = 'Automatic reply';
                    bubble.appendChild(autoReplyLabel);
                }

                const text = document.createElement('p');
                text.className = 'whitespace-pre-line break-words text-sm leading-6';
                text.textContent = message.text || '';
                bubble.appendChild(text);

                if (message.arindo) {
                    window.appendArindoMessageContext(bubble, message.arindo);
                }

                const time = document.createElement('span');
                time.className = 'mt-2 block text-[10px] font-medium '
                    + (isIncoming ? 'text-slate-500' : 'text-emerald-100');
                time.textContent = message.time || 'Now';

                bubble.appendChild(time);
                row.appendChild(bubble);
                thread.appendChild(row);
            });
        };

        const syncMessages = function () {
            const recipientId = getRecipientId();
            if (!recipientId || requestInFlight || document.visibilityState !== 'visible') {
                return;
            }

            if (recipientId !== lastRecipientId) {
                lastRecipientId = recipientId;
                lastMessagesSignature = null;
            }

            requestInFlight = true;
            fetch(endpointBase + '/' + encodeURIComponent(recipientId) + '/messages', {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Message refresh failed with status ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    if (getRecipientId() !== recipientId) {
                        return;
                    }

                    const messages = Array.isArray(data.messages) ? data.messages : [];
                    const signature = JSON.stringify(messages);
                    if (signature === lastMessagesSignature) {
                        return;
                    }

                    const wasNearBottom = thread.scrollHeight - thread.scrollTop - thread.clientHeight < 64;
                    const previousScrollTop = thread.scrollTop;
                    renderMessages(messages);
                    thread.scrollTop = wasNearBottom ? thread.scrollHeight : previousScrollTop;
                    lastMessagesSignature = signature;
                })
                .catch(function (error) {
                    console.error('Unable to refresh the message thread.', error);
                })
                .finally(function () {
                    requestInFlight = false;
                });
        };

        const syncInbox = function () {
            if (notificationRequestInFlight || document.visibilityState !== 'visible') {
                return;
            }

            notificationRequestInFlight = true;
            fetch(notificationsEndpoint, {
                cache: 'no-store',
                headers: { 'Accept': 'application/json' }
            })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Inbox refresh failed with status ' + response.status);
                    }
                    return response.json();
                })
                .then(function (data) {
                    const latestMessageNotificationId = (Array.isArray(data.notifications) ? data.notifications : [])
                        .filter(function (notification) { return notification.type === 'message'; })
                        .reduce(function (latestId, notification) {
                            return Math.max(latestId, Number(notification.id) || 0);
                        }, 0);

                    if (lastMessageNotificationId === null) {
                        lastMessageNotificationId = latestMessageNotificationId;
                    } else if (latestMessageNotificationId > lastMessageNotificationId) {
                        window.location.reload();
                    }
                })
                .catch(function (error) {
                    console.error('Unable to refresh the message inbox.', error);
                })
                .finally(function () {
                    notificationRequestInFlight = false;
                });
        };

        syncMessages();
        syncInbox();
        window.setInterval(syncMessages, 4000);
        window.setInterval(syncInbox, 4000);
    });
</script>
