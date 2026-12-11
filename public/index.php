<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/controllers/AuthController.php';
require_once __DIR__ . '/../app/controllers/MedicineController.php';
require_once __DIR__ . '/../app/controllers/PrescriptionController.php';
require_once __DIR__ . '/../app/controllers/DispenseController.php';
require_once __DIR__ . '/../app/models/UserModel.php';

$page = $_GET['page'] ?? (Auth::check() ? 'dashboard' : 'home');
$action = $_GET['action'] ?? '';
$flash = null;

$authCtrl = new AuthController();

if (Auth::check()) {
    $currentUser = (new UserModel())->findById((int) Auth::id());
    if (!$currentUser) {
        Auth::logout();
        header('Location: ' . BASE_URL . '/index.php?page=login');
        exit;
    }
    Auth::refresh($currentUser);
}

if ($page === 'users') {
    Auth::requireRole(['admin']);
} elseif (in_array($page, ['dashboard', 'medicines', 'prescriptions', 'dispenses'], true)) {
    Auth::requireLogin();
}

if ($page === 'logout') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('405 Method Not Allowed');
    }
    if (!Csrf::verify($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        exit('403 Forbidden: Invalid CSRF token.');
    }
    $authCtrl->logout();
    header('Location: ' . BASE_URL . '/index.php?page=login');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($page === 'login') {
        $flash = $authCtrl->login($_POST['login'] ?? '', $_POST['password'] ?? '', $_POST['csrf_token'] ?? null);
        if ($flash['ok']) {
            header('Location: ' . BASE_URL . '/index.php?page=dashboard');
            exit;
        }
    } elseif ($page === 'register') {
        $flash = $authCtrl->register(
            $_POST['username'] ?? '',
            $_POST['email'] ?? '',
            $_POST['password'] ?? '',
            $_POST['csrf_token'] ?? null
        );
    } elseif ($page === 'users') {
        if ($action === 'update') {
            $flash = $authCtrl->updateUser($_POST);
        } elseif ($action === 'delete') {
            $flash = $authCtrl->deleteUser($_POST);
        } elseif ($action === 'create') {
            $flash = $authCtrl->createForAdmin(
                $_POST['username'] ?? '',
                $_POST['email'] ?? '',
                $_POST['password'] ?? '',
                $_POST['role'] ?? '',
                $_POST['csrf_token'] ?? null
            );
        }
    } elseif ($page === 'medicines') {
        $medCtrl = new MedicineController();
        if ($action === 'restock') {
            $flash = $medCtrl->restock($_POST);
        } elseif ($action === 'update') {
            $flash = $medCtrl->update($_POST);
        } elseif ($action === 'delete') {
            $flash = $medCtrl->delete($_POST);
        } elseif ($action === 'create') {
            $flash = $medCtrl->store($_POST);
        }
    } elseif ($page === 'prescriptions') {
        $prescCtrl = new PrescriptionController();
        if ($action === 'cancel') {
            $flash = $prescCtrl->cancel($_POST);
        } elseif ($action === 'update') {
            $flash = $prescCtrl->update($_POST);
        } elseif ($action === 'delete') {
            $flash = $prescCtrl->delete($_POST);
        } elseif ($action === 'create') {
            $flash = $prescCtrl->store($_POST);
        }
    } elseif ($page === 'dispenses') {
        $dispCtrl = new DispenseController();
        if ($action === 'update') {
            $flash = $dispCtrl->update($_POST);
        } elseif ($action === 'delete') {
            $flash = $dispCtrl->delete($_POST);
        } elseif ($action === 'create') {
            $flash = $dispCtrl->store($_POST);
        }
    }
}

require_once __DIR__ . '/../app/views/layout/header.php';

switch ($page) {
    case 'home':
        require __DIR__ . '/../app/views/home.php';
        break;

    case 'login':
        require __DIR__ . '/../app/views/auth/login.php';
        break;

    case 'register':
        require __DIR__ . '/../app/views/auth/register.php';
        break;

    case 'users':
        $users = $authCtrl->users();
        $editUserId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
        $editUser = $editUserId ? $authCtrl->findUser((int) $editUserId) : null;
        require __DIR__ . '/../app/views/users/index.php';
        break;

    case 'dashboard':
        Auth::requireLogin();
        $medicines = (new MedicineController())->index();
        $prescriptions = (new PrescriptionController())->index();
        $dispenses = (new DispenseController())->index();
        require __DIR__ . '/../app/views/dashboard.php';
        break;

    case 'medicines':
        $medCtrl = new MedicineController();
        $medicines = $medCtrl->index();
        $editMedicineId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
        $editMedicine = $editMedicineId && Auth::hasRole(['admin', 'pharmacist'])
            ? $medCtrl->find((int) $editMedicineId)
            : null;
        require __DIR__ . '/../app/views/medicines/index.php';
        break;

    case 'prescriptions':
        $prescCtrl = new PrescriptionController();
        $prescriptions = $prescCtrl->index();
        $patients = $prescCtrl->patients();
        $doctors = $prescCtrl->doctors();
        $editPrescriptionId = filter_var($_GET['edit'] ?? 0, FILTER_VALIDATE_INT);
        $editPrescription = $editPrescriptionId && Auth::hasRole(['doctor', 'admin'])
            ? $prescCtrl->find((int) $editPrescriptionId)
            : null;
        require __DIR__ . '/../app/views/prescriptions/index.php';
        break;

    case 'dispenses':
        Auth::requireLogin();
        $medicines = (new MedicineController())->index();
        $prescriptions = (new PrescriptionController())->index();
        $dispenses = (new DispenseController())->index();
        require __DIR__ . '/../app/views/dispenses/index.php';
        break;

    default:
        http_response_code(404);
        echo '<div class="card"><h2>404 - Page Not Found</h2></div>';
        break;
}

require_once __DIR__ . '/../app/views/layout/footer.php';