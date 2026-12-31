<?php

return [
    'dynamic' => [
        'last_payment_date' => 'Your last payment was on :date.',
        'last_payment_date_none' => 'You don\'t have any payment records yet.',
        'appointment_history' => 'Your recent appointments:
:list',
        'appointment_history_none' => 'You don\'t have any appointments yet.',
        'last_prescription' => 'Your last prescription (:date): :items',
        'last_prescription_none' => 'You don\'t have any prescriptions.',
        'last_lab_result' => 'Your last lab result: :test — :result (:date)',
        'last_lab_result_none' => 'You don\'t have any lab results.',
        'total_paid' => 'You\'ve paid a total of :amount ₺ so far.',
        'my_doctors' => 'Doctors you\'ve had appointments with: :list',
        'my_doctors_none' => 'You haven\'t had any appointments with a doctor yet.',
        'week_appointments' => 'You have :count appointments this week.',
        'total_patients' => 'You\'ve seen :count distinct patients in total.',
        'completion_rate' => ':rate% of your appointments have been completed.',
        'monthly_revenue' => 'Total revenue this month: :amount ₺.',
        'top_doctor' => 'Most booked doctor: Dr. :name (:count appointments).',
        'top_doctor_none' => 'There isn\'t enough appointment data yet.',
        'new_patients_week' => ':count new patients registered this week.',
        'next_appointment' => 'Your next appointment is on :date at :time with Dr. :doctor.',
        'next_appointment_none' => 'You don\'t have any upcoming appointments.',
        'appointment_count' => 'You have :count appointments in total.',
        'pending_invoice' => 'You have :count unpaid invoices. To pay, use the "Pay" button next to the relevant visit in the "My Past Visits" tab.',
        'pending_invoice_none' => 'You don\'t have any unpaid invoices.',
        'today_appointments' => 'You have :count appointments today.',
        'next_appointment_doctor' => 'Your next appointment is on :date at :time with patient :patient.',
        'system_overview' => 'The system currently has :patients patients, :doctors doctors, and :pending pending appointments.',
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
    'title' => 'HealthDesk Assistant',
    'placeholder' => 'Type a question...',
    'greeting' => 'Hi! I can answer questions about appointments, prescriptions, lab results, doctor schedules, admin tasks and more.',
    'fallback' => 'I couldn\'t find a direct answer for that. Try asking about appointments, prescriptions, lab results, password, invoices, health profile, language settings, doctor schedule, or admin tasks.',
    'send' => 'Send',
    'typing' => 'Typing...',
    'faqs' => [
        0 => [
            'keywords' => [
                0 => 'book appointment',
                1 => 'how to book',
                2 => 'make an appointment',
                3 => 'new appointment',
            ],
            'answer' => 'To book an appointment, follow these steps:
1. Click "Book Appointment" in the left menu.
2. First choose a department (specialty).
3. Choose one of the doctors in that department.
4. Pick a day, then a time. You can go back to the previous step with "Back" at any point.
5. Confirm with the "Book Appointment" button.
Your appointment is confirmed automatically when you book it and appears on your dashboard as "Confirmed".',
        ],
        1 => [
            'keywords' => [
                0 => 'cancel appointment',
                1 => 'cancel',
            ],
            'answer' => 'To cancel an appointment:
1. Go to your dashboard.
2. Find the card for the appointment you want to cancel.
3. Click "Cancel Appointment" on that card.
The cancellation is applied immediately and your doctor is notified. Completed appointments can\'t be cancelled.',
        ],
        2 => [
            'keywords' => [
                0 => 'appointment status',
                1 => 'what does pending mean',
                2 => 'what does confirmed mean',
                3 => 'status meaning',
            ],
            'answer' => 'Appointment statuses mean the following:
• Confirmed: Your appointment has been created and is final; just arrive at the clinic at the scheduled time.
• Completed: The visit took place; a prescription, invoice or lab result may have been added.
• Cancelled: The appointment was cancelled and is no longer valid.
• No Show: The patient did not attend; in this case new appointments cannot be booked for 7 days.
• Pending: Only seen on older records; it means the appointment was awaiting approval.',
        ],
        3 => [
            'keywords' => [
                0 => 'prescription',
                1 => 'medication',
                2 => 'my medicine',
            ],
            'answer' => 'You can view prescriptions two ways:
1. Click the related appointment card on your dashboard.
2. Or go to "Medical Records" in the sidebar for a full list of all your prescriptions.
Each prescription shows the medicine name, dosage, and usage instructions.',
        ],
        4 => [
            'keywords' => [
                0 => 'lab result',
                1 => 'test result',
                2 => 'laboratory',
            ],
            'answer' => 'To see your lab results:
1. Go to "Medical Records" in the sidebar.
2. Check the "My Lab Results" section, sorted by date.
Results appear automatically once your doctor adds them; some also come with a downloadable PDF report.',
        ],
        5 => [
            'keywords' => [
                0 => 'forgot password',
                1 => 'reset password',
            ],
            'answer' => 'To reset your password:
1. Click "Forgot your password?" on the login page.
2. Enter your registered email.
3. Click the link sent to your email and set a new password.
If you don\'t see the email, check your spam folder.',
        ],
        6 => [
            'keywords' => [
                0 => 'profile',
                1 => 'update my info',
                2 => 'edit profile',
            ],
            'answer' => 'To update your general profile (name, phone, address):
1. Click your profile icon in the top-right.
2. Select "Profile" from the menu.
3. Update and save.
For health details, use the separate "Health Profile" tab instead.',
        ],
        7 => [
            'keywords' => [
                0 => 'health profile',
                1 => 'blood type',
                2 => 'allergy',
                3 => 'chronic condition',
            ],
            'answer' => 'In your health profile you can enter blood type, height/weight, chronic conditions/allergies, current medications, past surgeries, family history, and an emergency contact. Go to "Health Profile" in the sidebar, fill in the form, and save. This helps your doctors assess you more accurately.',
        ],
        8 => [
            'keywords' => [
                0 => 'invoice',
                1 => 'payment',
                2 => 'bill',
            ],
            'answer' => 'When your appointment is completed, your invoice is created automatically based on the doctor’s consultation fee. You can follow your invoices and payment status here:
• In the "My Past Visits" tab, each visit shows either a "Paid" label or a "Pay" button.
• In the "Medical Records" tab, the "My Invoices" section lists all your invoices.
When you click "Pay", the payment screen opens. There you see the total amount, the part SGK covers if you are covered by SGK, and the amount you pay, and you can pay online with your card. You are notified by e-mail when the payment is received.',
        ],
        9 => [
            'keywords' => [
                0 => 'which doctor',
                1 => 'which specialty',
                2 => 'my complaint',
                3 => 'what should i do',
                4 => 'quick assessment',
            ],
            'answer' => 'If you are not sure which specialty to visit, you can use "Quick Assessment":
1. Go to the "Quick Assessment" tab in the left menu.
2. Choose your complaint category: Chest Pain / Pressure, Abdominal Pain, Headache / Neurological Symptoms, Lower Back / Back Pain, General / Unclear Complaints, Child Health (0-18 years), Eye Complaints, Skin Complaints, Ear, Nose & Throat Complaints.
3. Answer the yes/no questions for that category.
4. State how long you have had the complaint and how severe it is.
5. See the recommended specialty, the urgency level, "what to do now" advice, and the doctors in that specialty.
If you answer yes to certain serious signs (for example chest pain spreading to the arm, or sudden vision loss), the result is shown as urgent regardless of your other answers. The result is saved and can be seen by doctors you share an appointment with. This is not a medical diagnosis, only guidance.',
        ],
        10 => [
            'keywords' => [
                0 => 'change language',
                1 => 'switch language',
                2 => 'language settings',
            ],
            'answer' => 'To change the app language, click the language selector in the top-right corner and choose from Turkish, English, German, French, Russian, Arabic, Spanish, Italian, Chinese, or Japanese. Your choice is saved automatically and applies across the whole app.',
        ],
        11 => [
            'keywords' => [
                0 => 'our doctors',
                1 => 'doctor list',
                2 => 'find a doctor',
                3 => 'search doctor',
            ],
            'answer' => 'To see the full list of doctors, go to "Our Doctors" in the sidebar. You can view each doctor\'s specialty, then go straight to booking from there.',
        ],
        12 => [
            'keywords' => [
                0 => 'medical records',
                1 => 'my records',
                2 => 'health history',
            ],
            'answer' => 'The "Medical Records" tab has three sections: My Prescriptions, My Lab Results, and My Invoices — all your health history in one place. A notification badge appears next to the tab when new records are added.',
        ],
        13 => [
            'keywords' => [
                0 => 'notification',
                1 => 'badge',
                2 => 'what does the number mean',
            ],
            'answer' => 'The orange number badge next to "Medical Records" in the sidebar shows how many new prescriptions, lab results, or invoices you haven\'t reviewed yet. It updates once you open the tab.',
        ],
        14 => [
            'keywords' => [
                0 => 'calendar',
                1 => 'add availability',
                2 => 'working hours',
                3 => 'doctor schedule',
            ],
            'answer' => 'Doctors do not set their own working hours; the hours are fixed by the clinic, so you do not need to add availability. To see your appointments:
1. Go to "Weekly Calendar" in the left menu.
2. Use the "Previous Week" and "Next Week" buttons at the top to move between weeks.
3. Click an appointment to open the patient\'s history.
You can see today\'s appointments in the "Today\'s Agenda" section at the top of the page.',
        ],
        15 => [
            'keywords' => [
                0 => 'patient history',
                1 => 'patient details',
                2 => 'summarize with ai',
                3 => 'ai summary',
            ],
            'answer' => 'As a doctor, to see a patient\'s detailed history, click their name from your appointment list. The page shows appointment history and lab results. Click the "Summarize with AI" button in the card at the top of the page to get an automatic summary of their appointment count, prescribed medications, and recent lab results.',
        ],
        16 => [
            'keywords' => [
                0 => 'write prescription',
                1 => 'create prescription',
            ],
            'answer' => 'To write a prescription for a patient, open the relevant appointment\'s detail page and use "Write Prescription". Enter the medicine name, dosage, and usage instructions, then save.',
        ],
        17 => [
            'keywords' => [
                0 => 'add lab result',
                1 => 'enter test result',
            ],
            'answer' => 'To add a patient\'s lab result, go to the relevant appointment\'s detail page and select "Lab Result". Enter the test name, result, and date. The system automatically generates a PDF report and makes it visible to the patient.',
        ],
        18 => [
            'keywords' => [
                0 => 'add patient',
                1 => 'new patient',
            ],
            'answer' => 'In the admin panel, to create a new patient record, go to "Patients" in the sidebar and click "+ Add Patient". Enter their name, email, national ID, birth date, phone, and a temporary password to complete it.',
        ],
        19 => [
            'keywords' => [
                0 => 'add doctor',
                1 => 'new doctor',
            ],
            'answer' => 'In the admin panel, to create a new doctor record, go to "Doctors" in the sidebar and click "+ Add Doctor". Enter their name, email, specialty, and a temporary password to complete it.',
        ],
        20 => [
            'keywords' => [
                0 => 'mark invoice paid',
                1 => 'mark as paid',
                2 => 'admin invoice',
            ],
            'answer' => 'In the admin panel, go to "Appointments", find the invoice column for the relevant appointment, and click "Mark as Paid". This updates the invoice status and reflects it for the patient.',
        ],
        21 => [
            'keywords' => [
                0 => 'logout',
                1 => 'sign out',
                2 => 'log out',
            ],
            'answer' => 'To sign out of your account, click your profile menu in the top-right and select "Logout" from the list.',
        ],
        22 => [
            'keywords' => [
                0 => 'what is healthdesk',
                1 => 'about this site',
                2 => 'what is this for',
            ],
            'answer' => 'HealthDesk is a hospital management platform where patients can book appointments and view prescriptions/lab results, doctors can manage patient care, and admins can manage patient/doctor records and appointments.',
        ],
        23 => [
            'keywords' => [
                0 => 'hello',
                1 => 'hi',
                2 => 'good morning',
                3 => 'good evening',
                4 => 'good afternoon',
            ],
            'answer' => 'Hello! How can I help you? You can ask about appointments, prescriptions, lab results, your health profile, and more.',
        ],
        24 => [
            'keywords' => [
                0 => 'how are you',
                1 => 'how are things',
                2 => 'how is it going',
            ],
            'answer' => 'I\'m doing well, thank you! Ready to answer your questions. How can I help?',
        ],
        25 => [
            'keywords' => [
                0 => 'thank you',
                1 => 'thanks',
                2 => 'appreciate it',
            ],
            'answer' => 'You\'re welcome! Let me know if you have any other questions.',
        ],
        26 => [
            'keywords' => [
                0 => 'goodbye',
                1 => 'bye',
                2 => 'see you',
                3 => 'have a good day',
            ],
            'answer' => 'See you soon! Have a great day.',
        ],
        27 => [
            'keywords' => [
                0 => 'who are you',
                1 => 'are you a robot',
                2 => 'are you ai',
                3 => 'are you a real person',
            ],
            'answer' => 'I\'m HealthDesk\'s digital assistant — not a real person, but I do my best to answer your questions about appointments, health records, and the system.',
        ],
        28 => [
            'keywords' => [
                0 => 'delete my account',
                1 => 'close my account',
                2 => 'cancel my membership',
            ],
            'answer' => 'Patients can delete their own account from the account deletion section of the Profile page. If you have an upcoming appointment, you may need to cancel it first. Doctor and staff accounts are closed by an administrator.',
        ],
        29 => [
            'keywords' => [
                0 => 'change my email',
                1 => 'update my email',
                2 => 'change email address',
            ],
            'answer' => 'You can update your email address from the profile menu in the top right corner — go to "Profile", edit your details, and save.',
        ],
        30 => [
            'keywords' => [
                0 => 'is my data safe',
                1 => 'data security',
                2 => 'privacy policy',
                3 => 'gdpr',
            ],
            'answer' => 'Your data is protected and only accessible to the authorized staff treating you. For more details, check the Privacy Policy page linked at the bottom of the homepage.',
        ],
        31 => [
            'keywords' => [
                0 => 'emergency',
                1 => 'ambulance',
                2 => 'heart attack',
                3 => 'cant breathe',
                4 => 'unconscious',
                5 => 'poisoning',
                6 => 'severe bleeding',
            ],
            'answer' => 'This sounds like an emergency. Please call your local emergency number immediately or go to the nearest emergency room. This assistant cannot help with emergencies, only with questions about the app.',
        ],
        32 => [
            'keywords' => [
                0 => 'i am scared',
                1 => 'i am worried',
                2 => 'i am anxious',
                3 => 'i am nervous',
                4 => 'i am stressed',
            ],
            'answer' => 'It\'s completely normal to feel this way — health concerns affect everyone. Talking openly with your doctor and asking your questions can help ease your worries. I\'d suggest writing down what\'s on your mind before your appointment.',
        ],
        33 => [
            'keywords' => [
                0 => 'you didnt help',
                1 => 'this is terrible',
                2 => 'youre useless',
                3 => 'you dont understand me',
            ],
            'answer' => 'I\'m sorry I couldn\'t give you the answer you needed. Could you try rephrasing your question? If I still can\'t help, I\'d recommend contacting the HealthDesk support team directly.',
        ],
        34 => [
            'keywords' => [
                0 => 'youre great',
                1 => 'you were very helpful',
                2 => 'youre awesome',
                3 => 'youre amazing',
            ],
            'answer' => 'Thank you so much, that made my day! Let me know if there\'s anything else I can help with.',
        ],
        35 => [
            'keywords' => [
                0 => 'is it paid',
                1 => 'how much does it cost',
                2 => 'do i have to pay',
                3 => 'is it free to use',
            ],
            'answer' => 'Using the HealthDesk platform (booking appointments, viewing your records) is free. Consultation and treatment fees are set by your doctor and appear as an invoice after your appointment.',
        ],
        36 => [
            'keywords' => [
                0 => 'i want to talk to a human',
                1 => 'talk to a real person',
                2 => 'customer service',
                3 => 'support team',
            ],
            'answer' => 'I can\'t connect you to a live support agent through this chat right now, but if you type your question here I\'ll do my best to help.',
        ],
        37 => [
            'keywords' => [
                0 => 'two appointments same day',
                1 => 'can i book more than one appointment',
                2 => 'multiple appointments same day',
            ],
            'answer' => 'Yes, you can book appointments with different doctors on the same day. However, you can\'t book a second appointment with the same doctor at the same time slot.',
        ],
        38 => [
            'keywords' => [
                0 => 'i forgot my id',
                1 => 'i didnt bring documents',
                2 => 'do i need id for appointment',
            ],
            'answer' => 'It\'s recommended to bring your ID to your appointment, but since your national ID number is already on file, you can usually still be seen without it — the final decision is up to the clinic.',
        ],
        39 => [
            'keywords' => [
                0 => 'reschedule my appointment',
                1 => 'change the date',
                2 => 'postpone appointment',
                3 => 'move to another time',
            ],
            'answer' => 'There\'s no direct \'reschedule\' feature right now, but you can cancel your current appointment and book a new date/time. Cancelling and rebooking only takes a few seconds.',
        ],
        40 => [
            'keywords' => [
                0 => 'download my prescription',
                1 => 'download pdf',
                2 => 'download the document',
                3 => 'download my invoice',
            ],
            'answer' => 'You can download your prescriptions, invoices, and lab results as PDFs. Just go to "Medical Records", find the record, and click the download icon.',
        ],
        41 => [
            'keywords' => [
                0 => 'book for my family',
                1 => 'appointment for my child',
                2 => 'book for my parent',
                3 => 'appointment on someone elses behalf',
            ],
            'answer' => 'Since each account belongs to one person, you can\'t book appointments for family members from the same account. They\'ll need their own separate account.',
        ],
        42 => [
            'keywords' => [
                0 => 'doctor didnt show up',
                1 => 'doctor cancelled',
                2 => 'what if the doctor cancels',
            ],
            'answer' => 'If your doctor cancels the appointment, it automatically moves to "Cancelled" status and you\'ll be notified. You can then browse the doctors list to book a new one.',
        ],
        43 => [
            'keywords' => [
                0 => 'tell me a joke',
                1 => 'say something funny',
                2 => 'make me laugh',
            ],
            'answer' => 'Why don\'t doctors ever play cards? Because they\'re always checking on their patients! 😄 Now, seriously — how can I help you?',
        ],
        44 => [
            'keywords' => [
                0 => 'whats the weather',
                1 => 'is it going to rain',
                2 => 'weather today',
            ],
            'answer' => 'I\'m afraid I don\'t know about the weather, I only handle your health appointments! But I\'d say bring an umbrella just in case on your way there.',
        ],
        45 => [
            'keywords' => [
                0 => 'appointment reminder',
                1 => 'remind me',
                2 => 'so i dont forget',
            ],
            'answer' => 'You\'ll automatically get a notification to your registered email whenever an appointment is created or its status changes. You can also check all your appointments anytime from your dashboard.',
        ],
        46 => [
            'keywords' => [
                0 => 'sgk',
                1 => 'insurance',
                2 => 'national insurance',
                3 => 'how much does sgk cover',
                4 => 'insurance coverage',
                5 => 'am i covered',
            ],
            'answer' => 'If you are covered by SGK, the part SGK pays is calculated automatically when your doctor issues an invoice. On the payment screen you see the total amount, the SGK coverage and the amount you pay separately.
Your SGK status is shown on the "Health Profile" page with the "Covered by SGK" or "Not Covered by SGK" badge. Only an administrator can update it, so contact the clinic if it needs to change.
If you are not covered by SGK, the full amount is billed to you.',
        ],
    ],
];
