<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $stmt = $pdo->query("SELECT * FROM transacoes ORDER BY data DESC, id DESC");
        echo json_encode($stmt->fetchAll());
        break;

    case 'POST':
        $dados = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("INSERT INTO transacoes (id, descricao, valor, categoria, tipo, pago, data, vencimento, diario) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $dados['id'],
            $dados['descricao'],
            $dados['valor'],
            $dados['categoria'],
            $dados['tipo'],
            $dados['pago'] ? 1 : 0,
            $dados['data'],
            $dados['vencimento'] ?: null,
            $dados['diario'] ? 1 : 0,
        ]);
        echo json_encode(['ok' => true, 'id' => $dados['id']]);
        break;

    case 'PUT':
        $dados = json_decode(file_get_contents('php://input'), true);
        $stmt = $pdo->prepare("UPDATE transacoes SET descricao=?, valor=?, categoria=?, tipo=?, pago=?, data=?, vencimento=?, diario=? WHERE id=?");
        $stmt->execute([
            $dados['descricao'],
            $dados['valor'],
            $dados['categoria'],
            $dados['tipo'],
            $dados['pago'] ? 1 : 0,
            $dados['data'],
            $dados['vencimento'] ?: null,
            $dados['diario'] ? 1 : 0,
            $dados['id'],
        ]);
        echo json_encode(['ok' => true]);
        break;

    case 'DELETE':
        $id = $_GET['id'] ?? null;
        if (!$id) { http_response_code(400); echo json_encode(['error' => 'id required']); exit; }
        $stmt = $pdo->prepare("DELETE FROM transacoes WHERE id=?");
        $stmt->execute([$id]);
        echo json_encode(['ok' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['error' => 'Method not allowed']);
}
