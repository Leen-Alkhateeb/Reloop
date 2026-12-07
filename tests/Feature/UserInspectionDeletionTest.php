<?php

namespace Tests\Feature;

use App\Models\AiAnalysis;
use App\Models\Category;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserInspectionDeletionTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_delete_an_unapproved_ai_inspection_and_its_analysis(): void
    {
        $owner = User::factory()->create();
        $submission = $this->createSubmission($owner, 'pending_admin');
        AiAnalysis::create(['submission_id' => $submission->id, 'detected_item' => 'Phone']);

        $this->actingAs($owner)
            ->delete(route('user.inspections.destroy', $submission))
            ->assertRedirect(route('user.inspections'))
            ->assertSessionHas('status', __('ui.inspection_deleted'));

        $this->assertDatabaseMissing('submissions', ['id' => $submission->id]);
        $this->assertDatabaseMissing('ai_analyses', ['submission_id' => $submission->id]);
    }

    public function test_owner_cannot_delete_approved_or_admin_reviewed_inspections(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $approved = $this->createSubmission($owner, 'approved', $admin);
        $reviewedPending = $this->createSubmission($owner, 'pending_admin', $admin);

        $this->actingAs($owner)
            ->delete(route('user.inspections.destroy', $approved))
            ->assertForbidden();

        $this->delete(route('user.inspections.destroy', $reviewedPending))
            ->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $approved->id]);
        $this->assertDatabaseHas('submissions', ['id' => $reviewedPending->id]);
    }

    public function test_owner_cannot_delete_another_users_inspection(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $submission = $this->createSubmission($otherUser, 'pending_ai');

        $this->actingAs($owner)
            ->delete(route('user.inspections.destroy', $submission))
            ->assertForbidden();

        $this->assertDatabaseHas('submissions', ['id' => $submission->id]);
    }

    public function test_delete_control_is_only_rendered_for_eligible_inspections(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $eligible = $this->createSubmission($owner, 'pending_ai');
        $approved = $this->createSubmission($owner, 'approved', $admin);
        AiAnalysis::create(['submission_id' => $eligible->id, 'detected_item' => 'Phone']);
        AiAnalysis::create(['submission_id' => $approved->id, 'detected_item' => 'Phone']);

        $listingResponse = $this->actingAs($owner)
            ->get(route('user.inspections'))
            ->assertOk()
            ->assertSee('data-inspection-delete-open', false);
        $this->assertSame(1, substr_count($listingResponse->getContent(), 'data-inspection-delete-open data-action='));

        $this->get(route('user.inspections.show', $eligible))
            ->assertOk()
            ->assertSee('data-inspection-delete-open', false);

        $studioResponse = $this->get(route('inspect'))
            ->assertOk()
            ->assertSee('data-inspection-delete-open', false);
        $this->assertSame(1, substr_count($studioResponse->getContent(), 'data-inspection-delete-open data-action='));
    }

    private function createSubmission(User $owner, string $status, ?User $reviewer = null): Submission
    {
        return Submission::create([
            'user_id' => $owner->id,
            'category_id' => Category::factory()->create()->id,
            'title' => 'Device inspection',
            'condition' => 'unknown',
            'status' => $status,
            'reviewed_by' => $reviewer?->id,
            'reviewed_at' => $reviewer ? now() : null,
        ]);
    }
}
