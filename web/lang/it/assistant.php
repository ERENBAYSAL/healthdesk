<?php

return [
    'dynamic' => [
        'last_payment_date' => 'Il tuo ultimo pagamento è stato il :date.',
        'last_payment_date_none' => 'Non hai ancora pagamenti registrati.',
        'appointment_history' => 'I tuoi appuntamenti recenti:
:list',
        'appointment_history_none' => 'Non hai ancora appuntamenti.',
        'last_prescription' => 'La tua ultima ricetta (:date): :items',
        'last_prescription_none' => 'Non hai ricette.',
        'last_lab_result' => 'Il tuo ultimo risultato di laboratorio: :test — :result (:date)',
        'last_lab_result_none' => 'Non hai risultati di laboratorio.',
        'total_paid' => 'Finora hai pagato un totale di :amount ₺.',
        'my_doctors' => 'Medici con cui hai avuto appuntamenti: :list',
        'my_doctors_none' => 'Non hai ancora avuto appuntamenti con nessun medico.',
        'week_appointments' => 'Hai :count appuntamenti questa settimana.',
        'total_patients' => 'Hai visitato in totale :count pazienti diversi.',
        'completion_rate' => 'Il :rate% dei tuoi appuntamenti è stato completato.',
        'monthly_revenue' => 'Ricavi totali di questo mese: :amount ₺.',
        'top_doctor' => 'Medico più prenotato: Dr. :name (:count appuntamenti).',
        'top_doctor_none' => 'Non ci sono ancora abbastanza dati sugli appuntamenti.',
        'new_patients_week' => 'Questa settimana si sono registrati :count nuovi pazienti.',
        'next_appointment' => 'Il tuo prossimo appuntamento è il :date alle :time con Dr. :doctor.',
        'next_appointment_none' => 'Non hai appuntamenti in programma.',
        'appointment_count' => 'Hai un totale di :count appuntamenti.',
        'pending_invoice' => 'Hai :count fatture non pagate. Per pagare, usa il pulsante "Paga" accanto alla visita corrispondente nella scheda "Le mie visite passate".',
        'pending_invoice_none' => 'Non hai fatture non pagate.',
        'today_appointments' => 'Oggi hai :count appuntamenti.',
        'next_appointment_doctor' => 'Il tuo prossimo appuntamento è il :date alle :time con il paziente :patient.',
        'system_overview' => 'Al momento il sistema conta :patients pazienti, :doctors medici e :pending appuntamenti in sospeso.',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'when did i last pay',
            1 => 'my last payment date',
            2 => 'when did i pay',
        ],
        'appointment_history' => [
            0 => 'appointment history',
            1 => 'past appointments',
            2 => 'previous appointments',
        ],
        'last_prescription' => [
            0 => 'last prescription',
            1 => 'most recent prescription',
            2 => 'latest prescription',
        ],
        'last_lab_result' => [
            0 => 'last lab result',
            1 => 'most recent lab result',
            2 => 'latest test result',
        ],
        'total_paid' => [
            0 => 'how much have i paid',
            1 => 'total paid',
            2 => 'total payments',
        ],
        'my_doctors' => [
            0 => 'which doctors have i seen',
            1 => 'my doctors',
        ],
        'week_appointments' => [
            0 => 'appointments this week',
            1 => 'weekly appointment count',
        ],
        'total_patients' => [
            0 => 'how many patients have i seen',
            1 => 'total patient count',
        ],
        'completion_rate' => [
            0 => 'my completion rate',
            1 => 'appointment completion percentage',
        ],
        'monthly_revenue' => [
            0 => 'revenue this month',
            1 => 'monthly revenue',
            2 => 'earnings this month',
        ],
        'top_doctor' => [
            0 => 'most popular doctor',
            1 => 'most booked doctor',
        ],
        'new_patients_week' => [
            0 => 'new patients this week',
            1 => 'new registrations this week',
        ],
        'next_appointment' => [
            0 => 'next appointment',
            1 => 'when is my appointment',
            2 => 'upcoming appointment',
        ],
        'appointment_count' => [
            0 => 'how many appointments',
            1 => 'appointment count',
            2 => 'total appointments',
        ],
        'pending_invoice' => [
            0 => 'unpaid invoice',
            1 => 'do i owe',
            2 => 'outstanding bill',
        ],
        'today_appointments' => [
            0 => 'appointments today',
            1 => 'how many patients today',
            2 => 'today\'s schedule',
        ],
        'next_appointment_doctor' => [
            0 => 'next patient',
            1 => 'who is next',
            2 => 'next appointment',
        ],
        'system_overview' => [
            0 => 'how many patients',
            1 => 'system overview',
            2 => 'how many doctors',
        ],
    ],
    'title' => 'Assistente HealthDesk',
    'placeholder' => 'Scrivi una domanda...',
    'greeting' => 'Ciao! Posso rispondere a domande su appuntamenti, ricette, risultati di laboratorio, agende dei medici, attività di amministrazione e altro.',
    'fallback' => 'Non ho trovato una risposta diretta. Prova a chiedere di appuntamenti, ricette, risultati di laboratorio, password, fatture, profilo sanitario, impostazioni della lingua, agenda del medico o attività di amministrazione.',
    'send' => 'Send',
    'typing' => 'Typing...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'book appointment',
                1 => 'how to book',
                2 => 'make an appointment',
                3 => 'new appointment',
                4 => 'prenotare una visita',
                5 => 'prenotare un appuntamento',
                6 => 'come prenotare',
                7 => 'nuovo appuntamento',
            ],
            'answer' => 'Per prenotare un appuntamento, segui questi passaggi:
1. Clicca su "Prenota Appuntamento" nel menu a sinistra.
2. Scegli prima un reparto (specialità).
3. Scegli uno dei medici di quel reparto.
4. Seleziona un giorno e poi un orario. In ogni passaggio puoi tornare indietro con "Indietro".
5. Conferma con il pulsante "Prenota Appuntamento".
Il tuo appuntamento viene confermato automaticamente al momento della prenotazione e compare nella dashboard come "Confermato".',
        ],
        1 => [
            'keywords' => [
                0 => 'cancel appointment',
                1 => 'cancel',
                2 => 'annullare appuntamento',
                3 => 'annullare il mio appuntamento',
                4 => 'disdire appuntamento',
            ],
            'answer' => 'Per annullare un appuntamento:
1. Vai alla dashboard.
2. Trova la scheda dell\'appuntamento che vuoi annullare.
3. Clicca su «Annulla appuntamento» su quella scheda.
L\'annullamento è immediato e il tuo medico viene avvisato. Gli appuntamenti completati non possono essere annullati.',
        ],
        2 => [
            'keywords' => [
                0 => 'appointment status',
                1 => 'what does pending mean',
                2 => 'what does confirmed mean',
                3 => 'status meaning',
                4 => 'stato dell\'appuntamento',
                5 => 'stato del mio appuntamento',
                6 => 'cosa significa in attesa',
                7 => 'cosa significa confermato',
            ],
            'answer' => 'Gli stati degli appuntamenti significano:
• Confermato: Il tuo appuntamento è stato creato ed è definitivo; basta presentarsi in clinica all\'orario stabilito.
• Completato: La visita è avvenuta; potrebbero essere stati aggiunti una ricetta, una fattura o un risultato di laboratorio.
• Annullato: L\'appuntamento è stato annullato e non è più valido.
• Non Presentato: Il paziente non si è presentato; in tal caso non è possibile prenotare nuovi appuntamenti per 7 giorni.
• In Attesa: Compare solo nei record meno recenti; indica che l\'appuntamento era in attesa di approvazione.',
        ],
        3 => [
            'keywords' => [
                0 => 'prescription',
                1 => 'medication',
                2 => 'my medicine',
                3 => 'ricetta',
                4 => 'la mia ricetta',
                5 => 'le mie medicine',
                6 => 'i miei farmaci',
            ],
            'answer' => 'Puoi vedere le ricette in due modi:
1. Clicca sulla scheda dell\'appuntamento corrispondente nella dashboard.
2. Oppure vai a «Cartella Clinica» nel menu laterale per l\'elenco completo delle tue ricette.
Ogni ricetta mostra il nome del farmaco, il dosaggio e le istruzioni per l\'uso.',
        ],
        4 => [
            'keywords' => [
                0 => 'lab result',
                1 => 'test result',
                2 => 'laboratory',
                3 => 'risultati di laboratorio',
                4 => 'risultato analisi',
                5 => 'esami del sangue',
                6 => 'le mie analisi',
            ],
            'answer' => 'Per vedere i tuoi risultati di laboratorio:
1. Vai a «Cartella Clinica» nel menu laterale.
2. Consulta la sezione «I Miei Risultati di Laboratorio», ordinata per data.
I risultati compaiono automaticamente quando il medico li aggiunge; alcuni includono anche un referto PDF scaricabile.',
        ],
        5 => [
            'keywords' => [
                0 => 'forgot password',
                1 => 'reset password',
                2 => 'password dimenticata',
                3 => 'ho dimenticato la password',
                4 => 'reimpostare password',
            ],
            'answer' => 'Per reimpostare la password:
1. Clicca su «Password dimenticata?» nella pagina di accesso.
2. Inserisci l\'e-mail con cui ti sei registrato.
3. Clicca sul link ricevuto via e-mail e imposta una nuova password.
Se non vedi l\'e-mail, controlla la cartella spam.',
        ],
        6 => [
            'keywords' => [
                0 => 'profile',
                1 => 'update my info',
                2 => 'edit profile',
                3 => 'il mio profilo',
                4 => 'modificare profilo',
                5 => 'aggiornare i miei dati',
            ],
            'answer' => 'Per aggiornare il profilo generale (nome, telefono, indirizzo):
1. Clicca sull\'icona del profilo in alto a destra.
2. Seleziona «Profilo» dal menu.
3. Aggiorna i dati e salva.
Per i dati sanitari usa invece la scheda «Profilo Sanitario».',
        ],
        7 => [
            'keywords' => [
                0 => 'health profile',
                1 => 'blood type',
                2 => 'allergy',
                3 => 'chronic condition',
                4 => 'profilo sanitario',
                5 => 'gruppo sanguigno',
                6 => 'allergie',
                7 => 'malattia cronica',
            ],
            'answer' => 'Nel profilo sanitario puoi inserire gruppo sanguigno, altezza e peso, malattie croniche e allergie, farmaci in uso, interventi passati, storia familiare e un contatto di emergenza. Vai a «Profilo Sanitario» nel menu laterale, compila il modulo e salva. Questo aiuta i medici a valutarti con più precisione.',
        ],
        8 => [
            'keywords' => [
                0 => 'invoice',
                1 => 'payment',
                2 => 'bill',
                3 => 'fattura',
                4 => 'pagamento',
                5 => 'pagare',
                6 => 'quanto devo',
            ],
            'answer' => 'Quando la visita è completata, la fattura viene creata automaticamente in base alla tariffa di visita del medico. Puoi seguire fatture e stato dei pagamenti qui:
• Nella scheda "Le mie visite passate", ogni visita mostra l\'etichetta "Pagata" oppure il pulsante "Paga".
• Nella scheda "Cartella Clinica", la sezione "Le Mie Fatture" elenca tutte le tue fatture.
Quando clicchi su "Paga" si apre la schermata di pagamento. Lì vedi l\'importo totale, la quota coperta dalla SGK se sei assicurato e l\'importo che paghi tu, e puoi pagare online con la carta. Riceverai una e-mail quando il pagamento viene registrato.',
        ],
        9 => [
            'keywords' => [
                0 => 'which doctor',
                1 => 'which specialty',
                2 => 'my complaint',
                3 => 'what should i do',
                4 => 'quick assessment',
                5 => 'valutazione rapida',
                6 => 'quale medico',
                7 => 'quale reparto',
                8 => 'i miei sintomi',
            ],
            'answer' => 'Se non sai quale specialità consultare, puoi usare "Valutazione Rapida":
1. Vai alla scheda "Valutazione Rapida" nel menu a sinistra.
2. Scegli la categoria del tuo disturbo: Dolore / Pressione al Petto, Dolore Addominale, Mal di Testa / Sintomi Neurologici, Dolore Lombare / alla Schiena, Disturbi Generali / Non Chiari, Salute del Bambino (0-18 anni), Disturbi agli occhi, Disturbi della pelle, Disturbi di orecchie, naso e gola.
3. Rispondi alle domande sì/no di quella categoria.
4. Indica da quanto tempo hai il disturbo e quanto è intenso.
5. Vedi la specialità consigliata, il livello di urgenza, i consigli "Cosa fare ora" e i medici di quella specialità.
Se rispondi sì a certi segnali gravi (ad esempio dolore al petto che si irradia al braccio o perdita improvvisa della vista), il risultato viene mostrato come urgente indipendentemente dalle altre risposte. Il risultato viene salvato e può essere visto dai medici con cui hai un appuntamento in comune. Non è una diagnosi medica, solo un orientamento.',
        ],
        10 => [
            'keywords' => [
                0 => 'change language',
                1 => 'switch language',
                2 => 'language settings',
                3 => 'cambiare lingua',
                4 => 'cambiare la lingua',
                5 => 'lingua del sito',
            ],
            'answer' => 'Per cambiare la lingua dell\'app, clicca sul selettore della lingua in alto a destra e scegli tra turco, inglese, tedesco, francese, russo, arabo, spagnolo, italiano, cinese o giapponese. La scelta viene salvata automaticamente e vale per tutta l\'app.',
        ],
        11 => [
            'keywords' => [
                0 => 'our doctors',
                1 => 'doctor list',
                2 => 'find a doctor',
                3 => 'search doctor',
                4 => 'elenco dei medici',
                5 => 'cercare un medico',
                6 => 'i nostri medici',
                7 => 'trovare un medico',
            ],
            'answer' => 'Per vedere l\'elenco completo dei medici, vai a «I Nostri Medici» nel menu laterale. Puoi vedere la specialità di ogni medico e passare direttamente alla prenotazione da lì.',
        ],
        12 => [
            'keywords' => [
                0 => 'medical records',
                1 => 'my records',
                2 => 'health history',
                3 => 'cartella clinica',
                4 => 'storico medico',
                5 => 'i miei referti',
            ],
            'answer' => 'La scheda «Cartella Clinica» ha tre sezioni: ricette, «I Miei Risultati di Laboratorio» e «Le Mie Fatture», tutta la tua storia clinica in un unico posto. Accanto alla scheda compare un badge di notifica quando vengono aggiunti nuovi record.',
        ],
        13 => [
            'keywords' => [
                0 => 'notification',
                1 => 'badge',
                2 => 'what does the number mean',
                3 => 'notifiche',
                4 => 'notifica',
                5 => 'badge arancione',
                6 => 'cosa significa il numero',
            ],
            'answer' => 'Il badge arancione con un numero accanto a «Cartella Clinica» nel menu laterale indica quante nuove ricette, risultati di laboratorio o fatture non hai ancora visionato. Si aggiorna quando apri la scheda.',
        ],
        14 => [
            'keywords' => [
                0 => 'calendar',
                1 => 'add availability',
                2 => 'working hours',
                3 => 'doctor schedule',
                4 => 'calendario settimanale',
                5 => 'agenda del medico',
                6 => 'i miei appuntamenti della settimana',
                7 => 'orario di lavoro',
            ],
            'answer' => 'I medici non stabiliscono da soli i propri orari di lavoro; gli orari sono fissati dalla clinica, quindi non devi aggiungere disponibilità. Per vedere i tuoi appuntamenti:
1. Apri "Calendario Settimanale" nel menu a sinistra.
2. Usa i pulsanti "Settimana precedente" e "Settimana successiva" in alto per spostarti tra le settimane.
3. Clicca su un appuntamento per aprire la cartella del paziente.
Puoi vedere gli appuntamenti di oggi nella sezione "Agenda di oggi" in cima alla pagina.',
        ],
        15 => [
            'keywords' => [
                0 => 'patient history',
                1 => 'patient details',
                2 => 'summarize with ai',
                3 => 'ai summary',
                4 => 'storico del paziente',
                5 => 'riepilogo con ia',
                6 => 'riassumi con ia',
            ],
            'answer' => 'Come medico, per vedere la cartella dettagliata di un paziente, clicca sul suo nome nell\'elenco degli appuntamenti. La pagina mostra la cronologia degli appuntamenti e i risultati di laboratorio. Clicca sul pulsante «Riassumi con IA» nella scheda in cima alla pagina per ottenere un riepilogo automatico del numero di appuntamenti, dei farmaci prescritti e dei risultati di laboratorio recenti.',
        ],
        16 => [
            'keywords' => [
                0 => 'write prescription',
                1 => 'create prescription',
                2 => 'scrivere una ricetta',
                3 => 'creare ricetta',
                4 => 'emettere ricetta',
            ],
            'answer' => 'Per scrivere una ricetta per un paziente, apri la pagina di dettaglio dell\'appuntamento corrispondente e usa «Scrivi ricetta». Inserisci il nome del farmaco, il dosaggio e le istruzioni per l\'uso, poi salva.',
        ],
        17 => [
            'keywords' => [
                0 => 'add lab result',
                1 => 'enter test result',
                2 => 'aggiungere risultato di laboratorio',
                3 => 'inserire risultato',
                4 => 'aggiungere esito analisi',
            ],
            'answer' => 'Per aggiungere il risultato di laboratorio di un paziente, vai alla pagina di dettaglio dell\'appuntamento corrispondente e seleziona «Risultato di laboratorio». Inserisci il nome dell\'esame, il risultato e la data. Il sistema genera automaticamente un referto PDF e lo rende visibile al paziente.',
        ],
        18 => [
            'keywords' => [
                0 => 'add patient',
                1 => 'new patient',
                2 => 'aggiungere paziente',
                3 => 'nuovo paziente',
                4 => 'registrare paziente',
            ],
            'answer' => 'Nel pannello di amministrazione, per creare una nuova scheda paziente, vai a «Pazienti» nel menu laterale e clicca su «+ Aggiungi paziente». Inserisci nome, e-mail, documento d\'identità, data di nascita, telefono e una password temporanea per completare l\'operazione.',
        ],
        19 => [
            'keywords' => [
                0 => 'add doctor',
                1 => 'new doctor',
                2 => 'aggiungere medico',
                3 => 'nuovo medico',
                4 => 'registrare medico',
            ],
            'answer' => 'Nel pannello di amministrazione, per creare una nuova scheda medico, vai a «Medici» nel menu laterale e clicca su «+ Aggiungi medico». Inserisci nome, e-mail, specialità e una password temporanea per completare l\'operazione.',
        ],
        20 => [
            'keywords' => [
                0 => 'mark invoice paid',
                1 => 'mark as paid',
                2 => 'admin invoice',
                3 => 'segnare fattura come pagata',
                4 => 'segna come pagato',
                5 => 'fattura pagata',
            ],
            'answer' => 'Nel pannello di amministrazione, vai a «Appuntamenti», trova la colonna della fattura per l\'appuntamento interessato e clicca su «Segna come pagata». Lo stato della fattura viene aggiornato e il paziente lo vede.',
        ],
        21 => [
            'keywords' => [
                0 => 'logout',
                1 => 'sign out',
                2 => 'log out',
                3 => 'disconnettersi',
                4 => 'esci dall\'account',
                5 => 'uscire dall\'account',
            ],
            'answer' => 'Per uscire dal tuo account, clicca sul menu del profilo in alto a destra e scegli «Disconnetti» dall\'elenco.',
        ],
        22 => [
            'keywords' => [
                0 => 'what is healthdesk',
                1 => 'about this site',
                2 => 'what is this for',
                3 => 'cos\'è healthdesk',
                4 => 'a cosa serve',
                5 => 'informazioni sul sito',
            ],
            'answer' => 'HealthDesk è una piattaforma di gestione ospedaliera in cui i pazienti possono prenotare appuntamenti e consultare ricette e risultati di laboratorio, i medici possono gestire la cura dei pazienti e gli amministratori possono gestire le schede di pazienti e medici e gli appuntamenti.',
        ],
        23 => [
            'keywords' => [
                0 => 'ciao',
                1 => 'buongiorno',
                2 => 'buonasera',
            ],
            'answer' => 'Ciao! Come posso aiutarti? Puoi chiedere informazioni su appuntamenti, prescrizioni, risultati di laboratorio, il tuo profilo sanitario e altro.',
        ],
        24 => [
            'keywords' => [
                0 => 'come stai',
                1 => 'come va',
            ],
            'answer' => 'Sto bene, grazie! Pronto a rispondere alle tue domande. Come posso aiutarti?',
        ],
        25 => [
            'keywords' => [
                0 => 'grazie',
                1 => 'grazie mille',
            ],
            'answer' => 'Prego! Fammi sapere se hai altre domande.',
        ],
        26 => [
            'keywords' => [
                0 => 'arrivederci',
                1 => 'ci vediamo',
                2 => 'buona giornata',
            ],
            'answer' => 'A presto! Buona giornata.',
        ],
        27 => [
            'keywords' => [
                0 => 'chi sei',
                1 => 'sei un robot',
                2 => 'sei un ia',
                3 => 'sei una persona reale',
            ],
            'answer' => 'Sono l\'assistente digitale di HealthDesk — non una persona reale, ma faccio del mio meglio per rispondere alle tue domande su appuntamenti, cartelle cliniche e sistema.',
        ],
        28 => [
            'keywords' => [
                0 => 'elimina il mio account',
                1 => 'chiudi il mio account',
            ],
            'answer' => 'I pazienti possono eliminare da soli il proprio account dalla sezione di eliminazione dell’account nella pagina Profilo. Se hai un appuntamento in programma, potresti doverlo prima annullare. Gli account di medici e personale vengono chiusi da un amministratore.',
        ],
        29 => [
            'keywords' => [
                0 => 'cambia la mia email',
                1 => 'aggiorna la mia email',
            ],
            'answer' => 'Puoi aggiornare la tua email dal menu profilo in alto a destra — vai su "Profilo", modifica i tuoi dati e salva.',
        ],
        30 => [
            'keywords' => [
                0 => 'i miei dati sono sicuri',
                1 => 'sicurezza dei dati',
                2 => 'informativa sulla privacy',
            ],
            'answer' => 'I tuoi dati sono protetti e accessibili solo al personale autorizzato che ti segue. Per maggiori dettagli, consulta la pagina Informativa sulla Privacy in fondo alla home page.',
        ],
        31 => [
            'keywords' => [
                0 => 'emergenza',
                1 => 'ambulanza',
                2 => 'infarto',
                3 => 'non riesco a respirare',
                4 => 'incosciente',
                5 => 'avvelenamento',
                6 => 'emorragia grave',
            ],
            'answer' => 'Sembra un\'emergenza. Chiama immediatamente il numero di emergenza (112) o vai al pronto soccorso più vicino. Questo assistente non può aiutare in caso di emergenza, solo per domande sull\'app.',
        ],
        32 => [
            'keywords' => [
                0 => 'ho paura',
                1 => 'sono preoccupato',
                2 => 'sono ansioso',
                3 => 'sono nervoso',
                4 => 'sono stressato',
            ],
            'answer' => 'È del tutto normale sentirsi così — le preoccupazioni per la salute riguardano tutti. Parlare apertamente con il tuo medico può aiutare ad alleviare i dubbi. Ti consiglio di annotare le tue domande prima dell\'appuntamento.',
        ],
        33 => [
            'keywords' => [
                0 => 'non mi hai aiutato',
                1 => 'è terribile',
                2 => 'sei inutile',
                3 => 'non mi capisci',
            ],
            'answer' => 'Mi dispiace di non averti dato la risposta che cercavi. Potresti riformulare la domanda? Se ancora non riesco ad aiutarti, ti consiglio di contattare direttamente il team di supporto di HealthDesk.',
        ],
        34 => [
            'keywords' => [
                0 => 'sei fantastico',
                1 => 'mi hai aiutato molto',
                2 => 'sei grande',
                3 => 'sei incredibile',
            ],
            'answer' => 'Grazie mille, mi ha fatto molto piacere! Fammi sapere se posso aiutarti con altro.',
        ],
        35 => [
            'keywords' => [
                0 => 'è a pagamento',
                1 => 'quanto costa',
                2 => 'devo pagare',
                3 => 'è gratis usarlo',
            ],
            'answer' => 'L\'uso della piattaforma HealthDesk (prenotare appuntamenti, visualizzare le cartelle) è gratuito. Le tariffe di visita e trattamento sono stabilite dal medico e appaiono come fattura dopo l\'appuntamento.',
        ],
        36 => [
            'keywords' => [
                0 => 'voglio parlare con un umano',
                1 => 'parlare con una persona reale',
                2 => 'servizio clienti',
                3 => 'team di supporto',
            ],
            'answer' => 'Al momento non posso metterti in contatto con un operatore dal vivo tramite questa chat, ma se scrivi la tua domanda qui farò del mio meglio per aiutarti.',
        ],
        37 => [
            'keywords' => [
                0 => 'due appuntamenti lo stesso giorno',
                1 => 'posso prenotare più di un appuntamento',
                2 => 'più appuntamenti lo stesso giorno',
            ],
            'answer' => 'Sì, puoi prenotare appuntamenti con medici diversi lo stesso giorno. Tuttavia non puoi prenotare un secondo appuntamento con lo stesso medico nello stesso orario.',
        ],
        38 => [
            'keywords' => [
                0 => 'ho dimenticato il documento',
                1 => 'non ho portato i documenti',
                2 => 'serve un documento per lappuntamento',
            ],
            'answer' => 'Si consiglia di portare un documento d\'identità all\'appuntamento, ma poiché il tuo numero identificativo è già registrato, di solito puoi essere visitato anche senza — la decisione finale spetta alla clinica.',
        ],
        39 => [
            'keywords' => [
                0 => 'riprogrammare il mio appuntamento',
                1 => 'cambiare la data',
                2 => 'posticipare l appuntamento',
            ],
            'answer' => 'Al momento non esiste una funzione diretta di \'riprogrammazione\', ma puoi annullare l\'appuntamento attuale e prenotarne uno nuovo. Annullare e riprenotare richiede solo pochi secondi.',
        ],
        40 => [
            'keywords' => [
                0 => 'scaricare la mia ricetta',
                1 => 'scaricare pdf',
                2 => 'scaricare il documento',
                3 => 'scaricare la mia fattura',
            ],
            'answer' => 'Puoi scaricare ricette, fatture e risultati di laboratorio in PDF. Vai su "Cartella Clinica", trova il record e clicca sull\'icona di download.',
        ],
        41 => [
            'keywords' => [
                0 => 'prenotare per la mia famiglia',
                1 => 'appuntamento per mio figlio',
                2 => 'prenotare per un genitore',
            ],
            'answer' => 'Poiché ogni account appartiene a una sola persona, non puoi prenotare per i familiari dallo stesso account. Avranno bisogno di un proprio account.',
        ],
        42 => [
            'keywords' => [
                0 => 'il medico non si è presentato',
                1 => 'il medico ha annullato',
                2 => 'cosa succede se il medico annulla',
            ],
            'answer' => 'Se il tuo medico annulla l\'appuntamento, questo passa automaticamente allo stato "Annullato" e riceverai una notifica. Potrai quindi scegliere un nuovo medico dalla lista.',
        ],
        43 => [
            'keywords' => [
                0 => 'raccontami una barzelletta',
                1 => 'dimmi qualcosa di divertente',
            ],
            'answer' => 'Perché i medici non giocano mai a carte? Perché devono sempre controllare i loro pazienti! 😄 Ora sul serio, come posso aiutarti?',
        ],
        44 => [
            'keywords' => [
                0 => 'che tempo fa',
                1 => 'pioverà',
            ],
            'answer' => 'Purtroppo non so nulla sul meteo, mi occupo solo dei tuoi appuntamenti medici! Ma per sicurezza porta un ombrello.',
        ],
        45 => [
            'keywords' => [
                0 => 'promemoria appuntamento',
                1 => 'ricordamelo',
                2 => 'per non dimenticare',
            ],
            'answer' => 'Riceverai automaticamente una notifica alla tua email registrata quando un appuntamento viene creato o cambia stato. Puoi anche vedere tutti i tuoi appuntamenti in qualsiasi momento dalla tua dashboard.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'assicurazione',
                2 => 'assicurazione sociale',
                3 => 'quanto copre la sgk',
                4 => 'copertura',
            ],
            'answer' => 'Se sei coperto dalla SGK, la quota coperta dalla SGK viene calcolata automaticamente quando il medico emette una fattura. Nella schermata di pagamento vedi separatamente l\'importo totale, la copertura SGK e l\'importo che paghi tu.
Il tuo stato SGK è mostrato nella pagina "Profilo Sanitario" con il badge "Coperto dalla SGK" o "Non coperto dalla SGK". Solo un amministratore può modificarlo; contatta la clinica se deve cambiare.
Se non sei coperto dalla SGK, l\'intero importo ti viene addebitato.',
        ],
    ],
];
