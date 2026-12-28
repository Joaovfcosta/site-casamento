<?php
// 1. CAPTURAR OS DADOS DO FORMULÁRIO (Vindo do confirmar.php)
$id_presente = $_POST['id'] ?? null;
$nome_convidado = $_POST['nome_convidado'] ?? null;
$mensagem = $_POST['mensagem'] ?? '';

if (!$id_presente || !$nome_convidado) {
    header('Location: index.php');
    exit;
}

// 2. CONFIGURAÇÕES DO MERCADO PAGO (Substitua pelo seu token APP_USR)
$access_token = "SEU_ACCESS_TOKEN_REAL_AQUI"; 

// 3. CARREGAR DADOS DO PRESENTE SELECIONADO
$caminho_presentes = 'data/presentes.json';
if (!file_exists($caminho_presentes)) {
    die("Erro: Arquivo presentes.json não encontrado em data/presentes.json");
}

$presentes = json_decode(file_get_contents($caminho_presentes), true);
$valor_presente = 0;
$nome_item = "";

foreach ($presentes as $p) {
    if ($p['id'] == $id_presente) {
        $valor_presente = (float)$p['valor'];
        $nome_item = $p['nome'];
        break;
    }
}

if ($valor_presente <= 0) {
    die("Erro: Item não encontrado ou valor inválido no presentes.json.");
}

// 4. REGISTRAR INTENÇÃO DE PAGAMENTO NO JSON LOCAL (Status: pendente)
$caminho_recebidos = 'data/recebidos.json';
$recebidos = [];
if (file_exists($caminho_recebidos)) {
    $recebidos = json_decode(file_get_contents($caminho_recebidos), true) ?? [];
}

$novo_registro = [
    "id_presente" => $id_presente,
    "convidado" => $nome_convidado,
    "mensagem" => $mensagem,
    "data" => date("Y-m-d H:i:s"),
    "status" => "pendente"
];

$recebidos[] = $novo_registro;
file_put_contents($caminho_recebidos, json_encode($recebidos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// 5. REQUISIÇÃO DA API DO MERCADO PAGO (Criação do PIX)
$item_descricao = "Presente: " . $nome_item . " - De: " . $nome_convidado;
$descricao_limpa = mb_strimwidth($item_descricao, 0, 60, "..."); // API do MP limita a 60 caracteres

$payment_data = [
    "transaction_amount" => $valor_presente,
    "description" => $descricao_limpa,
    "payment_method_id" => "pix",
    "payer" => [
        "email" => "seu-email-do-mercado-pago@gmail.com" // Seu e-mail titular da conta Mercado Pago
    ]
];

// Chave para evitar processamento duplicado na API (Idempotência)
$idempotency_key = md5(uniqid(rand(), true));

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, "https://api.mercadopago.com/v1/payments");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payment_data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Authorization: Bearer " . $access_token,
    "X-Idempotency-Key: " . $idempotency_key,
    "Content-Type: application/json"
]);

$response = curl_exec($ch);
// FIX: Alterado de curl_get_info para curl_getinfo para corrigir o erro fatal
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$payment = json_decode($response, true);

// Se a API falhar, mata o script e mostra o erro estruturado na tela
if ($http_code !== 200 && $http_code !== 201) {
    $detalhe_erro = $payment['message'] ?? 'Erro desconhecido na API';
    die("
        <div style='text-align:center; margin-top:50px; font-family:sans-serif;'>
            <h2 style='color:#721c24;'>Erro ao gerar o pagamento PIX (Código HTTP: {$http_code})</h2>
            <p>Detalhe: {$detalhe_erro}</p>
            <a href='index.php' style='padding:10px 20px; background:#6c757d; color:#fff; text-decoration:none; border-radius:5px;'>Voltar e tentar novamente</a>
        </div>
    ");
}

// Captura as strings de pagamento geradas pelo Mercado Pago
$qr_code_base64 = $payment['point_of_interaction']['transaction_data']['qr_code_base64'] ?? null;
$qr_code_copia_e_cola = $payment['point_of_interaction']['transaction_data']['qr_code'] ?? null;

if (!$qr_code_base64 || !$qr_code_copia_e_cola) {
    die("Erro: Dados do QR Code não foram retornados pela API do Mercado Pago.");
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pagar Presente - PIX</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="card mx-auto shadow-sm text-center" style="max-width: 500px; border-radius: 12px;">
            <div class="card-body p-4">
                <h3 class="mb-3 text-primary fw-bold">Quase lá!</h3>
                <p class="text-muted">Escaneie o QR Code abaixo para confirmar o presente:<br><strong><?php echo htmlspecialchars($nome_item); ?></strong></p>
                
                <div class="my-4">
                    <img src="data:image/jpeg;base64,<?php echo $qr_code_base64; ?>" alt="QR Code PIX" class="border p-2 bg-white shadow-sm" style="width: 250px; height: 250px;">
                </div>

                <div class="mb-3 text-start">
                    <label class="form-label small fw-bold text-secondary">PIX Copia e Cola:</label>
                    <div class="input-group">
                        <input type="text" class="form-control form-control-sm bg-white" id="pixCode" value="<?php echo $qr_code_copia_e_cola; ?>" readonly>
                        <button class="btn btn-outline-primary btn-sm" type="button" onclick="copiarPix()">Copiar</button>
                    </div>
                </div>

                <div class="alert alert-info py-2 small" role="alert">
                    🔄 A página atualizará automaticamente assim que o pagamento for aprovado.
                </div>

                <a href="index.php" class="btn btn-link text-decoration-none text-muted btn-sm w-100 mt-2">Voltar ao site</a>
            </div>
        </div>
    </div>

    <script>
        // Função simples para o botão copiar o código PIX
        function copiarPix() {
            const copyText = document.getElementById("pixCode");
            copyText.select();
            copyText.setSelectionRange(0, 99999);
            navigator.clipboard.writeText(copyText.value);
            alert("Código PIX copiado com sucesso!");
        }

        // POLLING: Verifica o status no servidor local a cada 3 segundos
        const idPresente = "<?php echo $id_presente; ?>";
        const nomeConvidado = "<?php echo $nome_convidado; ?>";

        function checarPagamento() {
            fetch(`verificar_status.php?id_presente=${idPresente}&convidado=${encodeURIComponent(nomeConvidado)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'pago') {
                        // Se o webhook alterou o JSON para 'pago', manda para a tela de agradecimento
                        window.location.href = `obrigado.php?nome=${encodeURIComponent(nomeConvidado)}`;
                    }
                })
                .catch(err => console.error("Erro na verificação de status:", err));
        }

        // Executa a busca a cada 3 segundos (3000ms)
        setInterval(checarPagamento, 3000);
    </script>
</body>
</html>