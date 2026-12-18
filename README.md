## 👤 Criando uma conta administrativa

Para acessar o painel administrativo do PedeAí, é necessário criar uma conta no banco de dados local.

O procedimento funciona tanto no Windows quanto no Linux.

Dentro da pasta do projeto, execute:

```bash
php artisan tinker
```

Copie e cole o seguinte comando completo:

```php
$user = new App\Models\User; $user->name = 'Bruno Henrique'; $user->email = 'admin@pedeai.com'; $user->password = Illuminate\Support\Facades\Hash::make('56789034'); $user->is_admin = true; $user->save();
```

Caso o resultado seja `true`, a conta foi cadastrada com sucesso.

Para sair do Tinker:

```bash
exit
```

### Dados de acesso para avaliação acadêmica

| Informação                     | Dados                                        |
| ------------------------------ | -------------------------------------------- |
| Nome                           | Bruno Henrique                               |
| E-mail                         | [admin@pedeai.com](mailto\:admin@pedeai.com) |
| Senha demonstrativa            | 56789034                                     |
| eu so colo isso dai no git hub | Administrador                                |



### Acessando o painel administrativo

Inicie o servidor:

```bash
php artisan serve
```

Acesse pelo navegador:

```text
http://127.0.0.1:8000/admin/login
```

Utilize as credenciais demonstrativas informadas acima.

**Observação:** esta conta é destinada exclusivamente à demonstração local e à avaliação acadêmica. Não utilize essa senha em ambientes de produção.
