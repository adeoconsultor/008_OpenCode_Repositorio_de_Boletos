# zSpedXML.prw

## Objetivo

Recupera o XML de uma NF-e (normal ou cancelada) a partir do servidor TSS (TOTVS Smart Sync / SEFAZ) via Web Service `WSNFeSBRA` e salva o conteúdo em um arquivo `.xml` no caminho especificado. Opcionalmente exibe o XML em tela para fins de debug.

## Tipo
User Function

## Módulo
FIS (Fiscal) / SPED

---

## Funções

### `zSpedXML` — User Function

#### Assinatura
```advpl
User Function zSpedXML(cDocumento, cSerie, cArqXML, lMostra)
```

#### Parâmetros
| Nome | Tipo | Obrigatório | Default | Descrição |
|------|------|-------------|---------|-----------|
| `cDocumento` | Character | Sim | `""` | Número do documento / NF-e (F2_DOC) |
| `cSerie` | Character | Não | `""` | Série da nota fiscal (F2_SERIE) |
| `cArqXML` | Character | Não | `GetTempPath()+"arquivo_{cSerie}{cDocumento}.xml"` | Caminho completo do arquivo XML a ser gerado |
| `lMostra` | Logical | Não | `.F.` | Se `.T.`, exibe o XML ou mensagem de erro em tela via `Aviso()` |

#### Retorno
Nenhum (procedimento sem retorno explícito).

#### Exemplos de Uso
```advpl
// Não exibe mensagem
u_zSpedXML("000000001", "1", "C:\TOTVS\arquivo1.xml", .F.)

// Exibe mensagem com o XML na tela (útil para debug)
u_zSpedXML("000000001", "1", "C:\TOTVS\arquivo2.xml", .T.)
```

#### Parâmetros MV_*
| Parâmetro | Descrição |
|-----------|-----------|
| `MV_SPEDURL` | URL base do servidor TSS (ex: `http://tss-server:1234`) |

#### Tabelas Acessadas
Nenhuma tabela Protheus acessada diretamente. O acesso ocorre via Web Service TSS com a chave `(cSerie + cDocumento)` correspondente aos campos `F2_SERIE` e `F2_DOC` da tabela SF2.

#### Fluxo de Execução
1. Salva área de trabalho (`GetArea`)
2. Verifica se `cDocumento` não está vazio
3. Ajusta `cDocumento` e `cSerie` para o tamanho padrão dos campos SF2 via `TamSX3`
4. Instancia `WSNFeSBRA` e configura:
   - `cUSERTOKEN = "TOTVS"`
   - `cID_ENT` = `RetIdEnti()`
   - Chave da nota = `(cSerie + cDocumento)`
   - `_URL` = `AllTrim(cURLTss) + "/NFeSBRA.apw"`
5. Chama `RetornaNotas()`:
   - **Se nota cancelada:** usa `oWSNFECANCELADA:cXML`
   - **Se nota normal:** monta envelope `nfeProc` com `oWSNFE:cXML` + `oWSNFE:cXMLPROT`
6. Grava o XML no arquivo via `FWFileWriter` com encoding UTF-8
7. Se `lMostra = .T.`: exibe o XML via `Aviso()`
8. Se nota não encontrada: registra no `ConOut` e opcionalmente via `Aviso()`
9. Se erro no TSS: registra `GetWscError(3)` ou `GetWscError(1)` no `ConOut`
10. Restaura área de trabalho (`RestArea`)

#### Formato do XML gerado (NF-e normal)
```xml
<?xml version="1.0" encoding="UTF-8"?>
<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00">
  <!-- conteúdo oWSNFE:cXML -->
  <!-- conteúdo oWSNFE:cXMLPROT (protocolo de autorização) -->
</nfeProc>
```

#### Dependências
| Função/Classe | Obrigatório | Descrição |
|---------------|-------------|-----------|
| `WSNFeSBRA` | Sim | Classe TSS para acesso ao XML da NF-e na SEFAZ |
| `NFESBRA_NFES2` | Sim | Estrutura de dados do WSNFeSBRA |
| `NFESBRA_ARRAYOFNFESID2` | Sim | Array de IDs para consulta |
| `NFESBRA_NFESID2` | Sim | ID individual da NF-e |
| `FWFileWriter` | Sim | Classe de escrita de arquivo |
| `RetIdEnti` | Sim | Retorna ID da entidade fiscal configurada |
| `GetNewPar` | Sim | Leitura do parâmetro `MV_SPEDURL` |
| `TamSX3` | Sim | Tamanho do campo no dicionário SX3 |

#### Observações
- O arquivo XML é gerado com encoding UTF-8 explícito (`SetEncodeUTF8(.T.)`)
- A chave usada no TSS é `cSerie + cDocumento` (sem separador, ambos padronizados com `PadR`)
- Para NF-es canceladas, apenas o XML de cancelamento é retornado (sem envelope `nfeProc`)
- Esta função é referenciada em `zGerDanfe.prw` (chamada comentada) e em `xAPIBOL.prw` (via `xGetXML64`, que reimplementa a mesma lógica internamente)

---

## Histórico de Alterações
| Data | Autor | Descrição |
|------|-------|-----------|
| 25/07/2017 | AOliveira | Criação da rotina |
| 1.0 | AOliveira | Versão inicial — geração de XML normal e cancelado via TSS |
