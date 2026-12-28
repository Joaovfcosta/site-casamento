<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Presentes</title>
    <!-- Bootstrap para o layout -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-5">
    <h1 class="text-center mb-5">Nossa Lista de Presentes</h1>
    
    <div class="row row-cols-1 row-cols-md-3 g-4">
        <?php
            $dados = file_get_contents('data/presentes.json');
            $presentes = json_decode($dados, true);

            foreach ($presentes as $item): 
        ?>
            <div class="col">
                <div class="card h-100 shadow-sm">
                    <img src="<?php echo $item['imagem']; ?>" class="card-img-top" alt="...">
                    <div class="card-body text-center">
                        <h5 class="card-title"><?php echo $item['nome']; ?></h5>
                        <p class="card-text text-success fw-bold">R$ <?php echo number_format($item['valor'], 2, ',', '.'); ?></p>
                        <a href="confirmar.php?id=<?php echo $item['id']; ?>" class="btn btn-primary w-100">Presentear</a>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

</body>
</html>