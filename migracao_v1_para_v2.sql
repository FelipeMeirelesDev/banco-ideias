-- =====================================================================
-- Migração manual: versão 1 (tabela ideias) -> versão 2 (anotacoes)
-- O instalador (instalar.php) já faz isso sozinho. Use este arquivo só
-- se for instalar manualmente.
--
-- ANTES: faça backup do banco (phpMyAdmin > Exportar).
-- 1. Rode o database.sql (ele não apaga nada, só cria as tabelas novas).
-- 2. Rode este arquivo.
--
-- As ideias antigas viram anotações da categoria "Projetos", mantendo
-- título, resumo, dificuldade e estágio. Como a tabela ideias não tinha
-- dono, elas ficam com o primeiro usuário cadastrado.
-- A tabela ideias NÃO é apagada.
-- =====================================================================

USE banco_ideias;

INSERT INTO anotacoes
    (usuario_id, categoria_id, titulo, conteudo, dificuldade, estagio, data_registro, criado_em, atualizado_em)
SELECT
    (SELECT MIN(id) FROM usuarios), 7, i.titulo, i.resumo, i.dificuldade, i.estagio, CURDATE(), NOW(), NOW()
FROM ideias i
WHERE (SELECT COUNT(*) FROM usuarios) > 0
  AND NOT EXISTS (SELECT 1 FROM anotacoes);
