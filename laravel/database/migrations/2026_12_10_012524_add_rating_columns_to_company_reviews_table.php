<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_reviews', function (Blueprint $table) {
            $table->unsignedTinyInteger('work_life_balance')->nullable();
            $table->unsignedTinyInteger('pay_benefits')->nullable();
            $table->unsignedTinyInteger('job_security_advancement')->nullable();
            $table->unsignedTinyInteger('management')->nullable();
            $table->unsignedTinyInteger('culture')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('company_reviews', function (Blueprint $table) {
            $table->dropColumn([
                'work_life_balance',
                'pay_benefits',
                'job_security_advancement',
                'management',
                'culture'
            ]);
        });
    }
};