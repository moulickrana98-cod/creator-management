<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('ig_token')->nullable();
            $table->timestamp('ig_token_at')->nullable();
            $table->string('ig_username')->nullable();
            $table->timestamp('ig_synced_at')->nullable();
        });

        Schema::create('instagram_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('ig_id');
            $table->text('caption');
            $table->string('media_type');
            $table->text('permalink');
            $table->timestamp('posted_at');
            $table->unsignedInteger('likes')->nullable();
            $table->unsignedInteger('comments')->nullable();
            $table->boolean('has_image')->default(false);
            $table->timestamps();
            $table->unique(['user_id', 'ig_id']);
        });

        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ig_post_id')->nullable()->unique()->constrained('instagram_posts')->nullOnDelete();
            $table->string('title');
            $table->string('type');
            $table->string('status');
            $table->timestamp('date')->nullable();
            $table->longText('body');
            $table->text('url');
            $table->text('tags');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
        Schema::dropIfExists('instagram_posts');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['ig_token', 'ig_token_at', 'ig_username', 'ig_synced_at']);
        });
    }
};
