<?php

namespace App\Jobs\Whatsapp;

use App\Helpers\ApiExceptionHelper;
use App\Services\Whatsapp\WhatsappBotService;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

/**
 * Downloads a chat's new files and lets the bot answer it. Only one waits in the queue per chat
 * (messages that arrive meanwhile are answered together), and two never run at once for a chat.
 */
class ProcessWhatsappConversationJob implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $whatsappConversationId;

    public int $tries = 20;
    public int $maxExceptions = 1;
    public int $timeout = 300;
    public int $uniqueFor = 300;

    /**
     * Create a new job instance.
     */
    public function __construct(int $whatsappConversationId)
    {
        $this->whatsappConversationId = $whatsappConversationId;
    }

    /**
     *
     * Summary: One queued job per chat
     *
     * @return string
     */
    public function uniqueId(): string
    {
        return (string)$this->whatsappConversationId;
    }

    /**
     *
     * Summary: Never run two jobs of the same chat at once
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [
            (new WithoutOverlapping('whatsapp-conversation-' . $this->whatsappConversationId))
                ->releaseAfter(10)
                ->expireAfter($this->timeout),
        ];
    }

    /**
     * Execute the job
     * @param WhatsappBotService $whatsappBotService
     * @return void
     * @throws Exception
     */
    public function handle(WhatsappBotService $whatsappBotService): void
    {
        try {
            $whatsappBotService->process($this->whatsappConversationId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'Failed to process a whatsapp conversation-(ProcessWhatsappConversationJob): '
                . $this->whatsappConversationId
            );

            throw $exception;
        }
    }
}
