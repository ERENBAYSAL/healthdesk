<?php

return [
    'dynamic' => [
        'last_payment_date' => 'Votre dernier paiement date du :date.',
        'last_payment_date_none' => 'Vous n\'avez pas encore d\'historique de paiement.',
        'appointment_history' => 'Vos derniers rendez-vous :
:list',
        'appointment_history_none' => 'Vous n\'avez pas encore de rendez-vous.',
        'last_prescription' => 'Votre dernière ordonnance (:date) : :items',
        'last_prescription_none' => 'Vous n\'avez pas d\'ordonnance.',
        'last_lab_result' => 'Votre dernier résultat de laboratoire : :test — :result (:date)',
        'last_lab_result_none' => 'Vous n\'avez pas de résultats de laboratoire.',
        'total_paid' => 'Vous avez payé un total de :amount ₺ jusqu\'à présent.',
        'my_doctors' => 'Médecins avec qui vous avez eu des rendez-vous : :list',
        'my_doctors_none' => 'Vous n\'avez encore eu de rendez-vous avec aucun médecin.',
        'week_appointments' => 'Vous avez :count rendez-vous cette semaine.',
        'total_patients' => 'Vous avez vu :count patients différents au total.',
        'completion_rate' => ':rate% de vos rendez-vous ont été terminés.',
        'monthly_revenue' => 'Revenu total ce mois-ci : :amount ₺.',
        'top_doctor' => 'Médecin le plus réservé : Dr :name (:count rendez-vous).',
        'top_doctor_none' => 'Il n\'y a pas encore assez de données de rendez-vous.',
        'new_patients_week' => ':count nouveaux patients inscrits cette semaine.',
        'next_appointment' => 'Votre prochain rendez-vous est le :date à :time avec le Dr :doctor.',
        'next_appointment_none' => 'Vous n\'avez aucun rendez-vous à venir.',
        'appointment_count' => 'Vous avez :count rendez-vous au total.',
        'pending_invoice' => 'Vous avez :count factures impayées. Pour payer, utilisez le bouton "Payer" à côté de la visite concernée dans l\'onglet "Mes visites passées".',
        'pending_invoice_none' => 'Vous n\'avez aucune facture impayée.',
        'today_appointments' => 'Vous avez :count rendez-vous aujourd\'hui.',
        'next_appointment_doctor' => 'Votre prochain rendez-vous est le :date à :time avec le patient :patient.',
        'system_overview' => 'Le système compte actuellement :patients patients, :doctors médecins et :pending rendez-vous en attente.',
    ],
    'dynamic_triggers' => [
        'last_payment_date' => [
            0 => 'quand ai-je payé pour la dernière fois',
            1 => 'ma dernière date de paiement',
        ],
        'appointment_history' => [
            0 => 'historique des rendez-vous',
            1 => 'rendez-vous passés',
            2 => 'rendez-vous précédents',
        ],
        'last_prescription' => [
            0 => 'dernière ordonnance',
            1 => 'ordonnance la plus récente',
        ],
        'last_lab_result' => [
            0 => 'dernier résultat de labo',
            1 => 'résultat de test le plus récent',
        ],
        'total_paid' => [
            0 => 'combien ai-je payé',
            1 => 'total payé',
        ],
        'my_doctors' => [
            0 => 'quels médecins ai-je vus',
            1 => 'mes médecins',
        ],
        'week_appointments' => [
            0 => 'rendez-vous cette semaine',
            1 => 'nombre de rendez-vous hebdomadaire',
        ],
        'total_patients' => [
            0 => 'combien de patients ai-je vus',
            1 => 'nombre total de patients',
        ],
        'completion_rate' => [
            0 => 'mon taux de complétion',
            1 => 'pourcentage de rendez-vous terminés',
        ],
        'monthly_revenue' => [
            0 => 'revenu ce mois-ci',
            1 => 'revenu mensuel',
        ],
        'top_doctor' => [
            0 => 'médecin le plus populaire',
            1 => 'médecin le plus réservé',
        ],
        'new_patients_week' => [
            0 => 'nouveaux patients cette semaine',
            1 => 'nouvelles inscriptions cette semaine',
        ],
        'next_appointment' => [
            0 => 'prochain rendez-vous',
            1 => 'quand est mon rendez-vous',
            2 => 'rendez-vous à venir',
        ],
        'appointment_count' => [
            0 => 'combien de rendez-vous',
            1 => 'nombre de rendez-vous',
            2 => 'total des rendez-vous',
        ],
        'pending_invoice' => [
            0 => 'facture impayée',
            1 => 'est-ce que je dois',
            2 => 'facture en attente',
        ],
        'today_appointments' => [
            0 => 'rendez-vous aujourd\'hui',
            1 => 'combien de patients aujourd\'hui',
            2 => 'planning du jour',
        ],
        'next_appointment_doctor' => [
            0 => 'prochain patient',
            1 => 'qui est le suivant',
            2 => 'prochain rendez-vous',
        ],
        'system_overview' => [
            0 => 'combien de patients',
            1 => 'vue d\'ensemble',
            2 => 'combien de médecins',
        ],
    ],
    'title' => 'Assistant HealthDesk',
    'placeholder' => 'Tapez une question...',
    'greeting' => 'Bonjour ! Je peux répondre à vos questions sur les rendez-vous, ordonnances, résultats d\'analyses, plannings des médecins, tâches admin et plus.',
    'fallback' => 'Je n\'ai pas trouvé de réponse directe. Essayez de poser une question sur les rendez-vous, ordonnances, résultats d\'analyses, mot de passe, factures, profil santé, paramètres de langue, planning des médecins ou tâches admin.',
    'send' => 'Envoyer',
    'typing' => 'En train d\'écrire...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'prendre rendez-vous',
                1 => 'réserver un rendez-vous',
                2 => 'nouveau rendez-vous',
            ],
            'answer' => 'Pour prendre rendez-vous, suivez ces étapes :
1. Cliquez sur "Prendre rendez-vous" dans le menu de gauche.
2. Choisissez d\'abord un service (spécialité).
3. Choisissez l\'un des médecins de ce service.
4. Sélectionnez un jour, puis une heure. Vous pouvez revenir à l\'étape précédente à tout moment avec "Retour".
5. Confirmez avec le bouton "Prendre rendez-vous".
Votre rendez-vous est confirmé automatiquement lors de la réservation et apparaît dans votre tableau de bord avec le statut "Confirmé".',
        ],
        1 => [
            'keywords' => [
                0 => 'annuler rendez-vous',
                1 => 'annuler',
            ],
            'answer' => 'Pour annuler un rendez-vous :
1. Allez sur votre tableau de bord.
2. Trouvez la carte du rendez-vous concerné.
3. Cliquez sur « Annuler » sur cette carte.
L\'annulation est immédiate et le médecin est notifié. Les rendez-vous terminés ne peuvent pas être annulés.',
        ],
        2 => [
            'keywords' => [
                0 => 'statut du rendez-vous',
                1 => 'que signifie en attente',
                2 => 'que signifie confirmé',
            ],
            'answer' => 'Voici la signification des statuts de rendez-vous :
• Confirmé : Votre rendez-vous est créé et définitif ; il vous suffit de vous présenter à la clinique à l\'heure prévue.
• Terminé : La consultation a eu lieu ; une ordonnance, une facture ou un résultat de laboratoire a pu être ajouté.
• Annulé : Le rendez-vous a été annulé et n\'est plus valable.
• Absence : Le patient ne s\'est pas présenté ; dans ce cas, aucun nouveau rendez-vous ne peut être pris pendant 7 jours.
• En attente : Visible uniquement sur d\'anciens enregistrements ; signifie que le rendez-vous attendait une validation.',
        ],
        3 => [
            'keywords' => [
                0 => 'ordonnance',
                1 => 'médicament',
            ],
            'answer' => 'Vous pouvez consulter vos ordonnances de deux façons :
1. Via la carte du rendez-vous concerné sur votre tableau de bord.
2. Ou via « Dossiers médicaux » dans le menu latéral pour la liste complète.
Chaque ordonnance indique le nom du médicament, le dosage et les instructions d\'utilisation.',
        ],
        4 => [
            'keywords' => [
                0 => 'résultat labo',
                1 => 'résultat d\'analyse',
            ],
            'answer' => 'Pour voir vos résultats d\'analyses :
1. Allez dans « Dossiers médicaux » dans le menu latéral.
2. Consultez la section « Mes résultats de laboratoire », triée par date.
Les résultats apparaissent automatiquement dès que votre médecin les ajoute ; certains incluent un rapport PDF téléchargeable.',
        ],
        5 => [
            'keywords' => [
                0 => 'mot de passe oublié',
                1 => 'réinitialiser',
            ],
            'answer' => 'Pour réinitialiser votre mot de passe :
1. Cliquez sur « Mot de passe oublié » sur la page de connexion.
2. Entrez votre adresse e-mail enregistrée.
3. Cliquez sur le lien reçu par e-mail et définissez un nouveau mot de passe.
Si vous ne recevez rien, vérifiez vos courriers indésirables.',
        ],
        6 => [
            'keywords' => [
                0 => 'profil',
                1 => 'mettre à jour mes informations',
            ],
            'answer' => 'Pour mettre à jour votre profil général (nom, téléphone, adresse) :
1. Cliquez sur votre icône de profil en haut à droite.
2. Sélectionnez « Profil » dans le menu.
3. Mettez à jour et enregistrez.
Pour les informations de santé, utilisez l\'onglet séparé « Profil santé ».',
        ],
        7 => [
            'keywords' => [
                0 => 'profil santé',
                1 => 'groupe sanguin',
                2 => 'allergie',
                3 => 'maladie chronique',
            ],
            'answer' => 'Dans votre profil santé, vous pouvez renseigner groupe sanguin, taille/poids, maladies chroniques/allergies, médicaments actuels, opérations passées, antécédents familiaux, informations d\'assurance et un contact d\'urgence. Allez dans « Profil santé » dans le menu latéral, remplissez le formulaire et enregistrez. Cela aide vos médecins à mieux vous évaluer.',
        ],
        8 => [
            'keywords' => [
                0 => 'facture',
                1 => 'paiement',
            ],
            'answer' => 'Lorsque votre rendez-vous est terminé, votre facture est créée automatiquement selon le tarif de consultation du médecin. Vous pouvez suivre vos factures et l’état des paiements ici :
• Dans l\'onglet "Mes visites passées", chaque visite affiche soit l\'étiquette "Payée", soit le bouton "Payer".
• Dans l\'onglet "Dossier médical", la section "Mes factures" liste toutes vos factures.
En cliquant sur "Payer", l\'écran de paiement s\'ouvre. Vous y voyez le montant total, la part prise en charge par la SGK si vous y êtes couvert et le montant que vous payez, et vous pouvez régler en ligne avec votre carte. Vous êtes informé par e-mail à la réception du paiement.',
        ],
        9 => [
            'keywords' => [
                0 => 'quel médecin',
                1 => 'quelle spécialité',
                2 => 'ma plainte',
                3 => 'évaluation rapide',
            ],
            'answer' => 'Si vous ne savez pas quelle spécialité consulter, vous pouvez utiliser "Évaluation rapide" :
1. Ouvrez l\'onglet "Évaluation rapide" dans le menu de gauche.
2. Choisissez la catégorie de votre problème : Douleur / pression thoracique, Douleur abdominale, Céphalée / symptômes neurologiques, Douleur lombaire / dorsale, Plaintes générales / imprécises, Santé de l\'Enfant (0-18 ans), Problèmes oculaires, Problèmes de peau, Problèmes ORL.
3. Répondez aux questions oui/non propres à cette catégorie.
4. Indiquez depuis quand dure le problème et sa gravité.
5. Consultez la spécialité recommandée, le niveau d\'urgence, les conseils "Que faire maintenant" et les médecins de cette spécialité.
Si vous répondez oui à certains signes graves (par exemple une douleur thoracique irradiant dans le bras ou une perte de vision soudaine), le résultat est affiché comme urgent quelles que soient vos autres réponses. Le résultat est enregistré et peut être vu par les médecins avec qui vous avez un rendez-vous commun. Ce n\'est pas un diagnostic médical, seulement une orientation.',
        ],
        10 => [
            'keywords' => [
                0 => 'changer de langue',
                1 => 'paramètres de langue',
            ],
            'answer' => 'Pour changer la langue de l\'application, cliquez sur le sélecteur de langue en haut à droite et choisissez entre turc, anglais, allemand, français, russe, arabe, espagnol, italien, chinois ou japonais. Votre choix est enregistré automatiquement et s\'applique à toute l\'application.',
        ],
        11 => [
            'keywords' => [
                0 => 'nos médecins',
                1 => 'liste des médecins',
                2 => 'trouver un médecin',
                3 => 'chercher un médecin',
            ],
            'answer' => 'Pour voir la liste complète des médecins, allez dans « Nos médecins » dans le menu latéral. Vous pouvez y voir la spécialité de chaque médecin, puis réserver directement.',
        ],
        12 => [
            'keywords' => [
                0 => 'dossiers médicaux',
                1 => 'mes dossiers',
                2 => 'historique de santé',
            ],
            'answer' => 'L\'onglet « Dossiers médicaux » comporte trois sections : Mes ordonnances, Mes résultats de laboratoire et Mes factures — tout votre historique de santé en un seul endroit. Un badge de notification apparaît près de l\'onglet lors de nouveaux ajouts.',
        ],
        13 => [
            'keywords' => [
                0 => 'notification',
                1 => 'badge',
                2 => 'que signifie le chiffre',
            ],
            'answer' => 'Le badge orange près de « Dossiers médicaux » indique combien de nouvelles ordonnances, résultats de laboratoire ou factures vous n\'avez pas encore consultés. Il se met à jour dès que vous ouvrez l\'onglet.',
        ],
        14 => [
            'keywords' => [
                0 => 'calendrier',
                1 => 'ajouter disponibilité',
                2 => 'horaires de travail',
                3 => 'planning médecin',
            ],
            'answer' => 'Les médecins ne fixent pas eux-mêmes leurs horaires de travail ; les horaires sont définis de façon fixe par la clinique, vous n\'avez donc pas à ajouter de disponibilités. Pour voir vos rendez-vous :
1. Ouvrez "Calendrier hebdomadaire" dans le menu de gauche.
2. Utilisez les boutons "Semaine précédente" et "Semaine suivante" en haut pour passer d\'une semaine à l\'autre.
3. Cliquez sur un rendez-vous pour ouvrir le dossier du patient.
Vous pouvez voir les rendez-vous du jour dans la section "Programme du jour" en haut de la page.',
        ],
        15 => [
            'keywords' => [
                0 => 'historique patient',
                1 => 'détails patient',
                2 => 'résumer avec l\'ia',
            ],
            'answer' => 'En tant que médecin, cliquez sur le nom d\'un patient dans votre liste de rendez-vous pour voir son historique détaillé. La page affiche l\'historique des rendez-vous et les résultats de laboratoire. Cliquez sur « Résumer avec l\'IA » dans la carte en haut de la page pour obtenir un résumé automatique du nombre de rendez-vous, des médicaments prescrits et des derniers résultats de laboratoire.',
        ],
        16 => [
            'keywords' => [
                0 => 'rédiger une ordonnance',
                1 => 'créer une ordonnance',
            ],
            'answer' => 'Pour rédiger une ordonnance pour un patient, ouvrez la page de détail du rendez-vous concerné et utilisez « Rédiger une ordonnance ». Entrez le nom du médicament, le dosage et les instructions d\'utilisation, puis enregistrez.',
        ],
        17 => [
            'keywords' => [
                0 => 'ajouter résultat labo',
                1 => 'saisir résultat d\'analyse',
            ],
            'answer' => 'Pour ajouter un résultat d\'analyse pour un patient, allez à la page de détail du rendez-vous concerné et sélectionnez « Résultat de laboratoire ». Entrez le nom du test, le résultat et la date. Le système génère automatiquement un rapport PDF et le rend visible au patient.',
        ],
        18 => [
            'keywords' => [
                0 => 'ajouter un patient',
                1 => 'nouveau patient',
            ],
            'answer' => 'Dans le panneau admin, pour créer un nouveau patient, allez dans « Patients » dans le menu latéral et cliquez sur « + Ajouter un patient ». Entrez le nom, l\'e-mail, le numéro d\'identité, la date de naissance, le téléphone et un mot de passe temporaire.',
        ],
        19 => [
            'keywords' => [
                0 => 'ajouter un médecin',
                1 => 'nouveau médecin',
            ],
            'answer' => 'Dans le panneau admin, pour créer un nouveau médecin, allez dans « Médecins » dans le menu latéral et cliquez sur « + Ajouter un médecin ». Entrez le nom, l\'e-mail, la spécialité et un mot de passe temporaire.',
        ],
        20 => [
            'keywords' => [
                0 => 'marquer facture payée',
                1 => 'facture admin',
            ],
            'answer' => 'Dans le panneau admin, allez dans « Rendez-vous », trouvez la colonne facture du rendez-vous concerné et cliquez sur « Marquer comme payée ». Cela met à jour le statut de la facture et se reflète pour le patient.',
        ],
        21 => [
            'keywords' => [
                0 => 'déconnexion',
                1 => 'se déconnecter',
            ],
            'answer' => 'Pour vous déconnecter, cliquez sur votre menu de profil en haut à droite et sélectionnez « Déconnexion » dans la liste.',
        ],
        22 => [
            'keywords' => [
                0 => 'qu\'est-ce que healthdesk',
                1 => 'à propos de ce site',
                2 => 'à quoi sert ce site',
            ],
            'answer' => 'HealthDesk est une plateforme de gestion hospitalière où les patients peuvent prendre rendez-vous et consulter leurs ordonnances/résultats de laboratoire, les médecins peuvent gérer les soins des patients, et les administrateurs peuvent gérer les dossiers patients/médecins et les rendez-vous.',
        ],
        23 => [
            'keywords' => [
                0 => 'bonjour',
                1 => 'salut',
                2 => 'bonsoir',
            ],
            'answer' => 'Bonjour ! Comment puis-je vous aider ? Vous pouvez poser des questions sur les rendez-vous, les ordonnances, les résultats d\'analyses, votre profil de santé et plus encore.',
        ],
        24 => [
            'keywords' => [
                0 => 'comment vas-tu',
                1 => 'ça va',
                2 => 'comment allez-vous',
            ],
            'answer' => 'Je vais bien, merci ! Prêt à répondre à vos questions. Comment puis-je vous aider ?',
        ],
        25 => [
            'keywords' => [
                0 => 'merci',
                1 => 'merci beaucoup',
            ],
            'answer' => 'Je vous en prie ! N\'hésitez pas si vous avez d\'autres questions.',
        ],
        26 => [
            'keywords' => [
                0 => 'au revoir',
                1 => 'à bientôt',
                2 => 'bonne journée',
            ],
            'answer' => 'À bientôt ! Bonne journée à vous.',
        ],
        27 => [
            'keywords' => [
                0 => 'qui es-tu',
                1 => 'es-tu un robot',
                2 => 'es-tu une ia',
                3 => 'es-tu humain',
            ],
            'answer' => 'Je suis l\'assistant numérique de HealthDesk — pas une vraie personne, mais je fais de mon mieux pour répondre à vos questions sur les rendez-vous, les dossiers médicaux et le système.',
        ],
        28 => [
            'keywords' => [
                0 => 'supprimer mon compte',
                1 => 'fermer mon compte',
                2 => 'résilier mon abonnement',
            ],
            'answer' => 'Les patients peuvent supprimer eux-mêmes leur compte depuis la section de suppression de compte de la page Profil. Si vous avez un rendez-vous à venir, vous devrez peut-être l’annuler d’abord. Les comptes des médecins et du personnel sont fermés par un administrateur.',
        ],
        29 => [
            'keywords' => [
                0 => 'changer mon email',
                1 => 'mettre à jour mon email',
            ],
            'answer' => 'Vous pouvez mettre à jour votre adresse e-mail depuis le menu de profil en haut à droite — allez dans "Profil", modifiez vos informations et enregistrez.',
        ],
        30 => [
            'keywords' => [
                0 => 'mes données sont-elles sécurisées',
                1 => 'sécurité des données',
                2 => 'politique de confidentialité',
            ],
            'answer' => 'Vos données sont protégées et accessibles uniquement au personnel autorisé qui vous suit. Pour plus de détails, consultez la page de Politique de Confidentialité en bas de la page d\'accueil.',
        ],
        31 => [
            'keywords' => [
                0 => 'urgence',
                1 => 'ambulance',
                2 => 'crise cardiaque',
                3 => 'je ne peux pas respirer',
                4 => 'inconscient',
                5 => 'empoisonnement',
                6 => 'saignement sévère',
            ],
            'answer' => 'Cela ressemble à une urgence. Veuillez appeler immédiatement les urgences (112) ou vous rendre au service d\'urgence le plus proche. Cet assistant ne peut pas aider en cas d\'urgence, seulement pour les questions sur l\'application.',
        ],
        32 => [
            'keywords' => [
                0 => 'jai peur',
                1 => 'je suis inquiet',
                2 => 'je suis anxieux',
                3 => 'je suis nerveux',
                4 => 'je suis stressé',
            ],
            'answer' => 'C\'est tout à fait normal de ressentir cela — les préoccupations de santé touchent tout le monde. Parler ouvertement avec votre médecin peut aider à apaiser vos inquiétudes. Je vous conseille de noter vos questions avant le rendez-vous.',
        ],
        33 => [
            'keywords' => [
                0 => 'tu ne mas pas aidé',
                1 => 'cest nul',
                2 => 'tu es inutile',
                3 => 'tu ne me comprends pas',
            ],
            'answer' => 'Je suis désolé de ne pas avoir pu vous donner la réponse souhaitée. Pourriez-vous reformuler votre question ? Si je ne peux toujours pas vous aider, contactez directement l\'équipe support de HealthDesk.',
        ],
        34 => [
            'keywords' => [
                0 => 'tu es génial',
                1 => 'tu mas beaucoup aidé',
                2 => 'tu es super',
                3 => 'tu es incroyable',
            ],
            'answer' => 'Merci beaucoup, ça me touche ! Dites-moi si je peux vous aider pour autre chose.',
        ],
        35 => [
            'keywords' => [
                0 => 'est-ce payant',
                1 => 'combien ça coûte',
                2 => 'dois-je payer',
                3 => 'est-ce gratuit d utiliser',
            ],
            'answer' => 'L\'utilisation de la plateforme HealthDesk (prise de rendez-vous, consultation des dossiers) est gratuite. Les frais de consultation sont fixés par votre médecin et apparaissent en facture après le rendez-vous.',
        ],
        36 => [
            'keywords' => [
                0 => 'je veux parler à un humain',
                1 => 'parler à une vraie personne',
                2 => 'service client',
                3 => 'équipe support',
            ],
            'answer' => 'Je ne peux pas vous connecter à un agent en direct via ce chat pour l\'instant, mais si vous tapez votre question ici, je ferai de mon mieux pour vous aider.',
        ],
        37 => [
            'keywords' => [
                0 => 'deux rendez-vous le même jour',
                1 => 'puis-je réserver plusieurs rendez-vous',
                2 => 'plusieurs rendez-vous le même jour',
            ],
            'answer' => 'Oui, vous pouvez prendre rendez-vous avec différents médecins le même jour. Cependant, vous ne pouvez pas réserver un deuxième rendez-vous avec le même médecin au même créneau.',
        ],
        38 => [
            'keywords' => [
                0 => 'jai oublié ma pièce didentité',
                1 => 'je nai pas apporté de documents',
                2 => 'ai-je besoin dune pièce didentité pour le rendez-vous',
            ],
            'answer' => 'Il est recommandé d\'apporter votre pièce d\'identité au rendez-vous, mais comme votre numéro d\'identité est déjà enregistré, vous pouvez généralement être reçu sans — la décision finale revient à la clinique.',
        ],
        39 => [
            'keywords' => [
                0 => 'reporter mon rendez-vous',
                1 => 'changer la date',
                2 => 'décaler le rendez-vous',
            ],
            'answer' => 'Il n\'y a pas de fonction directe de \'report\' pour le moment, mais vous pouvez annuler votre rendez-vous actuel et en réserver un nouveau. Cela ne prend que quelques secondes.',
        ],
        40 => [
            'keywords' => [
                0 => 'télécharger mon ordonnance',
                1 => 'télécharger le pdf',
                2 => 'télécharger le document',
                3 => 'télécharger ma facture',
            ],
            'answer' => 'Vous pouvez télécharger vos ordonnances, factures et résultats de laboratoire au format PDF. Allez dans "Historique Médical", trouvez l\'élément et cliquez sur l\'icône de téléchargement.',
        ],
        41 => [
            'keywords' => [
                0 => 'réserver pour ma famille',
                1 => 'rendez-vous pour mon enfant',
                2 => 'réserver pour un parent',
            ],
            'answer' => 'Comme chaque compte appartient à une seule personne, vous ne pouvez pas réserver de rendez-vous pour un membre de votre famille depuis le même compte. Il faudra un compte séparé.',
        ],
        42 => [
            'keywords' => [
                0 => 'le médecin n est pas venu',
                1 => 'le médecin a annulé',
                2 => 'que se passe-t-il si le médecin annule',
            ],
            'answer' => 'Si votre médecin annule le rendez-vous, il passe automatiquement au statut "Annulé" et vous serez notifié. Vous pouvez alors consulter la liste des médecins pour en réserver un nouveau.',
        ],
        43 => [
            'keywords' => [
                0 => 'raconte-moi une blague',
                1 => 'dis quelque chose de drôle',
            ],
            'answer' => 'Pourquoi les médecins ne jouent-ils jamais aux cartes ? Parce qu\'ils doivent toujours surveiller leurs patients ! 😄 Bon, plus sérieusement — comment puis-je vous aider ?',
        ],
        44 => [
            'keywords' => [
                0 => 'quel temps fait-il',
                1 => 'va-t-il pleuvoir',
            ],
            'answer' => 'Je ne connais malheureusement pas la météo, je m\'occupe uniquement de vos rendez-vous médicaux ! Mais prenez un parapluie par précaution.',
        ],
        45 => [
            'keywords' => [
                0 => 'rappel de rendez-vous',
                1 => 'rappelle-moi',
                2 => 'pour ne pas oublier',
            ],
            'answer' => 'Vous recevrez automatiquement une notification à votre email enregistré dès qu\'un rendez-vous est créé ou que son statut change. Vous pouvez aussi consulter tous vos rendez-vous à tout moment depuis votre tableau de bord.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'assurance',
                2 => 'assurance sociale',
                3 => 'combien la sgk prend en charge',
                4 => 'couverture',
            ],
            'answer' => 'Si vous êtes couvert par la SGK, la part prise en charge par la SGK est calculée automatiquement lorsque votre médecin émet une facture. Sur l\'écran de paiement, vous voyez séparément le montant total, la prise en charge de la SGK et le montant que vous payez.
Votre statut SGK s\'affiche sur la page "Profil de santé" avec le badge "Couvert par la SGK" ou "Non couvert par la SGK". Seul un administrateur peut le modifier ; contactez la clinique si nécessaire.
Si vous n\'êtes pas couvert par la SGK, la totalité du montant vous est facturée.',
        ],
    ],
];
