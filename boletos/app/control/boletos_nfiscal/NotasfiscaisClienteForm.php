<?php

class NotasfiscaisClienteForm extends TPage
{
    protected BootstrapFormBuilder $form;
    private $formFields = [];
    private static $database = 'bolmolin';
    private static $activeRecord = 'Notasfiscais';
    private static $primaryKey = 'id';
    private static $formName = 'form_NotasfiscaisClienteForm';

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
        $this->form->setFormTitle("Visualizar Nota Fiscal");

        $criteria_clientes_id = new TCriteria();

        $id          = new TEntry('id');
        $filial      = new TEntry('filial');
        $nfiscal     = new TEntry('nfiscal');
        $serie       = new TEntry('serie');
        $datanfiscal = new TDate('datanfiscal');
        $valor       = new TNumeric('valor', '2', ',', '.');
        $clientes_id = new TDBCombo('clientes_id', 'bolmolin', 'Clientes', 'id', '{cnpj}', 'cnpj asc', $criteria_clientes_id);
        $coderp      = new TEntry('coderp');
        $nome        = new TEntry('nome');
        $cnpj        = new TEntry('cnpj');

        $datanfiscal->setMask('dd/mm/yyyy');
        $datanfiscal->setDatabaseMask('yyyy-mm-dd');
        $clientes_id->enableSearch();

        $id->setSize('100%');
        $filial->setSize('100%');
        $nfiscal->setSize('100%');
        $serie->setSize('100%');
        $datanfiscal->setSize('100%');
        $valor->setSize('100%');
        $clientes_id->setSize('100%');
        $coderp->setSize('100%');
        $nome->setSize('100%');
        $cnpj->setSize('100%');

        // todos os campos somente leitura
        $id->setEditable(false);
        $filial->setEditable(false);
        $nfiscal->setEditable(false);
        $serie->setEditable(false);
        $datanfiscal->setEditable(false);
        $valor->setEditable(false);
        $clientes_id->setEditable(false);
        $coderp->setEditable(false);
        $nome->setEditable(false);
        $cnpj->setEditable(false);

        $row1 = $this->form->addFields([new TLabel("Id:", null, '14px', null, '100%'), $id], [new TLabel("Filial:", null, '14px', null, '100%'), $filial]);
        $row1->layout = ['col-sm-6', 'col-sm-6'];

        $row2 = $this->form->addFields([new TLabel("Nota Fiscal:", null, '14px', null, '100%'), $nfiscal], [new TLabel("Série:", null, '14px', null, '100%'), $serie]);
        $row2->layout = ['col-sm-6', 'col-sm-6'];

        $row3 = $this->form->addFields([new TLabel("Dt. Emissão:", null, '14px', null, '100%'), $datanfiscal], [new TLabel("Valor:", null, '14px', null, '100%'), $valor]);
        $row3->layout = ['col-sm-6', 'col-sm-6'];

        $row4 = $this->form->addFields([new TLabel("ID Cliente:", null, '14px', null, '100%'), $clientes_id], [new TLabel("Cod + LJ:", null, '14px', null, '100%'), $coderp]);
        $row4->layout = ['col-sm-6', 'col-sm-6'];

        $row5 = $this->form->addFields([new TLabel("Nome:", null, '14px', null, '100%'), $nome]);
        $row5->layout = ['col-sm-12'];

        $row6 = $this->form->addFields([new TLabel("CNPJ:", null, '14px', null, '100%'), $cnpj]);
        $row6->layout = ['col-sm-12'];

        // create the form actions
        $btn_onshow = $this->form->addAction("Voltar", new TAction(['NotasfiscaisClienteList', 'onShow']), 'fas:arrow-left #000000');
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
                $key = $param['key'];
                TTransaction::open(self::$database);

                $object = new Notasfiscais($key);

                $this->form->setData($object);

                TTransaction::close();
            }
            else
            {
                $this->form->clear();
            }
        }
        catch (Exception $e)
        {
            new TMessage('error', $e->getMessage());
            TTransaction::rollback();
        }
    }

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
