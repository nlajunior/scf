-- Executado pelo MySQL somente na primeira vez em que o volume é criado.
-- Cria o banco usado pelos testes automatizados (D01).
CREATE DATABASE IF NOT EXISTS scf_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON scf_testing.* TO 'scf'@'%';
