<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM aportes ORDER BY mes DESC, id DESC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'POST':
        $dados = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO aportes (id, meta_id, mes, valor) VALUES (?, ?, ?, ?)");
        $stmt->execute([$dados['id'], $dados['metaId'], $dados['mes'], $dados['valor']]);
        echo json_encode(['ok' => true, 'id' => $dados['id']]);
        break;

    case 'DELETE':
        $mes = $_GET['mes'] ?? null;
        $metaId = $_GET['metaId'] ?? null;
        if ($mes && $metaId) {
            $pdo->prepare("DELETE FROM aportes WHERE mes=? AND meta_id=?")->execute([$mes, $metaId]);
        } elseif ($mes) {
            $pdo->prepare("DELETE FROM aportes WHERE mes=?")->execute([$mes]);
        } elseif ($metaId) {
            $pdo->prepare("DELETE FROM aportes WHERE meta_id=?")->execute([$metaId]);
        } else {
            $id = $_GET['id'] ?? null;
            if (!$id) { http_response_code(400); echo json_encode(['error' => 'id or mes required']); exit; }
            $pdo->prepare("DELETE FROM aportes WHERE id=?")->execute([$id]);
        }
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
