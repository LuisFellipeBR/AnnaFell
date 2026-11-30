<?php
// é incluído em todas as páginas com include "header.php"
if(!isset($_SESSION)) {
    session_start();
}


include_once "cons.php";
require_once "DLL.php";

$logado = isset($_SESSION['cpf_usuario']) && !empty($_SESSION['cpf_usuario']);

// valores padrão pra quando ninguém está logado
$nome_header  = '';
$foto_header  = '';
$inicial      = '?';
$qtd_carrinho = 0;

if ($logado) {
    $cpf_h = $_SESSION['cpf_usuario'];
    // busca o nome e a foto do usuário no banco pra mostrar no canto direito
    $res_h = banco($server, $user, $password, $db,
                   "SELECT nome, foto FROM usuarios WHERE cpf = '$cpf_h'");
    if ($linha_h = $res_h->fetch_assoc()) {
        $nome_header = $linha_h['nome'];
        // só usa a foto se o arquivo existir mesmo na pasta
        if (!empty($linha_h['foto']) && file_exists($linha_h['foto'])) {
            $foto_header = $linha_h['foto'];
        }
        // a inicial do nome serve de avatar quando não tem foto
        if (!empty($nome_header)) {
            $inicial = strtoupper(substr($nome_header, 0, 1));
        }
    }
    // número que aparece do lado de "Carrinho" no menu
    $qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_h);
}

$nomes_categorias = getNomesCategorias();
$subcats          = getSubcats();
?>

<!-- banner do topo do site -->
<div class="af-topo-site">
    <img src="img/banner.jpg" alt="AnnaFell Banner" class="af-banner-principal">
</div>

<!-- barra de navegação -->
<div class="af-navbar">
    <div class="af-nav-container">

        <div class="af-nav-links">
            <a href="index.php">Página Inicial</a>

            <!-- menu Produtos: ao passar o mouse abre as categorias e, dentro delas, as subcategorias -->
            <div class="af-dropdown">
                <a>Produtos ▼</a>
                <div class="af-dropdown-content">
                    <!-- o foreach cria cada categoria e as subcategorias dela, por isso o menu não fica fixo no HTML -->
                    <?php foreach ($nomes_categorias as $slug_cat => $nome_cat): ?>
                        <div class="af-submenu">
                            <a href="index.php?categoria=<?php echo $slug_cat; ?>"><?php echo $nome_cat; ?> ▶</a>
                            <div class="af-submenu-content">
                                <?php foreach ($subcats[$slug_cat] as $slug_sub => $nome_sub): ?>
                                    <a href="index.php?categoria=<?php echo $slug_cat; ?>&subcategoria=<?php echo $slug_sub; ?>">
                                        <?php echo $nome_sub; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- o número do carrinho só aparece se tiver item -->
            <a href="carrinho.php">Carrinho <?php if($qtd_carrinho > 0) echo "($qtd_carrinho)"; ?></a>
            <a href="contato.php">Contato</a>
            <a href="sobre.php">Sobre nós</a>
        </div>

        <!-- canto direito: dados do usuário -->
        <div class="af-usuario-header">
            <!-- logado mostra foto, nome e botão Sair. não logado mostra só o Entrar -->
            <?php if ($logado): ?>
                <a href="perfil.php" class="af-usuario-info-link" title="Meu Perfil">
                    <!-- se tem foto mostra a foto, se não tem mostra a inicial do nome -->
                    <?php if (!empty($foto_header)): ?>
                        <img src="<?php echo $foto_header; ?>" class="af-foto-header" alt="Foto de perfil">
                    <?php else: ?>
                        <div class="af-foto-header af-inicial-avatar"><?php echo $inicial; ?></div>
                    <?php endif; ?>
                </a>

                <div class="af-info-header">
                    <a href="perfil.php" class="af-nome-header af-nome-link"><?php echo $nome_header; ?></a>
                    <a href="logout.php" class="af-link-header af-link-sair">Sair</a>
                    <!-- o botão Admin só aparece pra quem é admin -->
                    <?php if (!empty($_SESSION['admin'])): ?>
                        <a href="admin.php" class="af-link-header af-link-admin">⚙️ Admin</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="af-foto-header af-inicial-avatar af-inicial-deslogado">?</div>
                <div class="af-info-header">
                    <span class="af-nome-header af-nome-deslogado">Não logado</span>
                    <a href="login.php" class="af-link-header af-link-entrar">Entrar</a>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>