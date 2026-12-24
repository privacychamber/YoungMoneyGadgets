<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (!Schema::hasColumn('products', 'highlights_json')) {
                $table->json('highlights_json')->nullable()->after('description');
            }
            if (!Schema::hasColumn('products', 'faqs_json')) {
                $table->json('faqs_json')->nullable()->after('warranty_terms');
            }
            if (!Schema::hasColumn('products', 'video_url')) {
                $table->string('video_url', 255)->nullable()->after('faqs_json');
            }
            if (!Schema::hasColumn('products', 'video_poster')) {
                $table->string('video_poster', 255)->nullable()->after('video_url');
            }
        });

        Schema::table('collections', function (Blueprint $table) {
            if (!Schema::hasColumn('collections', 'rule_json')) {
                $table->json('rule_json')->nullable()->after('type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['highlights_json', 'faqs_json', 'video_url', 'video_poster']);
        });
        Schema::table('collections', function (Blueprint $table) {
            $table->dropColumn(['rule_json']);
        });
    }
};
