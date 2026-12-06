<?php

namespace Tests\Feature;

use App\Services\SiteChatService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class SiteChatTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_receive_a_chat_reply(): void
    {
        $chat = Mockery::mock(SiteChatService::class);
        $chat->shouldReceive('reply')
            ->once()
            ->with([['role' => 'user', 'content' => 'What is RELOOP?']], '/about')
            ->andReturn('RELOOP helps people reuse electronics.');
        $this->app->instance(SiteChatService::class, $chat);

        $this->postJson('/api/chat', [
            'messages' => [['role' => 'user', 'content' => 'What is RELOOP?']],
            'page' => '/about',
        ])->assertOk()
            ->assertExactJson(['reply' => 'RELOOP helps people reuse electronics.']);
    }

    public function test_public_pages_render_the_chat_widget(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('data-site-chat')
            ->assertSee('site-chat.css');
    }

    public function test_chat_validates_message_count_length_and_latest_role(): void
    {
        $this->postJson('/api/chat', [
            'messages' => array_fill(0, 13, ['role' => 'user', 'content' => 'Hi']),
            'page' => '/',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['messages']);

        $this->postJson('/api/chat', [
            'messages' => [['role' => 'user', 'content' => str_repeat('a', 2001)]],
            'page' => '/',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['messages.0.content']);

        $this->postJson('/api/chat', [
            'messages' => [
                ['role' => 'user', 'content' => 'Hi'],
                ['role' => 'assistant', 'content' => 'Hello'],
            ],
            'page' => '/',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['messages']);
    }

    public function test_chat_endpoint_is_rate_limited_per_client_ip(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->postJson('/api/chat', ['messages' => [], 'page' => '/'])
                ->assertUnprocessable();
        }

        $this->postJson('/api/chat', ['messages' => [], 'page' => '/'])
            ->assertTooManyRequests();
    }

    public function test_chat_cors_preflight_allows_the_configured_origin(): void
    {
        $origin = config('app.url');

        $this->call('OPTIONS', '/api/chat', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type',
        ])->assertNoContent()
            ->assertHeader('Access-Control-Allow-Origin', $origin);
    }
}
