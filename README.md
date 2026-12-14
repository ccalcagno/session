# ccalcagno/session

Biblioteca de sessão para PHP 8.5+: inicia e encerra sessões com padrões seguros e oferece
login, atributos, mensagens flash, validação de erros, valores do formulário anterior e CSRF.

## Instalação

```bash
composer require ccalcagno/session
```

## Uso

```php
use CCalcagno\Session\Config\PresentationConfig;
use CCalcagno\Session\Config\SessionConfig;
use CCalcagno\Session\Alert\AlertType;
use CCalcagno\Session\Session;

// Criar a sessão (no bootstrap, antes de qualquer saída)
$session = Session::start(new SessionConfig(name: 'app_sid'), new PresentationConfig());

// Login: guarda os dados do usuário e renova o ID da sessão
$session->auth->login(['id' => 7, 'name' => 'Ana']);
$session->auth->check();   // true
$session->auth->user();    // ['id' => 7, 'name' => 'Ana']
$session->auth->id();      // 7
$session->auth->logout();

// Atributos diretos
$session->set('tema', 'escuro');
$session->get('tema');

// Mensagens, erros e formulário (valem na próxima requisição)
$session->alerts->success('Cadastro salvo!');
$session->errors->set(['email' => ['E-mail inválido.']]);
$session->old->set($_POST);   // sem senhas nem _token

// Na requisição seguinte
$session->alerts->all();
$session->errors->first('email');
$session->errors->invalidClass('email');
$session->old->get('nome');

// CSRF
$session->csrf->token();
$session->csrf->validate($_POST['_token'] ?? null);

// Encerrar a sessão (apaga os dados e o cookie)
Session::instance()->destroy();
```

## Configuração

`SessionConfig` recebe argumentos nomeados. Os principais:

| Argumento | Padrão | Descrição |
|---|---|---|
| `name` | `app_sid` | Nome do cookie |
| `idleTimeout` | `1800` | Segundos sem atividade até expirar (0 = desativado) |
| `absoluteTimeout` | `28800` | Segundos desde a criação até expirar (0 = desativado) |
| `savePath` | `null` | Diretório de armazenamento (ideal: fora do document root) |
| `secure` | `null` | `null` detecta HTTPS; defina `true` atrás de proxy |
| `sameSite` | `Lax` | `Lax`, `Strict` ou `None` |
| `bindUserAgent` | `true` | Invalida a sessão se o User-Agent mudar |
| `authKey` | `_auth_user` | Chave onde os dados do usuário logado ficam |
| `userIdKey` | `id` | Campo dos dados do usuário que identifica quem é |

`PresentationConfig` define as classes CSS de alertas e de campos inválidos.

## Estrutura

```
src/
  Session.php            ciclo de vida da sessão (start, instance, regenerate, destroy)
  Config/                SessionConfig e PresentationConfig
  Traits/                HasAttributes: atalhos set/get/has/pull/forget/all/clear
  Storage/               AttributeStorage e FlashStorage: dados na sessão e dados de uma requisição para a outra
  Security/              CsrfManager, Authenticator (login), SessionCookie (cookie) e SessionLifetime (validade)
  Alert/                 AlertBag, Alert, AlertType: alertas exibidos na próxima requisição
  Form/                  ErrorBag (erros de validação) e OldInput (valores do formulário)
```

## Dados na sessão

As chaves que começam com `_` são internas da biblioteca. Os dados que você grava com
`set()` ficam em `_attributes`, e as mensagens de uma requisição para a outra ficam em `_flash`.

```
$_SESSION
├── _created_at         int     timestamp de criação (tempo absoluto)
├── _last_activity      int     timestamp da última requisição (tempo ocioso)
├── _user_agent_hash    string  sha256 do User-Agent (bindUserAgent = true)
│
├── _attributes         array   AttributeStorage, Csrf e Authenticator
│   ├── _auth_user      array   dados do usuário logado (authKey)
│   ├── _csrf_token     string  token CSRF
│   └── tema            "escuro"    gravado com $session->set()
│
└── _flash              array   FlashStorage
    ├── old             array   lido nesta requisição
    │   ├── _alerts     array   alertas (AlertBag)
    │   ├── _errors     array   erros de validação (ErrorBag)
    │   └── _old_input  array   valores do formulário anterior (OldInput)
    └── new             array   gravado nesta requisição; vira old na próxima
```

Exemplo depois de um login e de um alerta antes de um redirect:

```php
[
    '_created_at'      => 1797000000,
    '_last_activity'   => 1797000420,
    '_user_agent_hash' => 'b3f1…',
    '_attributes' => [
        '_auth_user'  => ['id' => 7, 'name' => 'Ana'],
        '_csrf_token' => 'a91c…',
        'tema'        => 'escuro',
    ],
    '_flash' => [
        'old' => [],
        'new' => [
            '_alerts' => [
                ['type' => 'success', 'text' => 'Cadastro salvo!', 'class' => 'alert alert-success'],
            ],
        ],
    ],
]
```

Na requisição seguinte, `Session::start()` move `new` para `old`, então o alerta fica
disponível para leitura. Na outra requisição ele some, a menos que você chame `reflash()`.

`logout()` remove só `_auth_user`. `destroy()` apaga tudo e expira o cookie.

## Segurança

- Aplica sempre `use_strict_mode`, `use_only_cookies` e `use_trans_sid = 0`.
- Cookie `HttpOnly` e `SameSite=Lax` por padrão.
- Login e logout renovam o ID da sessão (contra session fixation) e o token CSRF.
- Expira por inatividade, por tempo absoluto e por mudança de User-Agent.
- Não guarde segredos, como hash de senha, nos dados do usuário.

## Testes

```bash
composer install
composer test
```

Os testes cobrem configuração, atributos (AttributeStorage), CSRF e mensagens (FlashStorage, AlertBag, ErrorBag, OldInput). O ciclo completo de
`Session` (cookies e `session_start`) precisa de execução em um servidor PHP.

## Licença

Defina a licença antes de publicar o pacote.
