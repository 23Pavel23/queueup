<?php

namespace App\Services;

use App\Models\QueueEntry;
use App\Models\QueueSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

/**
 * Вся работа с очередью проходит через этот сервис:
 * любое изменение состояния → запись в MySQL → publish события в Redis.
 * FastAPI слушает канал "queue:{session_id}" и рассылает обновление по WebSocket.
 */
class QueueService
{
    public function join(QueueSession $session, User $user): QueueEntry
    {
        return DB::transaction(function () use ($session, $user) {
            $existing = QueueEntry::where('queue_session_id', $session->id)
                ->where('user_id', $user->id)
                ->whereIn('status', [QueueEntry::STATUS_WAITING, QueueEntry::STATUS_CALLED])
                ->first();

            if ($existing) {
                return $existing;
            }

            $nextPosition = (int) QueueEntry::where('queue_session_id', $session->id)
                ->max('position') + 1;

            $entry = QueueEntry::create([
                'queue_session_id' => $session->id,
                'user_id' => $user->id,
                'position' => $nextPosition,
                'status' => QueueEntry::STATUS_WAITING,
            ]);

            $this->publish($session, 'joined', $entry);

            return $entry;
        });
    }

    public function leave(QueueSession $session, User $user): void
    {
        $entry = QueueEntry::where('queue_session_id', $session->id)
            ->where('user_id', $user->id)
            ->whereIn('status', [QueueEntry::STATUS_WAITING, QueueEntry::STATUS_CALLED])
            ->first();

        if (! $entry) {
            return;
        }

        $entry->update(['status' => QueueEntry::STATUS_LEFT]);

        $this->publish($session, 'left', $entry);
    }

    public function callNext(QueueSession $session): ?QueueEntry
    {
        $alreadyCalled = QueueEntry::where('queue_session_id', $session->id)
            ->where('status', QueueEntry::STATUS_CALLED)
            ->first();

        if ($alreadyCalled) {
            return $alreadyCalled;
        }

        $next = QueueEntry::where('queue_session_id', $session->id)
            ->where('status', QueueEntry::STATUS_WAITING)
            ->orderBy('position')
            ->first();

        if (! $next) {
            return null;
        }

        $next->update([
            'status' => QueueEntry::STATUS_CALLED,
            'called_at' => now(),
        ]);

        $this->publish($session, 'called', $next);

        return $next;
    }

    public function markDone(QueueSession $session, QueueEntry $entry): void
    {
        $entry->update(['status' => QueueEntry::STATUS_DONE]);

        $this->publish($session, 'done', $entry);
    }

    public function skip(QueueSession $session, QueueEntry $entry): void
    {
        $entry->update(['status' => QueueEntry::STATUS_SKIPPED]);

        $this->publish($session, 'skipped', $entry);
    }

    public function closeSession(QueueSession $session): void
    {
        $session->update(['status' => QueueSession::STATUS_CLOSED]);

        $this->publish($session, 'session_closed', null);
    }

    protected function publish(QueueSession $session, string $event, ?QueueEntry $entry): void
    {
        $queueState = QueueEntry::where('queue_session_id', $session->id)
            ->whereIn('status', [QueueEntry::STATUS_WAITING, QueueEntry::STATUS_CALLED])
            ->with('user:id,name')
            ->orderBy('position')
            ->get()
            ->map(fn (QueueEntry $e) => [
                'entry_id' => $e->id,
                'user_id' => $e->user_id,
                'user_name' => $e->user->name,
                'position' => $e->position,
                'status' => $e->status,
            ]);

        $payload = [
            'event' => $event,
            'session_id' => $session->id,
            'session_status' => $session->status,
            'entry' => $entry ? [
                'entry_id' => $entry->id,
                'user_id' => $entry->user_id,
                'status' => $entry->status,
                'position' => $entry->position,
            ] : null,
            'queue' => $queueState,
            'timestamp' => now()->toIso8601String(),
        ];

        Redis::publish(
            env('REDIS_QUEUE_CHANNEL_PREFIX', 'queue').':'.$session->id,
            json_encode($payload, JSON_UNESCAPED_UNICODE)
        );
    }
}
