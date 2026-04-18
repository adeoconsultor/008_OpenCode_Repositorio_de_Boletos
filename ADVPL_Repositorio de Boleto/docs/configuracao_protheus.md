# Configuração Protheus — Campos SA1 e Tabela ZA0

Pré-requisitos de dicionário de dados para a rotina `xEnvPWD.prw`.

---

## 1. Campos customizados em SA1 (Clientes)

Acesse **Configurador → Dicionário → Bases de Dados → SX3** e cadastre os campos abaixo para a tabela `SA1`.

| Campo | Tipo | Tam | Dec | Título | Descrição | Valor Inicial | Opções |
|-------|------|-----|-----|--------|-----------|---------------|--------|
| `A1_XUSRRBO` | C | 1   | 0 | Ger.USR.Bol | Gerar Usuario Rep. Boleto | `2` | `1=SIM;2=NAO;3=GERADO` |
| `A1_XEMAIBO` | C | 254 | 0 | Email Rep.Bo | Email Usuario Rep.Boleto | ` ` | |
| `A1_XSENPWD` | C | 1   | 0 | St. Senha   | Status envio de senha: N=Pendente / S=Enviado / E=Erro | `N` | `S=Enviado;N=Pendente;E=Erro` |
| `A1_XDTPWD`  | D | 8   | 0 | Dt Envio    | Data do primeiro envio de senha | ` ` | |

> **Observação:** `A1_XUSRRBO` e `A1_XEMAIBO` já existem na base — confirme os valores de Tam e Opções conforme a tabela acima e ajuste se necessário. Apenas `A1_XSENPWD` e `A1_XDTPWD` são novos para esta rotina.

### Configurações SX3 para A1_XSENPWD

| Propriedade | Valor |
|---|---|
| Nível | 1 |
| Usado | Sim |
| Obrigatório | Não |
| Browse | Não |
| Contexto | Real |
| Cláusula When | (vazio) |
| Validação | `Pertence("SNE")` |
| Consulta Padrão | (vazio) |
| Opções | `S=Enviado;N=Pendente;E=Erro` (para visualização em tela) |

---

## 2. Tabela customizada ZA0 — Log de envio de e-mails

### SX2 — Cadastro da tabela

| Campo SX2 | Valor |
|---|---|
| Prefixo | `ZA0` |
| Nome | `Log Envio Email Acesso` |
| Nome físico | `ZA0` |
| Modo | C (Compartilhado) |
| PYME | Não |

### SX3 — Campos da tabela ZA0

| Campo | Tipo | Tam | Dec | Título | Descrição |
|-------|------|-----|-----|--------|-----------|
| `ZA0_FILIAL` | C | 2 | 0 | Filial | Filial |
| `ZA0_SEQ` | C | 14 | 0 | Sequencial | Sequencial único (AAAAMMDDHHmmss) |
| `ZA0_CODCLI` | C | 6 | 0 | Cód Cliente | Código do cliente (A1_COD) |
| `ZA0_LOJA` | C | 2 | 0 | Loja | Loja do cliente (A1_LOJA) |
| `ZA0_CNPJ` | C | 14 | 0 | CNPJ | CNPJ sem formatação |
| `ZA0_NOMCLI` | C | 50 | 0 | Nome Cliente | Nome do cliente |
| `ZA0_EMAIL` | C | 120 | 0 | E-mail | E-mail de destino |
| `ZA0_DTENV` | D | 8 | 0 | Dt Envio | Data do envio |
| `ZA0_HRENV` | C | 8 | 0 | Hr Envio | Hora do envio (HH:MM:SS) |
| `ZA0_STATUS` | C | 1 | 0 | Status | S=Sucesso / E=Erro |
| `ZA0_ERRMSG` | C | 200 | 0 | Mensagem Erro | Descrição do erro (se houver) |
| `ZA0_USRENV` | C | 6 | 0 | Usuário | Usuário Protheus que executou |
| `ZA0_TPENV` | C | 1 | 0 | Tipo Envio | P=Primeiro acesso / R=Reenvio |

### SX5 — Tabelas de domínio (opcional, para legenda nos campos)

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

### SIX — Índices da tabela ZA0

| Ordem | Chave | Descrição |
|---|---|---|
| 1 | `ZA0_FILIAL + ZA0_SEQ` | Índice principal |
| 2 | `ZA0_FILIAL + ZA0_CODCLI + ZA0_LOJA + ZA0_DTENV` | Consulta por cliente |
| 3 | `ZA0_FILIAL + ZA0_DTENV + ZA0_STATUS` | Consulta por data e status |

---

## 3. Parâmetros MV_* utilizados por xEnvPWD

### 3.1 Parâmetros próprios da rotina — **CRIAR NO CONFIGURADOR**

| Parâmetro | Tipo | Tam | Valor Padrão | Descrição |
|---|---|---|---|---|
| `ES_XTSTENV` | C | 1 | `S` | Modo homologação: **S** = redireciona e-mail para endereços de teste / **N** = envia ao cliente (produção) |
| `ES_XTSTEMA` | C | 250 | *(e-mail do responsável)* | Lista de e-mails para receber os envios em homologação, separados por `;` — ex: `fulano@molin.com.br;ciclano@molin.com.br` |

> **Importante:** O valor padrão de `ES_XTSTENV` é `S` (seguro). Se o parâmetro não existir, a rotina assume modo de teste e **não envia e-mail ao cliente**. Altere para `N` somente após validação completa em homologação.

### 3.2 Parâmetros de e-mail do ambiente (já configurados)

| Parâmetro | Descrição | Onde configurar |
|---|---|---|
| `MV_RELSERV` | Servidor SMTP | Configurador → Parâmetros |
| `MV_SMTP01` | Porta SMTP | Configurador → Parâmetros |
| `MV_SENDMAIL` | E-mail remetente padrão | Configurador → Parâmetros |
| `MV_SMTPAUTH` | Autenticação SMTP (S/N) | Configurador → Parâmetros |
| `MV_SMTPUSER` | Usuário SMTP | Configurador → Parâmetros |
| `MV_SMTPPASS` | Senha SMTP | Configurador → Parâmetros |

---

## 4. Fluxo de verificação após implantação

1. Criar campos `A1_XSENPWD` e `A1_XDTPWD` em SA1 via SX3
2. Criar tabela ZA0 via SX2 + SX3 + SIX
3. Criar parâmetros `ES_XTSTENV` (`S`) e `ES_XTSTEMA` (seus e-mails de teste) via Configurador
4. Compilar `xEnvPWD.prw` no Protheus
5. Recompilar `xAPIBOL.prw` (referencia `u_xEnvPWD`)
6. Executar `u_xAPIBOL` em modo de teste
7. Verificar `ConOut` / `Console.log` do Protheus — mensagens com prefixo `[xEnvPWD]`
8. Confirmar que os e-mails chegaram nos endereços de `ES_XTSTEMA` com o banner de homologação e assunto `[TESTE-HML]`
9. Verificar registros gravados em ZA0 via SQL:
   ```sql
   SELECT * FROM ZA0010 ORDER BY ZA0_DTENV DESC, ZA0_HRENV DESC
   ```
10. Verificar campo `A1_XSENPWD` atualizado em SA1:
    ```sql
    SELECT A1_COD, A1_LOJA, A1_XSENPWD, A1_XDTPWD FROM SA1010 WHERE A1_XSENPWD <> ' '
    ```
11. Após validação completa, alterar `ES_XTSTENV` para `N` para ativar envio real ao cliente
