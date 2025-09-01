# NFe Hub (XAMPP Edition)
Protótipo funcional **sem framework** para rodar no **XAMPP** (Apache + PHP) em Windows/macOS/Linux. 
Inclui upload de XML de NF-e, parser com namespace, simulação de validação (SEFAZ mock), 
listagem/consulta e API para ERP com token simples.

## ✅ Requisitos
- XAMPP (PHP 8+ recomendado)
- MySQL do XAMPP (MariaDB)
- Habilitar extensões `simplexml` e `mbstring` (já vêm habilitadas normalmente)

## 🚀 Como rodar
1. **Copie** a pasta `nfe-hub-xampp` para dentro do diretório `htdocs` do XAMPP (ou outro Virtual Host).
2. Crie o banco e tabelas:
   - Abra o **phpMyAdmin** → Crie um BD chamado `nfe_hub` (utf8mb4).
   - Importe o arquivo `sql/schema.sql`.
3. Ajuste credenciais do banco em `inc/config.php` se necessário.
4. Inicie o **Apache** e o **MySQL** no XAMPP Control Panel.
5. Acesse **http://localhost/nfe-hub-xampp/public/**

## 🌐 Endpoints principais
- `POST /nfe-hub-xampp/api/upload.php`  (form-data: `xml_file`)
- `GET  /nfe-hub-xampp/api/nfes.php`     (lista paginada)
- `GET  /nfe-hub-xampp/api/nfe.php?chave=...` (detalhe)
- `POST /nfe-hub-xampp/api/validate.php?chave=...` (mock validação)
- `POST /nfe-hub-xampp/api/erp_tokens.php` (gera token ERP)
- `GET  /nfe-hub-xampp/api/nfes.php` com header `X-ERP-TOKEN` (consulta via ERP)

## 🧪 Postman
Importe `postman/NFe-Hub-XAMPP.postman_collection.json` e teste.

## 📦 Estrutura
- `public/` → UI simples (HTML + JS fetch)
- `api/`    → Endpoints PHP
- `inc/`    → Config, DB e helpers
- `services/` → Parser e Mock SEFAZ
- `sql/`    → Script de criação de tabelas

## ⚠️ Avisos
- Este projeto **não** é produção. É protótipo para **demo**.
- A validação SEFAZ é **simulada** (mock).
- Tokens ERP são simples para demonstração (hash SHA-256 no banco).
