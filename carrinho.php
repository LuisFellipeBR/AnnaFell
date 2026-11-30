<?php
// carrinho.php - tela do carrinho e também onde acontecem as ações dele: adicionar, remover, atualizar e finalizar
// as ações chegam por POST e depois a página redireciona pra ela mesma, assim o F5 não repete nada
if(!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";

// só conta como logado se tem o CPF e o login guardados na sessão
$logado = isset($_SESSION['cpf_usuario']) && isset($_SESSION['usuario_logado']);
// sem login o CPF fica vazio
$cpf    = $logado ? $_SESSION['cpf_usuario'] : '';

// Extrai as variáveis do POST (adicionar, remover, atualizar, finalizar, quantidade)
if (count($_POST) > 0) {
    // cria as variáveis a partir do POST ($adicionar, $remover, $atualizar, $finalizar, $quantidade)
    extract($_POST);
}

// ---------- Adicionar sem login ----------
if (isset($adicionar) && !$logado) {
    // não tá logado: guarda o produto na sessão e manda pra tela de aviso, depois do login ele entra no carrinho
    $_SESSION['produto_pendente'] = (int)$adicionar;
    header("Location: nao_logado.php");
    exit();
}

// ---------- Adicionar (logado) com validação de estoque ----------
if (isset($adicionar) && $logado) {
    // (int) força virar número, pra ninguém mandar texto estranho no lugar do id
    $id_produto = (int)$adicionar;

    // pega o preço e o estoque atual do produto
    $res_p = banco($server, $user, $password, $db,
                   "SELECT preco, estoque FROM produtos WHERE id = $id_produto AND ativo = 1");

    if ($linha = $res_p->fetch_assoc()) {
        $preco   = $linha['preco'];
        $estoque = (int)$linha['estoque'];

        // sem estoque: avisa e volta pra loja
        if ($estoque <= 0) {
            $_SESSION['flash'] = ['tipo' => 'erro', 'texto' => '❌ Produto esgotado. Não é possível adicionar.'];
            header("Location: index.php");
            exit();
        }

        // vê se o produto já está no carrinho dessa pessoa
        $res_b = banco($server, $user, $password, $db,
                       "SELECT id, quantidade FROM carrinho
                        WHERE cpf_usuario = '$cpf' AND id_produto = $id_produto AND status = 'carrinho'");

        if ($item = $res_b->fetch_assoc()) {
            // já está: soma 1 na quantidade
            $nova_qtd = $item['quantidade'] + 1;

            // mas não deixa passar do que tem em estoque
            if ($nova_qtd > $estoque) {
                $_SESSION['flash'] = ['tipo' => 'erro', 'texto' => '⚠️ Limite atingido. Só há ' . $estoque . ' unidades em estoque.'];
                header("Location: carrinho.php");
                exit();
            }

            banco($server, $user, $password, $db,
                  "UPDATE carrinho SET quantidade = $nova_qtd WHERE id = {$item['id']}");
        } else {
            // ainda não está: cria o item no carrinho com quantidade 1
            banco($server, $user, $password, $db,
                  "INSERT INTO carrinho (cpf_usuario, id_produto, quantidade, preco_unitario, status)
                   VALUES ('$cpf', $id_produto, 1, $preco, 'carrinho')");
        }
    }
    // sempre redireciona no final, assim o F5 não adiciona de novo
    header("Location: carrinho.php");
    exit();
}

// ---------- Remover ----------
if (isset($remover) && $logado) {
    // o id vem do botão Remover. o cpf_usuario no DELETE garante que a pessoa só apaga item dela
    $id_carrinho = (int)$remover;
    banco($server, $user, $password, $db,
          "DELETE FROM carrinho WHERE id = $id_carrinho AND cpf_usuario = '$cpf' AND status = 'carrinho'");
    header("Location: carrinho.php");
    exit();
}

// ---------- Atualizar ----------
if (isset($atualizar) && $logado) {
    // $quantidade é um array: id do item => quantidade digitada
    foreach ($quantidade as $id_carrinho => $qtd) {
        $id_carrinho = (int)$id_carrinho;
        $qtd = (int)$qtd;

        // quantidade 0 ou menos tira o item do carrinho
        if ($qtd <= 0) {
            banco($server, $user, $password, $db,
                  "DELETE FROM carrinho WHERE id = $id_carrinho AND cpf_usuario = '$cpf'");
        } else {
            // senão confere o estoque do produto
            $res_e = banco($server, $user, $password, $db,
                "SELECT p.estoque FROM carrinho c
                 INNER JOIN produtos p ON p.id = c.id_produto
                 WHERE c.id = $id_carrinho AND c.cpf_usuario = '$cpf'");
            if ($linha_e = $res_e->fetch_assoc()) {
                $estoque = (int)$linha_e['estoque'];
                // se pediu mais do que tem, fica com o máximo do estoque
                if ($qtd > $estoque) $qtd = $estoque;
            }
            // salva a quantidade nova
            banco($server, $user, $password, $db,
                  "UPDATE carrinho SET quantidade = $qtd WHERE id = $id_carrinho AND cpf_usuario = '$cpf'");
        }
    }
    header("Location: carrinho.php");
    exit();
}

// ---------- Finalizar ----------
if (isset($finalizar) && $logado) {
    // vai pra tela de confirmação da compra
    header("Location: confirmar.php");
    exit();
}

// ---------- Flash ----------
$flash_msg  = '';
$flash_tipo = '';
// pega a mensagem deixada por outra parte do código (erro de estoque, por exemplo), aparece uma vez e some
if (isset($_SESSION['flash'])) {
    $flash_msg  = $_SESSION['flash']['texto'];
    $flash_tipo = $_SESSION['flash']['tipo'];
    unset($_SESSION['flash']);
}

// ---------- Listar itens ----------
$itens = [];
$total = 0;
if ($logado) {
    // junta o carrinho com a tabela produtos (INNER JOIN) pra ter nome, imagem e estoque de cada item
    $consulta = "SELECT c.id AS id_carrinho, c.id_produto, c.quantidade, c.preco_unitario, c.subtotal,
                        p.nome, p.imagem, p.estoque
                 FROM carrinho c
                 INNER JOIN produtos p ON p.id = c.id_produto
                 WHERE c.cpf_usuario = '$cpf' AND c.status = 'carrinho'
                 ORDER BY c.adicionado_em DESC";
    $res = banco($server, $user, $password, $db, $consulta);
    // guarda cada item e vai somando o total do carrinho
    while ($linha = $res->fetch_assoc()) {
        $itens[] = $linha;
        $total  += $linha['subtotal'];
    }
}

// total de unidades no carrinho
$qtd_total = 0;
foreach ($itens as $it) { $qtd_total += $it['quantidade']; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Meu Carrinho - AnnaFell</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="af-container">
    <!-- título da página -->
    <h1 class="af-secao-titulo">Meu Carrinho</h1>

    <!-- mensagem flash (erro de estoque, por exemplo) -->
    <?php if (!empty($flash_msg)): ?>
        <div class="af-flash af-flash-<?php echo $flash_tipo; ?>" id="afFlash">
            <?php echo $flash_msg; ?>
        </div>
    <?php endif; ?>

    <!-- 3 situações: não logado, carrinho vazio ou carrinho com itens -->
    <?php if (!$logado): ?>
        <div class="af-carrinho-vazio">
            <p>Você precisa estar logado para ver o carrinho.</p>
            <a href="login.php" class="af-btn">Fazer Login</a>
        </div>
    <?php elseif (empty($itens)): ?>
        <div class="af-carrinho-vazio">
            <p>Seu carrinho está vazio.</p>
            <a href="index.php" class="af-btn">Continuar Comprando</a>
        </div>
    <?php else: ?>
        <!-- um formulário só pra tudo: os botões Atualizar, Remover e Finalizar têm name diferente e o PHP lá em cima descobre qual foi clicado -->
        <form method="POST">
            <div class="af-carrinho-tabela">
                <div class="af-carrinho-linha af-cabecalho">
                    <div class="af-celula-produto">Produto</div>
                    <div class="af-celula-preco">Preço</div>
                    <div class="af-celula-quantidade">Quantidade</div>
                    <div class="af-celula-subtotal">Subtotal</div>
                    <div class="af-celula-acao"></div>
                </div>
                <!-- uma linha da tabela pra cada item do carrinho -->
                <?php foreach ($itens as $item): 
                    $est = textoEstoque($item['estoque']);
                ?>
                <div class="af-carrinho-linha">
                    <div class="af-celula-produto">
                        <img src="<?php echo $item['imagem']; ?>" class="af-carrinho-img">
                        <div>
                            <?php echo $item['nome']; ?>
                            <div class="af-estoque af-estoque-mini <?php echo $est['classe']; ?>">
                                <?php echo $est['texto']; ?>
                            </div>
                        </div>
                    </div>
                    <div class="af-celula-preco">R$ <?php echo number_format($item['preco_unitario'], 2, ',', '.'); ?></div>
                    <div class="af-celula-quantidade">
                        <?php // quantidade: o max é o estoque do produto ?>
                        <input type="number" name="quantidade[<?php echo $item['id_carrinho']; ?>]"
                               value="<?php echo $item['quantidade']; ?>"
                               min="1"
                               max="<?php echo $item['estoque']; ?>"
                               class="af-input-quantidade">
                    </div>
                    <div class="af-celula-subtotal">R$ <?php echo number_format($item['subtotal'], 2, ',', '.'); ?></div>
                    <div class="af-celula-acao">
                        <?php // o value do botão é o id do item, é o que o PHP usa pra remover ?>
                        <button type="submit" name="remover" value="<?php echo $item['id_carrinho']; ?>" class="af-btn-remover">Remover</button>
                    </div>
                </div>
                <?php endforeach; ?>
                <!-- total geral do carrinho -->
                <div class="af-carrinho-total">
                    <div>Total:</div>
                    <div class="af-total-valor">R$ <?php echo number_format($total, 2, ',', '.'); ?></div>
                </div>
            </div>
            <!-- botões: atualizar, finalizar e continuar comprando -->
            <div class="af-carrinho-acoes">
                <button type="submit" name="atualizar" class="af-btn af-btn-auto">Atualizar Quantidades</button>
                <button type="submit" name="finalizar" class="af-btn-finalizar">Finalizar Compra</button>
                <a href="index.php" class="af-btn-voltar">Continuar Comprando</a>
            </div>
        </form>
    <?php endif; ?>
</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>

<!-- faz a mensagem sumir sozinha -->
<script src="js/flash.js"></script>

</body>
</html>