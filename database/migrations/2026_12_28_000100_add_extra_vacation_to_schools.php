<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Mehrferien als Ressource, je Schule einschaltbar (ST-E6).
*/
return new class extends Migration
{
    public function up(): void
    {
        StrictSchema::addColumns('schools', function (Blueprint $t) {
            $t->boolean('has_extra_vacation_resource')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('schools', function (Blueprint $t) {
            $t->dropColumn('has_extra_vacation_resource');
        });
    }
};
