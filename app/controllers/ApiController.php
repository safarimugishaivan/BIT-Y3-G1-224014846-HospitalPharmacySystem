<?php
declare(strict_types=1);

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/MedicineModel.php';
require_once __DIR__ . '/../models/PrescriptionModel.php';
require_once __DIR__ . '/../models/DispenseModel.php';
require_once __DIR__ . '/../models/UserModel.php';

class ApiController
{
    public function handle(string $endpoint): void
    {
        header('Content-Type: application/json; charset=utf-8');

        if (!Auth::check()) {
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }

        $user = (new UserModel())->findById((int) Auth::id());
        if (!$user) {
            Auth::logout();
            http_response_code(401);
            echo json_encode(['error' => 'Unauthorized']);
            return;
        }
        Auth::refresh($user);

        switch ($endpoint) {
            case 'medicines':
                $model = new MedicineModel();
                echo json_encode(['data' => $model->getAll()]);
                break;

            case 'prescriptions':
                $model = new PrescriptionModel();
                $patientId = Auth::role() === 'patient' ? Auth::id() : null;
                $doctorId = Auth::role() === 'doctor' ? Auth::id() : null;
                echo json_encode(['data' => $model->getAllWithDetails($patientId, $doctorId)]);
                break;

            case 'dispenses':
                $model = new DispenseModel();
                $patientId = Auth::role() === 'patient' ? Auth::id() : null;
                $doctorId = Auth::role() === 'doctor' ? Auth::id() : null;
                echo json_encode(['data' => $model->getAllWithDetails($patientId, $doctorId)]);
                break;

            default:
                http_response_code(404);
                echo json_encode(['error' => 'Endpoint not found']);
                break;
        }
    }
}