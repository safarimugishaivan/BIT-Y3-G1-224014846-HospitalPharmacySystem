<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Csrf.php';
require_once __DIR__ . '/../models/PrescriptionModel.php';
require_once __DIR__ . '/../models/UserModel.php';

class PrescriptionController
{
    private PrescriptionModel $prescriptions;
    private UserModel $users;

    public function __construct()
    {
        $this->prescriptions = new PrescriptionModel();
        $this->users = new UserModel();
    }

    public function index(): array
    {
        Auth::requireLogin();
        if (Auth::role() === 'patient') {
            return $this->prescriptions->getAllWithDetails(Auth::id());
        }
        if (Auth::role() === 'doctor') {
            return $this->prescriptions->getAllWithDetails(null, Auth::id());
        }
        return $this->prescriptions->getAllWithDetails(null);
    }

    public function patients(): array
    {
        Auth::requireLogin();
        return $this->users->getByRole('patient');
    }

    public function doctors(): array
    {
        Auth::requireLogin();
        return $this->users->getByRole('doctor');
    }

    public function find(int $prescriptionId): ?array
    {
        Auth::requireRole(['doctor', 'admin']);
        $prescription = $this->prescriptions->findById($prescriptionId);
        if (
            $prescription
            && Auth::role() === 'doctor'
            && (int) $prescription['doctor_id'] !== Auth::id()
        ) {
            return null;
        }
        return $prescription;
    }

    public function store(array $post): array
    {
        Auth::requireRole(['doctor', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $patientId = filter_var($post['patient_id'] ?? 0, FILTER_VALIDATE_INT);
        $doctorId = Auth::role() === 'doctor'
            ? Auth::id()
            : filter_var($post['doctor_id'] ?? 0, FILTER_VALIDATE_INT);

        if (!$patientId || !$doctorId) {
            return ['ok' => false, 'message' => 'Valid patient and doctor selection is required.'];
        }

        $patient = $this->users->findById((int) $patientId);
        $doctor = $this->users->findById((int) $doctorId);
        if (!$patient || $patient['role'] !== 'patient') {
            return ['ok' => false, 'message' => 'The selected patient is invalid.'];
        }
        if (!$doctor || $doctor['role'] !== 'doctor') {
            return ['ok' => false, 'message' => 'The selected doctor is invalid.'];
        }

        try {
            $this->prescriptions->create((int) $patientId, (int) $doctorId);
            return ['ok' => true, 'message' => 'Prescription issued successfully.'];
        } catch (PDOException $e) {
            return ['ok' => false, 'message' => 'Unable to issue prescription because of a database error.'];
        }
    }

    public function cancel(array $post): array
    {
        Auth::requireRole(['doctor', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $prescriptionId = filter_var($post['prescription_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$prescriptionId) {
            return ['ok' => false, 'message' => 'Invalid prescription ID.'];
        }

        $doctorId = Auth::role() === 'doctor' ? Auth::id() : null;
        $cancelled = $this->prescriptions->cancel((int) $prescriptionId, $doctorId);
        if (!$cancelled) {
            return ['ok' => false, 'message' => 'Prescription is not pending, was not found, or cannot be cancelled by this doctor.'];
        }
        return ['ok' => true, 'message' => 'Prescription marked as cancelled.'];
    }

    public function update(array $post): array
    {
        Auth::requireRole(['doctor', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }

        $prescriptionId = filter_var($post['prescription_id'] ?? 0, FILTER_VALIDATE_INT);
        $patientId = filter_var($post['patient_id'] ?? 0, FILTER_VALIDATE_INT);
        $doctorId = Auth::role() === 'doctor'
            ? Auth::id()
            : filter_var($post['doctor_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$prescriptionId || !$patientId || !$doctorId) {
            return ['ok' => false, 'message' => 'Select a valid patient and doctor.'];
        }

        $patient = $this->users->findById((int) $patientId);
        $doctor = $this->users->findById((int) $doctorId);
        if (!$patient || $patient['role'] !== 'patient' || !$doctor || $doctor['role'] !== 'doctor') {
            return ['ok' => false, 'message' => 'The selected patient or doctor is invalid.'];
        }

        $ownerDoctorId = Auth::role() === 'doctor' ? Auth::id() : null;
        if (!$this->prescriptions->updatePending((int) $prescriptionId, (int) $patientId, (int) $doctorId, $ownerDoctorId)) {
            return ['ok' => false, 'message' => 'Only your pending prescriptions can be edited.'];
        }
        return ['ok' => true, 'message' => 'Prescription updated.'];
    }

    public function delete(array $post): array
    {
        Auth::requireRole(['doctor', 'admin']);
        if (!Csrf::verify($post['csrf_token'] ?? null)) {
            return ['ok' => false, 'message' => 'Invalid CSRF token.'];
        }
        $prescriptionId = filter_var($post['prescription_id'] ?? 0, FILTER_VALIDATE_INT);
        if (!$prescriptionId) {
            return ['ok' => false, 'message' => 'Invalid prescription ID.'];
        }

        $ownerDoctorId = Auth::role() === 'doctor' ? Auth::id() : null;
        try {
            if (!$this->prescriptions->deleteUnfilled((int) $prescriptionId, $ownerDoctorId)) {
                return ['ok' => false, 'message' => 'Only pending or cancelled prescriptions without dispense records can be deleted.'];
            }
            return ['ok' => true, 'message' => 'Prescription deleted.'];
        } catch (PDOException $e) {
            $driverCode = is_array($e->errorInfo) ? (int) ($e->errorInfo[1] ?? 0) : 0;
            if ($driverCode === 1451) {
                return ['ok' => false, 'message' => 'Prescription cannot be deleted because it has related records.'];
            }
            return ['ok' => false, 'message' => 'Unable to delete prescription because of a database error.'];
        }
    }
}