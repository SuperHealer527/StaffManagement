<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->json('business_names')->nullable()->after('department');
        });

        Schema::table('events', function (Blueprint $table): void {
            $table->string('business_name')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('events')->whereNull('business_name')->update(['business_name' => '']);

        Schema::table('events', function (Blueprint $table): void {
            $table->string('business_name')->nullable(false)->change();
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropColumn('business_names');
        });
    }
};
