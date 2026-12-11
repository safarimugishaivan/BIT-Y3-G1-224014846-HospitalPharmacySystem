CREATE DATABASE IF NOT EXISTS hospital_pharmacy CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE hospital_pharmacy;

CREATE TABLE users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin', 'doctor', 'pharmacist', 'patient') NOT NULL DEFAULT 'patient',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE medicines (
    medicine_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    category VARCHAR(100) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    price DECIMAL(12, 2) NOT NULL DEFAULT 0.00 COMMENT 'Unit price in Rwandan Franc (RWF)',
    expiry_date DATE NOT NULL,
    CONSTRAINT chk_med_stock CHECK (stock >= 0),
    CONSTRAINT chk_med_price CHECK (price >= 0.00)
);

CREATE TABLE prescriptions (
    prescription_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id INT UNSIGNED NOT NULL,
    doctor_id INT UNSIGNED NOT NULL,
    issued_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'dispensed', 'cancelled') NOT NULL DEFAULT 'pending',
    CONSTRAINT fk_presc_patient FOREIGN KEY (patient_id) REFERENCES users(user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_presc_doctor FOREIGN KEY (doctor_id) REFERENCES users(user_id) ON DELETE RESTRICT
);

CREATE TABLE dispenses (
    dispense_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prescription_id INT UNSIGNED NOT NULL,
    medicine_id INT UNSIGNED NOT NULL,
    quantity INT NOT NULL,
    dispensed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    pharmacist_id INT UNSIGNED NOT NULL,
    CONSTRAINT chk_disp_qty CHECK (quantity > 0),
    CONSTRAINT fk_disp_presc FOREIGN KEY (prescription_id) REFERENCES prescriptions(prescription_id) ON DELETE RESTRICT,
    CONSTRAINT fk_disp_med FOREIGN KEY (medicine_id) REFERENCES medicines(medicine_id) ON DELETE RESTRICT,
    CONSTRAINT fk_disp_pharm FOREIGN KEY (pharmacist_id) REFERENCES users(user_id) ON DELETE RESTRICT
);