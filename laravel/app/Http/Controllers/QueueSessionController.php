<?php

namespace App\Http\Controllers;

use App\Models\QueueEntry;
use App\Models\QueueSession;
use App\Services\QueueService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QueueSessionController extends Controller
{
    public function __construct(protected QueueService $queueService)
    {
    }

    public function index()
    {
        $sessions = QueueSession::with('owner')
            ->withCount(['activeEntries as waiting_count'])
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('sessions.index', compact('sessions'));
    }

    public function create()
    {
        $this->authorizeTeacher();

        return view('sessions.create');
    }

    public function store(Request $request)
    {
        $this->authorizeTeacher();

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
        ]);

        $session = QueueSession::create([
            ...$validated,
            'owner_id' => Auth::id(),
            'status' => QueueSession::STATUS_OPEN,
        ]);

        return redirect()->route('sessions.show', $session);
    }

    public function show(QueueSession $session)
    {
        $session->load(['owner', 'activeEntries.user']);

        $myEntry = null;
        if (Auth::check()) {
            $myEntry = QueueEntry::where('queue_session_id', $session->id)
                ->where('user_id', Auth::id())
                ->whereIn('status', [QueueEntry::STATUS_WAITING, QueueEntry::STATUS_CALLED])
                ->first();
        }

        return view('sessions.show', compact('session', 'myEntry'));
    }

    public function destroy(QueueSession $session)
    {
        $this->authorizeOwner($session);

        $session->delete();

        return redirect()->route('sessions.index');
    }

    public function close(QueueSession $session)
    {
        $this->authorizeOwner($session);

        $this->queueService->closeSession($session);

        return redirect()->route('sessions.show', $session);
    }

    public function join(QueueSession $session)
    {
        abort_unless($session->isOpen(), 422, 'Сессия закрыта.');

        $this->queueService->join($session, Auth::user());

        return redirect()->route('sessions.show', $session);
    }

    public function leave(QueueSession $session)
    {
        $this->queueService->leave($session, Auth::user());

        return redirect()->route('sessions.show', $session);
    }

    public function callNext(QueueSession $session)
    {
        $this->authorizeOwner($session);

        $this->queueService->callNext($session);

        return redirect()->route('sessions.show', $session);
    }

    public function markDone(QueueSession $session, QueueEntry $entry)
    {
        $this->authorizeOwner($session);

        $this->queueService->markDone($session, $entry);

        return redirect()->route('sessions.show', $session);
    }

    public function skip(QueueSession $session, QueueEntry $entry)
    {
        $this->authorizeOwner($session);

        $this->queueService->skip($session, $entry);

        return redirect()->route('sessions.show', $session);
    }

    protected function authorizeTeacher(): void
    {
        abort_unless(Auth::check() && Auth::user()->isTeacher(), 403, 'Только преподаватель может создавать сессии.');
    }

    protected function authorizeOwner(QueueSession $session): void
    {
        abort_unless(Auth::check() && Auth::id() === $session->owner_id, 403, 'Доступно только владельцу сессии.');
    }
}
