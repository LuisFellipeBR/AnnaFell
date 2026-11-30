<?php
// remover_foto.php - apaga a foto de perfil da pessoa (o arquivo e o registro no banco)
// abre a sessão se ainda não estiver aberta
if(!isset($_SESSION)) {
    session_start();
}
// conexão com o banco e funções
include "cons.php";
require_once "DLL.php";

// precisa estar logado
if (!isset($_SESSION['cpf_usuario']) || empty($_SESSION['cpf_usuario'])) {
    header("Location: nao_logado.php");
    exit();
}

$cpf = $_SESSION['cpf_usuario'];

// apaga o arquivo da foto testando todas as extensões possíveis
foreach (['jpg', 'jpeg', 'png', 'gif'] as $ext) {
    $arq = "img/usuarios/" . $cpf . "." . $ext;
    if (file_exists($arq)) {
        @unlink($arq);
    }
}

// limpa o campo foto desse usuário no banco
banco($server, $user, $password, $db,
      "UPDATE usuarios SET foto = NULL WHERE cpf = '$cpf'");

// avisa que deu certo e volta pra aba da foto
$_SESSION['flash'] = ['tipo' => 'sucesso', 'texto' => '✅ Foto removida com sucesso.'];
header("Location: perfil.php?aba=foto");
exit();
?>