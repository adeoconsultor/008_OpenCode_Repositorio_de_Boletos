#Include "Totvs.ch"
#INCLUDE 'PROTHEUS.ch'
#INCLUDE "TBICONN.CH"
#INCLUDE "TOPCONN.CH"
#INCLUDE "FWPrintSetup.ch"
#INCLUDE "RPTDEF.CH"

/*/{Protheus.doc} nomeFunction
( API para sistema de Repositorio de Boleto )
@type user function
@author AOliveira
@since 01/06/2025
@version 0.001
@param param_name, param_type, param_descr
@return return_var, return_type, return_description
@example
(examples)
@see (links_or_references)
/*/
User Function xAPIBOL()

Local aArea         := FWGetArea()

Local cResultado    := ''
Local cErro         := ''
Local aHeader       := {}
Local cBody         := ''

Local oRestClient := FWRest():New('https://boletos.molin.com.br')
Local oJsonReq    := JsonObject():New()

Local lRetEnv   := .F.
Local _cEmp     := "01"
Local _cFil     := "01"
Local aTables   := {}

Local cAliasQry := "TRB"

Local cXMLDanfe  := ""
Local cPDFDanfe  := ""

Local cF2DOC     := ""
Local cF2SERIE   := ""

// Controle de e-mail: evita envio duplicado na mesma execucao
Local aSentEmail := {}

lRetEnv := RPCSETENV(_cEmp,_cFil,,,,GETENVSERVER(),aTables)

If lRetEnv

    cAliasQry := GetNextAlias()

    BeginSql Alias cAliasQry

        %NoParser%

        SELECT TOP 300 Z9_FILIAL,
            Z9_PREFIXO,
            Z9_NUM,
            Z9_PARCELA,
            Z9_TIPO,
            Z9_EMISSAO,
            Z9_VENCREA,
            REPLACE(Z9_VALOR,',','.') AS Z9_VALOR,
            Z9_CLIENTE,
            Z9_LOJA,
            Z9_NOMCLI,
            Z9_EMAIL,

            CONCAT(Z9_CLIENTE,Z9_LOJA) AS CODERP,

            E1_EMISSAO,
            E1_VENCTO,
            E1_VENCORI,
            E1_VENCREA,
            E1_NUMBCO,
            E1_NUMBOR,
            E1_BAIXA,
            REPLACE(E1_SALDO,',','.') AS E1_SALDO,
            E1_PEDIDO,
            E1_SERIE,
            E1_XNOSSN,
            E1_XCODBAR,	
            E1_XLINDIG,
            E1_CODBAR,
            E1_CODDIG,

            Z9_DTENV2,	
            Z9_HRENV2,	
            Z9_TOTENV,	
            Z9_REPBOL,
            Z9_DTRBOL,

            A1_NOME,
            A1_NREDUZ,
            A1_CGC,
            A1_END,
            A1_MUN,
            A1_EST,
            A1_XUSRRBO,
            A1_XEMAIBO,
            A1_XSENPWD,

            CASE
                    WHEN E1_VENCREA < FORMAT(GetDate(), 'yyyyMMdd')  AND E1_SALDO > 0 THEN 'V'
                    WHEN E1_BAIXA = '' AND E1_SALDO > 0 THEN 'A'
                    WHEN E1_BAIXA <> '' AND E1_SALDO = 0THEN 'F'
                    ELSE ''
            END  AS SITUA ,

            SZ9.R_E_C_N_O_ AS CHVERP,
            
            REPLACE(F2_VALFAT,',','.') AS VALORNF

        FROM SZ9010 SZ9

        INNER JOIN SE1010 SE1 ON E1_FILIAL = Z9_FILIAL
                            AND E1_PREFIXO = Z9_PREFIXO
                            AND E1_NUM = Z9_NUM
                            AND E1_PARCELA = Z9_PARCELA
                            AND E1_TIPO = Z9_TIPO
                            AND SE1.D_E_L_E_T_ = ''

        INNER JOIN SA1010 SA1 ON A1_FILIAL = ''
                            AND A1_COD = E1_CLIENTE
                            AND A1_LOJA = E1_LOJA
                            AND SA1.D_E_L_E_T_ = '' 

        LEFT JOIN SF2010 SF2 ON F2_FILIAL = E1_FILIAL
		                    AND F2_DOC = E1_NUM
							AND F2_SERIE = E1_PREFIXO
							AND SF2.D_E_L_E_T_ = ''

        WHERE Z9_FILIAL = '01'
        AND Z9_SITUA = 'B'
        AND Z9_SITWEB <> 'F'
        AND SZ9.D_E_L_E_T_ = ''
        AND (
            E1_SALDO > 0
            OR (E1_SALDO = 0 AND Z9_EMISSAO >= FORMAT(DATEADD(MONTH,-6,GetDate()),'yyyyMMdd'))
        )
        ORDER BY Z9_EMISSAO ASC

    EndSQL

    DbSelectArea(cAliasQry)
    (cAliasQry)->(DbGoTop())
    While !(cAliasQry)->(Eof())

        oRestClient := FWRest():New('https://boletos.molin.com.br')
        oJsonReq    := JsonObject():New()

        If (Alltrim(cF2DOC)+Alltrim(cF2SERIE) <> Alltrim((cAliasQry)->Z9_NUM)+Alltrim((cAliasQry)->Z9_PREFIXO))

            cF2DOC   := (cAliasQry)->Z9_NUM
            cF2SERIE := (cAliasQry)->Z9_PREFIXO

            cXMLDanfe := xGetXML64(cF2DOC, cF2SERIE)
            cPDFDanfe := xGetPDF64(cF2DOC, cF2SERIE)

        EndIf
    
        //Monta o cabe?alho da Requisi??o
        aHeader := {}
        aAdd(aHeader, 'User-Agent: Mozilla/4.0 (compatible; Protheus 12.1.x)')
        aAdd(aHeader, 'Content-Type: application/json; charset=utf-8')
        aAdd(aHeader, 'X-Api-Key: d4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea')

        //Define a PATH da URL
        oRestClient:setPath('/api_boleto_importar.php')

        //Preenche o Body da Requisi??o
        cBody := ''
        cBody += '{'
        cBody += '"boletos":['
        cBody += '{'
        cBody += '"Z9_FILIAL":"'+Alltrim(cValToChar((cAliasQry)->Z9_FILIAL))+'",'
        cBody += '"Z9_NUMERO":"'+Alltrim(cValToChar((cAliasQry)->Z9_NUM))+'", '
        cBody += '"Z9_EMISSAO":"'+Alltrim(cValToChar((cAliasQry)->Z9_EMISSAO))+'",'
        cBody += '"Z9_PREFIXO":"'+Alltrim(cValToChar((cAliasQry)->Z9_PREFIXO))+'",'
        cBody += '"Z9_PARCELA":"'+Alltrim(cValToChar((cAliasQry)->Z9_PARCELA))+'",'
        cBody += '"Z9_TIPO":"'+Alltrim(cValToChar((cAliasQry)->Z9_TIPO))+'",'
        cBody += '"Z9_VALOR":"'+Alltrim(cValToChar((cAliasQry)->Z9_VALOR))+'",'
        cBody += '"Z9_NOMCLI":"'+Alltrim(cValToChar((cAliasQry)->Z9_NOMCLI))+'",'
        cBody += '"Z9_EMAIL":"'+Alltrim(cValToChar((cAliasQry)->Z9_EMAIL))+'",'
        cBody += '"A1_CGC":"'+Alltrim(cValToChar((cAliasQry)->A1_CGC))+'",'
        cBody += '"A1_NREDUZ":"'+Alltrim(cValToChar((cAliasQry)->A1_NREDUZ))+'",'
        cBody += '"A1_END":"'+Alltrim(cValToChar((cAliasQry)->A1_END))+'",'
        cBody += '"A1_EST":"'+Alltrim(cValToChar((cAliasQry)->A1_EST))+'",'
        cBody += '"A1_MUN":"'+Alltrim(cValToChar((cAliasQry)->A1_MUN))+'",'
        cBody += '"E1_VENCREA":"'+Alltrim(cValToChar((cAliasQry)->E1_VENCREA))+'",'
        cBody += '"E1_XNOSSN":"'+Alltrim(cValToChar((cAliasQry)->E1_XNOSSN))+'",'
        cBody += '"E1_CODBAR":"'+Alltrim(cValToChar((cAliasQry)->E1_XCODBAR))+'",'
        cBody += '"E1_XLINDIG":"'+Alltrim(cValToChar((cAliasQry)->E1_XLINDIG))+'",'
        cBody += '"E1_BAIXA":"'+Alltrim(cValToChar((cAliasQry)->E1_BAIXA))+'",'
        cBody += '"SITUA":"'+Alltrim(cValToChar((cAliasQry)->SITUA))+'",'
        cBody += '"CODERP":"'+Alltrim(cValToChar((cAliasQry)->CODERP))+'",'
        cBody += '"CHVERP":"'+Alltrim(cValToChar((cAliasQry)->CHVERP))+'",'
        cBody += '"VALORNF":"'+Alltrim(cValToChar((cAliasQry)->VALORNF))+'",'
        cBody += '"XMLDanfe": "'+Alltrim(cValToChar(cXMLDanfe))+'", '
        //cBody += '"XMLDanfe":"  ",'
        cBody += '"PDFDanfe":"'+Alltrim(cValToChar(cPDFDanfe))+'"'
        cBody += '}'
        cBody += ']'
        cBody += '}'
        //cErro := oJsonReq:FromJson( EncodeUTF8(NoAcento(cBody)) )
        cErro := oJsonReq:FromJson( NoAcento(cBody) )

        //Se houve erro
        If ! Empty(cErro)
            ConOut("Conversao JSON","Falha ao converter texto para Objeto JSON: " + CRLF + cErro)
        
        //Senao, manipula o JSON
        Else
            oRestClient:SetPostParams(oJsonReq:toJson())

            //Executa a Requisicao
            If oRestClient:Post(aHeader)
                cResultado := oRestClient:GetResult()
                ConOut('Sucesso na integracao, resultado ?: ' + CRLF + cResultado)
                DbSelectArea("SZ9")
                SZ9->(DbGoto((cAliasQry)->CHVERP))
                RecLock("SZ9", .F.)
                SZ9->Z9_REPBOL  := "S"
                SZ9->Z9_DTRBOL  := dDataBase
                SZ9->Z9_SITWEB  := (cAliasQry)->SITUA
                SZ9->(MsUnlock())

                // Envia e-mail de acesso na primeira vez que o cliente
                // e exportado para o portal (A1_XSENPWD <> 'S').
                // Dedup por Z9_CLIENTE (sem loja): clientes com multiplas lojas
                // compartilham o mesmo CNPJ e portanto as mesmas credenciais —
                // um unico e-mail por empresa e suficiente.
                If AllTrim((cAliasQry)->A1_XSENPWD) <> "S"                          ;
                   .And. AllTrim((cAliasQry)->A1_XUSRRBO) == "1"                    ;
                   .And. !Empty(AllTrim((cAliasQry)->A1_XEMAIBO))                   ;
                   .And. AScan(aSentEmail, AllTrim((cAliasQry)->Z9_CLIENTE)) == 0

                    u_xEnvPWD( AllTrim((cAliasQry)->Z9_CLIENTE),  ;
                                    AllTrim((cAliasQry)->Z9_LOJA),     ;
                                    AllTrim((cAliasQry)->Z9_FILIAL) )

                    // Registra o codigo do cliente (sem loja) para nao
                    // reenviar para outras lojas do mesmo cliente nesta rodada
                    aAdd(aSentEmail, AllTrim((cAliasQry)->Z9_CLIENTE))
                EndIf
            Else
                cErro := oRestClient:GetLastError()
                ConOut('Houve um erro na integracao: ' + CRLF + cErro)
            EndIf
        EndIf


        cErro := "" //Limpa a variavel de erro
        cResultado := "" //Limpa a variavel de resultado
        oRestClient := Nil //Limpa o objeto RestClient
        oJsonReq := Nil //Limpa o objeto JsonRequest

        (cAliasQry)->(DbSkip())
        
    EndDo




    RpcClearEnv()

Endif


FWRestArea(aArea)


Return

/*
Local aArea         := FWGetArea()
Local cResultado    := ''
Local cErro         := ''
Local aHeader       := {}
Local oRestClient   := FWRest():New('https://boletos.molin.com.br/api_boleto_importar.php')
Local oJsonReq := JsonObject():New()
Local oJsonRet := JsonObject():New()
Local cBody         := ''


Local nTimeOut   := 30 //Segundos
Local cGETParms  := ""
Local cPOSTParms := ""
Local aHeaderStr := {}
Local cHeaderRet := ""

Local lRetEnv   := .F.
Local _cEmp     := "01"
Local _cFil     := "01"
Local aTables   := {}


lRetEnv := RPCSETENV(_cEmp,_cFil,,,,GETENVSERVER(),aTables)

If lRetEnv


    RpcClearEnv()

Endif


oJsonRet:= oJsonRet

//Monta o cabe?alho da Requisi??o
//aAdd(aHeader, 'User-Agent: Mozilla/4.0 (compatible; Protheus 12.1.x)')
aAdd(aHeader, 'Content-Type: application/json')
aAdd(aHeader, 'X-Api-Key: d4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea')



//Preenche o Body da Requisi??o
cBody += ' { '
cBody += '   "boletos": [ '
cBody += '     { '
cBody += '       "Z9_FILIAL": "01", '
cBody += '       "Z9_NUMERO": "1", '
cBody += '       "Z9_EMISSAO": "20241215", '
cBody += '       "Z9_PREFIXO": "NF", '
cBody += '       "Z9_PARCELA": "01", '
cBody += '       "Z9_TIPO": "BOL", '
cBody += '       "Z9_VALOR": "1500.00", '
cBody += '       "Z9_NOMCLI": "Cliente Exemplo 1", '
cBody += '       "Z9_EMAIL": "cliente1@example.com", '
cBody += '       "A1_CGC": "12345678901234", '
cBody += '       "A1_NREDUZ": "Cliente Ex 1", '
cBody += '       "A1_END": "Rua Exemplo, 123", '
cBody += '       "A1_EST": "SP", '
cBody += '       "A1_MUN": "S?o Paulo", '
cBody += '       "E1_VENCREA": "20250115", '
cBody += '       "E1_XNOSSN": "00123456789", '
cBody += '       "E1_CODBAR": "34191111234567890123456789012345678901234567", '
cBody += '       "E1_XLINDIG": "34191.11123 45678.901234 56789.012345 6 78901234567", '
cBody += '       "E1_BAIXA": "", '
cBody += '       "SITUA": "F", '
cBody += '       "CODERP": "CN01" '
cBody += '     } '
cBody += '   ] '
cBody += ' } '

cErro := oJsonReq:FromJson(cBody)

cErro := oJsonReq:FromJson( EncodeUTF8(NoAcento(cBody)) )

//Se houve erro
If ! Empty(cErro)
    ConOut("Convers?o JSON","Falha ao converter texto para Objeto JSON: " + CRLF + cErro)
 
//Sen?o, manipula o JSON
Else
    //Define a PATH da URL
    //oRestClient:setPath('/api_boleto_importar.php')
    oRestClient:setPath('')

    oRestClient:SetPostParams(oJsonReq:toJson())

    //Executa a Requisi??o
    If oRestClient:Post(aHeader)
        cResultado := oRestClient:GetResult()
        conout('Sucesso na integra??o, resultado ?: ' + CRLF + cResultado)
    Else
        cErro := oRestClient:GetLastError()
        conout('Houve um erro na integra??o: ' + CRLF + cErro)
    EndIf
EndIf

aAdd(aHeaderStr,"Content-Type: application/json" )
aAdd(aHeaderStr,"Content-type: application/x-www-form-urlencoded" )
aAdd(aHeaderStr, 'X-Api-Key: d4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea')

_cJson := oJsonReq:toJson()
cUrl := "https://boletos.molin.com.br/api_boleto_importar.php"
cPOSTParms := _cJson

sPostRet := HttpPost(cUrl,cGETParms,cPOSTParms,nTimeOut,aHeaderStr,@cHeaderRet)   
nCodRet := HttpGetStatus(cErro)


FWRestArea(aArea)
Return Nil
*/

/*/{Protheus.doc} xGetXML64
    ( Gera o XML de uma Nfe em 64 bits )
    @type  Static Function
    @author AOliveira
    @since 19/06/2025
    @version 0.001
/*/
Static Function xGetXML64(cDocumento, cSerie)

Local aArea        := GetArea()
Local cURLTss      := PadR(GetNewPar("MV_SPEDURL","http://"),250)  
Local oWebServ
Local cIdEnt       := RetIdEnti()
Local cTextoXML    := ""

Default cDocumento := ""
Default cSerie     := ""

//Se tiver documento
If !Empty(cDocumento)
    cDocumento := PadR(cDocumento, TamSX3('F2_DOC')[1])
    cSerie     := PadR(cSerie,     TamSX3('F2_SERIE')[1])
        
    //Instancia a conex?o com o WebService do TSS    
    oWebServ:= WSNFeSBRA():New()
    oWebServ:cUSERTOKEN        := "TOTVS"
    oWebServ:cID_ENT           := cIdEnt
    oWebServ:oWSNFEID          := NFESBRA_NFES2():New()
    oWebServ:oWSNFEID:oWSNotas := NFESBRA_ARRAYOFNFESID2():New()
    aAdd(oWebServ:oWSNFEID:oWSNotas:oWSNFESID2,NFESBRA_NFESID2():New())
    aTail(oWebServ:oWSNFEID:oWSNotas:oWSNFESID2):cID := (cSerie+cDocumento)
    oWebServ:nDIASPARAEXCLUSAO := 0
    oWebServ:_URL              := AllTrim(cURLTss)+"/NFeSBRA.apw"
        
    //Se tiver notas
    If oWebServ:RetornaNotas()
        
        //Se tiver dados
        If Len(oWebServ:oWsRetornaNotasResult:OWSNOTAS:oWSNFES3) > 0
            
            //Se tiver sido cancelada
            If oWebServ:oWsRetornaNotasResult:OWSNOTAS:oWSNFES3[1]:oWSNFECANCELADA != Nil
                cTextoXML := oWebServ:oWsRetornaNotasResult:OWSNOTAS:oWSNFES3[1]:oWSNFECANCELADA:cXML
                    
            //Sen?o, pega o xml normal (foi alterado abaixo conforme dica do Jorge Alberto)
            Else
                cTextoXML := '<?xml version="1.0" encoding="UTF-8"?>'
                cTextoXML += '<nfeProc xmlns="http://www.portalfiscal.inf.br/nfe" versao="4.00">'
                cTextoXML += oWebServ:oWsRetornaNotasResult:OWSNOTAS:oWSNFES3[1]:oWSNFE:cXML
                cTextoXML += oWebServ:oWsRetornaNotasResult:OWSNOTAS:oWSNFES3[1]:oWSNFE:cXMLPROT
                cTextoXML += '</nfeProc>'
            EndIf
                
            cTextoXML     := Encode64(cTextoXML, , .F., .F.)    
 
        //Caso n?o encontre as notas, mostra mensagem
        Else
            ConOut("zSpedXML > Verificar parametros, documento e serie nao encontrados ("+cDocumento+"/"+cSerie+")...")
        EndIf
        
    //Sen?o, houve erros na classe
    Else
        ConOut("zSpedXML > "+IIf(Empty(GetWscError(3)), GetWscError(1), GetWscError(3))+"...")
            
    EndIf
EndIf
RestArea(aArea)
Return cTextoXML


/*/{Protheus.doc} xGetPDF64
    ( Gera o PDF de uma Nfe em 64 bits )
    @type  Static Function
    @author AOliveira
    @since 19/06/2025
    @version 0.001
/*/
Static Function xGetPDF64(cDocumento, cSerie)

Local lRet := .T.

Local aArea        := GetArea()

Local cPDFDanfe   := ""
Local cFilePDF   := ""

Local cParFilial := ""
Local cParNotFis := ""
Local cParSerie  := ""

local cBarra        := if(isSrvUnix(),"/","\")
//local cPath         := cBarra + "danfetemp" + cBarra
local cPath         := cBarra + "spool" + cBarra
Local oFile         := Nil
Local cFileConteu   := ""
Local cFileEncode   := ""

Default cDocumento := ""
Default cSerie     := ""

cPath := cPath

//Se tiver documento
If !Empty(cDocumento)
    cDocumento := PadR(cDocumento, TamSX3('F2_DOC')[1])
    cSerie     := PadR(cSerie,     TamSX3('F2_SERIE')[1])

    cParFilial := "01"
    cParNotFis := cDocumento
    cParSerie  := cSerie
    


    cFilePDF := createDanfe(cEmpAnt, cFilAnt, {cParSerie+cParNotFis})

    //cPath := cPath+Alltrim(cEmpAnt)+Alltrim(cFilAnt)+cBarra

    //If ! ExistDir(cPath)
    //    MakeDir(cPath)
    //EndIf

    //cArqDanfe := "danfe_" +cParSerie+cParNotFis+".pdf"

    //FilePDF := u_zGerDanfe(cParNotFis, cParSerie, cPath, cArqDanfe)

    //Se o arquivo existir
    If File(cFilePDF)
        //Tenta abrir o arquivo
        oFile   := FwFileReader():New(cFilePDF)
        If oFile:Open()
            cFileConteu     := oFile:FullRead()
            cFileEncode     := Encode64(cFileConteu, , .F., .F.)
            
            cPDFDanfe := cFileEncode

            oFile:Close()

            //Tenta fazer a exclusao do arquivo
            If FErase(cFilePDF) == 0
                conout("Arquivo foi excluido com sucesso", "Teste FErase")
            Else
                conout("Houve uma falha na exclusao do arquivo, erro #" + cValToChar(FError()), "Teste FErase")
            EndIf

        Else
            conout("Falha ao processar o pdf da Danfe")
            lRet := .F.
        EndIf
        
    //Sen?o, houve erros na classe
    Else
        conout("Falha ao gerar o pdf da Danfe")
        lRet := .F.
    EndIf

    //return cPDFDanfe
    //
    ////Se n?o tiver os dados, retorna erro
    //If Empty(cParFilial) .Or. Empty(cParNotFis) .Or. Empty(cParSerie)
    //    SetSoapFault('Erro', 'Filtro incorreto!')
    //    lRet := .F.
    //Else
    //
    //    //Altera a filial e a empresa
    //    cEmpBkp := cEmpAnt
    //    cFilBkp := cFilAnt
    //    cNumEmpBkp := cNumEmp
    //    //cEmpAnt := SubStr(cParFilial, 1, 2)
    //    cFilAnt := cParFilial
    //    cNumEmp := Alltrim(cEmpAnt) + AllTrim(cFilAnt)
    //    OpenFile(cNumEmp)
    //
    //    //Define a pasta e o arquivo, caso a pasta n?o exista, cria
    //    cPasta := "\x_nfe\"
    //    cPasta := GetTempPath()  //utilizado somente para testes
    //    cArqDanfe := "danfe_" + dToS(Date()) + "_" + StrTran(Time(), ':', '')
    //    
    //    If ! ExistDir(cPasta)
    //        MakeDir(cPasta)
    //    EndIf
    //    
    //    //Chama a gera??o da danfe
    //    //u_zGerDanfe(cParNotFis, cParSerie, cPasta, cArqDanfe)
    //
    //    
    //    
    //    //Se o arquivo existir
    //    If File(cPasta + cArqDanfe + ".pdf")
    //        //Tenta abrir o arquivo
    //        oFile   := FwFileReader():New(cPasta + cArqDanfe + ".pdf")
    //        If oFile:Open()
    //            cFileConteu     := oFile:FullRead()
    //            cFileEncode     := Encode64(cFileConteu, , .F., .F.)
    //            
    //            cPDFDanfe := cFileEncode
    //
    //            oFile:Close()
    //
    //            //Tenta fazer a exclus?o do arquivo
    //            If FErase(cPasta + cArqDanfe + ".pdf") == 0
    //                conout("Arquivo foi exclu?do com sucesso", "Teste FErase")
    //            Else
    //                conout("Houve uma falha na exclus?o do arquivo, erro #" + cValToChar(FError()), "Teste FErase")
    //            EndIf
    //
    //        Else
    //            conout("Falha ao processar o pdf da Danfe")
    //            lRet := .F.
    //        EndIf
    //        
    //    //Sen?o, houve erros na classe
    //    Else
    //        conout("Falha ao gerar o pdf da Danfe")
    //        lRet := .F.
    //    EndIf
    //    
    //    //Volta a empresa e filial
    //    cFilAnt := cFilBkp
    //    cNumEmp := cNumEmpBkp
    //    cEmpAnt := cEmpBkp
    //    OpenFile(cNumEmp)
    //    
    //EndIf

EndIf
RestArea(aArea)

Return cPDFDanfe


/*/{Protheus.doc} createDanfe
    Fun??o respons?vel por gerar a danfe em background
    @type  Function
    @author Bruno Seiji
    @since 30/05/2019
    @version 12.1.17
    @param aNfe         Array com as informa??es da Nfe para gerar a DANFE
    @param cEntidade    Entidade a ser processada
    @return 
/*/
static function createDanfe(cEmp, cFil, aNfe)

Local cRet          := ""
local oDanfe        := nil
local oSetup        := nil    
//local cAlias        := getNextAlias()
local cBarra        := if(isSrvUnix(),"/","\")
local cPath         := cBarra + "danfetemp" + cBarra
local cDoc          := ""
local cSerie        := ""
local lFile         := .F.
local lIsLoja       := .F. 
local cProg		    := iif(existBlock("DANFEProc"),"U_DANFEProc",iif(isRdmPad("DANFEProc"),"DANFEProc", ""))
Local lDanfe        := !empty(cProg)
local nTimes        := 0
local aPerg         := {}
local lExistNfe     := .F.

Local dDataDe   := sToD("20190101")
Local dDataAt   := Date()
Local cNFE_ID   := ""

Private cIdent := RetIdEnti()

Default aNfe        := {}


cPath := cPath+Alltrim(cEmp)+Alltrim(cFil)+cBarra

If ! ExistDir(cPath)
    MakeDir(cPath)
EndIf

if ValType(aNfe) == "A"
    cNFE_ID := aNfe[1]
else    
    return cRet
endif  

cDoc := subStr(cNFE_ID,4,len(cNFE_ID))
cSerie := subStr(cNFE_ID,1,3)

//oDANFE := FWMSPrinter():New(alltrim(cNFE_ID), IMP_PDF, .F. /*lAdjustToLegacy*/,cPath/*cPathInServer*/,.T.,/*lTReport*/,/*oPrintSetup*/,/*cPrinter*/,/*lServer*/,/*lPDFAsPNG*/,/*lRaw*/,.F.,/*nQtdCopy*/)

//oDANFE := FWMSPrinter():New(alltrim(cNFE_ID), IMP_PDF, .F. ,cPath,.T.,,,,,,,.F.,)
oDanfe := FWMSPrinter():New(alltrim(cNFE_ID), IMP_PDF, .F., , .T.)

oDanfe:SetResolution(78)
oDanfe:SetPortrait()
oDanfe:SetPaperSize(DMPAPER_A4)
oDanfe:SetMargin(60,60,60,60)

oDanfe:lServer := .T.
oDanfe:nDevice := IMP_PDF
oDanfe:cPathPDF := cPath
oDANFE:SetCopies( 1 )
            
//alimenta parametros da tela de configuracao da impressao da DANFE
aPerg := {}
Pergunte("NFSIGW", .F.,,,,, @aPerg)
MV_PAR01 := cDoc
MV_PAR02 := cDoc
MV_PAR03 := cSerie
MV_PAR04 := 2 //[Operacao] NF de Entrada / Saida
MV_PAR05 := 2 //[Frente e Verso] Nao
MV_PAR06 := 2 //[DANFE simplificado] Nao
MV_PAR07 := dDataDe                    //Data De
MV_PAR08 := dDataAt                    //Data At?

__SaveParam("NFSIGW", aPerg)

oDanfe:lInJob := .T.

        //Vari?veis obrigat?rias da DANFE (pode colocar outras abaixo)
        PixelX    := oDanfe:nLogPixelX()
        PixelY    := oDanfe:nLogPixelY()
        nConsNeg  := 0.4
        nConsTex  := 0.5
        oRetNF    := Nil
        nColAux   := 0

If !lDanfe
    ConOut( "Fonte de impressao de DANFE nao compilado! Acesse o portal do cliente, baixe os fontes DANFEII.PRW, DANFEIII.PRW e compile em seu ambiente" )
    return cRet
Else
    //&cProg.(@oDanfe, nil, cIdent, nil, nil, @lExistNfe, lIsLoja)
    u_DanfeProc(@oDanfe, nil, cIdent, nil, nil, @lExistNfe, lIsLoja)
    if !oDanfe:Preview()
        ConOut( "Nao foi possivel gerar a DANFE para Empresa: "+ cEmp + cFil + " nota: " + alltrim(cNFE_ID) )
        return cRet
    EndIf
    if !lExistNfe
        ConOut( "Nao foi gerado a DANFE para Empresa: "+ cEmp + cFil + " nota: " + alltrim(cNFE_ID) )
        return cRet
    endif
EndIf

while( !lFile .and. nTimes < 10)
    nTimes++
    sleep(500)
    lFile := file(cPath+alltrim(cNFE_ID)+".pdf")
end

if lFile
    cRet := cPath+alltrim(cNFE_ID)+".pdf"
endif


fwFreeObj(oSetup)
fwFreeObj(oDanfe)
oSetup := nil
oDanfe := nil
         

return cRet
