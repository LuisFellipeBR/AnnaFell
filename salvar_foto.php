
<?php
if (!isset($_SESSION)) {
    session_start();
}

include "cons.php";
require_once "DLL.php";

if (!isset($_SESSION['cpf_usuario']) || empty($_SESSION['cpf_usuario'])) {
    $_SESSION['flash'] = [
        'tipo' => 'erro',
        'texto' => '❌ Você precisa estar logado.'
    ];
    header("Location: nao_logado.php");
    exit();
}

$cpf = $_SESSION['cpf_usuario'];

if (!isset($_FILES['imagem']) || $_FILES['imagem']['error'] != UPLOAD_ERR_OK) {
    $_SESSION['flash'] = [
        'tipo' => 'erro',
        'texto' => '❌ Nenhum arquivo foi enviado. Selecione uma imagem.'
    ];
    header("Location: perfil.php?aba=foto");
    exit();
}

$arquivo = $_FILES['imagem'];

// Verifica a extensão do arquivo
$extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));

$extensoes_permitidas = ['jpg', 'jpeg', 'png'];

if (!in_array($extensao, $extensoes_permitidas)) {
    $_SESSION['flash'] = [
        'tipo' => 'erro',
        'texto' => '❌ Formato inválido. Use JPG, JPEG ou PNG.'
    ];
    header("Location: perfil.php?aba=foto");
    exit();
}

// Verifica o tamanho máximo de 2MB
if ($arquivo['size'] > 2 * 1024 * 1024) {
    $_SESSION['flash'] = [
        'tipo' => 'erro',
        'texto' => '❌ Imagem muito grande. Máximo 2MB.'
    ];
    header("Location: perfil.php?aba=foto");
    exit();
}

// Define a pasta onde as fotos serão salvas
$pasta = "img/usuarios/";

if (!is_dir($pasta)) {
    mkdir($pasta, 0755, true);
}

// Define o nome do arquivo utilizando o CPF
$nome_arquivo = $pasta . $cpf . "." . $extensao;

// Remove a foto antiga, caso exista
foreach (['jpg', 'jpeg', 'png'] as $ext) {
    $antiga = $pasta . $cpf . "." . $ext;

    if (file_exists($antiga)) {
        unlink($antiga);
    }
}

// Move a imagem para a pasta de usuários
if (!move_uploaded_file($arquivo['tmp_name'], $nome_arquivo)) {
    $_SESSION['flash'] = [
        'tipo' => 'erro',
        'texto' => '❌ Não foi possível salvar a imagem.'
    ];
    header("Location: perfil.php?aba=foto");
    exit();
}

// Atualiza o caminho da foto no banco de dados
$consulta = "UPDATE usuarios SET foto = '$nome_arquivo' WHERE cpf = '$cpf'";

banco($server, $user, $password, $db, $consulta);

// Mensagem de sucesso
$_SESSION['flash'] = [
    'tipo' => 'sucesso',
    'texto' => '✅ Foto atualizada com sucesso!'
];

header("Location: perfil.php?aba=foto");
exit();
?>
