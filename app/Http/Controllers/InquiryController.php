<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Models\Conversation;
use App\Models\User;
use App\Models\Notification;
use App\Models\Product;
use App\Support\ArindoMessageContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InquiryController extends Controller
{
    public function create()
    {
        return view('inquiry.create');
    }

    public function store(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'subject' => ['nullable', 'string', 'max:255'],
            'message' => ['required', 'string'],
            'category' => ['nullable', 'string', 'max:50'],
            'target_role' => ['nullable', 'string', 'max:30'],
            'recipient_role' => ['nullable', 'string', 'max:30'],
            'recipient_name' => ['nullable', 'string', 'max:255'],
            'recipient_email' => ['nullable', 'email', 'max:255'],
            'recipient_id' => ['nullable', 'integer', 'exists:users,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'priority' => ['nullable', 'string', 'max:20'],
            'name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
        ]);

        $recipientEmail = $data['recipient_email'] ?? $data['email'] ?? null;
        $recipientRole = $this->normalizeChatRoleForUser($user, $data['recipient_role'] ?? $data['target_role'] ?? ($user?->role ?? 'admin'));
        $senderName = $user ? $user->name : ($data['name'] ?? $data['recipient_name'] ?? 'Guest');
        $recipientName = $data['recipient_name'] ?? $data['name'] ?? null;

        $recipientId = $data['recipient_id'] ?? null;
        $recipientUser = $recipientId
            ? User::find($recipientId)
            : ($recipientEmail ? User::where('email', $recipientEmail)->first() : null);

        $senderId = $user ? $user->id : null;
        $recipientId = $recipientUser?->id ?? $recipientId;
        $recipientName = $recipientName ?? $recipientUser?->name ?? null;

        if ($recipientUser && ! empty($recipientUser->role)) {
            $recipientRole = strtolower((string) $recipientUser->role);
        }

        $product = null;
        if (! empty($data['product_id'])) {
            $product = Product::query()
                ->whereKey($data['product_id'])
                ->where('is_arindo', true)
                ->where('seller_id', $recipientUser?->id)
                ->first();

            if (! $product || strtolower((string) $recipientUser?->role) !== 'seller') {
                throw ValidationException::withMessages([
                    'product_id' => 'This Arindo property does not belong to the selected seller.',
                ]);
            }
        }

        $threadKey = $this->buildThreadKey($senderId, $recipientId, $recipientEmail, $recipientRole, $recipientName);

        // Find or create the conversation thread
        $conversation = $this->findOrCreateConversation($senderId, $recipientId, $threadKey, $recipientRole, $data['subject'] ?? 'Message', $recipientName);

        $autoReply = DB::transaction(function () use (
            $conversation,
            $data,
            $product,
            $recipientUser,
            $recipientId,
            $recipientEmail,
            $recipientRole,
            $senderId,
            $senderName,
            $threadKey,
            $user
        ): ?Inquiry {
            $lockedConversation = Conversation::query()
                ->lockForUpdate()
                ->findOrFail($conversation->id);
            $messageCategory = $data['category'] ?? 'general';
            if ($messageCategory === Inquiry::CATEGORY_ARINDO_AUTO_REPLY) {
                $messageCategory = 'general';
            }

            Inquiry::create([
                'conversation_id' => $lockedConversation->id,
                'product_id' => $product?->id,
                'user_id' => $senderId,
                'sender_id' => $senderId,
                'recipient_id' => $recipientId,
                'name' => $senderName,
                'email' => $user?->email ?? ($data['email'] ?? $recipientEmail),
                'recipient_email' => $recipientEmail,
                'subject' => $data['subject'] ?? 'Message',
                'category' => $messageCategory,
                'target_role' => $recipientRole,
                'priority' => $data['priority'] ?? 'normal',
                'message' => $data['message'],
                'is_read' => false,
                'status' => 'pending',
                'thread_key' => $threadKey,
            ]);

            if ($recipientUser && $recipientUser->id !== $senderId) {
                Notification::create([
                    'user_id' => $recipientUser->id,
                    'type' => 'message',
                    'title' => 'New message from ' . $senderName,
                    'message' => $data['message'],
                ]);
            }

            $customerRole = strtolower((string) $user?->role);
            $shouldSendAutoReply = $product
                && $user
                && $recipientUser
                && $recipientUser->id !== $user->id
                && in_array($customerRole, ['customer', 'user'], true);

            $alreadySentAutoReply = $shouldSendAutoReply && $lockedConversation->messages()
                ->where('category', Inquiry::CATEGORY_ARINDO_AUTO_REPLY)
                ->where('product_id', $product->id)
                ->exists();

            if (! $shouldSendAutoReply || $alreadySentAutoReply) {
                $lockedConversation->update(['last_message_at' => now()]);

                return null;
            }

            $sellerName = $recipientUser->shop_name ?: $recipientUser->name;
            $autoReplyText = sprintf(
                'Hi %s, thanks for your interest in %s. This automatic acknowledgment confirms your message reached %s. The seller will reply when available.',
                $user->name,
                $product->name,
                $sellerName
            );

            $autoReply = Inquiry::create([
                'conversation_id' => $lockedConversation->id,
                'product_id' => $product->id,
                'user_id' => $recipientUser->id,
                'sender_id' => $recipientUser->id,
                'recipient_id' => $user->id,
                'name' => $sellerName,
                'email' => $recipientUser->email,
                'recipient_email' => $user->email,
                'subject' => $data['subject'] ?? 'Message',
                'category' => Inquiry::CATEGORY_ARINDO_AUTO_REPLY,
                'target_role' => $customerRole,
                'priority' => 'normal',
                'message' => $autoReplyText,
                'is_read' => false,
                'status' => 'pending',
                'thread_key' => $threadKey,
            ]);

            Notification::create([
                'user_id' => $user->id,
                'type' => 'message',
                'title' => 'Automatic reply from ' . $sellerName,
                'message' => $autoReplyText,
            ]);

            $lockedConversation->update(['last_message_at' => now()]);

            return $autoReply;
        });

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Your message has been sent.',
                'auto_reply' => $autoReply ? [
                    'direction' => 'incoming',
                    'text' => $autoReply->message,
                    'time' => $autoReply->created_at?->format('H:i') ?? 'Now',
                    'is_auto_reply' => true,
                ] : null,
                'arindo' => $product ? ArindoMessageContext::fromProduct($product) : null,
            ]);
        }

        if ($request->filled('redirect_to')) {
            return redirect($request->input('redirect_to'))->with('success', 'Your message has been sent.');
        }

        return redirect()->route('home')->with('success', 'Your message has been sent.');
    }

    public function messagesForContact(Request $request, User $contact): JsonResponse
    {
        $currentUser = $request->user();
        $currentUserId = $currentUser->id;
        abort_if($contact->id === $currentUserId, 404);

        $firstUserId = min($currentUserId, $contact->id);
        $secondUserId = max($currentUserId, $contact->id);
        $conversation = Conversation::query()
            ->where(function ($query) use ($currentUserId, $contact, $firstUserId, $secondUserId) {
                $query->where(function ($participantQuery) use ($firstUserId, $secondUserId) {
                    $participantQuery->where('user_id_1', $firstUserId)
                        ->where('user_id_2', $secondUserId);
                })->orWhere(function ($participantQuery) use ($firstUserId, $secondUserId) {
                    $participantQuery->where('user_id_1', $secondUserId)
                        ->where('user_id_2', $firstUserId);
                })->orWhereHas('messages', function ($messageQuery) use ($currentUserId, $contact) {
                    $messageQuery->where(function ($pairQuery) use ($currentUserId, $contact) {
                        $pairQuery->where('sender_id', $currentUserId)
                            ->where('recipient_id', $contact->id);
                    })->orWhere(function ($pairQuery) use ($currentUserId, $contact) {
                        $pairQuery->where('sender_id', $contact->id)
                            ->where('recipient_id', $currentUserId);
                    });
                });
            })
            ->orderByDesc('last_message_at')
            ->first();

        if (! $conversation) {
            return response()->json(['messages' => []]);
        }

        $isDirectConversation = (
            ((int) $conversation->user_id_1 === $firstUserId && (int) $conversation->user_id_2 === $secondUserId)
            || ((int) $conversation->user_id_1 === $secondUserId && (int) $conversation->user_id_2 === $firstUserId)
        );

        $messagesQuery = $conversation->messages();
        if (! $isDirectConversation) {
            $messagesQuery->where(function ($messageQuery) use ($currentUserId, $contact) {
                $messageQuery->where(function ($pairQuery) use ($currentUserId, $contact) {
                    $pairQuery->where('sender_id', $currentUserId)
                        ->where('recipient_id', $contact->id);
                })->orWhere(function ($pairQuery) use ($currentUserId, $contact) {
                    $pairQuery->where('sender_id', $contact->id)
                        ->where('recipient_id', $currentUserId);
                });
            });
        }

        $messages = $messagesQuery
            ->with('product.category')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values()
            ->map(fn (Inquiry $message): array => [
                'direction' => (int) $message->sender_id === $currentUserId ? 'outgoing' : 'incoming',
                'text' => $message->message,
                'time' => $message->created_at?->format('H:i') ?? 'Now',
                'is_auto_reply' => $message->category === Inquiry::CATEGORY_ARINDO_AUTO_REPLY,
                'arindo' => $message->product
                    && $message->category !== Inquiry::CATEGORY_ARINDO_AUTO_REPLY
                    && $message->product->is_arindo
                    && (
                        (int) $message->product->seller_id === $currentUserId
                        || (
                            in_array(strtolower((string) $currentUser->role), ['customer', 'user'], true)
                            && strtolower((string) $contact->role) === 'seller'
                            && (int) $message->product->seller_id === (int) $contact->id
                            && (int) $message->recipient_id === $currentUserId
                        )
                    )
                    ? ArindoMessageContext::fromProduct($message->product)
                    : null,
            ]);

        return response()->json(['messages' => $messages]);
    }

    public function inboxUpdates(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $updates = Inquiry::query()
            ->where('recipient_id', $userId)
            ->whereNotNull('sender_id')
            ->selectRaw('sender_id as contact_id, MAX(created_at) as last_message_at, COUNT(*) as message_count')
            ->groupBy('sender_id')
            ->get()
            ->mapWithKeys(function ($update) {
                return [(int) $update->contact_id => [
                    'last_message_at' => \Illuminate\Support\Carbon::parse($update->last_message_at)->toISOString(),
                    'message_count' => (int) $update->message_count,
                ]];
            });

        $sentMessageTimes = Inquiry::query()
            ->where('sender_id', $userId)
            ->whereNotNull('recipient_id')
            ->selectRaw('recipient_id as contact_id, MAX(created_at) as last_message_at')
            ->groupBy('recipient_id')
            ->get();

        foreach ($sentMessageTimes as $sentMessageTime) {
            $contactId = (int) $sentMessageTime->contact_id;
            $sentAt = \Illuminate\Support\Carbon::parse($sentMessageTime->last_message_at)->toISOString();

            if (! isset($updates[$contactId]) || $sentAt > $updates[$contactId]['last_message_at']) {
                $updates[$contactId] = [
                    'last_message_at' => $sentAt,
                    'message_count' => $updates[$contactId]['message_count'] ?? 0,
                ];
            }
        }

        $contacts = User::query()
            ->whereIn('id', $updates->keys())
            ->get(['id', 'name', 'email', 'role', 'profile_photo_path'])
            ->keyBy('id');

        $updates = $updates->map(function (array $update, int $contactId) use ($contacts) {
            $contact = $contacts->get($contactId);
            if ($contact) {
                $update['contact'] = [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'email' => $contact->email,
                    'role' => ucfirst($contact->role ?? 'member'),
                    'profile_photo' => $contact->profile_photo_url,
                ];
            }

            return $update;
        });

        return response()->json(['updates' => $updates]);
    }

    public function destroyConversation(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        if (! $user || ! $this->canAccessConversation($user, $conversation)) {
            abort(403, 'You do not have access to this conversation.');
        }

        $conversation->messages()->delete();
        $conversation->delete();

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Conversation deleted.']);
        }

        return back()->with('success', 'Conversation deleted successfully.');
    }

    protected function canAccessConversation($user, Conversation $conversation): bool
    {
        if (! $user) {
            return false;
        }

        if ($user->can('access-admin')) {
            return true;
        }

        return $conversation->user_id_1 == $user->id
            || $conversation->user_id_2 == $user->id
            || $conversation->messages()->where('sender_id', $user->id)->exists();
    }

    protected function normalizeChatRoleForUser(?object $user, mixed $requestedRole): string
    {
        $requested = strtolower((string) ($requestedRole ?? ''));
        $validRoles = ['admin', 'seller', 'driver', 'customer', 'user', 'support'];

        if (in_array($requested, $validRoles, true)) {
            return $requested;
        }

        if ($user && in_array(strtolower((string) $user->role), $validRoles, true)) {
            return strtolower((string) $user->role);
        }

        return 'admin';
    }

    protected function buildThreadKey(?int $senderId, ?int $recipientId, ?string $recipientEmail, ?string $recipientRole, ?string $recipientName = null): string
    {
        $normalizedRole = strtolower((string) ($recipientRole ?: 'support'));
        $normalizedName = is_string($recipientName) ? trim($recipientName) : '';

        if ($senderId && $recipientId) {
            return 'users:' . min($senderId, $recipientId) . ':' . max($senderId, $recipientId);
        }

        if ($senderId && $normalizedName) {
            return 'name:' . $senderId . ':' . strtolower($normalizedName) . ':' . $normalizedRole;
        }

        if ($senderId && $recipientEmail) {
            return 'email:' . $senderId . ':' . strtolower($recipientEmail);
        }

        if ($senderId && $recipientRole) {
            return 'role:' . $senderId . ':' . $normalizedRole;
        }

        if ($normalizedName) {
            return 'guest:' . strtolower($normalizedName) . ':' . $normalizedRole;
        }

        if ($recipientEmail) {
            return 'email:' . ($senderId ?: 'guest') . ':' . strtolower($recipientEmail);
        }

        return 'role:' . ($senderId ?: 'guest') . ':' . $normalizedRole;
    }

    protected function findOrCreateConversation(?int $senderId, ?int $recipientId, string $threadKey, ?string $targetRole, ?string $subject, ?string $recipientName = null): Conversation
    {
        $conversation = Conversation::where('thread_key', $threadKey)->first();

        if ($conversation) {
            return $conversation;
        }

        if ($senderId && $recipientId) {
            $userThreadConversation = Conversation::where(function ($query) use ($senderId, $recipientId) {
                $query->where(function ($subQuery) use ($senderId, $recipientId) {
                    $subQuery->where('user_id_1', min($senderId, $recipientId))
                        ->where('user_id_2', max($senderId, $recipientId));
                })->orWhere(function ($subQuery) use ($senderId, $recipientId) {
                    $subQuery->where('user_id_1', max($senderId, $recipientId))
                        ->where('user_id_2', min($senderId, $recipientId));
                })->orWhere(function ($subQuery) use ($senderId) {
                    $subQuery->where('user_id_1', $senderId)
                        ->whereNull('user_id_2');
                })->orWhere(function ($subQuery) use ($senderId) {
                    $subQuery->where('user_id_2', $senderId)
                        ->whereNull('user_id_1');
                })->orWhereExists(function ($subQuery) use ($senderId, $recipientId) {
                    $subQuery->from('inquiries')
                        ->whereColumn('inquiries.conversation_id', 'conversations.id')
                        ->where(function ($inquiryQuery) use ($senderId, $recipientId) {
                            $inquiryQuery->where(function ($pairQuery) use ($senderId, $recipientId) {
                                $pairQuery->where('inquiries.sender_id', $senderId)
                                    ->where('inquiries.recipient_id', $recipientId);
                            })->orWhere(function ($pairQuery) use ($senderId, $recipientId) {
                                $pairQuery->where('inquiries.sender_id', $recipientId)
                                    ->where('inquiries.recipient_id', $senderId);
                            });
                        });
                });
            })->orderByDesc('last_message_at')->first();

            if ($userThreadConversation) {
                $userThreadConversation->update([
                    'user_id_1' => min($senderId, $recipientId),
                    'user_id_2' => max($senderId, $recipientId),
                    'thread_key' => $threadKey,
                    'subject' => $subject,
                    'target_role' => $targetRole,
                    'last_message_at' => now(),
                ]);

                Conversation::where(function ($query) use ($senderId, $recipientId) {
                    $query->where(function ($subQuery) use ($senderId, $recipientId) {
                        $subQuery->where('user_id_1', min($senderId, $recipientId))
                            ->where('user_id_2', max($senderId, $recipientId));
                    })->orWhere(function ($subQuery) use ($senderId, $recipientId) {
                        $subQuery->where('user_id_1', max($senderId, $recipientId))
                            ->where('user_id_2', min($senderId, $recipientId));
                    });
                })->whereKeyNot($userThreadConversation->id)->delete();

                return $userThreadConversation->fresh();
            }

            return Conversation::create([
                'user_id_1' => min($senderId, $recipientId),
                'user_id_2' => max($senderId, $recipientId),
                'thread_key' => $threadKey,
                'subject' => $subject,
                'target_role' => $targetRole,
                'last_message_at' => now(),
            ]);
        }

        if ($senderId && $targetRole && empty(trim((string) ($recipientName ?? ''))) && empty($recipientId)) {
            $roleConversation = Conversation::where('thread_key', $threadKey)->first();

            if ($roleConversation) {
                return $roleConversation;
            }

            $roleConversation = Conversation::where(function ($query) use ($senderId, $targetRole) {
                $query->where(function ($participantQuery) use ($senderId) {
                    $participantQuery->where(function ($selfQuery) use ($senderId) {
                        $selfQuery->where('user_id_1', $senderId)
                            ->whereNull('user_id_2');
                    })->orWhere(function ($selfQuery) use ($senderId) {
                        $selfQuery->where('user_id_2', $senderId)
                            ->whereNull('user_id_1');
                    });
                })->where('target_role', $targetRole);
            })->orderByDesc('last_message_at')->first();

            if ($roleConversation) {
                return $roleConversation;
            }
        }

        return Conversation::create([
            'user_id_1' => $senderId,
            'user_id_2' => null,
            'thread_key' => $threadKey,
            'subject' => $subject,
            'target_role' => $targetRole,
            'last_message_at' => now(),
        ]);
    }
}
