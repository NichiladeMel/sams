<?php
// src/api/index.php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

/*
 * Example request:
 *
 * /api/auth/register
 *
 * Parts:
 * sams / src / api / auth / register
 */

$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = trim($uri, '/');
$parts = explode('/', $uri);

/*
 * Find the "api" part instead of assuming
 * a fixed position in the URL.
 */
$apiIndex = array_search('api', $parts, true);

if ($apiIndex === false) {
    http_response_code(404);

    echo json_encode([
        'success' => false,
        'message' => 'API route not found'
    ]);

    exit;
}

$resource = $parts[$apiIndex + 1] ?? '';
$action   = $parts[$apiIndex + 2] ?? null;


/* ============================================================
 * AUTH - REGISTER
 * ============================================================ */

if ($resource === 'auth' && $action === 'register') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/models/Applicant.php';
    require_once __DIR__ . '/controllers/authController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new AuthController())->register();

    } else {

        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * AUTH - LOGIN
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * AUTH - LOGOUT
 * ============================================================ */

if ($resource === 'auth' && $action === 'logout') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/controllers/authController.php';
    require_once __DIR__ . '/lib/jwt.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new AuthController())->logout();

    } else {

        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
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

/* ============================================================
 * APPLICANT - ME
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * MIS CONSUMER - CREATE
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}

/* ============================================================
 * MIS CONSUMER - LIST
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * MIS CONSUMER - REVOKE
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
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

/* ============================================================
 * WEBHOOK CONFIG - CREATE
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * WEBHOOK CONFIG - VIEW
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * WEBHOOK CONFIG - UPDATE
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * WEBHOOK CONFIG - DEACTIVATE
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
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

/* ============================================================
 * APPLICANT - DASHBOARD
 * ============================================================ */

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

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}

/* ============================================================
 * APPLICANT - PROFILE
 * ============================================================ */

if ($resource === 'applicant' && $action === 'profile') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getProfile();

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new ApplicantController())->updateProfile();

    } else {

        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}


/* ============================================================
 * APPLICANT - CHANGE PASSWORD
 * ============================================================ */

if ($resource === 'applicant' && $action === 'change-password') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new ApplicantController())->changePassword();

    } else {

        http_response_code(405);

        echo json_encode([
            'success' => false,
            'message' => 'Method not allowed'
        ]);
    }

    exit;
}

/* ============================================================
 * APPLICANT - CHILDREN
 * ============================================================ */

if ($resource === 'applicant' && $action === 'children') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getChildren();

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new ApplicantController())->manageChild();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - NOTIFICATIONS
 * ============================================================ */

if ($resource === 'applicant' && $action === 'notifications') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getNotifications();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - APPLICATIONS
 * ============================================================ */

if ($resource === 'applicant' && $action === 'applications') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getApplications();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - VIEW APPLICATION
 * ============================================================ */

if ($resource === 'applicant' && $action === 'view-application') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->viewApplication();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}


/* ============================================================
 * APPLICANT - VIEW DOCUMENT
 * ============================================================ */

if ($resource === 'applicant' && $action === 'view-document') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->viewDocument();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - CREATE APPLICATION
 * ============================================================ */

if (
    $resource === 'applicant' &&
    $action === 'create-application'
) {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())
            ->getCreateApplicationData();

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new ApplicantController())
            ->submitApplication();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - APPEALS
 * ============================================================ */

if ($resource === 'applicant' && $action === 'appeals') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getAppeals();

    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

        (new ApplicantController())->submitAppeal();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}


/* ============================================================
 * APPLICANT - APPEAL ELIGIBLE LISTS
 * ============================================================ */

if ($resource === 'applicant' && $action === 'appeal-lists') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())
            ->getEligibleAppealLists();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * APPLICANT - INSTITUTIONS / SCHOOLS
 * ============================================================ */

if ($resource === 'applicant' && $action === 'institutions') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/lib/jwt.php';
    require_once __DIR__ . '/middleware/authMiddleware.php';
    require_once __DIR__ . '/controllers/applicantController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new ApplicantController())->getInstitutions();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * PUBLIC - INSTITUTIONS / SCHOOL DIRECTORY
 * ============================================================ */

if ($resource === 'public' && $action === 'institutions') {

    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . '/lib/response.php';
    require_once __DIR__ . '/controllers/publicController.php';

    if ($_SERVER['REQUEST_METHOD'] === 'GET') {

        (new PublicController())->getInstitutions();

    } else {

        Response::json(
            405,
            false,
            null,
            'Method not allowed.'
        );
    }

    exit;
}

/* ============================================================
 * ROUTE NOT FOUND
 * ============================================================ */

http_response_code(404);

echo json_encode([
    'success' => false,
    'message' => 'Route not found'
]);

exit;
?>