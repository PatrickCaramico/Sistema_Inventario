# Guia tecnico

Apresentacao e instalacao rapida estao no [README principal](../README.md).

## Estrutura

```text
index.php, login.php, logout.php
painel.php              # recebe os pedidos, executa a acao e escolhe a tela
includes/
├── config.php          # ambiente, banco, tabelas e sessao
├── security.php        # cookie, CSRF, limite de login e mensagens entre paginas
├── validation.php      # regras dos campos
├── actions.php         # cadastro, edicao, exclusao e auditoria
├── queries.php         # leituras do painel
└── format.php
views/                  # telas
assets/js/painel.js     # janela, contador da sessao, grafico e assistente
assets/js/assistente.js # respostas do Luigi
tests/
```

## Configuracao

Copie `.env.example` para `.env.local`. O `.env.local` nunca vai para o Git, e o `.htaccess` impede o Apache de entrega-lo (exige `AllowOverride` ativo, padrao no XAMPP).

| Variavel | Uso |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexao com o MySQL |
| `SESSION_TIMEOUT_SECONDS` | Tempo sem uso ate encerrar a sessao (padrao: 1800) |
| `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` | Primeiro administrador, criado so se nao houver usuarios |
| `SEED_DEMO_PRODUCTS` | `true` cadastra produtos de exemplo se a tabela estiver vazia |

## Regras

- **Estoque baixo:** menos de 5 unidades.
- **Quantidade:** de 0 a 1.000.000. O ajuste de -1 nao passa de zero.
- **Preco:** de 0 a 99.999.999,99, com ate duas casas.
- **Categoria:** so as da lista em `validation.php`. Um produto antigo pode manter a dele.
- **Auditoria:** se o registro falhar, a mudanca tambem e desfeita.

## Atualizando uma versao anterior

Faca uma copia do banco antes. Na primeira abertura, o sistema cria a tabela `login_attempts` e troca a coluna `product_id` da auditoria por `entity_type` e `entity_id`, sem apagar registros. A versao antiga nao grava auditoria nesse formato novo.

- Todos precisam entrar de novo.
- Senhas curtas antigas continuam valendo ate serem trocadas.
- Os usuarios de demonstracao antigos continuam no seu banco com a senha que era publica. Troque a senha ou exclua esses usuarios.

## Testes

```bash
php tests/unidade.php
node --test tests/assistente.test.js
DB_DATABASE=inventario_test php tests/seguranca.php
DB_DATABASE=inventario_test php tests/painel.php
```

Os dois ultimos **apagam as tabelas** do banco indicado e so rodam se o nome terminar em `_test`. Precisam de Linux ou macOS e da extensao `curl`.

Tudo roda no GitHub Actions a cada pull request, com um MySQL descartavel. O arquivo `paginas` de cada execucao traz as telas prontas em HTML.

## Problemas comuns

- **`could not find driver`:** habilite `pdo_mysql` no `php.ini` e reinicie o Apache.
- **`Muitas tentativas` no login:** espere 15 minutos ou limpe a tabela `login_attempts`.
- **O grafico nao aparece:** ele usa o Chart.js pela internet. O resto funciona sem conexao.
