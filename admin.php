<?php
// admin.php - painel de administração, só admin acessa
// dá pra cadastrar produto, editar, desativar/reativar e ver algumas estatísticas da loja

if(!isset($_SESSION)) {
    session_start();
}
// conexão com o banco e funções do DLL.php
include "cons.php";
require_once "DLL.php";


// BLOQUEIO: só admin entra
if (empty($_SESSION['admin']) || empty($_SESSION['cpf_usuario'])) {
    header("Location: nao_logado.php");
    exit();
}

// CPF do admin logado e quantidade do carrinho dele (aparece no menu)
$cpf_admin = $_SESSION['cpf_usuario'];
$qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_admin);

// CATEGORIAS (vindas do DLL.php)
$nomes_categorias = getNomesCategorias();
$subcats          = getSubcats();

// FLASH
$mensagem = "";
$tipo_mensagem = "";
// pega a mensagem que ficou guardada na sessão (sucesso ou erro), aparece uma vez só
if (isset($_SESSION['flash_admin'])) {
    $mensagem = $_SESSION['flash_admin']['texto'];
    $tipo_mensagem = $_SESSION['flash_admin']['tipo'];
    unset($_SESSION['flash_admin']);
}

// $editando diz qual formulário mostrar: o de edição ou o de cadastro
$editando = false;
$produto_edicao = null;

// DESATIVAR PRODUTO (soft delete)
if (isset($_GET['remover'])) {
    // o id vem pela url (admin.php?remover=5), o (int) garante que é número
    $id_remover = (int)$_GET['remover'];
    // não apago de verdade, só troco ativo pra 0. assim o histórico de vendas continua certo
    banco($server, $user, $password, $db,
          "UPDATE produtos SET ativo = 0 WHERE id = $id_remover");

    // mensagem que vai aparecer depois do redirecionamento
    $_SESSION['flash_admin'] = [
        'tipo' => 'sucesso',
        'texto' => 'Produto removido da loja (histórico preservado).'
    ];
    // volta pra própria página, assim o F5 não repete a ação
    header("Location: admin.php");
    exit();
}


// REATIVAR PRODUTO
if (isset($_GET['reativar'])) {
    $id_reativar = (int)$_GET['reativar'];
    // é o contrário de desativar: ativo volta pra 1
    banco($server, $user, $password, $db,
          "UPDATE produtos SET ativo = 1 WHERE id = $id_reativar");

    $_SESSION['flash_admin'] = [
        'tipo' => 'sucesso',
        'texto' => 'Produto reativado com sucesso.'
    ];
    header("Location: admin.php");
    exit();
}

// PREPARAR EDIÇÃO
if (isset($_GET['editar'])) {
    // ?editar=ID: busca o produto no banco pra preencher o formulário de edição
    $id_editar = (int)$_GET['editar'];
    $consulta = "SELECT * FROM produtos WHERE id = $id_editar";
    $res = banco($server, $user, $password, $db, $consulta);

    // achou o produto: liga o modo edição
    if ($produto_edicao = $res->fetch_assoc()) {
        $editando = true;
    } else {
        $_SESSION['flash_admin'] = [
            'tipo' => 'erro',
            'texto' => 'Produto não encontrado.'
        ];
        header("Location: admin.php");
        exit();
    }
}

// SALVAR EDIÇÃO (POST)
if (isset($_POST['salvar_edicao'])) {
    // aqui é quando clicou em Salvar Alterações no formulário de edição
    extract($_POST); // cria $id_produto, $nome, $preco, $descricao, $categoria, $subcategoria, $estoque

    // converte pros tipos certos (int / float) antes de usar no SQL
    $id_produto   = (int)$id_produto;
    $preco        = (float)$preco;
    $estoque      = (int)$estoque;
    // checkbox marcado vira 1, desmarcado vira 0
    $ativo        = isset($_POST['ativo']) ? 1 : 0;

    // Buscar imagem atual
    $consulta_atual = "SELECT imagem FROM produtos WHERE id = $id_produto";
    $res_atual = banco($server, $user, $password, $db, $consulta_atual);
    $linha_atual = $res_atual->fetch_assoc();
    $imagem_atual = $linha_atual ? $linha_atual['imagem'] : '';

    $caminho_banco = $imagem_atual;
    $erro_upload = false;

    // Upload opcional 
    // a troca de imagem é opcional, só entra aqui se escolheu um arquivo novo
    if ($_FILES['imagem']['name'] != "") {
        $arquivo = $_FILES['imagem'];
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];

        // só aceita JPG, PNG ou GIF e até 2MB
        if (!in_array($extensao, $extensoes_permitidas)) {
            $mensagem = "Formato inválido. Use JPG, PNG ou GIF.";
            $tipo_mensagem = "erro";
            $erro_upload = true;
        } elseif ($arquivo['size'] > 2 * 1024 * 1024) {
            $mensagem = "Imagem muito grande (máx 2MB).";
            $tipo_mensagem = "erro";
            $erro_upload = true;
        } else {
            // a imagem se chama prod_ + id do produto, então a nova substitui a antiga
            $base = "prod_$id_produto";
            $destino = "img/produtos/" . $base . "." . $extensao;

            // Remove versões antigas
            foreach (['jpg', 'jpeg', 'png', 'gif'] as $e) {
                $antigo = "img/produtos/" . $base . "." . $e;
                if (file_exists($antigo)) {
                    unlink($antigo);
                }
            }

            // move o arquivo da pasta temporária pra img/produtos
            if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                $caminho_banco = $destino;
            } else {
                $mensagem = "Erro ao salvar a imagem.";
                $tipo_mensagem = "erro";
                $erro_upload = true;
            }
        }
    }

    // se o upload deu certo (ou nem teve upload), valida os campos
    if (!$erro_upload) {
        // nome, preço maior que 0, categoria e subcategoria são obrigatórios
        // se faltar, volta pro formulário mantendo o que a pessoa digitou
        if ($nome == "" || $preco <= 0 || $categoria == "" || $subcategoria == "") {
            $mensagem = "Preencha todos os campos obrigatórios.";
            $tipo_mensagem = "erro";
            $editando = true;
            $produto_edicao = [
                'id' => $id_produto, 'nome' => $nome, 'preco' => $preco,
                'descricao' => $descricao, 'categoria' => $categoria,
                'subcategoria' => $subcategoria, 'estoque' => $estoque,
                'ativo' => $ativo, 'imagem' => $imagem_atual
            ];
        } else {
            $nome_e = addslashes($nome);
            $desc_e = addslashes($descricao);
            $cat_e  = addslashes($categoria);
            $sub_e  = addslashes($subcategoria);
            $img_e  = addslashes($caminho_banco);

            // atualiza o produto no banco
            banco($server, $user, $password, $db,
                  "UPDATE produtos SET
                      nome = '$nome_e',
                      preco = $preco,
                      descricao = '$desc_e',
                      categoria = '$cat_e',
                      subcategoria = '$sub_e',
                      estoque = $estoque,
                      ativo = $ativo,
                      imagem = '$img_e'
                   WHERE id = $id_produto");

            // deu certo: guarda a mensagem e volta pra lista
            $_SESSION['flash_admin'] = [
                'tipo' => 'sucesso',
                'texto' => 'Produto atualizado com sucesso!'
            ];
            header("Location: admin.php");
            exit();
        }
    } else {
        $editando = true;
        $produto_edicao = [
            'id' => $id_produto, 'nome' => $nome, 'preco' => $preco,
            'descricao' => $descricao, 'categoria' => $categoria,
            'subcategoria' => $subcategoria, 'estoque' => $estoque,
            'ativo' => $ativo, 'imagem' => $imagem_atual
        ];
    }
}

// CADASTRAR NOVO PRODUTO (POST)
if (isset($_POST['cadastrar_produto'])) {
    extract($_POST); // cria $nome, $preco, $descricao, $categoria, $subcategoria, $estoque

    // converte preço e estoque pros tipos certos
    $preco   = (float)$preco;
    $estoque = (int)$estoque;

    // valida os campos obrigatórios
    if ($nome == "" || $preco <= 0 || $categoria == "" || $subcategoria == "") {
        $mensagem = "Preencha todos os campos obrigatórios.";
        $tipo_mensagem = "erro";
    } elseif ($_FILES['imagem']['name'] == "") {
        // sem imagem não cadastra, no cadastro ela é obrigatória
        $mensagem = "Selecione uma imagem.";
        $tipo_mensagem = "erro";
    } else {
        // mesma validação de imagem da edição (extensão e tamanho)
        $arquivo = $_FILES['imagem'];
        $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
        $extensoes_permitidas = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($extensao, $extensoes_permitidas)) {
            $mensagem = "Formato inválido. Use JPG, PNG ou GIF.";
            $tipo_mensagem = "erro";
        } elseif ($arquivo['size'] > 2 * 1024 * 1024) {
            $mensagem = "Imagem muito grande (máx 2MB).";
            $tipo_mensagem = "erro";
        } else {
            // nome único pra imagem: prod_ + horário + número aleatório
            $base = "prod_" . time() . "_" . rand(100, 999);
            $destino = "img/produtos/" . $base . "." . $extensao;

            // se salvou a imagem, grava o produto novo no banco já como ativo
            if (move_uploaded_file($arquivo['tmp_name'], $destino)) {
                $nome_e = addslashes($nome);
                $desc_e = addslashes($descricao);
                $cat_e  = addslashes($categoria);
                $sub_e  = addslashes($subcategoria);
                $img_e  = addslashes($destino);

                banco($server, $user, $password, $db,
                      "INSERT INTO produtos
                         (nome, descricao, preco, imagem, categoria, subcategoria, estoque, ativo)
                       VALUES
                         ('$nome_e', '$desc_e', $preco, '$img_e', '$cat_e', '$sub_e', $estoque, 1)");

                $_SESSION['flash_admin'] = [
                    'tipo' => 'sucesso',
                    'texto' => 'Produto cadastrado com sucesso!'
                ];
                header("Location: admin.php");
                exit();
            } else {
                $mensagem = "Erro ao salvar a imagem no servidor.";
                $tipo_mensagem = "erro";
            }
        }
    }
}


// ESTATÍSTICAS (topo da página)
// cada consulta traz um número: produtos ativos, estoque baixo, nº de vendas e faturamento
$r = banco($server, $user, $password, $db,
           "SELECT COUNT(*) AS t FROM produtos WHERE ativo = 1");
// ?? 0 = se não vier nada usa 0
$total_produtos = (int)($r->fetch_assoc()['t'] ?? 0);

$r = banco($server, $user, $password, $db,
           "SELECT COUNT(*) AS t FROM produtos WHERE ativo = 1 AND estoque <= 10");
$estoque_baixo = (int)($r->fetch_assoc()['t'] ?? 0);

// COUNT(DISTINCT numero_venda) conta cada venda uma vez só, porque uma venda tem vários itens
$r = banco($server, $user, $password, $db,
           "SELECT COUNT(DISTINCT numero_venda) AS t
            FROM carrinho WHERE status = 'finalizado'");
$total_vendas = (int)($r->fetch_assoc()['t'] ?? 0);

// faturamento = soma dos subtotais de tudo que já foi finalizado
$r = banco($server, $user, $password, $db,
           "SELECT COALESCE(SUM(subtotal), 0) AS t
            FROM carrinho WHERE status = 'finalizado'");
$faturamento = (float)($r->fetch_assoc()['t'] ?? 0);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel Admin - AnnaFell</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="af-container">

    <h1 class="af-secao-titulo">⚙️ Painel de Administração</h1>

    <!-- ================= ESTATÍSTICAS ================= -->
    <div class="af-admin-stats">
        <div class="af-admin-stat">
            <span class="af-admin-stat-icone">📦</span>
            <strong><?php echo $total_produtos; ?></strong>
            <span>Produtos ativos</span>
        </div>
        <div class="af-admin-stat af-admin-stat-alerta">
            <span class="af-admin-stat-icone">⚠️</span>
            <strong><?php echo $estoque_baixo; ?></strong>
            <span>Estoque baixo (≤10)</span>
        </div>
        <div class="af-admin-stat">
            <span class="af-admin-stat-icone">🛍️</span>
            <strong><?php echo $total_vendas; ?></strong>
            <span>Vendas finalizadas</span>
        </div>
        <div class="af-admin-stat">
            <span class="af-admin-stat-icone">💰</span>
            <strong>R$ <?php echo number_format($faturamento, 2, ',', '.'); ?></strong>
            <span>Faturamento</span>
        </div>
    </div>

    <!-- mensagem de erro ou sucesso -->
    <?php if ($mensagem != ""): ?>
        <div class="af-flash af-flash-<?php echo $tipo_mensagem; ?>" id="afFlash">
            <?php echo $mensagem; ?>
        </div>
    <?php endif; ?>

    <!-- se está editando mostra o formulário de edição, senão mostra o de cadastro e a lista de produtos -->
    <?php if ($editando && $produto_edicao): ?>
        <!-- ============ EDIÇÃO ============ -->
        <div class="af-form-box af-form-box-grande">
            <h2>✏️ Editando Produto #<?php echo $produto_edicao['id']; ?></h2>

            <!-- enctype multipart permite enviar a imagem junto com o formulário -->
            <form action="admin.php" method="post" enctype="multipart/form-data">
                <!-- o id vai escondido (hidden) pra saber qual produto está sendo editado -->
                <input type="hidden" name="id_produto" value="<?php echo $produto_edicao['id']; ?>">

                <div class="af-campo">
                    <label>Nome do Produto: *</label>
                    <input type="text" name="nome" required maxlength="150"
                           value="<?php echo $produto_edicao['nome']; ?>">
                </div>

                <div class="af-campo">
                    <label>Preço (R$): *</label>
                    <input type="number" step="0.01" min="0" name="preco" required
                           value="<?php echo $produto_edicao['preco']; ?>">
                </div>

                <div class="af-campo">
                    <label>Descrição:</label>
                    <textarea name="descricao" rows="4" maxlength="1000"><?php echo $produto_edicao['descricao']; ?></textarea>
                </div>

                <div class="af-campo">
                    <label>Estoque: *</label>
                    <input type="number" name="estoque" min="0" required
                           value="<?php echo $produto_edicao['estoque']; ?>">
                </div>

                <div class="af-campo">
                    <label>Categoria: *</label>
                    <!-- o data-subcats leva as subcategorias em JSON pro admin.js trocar a lista quando muda a categoria -->
                    <select name="categoria" id="sel-categoria" required
                            data-subcats='<?php echo json_encode($subcats); ?>'>
                        <?php foreach ($nomes_categorias as $slug => $nome_cat): ?>
                            <option value="<?php echo $slug; ?>" <?php if($produto_edicao['categoria']==$slug) echo 'selected'; ?>>
                                <?php echo $nome_cat; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="af-campo">
                    <label>Subcategoria: *</label>
                    <select name="subcategoria" id="sel-subcategoria" required>
                        <?php
                        // mostra as subcategorias da categoria que o produto tem hoje
                        $subs_atuais = $subcats[$produto_edicao['categoria']];
                        foreach ($subs_atuais as $slug => $nome_sub):
                        ?>
                            <option value="<?php echo $slug; ?>" <?php if($produto_edicao['subcategoria']==$slug) echo 'selected'; ?>>
                                <?php echo $nome_sub; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="af-campo">
                    <label>Imagem Atual:</label>
                    <!-- mostra a imagem atual se o arquivo existir -->
                    <?php if ($produto_edicao['imagem'] != "" && file_exists($produto_edicao['imagem'])): ?>
                        <img src="<?php echo $produto_edicao['imagem']; ?>" class="af-admin-preview">
                    <?php endif; ?>
                    <label>Trocar Imagem (opcional — JPG, PNG ou GIF, máx 2MB):</label>
                    <input type="file" name="imagem" accept="image/jpeg,image/png,image/gif">
                    <small class="af-texto-cinza">Deixe em branco para manter a imagem atual.</small>
                </div>

                <!-- checkbox: produto ativo aparece na loja -->
                <div class="af-campo">
                    <label>
                        <input type="checkbox" name="ativo" value="1" <?php if($produto_edicao['ativo']) echo 'checked'; ?>>
                        Produto ativo (aparece na loja)
                    </label>
                </div>

                <button type="submit" name="salvar_edicao" class="af-btn">💾 Salvar Alterações</button>
                <a href="admin.php" class="af-btn af-btn-secundario">Cancelar</a>
            </form>
        </div>

    <?php else: ?>
        <!-- ============ CADASTRO ============ -->
        <div class="af-form-box af-form-box-grande">
            <h2>➕ Cadastrar Novo Produto</h2>

            <form action="admin.php" method="post" enctype="multipart/form-data">
                <div class="af-campo">
                    <label>Nome do Produto: *</label>
                    <input type="text" name="nome" required maxlength="150">
                </div>

                <div class="af-campo">
                    <label>Preço (R$): *</label>
                    <input type="number" step="0.01" min="0" name="preco" required>
                </div>

                <div class="af-campo">
                    <label>Descrição:</label>
                    <textarea name="descricao" rows="4" maxlength="1000"></textarea>
                </div>

                <div class="af-campo">
                    <label>Estoque: *</label>
                    <input type="number" name="estoque" min="0" required value="0">
                </div>

                <div class="af-campo">
                    <label>Categoria: *</label>
                    <select name="categoria" id="sel-categoria" required
                            data-subcats='<?php echo json_encode($subcats); ?>'>
                        <?php foreach ($nomes_categorias as $slug => $nome_cat): ?>
                            <option value="<?php echo $slug; ?>"><?php echo $nome_cat; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="af-campo">
                    <label>Subcategoria: *</label>
                    <select name="subcategoria" id="sel-subcategoria" required>
                        <?php
                        // no cadastro começa mostrando as subcategorias de periféricos (a primeira categoria)
                        $primeira_cat = 'perifericos';
                        foreach ($subcats[$primeira_cat] as $slug => $nome_sub):
                        ?>
                            <option value="<?php echo $slug; ?>"><?php echo $nome_sub; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="af-campo">
                    <label>Imagem (JPG, PNG ou GIF, máx 2MB): *</label>
                    <input type="file" name="imagem" accept="image/jpeg,image/png,image/gif" required>
                </div>

                <button type="submit" name="cadastrar_produto" class="af-btn">➕ Cadastrar Produto</button>
            </form>
        </div>

        <hr class="af-divisor">

        <!-- ============ LISTA ============ -->
        <h2>📦 Produtos Cadastrados</h2>

        <div class="af-admin-tabela-wrapper">
            <table class="af-admin-tabela">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Imagem</th>
                        <th>Nome</th>
                        <th>Categoria</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                        <th>Status</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // busca todos os produtos, os ativos primeiro
                $consulta_lista = "SELECT id, nome, preco, imagem, categoria, subcategoria, estoque, ativo
                                   FROM produtos
                                   ORDER BY ativo DESC, id DESC";
                $resultado_lista = banco($server, $user, $password, $db, $consulta_lista);

                // se tiver produto, faz uma linha da tabela pra cada um
                if ($resultado_lista->num_rows > 0) {
                    while ($prod = $resultado_lista->fetch_assoc()) {
                ?>
                    <?php // linha mais apagada quando o produto está inativo ?>
                    <tr class="<?php echo $prod['ativo'] ? '' : 'af-admin-linha-inativa'; ?>">
                        <td><?php echo $prod['id']; ?></td>
                        <td>
                            <?php if ($prod['imagem'] != "" && file_exists($prod['imagem'])): ?>
                                <img src="<?php echo $prod['imagem']; ?>" class="af-admin-thumb" alt="Produto">
                            <?php else: ?>
                                <span class="af-admin-thumb af-admin-thumb-vazio">?</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $prod['nome']; ?></td>
                        <td><small><?php echo $prod['categoria']; ?> / <?php echo $prod['subcategoria']; ?></small></td>
                        <td>R$ <?php echo number_format($prod['preco'], 2, ',', '.'); ?></td>
                        <td><?php echo $prod['estoque']; ?></td>
                        <?php // status do produto ?>
                        <td>
                            <?php if ($prod['ativo']): ?>
                                <span class="af-admin-badge af-admin-badge-ativo">Ativo</span>
                            <?php else: ?>
                                <span class="af-admin-badge af-admin-badge-inativo">Inativo</span>
                            <?php endif; ?>
                        </td>
                        <?php // botões: editar e desativar/reativar (o admin.js pede confirmação antes) ?>
                        <td class="af-admin-acoes-td">
                            <a href="admin.php?editar=<?php echo $prod['id']; ?>" class="af-admin-btn-mini">✏️ Editar</a>
                            <?php if ($prod['ativo']): ?>
                                <a href="admin.php?remover=<?php echo $prod['id']; ?>"
                                   class="af-admin-btn-mini af-admin-btn-mini-perigo">
                                   🚫 Desativar
                                </a>
                            <?php else: ?>
                                <a href="admin.php?reativar=<?php echo $prod['id']; ?>"
                                   class="af-admin-btn-mini af-admin-btn-mini-sucesso">
                                   ✅ Reativar
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php
                    }
                } else {
                    // sem nenhum produto mostra uma linha avisando
                    echo '<tr><td colspan="8" class="af-texto-centro">Nenhum produto cadastrado.</td></tr>';
                }
                ?>
                </tbody>
            </table>
        </div>

        <div class="af-admin-acoes">
            <a href="index.php" class="af-btn af-btn-secundario">← Ver Loja</a>
        </div>
    <?php endif; ?>

</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>

<script src="js/flash.js"></script>
<script src="js/admin.js"></script>

</body>
</html>