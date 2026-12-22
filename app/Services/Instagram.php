<?php

namespace App\Services;

use App\Models\InstagramPost;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Throwable;

class Instagram
{
    private const VERSION = 'v26.0';

    private const FIELDS = 'id,caption,media_type,media_url,thumbnail_url,permalink,timestamp,like_count,comments_count';

    private const MAX_PAGES = 100;

    public function connect(User $user, string $token): void
    {
        $profile = $this->profile($token);

        $user->forceFill([
            'ig_token' => $token,
            'ig_token_at' => now(),
            'ig_username' => $profile['username'],
            'ig_synced_at' => null,
        ])->save();
    }

    public function disconnect(User $user): void
    {
        $user->instagramPosts()->delete();
        $user->forceFill([
            'ig_token' => null,
            'ig_token_at' => null,
            'ig_username' => null,
            'ig_synced_at' => null,
        ])->save();
    }

    public function sync(User $user): int
    {
        if (! $user->ig_token) {
            throw new InstagramException('Connect Instagram first.');
        }

        $token = $this->currentToken($user);
        $profile = $this->profile($token);
        [$media, $complete] = $this->media($profile['user_id'], $token);

        $withImage = $user->instagramPosts()->where('has_image', true)->pluck('id', 'ig_id');
        $rows = [];
        foreach ($media as $post) {
            if (! ctype_digit((string) $post['id'])) {
                continue;
            }
            $image = $post['media_type'] === 'VIDEO' ? ($post['thumbnail_url'] ?? null) : ($post['media_url'] ?? null);
            $rows[(string) $post['id']] = [
                'caption' => $post['caption'] ?? '',
                'media_type' => $post['media_type'],
                'permalink' => $post['permalink'] ?? '',
                'posted_at' => Carbon::parse($post['timestamp'])->utc(),
                'likes' => $post['like_count'] ?? null,
                'comments' => $post['comments_count'] ?? null,
            ];
            // Instagram image links expire, so a copy is kept. One download per post is enough.
            if (! isset($withImage[(string) $post['id']])) {
                $copy = $image ? $this->downloadImage($image) : null;
                $rows[(string) $post['id']] += ['image' => $copy, 'has_image' => $copy !== null];
            }
        }

        DB::transaction(function () use ($user, $profile, $rows, $complete) {
            foreach ($rows as $igId => $row) {
                $user->instagramPosts()->updateOrCreate(['ig_id' => (string) $igId], $row);
            }
            if ($complete) {
                // Posts removed from Instagram disappear here too. The user's own items are kept.
                $gone = $user->instagramPosts()->get(['id', 'ig_id'])->reject(fn (InstagramPost $post) => isset($rows[$post->ig_id]));
                InstagramPost::destroy($gone->modelKeys());
            }
            $user->forceFill(['ig_username' => $profile['username'], 'ig_synced_at' => now()])->save();
        });

        return count($rows);
    }

    // Long-lived tokens last 60 days and can be renewed once they are 24 hours old.
    private function currentToken(User $user): string
    {
        if ($user->ig_token_at->gt(now()->subWeek())) {
            return $user->ig_token;
        }
        try {
            $data = $this->call('/refresh_access_token', [
                'grant_type' => 'ig_refresh_token',
                'access_token' => $user->ig_token,
            ]);
            $user->forceFill(['ig_token' => $data['access_token'], 'ig_token_at' => now()])->save();
        } catch (InstagramException) {
            // The old token may still work. If it does not, the next call reports why.
        }

        return $user->ig_token;
    }

    private function profile(string $token): array
    {
        return $this->call('/'.self::VERSION.'/me', ['fields' => 'user_id,username', 'access_token' => $token]);
    }

    /** @return array{0: array, 1: bool} the posts, and whether every page was read */
    private function media(string $igUserId, string $token): array
    {
        $posts = [];
        $after = null;
        for ($page = 0; $page < self::MAX_PAGES; $page++) {
            $data = $this->call('/'.self::VERSION."/{$igUserId}/media", array_filter([
                'fields' => self::FIELDS,
                'limit' => 50,
                'access_token' => $token,
                'after' => $after,
            ]));
            array_push($posts, ...$data['data']);
            $after = isset($data['paging']['next']) ? ($data['paging']['cursors']['after'] ?? null) : null;
            if (! $after) {
                return [$posts, true];
            }
        }

        return [$posts, false];
    }

    // Request URLs contain the token, so the original exception is never logged or shown.
    private function call(string $path, array $query): array
    {
        try {
            $response = Http::timeout(20)->get(config('services.instagram.url').$path, $query);
        } catch (Throwable) {
            throw new InstagramException('Could not reach Instagram. Check your connection and try again.');
        }

        $data = $response->json() ?? [];
        if (($data['error']['code'] ?? null) === 190) {
            throw new InstagramException('Instagram rejected the token. It may be wrong or expired. Generate a new one and connect again.');
        }
        if ($response->failed() || isset($data['error'])) {
            throw new InstagramException('Instagram error: '.($data['error']['message'] ?? "HTTP {$response->status()}"));
        }

        return $data;
    }

    private function downloadImage(string $url): ?string
    {
        try {
            $response = Http::timeout(20)->get($url);
        } catch (Throwable) {
            return null;
        }

        return $response->successful() && str_starts_with($response->header('Content-Type'), 'image/')
            ? base64_encode($response->body())
            : null;
    }
}
