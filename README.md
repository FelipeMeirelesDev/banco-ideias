# 💡 Banco de Ideias e Projetos

Sistema web para guardar ideias, projetos, livros, filmes e séries, estudos e reflexões
num só lugar, e encontrar tudo depois. Projetos têm acompanhamento de **estágio**
(Rascunho → Validando → Em execução) e **dificuldade** (Fácil, Média, Difícil).

Trabalho da disciplina **Projetos de Sistemas Web**.

## Tecnologias

| Camada | Tecnologia | Uso no projeto |
|---|---|---|
| Back-end | **PHP 8** (estruturado, sem framework) | Uma página `.php` por tela, funções comuns em `funcoes.php` e `auth.php` |
| Banco de dados | **MySQL / MariaDB** | 5 tabelas relacionadas, `utf8mb4` |
| Acesso a dados | **PDO** | Conexão e consultas preparadas |
| Front-end | **Bootstrap 5.3** + **Bootstrap Icons** | Layout responsivo, componentes e ícones (via CDN) |
| Interação | **JavaScript puro** | Rascunho automático, atalhos, pré-visualização, formulários dinâmicos |
| Ambiente | **XAMPP** (Apache + MySQL) | Servidor local |

O back-end não usa framework PHP (como Laravel). O único framework é o **Bootstrap**, no visual.

## Funcionalidades

- **Cadastro e login** com área restrita protegida por cookie assinado.
- **CRUD de anotações**: criar, listar, ver, editar e excluir.
- **Captura rápida** na tela inicial: a primeira linha vira o título (`Ctrl + Enter` salva).
- **Categorias** padrão (Ideias, Projetos, Livros, Filmes e séries, Estudos, Estudos bíblicos, Pessoal) e **categorias personalizadas** com cor e ícone.
- **Etiquetas** reaproveitadas, sem duplicar "Hábitos" e "habitos".
- **Busca** em título, conteúdo, referência, categoria e etiquetas, sem diferenciar acentos e maiúsculas, ordenada por relevância e com os termos destacados.
- **Filtros** combináveis (categoria, etiqueta, favoritas, arquivadas, período), ordenação e paginação de 12 itens.
- **Projetos**: estágio e dificuldade, com botão para avançar o estágio.
- **Favoritar, arquivar e lixeira**, com restauração e botão "Desfazer".
- **Formatação de texto** (negrito, itálico, subtítulo, listas, citação, link) com aba Visualizar.
- **Rascunho automático** no navegador: o texto não se perde se a página fechar.

## Banco de dados

| Tabela | Conteúdo |
|---|---|
| `usuarios` | Nome, e-mail (único) e senha em hash |
| `categorias` | Categorias padrão (`usuario_id` NULL) e personalizadas |
| `anotacoes` | Tabela principal: título, conteúdo, categoria, estágio, dificuldade, favorita, arquivada, lixeira |
| `etiquetas` | Etiquetas de cada usuário |
| `anotacao_etiqueta` | Ligação N:N entre anotações e etiquetas |

Chaves estrangeiras com `ON DELETE CASCADE`, campos `ENUM` para estágio e dificuldade,
exclusão em duas etapas (lixeira via `excluida_em`) e índice em `(usuario_id, excluida_em, arquivada)`.

## Segurança

- Senhas com `password_hash` / `password_verify`.
- Consultas preparadas com PDO (contra SQL Injection).
- Todo texto escapado com `htmlspecialchars`; a formatação nunca aceita HTML (contra XSS).
- Token CSRF em todos os formulários que alteram dados.
- Cookie de login assinado com HMAC, `HttpOnly` e `SameSite=Lax`, válido por 2 horas.
- Cada usuário só acessa os próprios dados: toda consulta filtra por `usuario_id`.
- Validação no navegador (HTML) **e** no servidor (PHP).
- O usuário MySQL da aplicação só lê e grava dados, sem permissão para apagar tabelas.
- Senhas e chaves ficam no `config.local.php`, que não vai para o GitHub.

## Como rodar

**Requisitos:** [XAMPP](https://www.apachefriends.org) com PHP 8 ou superior (ou WAMP/Laragon).

1. Coloque a pasta do projeto em `C:\xampp\htdocs\banco_ideias`.
2. No XAMPP Control Panel, clique em **Start** no **Apache** e no **MySQL**.
3. Abra `http://localhost/banco_ideias`. O **instalador** abre sozinho.
4. Informe o usuário administrador do MySQL (no XAMPP: `root`, sem senha) e clique em **Instalar**.
5. Crie sua conta em **Cadastre-se** e comece a usar.

O instalador cria o banco `banco_ideias`, as tabelas, as categorias padrão, um usuário
MySQL próprio (`usuario_ideias`) com senha aleatória e o arquivo `config.local.php`.
Para reinstalar, apague o `config.local.php` e abra o site de novo.

**Problemas comuns**
- *MySQL não inicia no XAMPP:* outro MySQL já usa a porta 3306. Pare o serviço `MySQL80` nos Serviços do Windows.
- *Apache não inicia:* algo usa a porta 80 (Skype, IIS). Feche o programa.

<details>
<summary>Instalação manual (sem o instalador)</summary>

1. Importe `database.sql` no phpMyAdmin como root.
2. Crie o usuário do banco:
   ```sql
   CREATE USER 'usuario_ideias'@'localhost' IDENTIFIED BY 'escolha-uma-senha';
   GRANT SELECT, INSERT, UPDATE, DELETE ON banco_ideias.* TO 'usuario_ideias'@'localhost';
   ```
3. Copie `config.local.exemplo.php` para `config.local.php` e preencha.
4. Se vier da versão 1 (tabela `ideias`), rode `migracao_v1_para_v2.sql`.
</details>

## Estrutura de arquivos

| Arquivo | Função |
|---|---|
| `instalar.php` | Instalador e migração da versão 1 |
| `database.sql` | Estrutura do banco e categorias padrão |
| `config.php` | Carrega o `config.local.php` e conecta via PDO |
| `auth.php` | Cookie de login, proteção CSRF e mensagens |
| `funcoes.php` | Funções auxiliares (busca, etiquetas, formatação, botões) |
| `index.php` / `cadastro.php` / `logout.php` | Login, cadastro e saída |
| `inicio.php` | Página inicial ("Meu espaço") |
| `anotacoes.php` | **Read**: lista com busca, filtros e paginação |
| `anotacao_form.php` | **Create** e **Update** |
| `ver.php` | Leitura da anotação formatada |
| `acoes.php` | Favoritar, arquivar, lixeira, restaurar, **Delete**, avançar estágio, captura rápida |
| `categorias.php` | Categorias personalizadas |
| `preview.php` | Aba "Visualizar" do formulário |
| `assets/` | CSS e JavaScript próprios |
| `includes/` | Cabeçalho e rodapé |
