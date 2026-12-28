<?php
header('Content-Type: application/json');

$id_presente = $_GET['id_presente'] ?? null;
$convidado = $_GET['convidado'] ?? null;

if (!$id_presente || !$convidado) {
    echo json_encode(['status' => 'erro']);
    exit;
}

$caminho_recebidos = 'data/recebidos.json';

if (file_exists($caminho_recebidos)) {
    $recebidos = json_decode(file_get_contents($caminho_recebidos), true) ?? [];
    
    foreach ($recebidos as $registro) {
        if ($registro['id_presente'] == $id_presente && $registro['convidado'] == $convidado) {
            echo json_encode(['status' => $registro['status']]);
            exit;
        }
    }
}

echo json_encode(['status' => 'nao_encontrado']);