<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Csrf.php';
require_once __DIR__ . '/../models/MedicineModel.php';

class MedicineController
{
    private MedicineModel $medicines;

    public function __construct()
    {
        $this->medicines = new MedicineModel();
    }

    public function index(): array
    {
        Auth::requireLogin();
        return $this->medicines->getAll();
    }

    public function find(int $medicineId): ?array
    {
        Auth::requireRole(['admin', 'pharmacist']);
        return $this->medicines->findById($medicineId);
    }

    public function store(array $post): array
    {
        Auth::requireRole(['admin', 'pharmacist']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $fields = $this->validatedFields($post);
        if (isset($fields['error'])) {
            return ['ok' => false, 'message' => $fields['error']];
        }
        try {
            $this->medicines->create(...array_values($fields));
            return ['ok' => true, 'message' => 'Medicine added to inventory.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to add medicine. Check that the medicine name is not already in use.'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Unable to add medicine.'];
        }
    }

    public function update(array $post): array
    {
        Auth::requireRole(['admin', 'pharmacist']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $medicineId = filter_var($post['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        $fields = $this->validatedFields($post);
        if (!$medicineId || isset($fields['error'])) {
            return ['ok' => false, 'message' => $fields['error'] ?? 'Invalid medicine ID.'];
        }

        try {
            if (!$this->medicines->update((int) $medicineId, ...array_values($fields))) {
                return ['ok' => false, 'message' => 'Medicine was not found or no details changed.'];
            }
            return ['ok' => true, 'message' => 'Medicine details updated.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to update medicine. Check that the medicine name is not already in use.'];
        }
    }

    public function delete(array $post): array
    {
        Auth::requireRole(['admin', 'pharmacist']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }
        $medicineId = filter_var($post['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$medicineId) {
            return ['ok' => false, 'message' => 'Invalid medicine ID.'];
        }

        try {
            if (!$this->medicines->delete((int) $medicineId)) {
                return ['ok' => false, 'message' => 'Medicine was not found.'];
            }
            return ['ok' => true, 'message' => 'Medicine deleted.'];
        } catch (PDOException $e) {
            $driverCode = is_array($e->errorInfo) ? (int) ($e->errorInfo[1] ?? 0) : 0;
            if ($driverCode === 1451) {
                return ['ok' => false, 'message' => 'This medicine is used in a dispensing record and cannot be deleted.'];
            }
            return ['ok' => false, 'message' => 'Unable to delete medicine because of a database error.'];
        }
    }

    public function restock(array $post): array
    {
        Auth::requireRole(['admin', 'pharmacist']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $medicineId = filter_var($post['medicine_id'] ?? 0, FILTER_VALIDATE_INT);
        $addedQty = filter_var($post['added_qty'] ?? 0, FILTER_VALIDATE_INT);

        if (!$medicineId || !$addedQty || $addedQty <= 0 || $addedQty > 2147483647) {
            return ['ok' => false, 'message' => 'Select a medicine and enter a positive restock quantity.'];
        }
        try {
            $this->medicines->addStock((int) $medicineId, (int) $addedQty);
            return ['ok' => true, 'message' => 'Medicine stock updated.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to update medicine stock because of a database error.'];
        } catch (RuntimeException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'Unable to update medicine stock.'];
        }
    }

    private function validatedFields(array $post): array
    {
        $name = trim((string) ($post['name'] ?? ''));
        $category = trim((string) ($post['category'] ?? ''));
        $stock = filter_var($post['stock'] ?? 0, FILTER_VALIDATE_INT);
        $priceRaw = trim((string) ($post['price'] ?? ''));
        $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
        $expiryDate = trim((string) ($post['expiry_date'] ?? ''));
        $validExpiry = preg_match('/^\d{4}-\d{2}-\d{2}$/', $expiryDate) === 1
            && checkdate((int) substr($expiryDate, 5, 2), (int) substr($expiryDate, 8, 2), (int) substr($expiryDate, 0, 4));
        $validPriceFormat = preg_match('/^(?:0|[1-9]\d*)(?:\.\d{1,2})?$/', $priceRaw) === 1;

        if (
            $name === '' || strlen($name) > 150
            || $category === '' || strlen($category) > 100
            || $stock === false || $stock < 0 || $stock > 2147483647
            || $price === false || $price < 0 || $price > 99999999.99
            || !$validPriceFormat || !$validExpiry
        ) {
            return ['error' => 'Please enter valid medicine details, stock below 2147483648, price below 100000000, and a valid expiry date.'];
        }

        return [$name, $category, (int) $stock, (float) $price, $expiryDate];
    }
}