# Site de Casamento — Lista de Presentes com Pix

Site de lista de presentes que desenvolvi para o meu casamento, publicado e usado pelos convidados. O convidado escolhe um presente, deixa o nome e uma mensagem para os noivos e paga via Pix gerado na hora pela API do Mercado Pago.

## Funcionalidades

- **Lista de presentes** em cards (Bootstrap 5), carregada de `data/presentes.json`
- **Confirmação do presente** com nome do convidado e mensagem para os noivos
- **Pagamento Pix** via API do Mercado Pago: QR Code e código copia-e-cola gerados na hora, com chave de idempotência para evitar cobrança duplicada
- **Verificação automática de pagamento**: a página consulta o status a cada 3 segundos (polling) e redireciona para a tela de agradecimento quando o pagamento é aprovado
- **Painel administrativo** protegido por senha e sessão: cadastro de novos presentes e histórico de transações e mensagens dos convidados
- Persistência simples em arquivos JSON, sem banco de dados

## Tecnologias

- PHP (sem framework)
- Bootstrap 5
- API do Mercado Pago (pagamentos Pix)
- JSON como armazenamento

## Como rodar

Requer PHP 8+ com a extensão cURL habilitada.

```bash
php -S localhost:8000
```

Depois abra `http://localhost:8000` no navegador.

Para o pagamento funcionar, configure em `data/processar_pagamento.php`:

1. `$access_token` — seu Access Token do Mercado Pago
2. O e-mail titular da conta no campo `payer.email`

E defina a senha do painel em `admin.php`, na constante `ADMIN_PASSWORD`.

## Estrutura

```
├── index.php                  # Lista de presentes
├── confirmar.php              # Confirmação e mensagem do convidado
├── verificar_status.php       # Endpoint JSON de status do pagamento
├── admin.php                  # Painel administrativo (login + cadastro + histórico)
└── data/
    ├── presentes.json         # Presentes cadastrados
    ├── recebidos.exemplo.json # Exemplo do registro de transações
    └── processar_pagamento.php # Integração com a API do Mercado Pago
```

## Observação

Este repositório contém a versão de desenvolvimento do site. A versão publicada rodou em hospedagem compartilhada durante o período do casamento, com os dados reais dos convidados — que não estão neste repositório.
