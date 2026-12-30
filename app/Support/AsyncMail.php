<?php

namespace App\Support;

use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class AsyncMail
{
    /**
     * Send email asynchronously via the configured queue, or after the HTTP response when using the sync driver.
     */
    public static function send(string $email, Mailable $mailable, string $context): void
    {
        if (!config('mail.enabled', true)) {
            return;
        }

        try {
            if (config('queue.default') !== 'sync') {
                Mail::to($email)->queue($mailable);
                return;
            }

            dispatch(function () use ($email, $mailable, $context): void {
                try {
                    Mail::to($email)->send($mailable);
                } catch (\Throwable $e) {
                    Log::warning("Gagal mengirim email {$context}: " . $e->getMessage());
                }
            })->afterResponse();
        } catch (\Throwable $e) {
            Log::warning("Gagal mengantrekan email {$context}: " . $e->getMessage());
        }
    }
}
