**AnnaFell**

Venda de Hardware e Periféricos.

Sistema em PHP + MySQL com área do cliente e painel administrativo.
Migrado de arquivos `.dat` para banco de dados relacional com 4 tabelas:
`usuarios`, `logins`, `produtos` e `carrinho`.

____________________________________________________________________________________________________________

**Migração de arquivos `.dat` para MySQL**

- Função `banco()` centraliza toda comunicação com o MySQL
- Toda operação que era `fopen`/`fwrite` virou `INSERT`, `UPDATE`, `SELECT` ou `DELETE`
- Cadastro, login, venda e carrinho passaram a persistir no banco
- Sistema de login com indicador no cabeçalho

____________________________________________________________________________________________________________

**Cabeçalho reutilizável (`header.php`)**

- Criado `header.php` reutilizável em todas as páginas
- Avatar/nome clicável que leva ao perfil
- Mostra estado deslogado ("Não logado" + Entrar)
- Contador de carrinho dinâmico no menu

____________________________________________________________________________________________________________

**Página "não logado" (`nao_logado.php`)**

- Criada `nao_logado.php` com aviso e botões organizados
- Botões empilhados, com hierarquia visual (principal / secundário / terciário)

____________________________________________________________________________________________________________

**Foto de perfil**

- Upload com validação: tipo (JPG/PNG/GIF via `getimagesize`) e tamanho (máx. 2MB)
- Arquivo salvo em `img/usuarios/CPF.ext`
- Caminho gravado na coluna `usuarios.foto`
- Fallback: mostra inicial do nome quando não há foto
- Função `form_foto()` no `DLL.php` gera o formulário
- Flash message com auto-esconder em 4s

____________________________________________________________________________________________________________

**Painel do perfil estilo Mercado Livre**

- Sidebar com abas: Início, Minhas compras, Editar foto, Ajuda, Continuar comprando, Sair
- URL controla a aba (`perfil.php?aba=...`)
- Ícones PNG na sidebar (substituindo emojis) com filtro branco automático
- Cards de resumo na aba Início (compras, itens no carrinho, foto personalizada)

____________________________________________________________________________________________________________

**Histórico de compras**

- Consulta agrupada por `numero_venda`
- Card por pedido com data, forma de pagamento, itens e total
- Ordenação decrescente por data

____________________________________________________________________________________________________________

**Validações de cadastro**

- CPF exatamente 11 dígitos
- CEP exatamente 8 dígitos
- `maxlength` e `pattern` no HTML
- Validação dupla (HTML + PHP)
- Mensagens de erro via `flash_cadastro`

____________________________________________________________________________________________________________

**Segurança no login**

- Login único por CPF — não é mais possível sobrescrever login de outro usuário
- Escapamento com `addslashes` nos campos de login
- Cada login aponta para um único CPF

____________________________________________________________________________________________________________

**Controle de estoque**

- Estoque visível no card do produto (verde/amarelo/vermelho)
- Aviso "Últimas X unidades" quando ≤ 10
- Bloqueio de compra quando estoque = 0
- Validação ao adicionar ao carrinho (não ultrapassa o disponível)
- Estoque descontado automaticamente ao finalizar compra

____________________________________________________________________________________________________________

**Métodos HTTP (POST em vez de GET)**

- Botão "Comprar" deixou de ser link GET e virou formulário POST
- Adicionar / remover / atualizar carrinho agora usam POST
- GET mantido apenas para navegação (filtros de categoria, abas)
- Nenhuma senha trafega em URL

____________________________________________________________________________________________________________

**Estrutura de arquivos**

cons.php Credenciais do banco
DLL.php Funções: banco(), contarCarrinho(), form_foto()
enviar_email.php Envio de e-mail (PHPMailer)
composer.json/.lock Dependências

header.php Cabeçalho/menu reutilizável
index.php Vitrine (3 níveis: categoria → subcategoria → produtos)
produtos.php getProdutos() e textoEstoque()

login.php Tela de login
processa_login.php Autenticação
logout.php Encerra sessão
nao_logado.php Página de bloqueio
erro.php Falha de login

cadastro1.php Cadastro etapa 1 (dados pessoais)
salvar_usuario.php INSERT/UPDATE em usuarios
cadastro2.php Cadastro etapa 2 (login/senha)
salvar_login.php INSERT/UPDATE em logins

carrinho.php Adicionar/remover/atualizar/finalizar
confirmar.php Revisão antes de pagar
salvar_venda.php Finaliza compra e desconta estoque

perfil.php Área do cliente (inicio/compras/foto/ajuda)
salvar_foto.php Upload de foto
remover_foto.php Remove foto

admin.php Painel admin (dashboard/produtos/form/vendas/usuarios)

recuperar.php Recuperação de senha (token por e-mail)
trocar_senha.php Troca de senha com token

sobre.php Página institucional
contato.php Página de contato

css/estilo.css Estilos
img/ Imagens (banner, categorias, produtos, usuários, ícones)

____________________________________________________________________________________________________________

**Banco de dados (`annafell`)**

**`usuarios`** — `cpf` (PK), nome, email, endereço, bairro, cidade, estado, cep,
foto, admin, token_verificacao, token_expira.

**`logins`** — `id` (PK), login (UNIQUE), senha (MD5), cpf (FK → usuarios.cpf).

**`produtos`** — `id` (PK), nome, descrição, preço, imagem, categoria,
subcategoria, estoque, ativo.

**`carrinho`** — `id` (PK), cpf_usuario (FK), id_produto (FK), quantidade,
preco_unitario, subtotal, status (`carrinho`/`finalizado`), numero_venda,
forma_pagamento, data_finalizacao, adicionado_em.

____________________________________________________________________________________________________________

**Como executar**

1. PHP 7+, MySQL/MariaDB, Composer
2. Criar o banco `annafell` e importar o schema com as 4 tabelas
3. Configurar `cons.php` com as credenciais do MySQL
4. `composer install`
5. Acessar `http://localhost/annafell/index.php`
6. Para admin: `UPDATE usuarios SET admin = 1 WHERE cpf = 'SEU_CPF';`

____________________________________________________________________________________________________________

**Limitações conhecidas**

- Senhas em MD5 — recomendado `password_hash()` / `password_verify()`
- Queries sem prepared statements — risco de SQL Injection
- Ações do admin via GET (desativar, promover) sem token CSRF
- Finalização de compra sem transação
- Credenciais no código (`cons.php` e `enviar_email.php`)
- Envio de e-mail com falha de autenticação SMTP
- Sem DELETE de usuário — o admin só promove/rebaixa
- Soft delete de produto — preserva histórico de vendas

____________________________________________________________________________________________________________

**Autores**

Desenvolvido por **Anna Engelhardt** e **Luís Brito** © 2026.

