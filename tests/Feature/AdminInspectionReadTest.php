<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Category;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInspectionReadTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_mark_an_inspection_as_read(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create();
        $category = Category::factory()->create();
        $submission = Submission::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Phone inspection',
            'description' => 'Screen is cracked',
            'condition' => 'damaged',
            'status' => 'pending_admin',
        ]);
        $owner->profile()->update(['profile_image' => 'profiles/owner-avatar.png']);
        AiAnalysis::create([
            'submission_id' => $submission->id,
            'detected_item' => 'Phone',
        ]);

        $this->actingAs($admin)
            ->getJson(route('api.admin.inspections.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_read', false)
            ->assertJsonPath('data.0.user.avatar_url', asset('storage/profiles/owner-avatar.png'));

        $this->patchJson(route('api.admin.inspections.read', $submission))
            ->assertOk()
            ->assertJsonPath('data.is_read', true)
            ->assertJsonPath('message', __('admin.inspection_marked_read'));

        $this->getJson(route('api.admin.inspections.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_read', true);

        $otherAdmin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($otherAdmin)
            ->getJson(route('api.admin.inspections.index'))
            ->assertOk()
            ->assertJsonPath('data.0.is_read', false);

        $this->assertDatabaseHas('admin_inspection_reads', [
            'admin_id' => $admin->id,
            'submission_id' => $submission->id,
        ]);
    }

    public function test_non_admin_cannot_mark_an_inspection_as_read(): void
    {
        $user = User::factory()->create(['role' => 'user']);
        $owner = User::factory()->create();
        $category = Category::factory()->create();
        $submission = Submission::create([
            'user_id' => $owner->id,
            'category_id' => $category->id,
            'title' => 'Phone inspection',
            'condition' => 'unknown',
            'status' => 'pending_admin',
        ]);

        $this->actingAs($user)
            ->patchJson(route('api.admin.inspections.read', $submission))
            ->assertForbidden();
    }
}
