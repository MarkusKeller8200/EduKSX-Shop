<?php

/* Meldungen der Regeln, die der Shop benutzt; Feldnamen geben die Controller mit. */
return [
    'boolean' => '«:Attribute»: Bitte ja oder nein angeben.',
    'confirmed' => '«:Attribute»: Die beiden Eingaben stimmen nicht überein.',
    'date_format' => '«:Attribute»: Bitte ein gültiges Datum eingeben.',
    'after' => '«:Attribute»: Bitte ein Datum nach dem :date wählen.',
    'email' => '«:Attribute»: Bitte eine gültige E-Mail-Adresse eingeben.',
    'enum' => '«:Attribute»: Diesen Wert gibt es hier nicht.',
    'exists' => '«:Attribute»: Diesen Eintrag gibt es nicht.',
    'file' => '«:Attribute»: Bitte eine Datei wählen.',
    'integer' => '«:Attribute»: Bitte eine ganze Zahl eingeben.',
    'max' => [
        'file' => '«:Attribute»: Höchstens :max KB.',
        'numeric' => '«:Attribute»: Höchstens :max.',
        'string' => '«:Attribute»: Höchstens :max Zeichen.',
    ],
    'min' => [
        'numeric' => '«:Attribute»: Mindestens :min.',
        'string' => '«:Attribute»: Mindestens :min Zeichen.',
    ],
    'required' => '«:Attribute» fehlt noch.',
    'string' => '«:Attribute»: Bitte einen Text eingeben.',
    'unique' => '«:Attribute»: Diesen Eintrag gibt es schon.',
    'uploaded' => '«:Attribute»: Die Datei ist zu gross oder kam nicht vollständig an.',
    'url' => '«:Attribute»: Bitte eine vollständige Adresse mit https:// eingeben.',
    'uuid' => '«:Attribute»: Diesen Eintrag gibt es nicht.',
];
