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
    $objeto = Notasfiscais::find( $id );
   
    if ($objeto) {

        if (!empty($objeto->danfe)) {
            
            # code...
            $pdfContent = base64_decode($objeto->danfe);

            // Limpa qualquer saída anterior
            if (ob_get_length()) ob_end_clean();

            // Headers para forçar o download
            header('Content-Description: File Transfer');
            header('Content-Type: application/pdf');
            $filename = 'NF_' . $objeto->nfiscal . '_' . $objeto->serie . '.pdf';
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Content-Length: ' . strlen($pdfContent));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');

            echo $pdfContent;
            exit;


        } else {
            throw new Exception('DANFE não gerada para este - ID: ' . $id.' - campo nfedanfe vazio' );
        }

    } else {
        throw new Exception('DANFE não encontrada -- Erro ao carregar objeto Notasfiscais com ID: ' . $id);
    }

    TTransaction::close();
} catch (Exception $e) {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: text/plain');
    echo 'Erro: ' . $e->getMessage();
    exit;
}
