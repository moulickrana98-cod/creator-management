<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PDO;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

    private array $draft = ['title' => 'Hello', 'type' => 'blog', 'status' => 'draft', 'tags' => 'a, b, a'];

    public function test_items_can_be_created_changed_and_deleted(): void
    {
        $this->travelTo('2026-12-22 12:00:00');
        $this->actingAs(User::factory()->create());
        $id = $this->postJson('/api/items', $this->draft)
            ->assertCreated()->assertJson(['tags' => 'a, b', 'date' => null])->json('id');

        $this->putJson("/api/items/{$id}", ['status' => 'scheduled', 'date' => '2027-01-05T10:00:00+05:30'] + $this->draft)
            ->assertOk()->assertJson(['date' => '2027-01-05T04:30:00.000000Z']);
        $this->getJson('/api/content')->assertJsonPath('items.0.date', '2027-01-05T04:30:00.000000Z');

        $this->deleteJson("/api/items/{$id}")->assertOk();
        $this->deleteJson("/api/items/{$id}")->assertNotFound();
    }

    public function test_bad_items_are_refused(): void
    {
        $this->actingAs(User::factory()->create());
        foreach ([
            ['title' => ' '], ['type' => 'nope'], ['status' => 'scheduled'],
            ['title' => "a\0b"], ['title' => ['a']], ['body' => "a\0b"], ['tags' => str_repeat('a', 51)],
            ['date' => '1999-12-31'], ['date' => '2101-01-01'], ['date' => ['2027-01-01']],
            ['status' => 'scheduled', 'date' => now()->subDay()->toIso8601String()],
            ['status' => 'published', 'date' => now()->addDay()->toIso8601String()],
            ['date' => 'soonish'], ['url' => 'javascript:alert(1)'], ['ig_post_id' => 5],
        ] as $bad) {
            $this->postJson('/api/items', $bad + $this->draft)->assertUnprocessable();
        }
    }

    public function test_overdue_items_stay_editable(): void
    {
        $this->actingAs($user = User::factory()->create());
        $item = $user->items()->create(['status' => 'scheduled', 'date' => now()->subWeek(), 'body' => '', 'url' => ''] + $this->draft);
        $same = ['status' => 'scheduled', 'date' => $item->date->startOfMinute()->toIso8601String()] + $this->draft;

        $this->putJson("/api/items/{$item->id}", ['title' => 'Renamed'] + $same)->assertOk()->assertJson(['title' => 'Renamed']);
        $this->putJson("/api/items/{$item->id}", ['date' => now()->subDay()->toIso8601String()] + $same)->assertJsonValidationErrors('date');
        $this->putJson('/api/items/99999999999999999999', $same)->assertNotFound();
    }

    public function test_users_cannot_see_or_change_each_others_content(): void
    {
        [$owner, $other] = User::factory()->count(2)->create();
        $item = $owner->items()->create(['body' => '', 'url' => ''] + $this->draft);
        $post = $owner->instagramPosts()->create([
            'ig_id' => '1', 'caption' => 'Mine', 'media_type' => 'IMAGE', 'permalink' => '',
            'posted_at' => now(), 'has_image' => true, 'image' => base64_encode('jpeg'),
        ]);

        $this->actingAs($owner)->get("/instagram/{$post->id}/image")->assertOk()->assertContent('jpeg');
        $this->assertArrayNotHasKey('image', $this->getJson('/api/content')->json('posts.0'));

        $this->actingAs($other);
        $this->getJson('/api/content')->assertJson(['items' => [], 'posts' => []])
            ->assertJsonCount(0, 'items')->assertJsonCount(0, 'posts');
        $this->putJson("/api/items/{$item->id}", $this->draft)->assertNotFound();
        $this->deleteJson("/api/items/{$item->id}")->assertNotFound();
        $this->postJson('/api/items', ['ig_post_id' => $post->id] + $this->draft)->assertUnprocessable();
        $this->get("/instagram/{$post->id}/image")->assertNotFound();
        $this->assertModelExists($item);
    }

    public function test_items_from_the_first_version_can_be_imported_once(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'old');
        $old = new PDO('sqlite:'.$file);
        $old->exec("CREATE TABLE items (id INTEGER, title, type, status, date, body, url, tags, ig_post_id, created_at);
            INSERT INTO items VALUES (1, 'Old', 'blog', 'scheduled', '2027-01-05T04:30:00.000Z', 'text', '', 'x', NULL, '2026-12-22T05:30:10.123Z')");
        $user = User::factory()->create();

        $this->artisan('content:import', ['email' => $user->email, '--file' => $file])->assertSuccessful();
        $this->artisan('content:import', ['email' => $user->email, '--file' => $file])->assertSuccessful();
        $this->assertSame(1, $user->items()->count());
        $this->assertSame('2027-01-05 04:30:00', $user->items()->first()->date->toDateTimeString());
        $this->artisan('content:import', ['email' => 'nobody@example.com'])->assertFailed();
    }
}
