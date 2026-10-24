<?php
declare(strict_types=1);

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../models/sessionModel.php';

class SessionController {
    private $model;

    public function __construct() {
        $this->model = new SessionModel(Database::connect());
    }

    public function handleRequest() {
        ini_set('display_errors', '1');
        ini_set('display_startup_errors', '1');
        error_reporting(E_ALL);

        header("Access-Control-Allow-Origin: http://localhost");
        header("Access-Control-Allow-Methods: GET, POST, OPTIONS, PUT, DELETE");
        header("Access-Control-Allow-Headers: Content-Type, Authorization");
        header("Access-Control-Allow-Credentials: true");
        header("Content-Type: application/json; charset=UTF-8");
        
        if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
            http_response_code(200); exit(0); 
        }

        try {
            $method = $_SERVER['REQUEST_METHOD'];
            $action = $_GET['action'] ?? 'list';

            $getActions = ['list' => 'listSessions', 'logs' => 'getLogs', 'boardMembers' => 'getBoardMembers'];
            $postActions = [
                'create' => 'createSession',
                'close' => 'closeSession',
                'delete' => 'deleteSession',
                'setWriter' => 'setWriter',
            ];

            if (isset($getActions[$action])) {
                if ($method !== 'GET') {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'message' => 'This action requires GET.']);
                    return;
                }
                $this->{$getActions[$action]}();
            } elseif (isset($postActions[$action])) {
                if ($method !== 'POST') {
                    http_response_code(405);
                    echo json_encode(['success' => false, 'message' => 'This action requires POST.']);
                    return;
                }
                $this->{$postActions[$action]}();
            } else {
                echo json_encode(['success' => false, 'message' => 'Action not found']);
            }
        } catch (Throwable $e) {
            http_response_code(500);
            echo json_encode([
                'success' => false, 
                'message' => 'Error: ' . $e->getMessage(),
                'file' => basename($e->getFile()),
                'line' => $e->getLine()
            ]);
        }
    }

    private function listSessions() {
        $data = $this->model->getAllSessions();
        echo json_encode(['success' => true, 'message' => 'Active sessions fetched', 'data' => $data]);
    }

    private function getLogs() {
        $data = $this->model->getSessionLogs();
        echo json_encode(['success' => true, 'message' => 'Logs fetched', 'data' => $data]);
    }

    private function getBoardMembers() {
        $boardId = (int) ($_GET['board_id'] ?? 1);
        $data = $this->model->getBoardMembers($boardId);
        echo json_encode(['success' => true, 'message' => 'Board members fetched', 'data' => $data]);
    }

    private function createSession() {
        $input = json_decode(file_get_contents('php://input'), true);
        $boardId = $input['board_id'] ?? 1;
        $evalLevelId = $input['evaluation_level_id'] ?? 1;
        $openedBy = 3; 

        if($this->model->createSession($boardId, $evalLevelId, $openedBy)){
            echo json_encode(['success' => true, 'message' => 'Session created.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to create session.']);
        }
    }

    private function closeSession() {
        $input = json_decode(file_get_contents('php://input'), true);
        $sessionId = (int)($input['session_id'] ?? 0);
        $signedOffBy = 3; 

        if($sessionId > 0 && $this->model->closeSession($sessionId, $signedOffBy)){
            echo json_encode(['success' => true, 'message' => 'Session closed successfully!']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to close session.']);
        }
    }

    private function deleteSession() {
        $input = json_decode(file_get_contents('php://input'), true);
        $sessionId = (int)($input['session_id'] ?? 0);

        if($sessionId > 0 && $this->model->softDeleteSession($sessionId)){
            echo json_encode(['success' => true, 'message' => "Session soft-deleted!"]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error during soft deletion.']);
        }
    }

    private function setWriter() {
        $input = json_decode(file_get_contents('php://input'), true);
        $sessionId = (int)($input['session_id'] ?? 0);
        $writerId = (int)($input['writer_id'] ?? 0);

        if ($sessionId > 0 && $writerId > 0 && $this->model->setWriter($sessionId, $writerId)) {
            echo json_encode(['success' => true, 'message' => 'Writer assigned.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to assign writer.']);
        }
    }
}

(new SessionController())->handleRequest();
?>