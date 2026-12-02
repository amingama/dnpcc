<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Audit Logs (BAB XI)
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('username')->nullable();
            $table->string('role')->nullable();
            $table->string('activity'); // Login, Logout, Kria Konflitu, Hadia Konflitu, Hamos, etc.
            $table->string('target_entity')->nullable(); // ConflictCase, User, MasterData, etc.
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('details')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        // 2. Notifications (BAB XII)
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('role_id')->nullable()->constrained('roles')->nullOnDelete();
            $table->string('title');
            $table->text('message');
            $table->string('url')->nullable();
            $table->string('type')->default('info'); // info, success, warning, danger
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        // 3. Application Settings (BAB XIII)
        Schema::create('application_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->longText('value')->nullable();
            $table->string('group')->default('general'); // general, identity, maps, kobo, security
            $table->string('label');
            $table->string('type')->default('text'); // text, textarea, boolean, number, file, json
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // 4. KoboToolbox Sync Logs (BAB V.3)
        Schema::create('kobo_sync_logs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('sync_started_at');
            $table->timestamp('sync_ended_at')->nullable();
            $table->string('status'); // 'Susesu', 'Falha', 'Prosesa hela'
            $table->integer('total_fetched')->default(0);
            $table->integer('new_records')->default(0);
            $table->integer('updated_records')->default(0);
            $table->text('error_details')->nullable();
            $table->foreignId('synced_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kobo_sync_logs');
        Schema::dropIfExists('application_settings');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('audit_logs');
    }
};
