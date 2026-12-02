<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Conversation;
use App\Models\ConversationMember;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\MessageRead;
use App\Models\MessageReaction;
use App\Models\MessageUserDelete;
use App\Models\ApplicationSetting;
use App\Services\AuditService;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InternalMessageController extends Controller
{
    /**
     * Display the main messaging interface (WhatsApp Web style)
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        
        // Update presence on page load
        $user->update([
            'last_seen_at' => now(),
            'presence_status' => $user->presence_status === 'offline' ? 'online' : $user->presence_status,
        ]);

        $maxFileSizeMb = (int) ApplicationSetting::get('messaging_max_file_size_mb', 25);
        
        // Departments list for filter
        $departments = User::whereNotNull('department')
            ->distinct()
            ->orderBy('department')
            ->pluck('department');

        $initialConversationId = $request->get('conversation_id');
        $initialUserId = $request->get('user_id');

        return view('messages.index', compact('user', 'maxFileSizeMb', 'departments', 'initialConversationId', 'initialUserId'));
    }

    /**
     * Get list of conversations for sidebar
     */
    public function getConversations(Request $request)
    {
        $user = auth()->user();
        $tab = $request->get('tab', 'all'); // all, direct, group, starred, archived
        $search = trim($request->get('search', ''));

        $query = $user->conversations()
            ->with(['members.user', 'messages' => function($q) use ($user) {
                // Get latest message not deleted for user
                $q->latest('id')->limit(1);
            }])
            ->orderByDesc('last_message_at');

        if ($tab === 'direct') {
            $query->where('type', 'direct');
        } elseif ($tab === 'group') {
            $query->where('type', 'group');
        } elseif ($tab === 'starred') {
            $query->wherePivot('is_starred', true);
        } elseif ($tab === 'archived') {
            $query->wherePivot('is_archived', true);
        } else {
            // Default: do not show archived in main inbox unless requested
            $query->wherePivot('is_archived', false);
        }

        $conversations = $query->get();

        $data = $conversations->map(function ($c) use ($user, $search) {
            $memberPivot = $c->pivot;
            $displayName = $c->getDisplayName($user);
            $subtitle = $c->getDisplaySubtitle($user);

            // Filter search by title or display name
            if ($search !== '') {
                if (stripos($displayName, $search) === false && stripos($subtitle, $search) === false) {
                    return null;
                }
            }

            $lastMsg = $c->messages->first();
            $lastMsgSnippet = 'Seidauk iha mensajen';
            $lastMsgTime = $c->last_message_at ? $this->formatMessageTime($c->last_message_at) : '';
            $lastMsgStatus = 'sent';
            $isSenderMe = false;

            if ($lastMsg) {
                $isSenderMe = ($lastMsg->sender_id === $user->id);
                if ($lastMsg->deleted_for_all) {
                    $lastMsgSnippet = '🚫 Mensajen ida-ne\'e apaga ona';
                } elseif ($lastMsg->type === 'system') {
                    $lastMsgSnippet = 'ℹ️ ' . $lastMsg->body;
                } elseif ($lastMsg->type === 'image') {
                    $lastMsgSnippet = '📷 Fotografia ' . ($lastMsg->body ? ': ' . Str::limit($lastMsg->body, 25) : '');
                } elseif ($lastMsg->type === 'file') {
                    $lastMsgSnippet = '📎 Dokumentu ' . ($lastMsg->body ? ': ' . Str::limit($lastMsg->body, 25) : '');
                } else {
                    $lastMsgSnippet = Str::limit($lastMsg->body, 40);
                }

                $lastMsgStatus = $lastMsg->delivery_status;
            }

            // Other user presence if direct
            $otherUser = $c->getOtherUser($user);
            $presence = $otherUser ? $otherUser->presence_display : null;
            $isOnline = $otherUser ? $otherUser->isOnline() : false;

            // Check if someone is typing
            $typingText = $this->getTypingStatus($c->id, $user->id);

            return [
                'id' => $c->id,
                'type' => $c->type,
                'title' => $c->title,
                'display_name' => $displayName,
                'avatar' => $c->getDisplayAvatar($user),
                'subtitle' => $subtitle,
                'is_group' => $c->isGroup(),
                'other_user_id' => $otherUser?->id,
                'is_online' => $isOnline,
                'presence' => $presence,
                'last_message' => [
                    'snippet' => $lastMsgSnippet,
                    'time' => $lastMsgTime,
                    'is_me' => $isSenderMe,
                    'status' => $lastMsgStatus,
                ],
                'unread_count' => $c->unreadCountFor($user),
                'is_muted' => (bool) $memberPivot->is_muted,
                'is_starred' => (bool) $memberPivot->is_starred,
                'is_archived' => (bool) $memberPivot->is_archived,
                'role' => $memberPivot->role,
                'typing_text' => $typingText,
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'conversations' => $data,
        ]);
    }

    /**
     * Get staff contacts list
     */
    public function getContacts(Request $request)
    {
        $currentUser = auth()->user();
        $query = User::where('id', '!=', $currentUser->id)
            ->where('is_active', true);

        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }

        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('username', 'like', "%{$s}%")
                  ->orWhere('position', 'like', "%{$s}%")
                  ->orWhere('department', 'like', "%{$s}%");
            });
        }

        $contacts = $query->orderBy('name')->get()->map(function($u) {
            return [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'position' => $u->position ?: 'Funsionáriu',
                'department' => $u->department ?: 'DNPCC',
                'avatar' => $u->avatar ? asset('storage/' . $u->avatar) : null,
                'is_online' => $u->isOnline(),
                'presence' => $u->presence_display,
            ];
        });

        return response()->json([
            'success' => true,
            'contacts' => $contacts,
        ]);
    }

    /**
     * Start or open a direct chat with a user
     */
    public function startDirectChat(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
        ]);

        $currentUser = auth()->user();
        $targetUserId = (int) $request->user_id;

        if ($currentUser->id === $targetUserId) {
            return response()->json([
                'success' => false,
                'message' => 'Labele kria chat ho ita-boot nia an rasik.',
            ], 422);
        }

        // Look for existing direct conversation between these two users
        $conversation = Conversation::where('type', 'direct')
            ->whereHas('members', function($q) use ($currentUser) {
                $q->where('user_id', $currentUser->id);
            })
            ->whereHas('members', function($q) use ($targetUserId) {
                $q->where('user_id', $targetUserId);
            })
            ->first();

        if (!$conversation) {
            DB::beginTransaction();
            try {
                $conversation = Conversation::create([
                    'type' => 'direct',
                    'created_by' => $currentUser->id,
                    'last_message_at' => now(),
                ]);

                ConversationMember::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $currentUser->id,
                    'role' => 'admin',
                    'joined_at' => now(),
                ]);

                ConversationMember::create([
                    'conversation_id' => $conversation->id,
                    'user_id' => $targetUserId,
                    'role' => 'member',
                    'joined_at' => now(),
                ]);

                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
            }
        }

        return response()->json([
            'success' => true,
            'conversation_id' => $conversation->id,
        ]);
    }

    /**
     * Create a new group conversation
     */
    public function createGroup(Request $request)
    {
        $maxMb = (int) ApplicationSetting::get('messaging_max_file_size_mb', 25);
        $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'member_ids' => 'required|array|min:1',
            'member_ids.*' => 'exists:users,id',
            'avatar' => 'nullable|image|max:' . ($maxMb * 1024),
        ]);

        $currentUser = auth()->user();

        DB::beginTransaction();
        try {
            $avatarPath = null;
            if ($request->hasFile('avatar')) {
                $avatarPath = $request->file('avatar')->store('chat_avatars', 'public');
            }

            $conversation = Conversation::create([
                'type' => 'group',
                'title' => $request->title,
                'description' => $request->description,
                'avatar' => $avatarPath,
                'created_by' => $currentUser->id,
                'last_message_at' => now(),
            ]);

            // Add creator as group admin
            ConversationMember::create([
                'conversation_id' => $conversation->id,
                'user_id' => $currentUser->id,
                'role' => 'admin',
                'joined_at' => now(),
            ]);

            // Add members
            foreach ($request->member_ids as $mId) {
                if ((int)$mId !== $currentUser->id) {
                    ConversationMember::firstOrCreate([
                        'conversation_id' => $conversation->id,
                        'user_id' => (int)$mId,
                    ], [
                        'role' => 'member',
                        'joined_at' => now(),
                    ]);
                }
            }

            // System message
            Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $currentUser->id,
                'body' => "{$currentUser->name} kria grupu \"{$conversation->title}\"",
                'type' => 'system',
            ]);

            AuditService::log('Kria Grupu Mensajen', 'Conversation', $conversation->id, null, [
                'title' => $conversation->title,
                'member_count' => count($request->member_ids) + 1,
            ], "Kria grupu mensajen foun '{$conversation->title}'");

            DB::commit();

            return response()->json([
                'success' => true,
                'conversation_id' => $conversation->id,
                'message' => 'Grupu foun kria ho susesu!',
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Get conversation details and paginated messages
     */
    public function getMessages(Request $request, $conversationId)
    {
        $user = auth()->user();
        $conversation = Conversation::with(['members.user'])->findOrFail($conversationId);

        // Verify membership
        $member = $conversation->members->firstWhere('user_id', $user->id);
        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha asesu ba kazu/komunikasaun ida-ne\'e.'], 403);
        }

        $beforeId = $request->get('before_id');

        $query = Message::with(['sender', 'replyTo.sender', 'replyTo.attachments', 'forwardFrom.sender', 'attachments', 'reactions.user', 'reads'])
            ->where('conversation_id', $conversationId)
            ->whereDoesntHave('userDeletes', function($q) use ($user) {
                $q->where('user_id', $user->id);
            });

        if ($beforeId) {
            $query->where('id', '<', $beforeId);
        }

        $messages = $query->latest('id')->limit(40)->get()->reverse()->values();

        // Mark unread messages as read
        $latestMessage = $messages->last();
        if ($latestMessage) {
            $member->update([
                'last_read_message_id' => max($member->last_read_message_id ?? 0, $latestMessage->id),
                'last_read_at' => now(),
            ]);

            // Insert message reads for messages from others
            $unreadMessages = $messages->where('sender_id', '!=', $user->id);
            foreach ($unreadMessages as $msg) {
                MessageRead::firstOrCreate([
                    'message_id' => $msg->id,
                    'user_id' => $user->id,
                ], [
                    'read_at' => now(),
                ]);
            }
        }

        $formattedMessages = $messages->map(function($m) use ($user) {
            return $this->formatMessageData($m, $user);
        });

        // Other user data if direct
        $otherUser = $conversation->getOtherUser($user);

        return response()->json([
            'success' => true,
            'conversation' => [
                'id' => $conversation->id,
                'type' => $conversation->type,
                'title' => $conversation->title,
                'description' => $conversation->description,
                'display_name' => $conversation->getDisplayName($user),
                'avatar' => $conversation->getDisplayAvatar($user),
                'subtitle' => $conversation->getDisplaySubtitle($user),
                'is_group' => $conversation->isGroup(),
                'is_admin' => ($member->role === 'admin'),
                'is_muted' => (bool) $member->is_muted,
                'is_starred' => (bool) $member->is_starred,
                'is_archived' => (bool) $member->is_archived,
                'other_user' => $otherUser ? [
                    'id' => $otherUser->id,
                    'name' => $otherUser->name,
                    'position' => $otherUser->position,
                    'department' => $otherUser->department,
                    'phone' => $otherUser->phone,
                    'email' => $otherUser->email,
                    'is_online' => $otherUser->isOnline(),
                    'presence' => $otherUser->presence_display,
                ] : null,
                'members' => $conversation->members->map(function($m) {
                    return [
                        'user_id' => $m->user_id,
                        'name' => $m->user->name,
                        'position' => $m->user->position,
                        'department' => $m->user->department,
                        'avatar' => $m->user->avatar ? asset('storage/' . $m->user->avatar) : null,
                        'role' => $m->role,
                        'is_online' => $m->user->isOnline(),
                    ];
                }),
            ],
            'messages' => $formattedMessages,
        ]);
    }

    /**
     * Send a message in a conversation
     */
    public function sendMessage(Request $request, $conversationId)
    {
        $user = auth()->user();
        $conversation = Conversation::findOrFail($conversationId);

        $member = $conversation->members()->where('user_id', $user->id)->first();
        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha asesu.'], 403);
        }

        $maxMb = (int) ApplicationSetting::get('messaging_max_file_size_mb', 25);

        $request->validate([
            'body' => 'nullable|string',
            'reply_to_id' => 'nullable|exists:messages,id',
            'attachment' => 'nullable|file|max:' . ($maxMb * 1024),
        ]);

        if (empty(trim($request->body ?? '')) && !$request->hasFile('attachment')) {
            return response()->json(['success' => false, 'message' => 'Favór hatama testu ka anexa arkivu ida.'], 422);
        }

        DB::beginTransaction();
        try {
            $type = 'text';

            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $ext = strtolower($file->getClientOriginalExtension());
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'])) {
                    $type = 'image';
                } else {
                    $type = 'file';
                }
            }

            $message = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'reply_to_id' => $request->reply_to_id,
                'body' => $request->body,
                'type' => $type,
            ]);

            // Save attachment if present
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');
                $origName = $file->getClientOriginalName();
                $ext = strtolower($file->getClientOriginalExtension());
                $mime = $file->getMimeType();
                $size = $file->getSize();

                // Store in secure directory
                $storedPath = $file->store('chat_attachments', 'public');

                MessageAttachment::create([
                    'message_id' => $message->id,
                    'file_name' => $origName,
                    'file_path' => $storedPath,
                    'file_type' => $ext,
                    'mime_type' => $mime,
                    'file_size' => $size,
                ]);
            }

            // Update conversation last_message_at
            $conversation->update(['last_message_at' => now()]);

            // Mark as read for sender
            $member->update([
                'last_read_message_id' => $message->id,
                'last_read_at' => now(),
            ]);

            // Clear typing cache for sender
            Cache::forget("typing_{$conversation->id}_{$user->id}");

            DB::commit();

            // Load fresh message
            $message->load(['sender', 'replyTo.sender', 'replyTo.attachments', 'attachments', 'reactions.user', 'reads']);

            return response()->json([
                'success' => true,
                'message' => $this->formatMessageData($message, $user),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Forward an existing message to another conversation
     */
    public function forwardMessage(Request $request, $messageId)
    {
        $user = auth()->user();
        $sourceMessage = Message::with('attachments')->findOrFail($messageId);

        // Verify user can see source message
        $canSeeSource = $sourceMessage->conversation->members()->where('user_id', $user->id)->exists();
        if (!$canSeeSource) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha autorizasaun.'], 403);
        }

        $request->validate([
            'target_conversation_id' => 'required|exists:conversations,id',
        ]);

        $targetConv = Conversation::findOrFail($request->target_conversation_id);
        $isTargetMember = $targetConv->members()->where('user_id', $user->id)->exists();
        if (!$isTargetMember) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la\'os membru iha konversasaun ne\'e.'], 403);
        }

        DB::beginTransaction();
        try {
            $newMessage = Message::create([
                'conversation_id' => $targetConv->id,
                'sender_id' => $user->id,
                'forward_from_id' => $sourceMessage->id,
                'body' => $sourceMessage->body,
                'type' => $sourceMessage->type,
            ]);

            // Duplicate attachments for forwarded message
            foreach ($sourceMessage->attachments as $att) {
                MessageAttachment::create([
                    'message_id' => $newMessage->id,
                    'file_name' => $att->file_name,
                    'file_path' => $att->file_path,
                    'file_type' => $att->file_type,
                    'mime_type' => $att->mime_type,
                    'file_size' => $att->file_size,
                ]);
            }

            $targetConv->update(['last_message_at' => now()]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Mensajen forward ona ho susesu!',
                'new_message_id' => $newMessage->id,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Edit a message
     */
    public function editMessage(Request $request, $messageId)
    {
        $user = auth()->user();
        $message = Message::findOrFail($messageId);

        if ($message->sender_id !== $user->id) {
            return response()->json(['success' => false, 'message' => 'Ita-boot bele edita de\'it mensajen ne\'ebé ita haruka.'], 403);
        }

        if ($message->deleted_for_all) {
            return response()->json(['success' => false, 'message' => 'Mensajen ne\'e apaga ona.'], 422);
        }

        $request->validate([
            'body' => 'required|string',
        ]);

        $message->update([
            'body' => $request->body,
            'is_edited' => true,
            'edited_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mensajen atualiza ona.',
            'body' => $message->body,
            'edited_at' => $message->edited_at->format('H:i'),
        ]);
    }

    /**
     * Delete a message (for everyone or for me)
     */
    public function deleteMessage(Request $request, $messageId)
    {
        $user = auth()->user();
        $message = Message::with('conversation.members')->findOrFail($messageId);
        $type = $request->get('delete_type', 'for_me'); // 'for_everyone' or 'for_me'

        $member = $message->conversation->members->firstWhere('user_id', $user->id);
        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha asesu.'], 403);
        }

        if ($type === 'for_everyone') {
            $isSender = ($message->sender_id === $user->id);
            $isGroupAdmin = ($message->conversation->isGroup() && $member->role === 'admin');

            if (!$isSender && !$isGroupAdmin) {
                return response()->json(['success' => false, 'message' => 'Ita-boot la iha autorizasaun atu apaga ba ema hotu.'], 403);
            }

            $message->update([
                'deleted_for_all' => true,
                'body' => '🚫 Mensajen ida-ne\'e apaga ona.',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Mensajen apaga ba ema hotu ona.',
            ]);
        } else {
            // Delete for me
            MessageUserDelete::firstOrCreate([
                'message_id' => $message->id,
                'user_id' => $user->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Mensajen apaga ba ita-boot ona.',
            ]);
        }
    }

    /**
     * React to message with emoji
     */
    public function reactMessage(Request $request, $messageId)
    {
        $user = auth()->user();
        $message = Message::with('conversation.members')->findOrFail($messageId);

        $isMember = $message->conversation->members->contains('user_id', $user->id);
        if (!$isMember) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha asesu.'], 403);
        }

        $request->validate([
            'reaction' => 'required|string|max:10',
        ]);

        $existing = MessageReaction::where('message_id', $message->id)
            ->where('user_id', $user->id)
            ->where('reaction', $request->reaction)
            ->first();

        if ($existing) {
            // Toggle off
            $existing->delete();
        } else {
            MessageReaction::create([
                'message_id' => $message->id,
                'user_id' => $user->id,
                'reaction' => $request->reaction,
                'created_at' => now(),
            ]);
        }

        $reactions = MessageReaction::where('message_id', $message->id)
            ->get()
            ->groupBy('reaction')
            ->map(function($group, $emoji) use ($user) {
                return [
                    'emoji' => $emoji,
                    'count' => $group->count(),
                    'has_reacted' => $group->contains('user_id', $user->id),
                ];
            })->values();

        return response()->json([
            'success' => true,
            'reactions' => $reactions,
        ]);
    }

    /**
     * Download or preview attachment with strict permission verification
     */
    public function downloadAttachment(Request $request, $attachmentId)
    {
        $user = auth()->user();
        $attachment = MessageAttachment::with('message.conversation.members')->findOrFail($attachmentId);

        $conv = $attachment->message->conversation;
        $isMember = $conv->members->contains('user_id', $user->id);

        if (!$isMember && !$user->isSuperAdmin()) {
            abort(403, 'Ita-boot la iha autorizasaun atu haree ka download arkivu ida-ne\'e.');
        }

        if (Storage::disk('public')->exists($attachment->file_path)) {
            $path = Storage::disk('public')->path($attachment->file_path);
        } elseif (Storage::disk('local')->exists($attachment->file_path)) {
            $path = Storage::disk('local')->path($attachment->file_path);
        } else {
            abort(404, 'Arkivu la hetan iha servidór.');
        }

        $disposition = $request->get('preview') ? 'inline' : 'attachment';

        return response()->file($path, [
            'Content-Disposition' => "{$disposition}; filename=\"{$attachment->file_name}\"",
        ]);
    }

    /**
     * Real-time sync updates for active chat (polling)
     */
    public function getChatUpdates(Request $request, $conversationId)
    {
        $user = auth()->user();
        $conversation = Conversation::findOrFail($conversationId);

        $member = $conversation->members()->where('user_id', $user->id)->first();
        if (!$member) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
        }

        $lastMessageId = (int) $request->get('last_message_id', 0);

        // Fetch any new messages
        $newMessages = Message::with(['sender', 'replyTo.sender', 'replyTo.attachments', 'forwardFrom.sender', 'attachments', 'reactions.user', 'reads'])
            ->where('conversation_id', $conversationId)
            ->where('id', '>', $lastMessageId)
            ->whereDoesntHave('userDeletes', function($q) use ($user) {
                $q->where('user_id', $user->id);
            })
            ->orderBy('id', 'asc')
            ->get();

        // Mark as read
        if ($newMessages->isNotEmpty()) {
            $latestId = $newMessages->last()->id;
            $member->update([
                'last_read_message_id' => max($member->last_read_message_id ?? 0, $latestId),
                'last_read_at' => now(),
            ]);

            foreach ($newMessages->where('sender_id', '!=', $user->id) as $msg) {
                MessageRead::firstOrCreate([
                    'message_id' => $msg->id,
                    'user_id' => $user->id,
                ], [
                    'read_at' => now(),
                ]);
            }
        }

        $formatted = $newMessages->map(function($m) use ($user) {
            return $this->formatMessageData($m, $user);
        });

        // Typing status
        $typingText = $this->getTypingStatus($conversationId, $user->id);

        // Delivery updates for messages sent by me
        $sentMessageStatusUpdates = Message::where('conversation_id', $conversationId)
            ->where('sender_id', $user->id)
            ->latest('id')
            ->limit(15)
            ->get()
            ->map(function($m) {
                return [
                    'id' => $m->id,
                    'status' => $m->delivery_status,
                ];
            });

        // Other user status
        $otherUser = $conversation->getOtherUser($user);

        return response()->json([
            'success' => true,
            'new_messages' => $formatted,
            'typing_text' => $typingText,
            'status_updates' => $sentMessageStatusUpdates,
            'other_user_online' => $otherUser ? $otherUser->isOnline() : false,
            'other_user_presence' => $otherUser ? $otherUser->presence_display : null,
        ]);
    }

    /**
     * Set typing status for current user in conversation
     */
    public function setTyping(Request $request, $conversationId)
    {
        $user = auth()->user();
        $isTyping = $request->boolean('is_typing', true);

        $cacheKey = "typing_{$conversationId}_{$user->id}";

        if ($isTyping) {
            Cache::put($cacheKey, $user->name, now()->addSeconds(5));
        } else {
            Cache::forget($cacheKey);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Heartbeat & presence update
     */
    public function updatePresence(Request $request)
    {
        $user = auth()->user();
        $status = $request->get('status');

        $updates = ['last_seen_at' => now()];
        if (in_array($status, ['online', 'offline', 'busy', 'away'])) {
            $updates['presence_status'] = $status;
        }

        $user->update($updates);

        return response()->json([
            'success' => true,
            'presence' => $user->presence_display,
        ]);
    }

    /**
     * Global unread badge for header and sidebar
     */
    public function getGlobalUnreadCount()
    {
        $user = auth()->user();
        return response()->json([
            'success' => true,
            'total_unread' => $user->totalUnreadMessagesCount(),
        ]);
    }

    /**
     * Toggle Star conversation
     */
    public function toggleStar($conversationId)
    {
        $user = auth()->user();
        $member = ConversationMember::where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $member->is_starred = !$member->is_starred;
        $member->save();

        return response()->json([
            'success' => true,
            'is_starred' => $member->is_starred,
        ]);
    }

    /**
     * Toggle Archive conversation
     */
    public function toggleArchive($conversationId)
    {
        $user = auth()->user();
        $member = ConversationMember::where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $member->is_archived = !$member->is_archived;
        $member->save();

        return response()->json([
            'success' => true,
            'is_archived' => $member->is_archived,
        ]);
    }

    /**
     * Toggle Mute conversation
     */
    public function toggleMute($conversationId)
    {
        $user = auth()->user();
        $member = ConversationMember::where('conversation_id', $conversationId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $member->is_muted = !$member->is_muted;
        $member->save();

        return response()->json([
            'success' => true,
            'is_muted' => $member->is_muted,
        ]);
    }

    /**
     * Update Group Info (Admin only)
     */
    public function updateGroup(Request $request, $conversationId)
    {
        $user = auth()->user();
        $conv = Conversation::findOrFail($conversationId);

        $member = $conv->members()->where('user_id', $user->id)->firstOrFail();
        if ($member->role !== 'admin' && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la\'os administradór ba grupu ida-ne\'e.'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'avatar' => 'nullable|image|max:5120',
        ]);

        $conv->title = $request->title;
        $conv->description = $request->description;

        if ($request->hasFile('avatar')) {
            $conv->avatar = $request->file('avatar')->store('chat_avatars', 'public');
        }

        $conv->save();

        Message::create([
            'conversation_id' => $conv->id,
            'sender_id' => $user->id,
            'body' => "{$user->name} atualiza informasaun grupu.",
            'type' => 'system',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Informasaun grupu atualiza ona!',
            'title' => $conv->title,
            'description' => $conv->description,
            'avatar' => $conv->avatar ? asset('storage/' . $conv->avatar) : null,
        ]);
    }

    /**
     * Add member to group
     */
    public function addMembers(Request $request, $conversationId)
    {
        $user = auth()->user();
        $conv = Conversation::findOrFail($conversationId);

        $member = $conv->members()->where('user_id', $user->id)->firstOrFail();
        if ($member->role !== 'admin' && !$user->isSuperAdmin()) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la\'os administradór.'], 403);
        }

        $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $addedNames = [];
        foreach ($request->user_ids as $uId) {
            $m = ConversationMember::firstOrCreate([
                'conversation_id' => $conv->id,
                'user_id' => $uId,
            ], [
                'role' => 'member',
                'joined_at' => now(),
            ]);

            if ($m->wasRecentlyCreated) {
                $u = User::find($uId);
                if ($u) $addedNames[] = $u->name;
            }
        }

        if (!empty($addedNames)) {
            $namesStr = implode(', ', $addedNames);
            Message::create([
                'conversation_id' => $conv->id,
                'sender_id' => $user->id,
                'body' => "{$user->name} hatama {$namesStr} ba grupu.",
                'type' => 'system',
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Membru foun aumenta ona!',
        ]);
    }

    /**
     * Remove member or leave group
     */
    public function removeMember(Request $request, $conversationId, $userId)
    {
        $currentUser = auth()->user();
        $conv = Conversation::findOrFail($conversationId);

        $currentMember = $conv->members()->where('user_id', $currentUser->id)->firstOrFail();
        $targetUser = User::findOrFail($userId);

        $isLeaving = ($currentUser->id === (int)$userId);
        $isAdmin = ($currentMember->role === 'admin' || $currentUser->isSuperAdmin());

        if (!$isLeaving && !$isAdmin) {
            return response()->json(['success' => false, 'message' => 'Ita-boot la iha autorizasaun.'], 403);
        }

        ConversationMember::where('conversation_id', $conv->id)
            ->where('user_id', $userId)
            ->delete();

        $actionText = $isLeaving ? "sai husi grupu." : "hasai {$targetUser->name} husi grupu.";

        Message::create([
            'conversation_id' => $conv->id,
            'sender_id' => $currentUser->id,
            'body' => "{$currentUser->name} {$actionText}",
            'type' => 'system',
        ]);

        return response()->json([
            'success' => true,
            'message' => $isLeaving ? 'Ita sai husi grupu ona.' : 'Membru hasai ona.',
        ]);
    }

    // ================= HELPER METHODS =================

    private function formatMessageData(Message $m, User $viewer): array
    {
        $isMe = ($m->sender_id === $viewer->id);

        $replyData = null;
        if ($m->replyTo) {
            $rep = $m->replyTo;
            $replyData = [
                'id' => $rep->id,
                'sender_name' => $rep->sender_id === $viewer->id ? 'Ita-boot' : $rep->sender->name,
                'body' => Str::limit($rep->body ?: ($rep->attachments->isNotEmpty() ? '📎 Arkivu' : ''), 50),
            ];
        }

        $forwardData = null;
        if ($m->forwardFrom) {
            $fwd = $m->forwardFrom;
            $forwardData = [
                'id' => $fwd->id,
                'sender_name' => $fwd->sender ? $fwd->sender->name : 'Utilizadór',
            ];
        }

        $attachmentsData = $m->attachments->map(function($att) {
            return [
                'id' => $att->id,
                'file_name' => $att->file_name,
                'file_type' => $att->file_type,
                'file_size' => $att->human_size,
                'is_image' => $att->is_image,
                'is_pdf' => $att->is_pdf,
                'icon_class' => $att->file_icon_class,
                'url' => route('messages.attachments.download', $att->id) . '?preview=1',
                'download_url' => route('messages.attachments.download', $att->id),
            ];
        });

        $reactionsData = $m->reactions->groupBy('reaction')->map(function($group, $emoji) use ($viewer) {
            return [
                'emoji' => $emoji,
                'count' => $group->count(),
                'has_reacted' => $group->contains('user_id', $viewer->id),
                'users' => $group->pluck('user.name')->take(3)->implode(', '),
            ];
        })->values();

        return [
            'id' => $m->id,
            'conversation_id' => $m->conversation_id,
            'sender_id' => $m->sender_id,
            'sender_name' => $m->sender->name,
            'sender_avatar' => $m->sender->avatar ? asset('storage/' . $m->sender->avatar) : null,
            'is_me' => $isMe,
            'body' => $m->body,
            'type' => $m->type,
            'is_edited' => (bool) $m->is_edited,
            'edited_at' => $m->edited_at ? $m->edited_at->format('H:i') : null,
            'deleted_for_all' => (bool) $m->deleted_for_all,
            'time' => $m->created_at->format('H:i'),
            'date' => $this->formatMessageDate($m->created_at),
            'timestamp' => $m->created_at->timestamp,
            'status' => $m->delivery_status,
            'reply_to' => $replyData,
            'forward_from' => $forwardData,
            'attachments' => $attachmentsData,
            'reactions' => $reactionsData,
        ];
    }

    private function getTypingStatus(int $conversationId, int $excludeUserId): ?string
    {
        $members = ConversationMember::where('conversation_id', $conversationId)
            ->where('user_id', '!=', $excludeUserId)
            ->pluck('user_id');

        $typingNames = [];
        foreach ($members as $uId) {
            $name = Cache::get("typing_{$conversationId}_{$uId}");
            if ($name) {
                $typingNames[] = $name;
            }
        }

        if (empty($typingNames)) return null;

        if (count($typingNames) === 1) {
            return "{$typingNames[0]} hakerek hela...";
        }

        return count($typingNames) . " ema hakerek hela...";
    }

    private function formatMessageTime($datetime): string
    {
        $dt = is_string($datetime) ? \Carbon\Carbon::parse($datetime) : $datetime;
        if ($dt->isToday()) {
            return $dt->format('H:i');
        } elseif ($dt->isYesterday()) {
            return 'Horisehik';
        } elseif ($dt->isCurrentWeek()) {
            return $dt->isoFormat('dddd');
        }
        return $dt->format('d/m/Y');
    }

    private function formatMessageDate($datetime): string
    {
        $dt = is_string($datetime) ? \Carbon\Carbon::parse($datetime) : $datetime;
        if ($dt->isToday()) {
            return 'Ohin';
        } elseif ($dt->isYesterday()) {
            return 'Horisehik';
        }
        return $dt->format('d M Y');
    }
}
