<?php
// processa_login.php - confere o login e a senha que vieram do formulário (login.php)
// não mostra tela nenhuma, só redireciona pra outra página no final

if(!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";


if (isset($_POST['login'])) {
    extract($_POST); // Cria $login e $senha

    // as senhas ficam guardadas em MD5 no banco, então transformo a digitada em MD5 pra comparar
    $senha_criptografada = md5($senha);

    // procura o login na tabela logins pra pegar a senha guardada e o CPF
    $consulta = "SELECT senha, cpf FROM logins WHERE login = '$login'";
    $resultado = banco($server, $user, $password, $db, $consulta);

    // achou o login?
    if ($linha = $resultado->fetch_assoc()) {
        // compara a senha digitada com a do banco
        if ($senha_criptografada === $linha['senha']) {
            // senha certa: guarda na sessão quem logou (login e CPF), é isso que mantém a pessoa logada
            $_SESSION['usuario_logado'] = $login;
            $_SESSION['cpf_usuario']    = $linha['cpf'];

            // Verifica se é admin
            $cpf_login = $linha['cpf'];
            $res_admin = banco($server, $user, $password, $db,
                               "SELECT admin FROM usuarios WHERE cpf = '$cpf_login'");
            if ($linha_admin = $res_admin->fetch_assoc()) {
                // admin = 1 libera o painel de administração, se não for admin garante que a marca não fica na sessão
                if ((int)$linha_admin['admin'] === 1) {
                    $_SESSION['admin'] = true;
                } else {
                    unset($_SESSION['admin']);
                }
            }

            // se a pessoa clicou em Comprar antes de logar, o produto ficou guardado na sessão
            // aqui eu coloco ele no carrinho automaticamente
            if (isset($_SESSION['produto_pendente'])) {
                $id_pend = (int)$_SESSION['produto_pendente'];
                unset($_SESSION['produto_pendente']);

                // pega o preço do produto (só se ainda estiver ativo)
                $consulta_p = "SELECT preco FROM produtos WHERE id = $id_pend AND ativo = 1";
                $res_p = banco($server, $user, $password, $db, $consulta_p);
                if ($prod = $res_p->fetch_assoc()) {
                    $cpf_user = $linha['cpf'];
                    $preco    = $prod['preco'];

                    // vê se esse produto já tá no carrinho dessa pessoa
                    $busca = "SELECT id, quantidade FROM carrinho
                              WHERE cpf_usuario = '$cpf_user' AND id_produto = $id_pend AND status = 'carrinho'";
                    $res_b = banco($server, $user, $password, $db, $busca);
                    if ($item = $res_b->fetch_assoc()) {
                        // já estava no carrinho: só soma 1 na quantidade
                        $nova = $item['quantidade'] + 1;
                        banco($server, $user, $password, $db,
                              "UPDATE carrinho SET quantidade = $nova WHERE id = {$item['id']}");
                    } else {
                        // não estava: cria o item novo com quantidade 1
                        banco($server, $user, $password, $db,
                              "INSERT INTO carrinho (cpf_usuario, id_produto, quantidade, preco_unitario, status)
                               VALUES ('$cpf_user', $id_pend, 1, $preco, 'carrinho')");
                    }
                }
            }

            // login certo: vai pro carrinho
            header("Location: carrinho.php");
            exit();
        }
    }
}

// se chegou até aqui, o login ou a senha estavam errados
header("Location: erro.php");
exit();
?>