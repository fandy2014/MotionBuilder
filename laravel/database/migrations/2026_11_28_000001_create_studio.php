<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            $sql = file_get_contents(database_path('sql/studio-v1.sqlite.sql'));
            DB::unprepared($sql);
            return;
        }

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password');
            $t->boolean('is_admin')->default(false);
            $t->unsignedInteger('free_used')->default(0);
            $t->unsignedInteger('bonus')->default(0);
            $t->unsignedInteger('bonus_used')->default(0);
            $t->unsignedInteger('monthly_limit')->default(0);
            $t->date('sub_until')->nullable();
            $t->string('period_key', 7)->nullable();
            $t->unsignedInteger('period_used')->default(0);
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('studio_settings', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('free_limit')->default(3);
            $t->string('buy_text', 300)->default('');
        });
        DB::table('studio_settings')->insert(['id' => 1]);
        Schema::create('videos', function (Blueprint $t) {
            $t->string('id', 64)->primary();
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('legacy_owner', 64)->nullable()->index();
            $t->string('kind');
            $t->string('status')->index();
            $t->string('root_id', 64)->index();
            $t->string('charge')->nullable();
            $t->unsignedSmallInteger('revisions_used')->default(0);
            $t->json('payload');
            $t->timestamps();
            $t->softDeletes();
            $t->index(['user_id', 'created_at']);
        });
        Schema::create('projects', function (Blueprint $t) {
            $t->string('id', 64)->primary();
            $t->foreignId('user_id')->constrained();
            $t->json('payload');
            $t->timestamps();
        });
        Schema::create('media_assets', function (Blueprint $t) {
            $t->id();
            $t->string('path');
            $t->foreignId('user_id')->nullable()->constrained();
            $t->string('legacy_owner', 64)->nullable()->index();
            $t->index(['path', 'user_id']);
        });
        Schema::create('vouchers', function (Blueprint $t) {
            $t->string('code')->primary();
            $t->unsignedInteger('videos');
            $t->unsignedInteger('max_uses');
            $t->boolean('disabled')->default(false);
            $t->string('note')->default('');
            $t->timestamp('created_at');
        });
        Schema::create('redemptions', function (Blueprint $t) {
            $t->id();
            $t->string('code');
            $t->foreign('code')->references('code')->on('vouchers')->cascadeOnDelete();
            $t->string('owner');
            $t->unique(['code', 'owner']);
        });
        Schema::create('legacy_devices', function (Blueprint $t) {
            $t->string('owner', 64)->primary();
            $t->unsignedInteger('used');
            $t->unsignedInteger('bonus');
            $t->foreignId('linked_user')->nullable()->constrained('users');
        });
        Schema::create('imports', function (Blueprint $t) {
            $t->string('name')->primary();
        });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'jobs', 'imports', 'legacy_devices', 'redemptions', 'vouchers', 'media_assets', 'projects', 'videos', 'studio_settings', 'users'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
