<?php

class ApiBoletoController extends AdiantiRecordService
{
    const DATABASE      = 'bolmolin';
    const ACTIVE_RECORD = 'Boletos';
    const ATTRIBUTES    = ['baixado_em','clientes_id','cod_barras','coderp','created_at','deleted_at','emissao','filial','id','linha_digitavel','link_boleto','nome','nosso_numero','numero','parcela','prefixo','situacao','tipo','unitcreated_at','updated_at','usercreated_at','userdeleted_at','userupdated_at','valor','vencimento'];
    
    
    private static $database = 'bolmolin';
    
    /**
     * Importa boletos enviados pelo Protheus via POST
     */
    public function importar($param)
    {
        
        //Validando o uso so Método
        //{
        //    error_log("🔔 Método importar foi chamado!");
        //    echo json_encode(['message' => 'Método importar acionado com sucesso']);
        //    return;
        //}


    //error_log("🚀 Método importar acionado!");
//
    //$headers = getallheaders();
    //error_log("📥 Headers recebidos: " . json_encode($headers));
//
    //$rawData = file_get_contents('php://input');
    //error_log("📦 JSON recebido: " . $rawData);
//
    //$data = json_decode($rawData, true);
//
    //if (!$data) {
    //    http_response_code(400);
    //    echo json_encode(['message' => '❌ JSON inválido ou mal formatado']);
    //    return;
    //}
//
    //if (!isset($data['boletos'])) {
    //    http_response_code(400);
    //    echo json_encode(['message' => '❌ Chave \"boletos\" não encontrada']);
    //    return;
    //}
//
    //// Se chegou até aqui, os dados estão OK
    //http_response_code(200);
    //echo json_encode(['message' => '✅ Dados recebidos corretamente']);


        
        // ✅ Validação do Token (recomendado)
        $headers = getallheaders();
        $apiKey = 'd4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea'; //'SEU_TOKEN_SECRETO'; // Substitua pelo seu token
        if (!isset($headers['authorization']) || $headers['authorization'] !== 'basic ' . $apiKey ) {
            http_response_code(401);
            //echo json_encode(['message' => 'Não autorizado ---->>>>   '.var_dump($headers)]);
            echo json_encode(['message' => 'Não autorizado']);
            return;
        }
        
        // ✅ Captura e decodifica os dados JSON enviados
        $data = json_decode(file_get_contents('php://input'), true);
        if (!$data || !isset($data['boletos'])) {
            http_response_code(400);
            echo json_encode(['message' => 'Dados inválidos ou ausentes']);
            return;
        }

        try {
            
            TTransaction::open(self::DATABASE); // Nome da conexão definida no MadBuilder

            foreach ($data['boletos'] as $boletoData) {
                // Busca o cliente pelo CNPJ
                $cliente = Clientes::where('cnpj', '=', $boletoData['A1_CGC'])->first();

                if (!$cliente) {
                    
                    //Incluir usuario
                    $system_program_id = SystemProgram::findByController('BoletosClienteList')->id;
                    $systemgroup_id = SystemGroup::where('name', '=', 'Boletos / NFiscal')->first();
                    $systemgroup_id = $systemgroup_id->id;
                    $system_user_id = SystemUsers::where('login', '=',  $boletoData['A1_CGC'])->first();
                    
                    if (isset($system_user_id)) {
                        // code...
                    } else {
                        // code...
                        $objSystemUsers = new SystemUsers();
        
                        $objSystemUsers->name = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                        $objSystemUsers->login = $boletoData['A1_CGC'];
                        $objSystemUsers->password = md5(substr($boletoData['A1_CGC'],0,5)) ;
                        $objSystemUsers->email = $boletoData['Z9_EMAIL'] ?? null;
                        $objSystemUsers->frontpage_id = $system_program_id;
                        $objSystemUsers->active = 'Y';
        
                        $objSystemUsers->store();
        
                        $objSystemUsers->clearParts();
                        $objSystemUsers->addSystemUserGroup(new SystemGroup( $systemgroup_id ));
                        
                        $system_user_id = $objSystemUsers->id;
                    }
                    
                    // Se não existir, cria automaticamente (opcional)
                    $cliente = new Clientes();
                    $cliente->system_users_id = $system_user_id;
                    $cliente->cnpj = $boletoData['A1_CGC'];
                    $cliente->nome = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                    $cliente->nome_fantasia = $boletoData['A1_NREDUZ'] ?? 'Cliente Sem Nome Fantasia';
                    $cliente->email = $boletoData['Z9_EMAIL'] ?? null;
                    $cliente->email_boleto = $boletoData['Z9_EMAIL'] ?? null;
                    $cliente->endereco = $boletoData['A1_END'] ?? null;
                    $cliente->estado = $boletoData['A1_EST'] ?? null;
                    $cliente->municipio = $boletoData['A1_MUN'] ?? null;
                    $cliente->primeiro_acesso = '1';
                    $cliente->coderp = $boletoData['CODERP'] ?? null;
                    $cliente->status = 'A';
                    $cliente->primeiro_acesso = 'S';
                    $cliente->created_at = date('Y-m-d H:i:s');
                    $cliente->store();
                }


                // Criação ou atualização do boleto

                $boleto = Boletos::where('coderp', '=', $boletoData['CODERP'])->first();
                
                if (!$boleto) {

                    $boleto = new Boletos();
                    $boleto->clientes_id     = $cliente->id;
                    $boleto->filial          = $boletoData['Z9_FILIAL'];
                    $boleto->prefixo         = $boletoData['Z9_PREFIXO'];
                    $boleto->numero          = $boletoData['Z9_NUMERO'];
                    $boleto->parcela         = $boletoData['Z9_PARCELA'];
                    $boleto->tipo            = $boletoData['Z9_TIPO'];
                    $boleto->coderp          = $boletoData['CODERP'];
                    $boleto->nome            = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                    $boleto->emissao         = $this->formatarData($boletoData['Z9_EMISSAO']);
                    $boleto->vencimento      = $this->formatarData($boletoData['E1_VENCREA']);
                    $boleto->valor           = $boletoData['Z9_VALOR'];
                    $boleto->nosso_numero    = $boletoData['E1_XNOSSN'];
                    $boleto->cod_barras      = $boletoData['E1_CODBAR'];
                    $boleto->linha_digitavel = $boletoData['E1_XLINDIG'];
                    $boleto->situacao        = substr($boletoData['SITUA'], 0, 1); // A, V ou F
                    $boleto->baixado_em      = $this->formatarData($boletoData['E1_BAIXA'] ?? null);
                    $boleto->xmldanfe        = $boletoData['XMLDanfe'] ?? null;
                    $boleto->nfedanfe        = $boletoData['PDFDanfe'] ?? null;
                    $boleto->updated_at      = date('Y-m-d H:i:s');
                        
                    $boleto->store();
                    
                } else {
                    
                    $boleto_id = $boleto->id;
                    
                    $boleto = Boletos::find( $boleto_id );
                    
                    if($boleto)
                    {
                        
                        $boleto->clientes_id     = $cliente->id;
                        $boleto->filial          = $boletoData['Z9_FILIAL'];
                        $boleto->prefixo         = $boletoData['Z9_PREFIXO'];
                        $boleto->numero          = $boletoData['Z9_NUMERO'];
                        $boleto->parcela         = $boletoData['Z9_PARCELA'];
                        $boleto->tipo            = $boletoData['Z9_TIPO'];
                        $boleto->coderp          = $boletoData['CODERP'];
                        $boleto->nome            = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                        $boleto->emissao         = $this->formatarData($boletoData['Z9_EMISSAO']);
                        $boleto->vencimento      = $this->formatarData($boletoData['E1_VENCREA']);
                        $boleto->valor           = $boletoData['Z9_VALOR'];
                        $boleto->nosso_numero    = $boletoData['E1_XNOSSN'];
                        $boleto->cod_barras      = $boletoData['E1_CODBAR'];
                        $boleto->linha_digitavel = $boletoData['E1_XLINDIG'];
                        $boleto->situacao        = substr($boletoData['SITUA'], 0, 1); // A, V ou F
                        $boleto->baixado_em      = $this->formatarData($boletoData['E1_BAIXA'] ?? null);
                        $boleto->xmldanfe        = $boletoData['XMLDanfe'] ?? null;
                        $boleto->nfedanfe        = $boletoData['PDFDanfe'] ?? null;                        
                        $boleto->updated_at      = date('Y-m-d H:i:s');

                        $boleto->store();    
                    }
                    
                }
                
                //Inclusão da NF
                $Notafiscal = Notasfiscais::where('filial' , '=', $boletoData['Z9_FILIAL'])
                                          ->where('nfiscal', '=', $boletoData['Z9_NUMERO'])
                                          ->where('serie'  , '=', $boletoData['Z9_PREFIXO'])                
                                          ->first();

                if (!$Notafiscal) {

                    $Notafiscal = new Notasfiscais();
                    $Notafiscal->filial      = $boletoData['Z9_FILIAL'];
                    $Notafiscal->nfiscal     = $boletoData['Z9_NUMERO'];
                    $Notafiscal->serie       = $boletoData['Z9_PREFIXO'];
                    $Notafiscal->datanfiscal = $this->formatarData($boletoData['Z9_EMISSAO']);
                    $Notafiscal->valor       = $boletoData['VALORNF'] ?? '0';
                    $Notafiscal->clientes_id = $cliente->id;
                    $Notafiscal->coderp      = $boletoData['CODERP'];
                    $Notafiscal->nome        = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                    $Notafiscal->cnpj        = $boletoData['A1_CGC'];
                    $Notafiscal->xmldanfe    = $boletoData['XMLDanfe'] ?? null;
                    $Notafiscal->danfe       = $boletoData['PDFDanfe'] ?? null; 
                    $Notafiscal->chverpsf2   = '';
                    $Notafiscal->updated_at  = date('Y-m-d H:i:s');
                    $Notafiscal->store();   

                }else {

                    $Notafiscal_id = $Notafiscal->id;
                    
                    $Notafiscal = Notasfiscais::find( $Notafiscal_id );
                    if($Notafiscal)
                    {
                        $Notafiscal->filial      = $boletoData['Z9_FILIAL'];
                        $Notafiscal->nfiscal     = $boletoData['Z9_NUMERO'];
                        $Notafiscal->serie       = $boletoData['Z9_PREFIXO'];
                        $Notafiscal->datanfiscal = $this->formatarData($boletoData['Z9_EMISSAO']);
                        $Notafiscal->valor       = $boletoData['VALORNF'] ?? '0';
                        $Notafiscal->clientes_id = $cliente->id;
                        $Notafiscal->coderp      = $boletoData['CODERP'];
                        $Notafiscal->nome        = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                        $Notafiscal->cnpj        = $boletoData['A1_CGC'];
                        $Notafiscal->xmldanfe    = $boletoData['XMLDanfe'] ?? null;
                        $Notafiscal->danfe       = $boletoData['PDFDanfe'] ?? null; 
                        $Notafiscal->chverpsf2   = '';
                        $Notafiscal->updated_at  = date('Y-m-d H:i:s');
                        $Notafiscal->store();  
                    }                       
                }
                
                // Boletos::updateOrCreate(
                //    [
                //        'numero' => $boletoData['Z9_NUMERO'],
                //        'clientes_id' => $cliente->id
                //    ],
                //    [
                //        'clientes_id' => $cliente->id,
                //        'filial' => $boletoData['Z9_FILIAL'],
                //        'prefixo' => $boletoData['Z9_PREFIXO'],
                //        'parcela' => $boletoData['Z9_PARCELA'],
                //        'tipo' => $boletoData['Z9_TIPO'],
                //        'coderp' => $boletoData['CODERP'],
                //        'nome' => $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome',
                //        'emissao' => $this->formatarData($boletoData['Z9_EMISSAO']),
                //        'vencimento' => $this->formatarData($boletoData['E1_VENCREA']),
                //        'valor' => $boletoData['Z9_VALOR'],
                //        'nosso_numero' => $boletoData['E1_XNOSSN'],
                //        'cod_barras' => $boletoData['E1_CODBAR'],
                //        'linha_digitavel' => $boletoData['E1_XLINDIG'],
                //        'situacao' => substr($boletoData['SITUA'], 0, 1), // A, V ou F
                //        'baixado_em' => $this->formatarData($boletoData['E1_BAIXA'] ?? null),
                //        'updated_at' => date('Y-m-d H:i:s')
                //    ]
                //);
            }

            TTransaction::close();
            http_response_code(200);
            echo json_encode(['message' => 'Boletos importados com sucesso']);
            
        } catch (Exception $e) {
            TTransaction::rollback();
            http_response_code(500);
            echo json_encode(['message' => 'Erro: ' . $e->getMessage()]);
        }
    }
    
    /**
     * Converte data do formato YYYYMMDD para YYYY-MM-DD
     */
    private function formatarData($data)
    {
        if ($data && strlen($data) === 8) {
            return substr($data, 0, 4) . '-' . substr($data, 4, 2) . '-' . substr($data, 6, 2);
        }
        return null; // Retorna null se a data estiver inválida ou vazia
    } 

    
    /**
     * load($param)
     *
     * Load an Active Records by its ID
     * 
     * @return The Active Record as associative array
     * @param $param['id'] Object ID
     */
    
    
    /**
     * delete($param)
     *
     * Delete an Active Records by its ID
     * 
     * @return The Operation result
     * @param $param['id'] Object ID
     */
    
    
    /**
     * store($param)
     *
     * Save an Active Records
     * 
     * @return The Operation result
     * @param $param['data'] Associative array with object data
     */
    
    
    /**
     * loadAll($param)
     *
     * List the Active Records by the filter
     * 
     * @return Array of records
     * @param $param['offset']    Query offset
     *        $param['limit']     Query limit
     *        $param['order']     Query order by
     *        $param['direction'] Query order direction (asc, desc)
     *        $param['filters']   Query filters (array with field,operator,field)
     */
    
    
    /**
     * deleteAll($param)
     *
     * Delete the Active Records by the filter
     * 
     * @return Array of records
     * @param $param['filters']   Query filters (array with field,operator,field)
     */
}
