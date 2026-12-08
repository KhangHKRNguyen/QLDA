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
    Schema::table('verification_profiles', function (Blueprint $table) {
        $table->unsignedBigInteger('replaces_verification_profile_id')->nullable()->after('supplement_deadline');
        $table->foreign('replaces_verification_profile_id')
            ->references('verification_profile_id')->on('verification_profiles')
            ->nullOnDelete();
    });
}

public function down(): void
{
    Schema::table('verification_profiles', function (Blueprint $table) {
        $table->dropForeign(['replaces_verification_profile_id']);
        $table->dropColumn('replaces_verification_profile_id');
    });
}
};
