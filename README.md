# Locavia - Plan Laravel de A a Z

Ce document regroupe le plan Laravel pedagogique adapte au frontend actuel du projet Locavia. Il sert de guide d'apprentissage progressif. Le frontend Vue/Vite existe deja ; le backend Laravel sera construit progressivement et remplacera les donnees de demonstration, les faux appels et la session admin temporaire.

## 1. Etat actuel du projet

Le workspace contient actuellement :

- `frontend/` : application Vue 3, Vite, Vue Router, Pinia et Tailwind.
- `frontend/src/data/vehicules.js` : catalogue local de 16 vehicules.
- `frontend/src/pages/Reservation.vue` : formulaire de reservation.
- `frontend/src/pages/Louer.vue` : formulaire de location.
- `frontend/src/pages/PageContact.vue` : formulaire de contact.
- `frontend/src/magasins/useAdminStore.js` : store admin et donnees de demonstration.
- `frontend/src/pages/admin/` : dashboard, gestion des vehicules, demandes et detail.
- `frontend/src/router/adminRoutes.js` : routes admin.

Le backend Laravel n'existe pas encore. Il n'y a actuellement ni migration, ni modele Laravel, ni route serveur, ni schema SQL Laravel.

Le frontend utilise encore temporairement :

- une session admin de demonstration dans `sessionStorage` ;
- des vehicules locaux ;
- des demandes fictives ;
- des statistiques generees cote frontend ;
- des appels Axios vers des endpoints qui ne sont pas encore fournis ;
- des confirmations locales pour les reservations, locations et messages contact.

Laravel devra remplacer progressivement ces elements par une vraie base de donnees, une API, une authentification, des permissions, des emails et des statistiques fiables.

---

## 2. Architecture generale

```text
location_voitures/
├── frontend/
└── backend/
```

- `frontend/` : interface client et interface admin Vue.
- `backend/` : API Laravel, base de donnees, authentification, emails et regles metier.

Le frontend ne doit pas etre la source de verite pour :

- les prix definitifs ;
- les disponibilites ;
- les revenus ;
- les permissions ;
- les demandes enregistrees ;
- les chevauchements de dates ;
- les emails ;
- les fichiers images persistants.

---

## 3. Arborescence Laravel complete

```text
backend/
├── app/
│   ├── Console/
│   ├── Exceptions/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── VehicleController.php
│   │   │   │   ├── ReservationController.php
│   │   │   │   ├── RentalController.php
│   │   │   │   ├── ContactMessageController.php
│   │   │   │   └── AdminDashboardController.php
│   │   │   └── Controller.php
│   │   ├── Requests/
│   │   │   ├── LoginRequest.php
│   │   │   ├── StoreVehicleRequest.php
│   │   │   ├── UpdateVehicleRequest.php
│   │   │   ├── StoreReservationRequest.php
│   │   │   ├── StoreRentalRequest.php
│   │   │   ├── StoreContactMessageRequest.php
│   │   │   └── ReplyContactMessageRequest.php
│   │   └── Resources/
│   │       ├── VehicleResource.php
│   │       ├── ReservationResource.php
│   │       ├── RentalResource.php
│   │       ├── CustomerResource.php
│   │       └── ContactMessageResource.php
│   │
│   ├── Models/
│   │   ├── User.php
│   │   ├── Vehicle.php
│   │   ├── VehicleImage.php
│   │   ├── VehicleOption.php
│   │   ├── Customer.php
│   │   ├── Reservation.php
│   │   ├── Rental.php
│   │   └── ContactMessage.php
│   │
│   ├── Policies/
│   │   ├── VehiclePolicy.php
│   │   ├── ReservationPolicy.php
│   │   └── ContactMessagePolicy.php
│   │
│   ├── Notifications/
│   │   ├── NewReservationNotification.php
│   │   ├── NewContactMessageNotification.php
│   │   ├── ReservationApprovedNotification.php
│   │   └── ReservationRejectedNotification.php
│   │
│   ├── Mail/
│   │   ├── ReservationReceivedMail.php
│   │   ├── ReservationApprovedMail.php
│   │   ├── ReservationRejectedMail.php
│   │   ├── ContactMessageReceivedMail.php
│   │   └── AdminReplyMail.php
│   │
│   ├── Services/
│   │   ├── PricingService.php
│   │   ├── VehicleAvailabilityService.php
│   │   ├── ReservationService.php
│   │   ├── RentalService.php
│   │   ├── DashboardStatsService.php
│   │   └── MailReplyService.php
│   │
│   └── Enums/
│       ├── VehicleStatus.php
│       ├── ReservationStatus.php
│       ├── RentalStatus.php
│       └── ContactMessageStatus.php
│
├── bootstrap/
│   └── app.php
│
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cors.php
│   ├── database.php
│   ├── filesystems.php
│   ├── mail.php
│   ├── sanctum.php
│   ├── services.php
│   └── locavia.php
│
├── database/
│   ├── factories/
│   │   ├── VehicleFactory.php
│   │   ├── CustomerFactory.php
│   │   ├── ReservationFactory.php
│   │   └── RentalFactory.php
│   ├── migrations/
│   │   ├── create_users_table.php
│   │   ├── create_vehicles_table.php
│   │   ├── create_vehicle_images_table.php
│   │   ├── create_vehicle_options_table.php
│   │   ├── create_customers_table.php
│   │   ├── create_reservations_table.php
│   │   ├── create_rentals_table.php
│   │   └── create_contact_messages_table.php
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── AdminUserSeeder.php
│       ├── VehicleSeeder.php
│       └── DemoReservationSeeder.php
│
├── public/
├── resources/
│   └── views/
│       └── emails/
│           ├── reservation-received.blade.php
│           ├── reservation-approved.blade.php
│           ├── reservation-rejected.blade.php
│           ├── contact-received.blade.php
│           └── admin-reply.blade.php
│
├── routes/
│   ├── api.php
│   ├── web.php
│   ├── console.php
│   └── channels.php
│
├── storage/
│   └── app/
│       └── public/
│           └── vehicles/
│
├── tests/
│   ├── Feature/
│   │   ├── AuthTest.php
│   │   ├── VehicleApiTest.php
│   │   ├── ReservationApiTest.php
│   │   ├── RentalApiTest.php
│   │   ├── ContactMessageTest.php
│   │   └── AdminDashboardTest.php
│   └── Unit/
│       ├── PricingServiceTest.php
│       ├── AvailabilityServiceTest.php
│       └── DashboardStatsServiceTest.php
│
├── .env
├── .env.example
├── artisan
├── composer.json
└── README.md
```

---

## 4. Role de chaque dossier et fichier

### `app/`

Contient le coeur applicatif Laravel : modeles, controleurs, validation, services, emails, notifications et permissions.

### `app/Models/`

Chaque modele represente une table et ses relations Eloquent.

- `User.php` : utilisateurs et administrateurs.
- `Vehicle.php` : voitures.
- `VehicleImage.php` : photos des voitures.
- `VehicleOption.php` : options disponibles.
- `Customer.php` : clients.
- `Reservation.php` : demandes de reservation.
- `Rental.php` : locations confirmees et actives.
- `ContactMessage.php` : messages de la page Contact.

### `app/Http/Controllers/Api/`

Reçoit les requetes HTTP du frontend et retourne du JSON.

- `AuthController.php` : login, logout, utilisateur courant.
- `VehicleController.php` : catalogue public et CRUD admin.
- `ReservationController.php` : demandes, acceptation, rejet.
- `RentalController.php` : locations, retours et retards.
- `ContactMessageController.php` : messages et reponses admin.
- `AdminDashboardController.php` : statistiques et graphiques.

### `app/Http/Requests/`

Valide les donnees entrantes avant le controleur.

Exemples :

- email valide ;
- dates obligatoires ;
- date de fin apres date de debut ;
- prix positif ;
- vehicule existant ;
- statut autorise ;
- fichier image valide.

### `app/Http/Resources/`

Transforme les modeles Laravel en JSON stable pour Vue.

Cela permet de garder les noms frontend voulus, par exemple :

```json
{
  "id": 1,
  "nom": "Toyota Corolla",
  "marque": "Toyota",
  "prix": 48,
  "sieges": 5,
  "couleur": "Blanc",
  "disponibilite": true,
  "image": "https://..."
}
```

### `app/Services/`

Contient la logique metier reutilisable.

- `PricingService.php` : prix journalier, options et remises.
- `VehicleAvailabilityService.php` : disponibilite et chevauchements.
- `ReservationService.php` : creation et traitement d'une demande.
- `RentalService.php` : demarrage, retour et retard.
- `DashboardStatsService.php` : revenus, demandes et occupation.
- `MailReplyService.php` : reponses envoyees par l'admin.

### `app/Policies/`

Controle les autorisations : qui peut voir, modifier, supprimer ou accepter.

### `app/Mail/`

Contient les classes d'emails Laravel. Commencer par le mailer Laravel natif, pas PHPMailer.

### `app/Notifications/`

Notifications reutilisables par email, base ou autres canaux.

### `app/Enums/`

Centralise les statuts techniques pour eviter les melanges entre anglais et francais.

### `config/`

Configuration de Laravel, de la base, du mail, du stockage, de CORS, de Sanctum et de Locavia.

### `config/locavia.php`

Configuration metier de ton projet :

```php
return [
    'admin_email' => env('ADMIN_EMAIL'),
    'currency' => env('APP_CURRENCY', 'EUR'),
    'weekly_discount' => env('WEEKLY_DISCOUNT', 0.10),
    'monthly_discount' => env('MONTHLY_DISCOUNT', 0.20),
    'reservation_expiration_hours' => env(
        'RESERVATION_EXPIRATION_HOURS',
        24
    ),
];
```

`.env` correspondant :

```env
ADMIN_EMAIL=admin@locavia.test
APP_CURRENCY=EUR
WEEKLY_DISCOUNT=0.10
MONTHLY_DISCOUNT=0.20
RESERVATION_EXPIRATION_HOURS=24
```

### `database/`

Contient migrations, seeders et factories.

- migrations : structure des tables ;
- seeders : donnees initiales ;
- factories : fausses donnees de tests.

### `resources/views/emails/`

Contient le HTML des emails envoyes par Laravel.

### `routes/api.php`

Contient les routes consommees par Vue.

### `storage/app/public/vehicles/`

Contient les images persistantes des vehicules.

### `storage/logs/laravel.log`

Contient les erreurs et les emails en mode test.

### `tests/`

Teste les regles metier, l'API, l'authentification, le prix, la disponibilite et le dashboard.

---

## 5. Modele de donnees

### Table `users`

```text
id
name
email
password
role
created_at
updated_at
```

Roles possibles :

```text
admin
manager
agent
```

### Table `vehicles`

Le modele unique doit remplacer les incoherences actuelles : `prix`, `prix_jour`, `disponibilite`, `disponible`, `status` et `statut`.

```text
id
name
brand
model
version
year
vin
sku
body_type
fuel_type
transmission
seats
doors
color
mileage_km
consumption
range_km
trunk_volume
power
daily_price
description
status
maintenance_reason
warranty_months
created_at
updated_at
```

Statuts vehicule :

```text
available
reserved
rented
maintenance
sold
retired
```

Ne pas stocker plusieurs verites concurrentes comme `disponible`, `disponibilite`, `status` et `statut`. Le statut serveur doit etre la source de verite.

### Table `vehicle_images`

```text
id
vehicle_id
path
alt_text
sort_order
created_at
updated_at
```

### Table `vehicle_options`

```text
id
name
label
daily_price
created_at
updated_at
```

Options possibles :

```text
gps
child_seat
booster_seat
air_conditioning
extra_seat
```

### Table `customers`

```text
id
full_name
email
phone
address
created_at
updated_at
```

### Table `reservations`

```text
id
customer_id
vehicle_id
start_date
end_date
start_time
end_time
pickup_location
notes
duration_days
daily_price
discount_rate
estimated_total
status
rejection_reason
responded_at
email_replied_at
created_at
updated_at
```

Statuts :

```text
pending
approved
rejected
cancelled
completed
```

### Table `rentals`

```text
id
reservation_id
customer_id
vehicle_id
started_at
expected_return_at
returned_at
daily_price
total_amount
status
created_at
updated_at
```

Statuts :

```text
scheduled
active
returned
late
cancelled
```

### Table `contact_messages`

```text
id
name
email
phone
subject
message
status
admin_reply
replied_at
created_at
updated_at
```

Statuts :

```text
new
in_progress
replied
closed
```

---

## 6. Endpoints API attendus

### Authentification

```text
POST /api/login
POST /api/logout
GET  /api/me
```

### Catalogue public

```text
GET /api/vehicules
GET /api/vehicules/{vehicle}
GET /api/vehicules/{vehicle}/availability
```

Filtres attendus :

- marque ;
- modele ;
- type ;
- couleur ;
- carburant ;
- nombre de sieges ;
- disponibilite.

### Demandes publiques

```text
POST /api/reservations
POST /api/locations
POST /api/contact
POST /api/pricing/quote
```

Le serveur devra :

- valider les dates ;
- verifier la disponibilite ;
- detecter les chevauchements ;
- recalculer le tarif ;
- enregistrer la demande ;
- envoyer les notifications.

### Administration des vehicules

```text
GET    /api/admin/vehicules
POST   /api/admin/vehicules
GET    /api/admin/vehicules/{vehicle}
PATCH  /api/admin/vehicules/{vehicle}
DELETE /api/admin/vehicules/{vehicle}
PATCH  /api/admin/vehicules/{vehicle}/availability
GET    /api/admin/vehicules/{vehicle}/liens
POST   /api/admin/vehicules/{vehicle}/images
DELETE /api/admin/vehicules/{vehicle}/images/{image}
```

### Administration des demandes

```text
GET  /api/admin/reservations
GET  /api/admin/reservations/{request}
POST /api/admin/reservations/{request}/accepter
POST /api/admin/reservations/{request}/rejeter
```

Le rejet accepte :

```json
{
  "motif": "Vehicule indisponible sur cette periode"
}
```

### Dashboard

```text
GET /api/admin/stats
GET /api/admin/stats/revenue
GET /api/admin/stats/requests
GET /api/admin/returns
```

Reponse minimale attendue :

```json
{
  "totalVoitures": 0,
  "enLocation": 0,
  "reserves": 0,
  "clientsActifs": 0,
  "disponibles": 0,
  "indisponibles": 0,
  "revenusLocations": 0,
  "revenusReservations": 0,
  "revenusTotal": 0,
  "demandesEnAttente": 0
}
```

---

## 7. Installation Laravel

Verifier les outils :

```bash
php -v
composer --version
node --version
npm --version
```

Creer le backend depuis la racine :

```bash
cd C:\Users\HP\Desktop\PROJETS\location_voitures
composer create-project laravel/laravel backend
cd backend
php artisan --version
php artisan about
php artisan serve
```

Laravel sera disponible sur :

```text
http://127.0.0.1:8000
```

Installer l'API Laravel :

```bash
php artisan install:api
```

Installer ensuite les migrations :

```bash
php artisan migrate
```

---

## 8. Base de donnees

Creer MySQL :

```sql
CREATE DATABASE location_voitures
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;
```

`.env` Laravel :

```env
APP_NAME=Locavia
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=location_voitures
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:5173

MAIL_MAILER=log
MAIL_HOST=127.0.0.1
MAIL_PORT=2525
MAIL_USERNAME=null
MAIL_PASSWORD=null
MAIL_FROM_ADDRESS="noreply@locavia.test"
MAIL_FROM_NAME="${APP_NAME}"
```

Pour apprendre, commence avec :

```env
MAIL_MAILER=log
```

Les emails seront ecrits dans les logs au lieu d'etre envoyes. Tu pourras ensuite configurer Gmail SMTP, Brevo, Mailgun ou Amazon SES.

---

## 9. Authentification admin

Le frontend utilise actuellement une session de demonstration dans `sessionStorage` avec la cle `locavia_admin_session`. Laravel devra la remplacer par Sanctum.

Commandes :

```bash
php artisan install:api
php artisan make:controller Api/AuthController
php artisan make:request LoginRequest
php artisan make:middleware EnsureAdmin
```

Fonctions a construire :

```text
login()
logout()
me()
```

La protection doit exister :

- dans le frontend avec une garde de route ;
- dans Laravel avec `auth:sanctum` ;
- sur chaque endpoint admin ;
- avec reponses `401` et `403`.

Creer un utilisateur admin :

```bash
php artisan make:seeder AdminUserSeeder
php artisan db:seed --class=AdminUserSeeder
```

Pour generer un hash dans Tinker :

```bash
php artisan tinker
```

Puis :

```php
Hash::make('mot-de-passe-test')
```

Quitter :

```php
exit
```

---

## 10. Migrations, modeles et seeders

Creer les modeles :

```bash
php artisan make:model Vehicle -m
php artisan make:model VehicleImage -m
php artisan make:model VehicleOption -m
php artisan make:model Customer -m
php artisan make:model Reservation -m
php artisan make:model Rental -m
php artisan make:model ContactMessage -m
```

Creer les factories :

```bash
php artisan make:factory VehicleFactory
php artisan make:factory CustomerFactory
php artisan make:factory ReservationFactory
php artisan make:factory RentalFactory
```

Creer les seeders :

```bash
php artisan make:seeder AdminUserSeeder
php artisan make:seeder VehicleSeeder
php artisan make:seeder DemoReservationSeeder
```

Commandes migration :

```bash
php artisan migrate
php artisan migrate:rollback
php artisan migrate:fresh
php artisan migrate:fresh --seed
php artisan db:seed
php artisan db:seed --class=VehicleSeeder
```

Attention : `migrate:fresh` supprime toutes les tables. Uniquement en developpement.

Le `VehicleSeeder` pourra reprendre les donnees de `frontend/src/data/vehicules.js`.

---

## 11. Controleurs, Requests et Resources

Creer les controleurs :

```bash
php artisan make:controller Api/AuthController
php artisan make:controller Api/VehicleController --api
php artisan make:controller Api/ReservationController
php artisan make:controller Api/RentalController
php artisan make:controller Api/ContactMessageController
php artisan make:controller Api/AdminDashboardController
```

Creer les validations :

```bash
php artisan make:request StoreVehicleRequest
php artisan make:request UpdateVehicleRequest
php artisan make:request StoreReservationRequest
php artisan make:request StoreRentalRequest
php artisan make:request StoreContactMessageRequest
php artisan make:request ReplyContactMessageRequest
```

Creer les Resources :

```bash
php artisan make:resource VehicleResource
php artisan make:resource ReservationResource
php artisan make:resource RentalResource
php artisan make:resource ContactMessageResource
```

Les Requests valideront notamment :

- nom ;
- email ;
- telephone ;
- dates ;
- disponibilite ;
- prix ;
- vehicule existant ;
- photo valide.

---

## 12. Services metier

Creer les services :

```bash
php artisan make:class Services/PricingService
php artisan make:class Services/VehicleAvailabilityService
php artisan make:class Services/ReservationService
php artisan make:class Services/RentalService
php artisan make:class Services/DashboardStatsService
php artisan make:class Services/MailReplyService
```

### `PricingService`

Centralise :

- prix journalier ;
- options ;
- remise semaine ;
- remise mois ;
- prix total.

### `VehicleAvailabilityService`

Verifie :

- statut du vehicule ;
- periode libre ;
- chevauchements ;
- maintenance ;
- retour du vehicule.

### `ReservationService`

1. valide le client ;
2. verifie la voiture ;
3. verifie les dates ;
4. calcule le prix ;
5. enregistre la demande ;
6. envoie les notifications.

### `RentalService`

Gere :

- demarrage ;
- retour prevu ;
- retour reel ;
- retard ;
- montant final ;
- changement de disponibilite.

### `DashboardStatsService`

Calcule :

- vehicules disponibles ;
- vehicules indisponibles ;
- locations en cours ;
- reservations en attente ;
- retours proches ;
- revenus locations ;
- revenus reservations ;
- revenus totaux ;
- demandes par jour ;
- taux d'occupation.

---

## 13. Emails et reponses admin

Creer les Mailables :

```bash
php artisan make:mail ReservationReceivedMail
php artisan make:mail ReservationApprovedMail
php artisan make:mail ReservationRejectedMail
php artisan make:mail ContactMessageReceivedMail
php artisan make:mail AdminReplyMail
```

Fonctionnement reservation :

1. la demande est enregistree ;
2. l'admin recoit une notification ;
3. le client recoit un accuse de reception ;
4. la demande apparait dans le dashboard ;
5. l'admin accepte ou refuse ;
6. le client recoit la decision.

Fonctionnement contact :

1. le message est enregistre ;
2. il apparait dans le dashboard ;
3. l'admin peut repondre depuis le dashboard ;
4. la reponse est sauvegardee ;
5. le client recoit l'email de reponse ;
6. le message passe a `replied`.

L'etat `email_replied_at` ou `replied_at` permettra d'eviter de repondre deux fois au meme client.

Commencer avec :

```env
MAIL_MAILER=log
```

Ne commence pas par PHPMailer. Dans Laravel, commence avec :

- Mailables ;
- Notifications ;
- Jobs ;
- Queues.

---

## 14. Tests Laravel

Creer les tests :

```bash
php artisan make:test AuthTest
php artisan make:test VehicleApiTest
php artisan make:test ReservationApiTest
php artisan make:test RentalApiTest
php artisan make:test ContactMessageTest
php artisan make:test AdminDashboardTest
php artisan make:test PricingServiceTest --unit
php artisan make:test AvailabilityServiceTest --unit
php artisan make:test DashboardStatsServiceTest --unit
```

Tester :

- login admin ;
- acces refuse sans authentification ;
- affichage des vehicules ;
- vehicule indisponible impossible a reserver ;
- dates invalides refusees ;
- prix correctement calcule ;
- demande enregistree ;
- acceptation et rejet ;
- email genere ;
- statistiques correctes ;
- suppression reservee a l'admin.

Lancer les tests :

```bash
php artisan test
```

---

## 15. Commandes Laravel a retenir

```bash
php artisan serve
php artisan about
php artisan route:list
php artisan route:list --path=api
php artisan migrate
php artisan migrate:rollback
php artisan migrate:fresh --seed
php artisan db:seed
php artisan optimize:clear
php artisan storage:link
php artisan test
php artisan tinker
```

Creer un modele et sa migration :

```bash
php artisan make:model Vehicle -m
```

Creer un controleur :

```bash
php artisan make:controller Api/VehicleController --api
```

Creer une migration :

```bash
php artisan make:migration create_vehicles_table
```

Creer un seeder :

```bash
php artisan make:seeder VehicleSeeder
```

Creer un middleware :

```bash
php artisan make:middleware EnsureAdmin
```

Creer une notification :

```bash
php artisan make:notification ReservationApprovedNotification
```

Creer un job :

```bash
php artisan make:job SendReservationNotification
```

---

## 16. Ordre pedagogique A a Z

Ne code pas tout le backend d'un coup.

### Phase 1 - Installation et decouverte

```bash
composer create-project laravel/laravel backend
cd backend
php artisan about
php artisan serve
php artisan route:list
```

A comprendre :

- structure Laravel ;
- `.env` ;
- routes ;
- controleurs ;
- reponses JSON ;
- migrations.

### Phase 2 - Premier endpoint

```bash
php artisan make:controller Api/HealthController
```

Controleur :

```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;

class HealthController extends Controller
{
    public function __invoke()
    {
        return response()->json([
            'success' => true,
            'message' => 'API Locavia operationnelle',
        ]);
    }
}
```

Route dans `routes/api.php` :

```php
use App\Http\Controllers\Api\HealthController;

Route::get('/health', HealthController::class);
```

Tester :

```text
http://127.0.0.1:8000/api/health
```

Cet exercice apprend :

- namespace ;
- controleur ;
- route ;
- reponse JSON ;
- prefixe `/api`.

### Phase 3 - Catalogue vehicules

```bash
php artisan make:model Vehicle -m
php artisan make:controller Api/VehicleController --api
php artisan make:resource VehicleResource
php artisan make:seeder VehicleSeeder
php artisan migrate
php artisan db:seed --class=VehicleSeeder
```

Objectif :

```text
GET /api/vehicules
GET /api/vehicules/{id}
```

Puis remplacer progressivement dans Vue :

```js
import vehiculesData from '../data/vehicules.js';
```

par un appel Axios Laravel.

### Phase 4 - Reservations

```bash
php artisan make:model Customer -m
php artisan make:model Reservation -m
php artisan make:controller Api/ReservationController
php artisan make:request StoreReservationRequest
php artisan make:resource ReservationResource
```

Objectif :

```text
POST /api/reservations
GET /api/admin/reservations
POST /api/admin/reservations/{id}/accepter
POST /api/admin/reservations/{id}/rejeter
```

A apprendre :

- validation ;
- relations Eloquent ;
- statuts ;
- transactions ;
- erreurs API.

### Phase 5 - Disponibilite et tarification

Creer `PricingService` et `VehicleAvailabilityService`.

Objectif :

- empecher deux reservations sur la meme periode ;
- verifier les dates ;
- appliquer les remises ;
- verifier le statut ;
- calculer le prix serveur.

### Phase 6 - Authentification admin

```bash
php artisan install:api
php artisan make:controller Api/AuthController
php artisan make:middleware EnsureAdmin
```

Objectif :

- login ;
- logout ;
- session ;
- roles ;
- permissions ;
- erreurs `401` et `403`.

### Phase 7 - Dashboard reel

```bash
php artisan make:controller Api/AdminDashboardController
php artisan make:class Services/DashboardStatsService
```

Endpoints :

```text
GET /api/admin/stats
GET /api/admin/stats/revenue
GET /api/admin/stats/requests
GET /api/admin/returns
```

### Phase 8 - Emails

```bash
php artisan make:mail ReservationReceivedMail
php artisan make:mail ReservationApprovedMail
php artisan make:mail ReservationRejectedMail
php artisan make:mail ContactMessageReceivedMail
php artisan make:mail AdminReplyMail
```

Commencer avec `MAIL_MAILER=log`, puis configurer plus tard un SMTP de test.

### Phase 9 - Uploads

```bash
php artisan storage:link
```

Les images seront stockees dans :

```text
storage/app/public/vehicles
```

Le frontend ne devra plus utiliser `URL.createObjectURL()` comme stockage final.

### Phase 10 - Tests et deploiement

```bash
php artisan test
php artisan optimize:clear
php artisan route:list
```

Avant de deployer :

- authentification active ;
- `.env` de production ;
- erreurs masquees ;
- migrations testees ;
- emails verifies ;
- CORS configure ;
- storage public configure ;
- tests passes.

---

## 17. Ce que Laravel remplacera dans le frontend

Actuellement simule :

- `AdminLogin.vue` : session de demonstration ;
- `Reservation.vue` : succes local sans enregistrement ;
- `Louer.vue` : succes local sans enregistrement ;
- `PageContact.vue` : message local ;
- `useAdminStore.js` : donnees demo ;
- retours et revenus fictifs ;
- images admin temporaires ;
- statistiques locales.

Laravel remplacera cela par :

- authentification reelle ;
- base de donnees ;
- API ;
- validation serveur ;
- disponibilite reelle ;
- calcul prix serveur ;
- emails ;
- upload persistant ;
- statistiques reelles ;
- permissions admin.

---

## 18. Objectifs d'apprentissage

Apprends dans cet ordre :

```text
Route
→ Controller
→ Request
→ Model
→ Migration
→ Relation
→ Resource
→ Validation
→ Authentification
→ Service metier
→ Notification
→ Tests
```

Premier objectif :

```text
Afficher les vehicules depuis MySQL dans Vue.
```

Deuxieme objectif :

```text
Creer une demande de reservation depuis Vue.
```

Troisieme objectif :

```text
Voir et traiter cette demande dans le dashboard admin.
```

Quatrieme objectif :

```text
Envoyer un email.
```

Ne commence pas avec une architecture trop complexe. Comprends d'abord le cycle complet :

```text
Vue
→ Route Laravel
→ Controller
→ Request
→ Model
→ Database
→ Resource JSON
→ Vue
```

---

## 19. Premiere checklist Laravel

- [ ] PHP installe
- [ ] Composer installe
- [ ] MySQL ou MariaDB installe
- [ ] Node.js installe
- [ ] Projet Laravel cree
- [ ] `.env` configure
- [ ] Base `location_voitures` creee
- [ ] `php artisan migrate` execute
- [ ] Premier endpoint `/api/health` fonctionnel
- [ ] Modele `Vehicle` cree
- [ ] Migration `vehicles` creee
- [ ] Seeder des 16 vehicules cree
- [ ] `GET /api/vehicules` fonctionnel
- [ ] Frontend connecte au catalogue Laravel
- [ ] Reservations implementees
- [ ] Disponibilite implementee
- [ ] Dashboard connecte aux statistiques
- [ ] Authentification admin implementee
- [ ] Upload images implemente
- [ ] Emails testes en mode `log`
- [ ] Tests Laravel ajoutes
- [ ] Deploiement prepare

---

## 20. Premiere etape a executer

Depuis PowerShell ou le terminal VS Code :

```bash
cd C:\Users\HP\Desktop\PROJETS\location_voitures
composer create-project laravel/laravel backend
cd backend
php artisan about
php artisan serve
```

Ne cree pas toutes les tables immediatement. Commence par :

1. installer Laravel ;
2. comprendre `.env` ;
3. lancer le serveur ;
4. creer `/api/health` ;
5. creer `Vehicle` ;
6. connecter MySQL ;
7. migrer les vehicules ;
8. afficher les vehicules dans Vue.

Ce fichier doit rester ton guide de reference pendant tout l'apprentissage Laravel de Locavia.
