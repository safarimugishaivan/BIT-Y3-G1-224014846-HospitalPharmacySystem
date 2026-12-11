<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class PrescriptionModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function create(int $patientId, int $doctorId): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO prescriptions (patient_id, doctor_id, status)
             VALUES (:patient_id, :doctor_id, "pending")'
        );
        $stmt->execute([
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function getAllWithDetails(?int $patientId = null, ?int $doctorId = null): array
    {
        $sql = 'SELECT p.prescription_id, p.patient_id, p.doctor_id, p.issued_date, p.status,
                       pat.username AS patient_name,
                       doc.username AS doctor_name
                FROM prescriptions p
                JOIN users pat ON p.patient_id = pat.user_id
                JOIN users doc ON p.doctor_id = doc.user_id';

        $params = [];
        if ($patientId !== null) {
            $sql .= ' WHERE p.patient_id = :patient_id';
            $params['patient_id'] = $patientId;
        }
        if ($doctorId !== null) {
            $sql .= $patientId === null ? ' WHERE' : ' AND';
            $sql .= ' p.doctor_id = :doctor_id';
            $params['doctor_id'] = $doctorId;
        }

        $sql .= ' ORDER BY p.prescription_id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById(int $prescriptionId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT prescription_id, patient_id, doctor_id, issued_date, status
             FROM prescriptions
             WHERE prescription_id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $prescriptionId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updatePending(int $prescriptionId, int $patientId, int $doctorId, ?int $ownerDoctorId = null): bool
    {
        $sql = 'UPDATE prescriptions
                SET patient_id = :patient_id, doctor_id = :doctor_id
                WHERE prescription_id = :id AND status = "pending"';
        $params = [
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
            'id' => $prescriptionId,
        ];
        if ($ownerDoctorId !== null) {
            $sql .= ' AND doctor_id = :owner_doctor_id';
            $params['owner_doctor_id'] = $ownerDoctorId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 1) {
            return true;
        }

        $checkSql = 'SELECT 1
                     FROM prescriptions
                     WHERE prescription_id = :id
                       AND patient_id = :patient_id
                       AND doctor_id = :doctor_id
                       AND status = "pending"';
        $checkParams = [
            'id' => $prescriptionId,
            'patient_id' => $patientId,
            'doctor_id' => $doctorId,
        ];
        if ($ownerDoctorId !== null) {
            $checkSql .= ' AND doctor_id = :owner_doctor_id';
            $checkParams['owner_doctor_id'] = $ownerDoctorId;
        }
        $check = $this->db->prepare($checkSql);
        $check->execute($checkParams);
        return (bool) $check->fetchColumn();
    }

    public function deleteUnfilled(int $prescriptionId, ?int $ownerDoctorId = null): bool
    {
        $sql = 'DELETE FROM prescriptions
                WHERE prescription_id = :id
                  AND status <> "dispensed"
                  AND NOT EXISTS (
                      SELECT 1 FROM dispenses WHERE dispenses.prescription_id = prescriptions.prescription_id
                  )';
        $params = ['id' => $prescriptionId];
        if ($ownerDoctorId !== null) {
            $sql .= ' AND doctor_id = :doctor_id';
            $params['doctor_id'] = $ownerDoctorId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }

    public function cancel(int $prescriptionId, ?int $doctorId = null): bool
    {
        $sql = 'UPDATE prescriptions
                SET status = "cancelled"
                WHERE prescription_id = :id
                  AND status = "pending"';
        $params = ['id' => $prescriptionId];

        if ($doctorId !== null) {
            $sql .= ' AND doctor_id = :doctor_id';
            $params['doctor_id'] = $doctorId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->rowCount() === 1;
    }
}