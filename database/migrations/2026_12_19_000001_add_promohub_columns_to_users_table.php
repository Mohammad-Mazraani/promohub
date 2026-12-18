<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Breeze already created `users`. This adds the PromoHub columns.
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['admin', 'vendor', 'client', 'delivery'])->default('client')->after('password')->index();
            $table->string('phone', 30)->nullable()->after('role');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('phone');
            $table->char('locale', 2)->default('en')->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'phone', 'status', 'locale']);
        });
    }
};
