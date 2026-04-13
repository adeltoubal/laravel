<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PostTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // index
    // -------------------------------------------------------------------------

    public function test_can_list_posts(): void
    {
        $user = User::factory()->create();
        Post::factory(3)->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->getJson('/api/v1/posts');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'content', 'user_id', 'created_at', 'updated_at'],
                ],
                'links',
                'meta',
            ]);
    }

    // -------------------------------------------------------------------------
    // store
    // -------------------------------------------------------------------------

    public function test_can_create_post(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $payload = [
            'user_id' => $user->id,
            'content' => 'Contenu de test pour le post.',
        ];

        $response = $this->postJson('/api/v1/posts', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.content', $payload['content'])
            ->assertJsonPath('data.user_id', $user->id);

        $this->assertDatabaseHas('posts', [
            'user_id' => $user->id,
            'content' => $payload['content'],
        ]);
    }

    public function test_store_validates_required_fields(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/posts', []);

        $response->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors' => ['user_id', 'content']]);
    }

    public function test_store_validates_user_id_exists(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $response = $this->postJson('/api/v1/posts', [
            'user_id' => 999999,
            'content' => 'Contenu valide.',
        ]);

        $response->assertUnprocessable()
            ->assertJsonPath('errors.user_id.0', fn ($msg) => str_contains($msg, 'user'));
    }

    // -------------------------------------------------------------------------
    // show
    // -------------------------------------------------------------------------

    public function test_can_show_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->getJson("/api/v1/posts/{$post->id}");

        $response->assertOk()
            ->assertJsonPath('data.id', $post->id)
            ->assertJsonPath('data.content', $post->content);
    }

    public function test_show_returns_404_for_unknown_post(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/v1/posts/999999')->assertNotFound();
    }

    // -------------------------------------------------------------------------
    // update
    // -------------------------------------------------------------------------

    public function test_can_update_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $response = $this->putJson("/api/v1/posts/{$post->id}", [
            'content' => 'Contenu mis à jour.',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.content', 'Contenu mis à jour.');

        $this->assertDatabaseHas('posts', [
            'id'      => $post->id,
            'content' => 'Contenu mis à jour.',
        ]);
    }

    public function test_cannot_update_post_of_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post  = Post::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->putJson("/api/v1/posts/{$post->id}", ['content' => 'Hack.'])
            ->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // destroy
    // -------------------------------------------------------------------------

    public function test_can_delete_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        Sanctum::actingAs($user);

        $this->deleteJson("/api/v1/posts/{$post->id}")->assertNoContent();

        $this->assertDatabaseMissing('posts', ['id' => $post->id]);
    }

    public function test_cannot_delete_post_of_another_user(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $post  = Post::factory()->create(['user_id' => $owner->id]);

        Sanctum::actingAs($other);

        $this->deleteJson("/api/v1/posts/{$post->id}")->assertForbidden();
    }

    // -------------------------------------------------------------------------
    // unauthenticated
    // -------------------------------------------------------------------------

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $post = Post::factory()->create();

        $this->getJson('/api/v1/posts')->assertUnauthorized();
        $this->postJson('/api/v1/posts', [])->assertUnauthorized();
        $this->getJson("/api/v1/posts/{$post->id}")->assertUnauthorized();
        $this->putJson("/api/v1/posts/{$post->id}", [])->assertUnauthorized();
        $this->deleteJson("/api/v1/posts/{$post->id}")->assertUnauthorized();
    }
}