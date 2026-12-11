USE hospital_pharmacy;

-- Demo password for all accounts: passcode1
-- Run this file once, after schema.sql.

INSERT INTO users (username, email, password_hash, role) VALUES
    ('Claire', 'clairemukamana@hospital.rw',
     '$2y$10$.rlbFGt9R3LGdY1A6wmNJOuBdLjfYz3ZoSWg91O9mgt2cE2jNC5Ym', 'admin'),
    ('Eric', 'ericmugisha@hospital.rw',
     '$2y$10$.rlbFGt9R3LGdY1A6wmNJOuBdLjfYz3ZoSWg91O9mgt2cE2jNC5Ym', 'doctor'),
    ('Sandrine', 'sandrineuwase@hospital.rw',
     '$2y$10$.rlbFGt9R3LGdY1A6wmNJOuBdLjfYz3ZoSWg91O9mgt2cE2jNC5Ym', 'pharmacist'),
    ('Theoneste', 'theonestehabimana@hospital.rw',
     '$2y$10$.rlbFGt9R3LGdY1A6wmNJOuBdLjfYz3ZoSWg91O9mgt2cE2jNC5Ym', 'patient');

INSERT INTO medicines (name, category, stock, price, expiry_date) VALUES
    ('Amoxicillin 500mg', 'Antibiotic', 120, 4500.00, '2027-11-30'),
    ('Paracetamol 500mg', 'Analgesic', 8, 1250.00, '2027-06-15'),
    ('Cetirizine 10mg', 'Antihistamine', 45, 2000.00, '2027-12-20'),
    ('Metformin 850mg', 'Antidiabetic', 60, 3750.00, '2027-05-01');

-- Add one pending demo prescription for the patient.
INSERT INTO prescriptions (patient_id, doctor_id, status)
SELECT patient.user_id, doctor.user_id, 'pending'
FROM users AS patient
JOIN users AS doctor
  ON doctor.username = 'Eric'
WHERE patient.username = 'Theoneste';