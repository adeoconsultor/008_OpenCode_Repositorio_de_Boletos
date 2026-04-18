# zWsInvoice.prw

## Objetivo

WebService SOAP que expõe dois métodos para consulta de documentos fiscais: `GetXML` (retorna o XML da NF-e) e `GetDanfe` (retorna o PDF da DANFE em Base64). Ambos os métodos recebem um JSON com os dados da NF e um token de autenticação.

## Tipo
WsService (SOAP Web Service)

## Módulo
FAT (Faturamento) / Integração

---

## Acesso ao WSDL

```
http://{servidor-protheus}:{porta}/zWsInvoice.apw?WSDL
```

---

## Autenticação

Token estático definido como variável `Static` no arquivo:

```
r26KnRrANxDz44kCQEXhKUlefF9kpBpaH1RqFNgmgDIwCdknykl683136313d76f
```

> **Observação:** O token está hardcoded na rotina. Para ambientes produtivos, recomenda-se migrar para um parâmetro `MV_X_TOKEN` (código comentado já disponível no fonte).

---

## Estrutura do WsService

```advpl
WsService zWsInvoice
    WsData cXMLRece    as String   // Entrada GetXML
    WsData cXMLSend    as String   // Saída GetXML
    WsData cDanfeRece  as String   // Entrada GetDanfe
    WsData cDanfeSend  as String   // Saída GetDanfe

    WsMethod GetXML    // Retorna XML da NF
    WsMethod GetDanfe  // Retorna PDF da DANFE em Base64
EndWsService
```

---

## Métodos

### `GetXML` — WsMethod

#### Objetivo
Recebe um JSON com filial, número e série da NF, valida o token de autenticação e retorna o XML completo da NF-e obtido via TSS (WSNFeSBRA), com as aspas substituídas por apóstrofos.

#### Recebe / Envia
| Atributo WsData | Direção | Descrição |
|-----------------|---------|-----------|
| `cXMLRece` | Entrada | JSON com Token e Dados da NF |
| `cXMLSend` | Saída | JSON com o XML da nota |

#### Formato do JSON de entrada
```json
{
  "Dados": {
    "Filial": "01",
    "NotaFiscal": "000001",
    "Serie": "NF"
  },
  "Token": "r26KnRrANxDz44kCQEXhKUlefF9kpBpaH1RqFNgmgDIwCdknykl683136313d76f"
}
```

#### Formato do JSON de saída (sucesso)
```json
{
  "Dados": {
    "XML": "<?xml version='1.0' encoding='UTF-8'?>..."
  }
}
```

#### Parâmetros MV_*
| Parâmetro | Descrição |
|-----------|-----------|
| `MV_SPEDURL` | URL base do servidor TSS |

#### Fluxo de Execução
1. Desserializa o JSON de entrada via `oJson:FromJson(::cXMLRece)`
2. Extrai `Token` e valida contra `_cToken`
3. Se token inválido → `SetSoapFault('Erro', 'Token invalido!')`, retorna `.F.`
4. Extrai `Filial`, `NotaFiscal`, `Serie` do objeto `Dados`
5. Valida se todos os campos estão preenchidos
6. Muda contexto para a filial informada (`OpenFile`)
7. Configura TSS via `GetNewPar("MV_SPEDURL")` e `RetIdEnti()`
8. Instancia `WSNFeSBRA` e chama `RetornaNotas()`
9. Se cancelada: usa XML de cancelamento; caso contrário, usa XML + XMLPROT
10. Substitui `"` por `'` no XML para compatibilidade JSON
11. Serializa resposta em `::cXMLSend`
12. Restaura contexto da empresa/filial (`OpenFile`)

---

### `GetDanfe` — WsMethod

#### Objetivo
Recebe um JSON com filial, número e série da NF, valida o token e retorna o PDF da DANFE codificado em Base64. O PDF é gerado temporariamente em `\x_nfe\` e excluído após a leitura.

#### Recebe / Envia
| Atributo WsData | Direção | Descrição |
|-----------------|---------|-----------|
| `cDanfeRece` | Entrada | JSON com Token e Dados da NF |
| `cDanfeSend` | Saída | JSON com o PDF em Base64 |

#### Formato do JSON de entrada
```json
{
  "Dados": {
    "Filial": "01",
    "NotaFiscal": "000001",
    "Serie": "NF"
  },
  "Token": "r26KnRrANxDz44kCQEXhKUlefF9kpBpaH1RqFNgmgDIwCdknykl683136313d76f"
}
```

#### Formato do JSON de saída (sucesso)
```json
{
  "Dados": {
    "Danfe": "<base64 do PDF>"
  }
}
```

#### Pasta temporária
```
\x_nfe\danfe_{data}_{hora}.pdf
```

#### Fluxo de Execução
1. Desserializa o JSON de entrada
2. Valida token de autenticação
3. Muda contexto para a filial informada
4. Define pasta `\x_nfe\` e nome do arquivo `danfe_{data}_{hora}`
5. Cria pasta se não existir (`MakeDir`)
6. Chama `u_zGerDanfe(cParNotFis, cParSerie, cPasta, cArqDanfe)` para gerar o PDF
7. Abre o arquivo com `FwFileReader`, lê conteúdo completo
8. Codifica em Base64 via `Encode64(..., .F., .F.)`
9. Serializa resposta em `::cDanfeSend`
10. Restaura contexto da empresa/filial

#### Dependências
| Função/Fonte | Obrigatório | Descrição |
|--------------|-------------|-----------|
| `u_zGerDanfe` (zGerDanfe.prw) | **Sim** | Geração do PDF da DANFE |
| `WSNFeSBRA` | Sim | WebService TSS para obtenção do XML |
| `FwFileReader` | Sim | Leitura do arquivo PDF |
| `Encode64` | Sim | Codificação Base64 |
| `JsonObject` | Sim | Manipulação de JSON |

---

## Funções Auxiliares

### `ValAtrib` — Static Function

```advpl
Static Function ValAtrib(xAtributo)
Return ( Type(xAtributo) )
```

Utilidade interna para verificar se um atributo de objeto JSON existe (retorna `"U"` se undefined). Usada para evitar erros ao acessar propriedades opcionais do JSON.

---

## Erros / SoapFaults

| Situação | Mensagem |
|----------|----------|
| JSON inválido | `JSON nao deserializado!` |
| Token incorreto | `Token invalido!` |
| Filial/NF/Série ausentes | `Filtro incorreto!` |
| NF não encontrada no TSS | `zSpedXML > Verificar parametros...` |
| Erro no TSS | `zSpedXML > {mensagem GetWscError}` |
| Falha ao gerar PDF | `Falha ao gerar o pdf da Danfe` |
| Falha ao processar PDF | `Falha ao processar o pdf da Danfe` |

---

## Histórico de Alterações
| Data | Autor | Descrição |
|------|-------|-----------|
| — | AOliveira | Criação do WebService zWsInvoice |
| — | AOliveira | Adição dos métodos GetXML e GetDanfe |
