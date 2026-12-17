
<div align="center">

# 🍔 PedeAí

### Sistema de gerenciamento de pedidos e delivery

Uma solução web para conectar clientes, estabelecimentos e entregadores em uma única plataforma.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-003B57?style=for-the-badge&logo=sqlite&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=black)

![Windows](https://img.shields.io/badge/Windows-Compatível-0078D6)
![Linux](https://img.shields.io/badge/Linux-Compatível-FCC624)
![Tests](https://img.shields.io/badge/Testes-55_aprovados-success)
![Status](https://img.shields.io/badge/Status-MVP-orange)

</div>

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

- PHP 8.3 ou superior, compatível com as dependências.
- Composer 2.
- Node.js 22.12 ou superior de uma versão compatível com o Vite.
- NPM.
- Git.
- SQLite.

Extensões PHP necessárias ou recomendadas:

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

---

## 📥 Download do projeto

Clone o repositório utilizando o Git:

```bash
git clone URL_DO_REPOSITORIO
cd PedeAi
```

Também é possível baixar o projeto pelo GitHub:

1. Clique no botão Code.
2. Selecione Download ZIP.
3. Extraia os arquivos.
4. Abra a pasta do projeto no terminal.

Substitua URL_DO_REPOSITORIO pelo endereço oficial deste repositório.

---

## 🪟 Instalação no Windows

### 1. Instalar os programas necessários

- PHP: https://windows.php.net/download/
- Composer: https://getcomposer.org/download/
- Node.js: https://nodejs.org/
- Git: https://git-scm.com/

Configure os executáveis no PATH do Windows.

### 2. Verificar as instalações

Abra o PowerShell:

```powershell
php -v
composer -V
node -v
npm -v
git --version
```

### 3. Instalar as dependências

Dentro da pasta do projeto:

```powershell
composer install
npm ci
```

### 4. Configurar o ambiente

```powershell
Copy-Item .env.example .env
```

Abra o arquivo .env e configure:

```env
APP_NAME=PedeAi
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

Remova ou comente DB_DATABASE caso contenha um caminho de outro computador.

### 5. Preparar o banco de dados

```powershell
php artisan key:generate

if (!(Test-Path database/database.sqlite)) {
    New-Item database/database.sqlite -ItemType File
}

php artisan migrate --seed
php artisan storage:link
```

### 6. Compilar os recursos

```powershell
npm run build
php artisan optimize:clear
```

### 7. Iniciar o sistema

```powershell
php artisan serve
```

Acesse:

http://127.0.0.1:8000

---

## 🐧 Instalação no Linux

As instruções abaixo utilizam Ubuntu, Debian ou Linux Mint como referência.

### 1. Instalar as dependências do sistema

```bash
sudo apt update

sudo apt install git curl unzip sqlite3 composer \
php-cli php-sqlite3 php-mbstring php-xml \
php-curl php-zip php-gd
```

A versão do PHP disponível depende da distribuição utilizada.

Verifique se o PHP instalado é 8.3 ou superior. Caso não seja, será necessário instalar uma versão compatível.

Instale também uma versão compatível do Node.js pelo site oficial:

https://nodejs.org/

Em computadores escolares, a instalação de programas pode exigir autorização do administrador.

### 2. Verificar as instalações

```bash
php -v
composer -V
node -v
npm -v
git --version
```

### 3. Instalar as dependências do projeto

Dentro da pasta PedeAi:

```bash
composer install
npm ci
```

### 4. Configurar o ambiente

```bash
cp .env.example .env
```

Edite o arquivo .env:

```bash
nano .env
```

Configure:

```env
APP_NAME=PedeAi
APP_ENV=local
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=sqlite
```

Remova ou comente DB_DATABASE caso contenha um caminho de outro computador.

No Nano, utilize Ctrl + O para salvar e Ctrl + X para sair.

### 5. Preparar o banco de dados

```bash
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan storage:link
```

### 6. Compilar os recursos

```bash
npm run build
php artisan optimize:clear
```

### 7. Iniciar o sistema

```bash
php artisan serve
```

Acesse:

http://127.0.0.1:8000

---

## 🔗 Endereços do sistema

| Área | Endereço |
|---|---|
| Cardápio | http://127.0.0.1:8000 |
| Administrador | http://127.0.0.1:8000/admin/login |
| Painel administrativo | http://127.0.0.1:8000/admin/dashboard |
| Entregador | http://127.0.0.1:8000/entregador/login |

---

## 👤 Criando uma conta administrativa

Execute:

```bash
php artisan tinker
```

Dentro do Tinker:

```php
$user = new App\Models\User;
$user->name = 'Administrador';
$user->email = 'admin@example.com';
$user->password = Illuminate\Support\Facades\Hash::make('SUBSTITUA_POR_UMA_SENHA_FORTE');
$user->is_admin = true;
$user->save();
```

Substitua a senha de exemplo por uma senha própria antes de executar.

Para sair:

```php
exit
```

Acesse o painel administrativo utilizando o e-mail e a senha cadastrados.

Não compartilhe suas credenciais nem publique senhas reais no repositório.

---

## 🍕 Cardápio demonstrativo

O projeto possui 12 produtos distribuídos em quatro categorias.

| Categoria | Produto | Preço |
|---|---|---:|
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

Para executar os seeders novamente:

```bash
php artisan db:seed
```

As fotografias demonstrativas estão localizadas em public/images/products. Parte das imagens foi gerada por inteligência artificial.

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
├── package.json
├── vite.config.js
└── README.md
```

---

## 🧪 Testes automatizados

Execute os testes utilizando:

```bash
php artisan test
```

Último resultado registrado:

- 55 testes aprovados.
- 232 assertions.
- Nenhuma falha.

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
- Criptografia de senhas por hash.
- Controle de acesso por perfil.
- Limitação de requisições.
- Validação de arquivos enviados.
- Transações de banco de dados.
- Proteção de informações sensíveis.

Arquivos privados, credenciais, bancos de dados locais e dependências não são incluídos no repositório.

Para verificar vulnerabilidades nas dependências:

```bash
composer audit
npm audit
```

---

## 🎨 Padronização do código

Para formatar os arquivos PHP:

```bash
php vendor/bin/pint
```

Para verificar a formatação:

```bash
php vendor/bin/pint --test
```

Para formatar CSS e JavaScript:

```bash
npx prettier --write --tab-width 4 "resources/css/**/*.css" "resources/js/**/*.js"
```

Para formatar os templates Blade:

```bash
npx blade-formatter --write --indent-size 4 "resources/views/**/*.blade.php"
```

---

## 🔧 Solução de problemas

### Fotografias não aparecem

Confira se APP_URL corresponde ao endereço utilizado no navegador.

```env
APP_URL=http://127.0.0.1:8000
```

Execute:

```bash
php artisan storage:link
php artisan optimize:clear
```

### Erro Vite manifest not found

```bash
npm ci
npm run build
```

### Erro de conexão com SQLite

Verifique se o arquivo database/database.sqlite existe e se a extensão PDO SQLite está habilitada.

### Alterações não aparecem

```bash
php artisan optimize:clear
npm run build
```

### Permissões no Linux

Caso os diretórios não tenham permissão de escrita para o usuário atual:

```bash
chmod -R u+rwX storage bootstrap/cache
```

---

## ⚠️ Aviso

Este projeto possui finalidade acadêmica e demonstrativa.

Os pagamentos são simulados e não realizam transações financeiras reais.

Não utilize dados bancários reais durante os testes.

O projeto não está destinado à utilização comercial em produção sem adaptações adicionais de segurança, infraestrutura e integração de pagamentos.

---

## 👨‍💻 Desenvolvimento

**PedeAí — Projeto acadêmico**

Curso Técnico em Informática  
2º ano do Ensino Médio

Desenvolvido com o objetivo de aplicar conhecimentos de programação, desenvolvimento web, banco de dados e engenharia de software.

---

<div align="center">

**PedeAí**

Tecnologia que aproxima clientes, estabelecimentos e entregadores.

</div>
