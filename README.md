# Sistema de Inventario

![PHP](https://img.shields.io/badge/PHP-8.1+-777BB4)
![MySQL](https://img.shields.io/badge/MySQL-8+-4479A1)
[![Testes](https://github.com/PatrickCaramico/Sistema_Inventario/actions/workflows/testes.yml/badge.svg)](https://github.com/PatrickCaramico/Sistema_Inventario/actions/workflows/testes.yml)
![License](https://img.shields.io/badge/license-MIT-green)

Controle de estoque em PHP e MySQL, com perfis de acesso, painel de indicadores e auditoria. Sem framework e sem etapa de build.

![Painel com indicadores, grafico por categoria e lista de produtos](docs/painel.webp)

## O que faz

- **Produtos:** cadastro, edicao, exclusao e ajuste rapido de estoque, com busca, filtro, ordenacao e paginacao.
- **Painel:** totais, itens com estoque baixo, valor em estoque e grafico por categoria.
- **Usuarios:** administrador gerencia tudo; funcionario so consulta.
- **Auditoria:** cada mudanca e gravada junto com quem fez e quando.
- **Luigi:** assistente que responde por regras, com os numeros do painel. Nao usa IA nem envia dados.

## Seguranca

- Senhas com `password_hash` e minimo de 12 caracteres para senhas novas.
- Bloqueio de 15 minutos apos 5 erros de login na mesma conta e IP, ou 20 no mesmo IP.
- Token CSRF em todo formulario, inclusive no logout.
- Mudanca de perfil, troca de senha e exclusao de usuario valem na hora, mesmo com sessao aberta.
- Sempre resta pelo menos um administrador.
- Validacao no servidor e consultas preparadas.

## Instalacao

Nao ha usuario nem senha padrao: quem instala define o primeiro administrador.

1. Instale o [XAMPP](https://www.apachefriends.org/) com PHP 8.1 ou mais novo e inicie Apache e MySQL.
2. Copie a pasta `Sistema_Inventario` deste repositorio para `C:\xampp\htdocs`.
3. Nela, copie `.env.example` para `.env.local` e preencha `INITIAL_ADMIN_EMAIL` e `INITIAL_ADMIN_PASSWORD`.
4. Abra `http://localhost/Sistema_Inventario/` e entre. O banco e as tabelas sao criados sozinhos.
5. Apague as duas linhas do `.env.local`.

Detalhes, testes e solucao de problemas estao no [guia tecnico](Sistema_Inventario/README.md).

## Processo

O projeto comecou neste rascunho de telas e cores:

![Rascunho das telas de login e painel, com as paletas de cores](docs/mockup.webp)

## Autor

**Patrick Souza**: [GitHub](https://github.com/PatrickCaramico) · [LinkedIn](https://www.linkedin.com/in/patrickcaramico/)

## Licenca

[MIT](LICENSE)
