<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class DispenseModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    /**
     * Atomically validates prescription, medicine stock, and expiry date,
     * inserts a dispense record, decrements stock, and marks prescription dispensed.
     */
    public function dispenseMedicine(int $prescriptionId, int $medicineId, int $quantity, int $pharmacistId): array
    {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        try {
            $this->db->beginTransaction();

            // 1. Lock & validate prescription
            $prescStmt = $this->db->prepare(
                'SELECT prescription_id, status FROM prescriptions WHERE prescription_id = :pid FOR UPDATE'
            );
            $prescStmt->execute(['pid' => $prescriptionId]);
            $prescription = $prescStmt->fetch();

            if (!$prescription) {
                throw new RuntimeException('Prescription not found.');
            }
            if ($prescription['status'] !== 'pending') {
                throw new RuntimeException('Only pending prescriptions can be dispensed.');
            }

            // 2. Lock & validate medicine stock and expiry
            $medStmt = $this->db->prepare(
                'SELECT medicine_id, name, stock, price, expiry_date
                 FROM medicines
                 WHERE medicine_id = :mid
                 FOR UPDATE'
            );
            $medStmt->execute(['mid' => $medicineId]);
            $medicine = $medStmt->fetch();

            if (!$medicine) {
                throw new RuntimeException('Medicine not found.');
            }
            if ($medicine['expiry_date'] < date('Y-m-d')) {
                throw new RuntimeException("Cannot dispense {$medicine['name']}: medicine is expired ({$medicine['expiry_date']}).");
            }
            if ((int) $medicine['stock'] < $quantity) {
                throw new RuntimeException("Insufficient stock for {$medicine['name']}. Available: {$medicine['stock']}.");
            }

            // 3. Insert dispense record
            $insStmt = $this->db->prepare(
                'INSERT INTO dispenses (prescription_id, medicine_id, quantity, pharmacist_id)
                 VALUES (:pid, :mid, :qty, :pharm_id)'
            );
            $insStmt->execute([
                'pid' => $prescriptionId,
                'mid' => $medicineId,
                'qty' => $quantity,
                'pharm_id' => $pharmacistId,
            ]);
            $dispenseId = (int) $this->db->lastInsertId();

            // 4. Deduct stock
            $updMedStmt = $this->db->prepare(
                'UPDATE medicines SET stock = stock - :qty WHERE medicine_id = :mid'
            );
            $updMedStmt->execute([
                'qty' => $quantity,
                'mid' => $medicineId,
            ]);
            if ($updMedStmt->rowCount() !== 1) {
                throw new RuntimeException('Unable to update medicine stock.');
            }

            // 5. Mark prescription as dispensed
            $updPrescStmt = $this->db->prepare(
                'UPDATE prescriptions SET status = "dispensed" WHERE prescription_id = :pid'
            );
            $updPrescStmt->execute(['pid' => $prescriptionId]);
            if ($updPrescStmt->rowCount() !== 1) {
                throw new RuntimeException('Unable to update prescription status.');
            }

            $this->db->commit();

            return [
                'dispense_id' => $dispenseId,
                'prescription_id' => $prescriptionId,
                'medicine_id' => $medicineId,
                'quantity' => $quantity,
                'remaining_stock' => (int) $medicine['stock'] - $quantity,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function getAllWithDetails(?int $patientId = null, ?int $doctorId = null): array
    {
        $sql = 'SELECT d.dispense_id, d.prescription_id, d.medicine_id, d.quantity, d.dispensed_at,
                       m.name AS medicine_name, m.price,
                       (d.quantity * m.price) AS total_amount,
                       pharm.username AS pharmacist_name,
                       pat.username AS patient_name,
                       p.patient_id
                FROM dispenses d
                JOIN medicines m ON d.medicine_id = m.medicine_id
                JOIN users pharm ON d.pharmacist_id = pharm.user_id
                JOIN prescriptions p ON d.prescription_id = p.prescription_id
                JOIN users pat ON p.patient_id = pat.user_id';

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

        $sql .= ' ORDER BY d.dispense_id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateDispense(int $dispenseId, int $medicineId, int $quantity): bool
    {
        if ($medicineId <= 0 || $quantity <= 0 || $quantity > 2147483647) {
            throw new InvalidArgumentException('Select a medicine and enter a positive quantity.');
        }

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT prescription_id, medicine_id, quantity
                 FROM dispenses
                 WHERE dispense_id = :id
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $dispenseId]);
            $dispense = $stmt->fetch();
            if (!$dispense) {
                throw new RuntimeException('Dispense record not found.');
            }

            $prescriptionStmt = $this->db->prepare(
                'SELECT status FROM prescriptions WHERE prescription_id = :id FOR UPDATE'
            );
            $prescriptionStmt->execute(['id' => $dispense['prescription_id']]);
            $prescription = $prescriptionStmt->fetch();
            if (!$prescription || $prescription['status'] !== 'dispensed') {
                throw new RuntimeException('Only a dispense for a dispensed prescription can be edited.');
            }

            $currentMedicineId = (int) $dispense['medicine_id'];
            $medicineStmt = $this->db->prepare(
                'SELECT medicine_id, name, stock, expiry_date
                 FROM medicines
                 WHERE medicine_id IN (:current_id, :new_id)
                 ORDER BY medicine_id
                 FOR UPDATE'
            );
            $medicineStmt->execute([
                'current_id' => $currentMedicineId,
                'new_id' => $medicineId,
            ]);
            $medicines = [];
            foreach ($medicineStmt->fetchAll() as $medicine) {
                $medicines[(int) $medicine['medicine_id']] = $medicine;
            }

            if (!isset($medicines[$currentMedicineId], $medicines[$medicineId])) {
                throw new RuntimeException('Medicine not found.');
            }

            $sameMedicine = $currentMedicineId === $medicineId;
            $oldQuantity = (int) $dispense['quantity'];
            $oldStock = (int) $medicines[$currentMedicineId]['stock'];
            $newStock = (int) $medicines[$medicineId]['stock'];
            $availableForNewMedicine = $newStock + ($sameMedicine ? $oldQuantity : 0);

            if (!$sameMedicine && $medicines[$medicineId]['expiry_date'] < date('Y-m-d')) {
                throw new RuntimeException("Cannot move this dispense to expired medicine {$medicines[$medicineId]['name']}.");
            }
            if ($availableForNewMedicine < $quantity) {
                throw new RuntimeException('Insufficient stock for the updated dispense quantity.');
            }
            if (!$sameMedicine && $oldStock > 2147483647 - $oldQuantity) {
                throw new RuntimeException('Returning the old medicine quantity would exceed maximum stock.');
            }

            if ($sameMedicine) {
                $updateStock = $this->db->prepare(
                    'UPDATE medicines SET stock = :stock WHERE medicine_id = :id'
                );
                $updateStock->execute([
                    'stock' => $availableForNewMedicine - $quantity,
                    'id' => $currentMedicineId,
                ]);
                if ($updateStock->rowCount() !== 1) {
                    throw new RuntimeException('Unable to update medicine stock.');
                }
            } else {
                $restoreStock = $this->db->prepare(
                    'UPDATE medicines SET stock = stock + :quantity WHERE medicine_id = :id'
                );
                $restoreStock->execute(['quantity' => $oldQuantity, 'id' => $currentMedicineId]);
                $deductStock = $this->db->prepare(
                    'UPDATE medicines SET stock = stock - :quantity WHERE medicine_id = :id AND stock >= :required'
                );
                $deductStock->execute([
                    'quantity' => $quantity,
                    'id' => $medicineId,
                    'required' => $quantity,
                ]);
                if ($restoreStock->rowCount() !== 1 || $deductStock->rowCount() !== 1) {
                    throw new RuntimeException('Unable to update medicine stock.');
                }
            }

            $update = $this->db->prepare(
                'UPDATE dispenses SET medicine_id = :medicine_id, quantity = :quantity WHERE dispense_id = :id'
            );
            $update->execute([
                'medicine_id' => $medicineId,
                'quantity' => $quantity,
                'id' => $dispenseId,
            ]);
            if ($update->rowCount() !== 1 && ($currentMedicineId !== $medicineId || $oldQuantity !== $quantity)) {
                throw new RuntimeException('Unable to update dispense record.');
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function deleteAndRestoreStock(int $dispenseId): bool
    {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                'SELECT prescription_id, medicine_id, quantity
                 FROM dispenses
                 WHERE dispense_id = :id
                 FOR UPDATE'
            );
            $stmt->execute(['id' => $dispenseId]);
            $dispense = $stmt->fetch();
            if (!$dispense) {
                throw new RuntimeException('Dispense record not found.');
            }

            $prescriptionStmt = $this->db->prepare(
                'SELECT status FROM prescriptions WHERE prescription_id = :id FOR UPDATE'
            );
            $prescriptionStmt->execute(['id' => $dispense['prescription_id']]);
            $prescription = $prescriptionStmt->fetch();
            if (!$prescription || $prescription['status'] !== 'dispensed') {
                throw new RuntimeException('Prescription status does not allow this dispense to be removed.');
            }

            $medicineStmt = $this->db->prepare(
                'SELECT stock FROM medicines WHERE medicine_id = :id FOR UPDATE'
            );
            $medicineStmt->execute(['id' => $dispense['medicine_id']]);
            $medicine = $medicineStmt->fetch();
            if (!$medicine || (int) $medicine['stock'] > 2147483647 - (int) $dispense['quantity']) {
                throw new RuntimeException('Unable to restore the dispensed quantity to stock.');
            }

            $restoreStock = $this->db->prepare(
                'UPDATE medicines SET stock = stock + :quantity WHERE medicine_id = :id'
            );
            $restoreStock->execute([
                'quantity' => $dispense['quantity'],
                'id' => $dispense['medicine_id'],
            ]);
            if ($restoreStock->rowCount() !== 1) {
                throw new RuntimeException('Unable to restore medicine stock.');
            }

            $delete = $this->db->prepare('DELETE FROM dispenses WHERE dispense_id = :id');
            $delete->execute(['id' => $dispenseId]);
            if ($delete->rowCount() !== 1) {
                throw new RuntimeException('Unable to delete dispense record.');
            }

            $remainingStmt = $this->db->prepare(
                'SELECT COUNT(*) FROM dispenses WHERE prescription_id = :id'
            );
            $remainingStmt->execute(['id' => $dispense['prescription_id']]);
            if ((int) $remainingStmt->fetchColumn() === 0) {
                $resetStatus = $this->db->prepare(
                    'UPDATE prescriptions SET status = "pending" WHERE prescription_id = :id AND status = "dispensed"'
                );
                $resetStatus->execute(['id' => $dispense['prescription_id']]);
                if ($resetStatus->rowCount() !== 1) {
                    throw new RuntimeException('Unable to reset prescription status.');
                }
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }
}