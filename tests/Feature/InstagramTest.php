<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class InstagramTest extends TestCase
{
    use RefreshDatabase;

    private array $posts = [];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $url = parse_url($request->url());
            parse_str($url['query'] ?? '', $query);
            if ($url['host'] === 'cdn.test') {
                return Http::response('jpeg', 200, ['Content-Type' => 'image/jpeg']);
            }
            if (! in_array($query['access_token'], ['good', 'renewed'], true)) {
                return Http::response(['error' => ['code' => 190, 'message' => 'bad']], 400);
            }
            if ($url['path'] === '/refresh_access_token') {
                return Http::response(['access_token' => 'renewed']);
            }
            if (str_ends_with($url['path'], '/me')) {
                return Http::response(['user_id' => '99', 'username' => 'maker']);
            }
            // One post per page, so paging is always exercised.
            $index = (int) ($query['after'] ?? 0);
            $more = $index + 1 < count($this->posts);

            return Http::response([
                'data' => array_slice($this->posts, $index, 1),
                'paging' => $more ? ['cursors' => ['after' => (string) ($index + 1)], 'next' => 'yes'] : [],
            ]);
        });
    }

    private function post_(string $id, string $timestamp): array
    {
        return [
            'id' => $id, 'caption' => "Post {$id}", 'media_type' => 'IMAGE', 'media_url' => 'https://cdn.test/a.jpg',
            'permalink' => "https://www.instagram.com/p/{$id}/", 'timestamp' => $timestamp, 'comments_count' => 2,
        ];
    }

    public function test_connect_sync_link_and_disconnect(): void
    {
        $this->putJson('/api/instagram', ['token' => 'good'])->assertOk();
        $this->assertStringNotContainsString('good', DB::table('users')->value('ig_token'));

        $this->posts = [$this->post_('22', '2026-12-02T10:00:00+0000'), $this->post_('11', '2026-12-01T10:00:00+0000')];
        $this->postJson('/api/instagram/sync')->assertOk()->assertJson(['count' => 2]);

        $content = $this->getJson('/api/content')->assertJsonPath('instagram.username', 'maker')
            ->assertJsonPath('posts.0.ig_id', '22')->assertJsonPath('posts.0.likes', null)
            ->assertJsonPath('posts.0.has_image', true);
        $this->assertStringNotContainsString('good', $content->getContent());

        $draft = ['title' => 'Planned', 'type' => 'instagram', 'status' => 'draft', 'ig_post_id' => $content->json('posts.0.id')];
        $this->postJson('/api/items', $draft)->assertCreated()
            ->assertJson(['status' => 'published', 'date' => '2026-12-02T10:00:00.000000Z']);
        $this->postJson('/api/items', $draft)->assertUnprocessable();

        array_shift($this->posts);
        $this->postJson('/api/instagram/sync')->assertJson(['count' => 1]);
        $this->getJson('/api/content')->assertJsonCount(1, 'posts')->assertJsonPath('items.0.ig_post_id', null);
        $this->assertSame('jpeg', base64_decode($this->user->instagramPosts()->first()->image));

        $this->deleteJson('/api/instagram')->assertOk();
        $this->getJson('/api/content')->assertJsonCount(0, 'posts')->assertJsonCount(1, 'items')
            ->assertJsonPath('instagram.connected', false);
    }

    public function test_old_tokens_are_renewed(): void
    {
        $this->putJson('/api/instagram', ['token' => 'good'])->assertOk();
        $this->travel(8)->days();
        $this->postJson('/api/instagram/sync')->assertOk();
        $this->assertSame('renewed', $this->user->fresh()->ig_token);
    }

    public function test_a_rejected_token_is_explained_and_not_saved(): void
    {
        $response = $this->putJson('/api/instagram', ['token' => 'secret-value'])->assertStatus(502);
        $this->assertStringContainsString('rejected the token', $response->json('message'));
        $this->assertStringNotContainsString('secret-value', $response->getContent());
        $this->assertNull($this->user->fresh()->ig_token);
        $this->postJson('/api/instagram/sync')->assertStatus(502);
    }
}
