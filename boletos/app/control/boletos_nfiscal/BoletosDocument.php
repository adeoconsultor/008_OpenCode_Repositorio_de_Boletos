<?php

use Picqer\Barcode\BarcodeGeneratorPNG;

class BoletosDocument extends TPage
{
    private static $database = 'bolmolin';
    private static $activeRecord = 'Boletos';
    private static $primaryKey = 'id';
    private static $htmlFile = 'app/documents/BoletosDocumentTemplate.html';

    /**
     * Form constructor
     * @param $param Request
     */
    public function __construct( $param )
    {

    }

    public static function onGenerate($param)
    {
        try 
        {
            TTransaction::open(self::$database);

            $class = self::$activeRecord;
            $object = new $class($param['key']);

            $html = new AdiantiHTMLDocumentParser(self::$htmlFile);

            // Gera código de barras server-side via picqer (evita dependência de serviço externo
            // e o problema de '&' ser convertido para '&amp;' pelo parser HTML)
            $barcodeGenerator = new BarcodeGeneratorPNG();
            // Boletos bancários brasileiros usam Interleaved 2 of 5 (I25) — padrão FEBRABAN
            // Code128 exibe visualmente mas não é reconhecido pelos apps dos bancos como boleto
            $barcodePng = $barcodeGenerator->getBarcode(
                $object->cod_barras,
                BarcodeGeneratorPNG::TYPE_INTERLEAVED_2_5,
                2,
                80
            );
            $object->barcode_img = 'data:image/png;base64,' . base64_encode($barcodePng);

            $html->setMaster($object);

            // 🚦 Validação: Só gera PDF se o boleto estiver em aberto
            if ($object->situacao !== 'A') {
                TTransaction::close(); // Fecha a transação aberta
                TToast::show('warning', 'Funcionalidade VALIDA. Somente boletos em aberto!', 'topCenter', 'fas:exclamation-triangle');
                return; // Impede a geração do PDF
            }

            $pageSize = 'A4';
            $document = 'tmp/'.uniqid().'.pdf'; 

            $html->process();

            $html->saveAsPDF($document, $pageSize, 'portrait');

            TTransaction::close();

            if(empty($param['returnFile']))
            {
                parent::openFile($document);

                new TMessage('info', _t('Document successfully generated'));    
            }
            else
            {
                return $document;
            }
        } 
        catch (Exception $e) 
        {
            // shows the exception error message
            new TMessage('error', $e->getMessage());

            // undo all pending operations
            TTransaction::rollback();
        }
    }

}

