<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/db.php';

class MedicineModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT medicine_id, name, category, stock, price, expiry_date,
                    (expiry_date < CURDATE()) AS is_expired,
                    (stock <= 10) AS is_low_stock
             FROM medicines
             ORDER BY expiry_date ASC, name ASC'
        );
        return $stmt->fetchAll();
    }

    public function findById(int $medicineId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM medicines WHERE medicine_id = :id LIMIT 1');
        $stmt->execute(['id' => $medicineId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $name, string $category, int $stock, float $price, string $expiryDate): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO medicines (name, category, stock, price, expiry_date)
             VALUES (:name, :category, :stock, :price, :expiry_date)'
        );
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'stock' => $stock,
            'price' => $price,
            'expiry_date' => $expiryDate,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $medicineId, string $name, string $category, int $stock, float $price, string $expiryDate): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE medicines
             SET name = :name, category = :category, stock = :stock, price = :price, expiry_date = :expiry_date
             WHERE medicine_id = :id'
        );
        $stmt->execute([
            'name' => $name,
            'category' => $category,
            'stock' => $stock,
            'price' => $price,
            'expiry_date' => $expiryDate,
            'id' => $medicineId,
        ]);
        if ($stmt->rowCount() === 1) {
            return true;
        }
        return $this->findById($medicineId) !== null;
    }

    public function delete(int $medicineId): bool
    {
        $stmt = $this->db->prepare('DELETE FROM medicines WHERE medicine_id = :id');
        $stmt->execute(['id' => $medicineId]);
        return $stmt->rowCount() === 1;
    }

    public function addStock(int $medicineId, int $addedQty): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE medicines
             SET stock = stock + :qty
             WHERE medicine_id = :id
               AND stock <= :max_stock - :qty_limit'
        );
        $updated = $stmt->execute([
            'qty' => $addedQty,
            'qty_limit' => $addedQty,
            'id' => $medicineId,
            'max_stock' => 2147483647,
        ]);

        if (!$updated || $stmt->rowCount() !== 1) {
            throw new RuntimeException('Medicine not found or restock would exceed the maximum stock.');
        }

        return true;
    }
}