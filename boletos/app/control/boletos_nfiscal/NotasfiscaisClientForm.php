<?php

class NotasfiscaisClientForm extends TPage
{
    protected BootstrapFormBuilder $form;
    private $formFields = [];
    private static $database = 'bolmolin';
    private static $activeRecord = 'Notasfiscais';
    private static $primaryKey = 'id';
    private static $formName = 'form_NotasfiscaisForm';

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
        $this->form->setFormTitle("Nota Fiscal");

        $criteria_clientes_id = new TCriteria();

        $id = new TEntry('id');
        $filial = new TEntry('filial');
        $nfiscal = new TEntry('nfiscal');
        $serie = new TEntry('serie');
        $datanfiscal = new TDate('datanfiscal');
        $valor = new TNumeric('valor', '2', ',', '.' );
        $clientes_id = new TDBCombo('clientes_id', 'bolmolin', 'Clientes', 'id', '{cnpj}','cnpj asc' , $criteria_clientes_id );
        $coderp = new TEntry('coderp');
        $nome = new TEntry('nome');
        $cnpj = new TEntry('cnpj');

        $clientes_id->addValidation("Clientes id", new TRequiredValidator()); 

        $id->setEditable(false);
        $filial->setMaxLength(2);
        $datanfiscal->setMask('dd/mm/yyyy');
        $datanfiscal->setDatabaseMask('yyyy-mm-dd');
        $clientes_id->enableSearch();
        $id->setSize('100%');
        $nome->setSize('100%');
        $cnpj->setSize('100%');
        $serie->setSize('100%');
        $valor->setSize('100%');
        $filial->setSize('100%');
        $coderp->setSize('100%');
        $nfiscal->setSize('100%');
        $datanfiscal->setSize('100%');
        $clientes_id->setSize('100%');

        $row1 = $this->form->addFields([new TLabel("Id:", null, '14px', null)],[$id],[new TLabel("Filial:", null, '14px', null)],[$filial]);
        $row2 = $this->form->addFields([new TLabel("Nota Fiscal:", null, '14px', null)],[$nfiscal],[new TLabel("Serie:", null, '14px', null)],[$serie]);
        $row3 = $this->form->addFields([new TLabel("Dt. NFiscal:", null, '14px', null)],[$datanfiscal],[new TLabel("Valor:", null, '14px', null)],[$valor]);
        $row4 = $this->form->addFields([new TLabel("Clientes id:", '#ff0000', '14px', null)],[$clientes_id],[new TLabel("Cod + LJ:", null, '14px', null)],[$coderp]);
        $row5 = $this->form->addFields([new TLabel("Nome:", null, '14px', null)],[$nome],[new TLabel("CNPJ:", null, '14px', null)],[$cnpj]);

        // create the form actions
        $btn_onshow = $this->form->addAction("Voltar", new TAction(['NotasfiscaisList', 'onShow']), 'fas:arrow-left #000000');
        $this->btn_onshow = $btn_onshow;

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

                $object = new Notasfiscais($key); // instantiates the Active Record 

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

