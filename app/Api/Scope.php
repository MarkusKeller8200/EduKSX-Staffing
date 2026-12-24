<?php

namespace App\Api;

/** Woran eine Ressource hängt; danach richtet sich, welche Zeilen eine Person sieht (App\Support\SchoolAccess). */
enum Scope
{
    /** Stammdaten der Schulgemeinde */
    case Organization;
    /** Planung einer Schule für ein Schuljahr (staffing_plan_id) */
    case Plan;
    /** Person in einer Planung (staff_member_id) */
    case Member;
    /** Person unabhängig vom Schuljahr (user_id): Gespräche und Dossier */
    case Person;
}
