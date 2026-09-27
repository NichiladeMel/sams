<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');
$parts = explode('/', $uri);

$resource = $parts[1] ?? '';
$action = $parts[2] ?? null;

if ($resource === 'auth' && $action === 'register') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/models/Applicant.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->register();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'auth' && $action === 'login') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/models/OfficialUser.php';
    require_once __DIR__ . '/models/PlatformAdmin.php';
    require_once __DIR__ . '/models/InstitutionAdmin.php';
    require_once __DIR__ . '/models/BoardMember.php';
    require_once __DIR__ . '/models/ReviewBoard.php';
    require_once __DIR__ . '/models/Applicant.php';
    require_once __DIR__ . '/controllers/authController.php';
    require_once __DIR__ . '/lib/jwt.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->login();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'auth' && $action === 'logout') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/controllers/authController.php';
    require_once __DIR__ . '/lib/jwt.php';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->logout();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'auth' && $action === 'me') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/OfficialUser.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new AuthController())->me();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'auth' && $action === 'update-profile') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/OfficialUser.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->updateProfile();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'auth' && $action === 'change-password') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/OfficialUser.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new AuthController())->changePassword();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'applicant' && $action === 'me') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new ApplicantController())->me();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'mis-consumer' && $action === 'create') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/MisConsumer.php';
    require_once __DIR__ . '/controllers/misConsumerController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new MisConsumerController())->create();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'mis-consumer' && $action === 'list') {
         require_once __DIR__ . '/../config/database.php';
         require_once __DIR__ . '/lib/response.php';
         require_once __DIR__ . '/lib/jwt.php';
         require_once __DIR__ . '/middleware/authMiddleware.php';
         require_once __DIR__ . '/models/MisConsumer.php';
         require_once __DIR__ . '/controllers/misConsumerController.php';

         if ($_SERVER['REQUEST_METHOD'] === 'GET') {
             (new MisConsumerController())->list();
         } else {
             http_response_code(405);
             echo json_encode(['success' => false, 'message' => 'Method not allowed']);
         }
         exit;
}

if ($resource === 'mis-consumer' && $action === 'revoke') {
        require_once __DIR__ . '/../config/database.php';
        require_once __DIR__ . '/lib/response.php';
        require_once __DIR__ . '/lib/jwt.php';
        require_once __DIR__ . '/middleware/authMiddleware.php';
        require_once __DIR__ . '/models/MisConsumer.php';
        require_once __DIR__ . '/controllers/misConsumerController.php';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            (new MisConsumerController())->revoke();
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        }
        exit;
}

if ($resource === 'mis-consumer' && $action === 'reactivate') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/MisConsumer.php';
    require_once __DIR__ . '/controllers/misConsumerController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new MisConsumerController())->reactivate();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'mis-consumer' && $action === 'delete') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/OfficialUser.php';
    require_once __DIR__ . '/models/MisConsumer.php';
    require_once __DIR__ . '/controllers/misConsumerController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new MisConsumerController())->delete();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'webhook-config' && $action === 'create') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/WebhookConfig.php';
    require_once __DIR__ . '/controllers/webhookConfigController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new WebhookConfigController())->create();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'webhook-config' && $action === 'view') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/WebhookConfig.php';
    require_once __DIR__ . '/controllers/webhookConfigController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new WebhookConfigController())->view();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'webhook-config' && $action === 'update') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/WebhookConfig.php';
    require_once __DIR__ . '/controllers/webhookConfigController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new WebhookConfigController())->update();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'webhook-config' && $action === 'deactivate') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/models/WebhookConfig.php';
    require_once __DIR__ . '/controllers/webhookConfigController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        (new WebhookConfigController())->deactivate();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'enrollments' && $action === null) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/models/MisConsumer.php';
    require_once __DIR__ . '/models/MisConsumerAccessLog.php';
    require_once __DIR__ . '/models/Enrollment.php';
    require_once __DIR__ . '/middleware/apiKeyMiddleware.php';
    require_once __DIR__ . '/controllers/enrollmentController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new EnrollmentController())->list();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'enrollments' && $action !== null) {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/models/MisConsumer.php';
    require_once __DIR__ . '/models/MisConsumerAccessLog.php';
    require_once __DIR__ . '/models/Enrollment.php';
    require_once __DIR__ . '/middleware/apiKeyMiddleware.php';
    require_once __DIR__ . '/controllers/enrollmentController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new EnrollmentController())->view($action);
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

if ($resource === 'applicant' && $action === 'dashboard') {
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        (new ApplicantController())->getDashboard();
    } else {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    }
    exit;
}

http_response_code(404);
echo "route not found";
?>