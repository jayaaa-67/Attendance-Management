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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'karyawan'])->default('karyawan')->after('password')->index();
            $table->string('nip', 30)->nullable()->unique()->after('role');
            $table->string('jabatan', 100)->nullable()->after('nip');
            $table->string('no_hp', 20)->nullable()->after('jabatan');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nip']);
            $table->dropColumn(['role', 'nip', 'jabatan', 'no_hp']);
            $table->dropSoftDeletes();
        });
    }
};
