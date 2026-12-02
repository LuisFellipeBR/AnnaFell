<?php
// salvar_usuario.php - recebe o formulário da etapa 1, valida tudo e salva na tabela usuarios
// se der erro volta pro cadastro1 com uma mensagem, se der certo vai pra etapa 2
session_start();
include "cons.php";
require_once "DLL.php";

// transforma cada campo do formulário em variável ($nome, $email, $cpf...)
extract($_POST);


// VALIDAÇÃO: CPF

// tira tudo que não for número (pontos, traços etc)
$cpf_limpo = preg_replace('/[^0-9]/', '', $cpf);

// o CPF tem que ter exatamente 11 dígitos. se não tiver, guarda a mensagem de erro na sessão e volta pro formulário
if (strlen($cpf_limpo) < 11) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ CPF inválido. Digite os 11 números do CPF.'
    ];
    header("Location: cadastro1.php");
    exit();
}

// e também não pode ter dígito sobrando
if (strlen($cpf_limpo) > 11) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ CPF com números a mais. Deve ter exatamente 11 dígitos.'
    ];
    header("Location: cadastro1.php");
    exit();
}


// VALIDAÇÃO: CEP

// mesma ideia do CPF, só que o CEP tem 8 dígitos
$cep_limpo = preg_replace('/[^0-9]/', '', $cep);

if (strlen($cep_limpo) < 8) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ CEP inválido. Digite os 8 números do CEP.'
    ];
    header("Location: cadastro1.php");
    exit();
}

if (strlen($cep_limpo) > 8) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ CEP com números a mais. Deve ter exatamente 8 dígitos.'
    ];
    header("Location: cadastro1.php");
    exit();
}


// VALIDAÇÃO: E-MAIL

// filter_var confere se o e-mail tem um formato válido
$email_limpo = filter_var(trim($email), FILTER_VALIDATE_EMAIL);

if (!$email_limpo) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ E-mail inválido. Digite um e-mail válido.'
    ];
    header("Location: cadastro1.php");
    exit();
}


// VALIDAÇÃO: Campos obrigatórios

// nenhum campo obrigatório pode ficar vazio (trim tira os espaços das pontas)
if (empty(trim($nome)) || empty(trim($endereco)) || empty(trim($bairro)) ||
    empty(trim($cidade)) || empty(trim($estado))) {
    $_SESSION['flash_cadastro'] = [
        'tipo'  => 'erro',
        'texto' => '❌ Preencha todos os campos obrigatórios.'
    ];
    header("Location: cadastro1.php");
    exit();
}


// Limita tamanho para respeitar as colunas do banco

$nome     = substr(trim($nome), 0, 100);
$endereco = substr(trim($endereco), 0, 100);
$bairro   = substr(trim($bairro), 0, 50);
$cidade   = substr(trim($cidade), 0, 50);
// a sigla do estado sempre em maiúsculo
$estado   = strtoupper(substr(trim($estado), 0, 2));

// Salva no banco (INSERT ou UPDATE)

// vê se esse CPF já está cadastrado
$verifica = "SELECT cpf FROM usuarios WHERE cpf = '$cpf_limpo'";
$res = banco($server, $user, $password, $db, $verifica);

// se já existe só atualizo os dados, se não existe crio um cadastro novo
if ($res->fetch_assoc()) {
    // Atualiza usuário existente
    $sql = "UPDATE usuarios 
            SET nome = '$nome',
                email = '$email_limpo',
                endereco = '$endereco',
                bairro = '$bairro',
                cidade = '$cidade',
                estado = '$estado',
                cep = '$cep_limpo'
            WHERE cpf = '$cpf_limpo'";
} else {
    // Insere novo usuário
    $sql = "INSERT INTO usuarios (cpf, nome, email, endereco, bairro, cidade, estado, cep) 
            VALUES ('$cpf_limpo', '$nome', '$email_limpo', '$endereco', '$bairro', '$cidade', '$estado', '$cep_limpo')";
}

// executa o INSERT ou o UPDATE que foi montado acima
banco($server, $user, $password, $db, $sql);

// guarda o CPF na sessão pra etapa 2 saber de quem é o login
$_SESSION['cpf_usuario'] = $cpf_limpo;
// vai pra etapa 2 do cadastro
header("Location: cadastro2.php");
exit();
?>