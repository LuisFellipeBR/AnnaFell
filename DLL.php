<?php

// As funções que o site inteiro usa ficam aqui, quase toda página dá um require_once nesse arquivo
function banco($server, $user, $password, $db, $consulta, $keep_open = false)
{
    // abre a conexão com o MySQL usando os dados que vêm do cons.php
    $banco = new mysqli($server, $user, $password, $db);

    // se não conectar, mostra o erro e para tudo
    if ($banco->connect_error) {
        echo "Falha de conexão: (" . $banco->connect_errno . ") - " . $banco->connect_error;
        exit();
    }

    // executa a consulta SQL, se der erro mostra qual foi
    if (!$resultado = $banco->query($consulta)) {
        echo "Falha na consulta: (" . $banco->errno . ") - " . $banco->error;
        exit();
    }

    // $keep_open é opcional: se for true devolve a conexão aberta junto com o resultado,
    // senão fecha a conexão aqui e devolve só o resultado
    if ($keep_open) {
        return (object) ['resultado' => $resultado, 'conn' => $banco];
    } else {
        $banco->close();
        return $resultado;
    }
}

// CARRINHO - Conta quantos itens o usuário tem no carrinho
function contarCarrinho($server, $user, $password, $db, $cpf) {
    // sem CPF quer dizer que ninguém tá logado, então o carrinho é 0
    if (empty($cpf)) return 0;

    // soma as quantidades dos itens que ainda estão no carrinho (status 'carrinho')
    $consulta = "SELECT COALESCE(SUM(quantidade), 0) AS total
                 FROM carrinho
                 WHERE cpf_usuario = '$cpf' AND status = 'carrinho'";
    $res = banco($server, $user, $password, $db, $consulta);

    // devolve o total como número inteiro
    if ($linha = $res->fetch_assoc()) {
        return (int)$linha['total'];
    }
    return 0;
}

// PRODUTOS - Busca todos os produtos ativos do banco
function getProdutos($server, $user, $password, $db) {
    $produtos = [];
    // só pega produto ativo (ativo = 1), os que o admin desativou não aparecem na loja
    $consulta = "SELECT id, nome, descricao, preco, imagem, categoria, subcategoria, estoque
                 FROM produtos
                 WHERE ativo = 1
                 ORDER BY id";
    $resultado = banco($server, $user, $password, $db, $consulta);
    // guarda cada produto num array usando o id dele como chave
    while ($linha = $resultado->fetch_assoc()) {
        $produtos[$linha['id']] = $linha;
    }
    return $produtos;
}

// PRODUTOS - Formata o aviso de estoque do produto
function textoEstoque($estoque) {
    // devolve a classe do css e o texto do aviso de estoque
    // 0 ou menos = esgotado | até 10 = últimas unidades | acima disso = em estoque
    if ($estoque <= 0) return ['classe' => 'af-estoque-esgotado', 'texto' => '❌ Esgotado'];
    if ($estoque <= 10) return ['classe' => 'af-estoque-baixo',     'texto' => '⚠️ Últimas ' . $estoque . ' unidades!'];
    return ['classe' => 'af-estoque-ok', 'texto' => '✅ Em estoque: ' . $estoque . ' unidades'];
}

// CATEGORIAS - Nomes das categorias formatados
function getNomesCategorias() {
    // slug (o que vai na url) => nome que aparece na tela
    return [
        'perifericos' => 'Periféricos',
        'componentes' => 'Componentes',
        'combos'      => 'Combos'
    ];
}

// CATEGORIAS - Subcategorias de cada categoria
function getSubcats() {
    // cada categoria tem as suas subcategorias, também no formato slug => nome
    return [
        'perifericos' => [
            'monitores'  => 'Monitores',  'teclados'   => 'Teclados',
            'mouses'     => 'Mouses',     'headsets'   => 'Headsets',
            'microfones' => 'Microfones', 'webcams'    => 'Webcams',
            'cadeiras'   => 'Cadeiras'
        ],
        'componentes' => [
            'processadores'  => 'Processadores', 'placas-mae'     => 'Placas-Mãe',
            'placas-video'   => 'Placas de Vídeo', 'memorias-ram'   => 'Memórias RAM',
            'armazenamento'  => 'Armazenamento', 'fontes'         => 'Fontes',
            'gabinetes'      => 'Gabinetes',     'refrigeradores' => 'Refrigeradores'
        ],
        'combos' => [
            'camisetas' => 'Camisetas', 'kits' => 'Kits'
        ]
    ];
}

// PERFIL - Formulário de upload/remoção de foto
function form_foto($action, $foto, $tem_foto, $mensagem = '') {
    echo "<div class='af-bloco-foto'>";

    if (!empty($mensagem)) {
        echo "<p class='af-mensagem-foto'>$mensagem</p>";
    }

    echo "<img src='$foto' class='af-foto-perfil-grande' alt='Foto de perfil'>";

    echo "<form action='$action' method='post' enctype='multipart/form-data' class='af-form-foto'>";
    echo "  <label class='af-label-foto'>Escolher imagem (JPG ou PNG - máximo 2MB):</label>";
    echo "  <input type='file' name='imagem' accept='.jpg,.jpeg,.png' required>";
    echo "  <input type='submit' value='Enviar foto' class='af-btn-foto-enviar'>";
    echo "</form>";

    if ($tem_foto) {
        echo "<form action='remover_foto.php' method='post' class='af-form-remover'>";
        echo "  <input type='submit' value='Remover foto' class='af-btn-foto-remover'>";
        echo "</form>";
    }

    echo "</div>";
}

?>