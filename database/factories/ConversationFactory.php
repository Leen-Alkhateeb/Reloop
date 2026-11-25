<?php

namespace Database\Factories;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class ConversationFactory extends Factory
{
    protected $model = Conversation::class;

    public function definition(): array
    {
        return [
            'user_one_id' => User::factory(),
            'user_two_id' => User::factory(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Conversation $conversation): void {
            $userIds = [$conversation->user_one_id, $conversation->user_two_id];
            sort($userIds);
            [$conversation->user_one_id, $conversation->user_two_id] = $userIds;
        });
    }
}
