<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM metas ORDER BY id ASC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'POST':
        $dados = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO metas (id, nome, valor) VALUES (?, ?, ?)");
        $stmt->execute([$dados['id'], $dados['nome'], $dados['valor']]);
        echo json_encode(['ok' => true, 'id' => $dados['id']]);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }
        $pdo->prepare("DELETE FROM aportes WHERE meta_id=?")->execute([$id]);
        $pdo->prepare("DELETE FROM metas WHERE id=?")->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
