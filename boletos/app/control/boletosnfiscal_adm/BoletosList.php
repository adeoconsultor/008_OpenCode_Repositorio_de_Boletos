<?php

class BoletosList extends TPage
{
    private $form; // form
    private $datagrid; // listing
    private $pageNavigation;
    private $loaded;
    private $filter_criteria;
    private static $database = 'bolmolin';
    private static $activeRecord = 'Boletos';
    private static $primaryKey = 'id';
    private static $formName = 'form_BoletosList';
    private $showMethods = ['onReload', 'onSearch', 'onRefresh', 'onClearFilters', 'onGlobalSearch'];
    private $limit = 20;

    /**
     * Class constructor
     * Creates the page, the form and the listing
     */
    public function __construct($param = null)
    {
        parent::__construct();

        if(!empty($param['target_container']))
        {
            $this->adianti_target_container = $param['target_container'];
        }

        // creates the form
        $this->form = new BootstrapFormBuilder(self::$formName);

        // define the form title
        $this->form->setFormTitle("Listagem de boletos");
        $this->limit = 20;

        $criteria_clientes_id = new TCriteria();

        $clientes_id = new TDBCombo('clientes_id', 'bolmolin', 'Clientes', 'id', '{cnpj}','cnpj asc' , $criteria_clientes_id );
        $filial = new TEntry('filial');
        $prefixo = new TEntry('prefixo');
        $numero = new TEntry('numero');
        $parcela = new TEntry('parcela');
        $tipo = new TEntry('tipo');
        $coderp = new TEntry('coderp');
        $nome = new TEntry('nome');
        $emissao = new TDate('emissao');
        $vencimento = new TDate('vencimento');


        $clientes_id->enableSearch();
        $emissao->setMask('dd/mm/yyyy');
        $vencimento->setMask('dd/mm/yyyy');

        $emissao->setDatabaseMask('yyyy-mm-dd');
        $vencimento->setDatabaseMask('yyyy-mm-dd');

        $tipo->setMaxLength(3);
        $filial->setMaxLength(2);
        $numero->setMaxLength(9);
        $prefixo->setMaxLength(3);
        $parcela->setMaxLength(3);

        $tipo->setSize('100%');
        $nome->setSize('100%');
        $filial->setSize('100%');
        $numero->setSize('100%');
        $coderp->setSize('100%');
        $prefixo->setSize('100%');
        $parcela->setSize('100%');
        $emissao->setSize('100%');
        $vencimento->setSize('100%');
        $clientes_id->setSize('100%');

        $row1 = $this->form->addFields([new TLabel("ID Cliente:", null, '14px', null, '100%'),$clientes_id],[new TLabel("Filial:", null, '14px', null, '100%'),$filial]);
        $row1->layout = ['col-sm-6','col-sm-6'];

        $row2 = $this->form->addFields([new TLabel("Prefixo:", null, '14px', null, '100%'),$prefixo],[new TLabel("Numero:", null, '14px', null, '100%'),$numero]);
        $row2->layout = ['col-sm-6','col-sm-6'];

        $row3 = $this->form->addFields([new TLabel("Parcela:", null, '14px', null, '100%'),$parcela],[new TLabel("Tipo:", null, '14px', null, '100%'),$tipo]);
        $row3->layout = ['col-sm-6','col-sm-6'];

        $row4 = $this->form->addFields([new TLabel("Cod + LJ ERP:", null, '14px', null),$coderp],[new TLabel("Nome:", null, '14px', null),$nome]);
        $row4->layout = ['col-sm-6','col-sm-6'];

        $row5 = $this->form->addFields([new TLabel("Emissão:", null, '14px', null, '100%'),$emissao],[new TLabel("Vencimento:", null, '14px', null, '100%'),$vencimento]);
        $row5->layout = ['col-sm-6','col-sm-6'];

        // keep the form filled during navigation with session data
        $this->form->setData( TSession::getValue(__CLASS__.'_filter_data') );

        $startHidden = true;

        if(TSession::getValue('BoletosList_expand_start_hidden') === false)
        {
            $startHidden = false;
        }
        elseif(TSession::getValue('BoletosList_expand_start_hidden') === true)
        {
            $startHidden = true; 
        }
        $expandButton = $this->form->addExpandButton("Expandir", 'fas:expand #000000', $startHidden);
        $expandButton->addStyleClass('btn-default');
        $expandButton->setAction(new TAction([$this, 'onExpandForm'], ['static'=>1]), "Expandir");
        $this->form->addField($expandButton);

        $btn_onsearch = $this->form->addAction("Buscar", new TAction([$this, 'onSearch']), 'fas:search #ffffff');
        $this->btn_onsearch = $btn_onsearch;
        $btn_onsearch->addStyleClass('btn-primary'); 

        $btn_onshow = $this->form->addAction("Cadastrar", new TAction(['BoletosForm', 'onShow']), 'fas:plus #69aa46');
        $this->btn_onshow = $btn_onshow;

        // creates a Datagrid
        $this->datagrid = new TDataGrid;
        $this->datagrid->setId(__CLASS__.'_datagrid');

        $this->datagrid_form = new TForm('datagrid_'.self::$formName);
        $this->datagrid_form->onsubmit = 'return false';

        $this->datagrid = new BootstrapDatagridWrapper($this->datagrid);
        $this->filter_criteria = new TCriteria;

        $this->datagrid->disableDefaultClick();
        $this->datagrid->style = 'width: 100%';
        $this->datagrid->setHeight(250);

        $column_chverp = new TDataGridColumn('chverp', "Chave ERP", 'left');
        $column_filial = new TDataGridColumn('filial', "Filial", 'left');
        $column_prefixo = new TDataGridColumn('prefixo', "Prefixo", 'left');
        $column_numero = new TDataGridColumn('numero', "Numero", 'left');
        $column_parcela = new TDataGridColumn('parcela', "Parcela", 'left');
        $column_tipo = new TDataGridColumn('tipo', "Tipo", 'left');
        $column_clientes_id = new TDataGridColumn('clientes->id', "ID Cliente", 'left');
        $column_coderp = new TDataGridColumn('coderp', "Cod + LJ ERP", 'left');
        $column_nome = new TDataGridColumn('nome', "Nome", 'left');
        $column_emissao_transformed = new TDataGridColumn('emissao', "Emissão", 'left');
        $column_vencimento_transformed = new TDataGridColumn('vencimento', "Vencimento", 'left');
        $column_valor_transformed = new TDataGridColumn('valor', "Valor", 'left');
        $column_situacao_transformed = new TDataGridColumn('situacao', "Situação", 'left');

        $column_emissao_transformed->setTransformer(function($value, $object, $row, $cell = null, $last_row = null)
        {
            if(!empty(trim((string) $value)))
            {
                try
                {
                    $date = new DateTime($value);
                    return $date->format('d/m/Y');
                }
                catch (Exception $e)
                {
                    return $value;
                }
            }
        });

        $column_vencimento_transformed->setTransformer(function($value, $object, $row, $cell = null, $last_row = null)
        {
            if(!empty(trim((string) $value)))
            {
                try
                {
                    $date = new DateTime($value);
                    return $date->format('d/m/Y');
                }
                catch (Exception $e)
                {
                    return $value;
                }
            }
        });

        $column_valor_transformed->setTransformer(function($value, $object, $row, $cell = null, $last_row = null)
        {
            if(!$value)
            {
                $value = 0;
            }

            if(is_numeric($value))
            {
                return "R$ " . number_format($value, 2, ",", ".");
            }
            else
            {
                return $value;
            }
        });

        $column_situacao_transformed->setTransformer(function($value, $object, $row, $cell = null, $last_row = null)
        {
            //code here
            if ($value == 'A') {
                // code...
                return '<span class="label label-success">Aberto</span>';//A: Aberto
            }    
            elseif ($value == 'V') {
                // code...
                return '<span class="label label-danger">Vencido</span>';//V: Vencido
            }
            elseif ($value == 'F') {
                // code...
                return '<span class="label label-primary">Fechado</span>'; //F: Fechado
            }
            else {
                // code...
                return '<span class="label label-default"> </span>'; //Nao informado status
            }        

                //A: Aberto, V: Vencido, F: Fechado

                //label label-danger	Vermelho	Erro ou perigo	<span class="label label-danger">Não</span>

        });        

        $this->datagrid->addColumn($column_chverp);
        $this->datagrid->addColumn($column_filial);
        $this->datagrid->addColumn($column_prefixo);
        $this->datagrid->addColumn($column_numero);
        $this->datagrid->addColumn($column_parcela);
        $this->datagrid->addColumn($column_tipo);
        $this->datagrid->addColumn($column_clientes_id);
        $this->datagrid->addColumn($column_coderp);
        $this->datagrid->addColumn($column_nome);
        $this->datagrid->addColumn($column_emissao_transformed);
        $this->datagrid->addColumn($column_vencimento_transformed);
        $this->datagrid->addColumn($column_valor_transformed);
        $this->datagrid->addColumn($column_situacao_transformed);

        $action_onEdit = new TDataGridAction(array('BoletosForm', 'onEdit'));
        $action_onEdit->setUseButton(false);
        $action_onEdit->setButtonClass('btn btn-default btn-sm');
        $action_onEdit->setLabel("Visualizar");
        $action_onEdit->setImage('fas:eye #478fca');
        $action_onEdit->setField(self::$primaryKey);

        $this->datagrid->addAction($action_onEdit);

        $action_onGenerate = new TDataGridAction(array('BoletosDocument', 'onGenerate'));
        $action_onGenerate->setUseButton(false);
        $action_onGenerate->setButtonClass('btn btn-default btn-sm');
        $action_onGenerate->setLabel("Imprimir Boleto");
        $action_onGenerate->setImage('far:file-pdf #F44336');
        $action_onGenerate->setField(self::$primaryKey);
        $action_onGenerate->setDisplayCondition('BoletosList::onCondExibicao');

        $this->datagrid->addAction($action_onGenerate);

        $action_onCopiarLinhaDigitavel = new TDataGridAction(array('BoletosList', 'onCopiarLinhaDigitavel'));
        $action_onCopiarLinhaDigitavel->setUseButton(false);
        $action_onCopiarLinhaDigitavel->setButtonClass('btn btn-default btn-sm');
        $action_onCopiarLinhaDigitavel->setLabel("Copiar Linha Digitavel");
        $action_onCopiarLinhaDigitavel->setImage('fas:barcode #000000');
        $action_onCopiarLinhaDigitavel->setField(self::$primaryKey);

        $this->datagrid->addAction($action_onCopiarLinhaDigitavel);

        $action_onImprimirDanfe = new TDataGridAction(array('BoletosList', 'onImprimirDanfe'));
        $action_onImprimirDanfe->setUseButton(false);
        $action_onImprimirDanfe->setButtonClass('btn btn-default btn-sm');
        $action_onImprimirDanfe->setLabel("DANFE NF-e");
        $action_onImprimirDanfe->setImage('fas:print #2196F3');
        $action_onImprimirDanfe->setField(self::$primaryKey);

        $this->datagrid->addAction($action_onImprimirDanfe);

        $action_onImpDanfe = new TDataGridAction(array('BoletosList', 'onImpDanfe'));
        $action_onImpDanfe->setUseButton(false);
        $action_onImpDanfe->setButtonClass('btn btn-default btn-sm');
        $action_onImpDanfe->setLabel("TST - DANFE NF-e");
        $action_onImpDanfe->setImage('fas:print #F44336');
        $action_onImpDanfe->setField(self::$primaryKey);

        $this->datagrid->addAction($action_onImpDanfe);

        // create the datagrid model
        $this->datagrid->createModel();

        // creates the page navigation
        $this->pageNavigation = new TPageNavigation;
        $this->pageNavigation->enableCounters();
        $this->pageNavigation->setAction(new TAction(array($this, 'onReload')));
        $this->pageNavigation->setWidth($this->datagrid->getWidth());

        $panel = new TPanelGroup();
        $panel->datagrid = 'datagrid-container';
        $this->datagridPanel = $panel;

        $panel->add($this->datagrid_form);

        $panel->getBody()->class .= ' table-responsive';

        $panel->addFooter($this->pageNavigation);

        $headerActions = new TElement('div');
        $headerActions->class = ' datagrid-header-actions ';
        $headerActions->style = 'justify-content: space-between;';

        $head_left_actions = new TElement('div');
        $head_left_actions->class = ' datagrid-header-actions-left-actions ';

        $head_right_actions = new TElement('div');
        $head_right_actions->class = ' datagrid-header-actions-left-actions ';

        $headerActions->add($head_left_actions);
        $headerActions->add($head_right_actions);

        $this->datagrid_form->add($headerActions);

        $dropdown_button_exportar = new TDropDown("Exportar", 'fas:file-export #2d3436');
        $dropdown_button_exportar->setPullSide('right');
        $dropdown_button_exportar->setButtonClass('btn btn-default waves-effect dropdown-toggle');
        $dropdown_button_exportar->addPostAction( "CSV", new TAction(['BoletosList', 'onExportCsv'],['static' => 1]), 'datagrid_'.self::$formName, 'fas:file-csv #00b894' );
        $dropdown_button_exportar->addPostAction( "XLS", new TAction(['BoletosList', 'onExportXls'],['static' => 1]), 'datagrid_'.self::$formName, 'fas:file-excel #4CAF50' );
        $dropdown_button_exportar->addPostAction( "PDF", new TAction(['BoletosList', 'onExportPdf'],['static' => 1]), 'datagrid_'.self::$formName, 'far:file-pdf #e74c3c' );
        $dropdown_button_exportar->addPostAction( "XML", new TAction(['BoletosList', 'onExportXml'],['static' => 1]), 'datagrid_'.self::$formName, 'far:file-code #95a5a6' );

        $head_right_actions->add($dropdown_button_exportar);

        $this->datagrid_form->add($this->datagrid);

        // vertical box container
        $container = new TVBox;
        $container->style = 'width: 100%';
        if(empty($param['target_container']))
        {
            $container->add(TBreadCrumb::create(["Boletos/NFiscal (ADM)","Boletos"]));
        }
        $container->add($this->form);
        $container->add($panel);

        TScript::create("
            function copiarTexto(texto) {
                navigator.clipboard.writeText(texto).then(function() {
                    console.log('✅ Texto copiado com sucesso: ' + texto);
                }).catch(function(err) {
                    console.error('❌ Erro ao copiar texto: ', err);
                });
            }
        ");

        parent::add($container);

    }

    public static function onCondExibicao($object)
    {
        try 
        {

            if($object)
            {
                return true;
            }

            return false;
        }
        catch (Exception $e) 
        {
            new TMessage('error', $e->getMessage());    
        }
    }
    public function onCopiarLinhaDigitavel($param = null) 
    {
        try 
        {
            //code here

            $id = $param['id'];

            // Código gerado pelo snippet: "Conexão com banco de dados"
            TTransaction::open(self::$database);

            // code
            $objeto = Boletos::find( $id );
            if  ($objeto && !empty($objeto->linha_digitavel)) {
                // code...
                //TScript::create('copiarTexto( "'.$objeto->linha_digitavel.'" );');

                // Código gerado pelo snippet: "Mensagem Toast"
                //TToast::show("info", "Linha digitável copiada", "topCenter", "fas:barcode");
                // -----

                TScript::create('copiarTexto("'.$objeto->linha_digitavel.'");');
                TToast::show("info", "Linha digitável copiada", "topCenter", "fas:barcode");

            } else {
                TToast::show("warning", "Linha digitável não encontrada", "topCenter", "fas:exclamation-triangle");
            }

            TTransaction::close();
            // -----

            //</autoCode>
        }
        catch (Exception $e) 
        {
            new TMessage('error', $e->getMessage());    
        }
    }
    public function onImprimirDanfe($param = null) 
    {
        try 
        {
            //code here

            $id = $param['id'];

            // Código gerado pelo snippet: "Conexão com banco de dados"
            TTransaction::open(self::$database);

            // code
            $objeto = Boletos::find( $id );
            if  ($objeto && !empty($objeto->nfedanfe)) {

                // 🚦 Validação: Só gera PDF se o boleto estiver em aberto
                if ($objeto->situacao !== 'A') {
                    TTransaction::close(); // Fecha a transação aberta
                    TToast::show('warning', 'Funcionalidade VALIDA. Somente boletos em aberto!', 'topCenter', 'fas:exclamation-triangle');
                    return; // Impede a geração do PDF
                }

                // Caminho completo ou relativo ao seu domínio
                $url = "public/download_danfe.php?id={$id}";

                TScript::create("window.open('{$url}', '_blank');");

            } else {
                TToast::show("warning", "DANFE não encontrada", "topCenter", "fas:exclamation-triangle");
            }

            TTransaction::close();

            //</autoCode>
        }
        catch (Exception $e) 
        {
            new TMessage('error', $e->getMessage());    
        }
    }
    public function onImpDanfe($param = null) 
    {
        try 
        {

            $id = $param['id'];

            // Caminho completo ou relativo ao seu domínio
            $url = "public/download_danfe.php?id={$id}";

            TScript::create("window.open('{$url}', '_blank');");

            //</autoCode>
        }
        catch (Exception $e) 
        {
            new TMessage('error', $e->getMessage());    
        }
    }
    public function onExportCsv($param = null) 
    {
        try
        {
            $output = 'app/output/'.uniqid().'.csv';

            if ( (!file_exists($output) && is_writable(dirname($output))) OR is_writable($output))
            {
                $this->limit = 0;
                $objects = $this->onReload();

                if ($objects)
                {
                    $handler = fopen($output, 'w');
                    TTransaction::open(self::$database);

                    foreach ($objects as $object)
                    {
                        $row = [];
                        foreach ($this->datagrid->getColumns() as $column)
                        {
                            $column_name = $column->getName();

                            if (isset($object->$column_name))
                            {
                                $row[] = is_scalar($object->$column_name) ? $object->$column_name : '';
                            }
                            else if (method_exists($object, 'render'))
                            {
                                $column_name = (strpos((string)$column_name, '{') === FALSE) ? ( '{' . $column_name . '}') : $column_name;
                                $row[] = $object->render($column_name);
                            }
                        }

                        fputcsv($handler, $row);
                    }

                    fclose($handler);
                    TTransaction::close();
                }
                else
                {
                    throw new Exception(_t('No records found'));
                }

                TPage::openFile($output);
            }
            else
            {
                throw new Exception(_t('Permission denied') . ': ' . $output);
            }
        }
        catch (Exception $e) // in case of exception
        {
            new TMessage('error', $e->getMessage()); // shows the exception error message
        }
    }
    public function onExportXls($param = null) 
    {
        try
        {
            $output = 'app/output/'.uniqid().'.xls';

            if ( (!file_exists($output) && is_writable(dirname($output))) OR is_writable($output))
            {
                $widths = [];
                $titles = [];

                foreach ($this->datagrid->getColumns() as $column)
                {
                    $titles[] = $column->getLabel();
                    $width    = 100;

                    if (is_null($column->getWidth()))
                    {
                        $width = 100;
                    }
                    else if (strpos((string)$column->getWidth(), '%') !== false)
                    {
                        $width = ((int) $column->getWidth()) * 5;
                    }
                    else if (is_numeric($column->getWidth()))
                    {
                        $width = $column->getWidth();
                    }

                    $widths[] = $width;
                }

                $table = new \TTableWriterXLS($widths);
                $table->addStyle('title',  'Helvetica', '10', 'B', '#ffffff', '#617FC3');
                $table->addStyle('data',   'Helvetica', '10', '',  '#000000', '#FFFFFF', 'LR');

                $table->addRow();

                foreach ($titles as $title)
                {
                    $table->addCell($title, 'center', 'title');
                }

                $this->limit = 0;
                $objects = $this->onReload();

                TTransaction::open(self::$database);
                if ($objects)
                {
                    foreach ($objects as $object)
                    {
                        $table->addRow();
                        foreach ($this->datagrid->getColumns() as $column)
                        {
                            $column_name = $column->getName();
                            $value = '';
                            if (isset($object->$column_name))
                            {
                                $value = is_scalar($object->$column_name) ? $object->$column_name : '';
                            }
                            else if (method_exists($object, 'render'))
                            {
                                $column_name = (strpos((string)$column_name, '{') === FALSE) ? ( '{' . $column_name . '}') : $column_name;
                                $value = $object->render($column_name);
                            }

                            $transformer = $column->getTransformer();
                            if ($transformer)
                            {
                                $value = strip_tags((string)call_user_func($transformer, $value, $object, null));
                            }

                            $table->addCell($value, 'center', 'data');
                        }
                    }
                }
                $table->save($output);
                TTransaction::close();

                TPage::openFile($output);
            }
            else
            {
                throw new Exception(_t('Permission denied') . ': ' . $output);
            }
        }
        catch (Exception $e) // in case of exception
        {
            new TMessage('error', $e->getMessage()); // shows the exception error message
        }
    }
    public function onExportPdf($param = null) 
    {
        try
        {
            $output = 'app/output/'.uniqid().'.pdf';

            if ( (!file_exists($output) && is_writable(dirname($output))) OR is_writable($output))
            {
                $this->limit = 0;
                $this->datagrid->prepareForPrinting();
                $this->onReload();

                $html = clone $this->datagrid;
                $contents = file_get_contents('app/resources/styles-print.html') . $html->getContents();

                $dompdf = new \Dompdf\Dompdf;
                $dompdf->loadHtml($contents);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();

                file_put_contents($output, $dompdf->output());

                $window = TWindow::create('PDF', 0.8, 0.8);
                $object = new TElement('iframe');
                $object->src  = $output;
                $object->type  = 'application/pdf';
                $object->style = "width: 100%; height:calc(100% - 10px)";

                $window->add($object);
                $window->show();
            }
            else
            {
                throw new Exception(_t('Permission denied') . ': ' . $output);
            }
        }
        catch (Exception $e) // in case of exception
        {
            new TMessage('error', $e->getMessage()); // shows the exception error message
        }
    }
    public function onExportXml($param = null) 
    {
        try
        {
            $output = 'app/output/'.uniqid().'.xml';

            if ( (!file_exists($output) && is_writable(dirname($output))) OR is_writable($output))
            {
                $this->limit = 0;
                $objects = $this->onReload();

                if ($objects)
                {
                    TTransaction::open(self::$database);

                    $dom = new DOMDocument('1.0', 'UTF-8');
                    $dom->{'formatOutput'} = true;
                    $dataset = $dom->appendChild( $dom->createElement('dataset') );

                    foreach ($objects as $object)
                    {
                        $row = $dataset->appendChild( $dom->createElement( self::$activeRecord ) );

                        foreach ($this->datagrid->getColumns() as $column)
                        {
                            $column_name = $column->getName();
                            $column_name_raw = str_replace(['(','{','->', '-','>','}',')', ' '], ['','','_','','','','','_'], $column_name);

                            if (isset($object->$column_name))
                            {
                                $value = is_scalar($object->$column_name) ? $object->$column_name : '';
                                $row->appendChild($dom->createElement($column_name_raw, $value)); 
                            }
                            else if (method_exists($object, 'render'))
                            {
                                $column_name = (strpos((string)$column_name, '{') === FALSE) ? ( '{' . $column_name . '}') : $column_name;
                                $value = $object->render($column_name);
                                $row->appendChild($dom->createElement($column_name_raw, $value));
                            }
                        }
                    }

                    $dom->save($output);

                    TTransaction::close();
                }
                else
                {
                    throw new Exception(_t('No records found'));
                }

                TPage::openFile($output);
            }
            else
            {
                throw new Exception(_t('Permission denied') . ': ' . $output);
            }
        }
        catch (Exception $e) // in case of exception
        {
            new TMessage('error', $e->getMessage()); // shows the exception error message
            TTransaction::rollback(); // undo all pending operations
        }
    }

    /**
     * Register the filter in the session
     */
    public function onSearch($param = null)
    {
        $data = $this->form->getData();
        $filters = [];

        TSession::setValue(__CLASS__.'_filter_data', NULL);
        TSession::setValue(__CLASS__.'_filters', NULL);

        if (isset($data->clientes_id) AND ( (is_scalar($data->clientes_id) AND $data->clientes_id !== '') OR (is_array($data->clientes_id) AND (!empty($data->clientes_id)) )) )
        {

            $filters[] = new TFilter('clientes_id', '=', $data->clientes_id);// create the filter 
        }

        if (isset($data->filial) AND ( (is_scalar($data->filial) AND $data->filial !== '') OR (is_array($data->filial) AND (!empty($data->filial)) )) )
        {

            $filters[] = new TFilter('filial', 'like', "%{$data->filial}%");// create the filter 
        }

        if (isset($data->prefixo) AND ( (is_scalar($data->prefixo) AND $data->prefixo !== '') OR (is_array($data->prefixo) AND (!empty($data->prefixo)) )) )
        {

            $filters[] = new TFilter('prefixo', 'like', "%{$data->prefixo}%");// create the filter 
        }

        if (isset($data->numero) AND ( (is_scalar($data->numero) AND $data->numero !== '') OR (is_array($data->numero) AND (!empty($data->numero)) )) )
        {

            $filters[] = new TFilter('numero', 'like', "%{$data->numero}%");// create the filter 
        }

        if (isset($data->parcela) AND ( (is_scalar($data->parcela) AND $data->parcela !== '') OR (is_array($data->parcela) AND (!empty($data->parcela)) )) )
        {

            $filters[] = new TFilter('parcela', 'like', "%{$data->parcela}%");// create the filter 
        }

        if (isset($data->tipo) AND ( (is_scalar($data->tipo) AND $data->tipo !== '') OR (is_array($data->tipo) AND (!empty($data->tipo)) )) )
        {

            $filters[] = new TFilter('tipo', 'like', "%{$data->tipo}%");// create the filter 
        }

        if (isset($data->coderp) AND ( (is_scalar($data->coderp) AND $data->coderp !== '') OR (is_array($data->coderp) AND (!empty($data->coderp)) )) )
        {

            $filters[] = new TFilter('coderp', 'like', "%{$data->coderp}%");// create the filter 
        }

        if (isset($data->nome) AND ( (is_scalar($data->nome) AND $data->nome !== '') OR (is_array($data->nome) AND (!empty($data->nome)) )) )
        {

            $filters[] = new TFilter('nome', 'like', "%{$data->nome}%");// create the filter 
        }

        if (isset($data->emissao) AND ( (is_scalar($data->emissao) AND $data->emissao !== '') OR (is_array($data->emissao) AND (!empty($data->emissao)) )) )
        {

            $filters[] = new TFilter('emissao', '=', $data->emissao);// create the filter 
        }

        if (isset($data->vencimento) AND ( (is_scalar($data->vencimento) AND $data->vencimento !== '') OR (is_array($data->vencimento) AND (!empty($data->vencimento)) )) )
        {

            $filters[] = new TFilter('vencimento', '=', $data->vencimento);// create the filter 
        }

        // fill the form with data again
        $this->form->setData($data);

        // keep the search data in the session
        TSession::setValue(__CLASS__.'_filter_data', $data);
        TSession::setValue(__CLASS__.'_filters', $filters);

        $this->onReload(['offset' => 0, 'first_page' => 1]);
    }

    /**
     * Load the datagrid with data
     */
    public function onReload($param = NULL)
    {
        try
        {
            // open a transaction with database 'bolmolin'
            TTransaction::open(self::$database);

            // creates a repository for Boletos
            $repository = new TRepository(self::$activeRecord);

            $criteria = clone $this->filter_criteria;

            if (empty($param['order']))
            {
                $param['order'] = 'id';    
            }

            if (empty($param['direction']))
            {
                $param['direction'] = 'asc';
            }

            $criteria->setProperties($param); // order, offset
            $criteria->setProperty('limit', $this->limit);

            if($filters = TSession::getValue(__CLASS__.'_filters'))
            {
                foreach ($filters as $filter) 
                {
                    $criteria->add($filter);       
                }
            }

            // load the objects according to criteria
            $objects = $repository->load($criteria, FALSE);

            $this->datagrid->clear();
            if ($objects)
            {
                // iterate the collection of active records
                foreach ($objects as $object)
                {

                    $row = $this->datagrid->addItem($object);
                    $row->id = "row_{$object->id}";

                }
            }

            // reset the criteria for record count
            $criteria->resetProperties();
            $count= $repository->count($criteria);

            $this->pageNavigation->setCount($count); // count of records
            $this->pageNavigation->setProperties($param); // order, page
            $this->pageNavigation->setLimit($this->limit); // limit

            // close the transaction
            TTransaction::close();
            $this->loaded = true;

            return $objects;
        }
        catch (Exception $e) // in case of exception
        {
            // shows the exception error message
            new TMessage('error', $e->getMessage());
            // undo all pending operations
            TTransaction::rollback();
        }
    }

    public static function onExpandForm($param = null)
    {
        try
        {
            $startHidden = true;

            if(TSession::getValue('BoletosList_expand_start_hidden') === false)
            {
                TSession::setValue('BoletosList_expand_start_hidden', true);
            }
            elseif(TSession::getValue('BoletosList_expand_start_hidden') === true)
            {
                TSession::setValue('BoletosList_expand_start_hidden', false);
            }
            else
            {
                TSession::setValue('BoletosList_expand_start_hidden', !$startHidden);
            }

        }
        catch(Exception $e)
        {
            new TMessage('error', $e->getMessage());
        }
    }

    public function onShow($param = null)
    {

    }

    /**
     * method show()
     * Shows the page
     */
    public function show()
    {
        // check if the datagrid is already loaded
        if (!$this->loaded AND (!isset($_GET['method']) OR !(in_array($_GET['method'],  $this->showMethods))) )
        {
            if (func_num_args() > 0)
            {
                $this->onReload( func_get_arg(0) );
            }
            else
            {
                $this->onReload();
            }
        }
        parent::show();
    }

    public static function manageRow($id, $param = [])
    {
        $list = new self($param);

        $openTransaction = TTransaction::getDatabase() != self::$database ? true : false;

        if($openTransaction)
        {
            TTransaction::open(self::$database);    
        }

        $object = new Boletos($id);

        $row = $list->datagrid->addItem($object);
        $row->id = "row_{$object->id}";

        if($openTransaction)
        {
            TTransaction::close();    
        }

        TDataGrid::replaceRowById(__CLASS__.'_datagrid', $row->id, $row);
    }

}

