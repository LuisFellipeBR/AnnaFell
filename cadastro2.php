<?php
// o formulário manda pro salvar_login.php
if(!isset($_SESSION)) {
    session_start();
}

if(!isset($_SESSION['cpf_usuario'])) {
    header("Location: cadastro1.php");
    exit();
}


include "cons.php";
require_once "DLL.php";
// CPF da sessão e quantidade do carrinho (pro menu)
$cpf_logado   = $_SESSION['cpf_usuario'] ?? '';
$qtd_carrinho = contarCarrinho($server, $user, $password, $db, $cpf_logado);

// Prepara a mensagem flash (erro de login em uso)
$flash_msg  = '';
$flash_tipo = '';
// pega a mensagem de erro (se tiver) e já apaga da sessão
if (isset($_SESSION['flash_cadastro'])) {
    $flash_msg  = $_SESSION['flash_cadastro']['texto'];
    $flash_tipo = $_SESSION['flash_cadastro']['tipo'];
    unset($_SESSION['flash_cadastro']);
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Cadastro - Etapa 2 - AnnaFell</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>

<?php include "header.php"; ?>

<div class="af-container">
    <div class="af-form-box">
        <h2>Cadastro de Login - Etapa 2</h2>

        <!-- mensagem de erro, ex: login já em uso -->
        <?php if (!empty($flash_msg)): ?>
            <div class="af-flash af-flash-<?php echo $flash_tipo; ?>" id="afFlash">
                <?php echo $flash_msg; ?>
            </div>
        <?php endif; ?>

        <!-- formulário de login e senha, envia pro salvar_login.php -->
        <form method="POST" action="salvar_login.php">
            <div class="af-campo">
                <label>Login:</label>
                <input type="text" name="login" required>
            </div>
            <div class="af-campo">
                <label>Senha:</label>
                <input type="password" name="senha" required>
            </div>
            <button type="submit" class="af-btn">Finalizar Cadastro</button>
        </form>
    </div>
</div>

<div id="af-rodape">Desenvolvido por Anna Engelhardt e Luís Brito © 2026</div>


<script src="js/flash.js"></script>

</body>
</html>