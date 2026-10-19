<?php

namespace App\Jobs\Auth;

use App\Helpers\ApiExceptionHelper;
use App\Mail\Auth\PasswordResetMail;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendPasswordResetEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public string $email;
    public string $resetToken;
    public string $userName;


    /**
     * Create a new job instance.
     */
    public function __construct(string $email, string $resetToken, string $userName)
    {
        $this->email = $email;
        $this->resetToken = $resetToken;
        $this->userName = $userName;
    }

    /**
     * Execute the job
     * @return void
     * @throws Exception
     */
    public function handle(): void
    {
        try {
            Mail::to($this->email)->send(new PasswordResetMail(
                resetToken: $this->resetToken,
                userName: $this->userName,
            ));

            Log::info('Password reset email sent successfully to', [
                'email' => $this->email,
            ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'Failed to send password reset email-(SendPasswordResetEmailJob): ' . $this->email
            );

            throw $exception;
        }
    }
}
