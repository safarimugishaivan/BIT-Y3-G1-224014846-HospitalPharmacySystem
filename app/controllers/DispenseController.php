<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Csrf.php';
require_once __DIR__ . '/../models/DispenseModel.php';

class DispenseController
{
    private DispenseModel $dispenses;

    public function __construct()
    {
        $this->dispenses = new DispenseModel();
    }

    public function index(): array
    {
        Auth::requireLogin();
        if (Auth::role() === 'patient') {
            return $this->dispenses->getAllWithDetails(Auth::id());
        }
        if (Auth::role() === 'doctor') {
            return $this->dispenses->getAllWithDetails(null, Auth::id());
        }
        return $this->dispenses->getAllWithDetails(null);
    }

    public function store(array $post): array
    {
        Auth::requireRole(['pharmacist', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $prescriptionId = filter_var($post['prescription_id'] ?? 0, FILTER_VALIDATE_INT);
        $medicineId = filter_var($post['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        $quantity = filter_var($post['quantity'] ?? 0, FILTER_VALIDATE_INT);
        $pharmacistId = Auth::id();

        if (!$prescriptionId || !$medicineId || !$quantity || $quantity <= 0 || $quantity > 2147483647 || !$pharmacistId) {
            return ['ok' => false, 'message' => 'Please select a prescription, medicine, and positive quantity.'];
        }

        try {
            $result = $this->dispenses->dispenseMedicine(
                (int) $prescriptionId,
                (int) $medicineId,
                (int) $quantity,
                (int) $pharmacistId
            );

            return [
                'ok' => true,
                'message' => "Dispensed {$result['quantity']} unit(s) (Dispense #{$result['dispense_id']}). Remaining stock: {$result['remaining_stock']}.",
            ];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to complete dispensing because of a database error.'];
        } catch (RuntimeException | InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Unable to complete dispensing.'];
        }
    }

    public function update(array $post): array
    {
        Auth::requireRole(['pharmacist', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }
        $dispenseId = filter_var($post['dispense_id'] ?? 0, FILTER_VALIDATE_INT);
        $medicineId = filter_var($post['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        $quantity = filter_var($post['quantity'] ?? 0, FILTER_VALIDATE_INT);
        if (!$dispenseId || !$medicineId || !$quantity) {
            return ['ok' => false, 'message' => 'Select a valid medicine and quantity.'];
        }
        try {
            $this->dispenses->updateDispense((int) $dispenseId, (int) $medicineId, (int) $quantity);
            return ['ok' => true, 'message' => 'Dispense updated and inventory adjusted.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to update dispense record because of a database error.'];
        } catch (RuntimeException | InvalidArgumentException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function delete(array $post): array
    {
        Auth::requireRole(['pharmacist', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }
        $dispenseId = filter_var($post['dispense_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$dispenseId) {
            return ['ok' => false, 'message' => 'Invalid dispense record ID.'];
        }
        try {
            $this->dispenses->deleteAndRestoreStock((int) $dispenseId);
            return ['ok' => true, 'message' => 'Dispense record deleted, stock restored, and prescription reopened.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to delete dispense record because of a database error.'];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}