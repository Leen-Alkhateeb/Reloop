<?php

namespace Database\Seeders;

use App\Models\CommunityComment;
use App\Models\CommunityPost;
use App\Models\User;
use Illuminate\Database\Seeder;
use LogicException;

class DevelopmentCommunityCommentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $post = CommunityPost::where('body', 'Development sample: this fictional account shares a reusable laptop example.')
            ->first();

        if (! $post) {
            throw new LogicException('Seed the development community post before its sample comments.');
        }

        $commenters = User::whereIn('email', ['seller@example.com', 'buyer@example.com', 'member@example.com'])
            ->get()
            ->keyBy('email');
        $samples = [
            ['seller@example.com', 'Fictional development comment.'],
            ['buyer@example.com', 'Development sample: the inspection notes helped me compare repair options.'],
            ['member@example.com', 'Development sample: glad this laptop can stay in use.'],
        ];

        foreach ($samples as [$email, $body]) {
            $commenter = $commenters->get($email);

            if (! $commenter) {
                throw new LogicException("Missing development account required for sample comment: {$email}");
            }

            if (! CommunityComment::where('community_post_id', $post->id)->where('user_id', $commenter->id)->where('body', $body)->exists()) {
                CommunityComment::factory()->for($post, 'post')->for($commenter)->create(['body' => $body]);
            }
        }
    }
}
