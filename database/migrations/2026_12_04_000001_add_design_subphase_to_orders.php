<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Design stage has two sub-phases:
            //   confirmation → (customer confirms design) → print_files → (files ready) → stage moves to print
            // Null for orders not in / past the design stage.
            $table->string('design_subphase', 30)
                  ->nullable()
                  ->after('stage');
        });

        // Orders currently sitting in design start at the confirmation phase.
        DB::table('orders')
            ->where('stage', 'design')
            ->whereNull('design_subphase')
            ->update(['design_subphase' => 'confirmation']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('design_subphase');
        });
    }
};
