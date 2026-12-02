// ============================================================
// js/flash.js - Remove a mensagem flash automaticamente
// Usado em: cadastro1.php, carrinho.php, perfil.php, admin.php
// ============================================================

// espera a página carregar inteira
window.addEventListener('load', function() {
    // pega a caixa de mensagem (id afFlash)
    var flash = document.getElementById('afFlash');

    // se não tem mensagem nessa página, não faz nada
    if (!flash) return;

    // depois de 4 segundos começa a esconder
    setTimeout(function() {
        // efeito de sumir devagar (fade) em meio segundo
        flash.style.transition = 'opacity .5s';
        flash.style.opacity = '0';

        // quando o fade termina tira a caixa de vez da tela
        setTimeout(function() {
            flash.style.display = 'none';
        }, 500);
    }, 4000);
});