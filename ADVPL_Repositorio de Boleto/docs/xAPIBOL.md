# xAPIBOL.prw

## Objetivo

Exporta boletos e notas fiscais do ERP Protheus para o portal web de Repositório de Boletos via REST API, processando até 300 registros por execução. Atualiza o status de envio na tabela SZ9 após cada transmissão bem-sucedida.

## Tipo
User Function + Static Functions

## Módulo
FIN (Financeiro) / Integração REST

---

## Funções

### `xAPIBOL` — User Function principal

#### Objetivo
Lê os boletos pendentes de envio ou em aberto da tabela SZ9/SE1 e envia um a um para o endpoint REST do portal web, incluindo o XML e o PDF da DANFE em Base64. Ao final de cada envio com sucesso, grava os campos de controle na SZ9.

#### Tabelas

**Leitura**
| Alias | Tabela | Campos Utilizados |
|-------|--------|-------------------|
| SZ9 | Boletos (tabela customizada) | Z9_FILIAL, Z9_PREFIXO, Z9_NUM, Z9_PARCELA, Z9_TIPO, Z9_EMISSAO, Z9_VALOR, Z9_CLIENTE, Z9_LOJA, Z9_NOMCLI, Z9_EMAIL, Z9_SITUA, Z9_SITWEB, Z9_DTENV2, Z9_HRENV2, Z9_TOTENV, Z9_REPBOL, Z9_DTRBOL |
| SE1 | Contas a Receber | E1_FILIAL, E1_PREFIXO, E1_NUM, E1_PARCELA, E1_TIPO, E1_EMISSAO, E1_VENCTO, E1_VENCORI, E1_VENCREA, E1_NUMBCO, E1_NUMBOR, E1_BAIXA, E1_SALDO, E1_PEDIDO, E1_SERIE, E1_XNOSSN, E1_XCODBAR, E1_XLINDIG, E1_CODBAR, E1_CODDIG |
| SA1 | Clientes | A1_FILIAL, A1_COD, A1_LOJA, A1_NOME, A1_NREDUZ, A1_CGC, A1_END, A1_MUN, A1_EST, A1_XUSRRBO, A1_XEMAIBO |
| SF2 | Notas Fiscais de Saída | F2_FILIAL, F2_DOC, F2_SERIE, F2_VALFAT |

**Gravação**
| Alias | Tabela | Campos Gravados |
|-------|--------|-----------------|
| SZ9 | Boletos (tabela customizada) | Z9_REPBOL ('S'), Z9_DTRBOL (data), Z9_SITWEB (situação) |

#### Filtro da Query (WHERE)
```sql
WHERE Z9_FILIAL = '01'
AND Z9_SITUA = 'B'          -- Apenas boletos ativos
AND Z9_SITWEB <> 'F'        -- Exclui já finalizados no web
AND SZ9.D_E_L_E_T_ = ''
AND (
    E1_SALDO > 0             -- Em aberto/vencidos
    OR (E1_SALDO = 0 AND Z9_EMISSAO >= DATEADD(MONTH,-6,GetDate()))  -- Fechados últimos 6 meses
)
ORDER BY Z9_EMISSAO ASC
```

#### Situação calculada (campo SITUA)
| Valor | Condição | Significado |
|-------|----------|-------------|
| `V` | E1_VENCREA < hoje AND E1_SALDO > 0 | Vencido |
| `A` | E1_BAIXA = '' AND E1_SALDO > 0 | Em aberto |
| `F` | E1_BAIXA <> '' AND E1_SALDO = 0 | Fechado/Baixado |

#### Endpoint REST
```
POST https://boletos.molin.com.br/api_boleto_importar.php
Content-Type: application/json; charset=utf-8
X-Api-Key: d4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea
```

#### Payload JSON enviado
```json
{
  "boletos": [{
    "Z9_FILIAL": "01",
    "Z9_NUMERO": "000001",
    "Z9_EMISSAO": "20250601",
    "Z9_PREFIXO": "NF",
    "Z9_PARCELA": "01",
    "Z9_TIPO": "BOL",
    "Z9_VALOR": "1500.00",
    "Z9_NOMCLI": "Nome do Cliente",
    "Z9_EMAIL": "cliente@email.com",
    "A1_CGC": "12345678000195",
    "A1_NREDUZ": "Cliente Reduz",
    "A1_END": "Rua Exemplo, 123",
    "A1_EST": "SP",
    "A1_MUN": "São Paulo",
    "E1_VENCREA": "20250701",
    "E1_XNOSSN": "00123456789",
    "E1_CODBAR": "34191111...",
    "E1_XLINDIG": "34191.11123...",
    "E1_BAIXA": "",
    "SITUA": "A",
    "CODERP": "015853001",
    "CHVERP": "123456",
    "VALORNF": "1500.00",
    "XMLDanfe": "<base64>",
    "PDFDanfe": "<base64>"
  }]
}
```

#### Fluxo de Execução
1. Salva área de trabalho (`FWGetArea`)
2. Inicializa ambiente RPC (`RPCSETENV` empresa 01 / filial 01)
3. Executa query `BeginSql` com `SELECT TOP 300` nas tabelas SZ9/SE1/SA1/SF2
4. Para cada registro:
   - Se o documento (NF) mudou, busca XML (`xGetXML64`) e PDF (`xGetPDF64`) em Base64
   - Monta cabeçalho HTTP com `X-Api-Key`
   - Serializa payload JSON com `NoAcento()` para evitar problemas de encoding
   - Executa `POST` via `FWRest`
   - Se sucesso: posiciona em SZ9 pelo CHVERP e grava `Z9_REPBOL='S'`, `Z9_DTRBOL`, `Z9_SITWEB`
   - Se erro: registra no ConOut
5. Limpa objetos REST/JSON
6. Encerra ambiente RPC (`RpcClearEnv`)
7. Restaura área de trabalho (`FWRestArea`)

#### Dependências
| Função | Arquivo | Tipo |
|--------|---------|------|
| `xGetXML64` | xAPIBOL.prw | Static Function |
| `xGetPDF64` | xAPIBOL.prw | Static Function |
| `FWRest` | Framework TOTVS | Classe REST |
| `JsonObject` | Framework TOTVS | Classe JSON |
| `RPCSETENV` | Framework TOTVS | RPC |
| `NoAcento` | Framework TOTVS | Utilitário |

---

### `xGetXML64` — Static Function

#### Objetivo
Recupera o XML de uma NF-e a partir do TSS (TOTVS Smart Sync / SEFAZ) via Web Service `WSNFeSBRA` e retorna o conteúdo codificado em Base64. Trata NF-es canceladas retornando o XML de cancelamento.

#### Parâmetros
| Nome | Tipo | Descrição |
|------|------|-----------|
| `cDocumento` | Character | Número do documento (F2_DOC) |
| `cSerie` | Character | Série da NF (F2_SERIE) |

#### Retorno
| Tipo | Descrição |
|------|-----------|
| Character | XML da NF-e codificado em Base64. String vazia se não encontrado. |

#### Parâmetros MV_*
| Parâmetro | Descrição |
|-----------|-----------|
| `MV_SPEDURL` | URL base do servidor TSS (ex: `http://servidor-tss:1234`) |

#### Fluxo
1. Recupera URL do TSS via `GetNewPar("MV_SPEDURL")`
2. Obtém identificador da entidade via `RetIdEnti()`
3. Instancia `WSNFeSBRA` e configura `cID_ENT`, `cUSERTOKEN = "TOTVS"`
4. Chama `RetornaNotas()` com a chave `(cSerie + cDocumento)`
5. Se nota cancelada: usa XML de cancelamento
6. Se nota normal: monta `nfeProc` com XML + XMLPROT
7. Codifica em Base64 via `Encode64(..., .F., .F.)`

---

### `xGetPDF64` — Static Function

#### Objetivo
Gera o PDF da DANFE de uma NF-e em background e retorna o arquivo codificado em Base64. Após a leitura, exclui o arquivo temporário do servidor.

#### Parâmetros
| Nome | Tipo | Descrição |
|------|------|-----------|
| `cDocumento` | Character | Número do documento (F2_DOC) |
| `cSerie` | Character | Série da NF (F2_SERIE) |

#### Retorno
| Tipo | Descrição |
|------|-----------|
| Character | PDF da DANFE codificado em Base64. String vazia se falha. |

#### Fluxo
1. Chama `createDanfe(cEmpAnt, cFilAnt, {cSerie+cDocumento})`
2. Abre o arquivo PDF gerado via `FwFileReader`
3. Lê conteúdo completo e codifica em Base64 via `Encode64`
4. Exclui o arquivo temporário via `FErase`
5. Retorna o Base64 ou string vazia em caso de falha

---

### `createDanfe` — Static Function

#### Objetivo
Gera a DANFE em PDF em modo background (servidor) usando `FWMSPrinter`. Aguarda a criação do arquivo por até 5 segundos (10 tentativas de 500ms).

#### Parâmetros
| Nome | Tipo | Descrição |
|------|------|-----------|
| `cEmp` | Character | Código da empresa |
| `cFil` | Character | Código da filial |
| `aNfe` | Array | Array com a chave da NF (`{cSerie+cDocumento}`) |

#### Retorno
| Tipo | Descrição |
|------|-----------|
| Character | Caminho completo do PDF gerado, ou string vazia se falha |

#### Configurações de Impressão (Pergunte NFSIGW)
| Par | Valor | Descrição |
|-----|-------|-----------|
| MV_PAR01 / MV_PAR02 | cDoc | Nota inicial / final |
| MV_PAR03 | cSerie | Série |
| MV_PAR04 | 2 | NF de Saída |
| MV_PAR05 | 2 | Frente e Verso = Não |
| MV_PAR06 | 2 | DANFE simplificado = Não |
| MV_PAR07 | 01/01/2019 | Data De |
| MV_PAR08 | Date() | Data Até |

#### Pasta de saída
```
\danfetemp\{cEmp}{cFil}\{cNFE_ID}.pdf
```

#### Dependências
| Função | Descrição |
|--------|-----------|
| `u_DanfeProc` ou `DANFEProc` | Rotina de impressão da DANFE (deve estar compilada) |
| `FWMSPrinter` | Classe de impressão do framework |
| `Pergunte("NFSIGW")` | Parâmetros de configuração da DANFE |

> **Atenção:** Se a função `DANFEProc` não estiver compilada no ambiente, a rotina retorna vazia com mensagem no ConOut. É necessário baixar e compilar `DANFEII.PRW` e `DANFEIII.PRW` pelo portal do cliente TOTVS.

---

## Histórico de Alterações
| Data | Autor | Descrição |
|------|-------|-----------|
| 01/06/2025 | AOliveira | Criação da User Function xAPIBOL |
| 19/06/2025 | AOliveira | Criação das Static Functions xGetXML64 e xGetPDF64 |
| 2025 | Bruno Seiji (base) | createDanfe adaptada de rotina original de 30/05/2019 |
| 2025 | AOliveira | Adição de SELECT TOP 300 e filtro de 6 meses para boletos fechados |
