<?php

namespace App\Http\Controllers;

use App\Services\Instagram;
use App\Services\InstagramException;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class InstagramController extends Controller
{
    public function __construct(private Instagram $instagram) {}

    public function connect(Request $request): JsonResponse
    {
        $data = $request->validate(
            ['token' => ['bail', 'required', 'string', 'max:2000', 'regex:/^[!-~]+$/']],
            [
                'token.required' => 'Paste your Instagram token.',
                'token.regex' => 'That is not an Instagram token. Copy it again without spaces.',
            ],
        );

        return $this->attempt($request, function () use ($request, $data) {
            $this->instagram->connect($request->user(), $data['token']);

            return ['ok' => true];
        });
    }

    public function sync(Request $request): JsonResponse
    {
        set_time_limit(300);

        return $this->attempt($request, fn () => ['count' => $this->instagram->sync($request->user())]);
    }

    public function disconnect(Request $request): JsonResponse
    {
        return $this->attempt($request, function () use ($request) {
            $this->instagram->disconnect($request->user());

            return ['ok' => true];
        });
    }

    public function image(Request $request, int $id): Response
    {
        $post = $request->user()->instagramPosts()->findOrFail($id);
        abort_unless($post->has_image, 404);

        return response(base64_decode($post->image), 200, [
            'Content-Type' => 'image/jpeg',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function attempt(Request $request, Closure $work): JsonResponse
    {
        $lock = Cache::lock('instagram:'.$request->user()->id, 300);
        if (! $lock->get()) {
            return response()->json(['message' => 'Instagram is already syncing. Try again shortly.'], 409);
        }
        try {
            return response()->json($work());
        } catch (InstagramException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        } finally {
            $lock->release();
        }
    }
}
