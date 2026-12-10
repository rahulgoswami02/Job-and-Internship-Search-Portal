<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('company_logo_path')->nullable();
            $table->string('ceo_name', 160)->nullable();
            $table->unsignedTinyInteger('ceo_approval_rating')->nullable();
            $table->unsignedSmallInteger('founded_year')->nullable();
            $table->string('company_size', 120)->nullable();
            $table->string('annual_revenue', 120)->nullable();
            $table->string('industry', 160)->nullable();
        });

        Schema::table('portal_jobs', function (Blueprint $table) {
            $table->string('business_unit', 160)->nullable();
            $table->string('job_role', 160)->nullable();
            $table->string('external_apply_url')->nullable();
        });

        Schema::table('company_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_life_balance')->nullable();
            $table->unsignedTinyInteger('pay_benefits')->nullable();
            $table->unsignedTinyInteger('job_security_advancement')->nullable();
            $table->unsignedTinyInteger('management')->nullable();
            $table->unsignedTinyInteger('culture')->nullable();
        });

        Schema::create('company_review_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_review_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('vote');
            $table->timestamps();
            $table->unique(['company_review_id', 'user_id']);
        });

        Schema::create('company_questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('asker_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 160);
            $table->text('body');
            $table->timestamps();
            $table->index(['company_id', 'created_at']);
        });

        Schema::create('company_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_question_id')->constrained()->cascadeOnDelete();
            $table->foreignId('answerer_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_answers');
        Schema::dropIfExists('company_questions');
        Schema::dropIfExists('company_review_votes');

        Schema::table('company_reviews', function (Blueprint $table) {
            $table->dropColumn([
                'work_life_balance',
                'pay_benefits',
                'job_security_advancement',
                'management',
                'culture',
            ]);
        });

        Schema::table('portal_jobs', function (Blueprint $table) {
            $table->dropColumn(['business_unit', 'job_role', 'external_apply_url']);
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn([
                'company_logo_path',
                'ceo_name',
                'ceo_approval_rating',
                'founded_year',
                'company_size',
                'annual_revenue',
                'industry',
            ]);
        });
    }
};
