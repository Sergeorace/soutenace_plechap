<?php

namespace App\Services\Notifications;

interface SmsGateway
{
    /**
     * Envoie un code OTP par SMS.
     * En développement, le simulateur journalise et retourne le code.
     */
    public function sendOtp(string $telephone, string $code): void;

    /**
     * Envoie une notification transactionnelle (suivi, livraison…).
     */
    public function send(string $telephone, string $message): void;
}
