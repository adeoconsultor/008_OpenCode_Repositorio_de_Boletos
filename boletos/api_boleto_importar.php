<?php

// Carrega dependências
require_once __DIR__ . '/app/lib/util/LoggerHelper.php';
use Util\LoggerHelper; // 👈 Adicione esta linha após o require
LoggerHelper::debug('🚀 Logger iniciado em api_boleto_importar.php');

// Autoload do Adianti, se necessário (ajuste o caminho)
require_once __DIR__ . '/init.php';

// Define a classe de execução direta
class ApiBoletoImportar
{
    const API_KEY = 'd4b0915dcf11808de672ab9387abf9d4cf0fc63ea4d1c948ba8c121801ea';
    const DATABASE = 'bolmolin';

    public function handle()
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $token = $headers['X-Api-Key'] ?? '';

        LoggerHelper::debug('🔐 Token recebido: ' . $token);

        if ($token !== self::API_KEY) {
            LoggerHelper::debug('❌ Token inválido!');
            http_response_code(401);
            echo json_encode(['status' => 'error', 'data' => 'Erro de autorização']);
            return;
        }

        LoggerHelper::debug('✅ Autenticação OK');

        $input = file_get_contents('php://input');
        $data = json_decode($input, true);

        LoggerHelper::debug('📥 Payload recebido: ' . $input);

        if (!$data || !isset($data['boletos'])) {
            http_response_code(400);
            echo json_encode(['status' => 'error', 'data' => 'Dados inválidos ou ausentes']);
            return;
        }

        try {
            TTransaction::open(self::DATABASE);

            foreach ($data['boletos'] as $boletoData) {

                LoggerHelper::debug(' -- Validando cadastro de Cliente: ' . $boletoData['A1_CGC']);

                $cliente = Clientes::where('cnpj', '=', $boletoData['A1_CGC'])->first();

                if (!$cliente) {

                    // CNPJ base = 8 primeiros dígitos (identifica o grupo empresarial)
                    // Permite que matriz e filiais compartilhem o mesmo login
                    $cnpjBase = substr(preg_replace('/\D/', '', $boletoData['A1_CGC']), 0, 8);

                    $program_id = SystemProgram::findByController('BoletosClienteList')->id;
                    $group = SystemGroup::where('name', '=', 'Boletos / NFiscal')->first();
                    $user = SystemUsers::where('login', '=', $cnpjBase)->first();

                    if (!$user) {
                        $user = new SystemUsers();
                        $user->name = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                        $user->login = $cnpjBase;
                        $user->password = md5(substr($cnpjBase, 0, 5));
                        $user->email = $boletoData['Z9_EMAIL'] ?? null;
                        $user->frontpage_id = $program_id;
                        $user->active = 'Y';
                        $user->store();
                        $user->clearParts();
                        $user->addSystemUserGroup(new SystemGroup($group->id));
                    }

                    $cliente = new Clientes();
                    $cliente->system_users_id = $user->id;
                    $cliente->cnpj = $boletoData['A1_CGC'];
                    $cliente->nome = $boletoData['Z9_NOMCLI'] ?? 'Cliente Sem Nome';
                    $cliente->nome_fantasia = $boletoData['A1_NREDUZ'] ?? 'Cliente Sem Nome Fantasia';
                    $cliente->email = $boletoData['Z9_EMAIL'] ?? null;
                    $cliente->email_boleto = $boletoData['Z9_EMAIL'] ?? null;
                    $cliente->endereco = $boletoData['A1_END'] ?? null;
                    $cliente->estado = $boletoData['A1_EST'] ?? null;
                    $cliente->municipio = $boletoData['A1_MUN'] ?? null;
                    $cliente->primeiro_acesso = 'S';
                    $cliente->coderp = $boletoData['CODERP'] ?? null;
                    $cliente->status = 'A';
                    $cliente->created_at = date('Y-m-d H:i:s');
                    $cliente->store();
                }

                // Criação ou atualização do boleto
                LoggerHelper::debug(' -- Validando cadastro do Boleto: ' . $boletoData['CHVERP']);

                $boleto = Boletos::where('filial', '=', $boletoData['Z9_FILIAL'])
                                  ->where('prefixo', '=' , $boletoData['Z9_PREFIXO'])
                                  ->where('numero' , '=' , $boletoData['Z9_NUMERO'])
                                  ->where('parcela', '=' , $boletoData['Z9_PARCELA'])
                                  ->where('tipo'   , '=' , $boletoData['Z9_TIPO'])                                 
                                  ->first();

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
                
                LoggerHelper::debug(' -- incluindo/atualizando NF: ' . $boletoData['Z9_PREFIXO'] . ' ' . $boletoData['Z9_NUMERO']);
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
                //Fim inclusão NF

            }

            

            TTransaction::close();
            LoggerHelper::debug('✅ Boletos importados com sucesso');
            http_response_code(200);
            echo json_encode(['status' => 'success', 'message' => 'Boletos importados com sucesso']);

        } catch (Exception $e) {
            TTransaction::rollback();
            LoggerHelper::debug('❌ Erro ao importar boletos: ' . $e->getMessage());
            http_response_code(500);
            echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }

    private function formatarData($data)
    {
        return ($data && strlen($data) === 8) ? substr($data, 0, 4) . '-' . substr($data, 4, 2) . '-' . substr($data, 6, 2) : null;
    }
}

// Executa
$controller = new ApiBoletoImportar();
$controller->handle();
