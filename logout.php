<?php

// abre a sessão pra poder destruir ela
if(!isset($_SESSION)) {
    session_start();
}
session_destroy();
header('Location: index.php');
exit;
?>