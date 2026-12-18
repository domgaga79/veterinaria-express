# Veterinária Express

Sistema web PHP/MySQL para clínica veterinária, pet shop, banho e tosa, agenda, prontuário, vacinas, estoque e caixa.

## Acesso inicial

- E-mail: `admin@veterinaria.local`
- Senha: `123456`

Altere a senha em **Usuários** após instalar.

## Requisitos

- PHP 8.0 ou superior
- MySQL/MariaDB
- Extensão PDO MySQL ativa
- Hospedagem Apache ou similar

## Instalação

1. Crie um banco MySQL, por exemplo: `bacuridi_veterinaria`.
2. Importe o arquivo `banco_veterinaria_express.sql` pelo phpMyAdmin.
3. Edite `config/config.php` com os dados reais do banco:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'bacuridi_veterinaria');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');
```

4. Envie os arquivos para a hospedagem.
5. Acesse `public/login.php`.

## Estrutura

```text
app/                  Funções, autenticação, layout e conexão
config/               Configuração do sistema
public/               Páginas acessíveis pelo navegador
public/assets/        CSS, JS e imagens
storage/              Uploads e PDFs futuros
banco_*.sql           Script do banco de dados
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
