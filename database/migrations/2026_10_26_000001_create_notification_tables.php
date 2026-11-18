<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('dedupe_key', 120)->unique();
            $t->string('recipient_type', 20);
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->string('audience', 80)->nullable();
            $t->string('event_type', 80);
            $t->boolean('in_app')->default(true);
            $t->string('title', 255);
            $t->text('body');
            $t->jsonb('data')->nullable();
            $t->timestampTz('read_at')->nullable();
            $t->timestamps();

            $t->index(['recipient_type', 'recipient_id', 'read_at']);
            $t->index(['recipient_type', 'audience', 'id']);
            $t->index('event_type');
            $t->index('created_at');
        });

        Schema::create('notification_reads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $t->unsignedBigInteger('staff_id');
            $t->timestampTz('read_at');
            $t->unique(['notification_id', 'staff_id']);
        });

        Schema::create('notification_deliveries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('notification_id')->constrained('notifications')->cascadeOnDelete();
            $t->string('channel', 20);
            $t->string('address', 190)->nullable();
            $t->string('subject', 255)->nullable();
            $t->text('body');
            $t->string('status', 20)->default('pending')->index();
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->text('last_error')->nullable();
            $t->string('provider_message_id', 190)->nullable();
            $t->timestampTz('sent_at')->nullable();
            $t->timestamps();

            $t->index(['channel', 'status']);
        });

        Schema::create('notification_templates', function (Blueprint $t) {
            $t->id();
            $t->string('key', 100);
            $t->string('channel', 20);
            $t->string('locale', 10)->default('en');
            $t->string('subject', 255)->nullable();
            $t->text('body');
            $t->boolean('is_active')->default(true);
            $t->timestamps();

            $t->unique(['key', 'channel', 'locale']);
        });

        Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('customer_id');
            $t->string('channel', 20);
            $t->string('category', 20)->default('transactional');
            $t->boolean('enabled')->default(true);
            $t->timestamps();

            $t->unique(['customer_id', 'channel', 'category']);
        });

        Schema::create('suppressions', function (Blueprint $t) {
            $t->id();
            $t->string('channel', 20);
            $t->string('address', 190);
            $t->string('reason', 100)->nullable();
            $t->timestamps();

            $t->unique(['channel', 'address']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppressions');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('notification_templates');
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('notification_reads');
        Schema::dropIfExists('notifications');
    }
};
