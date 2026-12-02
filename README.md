┏━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━•°•☆•°•━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┓
|                                                                                                  ***AnnaFell***                                                                                                  |
┗━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━•°•☆•°•━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━┛


 ˚⋆｡˚✿˚⋆｡˚ **Venda de Hardware e Periféricos.** ˚⋆｡˚✿˚⋆｡˚


Sistema completo em PHP + MySQL com área do cliente e painel administrativo. O projeto foi migrado de arquivos `.dat` para um banco de dados relacional robusto composto por 4 tabelas: `usuarios`, `logins`, `produtos` e `carrinho`.


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


 ˚⋆｡˚✿˚⋆｡˚ **Modelo Lógico do Banco de Dados** ˚⋆｡˚✿˚⋆｡˚ 


A imagem abaixo ilustra a estrutura relacional do banco de dados `annafell`, detalhando as chaves primárias (PK), chaves estrangeiras (FK) e os relacionamentos de um para muitos (1:N).


<img width="1536" height="1024" alt="banco" src="https://github.com/user-attachments/assets/4e935d27-60ba-4b81-93e3-63d2a77982d5" />



════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Telas do Sistema** ˚⋆｡˚✿˚⋆｡˚


Aqui estão algumas capturas de tela demonstrando o funcionamento do e-commerce e do painel administrativo:

**Vitrine / Loja**
<img width="1600" height="798" alt="visual" src="https://github.com/user-attachments/assets/bc9cb4a7-d774-4343-a44d-9a95755f8f1e" />


**Carrinho e Checkout**
<img width="1600" height="898" alt="carrinho" src="https://github.com/user-attachments/assets/e15e3672-b821-4595-b8ef-42c80401339d" />


**Painel do Cliente (Perfil)**
<img width="1600" height="898" alt="perfil" src="https://github.com/user-attachments/assets/03884fe4-4264-46d2-95e8-1df6d3d82d25" />


**Painel Administrativo**
<img width="1140" height="925" alt="adm" src="https://github.com/user-attachments/assets/fb122814-cb0e-4f53-9d02-ae264bb17ca5" />

<img width="1183" height="948" alt="produtos" src="https://github.com/user-attachments/assets/7f21c6df-51d3-400e-b5c5-a0c4b3c919b5" />

<img width="631" height="953" alt="editproduto" src="https://github.com/user-attachments/assets/daf9187c-d0fb-4198-b4d5-d5359302f635" />




════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Principais Funcionalidades e Arquitetura** ˚⋆｡˚✿˚⋆｡˚


**Migração e Banco de Dados**
*   Função `banco()` centraliza toda comunicação com o MySQL.
*   Operações migradas de `fopen`/`fwrite` para consultas SQL (`INSERT`, `UPDATE`, `SELECT`, `DELETE`).
*   Sistema de login com indicador visual no cabeçalho.

**Cabeçalho Reutilizável (`header.php`)**
*   Criado para ser incluído em todas as páginas, evitando repetição de código.
*   Avatar e nome clicáveis que levam ao perfil.
*   Contador de carrinho dinâmico no menu.

**Área do Cliente e Perfil**
*   **Foto de Perfil:** Upload com validação de tipo (JPG/PNG/GIF via `getimagesize`) e tamanho (máx. 2MB). Salvo em `img/usuarios/CPF.ext`. Possui fallback para a inicial do nome.
*   **Painel estilo Mercado Livre:** Sidebar com abas controladas pela URL (`perfil.php?aba=...`), histórico de compras agrupado por `numero_venda` e cards de resumo.

**Controle de Estoque e Vendas**
*   Estoque visível no card do produto (verde/amarelo/vermelho).
*   Aviso de "Últimas X unidades" quando ≤ 10.
*   Bloqueio de compra quando o estoque chega a 0.
*   Estoque descontado automaticamente ao finalizar a compra.

**Segurança e Métodos HTTP**
*   Botões de ação (Comprar, Atualizar) usam o método `POST` em vez de `GET` para evitar tráfego de dados na URL.
*   Validação dupla de CPF (11 dígitos) e CEP (8 dígitos) via HTML5 (`pattern`) e PHP.
*   Login único por CPF com escapamento de strings (`addslashes`).


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Estrutura de Arquivos** ˚⋆｡˚✿˚⋆｡˚


| Arquivo | Descrição |
| :--- | :--- |
| `cons.php` | Credenciais do banco de dados. |
| `DLL.php` | Funções core: `banco()`, `contarCarrinho()`, `form_foto()`. |
| `enviar_email.php` | Envio de e-mail (PHPMailer). |
| `composer.json/.lock`| Dependências do projeto. |
| `header.php` | Cabeçalho e menu reutilizável. |
| `index.php` | Vitrine (3 níveis: categoria → subcategoria → produtos). |
| `produtos.php` | Funções `getProdutos()` e `textoEstoque()`. |
| `login.php` | Tela de login. |
| `processa_login.php` | Autenticação de usuário. |
| `logout.php` | Encerra a sessão. |
| `nao_logado.php` | Página de bloqueio de acesso. |
| `erro.php` | Tela de falha de login. |
| `cadastro1.php` | Cadastro etapa 1 (dados pessoais). |
| `salvar_usuario.php` | `INSERT`/`UPDATE` na tabela `usuarios`. |
| `cadastro2.php` | Cadastro etapa 2 (login/senha). |
| `salvar_login.php` | `INSERT`/`UPDATE` na tabela `logins`. |
| `carrinho.php` | Adicionar/remover/atualizar/finalizar carrinho. |
| `confirmar.php` | Revisão antes do pagamento. |
| `salvar_venda.php` | Finaliza a compra e desconta o estoque. |
| `perfil.php` | Área do cliente (abas: início/compras/foto/ajuda). |
| `salvar_foto.php` | Upload de foto de perfil. |
| `remover_foto.php` | Remove a foto de perfil. |
| `admin.php` | Painel admin (dashboard/produtos/form/vendas/usuarios). |
| `recuperar.php` | Recuperação de senha (token por e-mail). |
| `trocar_senha.php` | Troca de senha usando o token. |
| `sobre.php` | Página institucional. |
| `contato.php` | Página de contato. |
| `css/estilo.css` | Estilos globais do site. |
| `img/` | Imagens (banners, categorias, produtos, usuários, ícones). |
| `js/` | Scripts (flash messages, lógica do admin). |


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Banco de Dados (`annafell`)** ˚⋆｡˚✿˚⋆｡˚


*   **`usuarios`** — `cpf` (PK), nome, email, endereço, bairro, cidade, estado, cep, foto, admin, token_verificacao, token_expira.
*   **`logins`** — `id` (PK), login (UNIQUE), senha (MD5), cpf (FK → usuarios.cpf).
*   **`produtos`** — `id` (PK), nome, descrição, preço, imagem, categoria, subcategoria, estoque, ativo.
*   **`carrinho`** — `id` (PK), cpf_usuario (FK), id_produto (FK), quantidade, preco_unitario, subtotal, status (`carrinho`/`finalizado`), numero_venda, forma_pagamento, data_finalizacao, adicionado_em.


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Como Executar** ˚⋆｡˚✿˚⋆｡˚


1. Tenha instalado: PHP 7+, MySQL/MariaDB e Composer.
2. Crie o banco `annafell` e importe o schema com as 4 tabelas.
3. Configure o arquivo `cons.php` com as credenciais do seu MySQL.
4. Rode o comando `composer install` no terminal para baixar as dependências.
5. Acesse `http://localhost/annafell/index.php` no navegador.
6. Para acessar a área de administrador, rode no banco: 
   `UPDATE usuarios SET admin = 1 WHERE cpf = 'SEU_CPF';`


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Limitações Conhecidas (Melhorias Futuras)** ˚⋆｡˚✿˚⋆｡˚


*   **Senhas em MD5:** Recomendado migrar para `password_hash()` / `password_verify()`.
*   **Queries sem prepared statements:** Existe risco de SQL Injection; o ideal é usar PDO com *bind param*.
*   **Ações do admin via GET:** Ações como desativar produto e promover usuário não possuem token CSRF.
*   **Finalização de compra:** Não utiliza transações (BEGIN/COMMIT) no banco de dados.
*   **Credenciais no código:** Arquivos `cons.php` e `enviar_email.php` contêm senhas expostas.
*   **Envio de e-mail:** Apresenta falha de autenticação SMTP em alguns servidores locais.
*   **Gestão de Usuários:** Não há exclusão de usuário (o admin apenas promove/rebaixa).
*   **Produtos:** Utiliza *soft delete* (coluna `ativo`), preservando o histórico de vendas.


════════════════════════════════════════════════════════════════════════════════════════════════════════════ ∘◦♡◦∘ ═════════════════════════════════════════════════════════════════════════════════════════════════════


˚⋆｡˚✿˚⋆｡˚ **Autores** ˚⋆｡˚✿˚⋆｡˚


Desenvolvido por **Anna Engelhardt** e **Luís Brito** © 2026.
