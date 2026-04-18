# xEnvPWD.prw

## Objetivo

Envia e-mail de boas-vindas com as credenciais de primeiro acesso ao portal de boletos Molin (`https://boletos.molin.com.br`) para clientes cadastrados. Registra cada tentativa de envio na tabela de log `ZA0` e atualiza o campo `A1_XSENPWD` em SA1.

## Tipo
User Function + Static Functions

## Módulo
FIN (Financeiro) / Integração REST

---

## Funções

### `xEnvPWD` — User Function

#### Assinatura
```advpl
User Function xEnvPWD(cCodCli, cLoja, cFilial)
```

#### Parâmetros
| Nome      | Tipo      | Obrigatório | Default | Descrição |
|-----------|-----------|-------------|---------|-----------|
| `cCodCli` | Character | Não         | `""`    | Código do cliente SA1. Se vazio, processa todos os pendentes |
| `cLoja`   | Character | Não         | `""`    | Loja do cliente SA1 |
| `cFilial` | Character | Não         | `"01"`  | Filial do cliente SA1 |

#### Retorno
| Tipo    | Descrição |
|---------|-----------|
| Logical | `.T.` se ao menos um e-mail foi enviado com sucesso |

#### Modos de operação

**Modo automático** (sem parâmetros):
```advpl
// Processa todos os clientes com A1_XSENPWD <> 'S'
u_xEnvPWD()
```
Executa query em SA1 filtrando clientes com `A1_XSENPWD = 'N'`, `'E'` ou em branco, que possuam `A1_XUSRRBO` e `A1_XEMAIBO` preenchidos.

**Modo específico** (reenvio manual):
```advpl
// Reenvia para um cliente especifico
u_xEnvPWD("000001", "01", "01")
```
Posiciona diretamente em SA1 e envia apenas para o cliente informado.

#### Derivação das credenciais

| Credencial    | Origem                      | Exemplo |
|---------------|-----------------------------|---|
| Login         | 8 primeiros dígitos do CNPJ | CNPJ `12.345.678/0001-90` → login `12345678` |
| Senha inicial | 5 primeiros dígitos do CNPJ | CNPJ `12.345.678/0001-90` → senha `12345` |

O CNPJ é tratado removendo pontos, barras e hífens antes do cálculo.

#### Tabelas Acessadas

**Leitura**
| Alias | Tabela   | Campos |
|-------|----------|--------|
| SA1   | Clientes | A1_FILIAL, A1_COD, A1_LOJA, A1_NOME, A1_CGC, A1_XEMAIBO, A1_XUSRRBO, A1_XSENPWD, A1_XDTPWD |

**Gravação**
| Alias | Tabela | Campos Gravados |
|-------|----------------------------|-----------------|
| SA1   | Clientes                   | `A1_XSENPWD` ('S' ou 'E'), `A1_XDTPWD` (data do primeiro envio bem-sucedido) |
| ZA0   | Log de envio (customizada) | Todos os campos — veja estrutura abaixo |

#### Fluxo de Execução
1. Verifica se `cCodCli` foi informado
2. **Modo automático:** executa query em SA1 com filtro de pendentes → loop por cliente
3. **Modo específico:** posiciona SA1 pelo código/loja informados
4. Para cada cliente, chama `_sendEmailAcesso()`
5. Restaura área de trabalho

---

### `_sendEmailAcesso` — Static Function

#### Objetivo
Monta e envia o e-mail de boas-vindas via `GPEMail()`. Atualiza `A1_XSENPWD` e chama `_logEmailEnvio()`.

#### Parâmetros
| Nome | Tipo | Descrição |
|------|------|-----------|
| `cCodCli` | Character | Código do cliente |
| `cLoja` | Character | Loja do cliente |
| `cFilial` | Character | Filial |
| `cNome` | Character | Nome do cliente (A1_NOME) |
| `cCNPJ` | Character | CNPJ sem formatação (A1_CGC) |
| `cEmail` | Character | E-mail de destino (A1_XEMAIBO) |

#### Retorno
| Tipo | Descrição |
|------|-----------|
| Logical | `.T.` se `GPEMail()` retornou `.T.` |

#### Conteúdo do e-mail

- **Assunto:** `NOVIDADE Molin! Seu boleto rapido e facil!`
- **Formato:** HTML (entidades HTML para acentos: `&ecirc;`, `&aacute;`, etc.)
- **Corpo:** texto comercial com link do portal, tabela com usuário e senha inicial, telefone e WhatsApp
- **Remetente:** endereço configurado em `MV_RELFROM` (lido automaticamente pela `GPEMail`)

#### Modo Homologação

Antes de enviar, a função verifica o parâmetro `ES_XTSTENV`:

| `ES_XTSTENV` | Comportamento |
|---|---|
| `S` (default) | E-mail redirecionado para `ES_XTSTEMA`. Assunto recebe prefixo `[TESTE-HML]`. Banner de aviso inserido no corpo com destinatário real e dados do cliente |
| `N` | Fluxo normal — e-mail enviado ao cliente |

Se `ES_XTSTENV = S` e `ES_XTSTEMA` estiver vazio, a função registra aviso no `ConOut` e retorna `.F.` sem enviar.

#### Fluxo
1. Detecta tipo de envio: `P` (primeiro) ou `R` (reenvio) — via `Empty(SA1->A1_XDTPWD)`
2. Remove formatação do CNPJ e deriva login/senha
3. Monta corpo HTML e texto puro
4. Verifica `ES_XTSTENV` — aplica redirecionamento se modo homologação
5. Chama `GPEMail(cAssunto, cCorpoHTML, cEmail, {}, .F.)`
6. Atualiza `SA1->A1_XSENPWD` (`'S'` ou `'E'`)
7. Grava data em `SA1->A1_XDTPWD` no primeiro envio bem-sucedido
8. Chama `_logEmailEnvio()`

---

### `_logEmailEnvio` — Static Function

#### Objetivo
Grava um registro na tabela customizada `ZA0` com o resultado da tentativa de envio.

> **Abertura de ZA0:** A função verifica `Select("ZA0") == 0` antes de gravar. Se a tabela não estiver aberta, executa `DbSelectArea("ZA0")` para posicionar na área já aberta pelo ambiente. A abertura via `DbUseArea/TCGenQry` foi removida pois o Protheus mantém ZA0 aberta no contexto de execução.

#### Parâmetros
| Nome | Tipo | Descrição |
|------|------|-----------|
| `cCodCli` | Character | Código do cliente |
| `cLoja` | Character | Loja |
| `cFilial` | Character | Filial |
| `cCNPJ` | Character | CNPJ (apenas dígitos) |
| `cNome` | Character | Nome do cliente |
| `cEmail` | Character | E-mail de destino |
| `cStatus` | Character | `'S'`=Sucesso / `'E'`=Erro |
| `cErro` | Character | Mensagem de erro (se houver) |
| `cTipo` | Character | `'P'`=Primeiro acesso / `'R'`=Reenvio |

---

## Integração com xAPIBOL

O `xAPIBOL.prw` chama `u_xEnvPWD` automaticamente após cada POST bem-sucedido ao portal, quando:

1. `A1_XSENPWD <> 'S'` — cliente ainda não recebeu a senha
2. `A1_XEMAIBO <> ""` — e-mail preenchido
3. `CODERP` não está em `aSentEmail` — garante envio único por cliente na mesma execução (mesmo que o cliente tenha múltiplos boletos na query)

```advpl
// Trecho inserido em xAPIBOL.prw após SZ9->(MsUnlock())
If AllTrim((cAliasQry)->A1_XSENPWD) <> "S"
   .And. !Empty(AllTrim((cAliasQry)->A1_XEMAIBO))
   .And. AScan(aSentEmail, AllTrim((cAliasQry)->CODERP)) == 0

    u_xEnvPWD(AllTrim((cAliasQry)->Z9_CLIENTE), ...)
    aAdd(aSentEmail, AllTrim((cAliasQry)->CODERP))
EndIf
```

---

## Tabela ZA0 — Estrutura do log

| Campo       | Tipo | Tam | Descrição |
|-------------|------|-----|-----------|
| `ZA0_FILIAL` | C    | 2   | Filial |
| `ZA0_SEQ`    | C    | 14  | Sequencial (`AAAAMMDDHHmmss`) |
| `ZA0_CODCLI` | C    | 6   | Código do cliente |
| `ZA0_LOJA`   | C    | 2   | Loja |
| `ZA0_CNPJ`   | C    | 14  | CNPJ sem formatação |
| `ZA0_NOMCLI` | C    | 50  | Nome do cliente |
| `ZA0_EMAIL`  | C    | 120 | E-mail de destino |
| `ZA0_DTENV`  | D    | 8   | Data do envio |
| `ZA0_HRENV`  | C    | 8   | Hora do envio |
| `ZA0_STATUS` | C    | 1   | `S`=Sucesso / `E`=Erro |
| `ZA0_ERRMSG` | C    | 200 | Mensagem de erro |
| `ZA0_USRENV` | C    | 6   | Usuário Protheus |
| `ZA0_TPENV`  | C    | 1   | `P`=Primeiro acesso / `R`=Reenvio |

> Consulte [configuracao_protheus.md](configuracao_protheus.md) para criação dos campos SA1 e da tabela ZA0 via SX2/SX3/SIX.

---

## Dependências

| Função/Classe  | Obrigatório | Descrição |
|----------------|-------------|-----------|
| `GPEMail`      | Sim | Envio de e-mail nativo Protheus — lê MV_REL* automaticamente do Configurador |
| `NoAcento`     | Sim | Remove acentos do nome do cliente no corpo do e-mail |
| `FWxFilial`    | Sim | Retorna filial formatada para seek em SA1 |
| `TamSX3`       | Sim | Tamanho dos campos para PadR |
| `GetNewPar`    | Sim | Leitura dos parâmetros `ES_XTSTENV` e `ES_XTSTEMA` |
| Tabela ZA0     | Sim | Deve estar criada via SX2/SX3/SIX |
| Campos SA1 `A1_XSENPWD` e `A1_XDTPWD` | Sim | Devem estar criados via SX3 |
| `ES_XTSTENV`   | Sim | Parâmetro de controle do modo homologação (`S`/`N`) |
| `ES_XTSTEMA`   | Sim | E-mails de destino em homologação (obrigatório se `ES_XTSTENV=S`) |

---

## Histórico de Alterações

| Data | Autor | Descrição |
|------|-------|-----------|
| 2025-03 | AOliveira | Criação da rotina — versão inicial com envio via TMailMessage, log em ZA0, integração com xAPIBOL |
| 2025-03 | AOliveira | Correção: `AllTrim()` removido de campo Date `A1_XDTPWD` (erro de tipo em runtime) |
| 2025-03 | AOliveira | Modo homologação: parâmetros `ES_XTSTENV` / `ES_XTSTEMA` para redirecionamento de e-mails durante validação |
| 2025-03 | AOliveira | Substituição de TMailMessage/TMailManager por `GPEMail()` — lê MV_REL* automaticamente do Configurador |
| 2026-04 | AOliveira | Texto do e-mail atualizado: novo assunto comercial e corpo com telefone/WhatsApp conforme layout aprovado |
| 2026-04 | AOliveira | `_logEmailEnvio`: removido `DbUseArea/TCGenQry` para abertura de ZA0; substituído por `DbSelectArea("ZA0")` — tabela já disponível no contexto de execução do Protheus |
