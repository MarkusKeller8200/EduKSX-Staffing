<?php

/*
| Rechte und Rollen (KONZEPT-ROLLEN RO1–RO3, KONZEPT-STAFFING §6). Geprüft wird immer das Recht (Gate), nie die Rolle.
| - reader    = Mitarbeitende: eigene Umfrage, eigenes Pensum, freigegebene Gespräche
| - care_lead = Leitung Tagesstrukturen: nur Angebote der zugewiesenen Schulen
| - principal = Schulleitung: Planung, Freigabe, Gespräche und Dossier der zugewiesenen Schulen
| - editor    = Vorgaben pflegen; Baustein der beiden nächsten Rollen, keinem Konto direkt zugewiesen
| - school_office = Schulverwaltung: dazu Anstellung, Budgetsperre, Ausfälle; Dossier nur zur Anstellung
| - admin     = Vorgaben, Konten und Betrieb; kein Dossier, keine Anstellung
| Welche Schulen jemand sieht, steht in school_assignments. Matrix: docs/ROLLEN-RECHTE.md (php artisan eduksx:rollen-rechte).
*/
return [
    'abilities' => [
        'own.read' => ['scope_action' => 'read', 'label' => 'Eigenes Pensum, eigene Umfrage und freigegebene Gespräche lesen'],
        'own.write' => ['scope_action' => 'write', 'label' => 'Eigene Pensenumfrage ausfüllen und einreichen'],
        'planning.read_school' => ['scope_action' => 'read', 'label' => 'Stellenplan, Klassen, Einsätze, Personen, Ressourcen und Freigaben lesen und exportieren'],
        'planning.write' => ['scope_action' => 'write', 'label' => 'Klassen, Einsätze, Personen, Berufsauftrag und Ressourcen planen'],
        'schools.read_all' => ['scope_action' => 'read', 'label' => 'Alle Schulen der Schulgemeinde sehen'],
        'releases.write' => ['scope_action' => 'write', 'label' => 'Pensen freigeben und Freigaben zurückziehen'],
        'releases.employ' => ['scope_action' => 'write', 'label' => 'Freigegebene Pensen anstellen, Änderungen quittieren und Budget sperren'],
        'parameters.write' => ['scope_action' => 'write', 'label' => 'Vorgaben, Lektionentafeln, Schuljahre und Stellenplan pflegen'],
        'surveys.manage' => ['scope_action' => 'write', 'label' => 'Pensenumfrage durchführen und in die Planung übernehmen'],
        'absences.read' => ['scope_action' => 'read', 'label' => 'Ausfälle und Stellvertretungen lesen', 'sensitive' => true],
        'absences.write' => ['scope_action' => 'write', 'label' => 'Ausfälle, Stellvertretungen und Rapporte erfassen'],
        'changes.write' => ['scope_action' => 'write', 'label' => 'Mutationen im Schuljahr erfassen und entscheiden'],
        'dossier.read' => ['scope_action' => 'read', 'label' => 'Gespräche und Personaldossier der eigenen Schule lesen', 'sensitive' => true],
        'dossier.write' => ['scope_action' => 'write', 'label' => 'Gespräche und Personaldossier der eigenen Schule führen', 'class' => 'privileged'],
        'dossier.employment' => ['scope_action' => 'write', 'label' => 'Dossiereinträge zur Anstellung führen und Freigegebenes lesen', 'sensitive' => true],
        'care.read_school' => ['scope_action' => 'read', 'label' => 'Tagesstrukturen lesen'],
        'care.write' => ['scope_action' => 'write', 'label' => 'Angebote der Tagesstrukturen pflegen und freigeben'],
        'accounts.manage' => ['scope_action' => 'admin', 'label' => 'Konten anlegen, sperren, Rollen und Schulen zuweisen'],
        'system.read' => ['scope_action' => 'admin', 'label' => 'Betriebsstand lesen'],
        'system.write' => ['scope_action' => 'admin', 'label' => 'Angaben der Betreiberin pflegen'],
    ],
    'roles' => [
        'reader' => ['own.read', 'own.write'],
        'care_lead' => ['reader', 'care.read_school', 'care.write'],
        'principal' => ['reader', 'planning.read_school', 'planning.write', 'releases.write', 'surveys.manage', 'absences.read', 'absences.write', 'changes.write', 'dossier.read', 'dossier.write', 'care.read_school'],
        'editor' => ['reader', 'planning.read_school', 'schools.read_all', 'parameters.write', 'care.read_school'],
        'school_office' => ['editor', 'releases.employ', 'absences.read', 'absences.write', 'changes.write', 'dossier.employment'],
        'admin' => ['editor', 'accounts.manage', 'system.read', 'system.write'],
    ],
];
