<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use App\Jobs\SendNotificationEmail;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function send(User|int $recipient, string $type, string $title, string $message, array $data = []): UserNotification
    {
        $userId = $recipient instanceof User ? $recipient->id : $recipient;

        $notification = UserNotification::create([
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'data' => $data,
        ]);

        $user = $recipient instanceof User ? $recipient : User::find($userId);
        if ($user && $user->email && config('mail.delivery_enabled', false)) {
            DB::afterCommit(function () use ($user, $message, $title) {
                $pendingJob = SendNotificationEmail::dispatch($user->id, $title, $message);
                if (config('queue.default') === 'sync') {
                    $pendingJob->afterResponse();
                }
            });
        }

        return $notification;
    }
}
