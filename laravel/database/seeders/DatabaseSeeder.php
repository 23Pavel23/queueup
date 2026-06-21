<?php

namespace Database\Seeders;

use App\Models\QueueEntry;
use App\Models\QueueSession;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::create([
            'name' => 'Григорий Савчук',
            'email' => 'teacher@queueup.local',
            'password' => Hash::make('password'),
            'role' => User::ROLE_TEACHER,
        ]);

        $students = collect(['Илья', 'Кирилл', 'Андрей', 'Максим', 'Никита', 'Михаил'])
            ->map(function (string $name, int $i) {
                return User::create([
                    'name' => $name,
                    'email' => 'student'.($i + 1).'@queueup.local',
                    'password' => Hash::make('password'),
                    'role' => User::ROLE_STUDENT,
                ]);
            });

        $session = QueueSession::create([
            'owner_id' => $teacher->id,
            'title' => 'Сдача лабы №16, ауд. 312',
            'location' => 'ауд. 312',
            'description' => 'Принимаю лабораторную по Docker/CI-CD. Иметь при себе repo и отчёт.',
            'starts_at' => now()->addHour(),
            'status' => QueueSession::STATUS_OPEN,
        ]);

        foreach ($students as $i => $student) {
            QueueEntry::create([
                'queue_session_id' => $session->id,
                'user_id' => $student->id,
                'position' => $i + 1,
                'status' => $i === 0 ? QueueEntry::STATUS_CALLED : QueueEntry::STATUS_WAITING,
                'called_at' => $i === 0 ? now() : null,
            ]);
        }

        QueueSession::create([
            'owner_id' => $teacher->id,
            'title' => 'Консультация по сопромату (РГР)',
            'location' => 'ауд. 215',
            'description' => 'Приём завершён.',
            'starts_at' => now()->subDay(),
            'status' => QueueSession::STATUS_CLOSED,
        ]);
    }
}
