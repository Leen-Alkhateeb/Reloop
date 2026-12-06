<?php

namespace Tests\Unit;

use App\Services\ImageAnalysisException;
use App\Services\ImageAnalysisService;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ImageAnalysisServiceTest extends TestCase
{
    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('services.ai.provider', 'huggingface');
        config()->set('services.huggingface.token', 'test-token');
        config()->set('services.huggingface.model', 'Qwen/Qwen2.5-VL-7B-Instruct');
        config()->set('services.huggingface.endpoint', 'https://router.huggingface.co/v1/chat/completions');
    }

    public function test_it_sends_openai_compatible_image_request_and_normalizes_values(): void
    {
        Http::fake([
            'router.huggingface.co/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => "```json\n{\"is_electronic_device\":true,\"is_authentic_device_photo\":true,\"detected_item\":\"Phone\",\"confidence\":84,\"detected_condition\":\"bad\",\"suggested_points\":70,\"recommendation\":\"accept\",\"summary\":\"A phone is visible.\",\"estimated_value_jod\":125.5}\n```"]]],
            ], 200),
        ]);

        $result = app(ImageAnalysisService::class)->analyze([$this->image()], ['Title' => 'Phone inspection']);

        $this->assertSame('Phone', $result['detected_item']);
        $this->assertSame(84.0, $result['confidence']);
        $this->assertSame('unknown', $result['detected_condition']);
        $this->assertSame(0, $result['suggested_points']);
        $this->assertSame('review', $result['recommendation']);
        $this->assertSame(125.5, $result['estimated_value']);
        $this->assertSame('Hugging Face', $result['provider']);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === 'https://router.huggingface.co/v1/chat/completions'
            && $request->hasHeader('Authorization', 'Bearer test-token')
            && $request['response_format']['type'] === 'json_object'
            && $request['max_tokens'] === 300
            && str_contains($request['messages'][0]['content'][0]['text'], 'estimated_value_jod')
            && str_starts_with($request['messages'][0]['content'][1]['image_url']['url'], 'data:image/png;base64,')
        );
    }

    public function test_it_uses_safe_defaults_and_rejects_empty_or_invalid_responses(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::response([
            'choices' => [['message' => ['content' => '{"is_electronic_device":true,"is_authentic_device_photo":true,"detected_item":"Laptop","summary":"A laptop is visible.","estimated_value_jod":180}']]],
        ], 200)]);

        $result = app(ImageAnalysisService::class)->analyze([$this->image()]);

        $this->assertSame('unknown', $result['detected_condition']);
        $this->assertSame('review', $result['recommendation']);
        $this->assertSame(0, $result['suggested_points']);
        $this->assertNull($result['confidence']);
        $this->assertSame(180.0, $result['estimated_value']);
    }

    public function test_it_rejects_unreadable_model_output(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::response([
            'choices' => [['message' => ['content' => 'not json']]],
        ], 200)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected invalid response exception.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_invalid_response', $exception->reason);
        }
    }

    public function test_it_rejects_non_electronic_photos_before_creating_a_success_result(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::response([
            'choices' => [['message' => ['content' => '{"is_electronic_device":false,"detected_item":"Unknown","summary":"No electronic device is visible."}']]],
        ], 200)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected non-device image to be rejected.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_not_electronic_device', $exception->reason);
        }
    }

    public function test_it_rejects_screenshots_or_non_authentic_device_images(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::response([
            'choices' => [['message' => ['content' => '{"is_electronic_device":true,"is_authentic_device_photo":false,"detected_item":"Phone","summary":"This looks like an advertisement."}']]],
        ], 200)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected non-authentic device photo exception.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_not_authentic_device_photo', $exception->reason);
        }
    }

    public function test_it_does_not_mark_a_device_analysis_successful_without_a_numeric_estimate(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::response([
            'choices' => [['message' => ['content' => '{"is_electronic_device":true,"is_authentic_device_photo":true,"detected_item":"Phone","summary":"A real phone photo."}']]],
        ], 200)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected missing estimate to reject the analysis.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_invalid_response', $exception->reason);
        }
    }

    public function test_it_retries_rate_limit_responses_twice_then_returns_a_clear_error(): void
    {
        Http::fake(['router.huggingface.co/*' => Http::sequence()
            ->push(['error' => 'busy'], 429)
            ->push(['error' => 'busy'], 429)
            ->push(['error' => 'busy'], 429)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected rate limit exception.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('huggingface_rate_limited', $exception->reason);
        }

        Http::assertSentCount(3);
    }

    public function test_gemini_sends_inline_images_and_returns_the_shared_analysis_shape(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        config()->set('services.gemini.model', 'gemini-3.5-flash-lite');
        Http::fake([
            'generativelanguage.googleapis.com/v1beta/models/gemini-3.5-flash-lite:generateContent' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => '{"is_electronic_device":true,"is_authentic_device_photo":true,"detected_item":"Phone","confidence":92,"detected_condition":"working","suggested_points":100,"recommendation":"approve","summary":"A phone is shown.","estimated_value_jod":140}']]]]],
            ], 200),
        ]);

        $result = app(ImageAnalysisService::class)->analyze([$this->image()], ['Title' => 'Phone']);

        $this->assertSame('Phone', $result['detected_item']);
        $this->assertSame(140.0, $result['estimated_value']);
        $this->assertSame('Google Gemini', $result['provider']);
        $this->assertSame('gemini-3.5-flash-lite', $result['model']);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/v1beta/models/gemini-3.5-flash-lite:generateContent')
            && $request->hasHeader('x-goog-api-key', 'test-gemini-key')
            && $request['generationConfig']['responseMimeType'] === 'application/json'
            && $request['contents'][0]['parts'][0]['text'] !== ''
            && $request['contents'][0]['parts'][1]['inline_data']['mime_type'] === 'image/png'
            && $request['contents'][0]['parts'][1]['inline_data']['data'] === base64_encode($this->image()['data'])
        );
    }

    public function test_gemini_configuration_errors_are_distinct_and_do_not_send_http(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', '');
        Http::fake();

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini configuration error.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('gemini_configuration_error', $exception->reason);
        }

        Http::assertNothingSent();
    }

    public function test_gemini_auth_errors_are_logged_without_the_api_key(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-secret-gemini-key');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'Rejected key test-secret-gemini-key'],
        ], 403)]);
        \Illuminate\Support\Facades\Log::spy();

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini authorization error.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('gemini_unauthorized', $exception->reason);
        }

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'AI provider request failed.'
                && $context['status'] === 403
                && isset($context['error.message'])
                && ! str_contains($context['error.message'], 'test-secret-gemini-key')
        );
    }

    public function test_gemini_bad_request_has_a_distinct_error_code(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'Provider test error'],
        ], 400)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini bad request.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('gemini_bad_request', $exception->reason);
        }
    }

    public function test_gemini_missing_model_is_reported_as_a_model_configuration_problem(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'error' => ['message' => 'Model not found'],
        ], 404)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a missing Gemini model error.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('gemini_model_unavailable', $exception->reason);
        }
    }

    public function test_gemini_usage_limit_has_a_distinct_error_code(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'quota exceeded']], 429)
            ->push(['error' => ['message' => 'quota exceeded']], 429)
            ->push(['error' => ['message' => 'quota exceeded']], 429)]);

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini usage limit error.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('gemini_rate_limited', $exception->reason);
        }

        Http::assertSentCount(3);
    }

    public function test_gemini_server_errors_are_logged_and_return_a_service_error(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'temporary outage']], 503)
            ->push(['error' => ['message' => 'temporary outage']], 503)
            ->push(['error' => ['message' => 'temporary outage']], 503)]);
        \Illuminate\Support\Facades\Log::spy();

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini service error.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_service_error', $exception->reason);
        }

        Http::assertSentCount(3);
        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'AI provider request failed.'
                && $context['provider'] === 'gemini'
                && $context['status'] === 503
                && $context['error.message'] === 'temporary outage'
        );
    }

    public function test_gemini_timeout_is_logged_and_returns_a_timeout_error(): void
    {
        config()->set('services.ai.provider', 'gemini');
        config()->set('services.gemini.key', 'test-gemini-key');
        Http::fake(fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection timed out'));
        \Illuminate\Support\Facades\Log::spy();

        try {
            app(ImageAnalysisService::class)->analyze([$this->image()]);
            $this->fail('Expected a Gemini timeout.');
        } catch (ImageAnalysisException $exception) {
            $this->assertSame('ai_timeout', $exception->reason);
        }

        \Illuminate\Support\Facades\Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $message, array $context): bool => $message === 'AI provider request failed.'
                && $context['provider'] === 'gemini'
                && $context['status'] === null
                && str_contains($context['error.message'], 'timed out')
        );
    }

    private function image(): array
    {
        return [
            'data' => base64_decode(self::PNG),
            'mime_type' => 'image/png',
        ];
    }
}
