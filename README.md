# HealthDesk

[![Web tests](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/web.yml/badge.svg)](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/web.yml) [![Mobile tests](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/mobil.yml/badge.svg)](https://github.com/ERENBAYSAL/healthdesk/actions/workflows/mobil.yml)

**Language:** English | [Türkçe](README.tr.md)

**Appointment and patient management for a private hospital.** Patients book appointments and follow their health records, doctors run a visit from a single screen, and reception and administration handle the rest of the hospital. The Flutter mobile app used by patients talks to the same API. Built as a portfolio project.

| Folder | Contents | Built with |
|---|---|---|
| [`web/`](web) | Web application, REST API and database | Laravel 13, Blade, Tailwind CSS, Alpine.js |
| [`mobil/`](mobil) | Patient app (iOS and Android), README in Turkish | Flutter |

![Home page](web/docs/screenshots/01-ana-sayfa.jpg)

| Patient dashboard | Booking |
|---|---|
| ![Patient dashboard](web/docs/screenshots/02-hasta-paneli.jpg) | ![Booking](web/docs/screenshots/03-randevu-al.jpg) |
| **Doctor dashboard** | **Health tracking** |
| ![Doctor dashboard](web/docs/screenshots/04-doktor-paneli.jpg) | ![Health tracking](web/docs/screenshots/07-takiplerim.jpg) |
| **Administrator dashboard** | **Dark theme** |
| ![Administrator dashboard](web/docs/screenshots/05-yonetici-paneli.jpg) | ![Dark theme](web/docs/screenshots/06-koyu-tema.jpg) |

**Mobile app (patients only)**

![Mobile app (patients only)](web/docs/screenshots/mobil.jpg)

All people, accounts, clinical data and photos are fictional. The doctor photos are AI-generated and do not show real people.

## Features

**Patients**
- Booking on one page: specialty, doctor, day and time, with a summary of the choices beside it
- Quick assessment (triage): 9 complaint categories, category-specific questions, "red flag" answers that force an urgent result, urgency scoring, and "what to do now" guidance
- Health profile, past visits, invoices and a card payment screen with a live card preview
- Medical records: prescriptions, lab results, and imaging previews (ECG, chest X-ray, MRI samples)
- Health tracking: home blood pressure, blood sugar and weight readings with charts, plus the change of repeated lab tests over time
- Medicine times taken from the prescription, a daily check list and in-app reminders
- "Will you come?" question the day before an appointment; a "no" frees the slot for the waitlist
- Parents add their children and book, see records and get notifications for them from their own account
- Data access page: the patient chooses which doctor sees the whole history
- A waitlist for full time slots and an overview of their own care history

**Doctors**
- Weekly calendar and today's agenda
- One-page visit screen: history, note, prescription and follow-up appointment, saved together when the visit is finished
- Patient list with search, and a follow-up list of patients whose latest home reading is out of range (only those who share their history)
- Reusable note and prescription templates, and a warning when a medicine matches the patient's allergy note
- Statistics: visits and new patients by month, busiest hours and days, no-show rate, common diagnoses
- Patient history with a summary panel, prescriptions, lab results (PDF reports) and invoices
- Invoices are split automatically into the part covered by national insurance (SGK) and the part the patient pays

**Reception staff**
- Registers patients, books and cancels appointments, and records payments made at the clinic

**Administrators**
- Patient, doctor, staff, appointment and payment management; doctor time off and holidays
- Soft delete with a trash page
- Dashboard with revenue, SGK coverage, quick-assessment statistics and a system summary
- Excel, CSV and PDF reports, an audit log, and a system status page (errors, backups, scheduled tasks)

**General**
- 10 languages: Turkish, English, German, French, Russian, Arabic, Spanish, Italian, Chinese, Japanese
- Fixed clinic hours (Monday to Friday, 08:00 to 18:00), configurable in `web/config/clinic.php`
- E-mails: appointment status, invoice issued, payment received, welcome, and a reminder sent about 24 hours before an appointment
- Built-in assistant that answers appointment, lab, prescription and invoice questions from the user's own data, finds doctors' free slots and suggests a department for a complaint
- Responsive layout for phones and tablets, light and dark theme

## Tech stack

| Area | Used |
|---|---|
| Back end | PHP 8.5, Laravel 13, Laravel Sanctum |
| Front end | Blade, Tailwind CSS, Alpine.js, Vite |
| Database | SQLite or MySQL 8 (the tests run on both) |
| Mobile | Flutter, Riverpod, go_router |
| Quality | PHPUnit, Larastan, Pint, Playwright, GitHub Actions |

## How it works

```mermaid
flowchart LR
    M["Patient<br>Flutter app"] -->|REST API| A["Laravel 13"]
    W["Patient, doctor, staff, administrator<br>web"] --> A
    A --> S["Business rules<br>web/app/Support"]
    S --> V[("SQLite / MySQL")]
    Z["Scheduled tasks<br>reminders, backup, waitlist"] --> S
    S --> K["Queue<br>e-mails"]
```

## Main problems solved

| Problem | Solution |
|---|---|
| Two people book the same slot at the same moment | The slot is checked under a lock inside a transaction, and a unique rule in the database rejects the second request. |
| The database file leaks | Health texts are stored encrypted and are only readable inside the application. |
| A patient does not want every doctor to see the history | The patient chooses which doctor sees the whole history. |
| A parent acts for a child | Only for their own minor child, from their own session. |
| Malicious code is injected into a page | The content security policy (CSP) runs only scripts that carry the key of that response. |
| A patient cannot come | They are asked a day before; a "no" opens the slot to the waitlist. |

## Getting started

Docker is the easiest way; no PHP, MySQL or Node installation is needed:

```bash
cd web
docker compose up --build -d
```

Then open http://localhost:8090. Details (in Turkish): [docs/DOCKER.md](web/docs/DOCKER.md)

Without Docker you need PHP 8.4.1 or newer, Composer and Node.js:

```bash
git clone https://github.com/ERENBAYSAL/healthdesk.git
cd healthdesk/web
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
php artisan storage:link
npm install
npm run build
php artisan serve
```

Then open http://127.0.0.1:8000. For frontend development use `npm run dev` instead of `npm run build`.

`php artisan migrate:fresh --seed` loads the demo data described below. It deletes everything in the database, so use it only on a fresh install.

E-mails are written to `storage/logs/laravel.log` (`MAIL_MAILER=log`). The reminder e-mails, medicine reminders and attendance questions are sent by scheduled tasks; to run them locally keep `php artisan schedule:work` open in a second terminal.

## Demo accounts

The password for every account is `demo1234`.

| Role | E-mail | Notes |
|---|---|---|
| Administrator | `admin@healthdesk.test` | Full overview and management |
| Reception staff | `derya.aslan@healthdesk.test` | Registers patients, books and cancels appointments, records payments made at the clinic |
| Doctor | `ayse.yilmaz@healthdesk.test` | Cardiology, with upcoming appointments |
| Patient | `ahmet.yildirim@healthdesk.test` | SGK-covered; has an unpaid invoice, imaging results and several visits |
| Patient | `selma.korkmaz@healthdesk.test` | Not SGK-covered; has an unpaid invoice and a waitlist entry |

The other doctors follow the same pattern (`mehmet.kaya`, `zeynep.demir`, `ali.sahin`, `elif.celik`, `can.aydin`, `burak.ozturk`, `selin.arslan`, `kerem.yildiz`, `deniz.koc`, `merve.polat`, `ece.yildirim`, `asli.erdem`, `hakan.aksoy`, `nazli.gunes`, `tolga.ucar`, `irem.sezer`, `levent.bas`, `onur.tekin`, `gizem.akin` followed by `@healthdesk.test`). Three more patients exist (`emre.aksoy`, `zeynep.kurt`, `can.bozkurt`).

## A quick tour

1. Sign in as **Ahmet** and open "Past visits": one invoice is unpaid. Pay it on the payment screen with the card `4242 4242 4242 4242`, any future expiry date and any CVV. Nothing is charged.
2. Open "Medical records" to see prescriptions, lab results and the imaging previews.
3. Run a quick assessment, for example chest pain that spreads to the arm: the result is urgent whatever the other answers are.
4. Book an appointment. Only weekdays between 08:00 and 18:00 can be chosen.
5. Sign in as **Dr. Ayşe Yılmaz**: open the weekly calendar, then a patient's history and the summary panel. A completed visit without an invoice can have one issued, and the SGK split is calculated automatically.
6. Sign in as the **administrator** and look at the dashboard, payments and the trash page.
7. Switch the language and the light / dark theme from the top right.

## Tests

```bash
cd web
php artisan test              # 700 tests
vendor/bin/phpstan analyse    # static analysis
vendor/bin/pint --test        # code style
npx playwright test           # real browser tests
```

GitHub Actions is set up to run these on every change, together with a security audit of the packages and the Docker setup. The mobile app has 216 tests of its own.

API reference: [docs/openapi.json](web/docs/openapi.json)

## Notes and known limitations

- **Payments are a simulation.** The card number is validated (16 digits, Luhn check, expiry date) but no payment provider is involved, nothing is charged, and only the last four digits are stored.
- **Not medical advice.** The quick-assessment questions, the urgency rules, and the privacy and terms texts have not been reviewed by a clinician or a lawyer.
- **The "AI" features are rule-based.** The summary panels are generated from the data with templates, and the assistant interprets questions on the server with its own rules (`web/app/Support/Assistant`). No language model is involved and no health data leaves the server.
- **Translations were produced with AI assistance** and have not been reviewed by native speakers. The assistant understands dates, free-slot questions and complaints best in Turkish and English. Arabic right-to-left support is partial.
- E-mails use the language of the session that triggers them; the scheduled reminders use the default language.
- National insurance defaults (70% coverage, capped at 1,000 TRY) are constants in the `Invoice` model.

## License

All rights reserved. The code is shared for review only and may not be used, copied or distributed without permission. See [LICENSE](LICENSE).
