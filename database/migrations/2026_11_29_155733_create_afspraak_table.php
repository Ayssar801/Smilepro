<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Afspraak', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedInteger('PatientId');
            $table->unsignedInteger('MedewerkerId');
            $table->date('Datum');
            $table->time('Tijd');
            $table->string('Behandeling', 100);
            $table->dateTime('DatumAangemaakt')->useCurrent();
            $table->dateTime('DatumGewijzigd')->nullable();
            $table->foreign('PatientId')->references('Id')->on('Patient');
            $table->foreign('MedewerkerId')->references('Id')->on('Medewerker');
            $table->index(['MedewerkerId', 'Datum', 'Tijd']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Afspraak');
    }
};
