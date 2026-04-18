<?php

class BoletosForm extends TPage
{
    protected BootstrapFormBuilder $form;
    private $formFields = [];
    private static $database = 'bolmolin';
    private static $activeRecord = 'Boletos';
    private static $primaryKey = 'id';
    private static $formName = 'form_BoletosForm';

    /**
     * Form constructor
     * @param $param Request
     */
    public function __construct( $param )
    {
        parent::__construct();

        if(!empty($param['target_container']))
        {
            $this->adianti_target_container = $param['target_container'];
        }

        // creates the form
        $this->form = new BootstrapFormBuilder(self::$formName);
        // define the form title
        $this->form->setFormTitle("Cadastro de boletos");

        $criteria_clientes_id = new TCriteria();

        $id = new TEntry('id');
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
        $valor = new TNumeric('valor', '2', ',', '.' );
        $nosso_numero = new TEntry('nosso_numero');
        $linha_digitavel = new TEntry('linha_digitavel');
        $cod_barras = new TEntry('cod_barras');
        $baixado_em = new TDate('baixado_em');
        $situacao = new TCombo('situacao');

        $clientes_id->addValidation("ID Cliente", new TRequiredValidator()); 

        $situacao->addItems(["A"=>" Aberto","V"=>" Vencido","F"=>" Fechado"]);
        $situacao->enableSearch();
        $clientes_id->enableSearch();

        $emissao->setMask('dd/mm/yyyy');
        $vencimento->setMask('dd/mm/yyyy');
        $baixado_em->setMask('dd/mm/yyyy');

        $emissao->setDatabaseMask('yyyy-mm-dd');
        $vencimento->setDatabaseMask('yyyy-mm-dd');
        $baixado_em->setDatabaseMask('yyyy-mm-dd');

        $tipo->setMaxLength(3);
        $filial->setMaxLength(2);
        $numero->setMaxLength(9);
        $valor->setMaxLength(19);
        $prefixo->setMaxLength(3);
        $parcela->setMaxLength(3);

        $id->setSize('100%');
        $tipo->setSize('100%');
        $nome->setSize('100%');
        $valor->setSize('100%');
        $filial->setSize('100%');
        $numero->setSize('100%');
        $coderp->setSize('100%');
        $prefixo->setSize('100%');
        $parcela->setSize('100%');
        $emissao->setSize('100%');
        $situacao->setSize('100%');
        $vencimento->setSize('100%');
        $cod_barras->setSize('100%');
        $baixado_em->setSize('100%');
        $clientes_id->setSize('100%');
        $nosso_numero->setSize('100%');
        $linha_digitavel->setSize('100%');

        $id->setEditable(false);
        $tipo->setEditable(false);
        $nome->setEditable(false);
        $valor->setEditable(false);
        $filial->setEditable(false);
        $numero->setEditable(false);
        $coderp->setEditable(false);
        $prefixo->setEditable(false);
        $parcela->setEditable(false);
        $emissao->setEditable(false);
        $situacao->setEditable(false);
        $vencimento->setEditable(false);
        $cod_barras->setEditable(false);
        $baixado_em->setEditable(false);
        $clientes_id->setEditable(false);
        $nosso_numero->setEditable(false);
        $linha_digitavel->setEditable(false);

        $row1 = $this->form->addFields([new TLabel("Id:", null, '14px', null, '100%'),$id],[new TLabel("ID Cliente:", '#ff0000', '14px', null, '100%'),$clientes_id]);
        $row1->layout = ['col-sm-6','col-sm-6'];

        $row2 = $this->form->addFields([new TLabel("Filial:", null, '14px', null, '100%'),$filial],[new TLabel("Prefixo:", null, '14px', null, '100%'),$prefixo]);
        $row2->layout = ['col-sm-6','col-sm-6'];

        $row3 = $this->form->addFields([new TLabel("Numero:", null, '14px', null, '100%'),$numero],[new TLabel("Parcela:", null, '14px', null, '100%'),$parcela]);
        $row3->layout = ['col-sm-6','col-sm-6'];

        $row4 = $this->form->addFields([new TLabel("Tipo:", null, '14px', null, '100%'),$tipo],[new TLabel("Cod + LJ Erp:", null, '14px', null),$coderp]);
        $row4->layout = ['col-sm-6','col-sm-6'];

        $row5 = $this->form->addFields([new TLabel("Nome:", null, '14px', null),$nome]);
        $row5->layout = [' col-sm-12'];

        $row6 = $this->form->addFields([new TLabel("Emissão:", null, '14px', null, '100%'),$emissao],[new TLabel("Vencimento:", null, '14px', null, '100%'),$vencimento]);
        $row6->layout = ['col-sm-6','col-sm-6'];

        $row7 = $this->form->addFields([new TLabel("Valor:", null, '14px', null, '100%'),$valor],[new TLabel("Nosso Número:", null, '14px', null, '100%'),$nosso_numero]);
        $row7->layout = ['col-sm-6','col-sm-6'];

        $row8 = $this->form->addFields([new TLabel("Linha Digitavel:", null, '14px', null, '100%'),$linha_digitavel],[new TLabel("Cód. Barras:", null, '14px', null, '100%'),$cod_barras]);
        $row8->layout = ['col-sm-6','col-sm-6'];

        $row9 = $this->form->addFields([new TLabel("Dt. Baixa:", null, '14px', null, '100%'),$baixado_em],[new TLabel("Situação:", null, '14px', null, '100%'),$situacao]);
        $row9->layout = ['col-sm-6','col-sm-6'];

        // create the form actions
        $btn_onshow = $this->form->addAction("Voltar", new TAction(['BoletosList', 'onShow']), 'fas:arrow-left #FFFFFF');
        $this->btn_onshow = $btn_onshow;
        $btn_onshow->addStyleClass('btn-primary'); 

        parent::setTargetContainer('adianti_right_panel');

        $btnClose = new TButton('closeCurtain');
        $btnClose->class = 'btn btn-sm btn-default';
        $btnClose->style = 'margin-right:10px;';
        $btnClose->onClick = "Template.closeRightPanel();";
        $btnClose->setLabel("Fechar");
        $btnClose->setImage('fas:times');

        $this->form->addHeaderWidget($btnClose);

        parent::add($this->form);

    }

    public function onEdit( $param )
    {
        try
        {
            if (isset($param['key']))
            {
                $key = $param['key'];  // get the parameter $key
                TTransaction::open(self::$database); // open a transaction

                $object = new Boletos($key); // instantiates the Active Record 

                $this->form->setData($object); // fill the form 

                TTransaction::close(); // close the transaction 
            }
            else
            {
                $this->form->clear();
            }
        }
        catch (Exception $e) // in case of exception
        {
            new TMessage('error', $e->getMessage()); // shows the exception error message
            TTransaction::rollback(); // undo all pending operations
        }
    }

    /**
     * Clear form data
     * @param $param Request
     */
    public function onClear( $param )
    {
        $this->form->clear(true);

    }

    public function onShow($param = null)
    {

    } 

    public static function getFormName()
    {
        return self::$formName;
    }

}

