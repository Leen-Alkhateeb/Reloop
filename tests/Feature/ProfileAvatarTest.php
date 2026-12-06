<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_profile_photo_updates_and_is_visible_to_admin(): void
    {
        Storage::fake('public');
        $user = User::factory()->create();
        Storage::disk('public')->put('profiles/old-avatar.jpg', 'old-avatar');
        $user->profile()->update(['profile_image' => 'profiles/old-avatar.jpg']);

        $this->actingAs($user)
            ->put(route('user.profile.update'), [
                'name' => $user->name,
                'photo' => UploadedFile::fake()->image('new-avatar.png'),
            ])
            ->assertRedirect();

        $profile = $user->fresh()->profile;
        $this->assertNotSame('profiles/old-avatar.jpg', $profile->profile_image);
        Storage::disk('public')->assertExists($profile->profile_image);
        $this->get(route('user.profile.edit'))
            ->assertOk()
            ->assertSee($profile->profile_image_url);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->getJson(route('api.admin.users.index', ['q' => $user->email]))
            ->assertOk()
            ->assertJsonPath('data.0.avatar_url', $profile->profile_image_url);
    }

    public function test_admin_header_displays_the_admin_profile_photo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        Storage::disk('public')->put('profiles/admin-avatar.jpg', 'admin-avatar');
        $admin->profile()->update(['profile_image' => 'profiles/admin-avatar.jpg']);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($admin->profile->profile_image_url);
    }
}
