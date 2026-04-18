#Include "Totvs.ch"
#Include "PROTHEUS.ch"
#Include "TBICONN.CH"
#Include "TOPCONN.CH"

/*/{Protheus.doc} xEnvPWD
    Envia e-mail de boas-vindas com credenciais de acesso ao portal de
    boletos (https://boletos.molin.com.br) para clientes cadastrados.

    Quando chamada sem parametros, varre todos os clientes com A1_XSENPWD
    diferente de 'S' que possuam e-mail e usuario do portal preenchidos.

    Quando chamada com parametros (ex: a partir de xAPIBOL ou reenvio
    manual), processa apenas o cliente informado.

    O resultado de cada tentativa e gravado na tabela de log ZA0.

    @type  User Function
    @author AOliveira
    @since 2025
    @version 1.0
    @param cCodCli,  Character, Codigo do cliente SA1 (opcional)
    @param cLoja,    Character, Loja do cliente SA1 (opcional)
    @param _cFil,  Character, Filial do cliente SA1 (opcional, default '01')
    @return lOk, Logical, .T. se ao menos um e-mail foi enviado com sucesso
    @example
    // Modo automatico - processa todos pendentes
    u_xEnvPWD()

    // Modo especifico - reenvio manual para um cliente
    u_xEnvPWD("000001", "01", "01")
/*/
User Function xEnvPWD(cCodCli, cLoja, _cFil)

Local aArea        := FWGetArea()
Local cAliasQry    := GetNextAlias()
Local lOk          := .F.
Local aSentClients := {}   // Dedup: evita multiplos envios para clientes com mais de uma loja

Default cCodCli := ""
Default cLoja   := ""
Default _cFil := "01"

If Empty(AllTrim(cCodCli))

    //--------------------------------------------------------------------
    // Modo automatico: varre SA1 buscando clientes pendentes de envio
    //--------------------------------------------------------------------
    BeginSql Alias cAliasQry
        %NoParser%
        SELECT A1_FILIAL,
               A1_COD,
               A1_LOJA,
               A1_NOME,
               A1_CGC,
               A1_XEMAIBO,
               A1_XUSRRBO,
               A1_XSENPWD
        FROM SA1010
        WHERE A1_FILIAL = '01'
        AND (A1_XSENPWD = 'N' OR A1_XSENPWD = 'E' OR A1_XSENPWD = ' ' OR A1_XSENPWD = '')
        AND A1_XUSRRBO = '1'
        AND A1_XEMAIBO <> ''
        AND A1_XEMAIBO <> ' '
        AND SA1010.D_E_L_E_T_ = ''
        ORDER BY A1_COD
    EndSQL

    DbSelectArea(cAliasQry)
    (cAliasQry)->(DbGoTop())

    While !(cAliasQry)->(Eof())

        // Ignora lojas adicionais do mesmo cliente: CNPJ e credenciais
        // sao identicos em todas as lojas — um unico e-mail e suficiente
        If AScan(aSentClients, AllTrim((cAliasQry)->A1_COD)) == 0

            If _sendEmailAcesso( AllTrim((cAliasQry)->A1_COD),   ;
                                 AllTrim((cAliasQry)->A1_LOJA),  ;
                                 AllTrim((cAliasQry)->A1_FILIAL), ;
                                 AllTrim((cAliasQry)->A1_NOME),  ;
                                 AllTrim((cAliasQry)->A1_CGC),   ;
                                 AllTrim((cAliasQry)->A1_XEMAIBO) )
                lOk := .T.
            EndIf

            aAdd(aSentClients, AllTrim((cAliasQry)->A1_COD))
        EndIf

        (cAliasQry)->(DbSkip())
    EndDo

    (cAliasQry)->(DbCloseArea())

Else

    //--------------------------------------------------------------------
    // Modo especifico: envia para o cliente informado nos parametros
    //--------------------------------------------------------------------
    DbSelectArea("SA1")
    SA1->(DbSetOrder(1))

    If SA1->(DbSeek(FWxFilial("SA1") + PadR(cCodCli, TamSX3("A1_COD")[1]) + PadR(cLoja, TamSX3("A1_LOJA")[1])))

        If Empty(AllTrim(SA1->A1_CGC)) .Or. Empty(AllTrim(SA1->A1_XEMAIBO))
            ConOut("[xEnvPWD] Cliente " + cCodCli + "/" + cLoja + " sem CNPJ ou e-mail configurado.")
        Else
            lOk := _sendEmailAcesso( AllTrim(SA1->A1_COD),    ;
                                     AllTrim(SA1->A1_LOJA),   ;
                                     AllTrim(SA1->A1_FILIAL), ;
                                     AllTrim(SA1->A1_NOME),   ;
                                     AllTrim(SA1->A1_CGC),    ;
                                     AllTrim(SA1->A1_XEMAIBO) )
        EndIf

    Else
        ConOut("[xEnvPWD] Cliente nao localizado em SA1: " + cCodCli + "/" + cLoja)
    EndIf

EndIf

FWRestArea(aArea)
Return lOk


/*/{Protheus.doc} _sendEmailAcesso
    Monta e envia o e-mail de boas-vindas para o cliente informado.
    Atualiza o campo A1_XSENPWD em SA1 e registra o resultado em ZA0.

    Login  = 8 primeiros digitos do CNPJ (CNPJ base, sem formatacao)
    Senha  = 5 primeiros digitos do CNPJ

    @type  Static Function
    @author AOliveira
    @since 2025
    @version 1.0
    @param cCodCli,  Character, Codigo do cliente (A1_COD)
    @param cLoja,    Character, Loja (A1_LOJA)
    @param _cFil,  Character, Filial (A1_FILIAL)
    @param cNome,    Character, Nome do cliente (A1_NOME)
    @param cCNPJ,    Character, CNPJ sem formatacao (A1_CGC)
    @param cEmail,   Character, E-mail de destino (A1_XEMAIBO)
    @return lOk, Logical, .T. se agendamento de e-mail foi aceito
/*/
Static Function _sendEmailAcesso(cCodCli, cLoja, _cFil, cNome, cCNPJ, cEmail)

Local lOk        := .F.
Local cLogin     := ""
Local cSenha     := ""
Local cAssunto   := ""
Local cCorpoHTML := ""
Local cCorpoTXT  := ""
Local cErro      := ""
Local cNomeLimp  := ""
Local cTpEnvio   := ""
Local cModoTst   := ""   // ES_XTSTENV: "S"=homologacao, "N"=producao
Local cEmailTst  := ""   // ES_XTSTEMA: lista de e-mails de teste (sep. por ;)
Local cEmailOri  := ""   // Destinatario original (salvo antes do redirecionamento

// Define tipo: primeiro envio ou reenvio
DbSelectArea("SA1")
SA1->(DbSetOrder(1))
If SA1->(DbSeek(FWxFilial("SA1") + PadR(cCodCli, TamSX3("A1_COD")[1]) + PadR(cLoja, TamSX3("A1_LOJA")[1])))
    cTpEnvio := IIf(Empty(SA1->A1_XDTPWD), "P", "R")
Else
    cTpEnvio := "P"
EndIf

// Deriva credenciais a partir do CNPJ (apenas digitos numericos)
cCNPJ  := StrTran(StrTran(StrTran(AllTrim(cCNPJ), ".", ""), "/", ""), "-", "")
cLogin := Left(cCNPJ, 8)
cSenha := Left(cCNPJ, 5)

cNomeLimp := NoAcento(AllTrim(cNome))
cAssunto   := "NOVIDADE Molin! Seu boleto rapido e facil!"

// Corpo HTML
cCorpoHTML := '<!DOCTYPE html>'
cCorpoHTML += '<html><head><meta charset="UTF-8"></head><body'
cCorpoHTML += ' style="font-family:Arial,sans-serif;font-size:14px;color:#333;">'
cCorpoHTML += '<p>Prezado(a) ' + cNomeLimp + ',</p>'
cCorpoHTML += '<p>Agora temos mais uma facilidade!'
cCorpoHTML += ' Voc&ecirc; pode retirar seu boleto ou nota fiscal atrav&eacute;s do nosso site!</p>'
cCorpoHTML += '<p>Por meio do portal, voc&ecirc; poder&aacute; <strong>consultar, emitir e acompanhar</strong>'
cCorpoHTML += ' seus boletos e notas fiscais de forma pr&aacute;tica e segura.</p>'
cCorpoHTML += '<p>Para acessar, utilize o link abaixo:</p>'
cCorpoHTML += '<table border="1" cellpadding="10" cellspacing="0"'
cCorpoHTML += ' style="border-collapse:collapse;margin-bottom:12px;">'
cCorpoHTML += '<tr style="background:#f2f2f2;">'
cCorpoHTML += '  <td><strong>Portal</strong></td>'
cCorpoHTML += '  <td><a href="https://boletos.molin.com.br">https://boletos.molin.com.br</a></td>'
cCorpoHTML += '</tr>'
cCorpoHTML += '<tr>'
cCorpoHTML += '  <td><strong>Usu&aacute;rio</strong></td>'
cCorpoHTML += '  <td>' + cLogin + '</td>'
cCorpoHTML += '</tr>'
cCorpoHTML += '<tr>'
cCorpoHTML += '  <td><strong>Senha inicial</strong></td>'
cCorpoHTML += '  <td>' + cSenha + '</td>'
cCorpoHTML += '</tr>'
cCorpoHTML += '</table>'
cCorpoHTML += '<p><strong>Recomendamos redefinir a senha no primeiro acesso!</strong></p>'
cCorpoHTML += '<p>Em caso de d&uacute;vidas ou dificuldades, nossa equipe est&aacute;'
cCorpoHTML += ' &agrave; disposi&ccedil;&atilde;o para auxili&aacute;-lo(a).</p>'
cCorpoHTML += '<p>Atenciosamente,<br/>'
cCorpoHTML += '<strong>Molin do Brasil</strong><br/>'
cCorpoHTML += 'Telefone: 11-3019-0545<br/>'
cCorpoHTML += 'Whatsapp: 11-98469-0505</p>'
cCorpoHTML += '</body></html>'

// Corpo texto puro (fallback)
cCorpoTXT  := 'Prezado(a) ' + cNomeLimp + ',' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Agora temos mais uma facilidade! Voce pode retirar seu boleto' + Chr(13) + Chr(10)
cCorpoTXT  += 'ou nota fiscal atraves do nosso site!' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Por meio do portal, voce podera consultar, emitir e acompanhar' + Chr(13) + Chr(10)
cCorpoTXT  += 'seus boletos e notas fiscais de forma pratica e segura.' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Para acessar, utilize o link abaixo:' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Portal  : https://boletos.molin.com.br' + Chr(13) + Chr(10)
cCorpoTXT  += 'Usuario : ' + cLogin + Chr(13) + Chr(10)
cCorpoTXT  += 'Senha   : ' + cSenha + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Recomendamos redefinir a senha no primeiro acesso!' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Em caso de duvidas ou dificuldades, nossa equipe esta' + Chr(13) + Chr(10)
cCorpoTXT  += 'a disposicao para auxiliá-lo(a).' + Chr(13) + Chr(10)
cCorpoTXT  += Chr(13) + Chr(10)
cCorpoTXT  += 'Atenciosamente,' + Chr(13) + Chr(10)
cCorpoTXT  += 'Molin do Brasil' + Chr(13) + Chr(10)
cCorpoTXT  += 'Telefone: 11-3019-0545' + Chr(13) + Chr(10)
cCorpoTXT  += 'Whatsapp: 11-98469-0505'

// --- Modo homologacao: redireciona e-mails para validacao interna ---
// ES_XTSTENV = "S" (default) -> redireciona para ES_XTSTEMA
// ES_XTSTENV = "N"           -> envia ao cliente (producao)
cModoTst := AllTrim(GetNewPar("ES_XTSTENV", "S"))
cEmailOri := cEmail

If cModoTst == "S"
    cEmailTst := AllTrim(GetNewPar("ES_XTSTEMA", ""))
    If Empty(cEmailTst)
        ConOut("[xEnvPWD] ATENCAO: ES_XTSTENV=S porem ES_XTSTEMA esta vazio." + ;
               " E-mail NAO enviado. Destinatario original: " + cEmailOri)
        Return .F.
    EndIf
    // Redireciona destinatario e marca assunto
    cEmail   := cEmailTst
    cAssunto := "[TESTE-HML] " + cAssunto
    // Insere banner de aviso no topo do corpo HTML
    cCorpoHTML := '<p style="border:2px solid #cc0000;padding:8px;background:#fff0f0;font-family:Arial,sans-serif;">' + ;
                  '<strong>** HOMOLOGACAO &mdash; NAO ENVIAR AO CLIENTE **</strong><br/>' + ;
                  'Destinatario real: <b>' + cEmailOri + '</b><br/>' + ;
                  'Cliente: ' + cNomeLimp + ' | CNPJ: ' + cCNPJ + ;
                  '</p>' + Chr(13) + Chr(10) + cCorpoHTML
    // Insere cabecalho de aviso no corpo texto puro
    cCorpoTXT := Replicate("-", 50) + Chr(13) + Chr(10) + ;
                 "** HOMOLOGACAO - NAO ENVIAR AO CLIENTE **" + Chr(13) + Chr(10) + ;
                 "Destinatario real: " + cEmailOri + Chr(13) + Chr(10) + ;
                 "Cliente: " + cNomeLimp + " | CNPJ: " + cCNPJ + Chr(13) + Chr(10) + ;
                 Replicate("-", 50) + Chr(13) + Chr(10) + cCorpoTXT
EndIf

// Envia e-mail via GPEMail (padrao TOTVS Protheus)
// Le automaticamente MV_RELSERV, MV_RELPRT, MV_RELACNT, MV_RELPSW,
// MV_RELFROM, MV_RELAUTH, MV_RELSSL, MV_RELTLS do Configurador.
lOk := GPEMail(cAssunto, cCorpoHTML, cEmail, {}, .F.)

If !lOk
    cErro := "GPEMail() retornou .F. para cliente " + cCodCli + "/" + cLoja + " | destinatario: " + cEmail
    ConOut("[xEnvPWD] ERRO ao enviar e-mail: " + cErro)
Else
    ConOut("[xEnvPWD] E-mail enviado com sucesso para: " + cEmail + " (cliente " + cCodCli + "/" + cLoja + ")")
EndIf

// Atualiza SA1: A1_XSENPWD e A1_XDTPWD em TODAS as lojas do cliente.
// As credenciais derivam do CNPJ (igual em todas as lojas), portanto
// todas devem ser marcadas para evitar reenvio em execucoes futuras.
DbSelectArea("SA1")
SA1->(DbSetOrder(1))
SA1->(DbSeek(FWxFilial("SA1") + PadR(cCodCli, TamSX3("A1_COD")[1])))
While !SA1->(Eof())                                                  ;
      .And. AllTrim(SA1->A1_FILIAL) == AllTrim(_cFil)             ;
      .And. AllTrim(SA1->A1_COD)    == AllTrim(cCodCli)

    RecLock("SA1", .F.)
    SA1->A1_XSENPWD := IIf(lOk, "S", "E")
    If lOk
        SA1->A1_XUSRRBO := "3"  // GERADO — evita reprocessamento futuro
        If Empty(SA1->A1_XDTPWD)
            SA1->A1_XDTPWD := Date()
        EndIf
    EndIf
    SA1->(MsUnlock())
    SA1->(DbSkip())
    
EndDo

// Registra resultado em ZA0
_logEmailEnvio( cCodCli,                  ;
                cLoja,                    ;
                _cFil,                  ;
                cCNPJ,                    ;
                cNome,                    ;
                cEmail,                   ;
                IIf(lOk, "S", "E"),       ;
                cErro,                    ;
                cTpEnvio )

Return lOk


/*/{Protheus.doc} _logEmailEnvio
    Grava um registro de log na tabela customizada ZA0 com o resultado
    da tentativa de envio de e-mail de acesso.

    @type  Static Function
    @author AOliveira
    @since 2025
    @version 1.0
    @param cCodCli,  Character, Codigo do cliente
    @param cLoja,    Character, Loja do cliente
    @param _cFil,  Character, Filial
    @param cCNPJ,    Character, CNPJ (apenas digitos)
    @param cNome,    Character, Nome do cliente
    @param cEmail,   Character, E-mail de destino
    @param cStatus,  Character, 'S'=Sucesso / 'E'=Erro
    @param cErro,    Character, Mensagem de erro (se houver)
    @param cTipo,    Character, 'P'=Primeiro acesso / 'R'=Reenvio
    @return lOk, Logical, .T. se gravacao foi bem-sucedida
/*/
Static Function _logEmailEnvio(cCodCli, cLoja, _cFil, cCNPJ, cNome, cEmail, cStatus, cErro, cTipo)

Local lOk  := .F.
Local cSeq := ""

Default cErro  := ""
Default cTipo  := "P"

// Garante que ZA0 esta aberta
If Select("ZA0") == 0
    //DbUseArea(.T., "TOPCONN", TCGenQry(,, "SELECT * FROM ZA0010 WHERE 1=0"), "ZA0", .F., .T.)
    DbSelectArea("ZA0")
EndIf

If Select("ZA0") > 0

    DbSelectArea("ZA0")
    ZA0->(DbGoTop())

    // Gera sequencial simples (data+hora garante unicidade pratica)
    cSeq := DTOS(Date()) + StrTran(Time(), ":", "")

    RecLock("ZA0", .T.)

    ZA0->ZA0_FILIAL  := PadR(_cFil, TamSX3("ZA0_FILIAL")[1])
    ZA0->ZA0_SEQ     := PadR(cSeq,    TamSX3("ZA0_SEQ")[1])
    ZA0->ZA0_CODCLI  := PadR(cCodCli, TamSX3("ZA0_CODCLI")[1])
    ZA0->ZA0_LOJA    := PadR(cLoja,   TamSX3("ZA0_LOJA")[1])
    ZA0->ZA0_CNPJ    := PadR(cCNPJ,   TamSX3("ZA0_CNPJ")[1])
    ZA0->ZA0_NOMCLI  := PadR(NoAcento(AllTrim(cNome)), TamSX3("ZA0_NOMCLI")[1])
    ZA0->ZA0_EMAIL   := PadR(AllTrim(cEmail),           TamSX3("ZA0_EMAIL")[1])
    ZA0->ZA0_DTENV   := Date()
    ZA0->ZA0_HRENV   := PadR(Time(), TamSX3("ZA0_HRENV")[1])
    ZA0->ZA0_STATUS  := cStatus
    ZA0->ZA0_ERRMSG  := PadR(AllTrim(cErro),   TamSX3("ZA0_ERRMSG")[1])
    ZA0->ZA0_USRENV  := PadR(cUserName,         TamSX3("ZA0_USRENV")[1])
    ZA0->ZA0_TPENV   := cTipo

    ZA0->(MsUnlock())
    lOk := .T.

Else
    ConOut("[xEnvPWD] AVISO: Tabela ZA0 nao localizada. Log nao gravado para cliente " + cCodCli)
EndIf

Return lOk
