<?php
session_start();

// 1. CONFIGURAÇÃO DA SENHA DE ACESSO
// Senha de teste/exemplo. Altere para uma senha forte antes de publicar.
define('ADMIN_PASSWORD', 'SENHA_DE_TESTE_TROQUE_ANTES_DE_USAR'); // Senha de exemplo para teste local. Troque antes de publicar.

// Lógica de Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Verificar se o formulário de login foi enviado
$erro_login = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_password'])) {
    if ($_POST['login_password'] === ADMIN_PASSWORD) {
        $_SESSION['admin_logado'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $erro_login = 'Senha incorreta!';
    }
}

// Se não estiver logado, exibe apenas a tela de login
if (!isset($_SESSION['admin_logado']) || $_SESSION['admin_logado'] !== true): ?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - Painel Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-secondary d-flex align-items-center" style="height: 100vh;">
    <div class="card mx-auto shadow" style="max-width: 400px; width: 100%;">
        <div class="card-body p-4 text-center">
            <h4 class="mb-3 fw-bold">Painel do Casamento</h4>
            <p class="text-muted small">Insira a senha administrativa para gerenciar o site.</p>
            
            <?php if ($erro_login): ?>
                <div class="alert alert-danger py-2 small"><?php echo $erro_login; ?></div>
            <?php endif; ?>

            <form method="POST" action="admin.php">
                <div class="mb-3">
                    <input type="password" name="login_password" class="form-control" placeholder="Senha de Acesso" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Entrar</button>
            </form>
        </div>
    </div>
</body>
</html>
<?php 
exit; 
endif; 

// ==========================================
// SE CHEGOU AQUI, O USUÁRIO ESTÁ LOGADO
// ==========================================

$caminho_presentes = 'data/presentes.json';
$caminho_recebidos = 'data/recebidos.json';

// LÓGICA: CADASTRAR NOVO PRODUTO/PRESENTE
$sucesso_cadastro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'cadastrar_item') {
    $nome_produto = trim($_POST['nome_produto'] ?? '');
    $valor_produto = (float)($_POST['valor_produto'] ?? 0);
    $url_imagem = trim($_POST['url_imagem'] ?? 'assets/default.jpg'); // imagem padrão caso vazia

    if (!empty($nome_produto) && $valor_produto > 0) {
        // Carrega os presentes atuais
        $presentes_atuais = [];
        if (file_exists($caminho_presentes)) {
            $presentes_atuais = json_decode(file_get_contents($caminho_presentes), true) ?? [];
        }

        // Descobre o maior ID para gerar o próximo de forma sequencial
        $novo_id = 1;
        foreach ($presentes_atuais as $p) {
            if (isset($p['id']) && (int)$p['id'] >= $novo_id) {
                $novo_id = (int)$p['id'] + 1;
            }
        }

        // Monta o array do novo item
        $novo_item = [
            "id" => $novo_id,
            "nome" => $nome_produto,
            "valor" => $valor_produto,
            "imagem" => $url_imagem
        ];

        // Adiciona e salva no arquivo
        $presentes_atuais[] = $novo_item;
        file_put_contents($caminho_presentes, json_encode($presentes_atuais, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        
        $sucesso_cadastro = "Presente '<strong>{$nome_produto}</strong>' cadastrado com sucesso!";
    }
}

// Carrega os dados das tabelas para exibição no HTML
$lista_presentes = file_exists($caminho_presentes) ? json_decode(file_get_contents($caminho_presentes), true) ?? [] : [];
$lista_recebidos = file_exists($caminho_recebidos) ? json_decode(file_get_contents($caminho_recebidos), true) ?? [] : [];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo - Casamento</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark bg-dark shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1">⚙️ Painel de Controle</span>
            <div class="d-flex">
                <a href="index.php" target="_blank" class="btn btn-outline-light btn-sm me-2">Ver Site ↗</a>
                <a href="admin.php?action=logout" class="btn btn-danger btn-sm">Sair</a>
            </div>
        </div>
    </nav>

    <div class="container pb-5">
        
        <?php if ($sucesso_cadastro): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?php echo $sucesso_cadastro; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <div class="row g-4">
            
            <div class="col-md-4">
                <div class="card shadow-sm sticky-top" style="top: 20px; z-index: 1;">
                    <div class="card-header bg-primary text-white fw-bold">
                        ➕ Lançar Novo Presente
                    </div>
                    <div class="card-body">
                        <form method="POST" action="admin.php">
                            <input type="hidden" name="action" value="cadastrar_item">
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Nome do Presente:</label>
                                <input type="text" name="nome_produto" class="form-control form-control-sm" placeholder="Ex: Fritadeira Elétrica Airfryer" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Valor (R$):</label>
                                <input type="number" step="0.01" name="valor_produto" class="form-control form-control-sm" placeholder="Ex: 350.00" required>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label small fw-bold">Caminho da Imagem:</label>
                                <input type="text" name="url_imagem" class="form-control form-control-sm" value="assets/presentes/" placeholder="Ex: assets/presentes/airfryer.jpg">
                                <div class="form-text xsmall" style="font-size: 11px;">Guarde a imagem na sua pasta assets e coloque o caminho aqui.</div>
                            </div>
                            
                            <button type="submit" class="btn btn-success btn-sm w-100 mt-2">Gravar Presente no JSON</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-header bg-dark text-white fw-bold">
                        📋 Presentes Listados no Site (<?php echo count($lista_presentes); ?>)
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th width="80">ID</th>
                                        <th>Nome do Presente</th>
                                        <th width="150">Valor</th>
                                        <th>Caminho Imagem</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($lista_presentes)): ?>
                                        <tr><td colspan="4" class="text-center text-muted py-3">Nenhum presente cadastrado no presentes.json ainda.</td></tr>
                                    <?php else: 
                                        foreach ($lista_presentes as $item): ?>
                                            <tr>
                                                <td><span class="badge bg-secondary"><?php echo $item['id']; ?></span></td>
                                                <td class="fw-bold text-secondary"><?php echo htmlspecialchars($item['nome']); ?></td>
                                                <td class="text-success fw-bold">R$ <?php echo number_format($item['valor'], 2, ',', '.'); ?></td>
                                                <td class="text-muted text-truncate" style="max-width: 200px;"><?php echo htmlspecialchars($item['imagem']); ?></td>
                                            </tr>
                                        <?php endforeach; 
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm">
                    <div class="card-header bg-success text-white fw-bold">
                        💰 Histórico de Transações e Mensagens dos Convidados
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover table-striped mb-0 align-middle small">
                                <thead class="table-light">
                                    <tr>
                                        <th>Convidado</th>
                                        <th>ID Item</th>
                                        <th>Mensagem Deixada</th>
                                        <th>Data/Hora</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($lista_recebidos)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-3">Nenhuma movimentação registrada no recebidos.json.</td></tr>
                                    <?php else: 
                                        // Inverte a ordem do array para mostrar os mais recentes primeiro
                                        foreach (array_reverse($lista_recebidos) as $reg): ?>
                                            <tr>
                                                <td class="fw-bold"><?php echo htmlspecialchars($reg['convidado']); ?></td>
                                                <td><span class="badge bg-light text-dark border">ID: <?php echo $reg['id_presente']; ?></span></td>
                                                <td class="text-muted" style="max-width: 250px; white-space: normal;"><?php echo htmlspecialchars($reg['mensagem']); ?></td>
                                                <td class="text-nowrap"><?php echo date("d/m/H:i", strtotime($reg['data'])); ?></td>
                                                <td>
                                                    <?php if ($reg['status'] === 'pago'): ?>
                                                        <span class="badge bg-success">Aprovado</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-warning text-dark">Pendente</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; 
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>