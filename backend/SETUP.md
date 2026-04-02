# Backend LocationVoitures - Guide de Démarrage

## ✅ Structure Créée

```
backend/
├── src/
│   ├── controllers/  (4 controllers)
│   ├── models/       (4 models)
│   ├── middlewares/  (CORS)
│   ├── routes/       (api.php)
│   ├── utils/        (Database, Response, Validator, helpers)
│   └── exceptions/   (ApiException, ValidationException)
├── config/           (app.php)
├── database/         (schema.sql)
├── public/
│   ├── index.php     (point d'entrée)
│   └── uploads/
├── composer.json
├── .env
├── .env.example
└── README.md
```

## 🚀 Démarrage Rapide

### 1. Configuration MySQL

```bash
# Ouvrir MySQL
mysql -u root -p

# Créer BD
CREATE DATABASE location_voitures CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE location_voitures;

# Importer schéma
SOURCE C:\Users\HP\Desktop\location_voitures\backend\database\schema.sql;
```

### 2. Configuration .env

Éditer `.env` :
```
DB_HOST=localhost
DB_USER=root
DB_PASSWORD=  # (si pas de mdp)
DB_NAME=location_voitures
FRONTEND_URL=http://localhost:5174
```

### 3. Lancer le Serveur

```bash
cd backend
php -S localhost:3000 -t public
```

Serveur disponible à : **http://localhost:3000**

## 📋 Endpoints Disponibles

### VÉHICULES
- `GET /api/vehicules` - Lister tous
- `GET /api/vehicules/:id` - Détail
- `POST /api/vehicules` - Créer (Admin)
- `PUT /api/vehicules/:id` - Modifier (Admin)
- `DELETE /api/vehicules/:id` - Supprimer (Admin)

### RÉSERVATIONS
- `POST /api/reservations` - Créer
- `GET /api/reservations` - Lister (Admin)

### LOCATIONS
- `POST /api/louer` - Créer
- `GET /api/louer` - Lister (Admin)

### CONTACT
- `POST /api/contact` - Créer
- `GET /api/contact` - Lister (Admin)

### HEALTH
- `GET /health` - Status API

## 🧪 Tester avec cURL

```bash
# GET véhicules
curl http://localhost:3000/api/vehicules

# GET détail
curl http://localhost:3000/api/vehicules/1

# POST réservation
curl -X POST http://localhost:3000/api/reservations \
  -H "Content-Type: application/json" \
  -d '{
    "vehicule_id": 1,
    "nom": "Jean Dupont",
    "email": "jean@example.com",
    "telephone": "+225 01 23 45 67 89",
    "lieu": "Abidjan",
    "date_debut": "2025-01-15",
    "date_fin": "2025-01-20",
    "options": {"gps": true}
  }'
```

## ✅ Checklist Setup

- [ ] MySQL BD créée
- [ ] schema.sql importé
- [ ] .env configuré
- [ ] Serveur lancé `php -S localhost:3000 -t public`
- [ ] Test `/health` OK
- [ ] Test GET /api/vehicules OK
- [ ] Connecter frontend via Axios

## 📞 Intégration Frontend

Modifier `frontend/src/pages/Reservation.vue` :

```javascript
async submitReservation() {
  try {
    const response = await this.$axios.post(
      'http://localhost:3000/api/reservations',
      {
        vehicule_id: this.vehicule.id,
        nom: this.form.nom,
        email: this.form.email,
        telephone: this.form.telephone,
        lieu: this.form.lieu,
        date_debut: this.form.debut,
        date_fin: this.form.fin,
        message: this.form.message,
        options: this.selectedOptions
      }
    );
    this.$toast.success('Réservation confirmée !');
    this.submitted = true;
  } catch (error) {
    this.$toast.error(error.response?.data?.message);
  }
}
```

## 🐛 Troubleshooting

**Erreur PDO ?**
- Vérifier MySQL running
- Vérifier DB credentials dans .env

**404 sur endpoints ?**
- Adapter `RewriteBase` dans `.htaccess`
- Vérifier autoload dans `composer.json`

**CORS error ?**
- Vérifier `FRONTEND_URL` dans .env
- Vérifier `CorsMiddleware.php`

## 🎯 Prochaines Étapes

1. ✅ Setup BD + Schema
2. ✅ Tester endpoints (Postman/cURL)
3. ⏳ Ajouter authentification JWT (optionnel)
4. ⏳ Ajouter email notifications
5. ⏳ Tests unitaires (PHPUnit)

---

**Prêt à démarrer!** 🚀
