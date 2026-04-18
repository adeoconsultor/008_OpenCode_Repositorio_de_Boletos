<?php

class DanfeDownload extends TPage
{

    private static $database = 'bolmolin';

    public function __construct($param)
    {
        parent::__construct();
    }
    
    // função executa ao clicar no item de menu
    public function onShow($param = null)
    {
        
    }

    public static function download($param)
    {
        try {
            TTransaction::open(self::$database); // Substitua pela sua base
            $id = $param['id'];

            $objeto = Boletos::find($id);

            if ($objeto) {
                
                if (!empty($objeto->nfedanfe)) {
                    # code...

                    $pdfContent = base64_decode($objeto->nfedanfe);

                    // Evita qualquer saída antes dos headers
                    ob_clean();
                    flush();

                    // Headers para forçar o download
                    header('Content-Description: File Transfer');
                    header('Content-Type: application/pdf');
                    header('Content-Disposition: attachment; filename="danfe_'.$id.'.pdf"');
                    header('Content-Transfer-Encoding: binary');
                    header('Content-Length: ' . strlen($pdfContent));
                    header('Cache-Control: must-revalidate');
                    header('Pragma: public');

                    echo $pdfContent;
                    exit;

                } else {
                    throw new Exception("DANFE não disponível para esta nota. (campo nfedanfe vazio)");
                }

            } else {
                throw new Exception("Erro ao carregar objeto Boletos com ID: {$id} ou objeto não encontrado.");
            }

            TTransaction::close();
        } catch (Exception $e) {
            TTransaction::rollback();

            // Em caso de erro, apenas texto limpo (sem HTML do Adianti)
            header('Content-Type: text/plain');
            echo 'Erro ao baixar DANFE: ' . $e->getMessage();
            exit;
        }
    }

}
