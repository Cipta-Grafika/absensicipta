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
        if (Schema::hasTable('division_saving_transactions')) {
            Schema::table('division_saving_transactions', function (Blueprint $table) {
                if (!Schema::hasColumn('division_saving_transactions', 'updated_by')) {
                    $table->foreignUlid('updated_by')->nullable()->after('rejection_note')->constrained('users')->nullOnDelete();
                }
                if (!Schema::hasColumn('division_saving_transactions', 'last_edited_at')) {
                    $table->timestamp('last_edited_at')->nullable()->after('updated_by');
                }
                if (!Schema::hasColumn('division_saving_transactions', 'last_edit_note')) {
                    $table->text('last_edit_note')->nullable()->after('last_edited_at');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('division_saving_transactions')) {
            Schema::table('division_saving_transactions', function (Blueprint $table) {
                if (Schema::hasColumn('division_saving_transactions', 'updated_by')) {
                    $table->dropForeign(['updated_by']);
                    $table->dropColumn('updated_by');
                }
                if (Schema::hasColumn('division_saving_transactions', 'last_edited_at')) {
                    $table->dropColumn('last_edited_at');
                }
                if (Schema::hasColumn('division_saving_transactions', 'last_edit_note')) {
                    $table->dropColumn('last_edit_note');
                }
            });
        }
    }
};
