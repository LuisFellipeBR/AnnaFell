// ============================================================
// js/admin.js - Funções do painel de administração
// Usado em: admin.php
// ============================================================

// só começa depois que a página terminou de carregar
document.addEventListener('DOMContentLoaded', function() {

    // ---------------------------------------------------------
    // 1. Troca dinâmica de subcategorias
    // ---------------------------------------------------------
    // pega o select de categoria
    var selCat = document.getElementById('sel-categoria');
    if (selCat) {
        // quando trocar a categoria chama a função lá embaixo que atualiza as subcategorias
        selCat.addEventListener('change', atualizarSubcats);
    }

    // ---------------------------------------------------------
    // 2. Confirmação para DESATIVAR produto
    // ---------------------------------------------------------
    // pega todos os botões 'Desativar' da tabela
    var botoesDesativar = document.querySelectorAll('.af-admin-btn-mini-perigo');
    // o forEach repete o mesmo código pra cada botão
    botoesDesativar.forEach(function(botao) {
        botao.addEventListener('click', function(evento) {
            // confirm abre o OK/Cancelar, se cancelar o link não é seguido (preventDefault)
            if (!confirm('Remover este produto da loja? O histórico de vendas é preservado.')) {
                evento.preventDefault();
            }
        });
    });

    // ---------------------------------------------------------
    // 3. Confirmação para REATIVAR produto
    // ---------------------------------------------------------
    // mesma ideia, mas pros botões 'Reativar'
    var botoesReativar = document.querySelectorAll('.af-admin-btn-mini-sucesso');
    botoesReativar.forEach(function(botao) {
        botao.addEventListener('click', function(evento) {
            if (!confirm('Reativar este produto?')) {
                evento.preventDefault();
            }
        });
    });

});

// ---------------------------------------------------------
// Função que troca as subcategorias quando muda a categoria
// ---------------------------------------------------------
function atualizarSubcats() {
    var selCat = document.getElementById('sel-categoria');
    // se o select não existe nessa página, sai da função
    if (!selCat) return;

    // categoria que está selecionada agora
    var cat = selCat.value;
    // o PHP manda as subcategorias num atributo data-subcats, em formato JSON
    var dados = selCat.getAttribute('data-subcats');
    // select das subcategorias, que vai ser preenchido de novo
    var selSub = document.getElementById('sel-subcategoria');

    // se faltar qualquer um dos dois, para
    if (!selSub || !dados) return;

    var subcats;
    // o JSON.parse pode dar erro, por isso fica dentro de um try/catch
    try {
        // transforma o texto JSON em objeto do JavaScript
        subcats = JSON.parse(dados);
    } catch (erro) {
        return;
    }

    // limpa as opções antigas
    selSub.innerHTML = '';

    // se a categoria não tem subcategorias, para aqui
    if (!subcats[cat]) return;

    // cria uma <option> nova pra cada subcategoria da categoria escolhida
    for (var slug in subcats[cat]) {
        // hasOwnProperty garante que só pega as propriedades do próprio objeto
        if (subcats[cat].hasOwnProperty(slug)) {
            var opcao = document.createElement('option');
            opcao.value = slug;
            opcao.textContent = subcats[cat][slug];
            // coloca a opção dentro do select
            selSub.appendChild(opcao);
        }
    }
}