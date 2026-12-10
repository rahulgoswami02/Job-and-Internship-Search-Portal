<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 12)->default('student')->index();
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('full_name', 120)->nullable();
            $table->string('headline', 160)->nullable();
            $table->string('phone', 20)->nullable();
            $table->string('location', 120)->nullable();
            $table->text('summary')->nullable();
            $table->text('skills')->nullable();
            $table->string('education', 180)->nullable();
            $table->text('experience')->nullable();
            $table->text('projects')->nullable();
            $table->string('company_name', 160)->nullable();
            $table->string('website')->nullable();
            $table->string('resume_path')->nullable();
            $table->timestamps();
        });

        Schema::create('portal_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 160);
            $table->string('job_type', 12)->default('Job');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->string('skills_required', 250)->nullable();
            $table->string('location', 120);
            $table->string('salary', 80)->nullable();
            $table->date('last_date')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_demo')->default(false);
            $table->timestamps();
            $table->index(['is_active', 'job_type']);
            $table->index(['is_active', 'is_demo']);
        });

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_id')->constrained('portal_jobs')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->text('cover_letter')->nullable();
            $table->string('status', 12)->default('Pending');
            $table->timestamps();
            $table->unique(['job_id', 'student_id']);
            $table->index(['student_id', 'created_at']);
        });

        foreach (['saved_jobs', 'hidden_jobs'] as $tableName) {
            Schema::create($tableName, function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('job_id')->constrained('portal_jobs')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['user_id', 'job_id']);
            });
        }

        Schema::create('company_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('title', 120);
            $table->text('body');
            $table->timestamps();
            $table->unique(['company_id', 'reviewer_id']);
        });

        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('company_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('job_id')->constrained('portal_jobs')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['student_id', 'company_id', 'job_id']);
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->string('body', 4000);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('application_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('text', 240);
            $table->boolean('is_read')->default(false);
            $table->timestamps();
            $table->index(['recipient_id', 'is_read']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_notifications');
        Schema::dropIfExists('messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('company_reviews');
        Schema::dropIfExists('hidden_jobs');
        Schema::dropIfExists('saved_jobs');
        Schema::dropIfExists('applications');
        Schema::dropIfExists('portal_jobs');
        Schema::dropIfExists('profiles');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
