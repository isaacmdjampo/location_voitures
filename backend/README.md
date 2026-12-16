# Locavia — API Laravel

Backend de Locavia, location de voitures à Abidjan. Laravel 12, MySQL (WampServer), Sanctum.

## Installation locale (WampServer)

1. Lancer WampServer (icône verte) et choisir **PHP 8.2 ou plus** (`8.4` conseillé).
2. Créer la base dans phpMyAdmin, ou en ligne de commande :
   ```sql
   CREATE DATABASE locavia CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Dans ce dossier `backend/` :
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   php artisan migrate:fresh --seed
   php artisan storage:link
   php artisan serve
   ```
4. Vérifier : <http://localhost:8000/api/statut> doit répondre `{"statut":"ok"}`.

> WampServer crée des tables **MyISAM** par défaut. `config/database.php` force **InnoDB**
> (clés étrangères et transactions indispensables aux réservations).

## Comptes de démonstration (créés par les seeders)

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Admin | admin@locavia.test | `ADMIN_PASSWORD` du `.env` (Locavia@2026 par défaut) |
| Client | client@locavia.test | Client@2026 |

## Modèle de données

| Domaine | Tables |
|---|---|
| Comptes | `users` (rôle client/admin, permis), `personal_access_tokens` |
| Réseau | `agences` (agence, aéroport, point relais ; horaires, GPS, frais de retour) |
| Flotte | `categories`, `vehicules`, `vehicule_photos`, `equipements`, `equipement_vehicule`, `vehicule_blocages`, `favoris` |
| Tarifs | `extras` (GPS, siège bébé…), `assurances` (Essentielle, Confort, Sérénité), `remises_duree`, `codes_promo`, `parametres` |
| Réservations | `reservations` (mode `reservation` = date future, `location` = départ aujourd'hui ; avec ou sans compte), `reservation_extras`, `paiements` |
| Relation client | `avis` (vérifiés, modérés), `messages_contact` |

Tous les montants sont des entiers en **FCFA (XOF)**. L'euro est calculé avec la parité fixe 1 € = 655,957 FCFA.

## API publique (lecture seule)

Toutes les routes sont préfixées par `/api`, renvoient du JSON et sont limitées à 120 requêtes/minute par IP.
Les dates s'écrivent `AAAA-MM-JJTHH:MM` (heure d'Abidjan).

| Méthode | Route | Rôle |
|---|---|---|
| GET | `/statut` | L'API répond-elle ? |
| GET | `/config` | Réglages publics : devise, taux €, contact, annulation, frais de livraison, horaires |
| GET | `/vehicules` | Catalogue paginé. Filtres : `q`, `categorie` (slugs séparés par des virgules), `carburant`, `transmission`, `equipements`, `places_min`, `prix_min`, `prix_max`, `agence`, `chauffeur=1`, `debut` + `fin` (seulement les véhicules libres). Tri : `tri=recommande\|prix_asc\|prix_desc\|recent\|populaire\|note`. Pages : `page`, `par_page` (max 48) |
| GET | `/vehicules/filtres` | Valeurs possibles des filtres (catégories avec effectifs, marques, prix min/max…) |
| GET | `/vehicules/{slug ou id}` | Fiche complète + `similaires` |
| GET | `/vehicules/{slug}/disponibilite` | Calendrier des 90 prochains jours ; avec `debut` + `fin` : `disponible`, `mode` (`reservation` ou `location`) et message |
| GET | `/agences`, `/agences/{slug}` | Agences, aéroport et points relais |
| GET | `/extras`, `/assurances`, `/remises` | Options, formules de protection, remises selon la durée |
| GET | `/avis` | Avis publiés + note moyenne |
| POST | `/devis` | Devis détaillé recalculé par le serveur : `vehicule`, `debut`, `fin`, `mode`, `agence_retour_id`, `livraison` + `adresse_livraison`, `recuperation` + `adresse_recuperation`, `avec_chauffeur`, `assurance` (code), `extras` (`[{code, quantite}]`), `code_promo`. Renvoie lignes, montants, total, caution, km inclus, prochaine remise, `disponible` et `erreurs` |
| POST | `/reservations` | Réserver ou louer, avec ou sans compte : champs du devis + conducteur (`client_*`, `permis_*`) + `accepte_conditions`. Réponse 201 avec la réservation et `acces.lien` (suivi sans compte) |
| GET | `/reservations/{reference}` | Suivi : titulaire connecté, admin, ou jeton du lien (`?t=` ou en-tête `X-Reservation-Token`) |

Règles de disponibilité : départ au moins 60 min à l'avance, durée de 4 h à 90 jours,
2 h de préparation entre deux locations, réservations annulées ou refusées ignorées, blocages d'entretien respectés.

Règles de prix (`app/Services/TarificationService.php`) : jours facturés par tranches de 24 h (59 min de tolérance),
remise selon la durée sur la location, options plafonnées, protection et chauffeur par jour, frais de livraison,
de récupération ou de retour dans une autre agence, code promo sur la location. Les horaires de l'agence sont vérifiés
(sauf livraison / récupération à une adresse), ainsi que l'âge et l'ancienneté du permis (sauf avec chauffeur).
Une réservation non payée bloque la voiture 30 min puis la libère ; `php artisan reservations:expirer`
(planifiée toutes les 5 min via `php artisan schedule:work`) met ensuite son statut à « annulée ».

## Tests

Les tests utilisent une base séparée `locavia_test` (à créer une fois, comme `locavia`) : la base de travail n'est jamais effacée.

```bash
php artisan test
```
