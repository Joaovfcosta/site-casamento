<?php
// Pega o ID que veio pela URL (ex: confirmar.php?id=1)
$id_presente = $_GET['id'] ?? null;

// Lógica para buscar o nome do presente no JSON baseado no ID
$dados = json_decode(file_get_contents('data/presentes.json'), true);
$presente_escolhido = null;

foreach ($dados as $item) {
    if ($item['id'] == $id_presente) {
        $presente_escolhido = $item;
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Confirmar Presente</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5 text-center">
        <h2>Você escolheu: <?php echo $presente_escolhido['nome']; ?></h2>
        <p class="lead">Valor: R$ <?php echo number_format($presente_escolhido['valor'], 2, ',', '.'); ?></p>

        <form action="data/processar_pagamento.php" method="POST" class="mx-auto" style="max-width: 400px;">
            <input type="hidden" name="id" value="<?php echo $id_presente; ?>">
            
            <div class="mb-3 text-start">
                <label class="form-label">Seu Nome:</label>
                <input type="text" name="nome_convidado" class="form-control" required>
            </div>
            
            <div class="mb-3 text-start">
                <label class="form-label">Mensagem para os Noivos:</label>
                <textarea name="mensagem" class="form-control" rows="3"></textarea>
            </div>

            <button type="submit" class="btn btn-success btn-lg w-100">Ir para o Pagamento</button>
            <a href="index.php" class="btn btn-link mt-3">Voltar</a>
        </form>
    </div>
</body>
</html>