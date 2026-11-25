<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Category;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LiveOllamaInspectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_live_ollama_vision_inspection_records_provider_and_model(): void
    {
        if (! filter_var(env('RELOOP_LIVE_AI_TEST', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->markTestSkipped('Set RELOOP_LIVE_AI_TEST=1 to run against a local Ollama server.');
        }

        config()->set('services.ai.provider', 'ollama');
        config()->set('services.ai.model', 'qwen3-vl:2b');
        config()->set('services.ai.endpoint', 'http://127.0.0.1:11434');
        Mail::fake();

        $user=User::factory()->create(['role'=>'user','is_active'=>true]);
        $category=Category::factory()->create(['name_en'=>'Phones','name_ar'=>'هواتف','slug'=>'live-phone']);
        $photo=new UploadedFile(public_path('images/devices/phone.jpg'),'phone.jpg','image/jpeg',null,true);

        $this->actingAs($user)->post(route('user.inspections.store'),[
            'category_id'=>$category->id,
            'title'=>'Live Ollama vision check',
            'photos'=>[$photo],
        ])->assertRedirect()->assertSessionHas('status');

        $submission=Submission::firstOrFail();
        $analysis=AiAnalysis::where('submission_id',$submission->id)->firstOrFail();
        $this->assertSame('Ollama',$analysis->provider);
        $this->assertSame('qwen3-vl:2b',$analysis->model);
        $this->assertSame('pending_admin',$submission->status);
    }
}
