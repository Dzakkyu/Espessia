<?php

namespace App\Jobs;

use App\Services\WhatsAppService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendWhatsAppNotification implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 300, 900];

    public function __construct(
        public readonly string $phone,
        public readonly string $message,
    ) {
        $this->onQueue('notifications');
    }

    public function handle(WhatsAppService $whatsapp): void
    {
        $whatsapp->send($this->phone, $this->message);
    }
}
