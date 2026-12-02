<?php
// login.php - tela de login (só o formulário)
// quem confere o usuário e a senha é o processa_login.php

if(!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";

// mensagem que aparece em cima do formulário (se tiver)
$mensagem = '';
// quando acabou de se cadastrar a url vem com ?cadastro=ok e eu mostro a mensagem de sucesso
if (isset($_GET['cadastro']) && $_GET['cadastro'] == 'ok') {
    $mensagem = '<p class="af-msg-sucesso">✅ Cadastro realizado com sucesso! Faça login.</p>';
} elseif (isset($_SESSION['produto_pendente'])) {
    // ou avisa que precisa logar pra colocar o produto no carrinho (o produto ficou guardado na sessão)
    $mensagem = '<p class="af-msg-aviso">🔒 Faça login para adicionar o produto ao carrinho.</p>';
}

// CPF de quem tá logado (vazio se ninguém logou) e quantidade de itens do carrinho
$cpf_logado   = $_SESSION['cpf_usuario'] ?? '';
$qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_logado);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Login - AnnaFell</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<!-- menu do topo (header.php) -->
<?php include "header.php"; ?>

<div class="af-container">
    <div class="af-form-box">
        <h2>Login</h2>
        <?php echo $mensagem; ?>
        <!-- o formulário manda login e senha por POST pro processa_login.php -->
        <form method="POST" action="processa_login.php">
            <div class="af-campo">
                <label>Login:</label>
                <input type="text" name="login" required>
            </div>
            <div class="af-campo">
                <label>Senha:</label>
                <input type="password" name="senha" required>
            </div>
            <button type="submit" class="af-btn">Entrar</button>
            
            <!-- link da recuperação de senha -->
            <p class="af-link-esqueci-senha">
                <a href="recuperar.php">Esqueci minha senha</a>
            </p>
            
        </form>
        <!-- botões pra criar conta ou voltar pra loja -->
        <div class="af-botoes-laterais">
            <a class="af-btn-login" href="cadastro1.php">Cadastrar novo usuário</a>
            <a class="af-btn-login" href="index.php">Voltar à loja</a>
        </div>
    </div>
</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>

</body>
</html>