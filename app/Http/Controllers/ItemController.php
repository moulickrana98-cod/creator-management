<?php

namespace App\Http\Controllers;

use App\Models\InstagramPost;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'items' => $user->items()->get(),
            'posts' => $user->instagramPosts()->orderByDesc('posted_at')->get(InstagramPost::LIST_COLUMNS),
            'instagram' => [
                'connected' => $user->ig_token !== null,
                'username' => $user->ig_username,
                'syncedAt' => $user->ig_synced_at,
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($request->user()->items()->create($this->validated($request)), 201);
    }

    // Items are always looked up through the signed-in user, so nobody can reach another user's content.
    public function update(Request $request, int $id): JsonResponse
    {
        $item = $request->user()->items()->findOrFail($id);
        $item->update($this->validated($request, $item));

        return response()->json($item);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $request->user()->items()->findOrFail($id)->delete();

        return response()->json(['ok' => true]);
    }

    private function validated(Request $request, ?Item $item = null): array
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(Item::TYPES)],
            'status' => ['required', Rule::in(Item::STATUSES)],
            'date' => ['nullable', 'date'],
            'body' => ['nullable', 'string', 'max:200000'],
            'url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'tags' => ['nullable', 'string', 'max:500'],
            'ig_post_id' => [
                'nullable',
                'integer',
                Rule::exists('instagram_posts', 'id')->where('user_id', $user->id),
                Rule::unique('items', 'ig_post_id')->ignore($item),
            ],
        ], [
            'title.required' => 'Add a title.',
            'url.url' => 'Links must start with http:// or https://.',
            'ig_post_id.exists' => 'That Instagram post is no longer available.',
            'ig_post_id.unique' => 'That Instagram post is already linked to another item.',
        ]);

        $data['body'] ??= '';
        $data['url'] ??= '';
        $data['tags'] = collect(explode(',', $data['tags'] ?? ''))->map(fn (string $tag) => trim($tag))->filter()->unique()->implode(', ');
        $data['date'] = isset($data['date']) ? Carbon::parse($data['date'])->utc() : null;
        $data['ig_post_id'] ??= null;

        if ($data['ig_post_id']) {
            // A linked item is live by definition, so Instagram decides its date.
            $post = $user->instagramPosts()->findOrFail($data['ig_post_id'], InstagramPost::LIST_COLUMNS);
            $data['status'] = 'published';
            $data['date'] = $post->posted_at;
            $data['url'] = $data['url'] ?: $post->permalink;
        }
        if (! $data['date'] && in_array($data['status'], ['scheduled', 'published'], true)) {
            throw ValidationException::withMessages(['date' => "Add a date for {$data['status']} content."]);
        }

        return $data;
    }
}
