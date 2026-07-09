<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\StoreChatMessageRequest;
use App\Http\Requests\Chat\StoreChatThreadRequest;
use App\Models\ChatThread;
use App\Models\User;
use App\Notifications\GenericNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChatController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $isStaff = $user->isStaff();

        $threads = ChatThread::query()
            ->with(['member.user', 'assignedStaff', 'latestMessage.sender'])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id),
            ])
            ->when(! $isStaff, fn ($query) => $query->where('member_id', $user->member?->id))
            ->when($request->filled('q'), function ($query) use ($request, $isStaff) {
                $search = (string) $request->query('q');

                $query->where(function ($query) use ($search, $isStaff) {
                    $query->where('subject', 'like', "%{$search}%")
                        ->orWhereHas('latestMessage', fn ($query) => $query->where('body', 'like', "%{$search}%"));

                    if ($isStaff) {
                        $query->orWhereHas('member.user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                    }
                });
            })
            ->when($request->query('status') === ChatThread::STATUS_CLOSED, fn ($query) => $query->where('status', ChatThread::STATUS_CLOSED))
            ->when($request->query('status', ChatThread::STATUS_OPEN) === ChatThread::STATUS_OPEN, fn ($query) => $query->where('status', ChatThread::STATUS_OPEN))
            ->when($request->filled('category') && array_key_exists($request->query('category'), ChatThread::CATEGORIES), fn ($query) => $query->where('category', $request->query('category')))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('chat.index', [
            'threads' => $threads,
            'isStaff' => $isStaff,
            'status' => $request->query('status', ChatThread::STATUS_OPEN),
            'category' => $request->query('category', 'all'),
            'search' => $request->query('q', ''),
            'categories' => ChatThread::CATEGORIES,
        ]);
    }

    public function show(Request $request, ChatThread $thread): View
    {
        $this->authorizeThreadAccess($request, $thread);

        $thread->messages()
            ->whereNull('read_at')
            ->where('sender_id', '!=', $request->user()->id)
            ->update(['read_at' => now()]);

        $thread->load(['member.user', 'assignedStaff', 'messages.sender']);

        $user = $request->user();
        $isStaff = $user->isStaff();

        $threads = ChatThread::query()
            ->with(['member.user', 'assignedStaff', 'latestMessage.sender'])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->whereNull('read_at')
                    ->where('sender_id', '!=', $user->id),
            ])
            ->when(! $isStaff, fn ($query) => $query->where('member_id', $user->member?->id))
            ->when($request->filled('q'), function ($query) use ($request, $isStaff) {
                $search = (string) $request->query('q');

                $query->where(function ($query) use ($search, $isStaff) {
                    $query->where('subject', 'like', "%{$search}%")
                        ->orWhereHas('latestMessage', fn ($query) => $query->where('body', 'like', "%{$search}%"));

                    if ($isStaff) {
                        $query->orWhereHas('member.user', fn ($query) => $query
                            ->where('name', 'like', "%{$search}%" )
                            ->orWhere('email', 'like', "%{$search}%"));
                    }
                });
            })
            ->when($request->query('status') === ChatThread::STATUS_CLOSED, fn ($query) => $query->where('status', ChatThread::STATUS_CLOSED))
            ->when($request->query('status', ChatThread::STATUS_OPEN) === ChatThread::STATUS_OPEN, fn ($query) => $query->where('status', ChatThread::STATUS_OPEN))
            ->when($request->filled('category') && array_key_exists($request->query('category'), ChatThread::CATEGORIES), fn ($query) => $query->where('category', $request->query('category')))
            ->latest('updated_at')
            ->paginate(12)
            ->withQueryString();

        return view('chat.show', [
            'thread' => $thread,
            'threads' => $threads,
            'isStaff' => $isStaff,
            'status' => $request->query('status', ChatThread::STATUS_OPEN),
            'category' => $request->query('category', 'all'),
            'search' => $request->query('q', ''),
            'categories' => ChatThread::CATEGORIES,
        ]);
    }

    public function store(StoreChatThreadRequest $request): RedirectResponse
    {
        $thread = DB::transaction(function () use ($request): ChatThread {
            $thread = ChatThread::create([
                'member_id' => $request->user()->member->id,
                'subject' => $request->input('subject') ?: 'Library support',
                'category' => $request->input('category'),
                'status' => ChatThread::STATUS_OPEN,
            ]);

            $thread->messages()->create([
                'sender_id' => $request->user()->id,
                'body' => $request->input('body'),
            ]);

            return $thread;
        });

        User::staff()->get()->each(function (User $staff) use ($request, $thread): void {
            $staff->notify(new GenericNotification(
                $request->user()->name . ' sent a library chat message.',
                null,
                route('chat.show', $thread),
                'chat_message',
            ));
        });

        return redirect()->route('chat.show', $thread)->with('success', 'Your message was sent to library staff.');
    }

    public function storeMessage(StoreChatMessageRequest $request, ChatThread $thread): RedirectResponse
    {
        DB::transaction(function () use ($request, $thread): void {
            if ($request->user()->isStaff() && ! $thread->assigned_staff_id) {
                $thread->assigned_staff_id = $request->user()->id;
            }

            $thread->messages()->create([
                'sender_id' => $request->user()->id,
                'body' => $request->input('body'),
            ]);

            $thread->status = ChatThread::STATUS_OPEN;
            $thread->closed_at = null;
            $thread->touch();
            $thread->save();
        });

        if ($request->user()->isStaff()) {
            $thread->member->user?->notify(new GenericNotification(
                'Library staff replied to your chat.',
                null,
                route('chat.show', $thread),
                'chat_message',
            ));
        } else {
            User::staff()->where('id', '!=', $request->user()->id)->get()->each(function (User $staff) use ($request, $thread): void {
                $staff->notify(new GenericNotification(
                    $request->user()->name . ' replied in library chat.',
                    null,
                    route('chat.show', $thread),
                    'chat_message',
                ));
            });
        }

        return redirect()->route('chat.show', $thread)->with('success', 'Message sent.');
    }

    public function close(Request $request, ChatThread $thread): RedirectResponse
    {
        abort_unless($request->user()?->isStaff(), 403);

        $thread->update([
            'status' => ChatThread::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $thread->member->user?->notify(new GenericNotification(
            'Your library chat was closed by staff.',
            null,
            route('chat.show', $thread),
            'chat_message',
        ));

        return redirect()->route('chat.show', $thread)->with('success', 'Chat closed.');
    }

    public function status(Request $request, ChatThread $thread): JsonResponse
    {
        $this->authorizeThreadAccess($request, $thread);

        return response()->json([
            'status' => $thread->status,
            'message_count' => $thread->messages()->count(),
            'latest_message_id' => $thread->messages()->latest('id')->value('id'),
        ]);
    }

    private function authorizeThreadAccess(Request $request, ChatThread $thread): void
    {
        $user = $request->user();

        abort_unless($user, 403);
        abort_if(! $user->isStaff() && $thread->member->user_id !== $user->id, 403);
    }
}
