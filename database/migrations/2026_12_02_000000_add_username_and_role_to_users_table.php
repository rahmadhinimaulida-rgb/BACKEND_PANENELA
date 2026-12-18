<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'username')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username', 50)->nullable()->after('name');
            });
        }

        if (! Schema::hasColumn('users', 'role')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('role')->default('pembeli')->after('password');
            });
        }

        $hasUniqueUsername = collect(Schema::getIndexes('users'))->contains(
            fn (array $index): bool => $index['unique'] && $index['columns'] === ['username'],
        );
        if (! $hasUniqueUsername) {
            Schema::table('users', function (Blueprint $table) {
                $table->unique('username');
            });
        }
    }

    public function down(): void
    {
        // Keep authentication columns intact because they may predate this migration.
    }
};
