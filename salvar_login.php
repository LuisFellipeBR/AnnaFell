<?php
// salvar_login.php - etapa 2 do cadastro: salva o login e a senha na tabela logins
// abre a sessão se ainda não estiver aberta
if(!isset($_SESSION)) {
    session_start();
}
include "cons.php";
require_once "DLL.php";

extract($_POST); // Cria $login e $senha
// o CPF da pessoa ficou na sessão desde a etapa 1
$cpf = $_SESSION['cpf_usuario'] ?? '';

// sem CPF = pulou a etapa 1, então volta pro começo
if (empty($cpf)) {
    header("Location: cadastro1.php");
    exit();
}

// a senha vai pro banco em MD5, não em texto puro
$senha_criptografada = md5($senha);

// Verifica se o login já existe e busca o CPF do dono
$verifica = "SELECT cpf FROM logins WHERE login = '$login'";
$res = banco($server, $user, $password, $db, $verifica);

if ($linha = $res->fetch_assoc()) {
    // O login já existe. Vamos ver de quem é.
    if ($linha['cpf'] == $cpf) {
        // É o mesmo CPF. Pode atualizar a senha.
        $sql = "UPDATE logins 
                SET senha = '$senha_criptografada'
                WHERE login = '$login' AND cpf = '$cpf'";
        banco($server, $user, $password, $db, $sql);
    } else {
        // O login pertence a OUTRO CPF! Bloqueia o cadastro.
        $_SESSION['flash_cadastro'] = [
            'tipo'  => 'erro',
            'texto' => '❌ Este login já está em uso por outro usuário. Escolha outro.'
        ];
        header("Location: cadastro2.php");
        exit();
    }
} else {
    // O login não existe. Pode inserir.
    $sql = "INSERT INTO logins (login, senha, cpf) 
            VALUES ('$login', '$senha_criptografada', '$cpf')";
    banco($server, $user, $password, $db, $sql);
}

// o cadastro acabou, então tira o CPF da sessão (a pessoa ainda precisa fazer login)
unset($_SESSION['cpf_usuario']);
// manda pro login com ?cadastro=ok pra aparecer a mensagem de sucesso
header("Location: login.php?cadastro=ok");
exit();
?>