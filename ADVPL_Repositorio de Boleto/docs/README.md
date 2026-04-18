# Documentação — ADVPL Repositório de Boletos

Documentação técnica das rotinas ADVPL do projeto de integração com o portal web de Repositório de Boletos da Molin.

## Rotinas

| Arquivo | Tipo | Descrição |
|---------|------|-----------|
| [xAPIBOL.md](xAPIBOL.md) | User Function + Static Functions | Exporta boletos do Protheus para o portal web via REST API |
| [xEnvPWD.md](xEnvPWD.md) | User Function + Static Functions | Envia e-mail de boas-vindas com credenciais de acesso ao portal |
| [zGerDanfe.md](zGerDanfe.md) | User Function | Gera DANFE em PDF em pasta especificada |
| [zWsInvoice.md](zWsInvoice.md) | WsService SOAP | WebService para consulta de XML e DANFE da NF-e |
| [zSpedXML.md](zSpedXML.md) | User Function | Recupera XML da NF-e via TSS e salva em arquivo |

## Dependências entre Rotinas

```
xAPIBOL.prw
  ├─ xGetXML64()      → TSS (WSNFeSBRA)  [reimplementa lógica do zSpedXML]
  ├─ xGetPDF64()
  │    └─ createDanfe()
  │         └─ u_DanfeProc()  [DANFEII.PRW / DANFEIII.PRW]
  └─ u_xEnvPWD() → [xEnvPWD.prw]  (primeiro boleto do cliente)

xEnvPWD.prw
  ├─ _sendEmailAcesso() → TMailMessage()  (usa MV_RELSERV / MV_SMTP01)
  └─ _logEmailEnvio()   → ZA0 (tabela de log customizada)

zWsInvoice.prw
  ├─ GetXML()         → TSS (WSNFeSBRA)
  └─ GetDanfe()
       └─ u_zGerDanfe()  [zGerDanfe.prw]
            └─ u_DanfeProc()  [DANFEII.PRW / DANFEIII.PRW]
            └─ u_zSpedXML()  [zSpedXML.prw — comentado]

zSpedXML.prw
  └─ TSS (WSNFeSBRA)
```

## Parâmetros MV_* Utilizados

| Parâmetro | Rotinas | Descrição |
|-----------|---------|-----------|
| `MV_SPEDURL` | xAPIBOL, zWsInvoice, zSpedXML | URL do servidor TSS |

## Configurações Necessárias no Ambiente

1. **TSS configurado** — URL em `MV_SPEDURL` (ex: `http://tss:1234`)
2. **DANFEII.PRW e DANFEIII.PRW compilados** — necessário para geração da DANFE
3. **Empresa 01 / Filial 01** — xAPIBOL usa RPC com empresa e filial fixas
4. **Conectividade com `boletos.molin.com.br`** — servidor Protheus precisa acessar a URL do portal web
