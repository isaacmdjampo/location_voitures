-- Base de données LocationVoitures

-- Table VEHICULES
CREATE TABLE IF NOT EXISTS vehicules (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  serie VARCHAR(50),
  marque VARCHAR(50) NOT NULL,
  annee INT,
  prix DECIMAL(10, 2) NOT NULL,
  sieges INT DEFAULT 5,
  portes INT,
  couleur VARCHAR(30),
  consommation VARCHAR(50),
  kilometrage INT,
  carburant ENUM('Essence', 'Diesel', 'Électrique'),
  transmission VARCHAR(20),
  type VARCHAR(30),
  coffre INT,
  puissance INT,
  disponibilite BOOLEAN DEFAULT true,
  garantieMonths INT DEFAULT 12,
  description TEXT,
  image VARCHAR(255),
  autonomie INT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_marque (marque),
  KEY idx_disponibilite (disponibilite)
);

-- Table RESERVATIONS
CREATE TABLE IF NOT EXISTS reservations (
  id INT PRIMARY KEY AUTO_INCREMENT,
  vehicule_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  lieu VARCHAR(100),
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  message TEXT,
  options JSON,
  prix_journalier DECIMAL(10, 2),
  prix_total DECIMAL(10, 2),
  status ENUM('En attente', 'Confirmée', 'Annulée') DEFAULT 'En attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE RESTRICT,
  KEY idx_vehicule_id (vehicule_id),
  KEY idx_email (email),
  KEY idx_status (status)
);

-- Table LOUER (Locations)
CREATE TABLE IF NOT EXISTS louer (
  id INT PRIMARY KEY AUTO_INCREMENT,
  vehicule_id INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  telephone VARCHAR(20) NOT NULL,
  adresse VARCHAR(255),
  date_debut DATE NOT NULL,
  date_fin DATE NOT NULL,
  message TEXT,
  options JSON,
  prix_journalier DECIMAL(10, 2),
  prix_total DECIMAL(10, 2),
  status ENUM('En attente', 'Confirmée', 'Annulée') DEFAULT 'En attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (vehicule_id) REFERENCES vehicules(id) ON DELETE RESTRICT,
  KEY idx_vehicule_id (vehicule_id),
  KEY idx_email (email),
  KEY idx_status (status)
);

-- Table CONTACT
CREATE TABLE IF NOT EXISTS contact (
  id INT PRIMARY KEY AUTO_INCREMENT,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  telephone VARCHAR(20),
  sujet VARCHAR(200),
  message TEXT NOT NULL,
  lu BOOLEAN DEFAULT false,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_email (email),
  KEY idx_lu (lu)
);

-- Données initiales (optionnel)
-- INSERT INTO vehicules (nom, serie, marque, annee, prix, sieges, portes, couleur, consommation, kilometrage, carburant, transmission, type, coffre, puissance, description, image)
-- VALUES ('Toyota Corolla', '2023', 'Toyota', 2023, 48, 5, 4, 'Blanc', '6.5 L/100km', 32000, 'Essence', 'Automatique', 'Berline', 470, 132, 'Berline économique...', '/images/toyota.webp');
