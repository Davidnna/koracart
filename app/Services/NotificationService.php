<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Support\Facades\Mail;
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
        if ($user && $user->email) {
            DB::afterCommit(function () use ($user, $message, $title) {
                try {
                    Mail::raw($message, function ($mail) use ($user, $title) {
                        $mail->to($user->email)->subject('KoraCart: '.$title);
                    });
                } catch (\Throwable $exception) {
                    report($exception);
                }
            });
        }

        return $notification;
    }
}
