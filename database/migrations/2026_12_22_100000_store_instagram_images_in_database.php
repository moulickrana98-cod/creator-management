<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    // Some hosts, such as Vercel, do not keep files, so covers move from disk into the database.
    public function up(): void
    {
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->longText('image')->nullable();
        });

        foreach (DB::table('instagram_posts')->where('has_image', true)->get(['id', 'user_id', 'ig_id']) as $post) {
            $path = "instagram/{$post->user_id}/{$post->ig_id}.jpg";
            $found = Storage::exists($path);
            DB::table('instagram_posts')->where('id', $post->id)->update([
                'image' => $found ? base64_encode(Storage::get($path)) : null,
                'has_image' => $found,
            ]);
            // Only files that were copied are removed. Tests run this migration next to real files.
            if ($found) {
                Storage::delete($path);
            }
        }
    }

    public function down(): void
    {
        foreach (DB::table('instagram_posts')->whereNotNull('image')->get(['user_id', 'ig_id', 'image']) as $post) {
            Storage::put("instagram/{$post->user_id}/{$post->ig_id}.jpg", base64_decode($post->image));
        }
        Schema::table('instagram_posts', function (Blueprint $table) {
            $table->dropColumn('image');
        });
    }
};
