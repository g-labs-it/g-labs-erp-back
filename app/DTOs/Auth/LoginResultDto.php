<?php

namespace App\DTOs\Auth;

use App\Models\User;
use Illuminate\Contracts\Support\Arrayable;

class LoginResultDto implements Arrayable
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        public bool        $status,
        public User|null   $user = null,
        public string|null $token = null
    )
    {
        //
    }

    /**
     *
     * This is the method required by the Arrayable interface.
     * It defines exactly what data gets sent to your response method.
     *
     */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'user' => $this->user,
            'token' => $this->token,
        ];
    }
}
