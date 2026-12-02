<?php
// index.php - página inicial da loja
// ela serve pra 3 telas diferentes dependendo da url: categorias (nível 1), subcategorias (nível 2) e produtos (nível 3)

if(!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";

// CPF da sessão e quantidade de itens do carrinho (aparece no menu)
$cpf_logado   = $_SESSION['cpf_usuario'] ?? '';
$qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_logado);

// busca no banco todos os produtos ativos
$produtos = getProdutos($server, $user, $password, $db);
// categorias e subcategorias vêm do DLL.php
$subcats  = getSubcats();
$nomes_categorias = getNomesCategorias();

// confere se a imagem existe na pasta antes de mostrar (evita imagem quebrada)
function imagemExiste($caminho) {
    return file_exists(__DIR__ . '/' . $caminho);
}

// filtros que vêm pela url: index.php?categoria=...&subcategoria=...
$categoria_filtro    = isset($_GET['categoria'])    ? trim($_GET['categoria'])    : '';
$subcategoria_filtro = isset($_GET['subcategoria']) ? trim($_GET['subcategoria']) : '';

// nível 1 = página inicial | nível 2 = escolheu uma categoria | nível 3 = escolheu uma subcategoria (mostra os produtos)
$nivel = 1;
if (!empty($subcategoria_filtro)) $nivel = 3;
elseif (!empty($categoria_filtro)) $nivel = 2;

// título que aparece em cima da lista
$titulo = '';
if ($nivel === 3) {
    // no nível 3 deixa só os produtos da subcategoria escolhida
    $produtos = array_filter($produtos, function($p) use ($subcategoria_filtro) {
        return isset($p['subcategoria']) && $p['subcategoria'] === $subcategoria_filtro;
    });
    $titulo = $subcats[$categoria_filtro][$subcategoria_filtro] ?? 'Produtos';
} elseif ($nivel === 2) {
    $titulo = $nomes_categorias[$categoria_filtro] ?? 'Categoria';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>AnnaFell - Loja Virtual</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="af-container">

    <!-- banner da loja -->
    <div class="af-banner-destaque">
        <h1>AnnaFell</h1>
        <p>TECNOLOGIA QUE CONECTA. QUALIDADE QUE TRANSFORMA.</p>
    </div>

    <!-- nível 1: cards das categorias e 'Mais Vendidos' -->
    <?php if ($nivel === 1): ?>
        <div class="af-categorias-grid">
            <?php
            foreach ($nomes_categorias as $slug => $nome):
                // foto da categoria (img/cat-nome.jpg), se existir
                $img = "img/cat-$slug.jpg";
            ?>
                <?php // cada card leva pra index.php?categoria=... ?>
                <a href="index.php?categoria=<?php echo $slug; ?>" class="af-link-limpo">
                    <div class="af-categoria-card">
                        <?php // só mostra a imagem se ela existir ?>
                        <?php if (imagemExiste($img)): ?>
                            <img src="<?php echo $img; ?>" alt="<?php echo $nome; ?>">
                        <?php endif; ?>
                        <h3><?php echo $nome; ?></h3>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- 'Mais Vendidos': pega 1 produto de cada subcategoria pra mostrar na página inicial -->
        <h2 class="af-secao-titulo-destaque">🔥 Mais Vendidos</h2>
        <div class="af-produtos">
            <?php
            // lista dos produtos que vão aparecer em destaque
            $produtos_destaque = [];
            $todas_subcats = [];
            // junta todas as subcategorias numa lista só
            foreach ($subcats as $cat => $subs) {
                foreach ($subs as $slug => $nome) {
                    $todas_subcats[] = ['categoria' => $cat, 'subcategoria' => $slug];
                }
            }
            // pra cada subcategoria pega o primeiro produto que achar e passa pra próxima (break)
            foreach ($todas_subcats as $alvo) {
                foreach ($produtos as $id => $produto) {
                    if (isset($produto['categoria']) && $produto['categoria'] === $alvo['categoria']
                        && isset($produto['subcategoria']) && $produto['subcategoria'] === $alvo['subcategoria']) {
                        $produtos_destaque[] = ['id' => $id, 'produto' => $produto];
                        break;
                    }
                }
            }
            foreach ($produtos_destaque as $item):
                $id = $item['id'];
                $produto = $item['produto'];
                // aviso de estoque do produto (esgotado, últimas unidades ou em estoque)
                $est = textoEstoque($produto['estoque']);
            ?>
                <?php // card do produto: imagem, nome, descrição, estoque e preço ?>
                <div class="af-produto">
                    <img src="<?php echo $produto['imagem']; ?>" class="af-produto-img" alt="<?php echo $produto['nome']; ?>">
                    <h3><?php echo $produto['nome']; ?></h3>
                    <p><?php echo $produto['descricao']; ?></p>

                    <span class="af-estoque <?php echo $est['classe']; ?>">
                        <?php echo $est['texto']; ?>
                    </span>

                    <p class="af-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>

                    <?php // só mostra o botão Comprar se tem estoque, senão mostra 'Indisponível' ?>
                    <?php if ($produto['estoque'] > 0): ?>
                        <form method="POST" action="carrinho.php" class="af-form-comprar">
                            <input type="hidden" name="adicionar" value="<?php echo $id; ?>">
                            <button type="submit" class="af-btn-comprar">Comprar</button>
                        </form>
                    <?php else: ?>
                        <span class="af-btn-comprar af-btn-esgotado">Indisponível</span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

    <?php elseif ($nivel === 2): ?>
        <!-- nível 2: subcategorias da categoria escolhida -->
        <h2 class="af-secao-titulo"><?php echo $titulo; ?></h2>
        <div class="af-texto-centro">
            <a href="index.php" class="af-btn af-btn-inline">← Voltar às categorias</a>
        </div>
        <?php
        // pega as subcategorias da categoria escolhida
        $subs = $subcats[$categoria_filtro] ?? [];
        if (empty($subs)):
        ?>
            <div class="af-carrinho-vazio">
                <p>Nenhuma subcategoria cadastrada.</p>
            </div>
        <?php else: ?>
            <div class="af-categorias-grid">
                <?php foreach ($subs as $slug => $nome):
                    // foto da subcategoria (img/sub-nome.jpg), se existir
                    $img = "img/sub-$slug.jpg";
                ?>
                    <a href="index.php?categoria=<?php echo $categoria_filtro; ?>&subcategoria=<?php echo $slug; ?>" class="af-link-limpo">
                        <div class="af-categoria-card">
                            <?php if (imagemExiste($img)): ?>
                                <img src="<?php echo $img; ?>" alt="<?php echo $nome; ?>">
                            <?php endif; ?>
                            <h3><?php echo $nome; ?></h3>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- nível 3: produtos da subcategoria escolhida -->
        <h2 class="af-secao-titulo"><?php echo $titulo; ?></h2>
        <div class="af-texto-centro">
            <a href="index.php?categoria=<?php echo $categoria_filtro; ?>" class="af-btn af-btn-inline">← Voltar para <?php echo $nomes_categorias[$categoria_filtro] ?? 'categoria'; ?></a>
        </div>
        <div class="af-produtos">
            <!-- se não tiver nenhum produto mostra um aviso -->
            <?php if (empty($produtos)): ?>
                <div class="af-carrinho-vazio">
                    <p>Nenhum produto nessa subcategoria.</p>
                </div>
            <?php else: ?>
                <?php foreach ($produtos as $id => $produto):
                    // aviso de estoque de cada produto
                    $est = textoEstoque($produto['estoque']);
                ?>
                    <div class="af-produto">
                        <img src="<?php echo $produto['imagem']; ?>" class="af-produto-img" alt="<?php echo $produto['nome']; ?>">
                        <h3><?php echo $produto['nome']; ?></h3>
                        <p><?php echo $produto['descricao']; ?></p>

                        <span class="af-estoque <?php echo $est['classe']; ?>">
                            <?php echo $est['texto']; ?>
                        </span>

                        <p class="af-preco">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>

                        <?php if ($produto['estoque'] > 0): ?>
                            <form method="POST" action="carrinho.php" class="af-form-comprar">
                                <input type="hidden" name="adicionar" value="<?php echo $id; ?>">
                                <button type="submit" class="af-btn-comprar">Comprar</button>
                            </form>
                        <?php else: ?>
                            <span class="af-btn-comprar af-btn-esgotado">Indisponível</span>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endif; ?>

</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>

</body>
</html>