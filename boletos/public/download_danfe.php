<?php

chdir(__DIR__ . '/..'); // muda o diretório de trabalho para a raiz do projeto
require_once 'init.php';

// Autoload do Adianti, se necessário (ajuste o caminho)
//require_once __DIR__ . '/init.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception('ID não informado');
    }

    TTransaction::open('bolmolin');
    $id = $_GET['id'];
    $objeto = Boletos::find($id);

    if ($objeto) {

        if (!empty($objeto->nfedanfe)) {
            
            # code...
            $pdfContent = base64_decode($objeto->nfedanfe);

            // Limpa qualquer saída anterior
            if (ob_get_length()) ob_end_clean();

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
            throw new Exception('DANFE não gerada para este boleto - ID: ' . $id.' - campo nfedanfe vazio' );
        }

    } else {
        throw new Exception('DANFE não encontrada -- Erro ao carregar objeto Boleto com ID: ' . $id);
    }

    TTransaction::close();
} catch (Exception $e) {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: text/plain');
    echo 'Erro: ' . $e->getMessage();
    exit;
}
