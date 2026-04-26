CREATE DATABASE IF NOT EXISTS pharma;
USE pharma;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50),
    password VARCHAR(50),
    role VARCHAR(20),
    fullname VARCHAR(100),
    phone VARCHAR(20)
);

INSERT INTO users (username,password,role,fullname) VALUES
('admin','123','admin','Super Admin'),
('alice','123','seller','Alice Dupont');

CREATE TABLE medicaments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100),
    prix FLOAT,
    stock INT DEFAULT 0,
    stock_min INT DEFAULT 10,
    date_expiration DATE
);

CREATE TABLE stocks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    med_id INT,
    quantite INT,
    date_expiration DATE,
    date_ajout DATE DEFAULT (CURDATE()),
    FOREIGN KEY (med_id) REFERENCES medicaments(id) ON DELETE CASCADE
);

CREATE TABLE patients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100),
    prenom VARCHAR(100),
    telephone VARCHAR(20)
);

CREATE TABLE ventes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    date DATE
);

CREATE TABLE vente_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vente_id INT,
    med_id INT,
    quantite INT,
    prix_unitaire FLOAT,
    total FLOAT
);

CREATE TABLE ventes_archive (
    id INT,
    user_id INT,
    date DATE,
    archived_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE vente_items_archive (
    id INT,
    vente_id INT,
    med_id INT,
    quantite INT,
    prix_unitaire FLOAT,
    total FLOAT
);

-- Sample medicines
INSERT INTO medicaments (nom,prix,stock,stock_min,date_expiration) VALUES
('Paracetamol 500mg',150,200,20,'2026-12-31'),
('Ibuprofene 400mg',220,8,20,'2026-08-15'),
('Amoxicilline 1g',380,80,15,'2025-11-30'),
('Vitamine C 1000mg',180,4,10,'2027-03-01');

-- Sample stock batches
INSERT INTO stocks (med_id,quantite,date_expiration,date_ajout) VALUES
(1,200,'2026-12-31','2024-01-10'),
(2,8,'2026-08-15','2024-01-15'),
(3,80,'2025-11-30','2024-02-01'),
(4,4,'2027-03-01','2024-01-20');
