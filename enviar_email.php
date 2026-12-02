<?php
// enviar_email.php - função que manda o e-mail com o código de recuperação de senha
// usa a biblioteca PHPMailer, que está na pasta vendor (instalada pelo composer)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require 'vendor/autoload.php';
function enviarEmailRecuperacao($destinatario, $token) {
    $mail = new PHPMailer(true);
    try {
        // configuração do servidor SMTP do Gmail
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = 'fellipe30173643@gmail.com'; // E-mail que já funciona
        $mail->Password   = 'xnscwhykcfvcqtvm'; // A senha de app
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom('fellipe30173643@gmail.com', 'AnnaFell');
        $mail->addAddress($destinatario);
        $mail->isHTML(true);
        $mail->Subject = 'Recuperacao de Senha - AnnaFell';
        $mail->Body    = "
            <div style='background-color: #1a0b2e; padding: 30px; font-family: Arial, sans-serif; color: #ffffff;'>
                <h2 style='color: #c77dff;'>AnnaFell</h2>
                <p>Seu codigo de recuperacao e: <b style='font-size: 20px; color: #c77dff;'>$token</b></p>
                <p>Insira este codigo no site para criar uma nova senha.</p>
            </div>";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('Erro PHPMailer: ' . $mail->ErrorInfo);  
        echo 'Falha no envio. Consulte o log do PHP.'; 
    }
}
?>