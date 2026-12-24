<?php

use EduKSX\Core\Database\StrictSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Organisation und lokale Konten. Personen und Konten führen später connect und ident; bis dahin hält das Modul die
| Stammdaten befristet selbst, mit platform_id (EduKSX-Architektur, MODULE-UEBERSICHT).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('name', 120);
            $t->uuid('platform_id')->nullable()->unique();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
        });
        StrictSchema::harden('organizations', [
            'organizations_name_check' => 'length("name") between 1 and 120',
        ]);

        Schema::create('users', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignUuid('organization_id')->constrained()->restrictOnDelete();
            $t->uuid('platform_id')->nullable();
            $t->string('name', 120);
            $t->string('short_name', 10)->nullable();
            $t->string('email', 254)->nullable()->unique();   // leer = Person ohne Anmeldung
            $t->string('password', 255);
            $t->string('role', 20);
            $t->text('two_factor_secret')->nullable();
            $t->text('two_factor_recovery_codes')->nullable();
            $t->timestampTz('two_factor_confirmed_at')->nullable();
            $t->integer('two_factor_last_step')->nullable();
            $t->date('last_login_on')->nullable();
            $t->timestampTz('disabled_at')->nullable();
            $t->integer('lock_version')->default(1);
            $t->uuid('created_by_id')->nullable();
            $t->uuid('updated_by_id')->nullable();
            $t->timestampsTz();
            $t->index(['organization_id', 'name']);
            $t->unique(['organization_id', 'platform_id']);
        });
        StrictSchema::harden('users', [
            'users_role_check' => '"role" in (\'reader\', \'care_lead\', \'principal\', \'school_office\', \'admin\')',
            'users_name_check' => 'length("name") between 1 and 120',
            'users_short_name_check' => 'length("short_name") <= 10',
            'users_email_check' => 'length("email") between 3 and 254',
        ]);
    }

    public function down(): void
    {
        foreach (['users', 'organizations'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
