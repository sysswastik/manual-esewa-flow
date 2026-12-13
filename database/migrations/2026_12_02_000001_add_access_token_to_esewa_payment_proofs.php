<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('esewa_payment_proofs', function (Blueprint $table) {
            // 16-char random token used in image URL instead of sequential ID
            $table->string('access_token', 16)->nullable()->unique()->after('screenshot_ext');
        });

        // Fill existing rows with a unique token
        DB::table('esewa_payment_proofs')->whereNull('access_token')->get()
            ->each(function ($row) {
                DB::table('esewa_payment_proofs')
                    ->where('id', $row->id)
                    ->update(['access_token' => Str::random(16)]);
            });

        // Now make it non-nullable
        Schema::table('esewa_payment_proofs', function (Blueprint $table) {
            $table->string('access_token', 16)->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('esewa_payment_proofs', function (Blueprint $table) {
            $table->dropColumn('access_token');
        });
    }
};
