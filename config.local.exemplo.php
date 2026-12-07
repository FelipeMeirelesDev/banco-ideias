<?php
// Modelo para instalação MANUAL.
// O instalador (instalar.php) cria o config.local.php sozinho; só use este
// arquivo se preferir configurar na mão:
//   1. copie para config.local.php
//   2. preencha com o usuário e a senha do MySQL da sua máquina
//   3. troque a CHAVE_SECRETA por um texto longo e aleatório
// O config.local.php está no .gitignore: ele nunca vai para o GitHub.

$DB_HOST = 'localhost';
$DB_NOME = 'banco_ideias';
$DB_USER = 'usuario_ideias';
$DB_PASS = 'coloque-a-senha-aqui';

define('CHAVE_SECRETA', 'troque-por-um-texto-longo-e-aleatorio');
