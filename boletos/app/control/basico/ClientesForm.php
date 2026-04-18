<?php

class ClientesForm extends TPage
{
    protected BootstrapFormBuilder $form;
    private $formFields = [];
    private static $database = 'bolmolin';
    private static $activeRecord = 'Clientes';
    private static $primaryKey = 'id';
    private static $formName = 'form_ClientesForm';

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
        $this->form->setFormTitle("Cadastro de clientes");

        $criteria_system_users_id = new TCriteria();

        $filterVar = 1;
        $criteria_system_users_id->add(new TFilter('system_unit_id', '<>', $filterVar)); 

        $id = new TEntry('id');
        $system_users_id = new TDBUniqueSearch('system_users_id', 'bolmolin', 'SystemUsers', 'id', 'name','name asc' , $criteria_system_users_id );
        $cnpj = new TEntry('cnpj');
        $nome = new TEntry('nome');
        $nome_fantasia = new TEntry('nome_fantasia');
        $coderp = new TEntry('coderp');
        $endereco = new TEntry('endereco');
        $estado = new TEntry('estado');
        $municipio = new TEntry('municipio');
        $email = new TEntry('email');
        $email_boleto = new TEntry('email_boleto');
        $status = new TCombo('status');
        $senha_hash = new TPassword('senha_hash');


        $id->setEditable(false);
        $system_users_id->setMinLength(2);
        $system_users_id->setMask('{id} {name}');
        $status->addItems(["A"=>"Ativo","I"=>"Inativo"]);
        $status->setValue('A');
        $status->enableSearch();
        $cnpj->setMaxLength(14);
        $estado->setMaxLength(2);

        $id->setSize('100%');
        $cnpj->setSize('100%');
        $nome->setSize('100%');
        $email->setSize('100%');
        $coderp->setSize('100%');
        $estado->setSize('100%');
        $status->setSize('100%');
        $endereco->setSize('100%');
        $municipio->setSize('100%');
        $senha_hash->setSize('100%');
        $email_boleto->setSize('100%');
        $nome_fantasia->setSize('100%');
        $system_users_id->setSize('100%');

        $row1 = $this->form->addFields([new TLabel("Id:", null, '14px', null, '100%'),$id],[new TLabel("User Id:", null, '14px', null),$system_users_id]);
        $row1->layout = ['col-sm-6','col-sm-6'];

        $row2 = $this->form->addFields([new TLabel("CNPJ/CPF:", null, '14px', null, '100%'),$cnpj],[new TLabel("Nome :", null, '14px', null, '100%'),$nome]);
        $row2->layout = ['col-sm-6','col-sm-6'];

        $row3 = $this->form->addFields([new TLabel("Fantasia:", null, '14px', null, '100%'),$nome_fantasia],[new TLabel("Cod + LJ ERP:", null, '14px', null, '100%'),$coderp]);
        $row3->layout = ['col-sm-6','col-sm-6'];

        $row4 = $this->form->addFields([new TLabel("Endereço:", null, '14px', null, '100%'),$endereco]);
        $row4->layout = [' col-sm-12'];

        $row5 = $this->form->addFields([new TLabel("Estado:", null, '14px', null, '100%'),$estado],[new TLabel("Municipio:", null, '14px', null, '100%'),$municipio]);
        $row5->layout = ['col-sm-6','col-sm-6'];

        $row6 = $this->form->addFields([new TLabel("E-mail:", null, '14px', null, '100%'),$email],[new TLabel("E-mail Boleto:", null, '14px', null, '100%'),$email_boleto]);
        $row6->layout = ['col-sm-6','col-sm-6'];

        $row7 = $this->form->addFields([new TLabel("Status:", null, '14px', null, '100%'),$status],[new TLabel("Senha:", null, '14px', null, '100%'),$senha_hash]);
        $row7->layout = ['col-sm-6','col-sm-6'];

        // create the form actions
        $btn_onsave = $this->form->addAction("Salvar", new TAction([$this, 'onSave']), 'fas:save #ffffff');
        $this->btn_onsave = $btn_onsave;
        $btn_onsave->addStyleClass('btn-primary'); 

        $btn_onclear = $this->form->addAction("Limpar formulário", new TAction([$this, 'onClear']), 'fas:eraser #dd5a43');
        $this->btn_onclear = $btn_onclear;

        $btn_onshow = $this->form->addAction("Voltar", new TAction(['ClientesList', 'onShow']), 'fas:arrow-left #000000');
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

    public function onSave($param = null) 
    {
        try
        {
            TTransaction::open(self::$database); // open a transaction

            $messageAction = null;

            $this->form->validate(); // validate form data

            $object = new Clientes(); // create an empty object 

            $data = $this->form->getData(); // get form data as array
            $object->fromArray( (array) $data); // load the object with data

            $object->store(); // save the object 

            $loadPageParam = [];

            if(!empty($param['target_container']))
            {
                $loadPageParam['target_container'] = $param['target_container'];
            }

            // get the generated {PRIMARY_KEY}
            $data->id = $object->id; 

            $this->form->setData($data); // fill form data
            TTransaction::close(); // close the transaction

            TToast::show('success', "Registro salvo", 'topRight', 'far:check-circle');
            TApplication::loadPage('ClientesList', 'onShow', $loadPageParam); 

                        TScript::create("Template.closeRightPanel();"); 
        }
        catch (Exception $e) // in case of exception
        {

            new TMessage('error', $e->getMessage()); // shows the exception error message
            $this->form->setData( $this->form->getData() ); // keep form data
            TTransaction::rollback(); // undo all pending operations
        }
    }

    public function onEdit( $param )
    {
        try
        {
            if (isset($param['key']))
            {
                $key = $param['key'];  // get the parameter $key
                TTransaction::open(self::$database); // open a transaction

                $object = new Clientes($key); // instantiates the Active Record 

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

