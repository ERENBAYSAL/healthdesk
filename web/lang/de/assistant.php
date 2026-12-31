<?php

return [
    'dynamic' => [
        'last_payment_date' => 'Ihre letzte Zahlung war am :date.',
        'last_payment_date_none' => 'Sie haben noch keine Zahlungshistorie.',
        'appointment_history' => 'Ihre letzten Termine:
:list',
        'appointment_history_none' => 'Sie haben noch keine Termine.',
        'last_prescription' => 'Ihr letztes Rezept (:date): :items',
        'last_prescription_none' => 'Sie haben keine Rezepte.',
        'last_lab_result' => 'Ihr letztes Laborergebnis: :test — :result (:date)',
        'last_lab_result_none' => 'Sie haben keine Laborergebnisse.',
        'total_paid' => 'Sie haben bisher insgesamt :amount ₺ bezahlt.',
        'my_doctors' => 'Ärzte, bei denen Sie Termine hatten: :list',
        'my_doctors_none' => 'Sie hatten noch keine Termine bei einem Arzt.',
        'week_appointments' => 'Sie haben diese Woche :count Termine.',
        'total_patients' => 'Sie haben insgesamt :count verschiedene Patienten behandelt.',
        'completion_rate' => ':rate% Ihrer Termine wurden abgeschlossen.',
        'monthly_revenue' => 'Gesamtumsatz diesen Monat: :amount ₺.',
        'top_doctor' => 'Meistgebuchter Arzt: Dr. :name (:count Termine).',
        'top_doctor_none' => 'Es liegen noch nicht genügend Termindaten vor.',
        'new_patients_week' => 'Diese Woche haben sich :count neue Patienten registriert.',
        'next_appointment' => 'Ihr nächster Termin ist am :date um :time bei Dr. :doctor.',
        'next_appointment_none' => 'Sie haben keine bevorstehenden Termine.',
        'appointment_count' => 'Sie haben insgesamt :count Termine.',
        'pending_invoice' => 'Sie haben :count unbezahlte Rechnungen. Zum Bezahlen nutzen Sie im Reiter "Meine vergangenen Besuche" die Schaltfläche "Bezahlen" neben dem jeweiligen Besuch.',
        'pending_invoice_none' => 'Sie haben keine unbezahlten Rechnungen.',
        'today_appointments' => 'Sie haben heute :count Termine.',
        'next_appointment_doctor' => 'Ihr nächster Termin ist am :date um :time mit Patient :patient.',
        'system_overview' => 'Das System hat aktuell :patients Patienten, :doctors Ärzte und :pending ausstehende Termine.',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'wann habe ich zuletzt bezahlt',
            1 => 'mein letztes zahlungsdatum',
        ],
        'appointment_history' => [
            0 => 'terminverlauf',
            1 => 'vergangene termine',
            2 => 'frühere termine',
        ],
        'last_prescription' => [
            0 => 'letztes rezept',
            1 => 'aktuellstes rezept',
        ],
        'last_lab_result' => [
            0 => 'letztes laborergebnis',
            1 => 'aktuellstes testergebnis',
        ],
        'total_paid' => [
            0 => 'wie viel habe ich bezahlt',
            1 => 'gesamtzahlung',
        ],
        'my_doctors' => [
            0 => 'bei welchen ärzten war ich',
            1 => 'meine ärzte',
        ],
        'week_appointments' => [
            0 => 'termine diese woche',
            1 => 'wöchentliche termine',
        ],
        'total_patients' => [
            0 => 'wie viele patienten habe ich behandelt',
            1 => 'gesamte patientenzahl',
        ],
        'completion_rate' => [
            0 => 'meine abschlussrate',
            1 => 'terminabschlussquote',
        ],
        'monthly_revenue' => [
            0 => 'umsatz diesen monat',
            1 => 'monatlicher umsatz',
        ],
        'top_doctor' => [
            0 => 'beliebtester arzt',
            1 => 'meistgebuchter arzt',
        ],
        'new_patients_week' => [
            0 => 'neue patienten diese woche',
            1 => 'neuanmeldungen diese woche',
        ],
        'next_appointment' => [
            0 => 'nächster termin',
            1 => 'wann ist mein termin',
            2 => 'bevorstehender termin',
        ],
        'appointment_count' => [
            0 => 'wie viele termine',
            1 => 'terminanzahl',
            2 => 'termine insgesamt',
        ],
        'pending_invoice' => [
            0 => 'unbezahlte rechnung',
            1 => 'schulde ich',
            2 => 'offene rechnung',
        ],
        'today_appointments' => [
            0 => 'termine heute',
            1 => 'wie viele patienten heute',
            2 => 'heutiger plan',
        ],
        'next_appointment_doctor' => [
            0 => 'nächster patient',
            1 => 'wer ist als nächstes',
            2 => 'nächster termin',
        ],
        'system_overview' => [
            0 => 'wie viele patienten',
            1 => 'systemübersicht',
            2 => 'wie viele ärzte',
        ],
    ],
    'title' => 'HealthDesk Assistent',
    'placeholder' => 'Frage eingeben...',
    'greeting' => 'Hallo! Ich kann Fragen zu Terminen, Rezepten, Laborergebnissen, Arztterminplänen, Admin-Aufgaben und mehr beantworten.',
    'fallback' => 'Dazu habe ich leider keine direkte Antwort. Fragen Sie z. B. nach Terminen, Rezepten, Laborergebnissen, Passwort, Rechnungen, Gesundheitsprofil, Spracheinstellungen, Arztterminplan oder Admin-Aufgaben.',
    'send' => 'Senden',
    'typing' => 'Tippt...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'termin buchen',
                1 => 'termin vereinbaren',
                2 => 'neuer termin',
            ],
            'answer' => 'So buchen Sie einen Termin:
1. Klicken Sie im linken Menü auf "Termin buchen".
2. Wählen Sie zuerst eine Fachrichtung.
3. Wählen Sie einen der Ärzte dieser Fachrichtung.
4. Wählen Sie einen Tag und dann eine Uhrzeit. Mit "Zurück" kommen Sie jederzeit einen Schritt zurück.
5. Bestätigen Sie mit der Schaltfläche "Termin buchen".
Ihr Termin wird bei der Buchung automatisch bestätigt und erscheint in Ihrem Dashboard als "Bestätigt".',
        ],
        1 => [
            'keywords' => [
                0 => 'termin stornieren',
                1 => 'termin absagen',
            ],
            'answer' => 'So stornieren Sie einen Termin:
1. Gehen Sie zu Ihrem Dashboard.
2. Suchen Sie die Karte des betreffenden Termins.
3. Klicken Sie dort auf „Stornieren".
Die Stornierung wird sofort wirksam, der Arzt wird benachrichtigt. Abgeschlossene Termine können nicht storniert werden.',
        ],
        2 => [
            'keywords' => [
                0 => 'terminstatus',
                1 => 'was bedeutet ausstehend',
                2 => 'was bedeutet bestätigt',
            ],
            'answer' => 'Die Terminstatus bedeuten Folgendes:
• Bestätigt: Ihr Termin wurde angelegt und steht fest; kommen Sie einfach zur vereinbarten Zeit in die Klinik.
• Abgeschlossen: Die Untersuchung hat stattgefunden; es können ein Rezept, eine Rechnung oder ein Laborergebnis hinzugefügt worden sein.
• Storniert: Der Termin wurde storniert und ist nicht mehr gültig.
• Nicht Erschienen: Der Patient ist nicht erschienen; dann können 7 Tage lang keine neuen Termine gebucht werden.
• Ausstehend: Nur bei älteren Einträgen zu sehen; bedeutet, dass der Termin auf Bestätigung wartete.',
        ],
        3 => [
            'keywords' => [
                0 => 'rezept',
                1 => 'medikament',
            ],
            'answer' => 'Sie können Rezepte auf zwei Wegen einsehen:
1. Über die entsprechende Terminkarte im Dashboard.
2. Oder über „Medizinische Unterlagen" in der Seitenleiste für eine vollständige Liste.
Jedes Rezept zeigt Medikamentenname, Dosierung und Anwendungshinweise.',
        ],
        4 => [
            'keywords' => [
                0 => 'laborergebnis',
                1 => 'testergebnis',
            ],
            'answer' => 'So sehen Sie Ihre Laborergebnisse:
1. Gehen Sie zu „Medizinische Unterlagen" in der Seitenleiste.
2. Prüfen Sie den Bereich „Meine Laborergebnisse", sortiert nach Datum.
Ergebnisse erscheinen automatisch, sobald Ihr Arzt sie hinzufügt; teils mit herunterladbarem PDF-Bericht.',
        ],
        5 => [
            'keywords' => [
                0 => 'passwort vergessen',
                1 => 'passwort zurücksetzen',
            ],
            'answer' => 'So setzen Sie Ihr Passwort zurück:
1. Klicken Sie auf der Anmeldeseite auf „Passwort vergessen".
2. Geben Sie Ihre registrierte E-Mail-Adresse ein.
3. Klicken Sie auf den Link in der E-Mail und legen Sie ein neues Passwort fest.
Falls keine E-Mail ankommt, prüfen Sie den Spam-Ordner.',
        ],
        6 => [
            'keywords' => [
                0 => 'profil',
                1 => 'daten aktualisieren',
            ],
            'answer' => 'So aktualisieren Sie Ihr allgemeines Profil (Name, Telefon, Adresse):
1. Klicken Sie oben rechts auf Ihr Profilsymbol.
2. Wählen Sie „Profil" im Menü.
3. Aktualisieren Sie es und speichern Sie.
Für Gesundheitsdaten nutzen Sie den separaten Bereich „Gesundheitsprofil".',
        ],
        7 => [
            'keywords' => [
                0 => 'gesundheitsprofil',
                1 => 'blutgruppe',
                2 => 'allergie',
                3 => 'chronische erkrankung',
            ],
            'answer' => 'Im Gesundheitsprofil können Sie Blutgruppe, Größe/Gewicht, chronische Erkrankungen/Allergien, aktuelle Medikamente, frühere Operationen, Familienanamnese, Versicherungsdaten und einen Notfallkontakt angeben. Gehen Sie zu „Gesundheitsprofil" in der Seitenleiste, füllen Sie das Formular aus und speichern Sie. Das hilft Ihren Ärzten bei der Einschätzung.',
        ],
        8 => [
            'keywords' => [
                0 => 'rechnung',
                1 => 'zahlung',
            ],
            'answer' => 'Sobald Ihr Termin abgeschlossen ist, wird Ihre Rechnung automatisch anhand der Untersuchungsgebühr des Arztes erstellt. Rechnungen und Zahlungsstatus finden Sie hier:
• Im Reiter "Meine vergangenen Besuche" zeigt jeder Besuch entweder die Kennzeichnung "Bezahlt" oder die Schaltfläche "Bezahlen".
• Im Reiter "Krankenakte" listet der Bereich "Meine Rechnungen" alle Ihre Rechnungen auf.
Wenn Sie auf "Bezahlen" klicken, öffnet sich der Zahlungsbildschirm. Dort sehen Sie den Gesamtbetrag, den von der SGK übernommenen Anteil (falls Sie dort versichert sind) und Ihren zu zahlenden Betrag und können online mit Ihrer Karte bezahlen. Nach Zahlungseingang werden Sie per E-Mail benachrichtigt.',
        ],
        9 => [
            'keywords' => [
                0 => 'welcher arzt',
                1 => 'welche fachrichtung',
                2 => 'meine beschwerde',
                3 => 'schnellbewertung',
            ],
            'answer' => 'Wenn Sie nicht sicher sind, welche Fachrichtung Sie aufsuchen sollten, können Sie "Schnellbewertung" nutzen:
1. Öffnen Sie im linken Menü den Reiter "Schnellbewertung".
2. Wählen Sie Ihre Beschwerdekategorie: Brustschmerz / Druck, Bauchschmerzen, Kopfschmerzen / neurologische Symptome, Rücken- / Kreuzschmerzen, Allgemeine / unklare Beschwerden, Kindergesundheit (0-18 Jahre), Augenbeschwerden, Hautbeschwerden, HNO-Beschwerden.
3. Beantworten Sie die Ja/Nein-Fragen zu dieser Kategorie.
4. Geben Sie an, wie lange die Beschwerde besteht und wie stark sie ist.
5. Sehen Sie die empfohlene Fachrichtung, die Dringlichkeitsstufe, Hinweise "Was Sie jetzt tun sollten" und die Ärzte dieser Fachrichtung.
Wenn Sie bestimmte ernste Anzeichen bejahen (zum Beispiel Brustschmerzen mit Ausstrahlung in den Arm oder plötzlichen Sehverlust), wird das Ergebnis unabhängig von Ihren anderen Antworten als dringend angezeigt. Das Ergebnis wird gespeichert und kann von Ärzten gesehen werden, mit denen Sie einen gemeinsamen Termin haben. Dies ist keine medizinische Diagnose, sondern nur eine Orientierung.',
        ],
        10 => [
            'keywords' => [
                0 => 'sprache ändern',
                1 => 'spracheinstellungen',
            ],
            'answer' => 'Um die App-Sprache zu ändern, klicken Sie oben rechts auf den Sprachwähler und wählen Sie Türkisch, Englisch, Deutsch, Französisch, Russisch, Arabisch, Spanisch, Italienisch, Chinesisch oder Japanisch. Ihre Wahl wird automatisch gespeichert und auf die gesamte App angewendet.',
        ],
        11 => [
            'keywords' => [
                0 => 'unsere ärzte',
                1 => 'ärzteliste',
                2 => 'arzt finden',
                3 => 'arzt suchen',
            ],
            'answer' => 'Die vollständige Ärzteliste finden Sie unter „Unsere Ärzte" in der Seitenleiste. Dort sehen Sie das Fachgebiet jedes Arztes und können direkt zur Buchung wechseln.',
        ],
        12 => [
            'keywords' => [
                0 => 'medizinische unterlagen',
                1 => 'meine akte',
                2 => 'krankengeschichte',
            ],
            'answer' => 'Der Bereich „Medizinische Unterlagen" hat drei Abschnitte: Meine Rezepte, Meine Laborergebnisse und Meine Rechnungen — Ihre gesamte Krankengeschichte an einem Ort. Bei neuen Einträgen erscheint ein Benachrichtigungssymbol neben dem Reiter.',
        ],
        13 => [
            'keywords' => [
                0 => 'benachrichtigung',
                1 => 'badge',
                2 => 'was bedeutet die zahl',
            ],
            'answer' => 'Die orangene Zahl neben „Medizinische Unterlagen" zeigt, wie viele neue Rezepte, Laborergebnisse oder Rechnungen Sie noch nicht angesehen haben. Sie aktualisiert sich, sobald Sie den Bereich öffnen.',
        ],
        14 => [
            'keywords' => [
                0 => 'kalender',
                1 => 'verfügbarkeit hinzufügen',
                2 => 'arbeitszeiten',
                3 => 'arztterminplan',
            ],
            'answer' => 'Ärzte legen ihre Arbeitszeiten nicht selbst fest; die Zeiten werden von der Klinik fest vorgegeben, Sie müssen also keine Verfügbarkeit eintragen. So sehen Sie Ihre Termine:
1. Öffnen Sie im linken Menü "Wochenkalender".
2. Wechseln Sie mit den Schaltflächen "Vorherige Woche" und "Nächste Woche" oben zwischen den Wochen.
3. Klicken Sie auf einen Termin, um die Patientenakte zu öffnen.
Die heutigen Termine sehen Sie oben auf der Seite im Bereich "Heutige Agenda".',
        ],
        15 => [
            'keywords' => [
                0 => 'patientengeschichte',
                1 => 'patientendetails',
                2 => 'mit ki zusammenfassen',
            ],
            'answer' => 'Als Arzt klicken Sie auf den Namen eines Patienten in Ihrer Terminliste, um die detaillierte Historie zu sehen. Die Seite zeigt Terminverlauf und Laborergebnisse. Klicken Sie in der Karte oben auf der Seite auf „Mit KI zusammenfassen“, um eine automatische Zusammenfassung der Terminanzahl, verschriebenen Medikamente und letzten Laborergebnisse zu erhalten.',
        ],
        16 => [
            'keywords' => [
                0 => 'rezept ausstellen',
                1 => 'rezept erstellen',
            ],
            'answer' => 'Um einem Patienten ein Rezept auszustellen, öffnen Sie die Detailseite des betreffenden Termins und nutzen Sie „Rezept ausstellen". Geben Sie Medikamentenname, Dosierung und Anwendungshinweise ein und speichern Sie.',
        ],
        17 => [
            'keywords' => [
                0 => 'laborergebnis hinzufügen',
                1 => 'testergebnis eingeben',
            ],
            'answer' => 'Um ein Laborergebnis für einen Patienten hinzuzufügen, gehen Sie zur Detailseite des betreffenden Termins und wählen Sie „Laborergebnis". Geben Sie Testname, Ergebnis und Datum ein. Das System erstellt automatisch einen PDF-Bericht und macht ihn für den Patienten sichtbar.',
        ],
        18 => [
            'keywords' => [
                0 => 'patient hinzufügen',
                1 => 'neuer patient',
            ],
            'answer' => 'Um im Admin-Bereich einen neuen Patienten anzulegen, gehen Sie zu „Patienten" in der Seitenleiste und klicken Sie auf „+ Patient hinzufügen". Geben Sie Name, E-Mail, Ausweisnummer, Geburtsdatum, Telefon und ein temporäres Passwort ein.',
        ],
        19 => [
            'keywords' => [
                0 => 'arzt hinzufügen',
                1 => 'neuer arzt',
            ],
            'answer' => 'Um im Admin-Bereich einen neuen Arzt anzulegen, gehen Sie zu „Ärzte" in der Seitenleiste und klicken Sie auf „+ Arzt hinzufügen". Geben Sie Name, E-Mail, Fachgebiet und ein temporäres Passwort ein.',
        ],
        20 => [
            'keywords' => [
                0 => 'rechnung als bezahlt markieren',
                1 => 'admin rechnung',
            ],
            'answer' => 'Gehen Sie im Admin-Bereich zu „Termine", suchen Sie die Rechnungsspalte des betreffenden Termins und klicken Sie auf „Als bezahlt markieren". Dies aktualisiert den Rechnungsstatus und wird dem Patienten angezeigt.',
        ],
        21 => [
            'keywords' => [
                0 => 'abmelden',
                1 => 'logout',
                2 => 'ausloggen',
            ],
            'answer' => 'Um sich abzumelden, klicken Sie oben rechts auf Ihr Profilmenü und wählen Sie „Abmelden" aus der Liste.',
        ],
        22 => [
            'keywords' => [
                0 => 'was ist healthdesk',
                1 => 'über diese seite',
                2 => 'wofür ist das',
            ],
            'answer' => 'HealthDesk ist eine Krankenhausverwaltungsplattform, auf der Patienten Termine buchen und Rezepte/Laborergebnisse einsehen können, Ärzte die Patientenversorgung verwalten und Admins Patienten-/Arztdaten sowie Termine verwalten können.',
        ],
        23 => [
            'keywords' => [
                0 => 'hallo',
                1 => 'guten morgen',
                2 => 'guten abend',
                3 => 'guten tag',
            ],
            'answer' => 'Hallo! Wie kann ich Ihnen helfen? Sie können Fragen zu Terminen, Rezepten, Laborergebnissen, Ihrem Gesundheitsprofil und mehr stellen.',
        ],
        24 => [
            'keywords' => [
                0 => 'wie geht es dir',
                1 => 'wie geht es',
                2 => 'alles gut',
            ],
            'answer' => 'Mir geht es gut, danke! Ich bin bereit, Ihre Fragen zu beantworten. Wie kann ich helfen?',
        ],
        25 => [
            'keywords' => [
                0 => 'danke',
                1 => 'vielen dank',
                2 => 'danke schön',
            ],
            'answer' => 'Gern geschehen! Sagen Sie Bescheid, wenn Sie weitere Fragen haben.',
        ],
        26 => [
            'keywords' => [
                0 => 'auf wiedersehen',
                1 => 'tschüss',
                2 => 'bis bald',
            ],
            'answer' => 'Bis bald! Einen schönen Tag noch.',
        ],
        27 => [
            'keywords' => [
                0 => 'wer bist du',
                1 => 'bist du ein roboter',
                2 => 'bist du ki',
                3 => 'bist du ein mensch',
            ],
            'answer' => 'Ich bin der digitale Assistent von HealthDesk — kein echter Mensch, aber ich versuche, Ihre Fragen zu Terminen, Gesundheitsakten und dem System bestmöglich zu beantworten.',
        ],
        28 => [
            'keywords' => [
                0 => 'konto löschen',
                1 => 'mitgliedschaft kündigen',
            ],
            'answer' => 'Patienten können ihr Konto im Bereich zum Löschen des Kontos auf der Profilseite selbst löschen. Bei einem bevorstehenden Termin müssen Sie diesen eventuell zuerst stornieren. Arzt- und Mitarbeiterkonten werden von einem Administrator geschlossen.',
        ],
        29 => [
            'keywords' => [
                0 => 'e-mail ändern',
                1 => 'e-mail aktualisieren',
            ],
            'answer' => 'Sie können Ihre E-Mail-Adresse über das Profilmenü oben rechts aktualisieren — gehen Sie zu "Profil", bearbeiten Sie Ihre Daten und speichern Sie.',
        ],
        30 => [
            'keywords' => [
                0 => 'sind meine daten sicher',
                1 => 'datensicherheit',
                2 => 'datenschutz',
            ],
            'answer' => 'Ihre Daten sind geschützt und nur für autorisiertes Personal zugänglich, das Sie behandelt. Weitere Details finden Sie auf der Datenschutzseite am Ende der Startseite.',
        ],
        31 => [
            'keywords' => [
                0 => 'notfall',
                1 => 'krankenwagen',
                2 => 'herzinfarkt',
                3 => 'kann nicht atmen',
                4 => 'bewusstlos',
                5 => 'vergiftung',
                6 => 'starke blutung',
            ],
            'answer' => 'Das klingt nach einem Notfall. Bitte rufen Sie sofort den Notruf (112) an oder gehen Sie zur nächsten Notaufnahme. Dieser Assistent kann bei Notfällen nicht helfen, nur bei Fragen zur App.',
        ],
        32 => [
            'keywords' => [
                0 => 'ich habe angst',
                1 => 'ich bin besorgt',
                2 => 'ich bin ängstlich',
                3 => 'ich bin nervös',
                4 => 'ich bin gestresst',
            ],
            'answer' => 'Es ist völlig normal, sich so zu fühlen — gesundheitliche Sorgen betreffen jeden. Ein offenes Gespräch mit Ihrem Arzt kann helfen, Ihre Bedenken zu lindern. Notieren Sie sich am besten Ihre Fragen vor dem Termin.',
        ],
        33 => [
            'keywords' => [
                0 => 'du hast mir nicht geholfen',
                1 => 'das ist schrecklich',
                2 => 'du bist nutzlos',
                3 => 'du verstehst mich nicht',
            ],
            'answer' => 'Es tut mir leid, dass ich Ihnen nicht die gewünschte Antwort geben konnte. Könnten Sie Ihre Frage anders formulieren? Falls ich weiterhin nicht helfen kann, wenden Sie sich bitte direkt an das HealthDesk-Supportteam.',
        ],
        34 => [
            'keywords' => [
                0 => 'du bist großartig',
                1 => 'du warst sehr hilfreich',
                2 => 'du bist super',
                3 => 'du bist toll',
            ],
            'answer' => 'Vielen Dank, das freut mich sehr! Sagen Sie Bescheid, wenn ich noch bei etwas helfen kann.',
        ],
        35 => [
            'keywords' => [
                0 => 'ist es kostenpflichtig',
                1 => 'wie viel kostet es',
                2 => 'muss ich bezahlen',
                3 => 'ist die nutzung kostenlos',
            ],
            'answer' => 'Die Nutzung der HealthDesk-Plattform (Termine buchen, Unterlagen einsehen) ist kostenlos. Behandlungskosten werden von Ihrem Arzt festgelegt und erscheinen nach dem Termin als Rechnung.',
        ],
        36 => [
            'keywords' => [
                0 => 'ich möchte mit einem menschen sprechen',
                1 => 'mit einer echten person sprechen',
                2 => 'kundendienst',
                3 => 'support-team',
            ],
            'answer' => 'Ich kann Sie über diesen Chat derzeit nicht mit einem Live-Support-Mitarbeiter verbinden, aber wenn Sie Ihre Frage hier eingeben, helfe ich Ihnen gerne weiter.',
        ],
        37 => [
            'keywords' => [
                0 => 'zwei termine am selben tag',
                1 => 'kann ich mehr als einen termin buchen',
                2 => 'mehrere termine am selben tag',
            ],
            'answer' => 'Ja, Sie können am selben Tag Termine bei verschiedenen Ärzten buchen. Bei demselben Arzt können Sie jedoch nicht zwei Termine im selben Zeitfenster buchen.',
        ],
        38 => [
            'keywords' => [
                0 => 'ich habe meinen ausweis vergessen',
                1 => 'ich habe keine unterlagen mitgebracht',
                2 => 'brauche ich einen ausweis für den termin',
            ],
            'answer' => 'Es wird empfohlen, Ihren Ausweis zum Termin mitzubringen, aber da Ihre Ausweisnummer bereits hinterlegt ist, können Sie meist auch ohne behandelt werden — die endgültige Entscheidung liegt bei der Klinik.',
        ],
        39 => [
            'keywords' => [
                0 => 'termin verschieben',
                1 => 'datum ändern',
                2 => 'termin verlegen',
                3 => 'auf eine andere zeit legen',
            ],
            'answer' => 'Es gibt derzeit keine direkte \'Verschieben\'-Funktion, aber Sie können Ihren aktuellen Termin stornieren und einen neuen Termin buchen. Das dauert nur wenige Sekunden.',
        ],
        40 => [
            'keywords' => [
                0 => 'rezept herunterladen',
                1 => 'pdf herunterladen',
                2 => 'dokument herunterladen',
                3 => 'rechnung herunterladen',
            ],
            'answer' => 'Sie können Ihre Rezepte, Rechnungen und Laborergebnisse als PDF herunterladen. Gehen Sie zu "Krankenakte", finden Sie den Eintrag und klicken Sie auf das Download-Symbol.',
        ],
        41 => [
            'keywords' => [
                0 => 'termin für familie buchen',
                1 => 'termin für mein kind',
                2 => 'termin für elternteil buchen',
            ],
            'answer' => 'Da jedes Konto einer Person gehört, können Sie keine Termine für Familienmitglieder über dasselbe Konto buchen. Sie benötigen ein eigenes Konto.',
        ],
        42 => [
            'keywords' => [
                0 => 'arzt kam nicht',
                1 => 'arzt hat abgesagt',
                2 => 'was wenn der arzt absagt',
            ],
            'answer' => 'Wenn Ihr Arzt den Termin absagt, wechselt er automatisch zu "Storniert" und Sie werden benachrichtigt. Sie können dann einen neuen Termin über die Ärzteliste buchen.',
        ],
        43 => [
            'keywords' => [
                0 => 'erzähl mir einen witz',
                1 => 'sag etwas lustiges',
            ],
            'answer' => 'Warum spielen Ärzte nie Karten? Weil sie ständig ihre Patienten kontrollieren müssen! 😄 So, jetzt aber ernsthaft — wie kann ich Ihnen helfen?',
        ],
        44 => [
            'keywords' => [
                0 => 'wie ist das wetter',
                1 => 'regnet es heute',
            ],
            'answer' => 'Über das Wetter weiß ich leider nichts, ich kümmere mich nur um Ihre Gesundheitstermine! Aber nehmen Sie sicherheitshalber einen Regenschirm mit.',
        ],
        45 => [
            'keywords' => [
                0 => 'terminerinnerung',
                1 => 'erinnere mich',
                2 => 'damit ich es nicht vergesse',
            ],
            'answer' => 'Sie erhalten automatisch eine Benachrichtigung an Ihre registrierte E-Mail, sobald ein Termin erstellt wird oder sich sein Status ändert. Alle Termine sehen Sie außerdem jederzeit im Dashboard.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'versicherung',
                2 => 'sozialversicherung',
                3 => 'wie viel übernimmt die sgk',
                4 => 'versichert',
            ],
            'answer' => 'Wenn Sie bei der SGK versichert sind, wird der von der SGK übernommene Anteil automatisch berechnet, sobald Ihr Arzt eine Rechnung ausstellt. Auf dem Zahlungsbildschirm sehen Sie den Gesamtbetrag, die SGK-Übernahme und Ihren zu zahlenden Betrag getrennt.
Ihr SGK-Status wird auf der Seite "Gesundheitsprofil" mit dem Hinweis "SGK-versichert" bzw. "Nicht SGK-versichert" angezeigt. Nur ein Administrator kann ihn ändern; wenden Sie sich dazu an die Klinik.
Sind Sie nicht bei der SGK versichert, wird Ihnen der gesamte Betrag in Rechnung gestellt.',
        ],
    ],
];
