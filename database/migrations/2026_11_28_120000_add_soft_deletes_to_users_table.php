<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Слушатель может удалить свой аккаунт, но история обучения, попытки тестов и
 * выданные сертификаты должны остаться в учебном центре. Поэтому удаление
 * «мягкое»: аккаунт помечается deleted_at, войти в него больше нельзя,
 * а все связанные записи сохраняются.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
