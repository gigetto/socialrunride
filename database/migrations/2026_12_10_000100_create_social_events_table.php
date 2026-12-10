<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Short random code used in shareable URLs (/e/{code}).
            $table->string('code', 16)->unique();
            $table->string('type', 10); // run | ride
            $table->string('title', 120);
            $table->text('description')->nullable();
            // Stored in UTC; shown in the organiser's timezone.
            $table->dateTime('starts_at')->index();
            $table->string('timezone', 64)->default('UTC');
            $table->string('meeting_point', 200);
            $table->decimal('meeting_lat', 10, 7);
            $table->decimal('meeting_lng', 10, 7);
            $table->decimal('distance_km', 6, 2)->nullable();
            $table->string('pace', 60)->nullable();
            $table->string('visibility', 10)->default('public'); // public | private
            $table->unsignedInteger('max_attendees')->nullable();
            $table->string('gpx_path')->nullable();
            $table->string('gpx_original_name')->nullable();
            // Simplified route as [[lat, lng], ...] for drawing on the map.
            $table->json('route')->nullable();
            $table->timestamps();

            $table->index(['visibility', 'starts_at']);
            $table->index(['meeting_lat', 'meeting_lng']);
        });

        Schema::create('rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('social_event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['social_event_id', 'user_id']);
        });

        Schema::create('follows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('follower_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('followee_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['follower_id', 'followee_id']);
            $table->index('followee_id');
        });

        Schema::create('login_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();

            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('login_tokens');
        Schema::dropIfExists('follows');
        Schema::dropIfExists('rsvps');
        Schema::dropIfExists('social_events');
    }
};
