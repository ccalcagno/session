# Planejamento — Biblioteca CCalcagno\Session

## Objetivo

Desenvolver uma biblioteca PHP independente para gerenciamento seguro de sessões, com API simples, responsabilidades bem definidas e arquitetura alinhada aos princípios SOLID.

A biblioteca deve oferecer recursos reutilizáveis para aplicações PHP sem depender de frameworks específicos.

## Diretrizes arquiteturais

- Seguir os princípios SOLID, especialmente Single Responsibility Principle.
- Evitar concentrar funcionalidades na classe `Session`.
- Preferir composição e baixo acoplamento.
- Manter componentes independentes para responsabilidades distintas.
- Utilizar tipagem estrita e recursos modernos do PHP.
- Manter a configuração exclusivamente pelo construtor de `SessionConfig`.
- Não criar abstrações ou classes desnecessárias.
- Não depender de `.env`: a aplicação consumidora é responsável por obter as configurações e fornecê-las à biblioteca.

### Organização das responsabilidades

| Componente | Responsabilidade |
|---|---|
| `Session` | Ciclo de vida e gerenciamento da sessão PHP. |
| `SessionConfig` | Configurações e validações dos parâmetros da sessão. |
| `AttributeBag` | Armazenamento e recuperação de atributos. |
| `FlashBag` | Gerenciamento de mensagens temporárias. |
| `CsrfManager` | Geração, armazenamento e validação de tokens CSRF. |

Novos componentes deverão seguir a mesma diretriz: cada classe deve ter uma responsabilidade bem definida.

---

# Fases do projeto

## Fase 0 — Auditoria

**Status: Concluída**

- [x] Avaliar a estrutura inicial do projeto.
- [x] Identificar responsabilidades existentes.
- [x] Avaliar dependências.
- [x] Identificar problemas arquiteturais.
- [x] Definir diretrizes de desenvolvimento.

## Fase 1 — Arquitetura

**Status: Concluída**

- [x] Definir a estrutura da biblioteca.
- [x] Definir namespaces.
- [x] Separar responsabilidades.
- [x] Definir a API inicial.
- [x] Estabelecer princípios de baixo acoplamento.
- [x] Definir a utilização de composição entre componentes.

## Fase 2 — Ciclo de vida e configuração

**Status: Em andamento**

### SessionConfig

- [x] Configuração imutável.
- [x] Propriedades `readonly`.
- [x] Configuração pelo construtor.
- [x] Argumentos nomeados e posicionais.
- [x] Remoção de `fromEnv()`.
- [x] Remoção de `with()`.
- [x] Validação dos parâmetros.
- [x] Configuração de cookies.
- [x] Parâmetros para expiração de cookies.
- [ ] Revisão final das validações de domínio e demais parâmetros.

### Session

- [x] Inicialização da sessão.
- [x] Prevenção de inicialização duplicada.
- [x] Recuperação da instância atual.
- [x] Configuração dos parâmetros PHP.
- [x] Configuração do diretório de armazenamento.
- [x] Configuração do nome da sessão.
- [x] Configuração dos cookies.
- [x] Tratamento de falhas na inicialização.
- [x] Controle de inatividade (Idle Timeout).
- [x] Controle de duração absoluta (Absolute Timeout).
- [x] Vinculação opcional ao User-Agent.
- [x] Regeneração do identificador.
- [x] Destruição da sessão.
- [x] Remoção do cookie ao destruir a sessão.
- [x] Possibilidade de iniciar uma nova sessão após a destruição.
- [ ] Revisão final do ciclo de vida e dos casos de falha.

### Correções pendentes

- [ ] `session_save_path()` devolve o valor anterior: comparar com `=== false` em vez de `!`.
- [ ] Bloquear o uso de `Session` e dos bags após `destroy()`.

## Fase 3 — AttributeBag e FlashBag

**Status: Concluída**

### AttributeBag

- [x] Armazenamento de atributos.
- [x] Recuperação de valores.
- [x] Verificação de existência.
- [x] Remoção de atributos.
- [x] Limpeza dos atributos.
- [x] Integração com a sessão.

### FlashBag

- [x] Armazenamento de mensagens temporárias.
- [x] Recuperação de mensagens.
- [x] Controle do ciclo de vida das mensagens.
- [x] Envelhecimento das mensagens.
- [x] Integração com a sessão.
- [x] Helpers para Old Input e Errors.

## Fase 4 — Segurança e CSRF

**Status: Em andamento**

### CsrfManager

Criar um componente independente, sem transferir a responsabilidade de CSRF para a classe `Session`.

- [x] Criar `src/CsrfManager.php`.
- [x] Receber `AttributeBag` por injeção de dependência.
- [x] Gerar tokens criptograficamente seguros.
- [x] Armazenar tokens na sessão.
- [x] Recuperar o token atual.
- [x] Regenerar tokens.
- [x] Validar tokens recebidos com `hash_equals()`.
- [x] Tratar ausência de token armazenado.
- [ ] Aceitar `?string` em `validate()` (valor `null` vindo de `$_POST`).
- [ ] Testes unitários do `CsrfManager`.

### Integração com Session

- [x] Criar propriedade pública e readonly `Session::$csrf`.
- [x] Inicializar `CsrfManager` no método `boot()`.
- [x] Utilizar o `AttributeBag` já existente.
- [x] Manter a classe `Session` sem lógica própria de CSRF.
- [ ] Teste de integração: token renovado quando a sessão expira.

### Revisões adicionais de segurança

- [ ] Avaliar comportamento de tokens após regeneração do identificador da sessão.
- [ ] Avaliar tratamento de sessões invalidadas.
- [ ] Revisar proteção contra fixation.
- [ ] Revisar configurações de cookies e atributos de segurança.

## Fase 5 — Old Input e Errors

**Status: Pendente**

Avaliar a criação de componentes independentes para gerenciamento de dados de formulários e erros de validação.

### Old Input

- [ ] Definir responsabilidade do componente.
- [ ] Armazenar dados enviados em formulários.
- [ ] Recuperar valores anteriores.
- [ ] Recuperar valores individuais.
- [ ] Suportar valores padrão.
- [ ] Definir integração com `FlashBag`.

### Errors

- [ ] Definir responsabilidade do componente.
- [ ] Armazenar erros de validação.
- [ ] Recuperar erros.
- [ ] Consultar erros por campo.
- [ ] Verificar existência de erros.
- [ ] Definir integração com `FlashBag`.

Evitar duplicação de funcionalidades já existentes no `FlashBag`.

## Fase 6 — API pública

**Status: Pendente**

Revisar a experiência de utilização da biblioteca por aplicações externas.

- [ ] Revisar nomes dos métodos.
- [ ] Revisar consistência dos retornos.
- [ ] Revisar visibilidade de propriedades e métodos.
- [ ] Revisar exceções lançadas.
- [ ] Avaliar métodos auxiliares realmente necessários.
- [ ] Revisar integração entre os componentes.
- [ ] Garantir que os componentes possam ser utilizados sem dependências desnecessárias.
- [ ] Verificar compatibilidade com PHP 8.0 ou ajustar a versão mínima, caso necessário.

## Fase 7 — Qualidade e validação

**Status: Em andamento contínuo**

- [x] Configurar PHPUnit.
- [x] Criar testes para componentes principais.
- [x] Validar inicialização e destruição.
- [x] Validar timeouts.
- [x] Validar cookies.
- [x] Validar AttributeBag e FlashBag.
- [ ] Ampliar a validação conforme os novos componentes forem implementados.
- [ ] Avaliar cenários de integração.
- [ ] Revisar tratamento de exceções.
- [ ] Verificar regressões antes da publicação.

A validação será realizada de maneira objetiva, sem interromper cada pequena etapa com execuções desnecessárias da suíte.

## Fase 8 — Exemplos de utilização

**Status: Pendente**

Criar exemplos práticos de integração com aplicações PHP.

- [ ] Inicialização da sessão.
- [ ] Configuração personalizada.
- [ ] Armazenamento e recuperação de atributos.
- [ ] Utilização de mensagens flash.
- [ ] Utilização do CSRF.
- [ ] Recuperação de dados de formulários.
- [ ] Recuperação de erros.
- [ ] Encerramento da sessão.
- [ ] Exemplo de integração com uma aplicação PHP sem framework.

## Fase 9 — Documentação

**Status: Pendente**

- [ ] Documentar instalação via Composer.
- [ ] Documentar requisitos.
- [ ] Documentar configuração.
- [ ] Documentar ciclo de vida da sessão.
- [ ] Documentar `AttributeBag`.
- [ ] Documentar `FlashBag`.
- [ ] Documentar `CsrfManager`.
- [ ] Documentar Old Input e Errors, caso implementados.
- [ ] Documentar exceções.
- [ ] Criar exemplos completos.
- [ ] Revisar README principal.

## Fase 10 — Qualidade e CI

**Status: Pendente**

- [ ] Revisar configuração do Composer.
- [ ] Revisar autoload PSR-4.
- [ ] Configurar análise estática.
- [ ] Avaliar PHPStan ou ferramenta equivalente.
- [ ] Configurar PHP_CodeSniffer ou ferramenta equivalente.
- [ ] Configurar integração contínua.
- [ ] Validar execução automatizada dos testes.
- [ ] Revisar compatibilidade com as versões PHP suportadas.

## Fase 11 — Estabilização e publicação

**Status: Pendente**

- [ ] Revisão geral da arquitetura.
- [ ] Revisão da API pública.
- [ ] Revisão de segurança.
- [ ] Revisão da documentação.
- [ ] Conferir versão mínima do PHP.
- [ ] Definir versão inicial estável.
- [ ] Preparar pacote para publicação no Packagist.
- [ ] Criar tag de versão.
- [ ] Publicar a biblioteca.

---

# Situação atual

**Último resultado confirmado da suíte:**

- 117 testes.
- 219 assertions.
- Todos aprovados.

**Último ponto de desenvolvimento:** `CsrfManager` e `Session::$csrf` implementados (commit "CSRF"), ainda sem testes.

**Próxima atividade:** testes do `CsrfManager`, `validate(?string)` e correções pendentes da Fase 2.

# Processo de desenvolvimento

1. Trabalhar em etapas pequenas e objetivas.
2. Implementar diretamente, evitando revisões repetitivas de código já aprovado.
3. Preservar a arquitetura SOLID.
4. Não adicionar responsabilidades à classe `Session` sem necessidade.
5. Evitar abstrações prematuras.
6. Validar as alterações quando fizer sentido.
7. Realizar commits ao concluir etapas coerentes de desenvolvimento.
8. Atualizar este planejamento conforme as funcionalidades forem concluídas.