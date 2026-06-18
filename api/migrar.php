<?php
require_once __DIR__ . '/db.php';
header('Content-Type: application/json; charset=utf-8');

function migrar($pdo, $tabela, $dados, $mapper) {
    $pdo->exec("DELETE FROM $tabela");
    $stmt = null;
    $count = 0;
    foreach ($dados as $item) {
        $vals = $mapper($item);
        if (!$stmt) {
            $cols = implode(',', array_keys($vals));
            $phs = implode(',', array_fill(0, count($vals), '?'));
            $stmt = $pdo->prepare("INSERT INTO $tabela ($cols) VALUES ($phs)");
        }
        $stmt->execute(array_values($vals));
        $count++;
    }
    return $count;
}

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Use POST com JSON {financas, metas, aportes}']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON inválido']);
    exit;
}

$result = [];

if (isset($input['financas'])) {
    $result['financas'] = migrar($pdo, 'transacoes', $input['financas'], function($t) {
        return [
            'id' => $t['id'],
            'descricao' => $t['descricao'],
            'valor' => $t['valor'],
            'categoria' => $t['categoria'],
            'tipo' => $t['tipo'],
            'pago' => !empty($t['pago']) ? 1 : 0,
            'data' => $t['data'] ?? date('Y-m-d'),
            'vencimento' => $t['vencimento'] ?? null,
            'diario' => !empty($t['diario']) ? 1 : 0,
        ];
    });
}

if (isset($input['metas'])) {
    $result['metas'] = migrar($pdo, 'metas', $input['metas'], function($m) {
        return [
            'id' => $m['id'],
            'nome' => $m['nome'],
            'valor' => $m['valor'],
        ];
    });
}

if (isset($input['aportes'])) {
    $result['aportes'] = migrar($pdo, 'aportes', $input['aportes'], function($a) {
        return [
            'id' => $a['id'],
            'meta_id' => $a['metaId'] ?? $a['meta_id'],
            'mes' => $a['mes'],
            'valor' => $a['valor'],
        ];
    });
}

echo json_encode(['ok' => true, 'importados' => $result]);
