<?php
// perfil.php - área do usuário, tem 4 abas: início, minhas compras, editar foto e ajuda
// a aba que aparece é escolhida pela url (perfil.php?aba=compras)

if(!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";


if (!isset($_SESSION['cpf_usuario']) || empty($_SESSION['cpf_usuario'])) {
    header("Location: nao_logado.php");
    exit();
}


$cpf = $_SESSION['cpf_usuario'];

// Busca dados do usuário
// busca todos os dados do usuário no banco
$consulta = "SELECT * FROM usuarios WHERE cpf = '$cpf'";
$res = banco($server, $user, $password, $db, $consulta);
$usuario = $res->fetch_assoc();

// se o CPF da sessão não existe no banco, trata como não logado
if (!$usuario) {
    header("Location: nao_logado.php");
    exit();
}

// Fallback da foto
$foto_padrao = "img/avatar_padrao.png";
$tem_foto    = false;
$foto_atual  = $foto_padrao;
// primeira letra do nome, serve de avatar quando não tem foto
$inicial     = strtoupper(substr($usuario['nome'], 0, 1));

// só usa a foto do banco se o arquivo ainda existir na pasta
if (!empty($usuario['foto']) && file_exists($usuario['foto'])) {
    $foto_atual = $usuario['foto'];
    $tem_foto   = true;
}

// Aba ativa (whitelist)
// a aba vem pela url, se não vier nada abre o início
$aba = isset($_GET['aba']) ? $_GET['aba'] : 'inicio';
$abas_validas = ['inicio', 'compras', 'foto', 'ajuda'];
// se alguém digitar uma aba que não existe, volta pro início
if (!in_array($aba, $abas_validas)) $aba = 'inicio';

// Flash message
$mensagem      = '';
$tipo_mensagem = '';
// mensagem vinda de outra página (ex: foto atualizada), aparece uma vez e some
if (isset($_SESSION['flash'])) {
    $mensagem      = $_SESSION['flash']['texto'];
    $tipo_mensagem = $_SESSION['flash']['tipo'];
    unset($_SESSION['flash']);
}

// Histórico agrupado por numero_venda
$historico = [];
// busca os itens das compras já finalizadas, com nome e imagem de cada produto
$consulta_hist = "SELECT c.id, c.numero_venda, c.quantidade, c.preco_unitario, c.subtotal,
                         c.forma_pagamento, c.data_finalizacao,
                         p.nome AS produto_nome, p.imagem AS produto_imagem
                  FROM carrinho c
                  INNER JOIN produtos p ON p.id = c.id_produto
                  WHERE c.cpf_usuario = '$cpf' AND c.status = 'finalizado'
                  ORDER BY c.data_finalizacao DESC, c.id DESC";
$res_hist = banco($server, $user, $password, $db, $consulta_hist);
// agrupa por número de venda: cada venda vira um pedido que tem vários itens
while ($linha = $res_hist->fetch_assoc()) {
    $num = $linha['numero_venda'];
    // primeira vez que aparece esse número: cria o pedido
    if (!isset($historico[$num])) {
        $historico[$num] = [
            'numero'    => $num,
            'data'      => $linha['data_finalizacao'],
            'pagamento' => $linha['forma_pagamento'],
            'itens'     => [],
            'total'     => 0
        ];
    }
    // coloca o item dentro do pedido e soma no total dele
    $historico[$num]['itens'][] = $linha;
    $historico[$num]['total']  += $linha['subtotal'];
}
// quantos pedidos a pessoa já fez (aparece no menu e no resumo)
$qtd_compras = count($historico);

$cpf_logado   = $_SESSION['cpf_usuario'] ?? '';
$qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_logado);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Meu Perfil - AnnaFell</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="af-container">
    <div class="af-perfil-wrapper">

        <!-- ================= SIDEBAR ================= -->
        <aside class="af-perfil-sidebar">
            <div class="af-sidebar-usuario">
                <!-- foto do usuário ou, se não tiver, a inicial do nome -->
                <?php if ($tem_foto): ?>
                    <img src="<?php echo $foto_atual; ?>" class="af-sidebar-foto" alt="Foto">
                <?php else: ?>
                    <div class="af-sidebar-foto af-inicial-avatar"><?php echo $inicial; ?></div>
                <?php endif; ?>

                <div class="af-sidebar-nome">
                    <strong><?php echo $usuario['nome']; ?></strong>
                    <span><?php echo $usuario['cpf']; ?></span>
                </div>
            </div>

            <!-- menu lateral: o link da aba atual ganha a classe 'ativo' pra ficar destacado -->
            <nav class="af-sidebar-menu">
                <a href="perfil.php?aba=inicio" class="af-sidebar-link <?php echo $aba === 'inicio' ? 'ativo' : ''; ?>">
                    <img src="img/icones/casa.png" class="af-icone-img" alt="Início"> Início
                </a>
                <a href="perfil.php?aba=compras" class="af-sidebar-link <?php echo $aba === 'compras' ? 'ativo' : ''; ?>">
                    <img src="img/icones/sacola.png" class="af-icone-img" alt="Minhas compras"> Minhas compras
                    <?php if ($qtd_compras > 0): ?>
                        <span class="af-badge"><?php echo $qtd_compras; ?></span>
                    <?php endif; ?>
                </a>
                <a href="perfil.php?aba=foto" class="af-sidebar-link <?php echo $aba === 'foto' ? 'ativo' : ''; ?>">
                    <img src="img/icones/camera.png" class="af-icone-img" alt="Editar foto"> Editar foto
                </a>
                <a href="perfil.php?aba=ajuda" class="af-sidebar-link <?php echo $aba === 'ajuda' ? 'ativo' : ''; ?>">
                    <img src="img/icones/interrogacao.png" class="af-icone-img" alt="Ajuda"> Ajuda
                </a>

                <hr class="af-sidebar-divisor">

                <a href="index.php" class="af-sidebar-link">
                    <img src="img/icones/carrinho.png" class="af-icone-img" alt="Carrinho"> Continuar comprando
                </a>
                <a href="logout.php" class="af-sidebar-link af-sidebar-sair">
                    <img src="img/icones/porta.png" class="af-icone-img" alt="Sair"> Sair
                </a>
            </nav>
        </aside>

        <!-- ================= CONTEÚDO ================= -->
        <main class="af-perfil-conteudo">

            <!-- mensagem flash -->
            <?php if (!empty($mensagem)): ?>
                <div class="af-flash af-flash-<?php echo $tipo_mensagem; ?>" id="afFlash">
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <!-- ---------- ABA: INÍCIO ---------- -->
            <?php if ($aba === 'inicio'): ?>
                <div class="af-card-painel">
                    <h2>Olá, <?php echo $usuario['nome']; ?> 👋</h2>
                    <p class="af-texto-cinza">Bem-vindo ao seu painel AnnaFell.</p>

                    <!-- cards de resumo: compras, carrinho e foto -->
                    <div class="af-resumo-grid">
                        <div class="af-resumo-card">
                            <span class="af-resumo-icone">🛍️</span>
                            <strong><?php echo $qtd_compras; ?></strong>
                            <span>Compra<?php echo $qtd_compras != 1 ? 's' : ''; ?> realizada<?php echo $qtd_compras != 1 ? 's' : ''; ?></span>
                            <a href="perfil.php?aba=compras" class="af-resumo-link">Ver histórico →</a>
                        </div>

                        <div class="af-resumo-card">
                            <span class="af-resumo-icone">🛒</span>
                            <strong><?php echo $qtd_carrinho; ?></strong>
                            <span>Item<?php echo $qtd_carrinho != 1 ? 's' : ''; ?> no carrinho</span>
                            <a href="carrinho.php" class="af-resumo-link">Ir ao carrinho →</a>
                        </div>

                        <div class="af-resumo-card">
                            <span class="af-resumo-icone">📷</span>
                            <strong><?php echo $tem_foto ? 'Sim' : 'Não'; ?></strong>
                            <span>Foto personalizada</span>
                            <a href="perfil.php?aba=foto" class="af-resumo-link">Editar foto →</a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ---------- ABA: MINHAS COMPRAS ---------- -->
            <?php if ($aba === 'compras'): ?>
                <div class="af-card-painel">
                    <h2>🛍️ Minhas compras</h2>

                    <?php if ($qtd_compras === 0): ?>
                        <div class="af-historico-vazio">
                            <p>Você ainda não realizou nenhuma compra.</p>
                            <a href="index.php" class="af-btn-inline af-btn">Explorar Produtos</a>
                        </div>
                    <?php else: ?>
                        <p class="af-historico-subtitulo">
                            <?php echo $qtd_compras; ?> pedido<?php echo $qtd_compras > 1 ? 's' : ''; ?> finalizado<?php echo $qtd_compras > 1 ? 's' : ''; ?>
                        </p>

                        <!-- um card pra cada pedido -->
                        <?php foreach ($historico as $compra): ?>
                            <div class="af-compra-card">
                                <div class="af-compra-header">
                                    <div class="af-compra-numero">
                                        <span class="af-compra-label">Pedido</span>
                                        <strong>#<?php echo $compra['numero']; ?></strong>
                                    </div>
                                    <div class="af-compra-data">
                                        <?php echo date('d/m/Y \à\s H:i', strtotime($compra['data'])); ?>
                                    </div>
                                    <div class="af-compra-pagamento">
                                        💳 <?php echo $compra['pagamento']; ?>
                                    </div>
                                </div>

                                <div class="af-compra-itens">
                                    <?php // itens de cada pedido ?>
                                    <?php foreach ($compra['itens'] as $item): ?>
                                        <div class="af-compra-item">
                                            <img src="<?php echo $item['produto_imagem']; ?>" class="af-compra-item-img" alt="<?php echo $item['produto_nome']; ?>">
                                            <div class="af-compra-item-info">
                                                <strong><?php echo $item['produto_nome']; ?></strong>
                                                <span>
                                                    <?php echo $item['quantidade']; ?> ×
                                                    R$ <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?>
                                                </span>
                                            </div>
                                            <div class="af-compra-item-subtotal">
                                                R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                                <div class="af-compra-total">
                                    <span>Total do pedido:</span>
                                    <strong>R$ <?php echo number_format($compra['total'], 2, ',', '.'); ?></strong>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- ---------- ABA: EDITAR FOTO ---------- -->
            <?php if ($aba === 'foto'): ?>
                <div class="af-card-painel af-card-painel-foto">
                    <h2>📷 Editar foto</h2>
                    <p class="af-texto-cinza af-texto-centro">
                        Envie uma imagem JPG ou PNG com no máximo 2MB.
                    </p>

                    <!-- form_foto() está no DLL.php e monta o formulário de upload -->
                    <?php form_foto("salvar_foto.php", $foto_atual, $tem_foto); ?>
                </div>
            <?php endif; ?>

            <!-- ---------- ABA: AJUDA ---------- -->
            <?php if ($aba === 'ajuda'): ?>
                <div class="af-card-painel">
                    <h2>❓ Ajuda</h2>
                    <p class="af-texto-cinza">Precisa de suporte? Fale com a AnnaFell:</p>

                    <div class="af-ajuda-lista">
                        <div class="af-ajuda-item">
                            <span class="af-ajuda-icone">📱</span>
                            <div>
                                <strong>WhatsApp</strong>
                                <span>(73) 99999-9999</span>
                            </div>
                        </div>
                        <div class="af-ajuda-item">
                            <span class="af-ajuda-icone">📧</span>
                            <div>
                                <strong>E-mail</strong>
                                <span>contato@AnnaFell.com</span>
                            </div>
                        </div>
                        <div class="af-ajuda-item">
                            <span class="af-ajuda-icone">📷</span>
                            <div>
                                <strong>Instagram</strong>
                                <span>@AnnaFell</span>
                            </div>
                        </div>
                        <div class="af-ajuda-item">
                            <span class="af-ajuda-icone">🕐</span>
                            <div>
                                <strong>Atendimento</strong>
                                <span>Seg a Sex: 9h–18h | Sáb: 9h–13h</span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>

<!-- flash.js faz a mensagem sumir, perfil.js pede confirmação antes de remover a foto -->
<script src="js/flash.js"></script>
<script src="js/perfil.js"></script>

</body>
</html>