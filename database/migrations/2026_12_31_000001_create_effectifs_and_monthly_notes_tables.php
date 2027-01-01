<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Cultes et Effectifs separes (comme dans Mon Eglise) : le culte garde le
 * message, l'effectif garde les chiffres (adultes, enfants, baptises).
 * Les anciennes presences saisies sur un culte restent comptees (voir
 * App\Support\Presences). monthly_report_notes garde les textes saisis a la
 * main sur les rapports du mois (rapport simplifie, engagements a payer).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('effectifs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ministry_id');
            $table->uuid('org_unit_id');
            $table->date('service_date');
            $table->string('label')->nullable();
            $table->unsignedInteger('adults')->default(0);
            $table->unsignedInteger('children')->default(0);
            $table->unsignedInteger('baptized')->default(0);
            $table->timestamps();

            $table->foreign('ministry_id')->references('id')->on('ministries')->cascadeOnDelete();
            $table->foreign('org_unit_id')->references('id')->on('org_units')->cascadeOnDelete();
            $table->index(['org_unit_id', 'service_date']);
        });

        Schema::create('monthly_report_notes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ministry_id');
            $table->uuid('org_unit_id');
            $table->date('period');
            $table->unsignedSmallInteger('revival_week')->nullable();
            $table->decimal('sent_amount', 15, 2)->nullable();
            $table->text('remarks')->nullable();
            $table->text('pastor_problems')->nullable();
            $table->json('commitments')->nullable();
            $table->timestamps();

            $table->foreign('ministry_id')->references('id')->on('ministries')->cascadeOnDelete();
            $table->foreign('org_unit_id')->references('id')->on('org_units')->cascadeOnDelete();
            $table->unique(['org_unit_id', 'period']);
        });

        foreach (['effectifs', 'monthly_report_notes'] as $name) {
            DB::statement("ALTER TABLE {$name} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$name} FORCE ROW LEVEL SECURITY");
            DB::statement(<<<SQL
                CREATE POLICY {$name}_tenant_isolation ON {$name}
                USING (ministry_id = NULLIF(current_setting('app.current_ministry_id', true), '')::uuid)
                WITH CHECK (ministry_id = NULLIF(current_setting('app.current_ministry_id', true), '')::uuid)
            SQL);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('monthly_report_notes');
        Schema::dropIfExists('effectifs');
    }
};
