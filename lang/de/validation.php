<?php

/*
| Meldungen der Prüfregeln in Einfacher Sprache. Feldnamen kommen aus App\Api\Definitions; die Meldung steht direkt beim
| Feld, darum bleibt sie kurz.
*/
return [
    'after' => 'Das Datum muss nach dem Beginn liegen.',
    'after_or_equal' => 'Das Datum muss am oder nach dem Beginn liegen.',
    'array' => 'Die Angabe ist ungültig.',
    'before_or_equal' => 'Das Datum liegt zu spät.',
    'between' => [
        'numeric' => 'Bitte eine Zahl von :min bis :max eingeben.',
        'string' => 'Bitte :min bis :max Zeichen eingeben.',
        'array' => 'Bitte :min bis :max Einträge erfassen.',
    ],
    'boolean' => 'Bitte ja oder nein wählen.',
    'confirmed' => 'Die beiden Eingaben sind nicht gleich.',
    'date' => 'Bitte ein gültiges Datum eingeben.',
    'date_format' => 'Bitte ein gültiges Datum oder eine gültige Zeit eingeben.',
    'decimal' => 'Bitte eine Zahl mit höchstens :decimal Nachkommastellen eingeben.',
    'distinct' => 'Der Eintrag kommt mehrfach vor.',
    'email' => 'Bitte eine gültige E-Mail-Adresse eingeben.',
    'enum' => 'Bitte einen Wert aus der Liste wählen.',
    'exists' => 'Bitte einen Eintrag aus der Liste wählen.',
    'gte' => ['numeric' => 'Bitte mindestens :value eingeben.'],
    'in' => 'Bitte einen Wert aus der Liste wählen.',
    'integer' => 'Bitte eine ganze Zahl eingeben.',
    'json' => 'Die Angabe ist ungültig.',
    'list' => 'Die Angabe ist ungültig.',
    'lte' => ['numeric' => 'Bitte höchstens :value eingeben.'],
    'max' => [
        'numeric' => 'Bitte höchstens :max eingeben.',
        'string' => 'Bitte höchstens :max Zeichen eingeben.',
        'array' => 'Bitte höchstens :max Einträge erfassen.',
    ],
    'min' => [
        'numeric' => 'Bitte mindestens :min eingeben.',
        'string' => 'Bitte mindestens :min Zeichen eingeben.',
        'array' => 'Bitte mindestens :min Einträge erfassen.',
    ],
    'numeric' => 'Bitte eine Zahl eingeben.',
    'present' => 'Die Angabe fehlt.',
    'prohibited' => 'Diese Angabe lässt sich hier nicht ändern.',
    'regex' => 'Das Format stimmt nicht.',
    'required' => 'Bitte ausfüllen.',
    'size' => ['string' => 'Bitte genau :size Zeichen eingeben.'],
    'string' => 'Bitte einen Text eingeben.',
    'unique' => 'Diesen Wert gibt es schon.',
    'url' => 'Bitte eine gültige Adresse eingeben, z. B. https://…',
    'uuid' => 'Die Kennung ist ungültig.',
];
