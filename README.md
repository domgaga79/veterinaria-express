# Veterinária Express

[![PHP 8.4 — sintaxe](https://github.com/domgaga79/veterinaria-express/actions/workflows/php-lint.yml/badge.svg)](https://github.com/domgaga79/veterinaria-express/actions/workflows/php-lint.yml)

**Site do projeto:** [veterinaria.bacuridigital.com](https://veterinaria.bacuridigital.com) · [Catálogo Bacuri Digital](https://github.com/domgaga79/bacuri-sistemas)

> **Escopo deste repositório:** importação inicial parcial do código-fonte. A estrutura SQL foi extraída sem dados de produção; credenciais, dados pessoais e dependências adicionais não acompanham a publicação. A instalação completa ainda precisa ser validada.

Sistema web PHP/MySQL para clínica veterinária, pet shop, banho e tosa, agenda, prontuário, vacinas, estoque e caixa.

## Acesso inicial

A importação não inclui contas pré-configuradas nem dados iniciais de produção. Crie usuários autorizados no ambiente de teste e defina senhas próprias.

## Requisitos

- PHP 8.0 ou superior
- MySQL/MariaDB
- Extensão PDO MySQL ativa
- Hospedagem Apache ou similar

## Instalação no ambiente de teste

[Guia detalhado de instalação e homologação](docs/INSTALACAO.md) (banco vazio, configuração local, administrador fictício e checklist).

1. Prepare um ambiente PHP e MySQL/MariaDB compatível com os requisitos do projeto.
2. Crie um banco vazio exclusivamente para teste e revise [database/schema.sql](database/schema.sql) antes de importá-lo. O arquivo contém estrutura selecionada; ajustes e dados iniciais podem ser necessários.
3. Copie `config/config.example.php` para `config/config.php` e configure as credenciais localmente. Não comite o arquivo de configuração real.
4. Configure a raiz pública conforme a estrutura da aplicação e valide autenticação, permissões e os módulos antes de qualquer implantação.
5. Crie os usuários iniciais por um procedimento administrativo seguro; não reutilize credenciais de demonstração.

## Estrutura

```text
app/                  Funções, autenticação, layout e conexão
config/               Configuração do sistema
public/               Páginas acessíveis pelo navegador
public/assets/        CSS, JS e imagens
storage/              Uploads e PDFs futuros
database/schema.sql           Script do banco de dados
```

## Módulos incluídos

- Login e permissões por perfil
- Dashboard
- Tutores
- Pets/pacientes
- Agenda
- Prontuário/atendimento clínico
- Impressão de atendimento
- Vacinas e carteira de vacinação
- Serviços
- Produtos
- Estoque com entrada/saída/perda/ajuste
- Caixa com abertura, venda, fechamento e impressão
- Relatórios básicos
- Usuários
- Configurações da clínica
- Layout responsivo/mobile-first
- Ícone, manifest PWA e OG básico

## Perfis

- `admin`
- `gestor`
- `veterinario`
- `recepcao`
- `banho_tosa`
- `caixa`

## Observações importantes

Esta é uma primeira versão funcional e limpa para evoluir. Para produção comercial, recomenda-se depois acrescentar:

- logs detalhados por ação
- backups automáticos
- termos LGPD
- anexos de exames/imagens
- prescrições com assinatura digital quando necessário
- integração WhatsApp API
- modo multitenant com planos
- portal público do tutor
- agenda online pública

## Validação automatizada

O GitHub Actions verifica a sintaxe dos arquivos PHP versionados com PHP 8.4. Essa checagem não executa a aplicação, não acessa banco de dados e não realiza deploy. A instalação e os fluxos de negócio precisam de homologação separada.

O [workflow de schema MariaDB](https://github.com/domgaga79/veterinaria-express/actions/workflows/schema-check.yml) verifica a importação das 15 tabelas em banco descartável, sem dados reais, além da ausência de contas iniciais. Consulte o status da execução antes de considerar a estrutura validada.

O [workflow de autenticação HTTP](https://github.com/domgaga79/veterinaria-express/actions/workflows/auth-check.yml) verifica login, CSRF, usuário inativo, renovação de sessão, painel e logout em PHP e MariaDB descartáveis. Não realiza deploy nem substitui a homologação dos módulos.

## Acesso fácil à demonstração

No ambiente de teste isolado, defina a variável `BACURI_DEMO=1` para exibir e preencher automaticamente o acesso de exemplo. O usuário deve existir no banco de demonstração; essa opção não cria contas nem muda senhas. Os dados de exemplo não devem ser usados em produção. Sem a variável, os campos ficam vazios.

O workflow de autenticação permite gerar novas capturas pela opção **Run workflow**, usando um banco descartável e uma conta fictícia.

## Telas do sistema

Capturas reais geradas em homologação isolada, com registros inteiramente fictícios. O login de demonstração é preenchido automaticamente somente quando o modo de teste está habilitado.

### Painel principal

![Painel principal — veterinaria-express](docs/screenshots/dashboard.jpg)

### Cadastro de tutores

![Cadastro de tutores — veterinaria-express](docs/screenshots/tutores.jpg)

### Cadastro de pets

![Cadastro de pets — veterinaria-express](docs/screenshots/pets.jpg)

### Agenda de atendimentos

![Agenda de atendimentos — veterinaria-express](docs/screenshots/agenda.jpg)

### Prontuário e atendimentos

![Prontuário e atendimentos — veterinaria-express](docs/screenshots/atendimentos.jpg)

### Acesso de demonstração

![Acesso de demonstração — veterinaria-express](docs/screenshots/login.jpg)

[Execução que gerou as capturas](https://github.com/domgaga79/veterinaria-express/actions/runs/50483250807).

[Execução das telas operacionais](https://github.com/domgaga79/veterinaria-express/actions/runs/50483929046).


<!-- BACURI-COPYRIGHT-BEGIN -->

## Direitos autorais e licenciamento

**Copyright (c) 2026 Bacuri Digital - Iuri Abreu Garcia.**

Todos os direitos reservados sobre o codigo
proprietario de titularidade de seus autores.

O uso comercial do codigo proprietario depende
de autorizacao expressa ou licenciamento.

Consulte [Direitos autorais](COPYRIGHT.md).

Licencas de terceiros e direitos anteriormente
concedidos permanecem respeitados.

**Contratacao e demonstracoes:**
https://bacuridigital.com

<!-- BACURI-COPYRIGHT-END -->
