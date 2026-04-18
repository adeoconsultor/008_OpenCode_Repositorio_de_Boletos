# Guia de Implantação — Repositório de Boletos Molin

Roteiro completo para implantação das rotinas `xAPIBOL.prw` e `xEnvPWD.prw` no ambiente Protheus do cliente.

---

## Visão Geral

```
xAPIBOL.prw          Exporta boletos do ERP para o portal web
  └─ u_xEnvPWD()     Enviado automaticamente no primeiro boleto do cliente

xEnvPWD.prw          Envia e-mail de boas-vindas com credenciais de acesso
  ├─ _sendEmailAcesso()   Monta e agenda o e-mail via TMailMessage
  └─ _logEmailEnvio()     Grava resultado em ZA0
```

**Ordem obrigatória:** dicionário → parâmetros → compilação → testes → produção.

---

## Etapa 1 — Verificar campos existentes em SA1

Antes de qualquer alteração, execute o SQL abaixo para verificar quais campos já existem:

```sql
SELECT COLUMN_NAME, CHARACTER_MAXIMUM_LENGTH, DATA_TYPE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'SA1010'
  AND COLUMN_NAME IN ('A1_XUSRRBO','A1_XEMAIBO','A1_XSENPWD','A1_XDTPWD')
ORDER BY COLUMN_NAME
```

---

## Etapa 2 — Ajustar / Criar campos customizados em SA1

Acesse **Configurador → Dicionário → Bases de Dados → SX3**, tabela `SA1`.

### 2.1 Campos já existentes — confirmar/ajustar especificações

| Campo | Tipo | Tam | Dec | Título | Valor Inicial | Opções |
|-------|------|-----|-----|--------|---------------|--------|
| `A1_XUSRRBO` | C | 1 | 0 | Ger.USR.Bol | `2` | `1=SIM;2=NAO;3=GERADO` |
| `A1_XEMAIBO` | C | 254 | 0 | Email Rep.Bo | ` ` | |

> **Atenção `A1_XUSRRBO`:** o campo mudou de um campo de texto (tamanho 20) para um **flag de controle** (tamanho 1). Se o campo existente ainda tiver tamanho 20, é preciso ajustar via SX3 e verificar se existem dados gravados que precisam ser migrados (veja Etapa 2.3).

> **Atenção `A1_XEMAIBO`:** se o tamanho atual for menor que 254, ampliar via SX3.

Configurações adicionais de `A1_XUSRRBO` no SX3:

| Propriedade | Valor |
|---|---|
| Nível | 1 |
| Usado | Sim |
| Obrigatório | Não |
| Browse | Sim |
| Contexto | Real |
| Validação | `Pertence("123")` |
| Opções | `1=SIM;2=NAO;3=GERADO` |

### 2.2 Campos novos — criar se não existirem

| Campo | Tipo | Tam | Dec | Título | Descrição | Valor Inicial | Opções |
|-------|------|-----|-----|--------|-----------|---------------|--------|
| `A1_XSENPWD` | C | 1 | 0 | St. Senha | Status envio: N=Pendente / S=Enviado / E=Erro | `N` | `S=Enviado;N=Pendente;E=Erro` |
| `A1_XDTPWD`  | D | 8 | 0 | Dt Envio  | Data do primeiro envio de senha | ` ` | |

Configurações adicionais de `A1_XSENPWD` no SX3:

| Propriedade | Valor |
|---|---|
| Nível | 1 |
| Usado | Sim |
| Obrigatório | Não |
| Browse | Não |
| Contexto | Real |
| Validação | `Pertence("SNE")` |
| Opções | `S=Enviado;N=Pendente;E=Erro` |

### 2.3 Migração de dados — `A1_XUSRRBO` (se campo existia com tamanho 20)

Se o campo `A1_XUSRRBO` já existia com conteúdo (armazenava login de usuário), execute o SQL de migração abaixo **antes** de alterar o tamanho:

```sql
-- Clientes que já tinham login cadastrado → flag '3' (GERADO)
UPDATE SA1010
SET A1_XUSRRBO = '3'
WHERE A1_XUSRRBO <> ' ' AND A1_XUSRRBO <> ''
  AND D_E_L_E_T_ = ''

-- Clientes sem login → flag '2' (NAO) ou '1' (SIM), conforme decisão do negócio
-- Opção A: todos os sem login ficam como NAO (padrão seguro)
UPDATE SA1010
SET A1_XUSRRBO = '2'
WHERE (A1_XUSRRBO = ' ' OR A1_XUSRRBO = '')
  AND D_E_L_E_T_ = ''
```

> Ajuste a regra conforme necessário. Após a migração, altere o tamanho para 1 via SX3.

---

## Etapa 3 — Criar tabela customizada ZA0 (Log de envios)

### 3.1 SX2 — Cadastro da tabela

Acesse **Configurador → Dicionário → Bases de Dados → SX2**.

| Campo SX2 | Valor |
|---|---|
| Prefixo | `ZA0` |
| Nome | `Log Envio Email Acesso` |
| Nome físico | `ZA0` |
| Modo | `C` (Compartilhado) |
| PYME | Não |

### 3.2 SX3 — Campos da tabela ZA0

| Campo | Tipo | Tam | Dec | Título | Descrição |
|-------|------|-----|-----|--------|-----------|
| `ZA0_FILIAL`  | C | 2   | 0 | Filial        | Filial |
| `ZA0_SEQ`     | C | 14  | 0 | Sequencial    | Sequencial único (AAAAMMDDHHmmss) |
| `ZA0_CODCLI`  | C | 6   | 0 | Cód Cliente   | Código do cliente (A1_COD) |
| `ZA0_LOJA`    | C | 2   | 0 | Loja          | Loja do cliente (A1_LOJA) |
| `ZA0_CNPJ`    | C | 14  | 0 | CNPJ          | CNPJ sem formatação |
| `ZA0_NOMCLI`  | C | 50  | 0 | Nome Cliente  | Nome do cliente |
| `ZA0_EMAIL`   | C | 120 | 0 | E-mail        | E-mail de destino |
| `ZA0_DTENV`   | D | 8   | 0 | Dt Envio      | Data do envio |
| `ZA0_HRENV`   | C | 8   | 0 | Hr Envio      | Hora do envio (HH:MM:SS) |
| `ZA0_STATUS`  | C | 1   | 0 | Status        | S=Sucesso / E=Erro |
| `ZA0_ERRMSG`  | C | 200 | 0 | Mensagem Erro | Descrição do erro (se houver) |
| `ZA0_USRENV`  | C | 6   | 0 | Usuário       | Usuário Protheus que executou |
| `ZA0_TPENV`   | C | 1   | 0 | Tipo Envio    | P=Primeiro acesso / R=Reenvio |

### 3.3 SIX — Índices da tabela ZA0

| Ordem | Chave | Descrição |
|---|---|---|
| 1 | `ZA0_FILIAL + ZA0_SEQ` | Índice principal |
| 2 | `ZA0_FILIAL + ZA0_CODCLI + ZA0_LOJA + ZA0_DTENV` | Consulta por cliente |
| 3 | `ZA0_FILIAL + ZA0_DTENV + ZA0_STATUS` | Consulta por data e status |

### 3.4 SX5 — Domínios (opcional, para legenda nos campos)

**ZA0_STATUS:**

| Chave | Descrição |
|---|---|
| `S` | Sucesso |
| `E` | Erro |

**ZA0_TPENV:**

| Chave | Descrição |
|---|---|
| `P` | Primeiro acesso |
| `R` | Reenvio manual |

---

## Etapa 4 — Criar parâmetros MV_* no Configurador

Acesse **Configurador → Ambiente → Parâmetros**.

### 4.1 Parâmetros novos — criar obrigatoriamente

| Parâmetro | Tipo | Tam | Valor inicial | Descrição |
|---|---|---|---|---|
| `ES_XTSTENV` | C | 1 | `S` | Modo envio: **S**=Homologação (redireciona) / **N**=Produção (envia ao cliente) |
| `ES_XTSTEMA` | C | 250 | *(seus e-mails de teste)* | E-mails para receber os envios em HML, separados por `;` |

> **Regra de segurança:** se `ES_XTSTENV` não existir, a rotina assume `S` (homologação). O e-mail **nunca** chegará ao cliente sem que `ES_XTSTENV` seja explicitamente alterado para `N`.

Exemplo de valor para `ES_XTSTEMA`:
```
joao@molin.com.br;maria@molin.com.br
```

### 4.2 Parâmetros de e-mail do ambiente — verificar se já estão configurados

| Parâmetro    | Descrição |
|--------------|-------------------------|
| `MV_RELSERV` | Servidor SMTP |
| `MV_RELPRT`  | Porta SMTP (ex: 25, 465, 587) |
| `MV_RELACNT` | Conta / login SMTP |
| `MV_RELPSW`  | Senha SMTP |
| `MV_RELAUSR` | Usuário para autenticação SMTP (pode diferir de MV_RELACNT) |
| `MV_RELFROM` | Endereço remetente (campo From do e-mail) |
| `MV_RELAUTH` | Autenticação obrigatória (`S`/`N`) |
| `MV_RELSSL`  | Habilitar SSL (`S`/`N`) |
| `MV_RELTLS`  | Habilitar TLS/STARTTLS (`S`/`N`) |

---

## Etapa 5 — Preparar clientes para o primeiro envio

Antes de compilar e executar, defina quais clientes devem receber acesso ao portal. Use o campo `A1_XUSRRBO`:

- `1` = **SIM** → a rotina processa e envia o e-mail de acesso
- `2` = **NAO** → a rotina ignora o cliente (valor padrão)
- `3` = **GERADO** → já enviado, a rotina ignora

Para marcar os clientes desejados via SQL (execute com cuidado, ajuste o WHERE conforme necessário):

```sql
-- Exemplo: marcar todos os clientes que já têm e-mail cadastrado
UPDATE SA1010
SET A1_XUSRRBO = '1'
WHERE A1_XEMAIBO <> ' '
  AND A1_XEMAIBO <> ''
  AND A1_XUSRRBO = '2'
  AND D_E_L_E_T_ = ''
```

> Ou marque manualmente cliente a cliente pela tela de Cadastro de Clientes.

---

## Etapa 6 — Compilar as rotinas no Protheus IDE

Compilar **nesta ordem**:

1. `xEnvPWD.prw`
2. `xAPIBOL.prw`  *(depende de `u_xEnvPWD` — recompilar sempre após mudanças em xEnvPWD)*

---

## Etapa 7 — Executar e validar em homologação

### 7.1 Executar

No Protheus, execute a função diretamente no SmartClient:

```
Função: u_xAPIBOL
```

### 7.2 Acompanhar o Console

Monitorar o `Console.log` do Application Server. Mensagens esperadas:

```
[xEnvPWD] Processando cliente 000001/01 ...
[xEnvPWD] E-mail agendado com sucesso para: joao@molin.com.br (cliente 000001/01)
```

Mensagens de atenção:

```
[xEnvPWD] ATENCAO: ES_XTSTENV=S porem ES_XTSTEMA esta vazio. E-mail NAO enviado.
[xEnvPWD] Cliente 000001/01 sem CNPJ ou e-mail configurado.
[xEnvPWD] ERRO ao agendar e-mail: ...
```

### 7.3 Verificar e-mails recebidos

- O assunto deve conter o prefixo **`[TESTE-HML]`**
- O corpo deve exibir o **banner vermelho** de homologação com o destinatário real e nome do cliente
- As credenciais exibidas devem ser derivadas do CNPJ:
  - Login = 8 primeiros dígitos do CNPJ
  - Senha = 5 primeiros dígitos do CNPJ

### 7.4 Verificar registros em ZA0

```sql
SELECT ZA0_CODCLI, ZA0_LOJA, ZA0_NOMCLI, ZA0_EMAIL, ZA0_DTENV, ZA0_HRENV, ZA0_STATUS, ZA0_ERRMSG, ZA0_TPENV
FROM ZA0010
ORDER BY ZA0_DTENV DESC, ZA0_HRENV DESC
```

Esperado: `ZA0_STATUS = 'S'` para cada cliente processado com sucesso.

### 7.5 Verificar atualização em SA1

```sql
SELECT A1_COD, A1_LOJA, A1_NOME, A1_XUSRRBO, A1_XSENPWD, A1_XDTPWD
FROM SA1010
WHERE A1_XUSRRBO = '3'
  AND D_E_L_E_T_ = ''
ORDER BY A1_COD, A1_LOJA
```

Esperado:
- `A1_XUSRRBO = '3'` (GERADO) — em todas as lojas do cliente
- `A1_XSENPWD = 'S'` (Enviado)
- `A1_XDTPWD`  preenchido com a data do envio

---

## Etapa 8 — Ativar modo produção

Somente após validação completa em homologação:

1. Acesse **Configurador → Ambiente → Parâmetros**
2. Localize `ES_XTSTENV`
3. Altere o valor de `S` para **`N`**

A partir deste ponto, os e-mails serão enviados diretamente ao cliente cadastrado em `A1_XEMAIBO`.

> Para reverter ao modo homologação a qualquer momento, basta alterar `ES_XTSTENV` de volta para `S`.

---

## Checklist de implantação

| # | Etapa | Responsável | Concluído |
|---|-------|-------------|-----------|
| 1 | Verificar campos SA1 existentes (SQL) | DBA / Consultor | `[ ]` |
| 2 | Ajustar `A1_XUSRRBO` (tam 1, opções) no SX3 | Consultor | `[ ]` |
| 3 | Ajustar `A1_XEMAIBO` (tam 254) no SX3 | Consultor | `[ ]` |
| 4 | Criar `A1_XSENPWD` no SX3 | Consultor | `[ ]` |
| 5 | Criar `A1_XDTPWD` no SX3 | Consultor | `[ ]` |
| 6 | Executar migração de dados `A1_XUSRRBO` (se necessário) | DBA | `[ ]` |
| 7 | Criar tabela ZA0 (SX2 + SX3 + SIX) | Consultor | `[ ]` |
| 8 | Criar parâmetro `ES_XTSTENV = S` | Consultor | `[ ]` |
| 9 | Criar parâmetro `ES_XTSTEMA` com e-mails de teste | Consultor | `[ ]` |
| 10 | Verificar parâmetros SMTP do ambiente | Consultor | `[ ]` |
| 11 | Marcar clientes com `A1_XUSRRBO = '1'` | Consultor / Cliente | `[ ]` |
| 12 | Compilar `xEnvPWD.prw` | Desenvolvedor | `[ ]` |
| 13 | Compilar `xAPIBOL.prw` | Desenvolvedor | `[ ]` |
| 14 | Executar `u_xAPIBOL` e validar Console | Desenvolvedor | `[ ]` |
| 15 | Confirmar e-mails HML recebidos com banner | Desenvolvedor | `[ ]` |
| 16 | Confirmar ZA0 com registros de sucesso | Desenvolvedor | `[ ]` |
| 17 | Confirmar SA1 com `A1_XUSRRBO=3` e `A1_XSENPWD=S` | Desenvolvedor | `[ ]` |
| 18 | Alterar `ES_XTSTENV = N` para produção | Responsável Molin | `[ ]` |

---

## Referências

| Arquivo | Descrição |
|---|---|
| [xAPIBOL.md](xAPIBOL.md) | Documentação técnica da rotina de exportação de boletos |
| [xEnvPWD.md](xEnvPWD.md) | Documentação técnica da rotina de envio de e-mail |
| [configuracao_protheus.md](configuracao_protheus.md) | Detalhamento completo do dicionário de dados |
| [preview_email.html](preview_email.html) | Prévia do e-mail enviado ao cliente |
