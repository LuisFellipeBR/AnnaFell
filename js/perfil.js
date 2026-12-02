// perfil.js - pede confirmação antes de remover a foto de perfil
// usado só no perfil.php
// espera a página carregar inteira pra depois procurar o botão
document.addEventListener('DOMContentLoaded', function() {
    // pega o botão 'Remover foto' (se a pessoa não tem foto ele nem existe na página)
    var botao = document.querySelector('.af-btn-foto-remover');
    // só continua se o botão existe
    if (botao) {
        // quando clicar no botão
        botao.addEventListener('click', function(evento) {
            // confirm abre aquela janelinha de OK/Cancelar
            if (!confirm('Deseja remover a foto atual?')) {
                // se cancelou, impede o envio do formulário
                evento.preventDefault();
            }
        });
    }
});
