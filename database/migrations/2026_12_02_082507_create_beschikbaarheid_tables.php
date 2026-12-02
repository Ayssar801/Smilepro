<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('Beschikbaarheidsdag', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedInteger('MedewerkerId');
            $table->date('Datum');
            $table->dateTime('DatumAangemaakt')->useCurrent();
            $table->dateTime('DatumGewijzigd')->nullable();
            $table->foreign('MedewerkerId')->references('Id')->on('Medewerker');
            $table->unique(['MedewerkerId', 'Datum']);
        });

        Schema::create('Beschikbaarheid', function (Blueprint $table) {
            $table->increments('Id');
            $table->unsignedInteger('BeschikbaarheidsdagId');
            $table->time('Tijd');
            $table->dateTime('DatumAangemaakt')->useCurrent();
            $table->dateTime('DatumGewijzigd')->nullable();
            $table->foreign('BeschikbaarheidsdagId')->references('Id')->on('Beschikbaarheidsdag')->cascadeOnDelete();
            $table->unique(['BeschikbaarheidsdagId', 'Tijd']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('Beschikbaarheid');
        Schema::dropIfExists('Beschikbaarheidsdag');
    }
};
