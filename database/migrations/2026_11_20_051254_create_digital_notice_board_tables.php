<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Notice Categories table
        Schema::create('notice_categories', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name');
            $table->string('icon', 60)->default('bi-info-circle');
            $table->string('color', 30)->default('#0e2238');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // 2. Notices table
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('notice_categories')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug')->index();
            $table->text('summary')->nullable();
            $table->longText('content');
            $table->enum('priority', ['normal', 'importante', 'urjente', 'kritiku'])->default('normal')->index();
            $table->enum('status', ['publikadu', 'rascunhu', 'hein_aprovasaun', 'arkivadu'])->default('publikadu')->index();
            $table->string('author_name');
            $table->string('author_position')->nullable();
            $table->string('author_department')->nullable();
            $table->string('featured_image')->nullable();
            $table->dateTime('published_at')->nullable()->index();
            $table->date('valid_from')->nullable()->index();
            $table->date('valid_until')->nullable()->index();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('approved_at')->nullable();
            $table->text('approval_notes')->nullable();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        // 3. Notice Attachments table
        Schema::create('notice_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->string('file_name');
            $table->string('file_path');
            $table->string('file_type', 20); // pdf, docx, xlsx, pptx, zip, etc.
            $table->unsignedBigInteger('file_size')->default(0); // in bytes
            $table->timestamps();
        });

        // 4. Notice Reads (Read tracking for users)
        Schema::create('notice_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('notices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('read_at')->useCurrent();

            $table->unique(['notice_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notice_reads');
        Schema::dropIfExists('notice_attachments');
        Schema::dropIfExists('notices');
        Schema::dropIfExists('notice_categories');
    }
};
