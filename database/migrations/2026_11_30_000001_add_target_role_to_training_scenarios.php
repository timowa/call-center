<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('training_scenarios', function (Blueprint $table) {
            $table->string('target_role', 16)->default('cov_112')->index();
        });
    }
    public function down(): void {
        Schema::table('training_scenarios', fn (Blueprint $table) => $table->dropColumn('target_role'));
    }
};
