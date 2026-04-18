<?php

chdir(__DIR__ . '/..'); // muda o diretório de trabalho para a raiz do projeto
require_once 'init.php';

try {
    if (!isset($_GET['id'])) {
        throw new Exception('ID não informado');
    }

    TTransaction::open('bolmolin');
    $id = $_GET['id'];
    $objeto = Notasfiscais::find($id);

    if ($objeto) {

        if (!empty($objeto->xmldanfe)) {

            $xmlContent = base64_decode($objeto->xmldanfe);
            $filename   = 'NF_' . $objeto->nfiscal . '_' . $objeto->serie . '.xml';

            // Limpa qualquer saída anterior
            if (ob_get_length()) ob_end_clean();

            // Headers para forçar o download
            header('Content-Description: File Transfer');
            header('Content-Type: application/xml');
            header('Content-Disposition: attachment; filename="' . $filename . '"');
            header('Content-Transfer-Encoding: binary');
            header('Content-Length: ' . strlen($xmlContent));
            header('Cache-Control: must-revalidate');
            header('Pragma: public');

            echo $xmlContent;
            exit;

        } else {
            throw new Exception('XML não gerado para esta NF - ID: ' . $id . ' - campo xmldanfe vazio');
        }

    } else {
        throw new Exception('NF não encontrada - Erro ao carregar objeto Notasfiscais com ID: ' . $id);
    }

    TTransaction::close();
} catch (Exception $e) {
    if (ob_get_length()) ob_end_clean();
    header('Content-Type: text/plain');
    echo 'Erro: ' . $e->getMessage();
    exit;
}
