<?php

namespace App\Services\Notifications;

use Illuminate\Support\Facades\Log;

/**
 * Simulateur SMS de développement : aucun envoi réel, le code est journalisé.
 * En production, lier une implémentation réelle (Twilio, opérateur local…).
 */
class LogSmsGateway implements SmsGateway
{
    public function sendOtp(string $telephone, string $code): void
    {
        Log::channel('single')->info('[SMS simulé] OTP', ['telephone' => $telephone, 'code' => $code]);
    }

    public function send(string $telephone, string $message): void
    {
        Log::channel('single')->info('[SMS simulé]', ['telephone' => $telephone, 'message' => $message]);
    }
}
