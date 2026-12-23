# Gestão de Concessões e Links

Painel em PHP e MySQL para acompanhar **processos com concessionárias de energia e saneamento**, as **instalações de cada empresa** e os **links de internet**, tudo num lugar só.

> **Versão de demonstração.** Empresas, endereços, números de instalação, protocolos, valores, telefones e marcas são fictícios. O sistema original é privado.

![Dashboard](docs/dashboard.png)

## O problema

Protocolos, faturas, contratos e chamados ficavam espalhados. O painel junta tudo por empresa e mostra o que está aberto, parado ou perto do prazo.

## O que o sistema faz

**Água e Luz**
- Cadastro de processos com protocolo, prazo, responsável e anexos
- Linha do tempo com cada contato, visita e mudança de status
- Agenda com prazos e compromissos (integração opcional com o Google Agenda)
- Central por empresa, com pastas de documentos em PDF
- Cadastro de instalações, com número único por concessionária

**Links de internet**
- Operadora, velocidade, valor mensal e suporte de cada endereço
- Aviso de carência do contrato chegando ao fim
- Chamados com a operadora e histórico de atualizações

| Processo | Links de internet |
|---|---|
| ![Processo](docs/processo.png) | ![Links](docs/links.png) |

| Central da empresa | Instalações |
|---|---|
| ![Empresa](docs/empresa.png) | ![Instalações](docs/instalacoes.png) |

## Tecnologias

PHP 8 · MySQL/MariaDB (PDO) · JavaScript · HTML e CSS · Google Calendar API (opcional)

## Segurança

- Consultas com prepared statements
- Senhas com `password_hash`
- Token CSRF nas gravações
- Saída escapada contra XSS
- Documentos fora do acesso direto, entregues só para quem está logado
- Credenciais no `.env`, que não vai para o repositório

## Como rodar

Precisa de PHP 8 e MySQL ou MariaDB (o XAMPP já traz os dois).

1. Clone o repositório
2. Crie o banco e carregue os dados fictícios:
   ```bash
   mysql -u root < banco/estrutura.sql
   mysql -u root < banco/dados_ficticios.sql
   ```
3. Copie `.env.example` para `.env` e coloque o usuário e a senha do seu banco
4. Suba o servidor:
   ```bash
   php -S localhost:8000
   ```
5. Abra `http://localhost:8000` e entre com **demo** / **demo1234**

Para usar o Google Agenda, rode `composer install` e preencha as chaves `GOOGLE_` no `.env`. Sem isso, o painel funciona normalmente.

> O servidor embutido do PHP serve só para testar na sua máquina, porque ele não lê os arquivos `.htaccess`. Para publicar, use Apache.

## Estrutura

```
assets/     estilos, scripts e imagens
banco/      estrutura e dados fictícios
google/     conexão com o Google Agenda
modulos/    processos, instalações, agenda e links
nucleo/     configuração, banco, funções e layout
```
