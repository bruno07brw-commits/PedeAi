# 🍔 PedeAí

### Sistema de gerenciamento de pedidos e delivery

Uma solução web para conectar clientes, estabelecimentos e entregadores em uma única plataforma.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss)
![SQLite](https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript)

![Windows](https://img.shields.io/badge/Windows-Compatible-blue?style=flat-square)
![Linux](https://img.shields.io/badge/Linux-Compatible-orange?style=flat-square)
![Tests](https://img.shields.io/badge/Tests-55%20Passed-brightgreen?style=flat-square)
![Status](https://img.shields.io/badge/Status-MVP-success?style=flat-square)

---

## 📖 Sobre o projeto

O PedeAí é um sistema web de delivery desenvolvido como projeto acadêmico do curso Técnico em Informática.

Seu objetivo é facilitar o gerenciamento de pedidos, produtos, pagamentos e entregas de um estabelecimento, proporcionando uma experiência organizada para clientes, administradores e entregadores.

O projeto foi desenvolvido como um MVP (Minimum Viable Product), aplicando conhecimentos de desenvolvimento Full-Stack, banco de dados, segurança, interfaces responsivas e testes automatizados.

O sistema foi projetado para atender um único estabelecimento, não funcionando como um marketplace de múltiplos restaurantes.

---

## 🚀 Funcionalidades

### Cliente

- Cardápio digital responsivo.
- Produtos com fotografias, descrições e preços.
- Pesquisa e navegação por categorias.
- Carrinho de compras.
- Cadastro de informações para entrega.
- Aplicação de cupons de desconto.
- Pagamentos simulados por Pix, cartão e dinheiro.
- Acompanhamento do status do pedido.
- Consulta dos horários de funcionamento.

### Administrador

- Autenticação administrativa.
- Dashboard com indicadores de desempenho.
- Relatórios de vendas e faturamento.
- Gráficos de desempenho.
- Gerenciamento de pedidos.
- Atualização automática de novos pedidos.
- Cadastro e edição de produtos.
- Gerenciamento de categorias.
- Upload de fotografias.
- Controle de disponibilidade dos produtos.
- Gerenciamento de entregadores.
- Configuração dos horários de funcionamento.
- Abertura e fechamento manual da loja.
- Personalização da identidade visual.

### Entregador

- Cadastro e autenticação.
- Controle de disponibilidade.
- Visualização de entregas disponíveis.
- Aceitação de entregas.
- Atualização do status da entrega.
- Histórico de entregas.

---

## 🛠️ Tecnologias utilizadas

| Tecnologia | Finalidade |
|---|---|
| Laravel 13 | Framework Back-End |
| PHP 8.3+ | Linguagem Back-End |
| Blade | Sistema de templates |
| HTML5 | Estrutura das interfaces |
| CSS3 | Estilização |
| Tailwind CSS 4 | Interfaces responsivas |
| JavaScript | Interatividade |
| Alpine.js | Componentes interativos |
| Chart.js | Gráficos e indicadores |
| Swiper | Componentes de navegação |
| SQLite | Banco de dados |
| Vite 7 | Compilação de recursos |
| Composer | Dependências PHP |
| NPM | Dependências JavaScript |
| PHPUnit | Testes automatizados |
| Laravel Pint | Padronização do código |

---

## 📋 Pré-requisitos

Antes de instalar o projeto, certifique-se de possuir:

- PHP 8.3 ou superior, compatível com as dependências do projeto.
- Composer 2.
- Node.js 22.12 ou superior de uma versão compatível com o Vite.
- NPM.
- Git.
- SQLite.

### Extensões PHP necessárias ou recomendadas

- PDO
- PDO SQLite
- SQLite3
- Mbstring
- OpenSSL
- Fileinfo
- XML
- DOM
- Ctype
- Curl
- Tokenizer
- GD
- ZIP

Para verificar as extensões instaladas:

```bash
php -m
```

---

## 📥 Download do projeto

Clone o repositório utilizando o Git:

```bash
git clone https://github.com/bruno07brw-commits/PedeAi.git
cd PedeAi
```

Também é possível baixar o projeto diretamente pelo GitHub:

1. Clique no botão **Code**.
2. Selecione **Download ZIP**.
3. Extraia os arquivos.
4. Abra a pasta do projeto no terminal.

---

## 🪟 Instalação no Windows

### 1. Instalar os programas necessários

- PHP: https://windows.php.net/download/
- Composer: https://getcomposer.org/download/
- Node.js: https://nodejs.org/
- Git: https://git-scm.com/

Configure os executáveis no PATH do Windows.

Caso os programas já estejam instalados, não será necessário reinstalá-los.

### 2. Verificar as instalações

Abra o PowerShell e execute:

```powershell
php -v
composer -V
node -v
npm -v
git --version
php -m
```

### 3. Instalar as dependências

Dentro da pasta do projeto PedeAi, execute:

```powershell
composer install
npm ci
```

### 4. Configurar o ambiente

Em uma instalação nova, execute:

```powershell
Copy-Item .env.example .env
```

Abra o arquivo `.env` e confira as configurações:

```env
APP_NAME=PedeAi
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

Remova ou comente `DB_DATABASE` caso contenha um caminho de outro computador.

### 5. Preparar o banco de dados

```powershell
php artisan key:generate
```

Crie o arquivo do banco de dados, caso ainda não exista:

```powershell
if (!(Test-Path database/database.sqlite)) {
    New-Item database/database.sqlite -ItemType File
}
```

Execute as migrations e os seeders:

```powershell
php artisan migrate --seed
php artisan storage:link
```

### 6. Compilar os recursos

```powershell
npm run build
php artisan optimize:clear
```

### 7. Executar os testes

```powershell
php artisan test
```

### 8. Iniciar o sistema

```powershell
php artisan serve
```

Acesse pelo navegador:

```text
http://127.0.0.1:8000
```

Também é possível abrir diretamente pelo PowerShell, utilizando outro terminal:

```powershell
start http://127.0.0.1:8000
```

Mantenha o terminal do servidor em funcionamento durante a utilização do sistema.

---

## 🐧 Instalação no Linux

As instruções abaixo utilizam Ubuntu, Debian ou Linux Mint como referência.

O projeto também foi executado em um computador com Ubuntu 26.04 LTS.

### 1. Verificar os programas instalados

Abra o terminal utilizando `Ctrl + Alt + T` e execute:

```bash
php -v
composer -V
node -v
npm -v
git --version
sqlite3 --version
```

Para verificar a versão do sistema operacional:

```bash
cat /etc/os-release
```

Para verificar as extensões do PHP:

```bash
php -m
```

Caso todos os programas e extensões necessários estejam instalados, prossiga para o download do projeto.

### 2. Instalar as dependências do sistema

Caso seja necessário instalar os programas e extensões, execute:

```bash
sudo apt update
```

```bash
sudo apt install git curl unzip sqlite3 composer php-cli php-sqlite3 php-mbstring php-xml php-curl php-zip php-gd
```

A versão do PHP disponível depende da distribuição utilizada.

Verifique se o PHP instalado é 8.3 ou superior e compatível com as dependências do projeto.

Caso o Node.js não esteja instalado ou esteja em uma versão incompatível, consulte:

https://nodejs.org/

Em computadores escolares, a instalação de programas pode exigir autorização do administrador.

### 3. Baixar o projeto

Caso ainda não tenha baixado o projeto:

```bash
git clone https://github.com/bruno07brw-commits/PedeAi.git
```

Entre na pasta:

```bash
cd PedeAi
```

### 4. Instalar as dependências do projeto

Instale as dependências PHP:

```bash
composer install
```

Instale as dependências JavaScript:

```bash
npm ci
```

### 5. Configurar o ambiente

Em uma instalação nova, execute:

```bash
cp .env.example .env
```

Caso seja necessário editar o arquivo `.env`:

```bash
nano .env
```

Confira as configurações:

```env
APP_NAME=PedeAi
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

Remova ou comente `DB_DATABASE` caso contenha um caminho de outro computador.

No Nano, utilize `Ctrl + O` e pressione Enter para salvar. Depois, utilize `Ctrl + X` para sair.

### 6. Preparar o banco de dados

```bash
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

### 7. Compilar os recursos

```bash
npm run build
php artisan optimize:clear
```

### 8. Executar os testes

```bash
php artisan test
```

### 9. Iniciar o sistema

```bash
php artisan serve
```

Acesse pelo navegador:

```text
http://127.0.0.1:8000
```

Também é possível abrir diretamente pelo terminal:

```bash
xdg-open http://127.0.0.1:8000
```

Execute esse comando em outro terminal, mantendo o servidor em funcionamento.

### Ambiente Linux utilizado na demonstração

| Tecnologia | Versão |
|---|---|
| Sistema operacional | Ubuntu 26.04 LTS |
| PHP | 8.5.4 |
| Composer | 2.10.3 |
| Node.js | 22.22.1 |
| NPM | 9.2.0 |
| Git | 2.53.0 |
| SQLite | 3.46.1 |

---

## 👤 Criando uma conta administrativa

Para acessar o painel administrativo do PedeAí, é necessário criar uma conta no banco de dados local.

O procedimento funciona tanto no Windows quanto no Linux.

Esta etapa permite que o professor ou avaliador acesse as funcionalidades administrativas durante a apresentação do projeto.

### 1. Abrir o Laravel Tinker

Após configurar o banco de dados, abra um terminal dentro da pasta do projeto e execute:

```bash
php artisan tinker
```

### 2. Criar a conta administrativa

Copie e cole o comando completo abaixo dentro do Tinker:

```php
$user = new App\Models\User; $user->name = 'Bruno Henrique'; $user->email = 'admin@pedeai.com'; $user->password = Illuminate\Support\Facades\Hash::make('56789034'); $user->is_admin = true; $user->save();
```

Caso o resultado seja:

```text
= true
```

A conta foi cadastrada com sucesso.

Execute a criação apenas uma vez para evitar duplicidade de e-mail.

### 3. Verificar a conta cadastrada

```php
App\Models\User::where('is_admin', true)->get(['id', 'name', 'email']);
```

### 4. Sair do Tinker

```php
exit
```

### 🔑 Dados de acesso para avaliação acadêmica

| Informação | Dados |
|---|---|
| Nome | Bruno Henrique |
| E-mail | admin@pedeai.com |
| Senha demonstrativa | 56789034 |
| Perfil | Administrador |

### 5. Acessar o painel administrativo

Caso o servidor ainda não esteja funcionando, execute:

```bash
php artisan serve
```

Abra o navegador e acesse:

```text
http://127.0.0.1:8000/admin/login
```

No Windows, também é possível utilizar:

```powershell
start http://127.0.0.1:8000/admin/login
```

No Linux:

```bash
xdg-open http://127.0.0.1:8000/admin/login
```

Utilize as credenciais demonstrativas informadas anteriormente.

> **Importante:** o banco de dados local não é incluído no GitHub. Por isso, a conta administrativa precisa ser criada após a instalação do projeto em um novo computador.
>
> As credenciais apresentadas são públicas e destinadas exclusivamente à demonstração local e à avaliação acadêmica. Não devem ser utilizadas em sistemas publicados na internet ou em outras contas.

---

## 🔗 Endereços do sistema

| Área | Endereço |
|---|---|
| Cardápio | http://127.0.0.1:8000 |
| Administrador | http://127.0.0.1:8000/admin/login |
| Painel administrativo | http://127.0.0.1:8000/admin/dashboard |
| Entregador | http://127.0.0.1:8000/entregador/login |

---

## 🍕 Cardápio demonstrativo

O projeto possui 12 produtos distribuídos em quatro categorias.

| Categoria | Produto | Preço |
|---|---|---|
| Lanches | X-Burger | R$ 24,90 |
| Lanches | X-Bacon | R$ 29,90 |
| Lanches | X-Frango | R$ 26,50 |
| Pizzas | Pizza Margherita | R$ 49,90 |
| Pizzas | Pizza Calabresa | R$ 52,90 |
| Pizzas | Pizza Quatro Queijos | R$ 54,90 |
| Bebidas | Refrigerante Lata | R$ 6,00 |
| Bebidas | Suco Natural | R$ 9,50 |
| Bebidas | Água Mineral | R$ 3,50 |
| Sobremesas | Brownie com Sorvete | R$ 18,00 |
| Sobremesas | Pudim | R$ 10,00 |
| Sobremesas | Mousse de Maracujá | R$ 12,50 |

Os produtos e suas fotografias são disponibilizados automaticamente pelos seeders.

Para executar os seeders novamente, caso necessário:

```bash
php artisan db:seed
```

As fotografias demonstrativas estão localizadas em:

```text
public/images/products
```

Parte das imagens foi gerada por inteligência artificial.

---

## 📂 Estrutura do projeto

```text
PedeAi/
├── app/
│   ├── Enums/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   └── Services/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
│   └── images/
├── resources/
│   ├── css/
│   │   ├── admin/
│   │   └── storefront/
│   ├── js/
│   │   ├── admin/
│   │   └── storefront/
│   └── views/
├── routes/
├── storage/
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── .gitignore
├── artisan
├── composer.json
├── composer.lock
├── package.json
├── package-lock.json
├── phpunit.xml
├── vite.config.js
└── README.md
```

---

## 🧪 Testes automatizados

Para executar os testes do sistema:

```bash
php artisan test
```

### Último resultado registrado

| Indicador | Resultado |
|---|---|
| Testes aprovados | 55 |
| Assertions | 232 |
| Falhas | 0 |
| Situação | Aprovado |

Os testes abrangem:

- Autenticação e autorização.
- Gerenciamento de pedidos.
- Fluxo de entregas.
- Pagamentos simulados.
- Cupons de desconto.
- Horários de funcionamento.
- Configurações do estabelecimento.
- Validação de dados e imagens.

---

## 🔒 Segurança

O projeto utiliza recursos de segurança do Laravel, incluindo:

- Proteção CSRF.
- Validação de requisições.
- Armazenamento de senhas por hash.
- Controle de acesso por perfil.
- Limitação de requisições.
- Validação de arquivos enviados.
- Transações de banco de dados.
- Proteção de informações sensíveis.

Arquivos privados, credenciais reais, bancos de dados locais e dependências não são incluídos no repositório.

Para verificar vulnerabilidades nas dependências:

```bash
composer audit
npm audit
```

---

## 📌 Finalidade do projeto

O PedeAí foi desenvolvido exclusivamente como um MVP acadêmico e demonstrativo.

Os pagamentos realizados pelo sistema são simulados, não envolvendo transações financeiras reais.

O projeto tem como objetivo demonstrar a aplicação prática dos conhecimentos adquiridos durante o curso Técnico em Informática, incluindo desenvolvimento Full-Stack, gerenciamento de banco de dados, design de interfaces e testes automatizados.

---

## 👨‍💻 Desenvolvedores

**Bruno Henrique Alves dos Santos**

2º ano — Técnico em Informática.

---
