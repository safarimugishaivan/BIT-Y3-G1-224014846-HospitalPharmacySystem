# Rwanda Hospital Pharmacy System

A simple hospital pharmacy website built with Vanilla PHP, HTML, CSS, JavaScript, and MySQL.

## What the system can do

- Register and log in users
- Let administrators create doctor, pharmacist, patient, and administrator accounts
- Use different user roles:
  - Admin
  - Doctor
  - Pharmacist
  - Patient
- Add and restock medicines
- Check low stock and expired medicines
- Create and cancel prescriptions
- Dispense medicines and update stock
- View dashboard information
- Use a simple JSON API for medicines, prescriptions, and dispenses

## Requirements

- XAMPP
- PHP
- MySQL
- A web browser

## Demo accounts

The `sql/seed.sql` file adds these demo accounts:

| Role | Username | Email |
|---|---|---|
| Admin | `Claire` | `claire.mukamana@hospital.rw` |
| Doctor | `Eric` | `eric.mugisha@hospital.rw` |
| Pharmacist | `Sandrine` | `sandrine.uwase@hospital.rw` |
| Patient | `Theoneste` | `theoneste.habimana@hospital.rw` |

The password for all four demo accounts is `passcode1`.

You can log in using either the username or email shown above.

## Fresh database setup

These steps create a new database from scratch. The seed file adds demo data, so run it once.

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin at `http://localhost/phpmyadmin`.
3. Select **Import** and import `sql/schema.sql`.
4. Import `sql/seed.sql`.
5. Open `http://localhost/hospital-pharmacy-system/public/index.php`.

The schema creates the `hospital_pharmacy` database and its tables. It does not erase or replace existing data. Import it into an empty database; do not rerun it over tables that already exist.

## Basic use

### Admin

- Create accounts for doctors, pharmacists, patients, and other administrators
- Create, view, edit, and delete system accounts, medicines, prescriptions, and dispensing records
- Delete only records without linked records; the system blocks deleting the last administrator

### Doctor

- Create and view the doctor's own prescriptions
- Edit or cancel pending prescriptions created by the doctor
- Delete pending or cancelled prescriptions if they have no dispense records

### Pharmacist

- Create, view, edit, delete, and restock medicines
- Dispense medicine for pending prescriptions
- View, correct quantities, and delete dispensing records
- Deleting a dispense restores its quantity to stock and reopens its prescription

### Patient

- View prescriptions for the patient's account
- View dispensing records for the patient's account


### Login does not work

- Confirm the database was seeded
- Confirm the username or email is correct
- The user must be registered or added through the seed file