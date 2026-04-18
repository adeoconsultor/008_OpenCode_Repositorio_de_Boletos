# zGerDanfe.prw

## Objetivo

Gera a DANFE (Documento Auxiliar da NF-e) em formato PDF e, opcionalmente, o XML da nota fiscal em uma pasta especificada. Utiliza o `FWMSPrinter` com a rotina `u_DanfeProc` para renderização do PDF no servidor Protheus.

## Tipo
User Function

## Módulo
FAT (Faturamento) / FIS (Fiscal)

---

## Funções

### `zGerDanfe` — User Function

#### Assinatura
```advpl
User Function zGerDanfe(cNota, cSerie, cPasta, cArquiDef)
```

#### Parâmetros
| Nome | Tipo | Obrigatório | Default | Descrição |
|------|------|-------------|---------|-----------|
| `cNota` | Character | Sim | `""` | Número do documento / NF (F2_DOC) |
| `cSerie` | Character | Não | `""` | Série da nota fiscal (F2_SERIE) |
| `cPasta` | Character | Não | `GetTempPath()` | Pasta de destino do PDF (e XML, se gerado) |
| `cArquiDef` | Character | Não | `""` | Nome do arquivo de saída (sem extensão). Se vazio, usa `{cNota}_{data}_{hora}` |

#### Retorno
| Tipo | Descrição |
|------|-----------|
| Character | Nome do arquivo gerado (sem extensão e sem caminho) |

#### Exemplo de Uso
```advpl
// Uso básico — pasta temporária, nome automático
u_zGerDanfe("000123", "1", "C:\TOTVS\NF")

// Com nome de arquivo definido
u_zGerDanfe("000123", "1", "C:\TOTVS\NF", "danfe_000123_NF")
```

#### Tabelas Acessadas
Nenhuma tabela acessada diretamente. O acesso às tabelas NF-e ocorre internamente via `u_DanfeProc` e `Pergunte("NFSIGW")`.

#### Parâmetros MV_* / Configurações
Nenhum `MV_*` acessado diretamente. Os parâmetros são configurados via `Pergunte("NFSIGW")`:

| Par | Valor atribuído | Descrição |
|-----|-----------------|-----------|
| MV_PAR01 | PadR(cNota, TamSX3) | Nota inicial |
| MV_PAR02 | PadR(cNota, TamSX3) | Nota final |
| MV_PAR03 | PadR(cSerie, TamSX3) | Série da nota |
| MV_PAR04 | 2 | NF de Saída |
| MV_PAR05 | 1 | Frente e Verso = Sim |
| MV_PAR06 | 2 | DANFE simplificado = Não |
| MV_PAR07 | 01/01/2019 | Data De (fixo) |
| MV_PAR08 | Date() | Data Até (dinâmico) |

#### Configurações do FWMSPrinter
| Propriedade | Valor | Descrição |
|-------------|-------|-----------|
| Resolução | 78 DPI | Qualidade de impressão |
| Orientação | Retrato | `SetPortrait()` |
| Papel | A4 | `DMPAPER_A4` |
| Margem | 60,60,60,60 | Margens uniformes |
| nDevice | 6 (IMP_PDF) | Saída em PDF |
| lServer | .T. | Geração no servidor |
| lViewPDF | .F. | Não exibe preview |

#### Variáveis Private necessárias
Estas variáveis são exigidas internamente pela rotina `u_DanfeProc`:

| Variável | Tipo | Descrição |
|----------|------|-----------|
| `PixelX` | Numeric | Pixels por polegada (eixo X) |
| `PixelY` | Numeric | Pixels por polegada (eixo Y) |
| `nConsNeg` | Numeric | Constante negativa (0.4) |
| `nConsTex` | Numeric | Constante de texto (0.5) |
| `oRetNF` | Object | Retorno NF (Nil) |
| `nColAux` | Numeric | Coluna auxiliar (0) |

#### Fluxo de Execução
1. Salva área de trabalho (`GetArea`)
2. Valida se `cNota` não está vazia
3. Obtém `cIdent` da entidade via `RetIdEnti()`
4. Garante que `cPasta` termina com barra (`/` ou `\` conforme SO)
5. Define nome do arquivo: `{cNota}_{data}_{hora}` ou `cArquiDef` se fornecido
6. Configura parâmetros da DANFE via `Pergunte("NFSIGW")`
7. Instancia `FWMSPrinter` com o nome do arquivo e modo PDF
8. Inicializa variáveis Private obrigatórias
9. Chama `u_DanfeProc(@oDanfe, @lEnd, cIdent, , , .F.)`
10. Executa `oDanfe:Print()` para gerar o arquivo
11. Restaura área de trabalho (`RestArea`)
12. Retorna o nome do arquivo

#### Dependências
| Função/Fonte | Obrigatório | Descrição |
|--------------|-------------|-----------|
| `u_DanfeProc` (DANFEII.PRW / DANFEIII.PRW) | **Sim** | Rotina de impressão DANFE — deve ser compilada |
| `zSpedXML.prw` | Opcional (comentado) | Geração do XML — linha está comentada no código |
| `FWMSPrinter` | Sim | Classe de impressão do framework TOTVS |
| `RetIdEnti` | Sim | Retorna ID da entidade fiscal |

> **Pré-requisitos:** Para o correto funcionamento é necessário ter compilado `DANFEII.PRW` e `DANFEIII.PRW` (disponíveis no portal do cliente TOTVS). A geração do XML (`u_zSpedXML`) está comentada e requer `zSpedXML.prw` compilado.

---

## Histórico de Alterações
| Data | Autor | Descrição |
|------|-------|-----------|
| 10/02/2019 | Atilio | Criação da rotina |
| 1.0 | Atilio | Versão inicial com geração de PDF e XML |
