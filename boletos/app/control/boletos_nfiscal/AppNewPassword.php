<?php

class AppNewPassword extends TPage
{
    protected $form;
    private $formFields = [];
    private static $database = '';
    private static $activeRecord = '';
    private static $primaryKey = '';
    private static $formName = 'form_AppNewPassword';

    /**
     * Form constructor
     * @param $param Request
     */
    public function __construct( $param = null)
    {
        parent::__construct();

        if(!empty($param['target_container']))
        {
            $this->adianti_target_container = $param['target_container'];
        }

        // creates the form
        $this->form = new BootstrapFormBuilder(self::$formName);
        // define the form title
        $this->form->setFormTitle("Alteração de Senha de Acesso (Obrigatório).");


        $NovaSenha = new TPassword('NovaSenha');
        $ConfirmarSenha = new TPassword('ConfirmarSenha');

        $NovaSenha->addValidation("Informe sua nova senha", new TRequiredValidator()); 
        $ConfirmarSenha->addValidation("Confirme sua nova senha", new TRequiredValidator()); 

        $NovaSenha->setSize('70%');
        $ConfirmarSenha->setSize('70%');


        $row1 = $this->form->addFields([new TLabel("Nova Senha:", null, '14px', 'B')],[$NovaSenha]);
        $row2 = $this->form->addFields([new TLabel("Confirmar Senha:", null, '14px', 'B')],[$ConfirmarSenha]);

        // create the form actions
        $btn_onconfirmar = $this->form->addAction("Confirmar", new TAction([$this, 'onConfirmar']), 'fas:save #ffffff');
        $this->btn_onconfirmar = $btn_onconfirmar;
        $btn_onconfirmar->addStyleClass('btn-danger'); 

        $btn_oncancelar = $this->form->addAction("Cancelar", new TAction([$this, 'onCancelar']), 'fas:door-closed #ffffff');
        $this->btn_oncancelar = $btn_oncancelar;
        $btn_oncancelar->addStyleClass('btn-primary'); 

        // vertical box container
        $container = new TVBox;
        $container->style = 'width: 100%';
        $container->class = 'form-container';
        if(empty($param['target_container']))
        {
            $container->add(TBreadCrumb::create(["Boletos / NFiscal","AppNewPassword"]));
        }
        $container->add($this->form);

        parent::add($container);

    }

    public function onConfirmar($param = null) 
    {
        try
        {

            if (empty($param['NovaSenha']))
            {
                throw new Exception('Nova Senha vazia');
            }

            if( $param['NovaSenha'] !== $param['ConfirmarSenha'] )
            {
                throw new Exception(_t('The passwords do not match'));
            }

            $lPassWord = false;
            $login = TSession::getValue('login');

            TTransaction::open('permission');
            $user  = SystemUsers::newFromLogin($login);

            if ($user instanceof SystemUsers)
            {
                if ($user->active == 'N')
                {
                    throw new Exception(_t('Inactive user'));
                }
                else
                {
                    $user->password = password_hash($param['NovaSenha'], PASSWORD_DEFAULT);
                    $user->store();
                    $lPassWord = true;
                    //new TMessage('info', _t('The password has been changed'));
                }
            }
            TTransaction::close();

            if ($lPassWord) {

                // Código gerado pelo snippet: "Conexão com banco de dados"
                TTransaction::open('bolmolin');

                $_UserId = TSession::getValue('userid');

                $cliente = Clientes::where('system_users_id', '=', $_UserId)->first();

                if($cliente)
                {
                    $cliente->primeiro_acesso = 'N';
                    $cliente->store();    
                }

                TTransaction::close();
                // -----

                // To define an action to be executed on the message close event:
                $messageAction = new TAction(['BoletosClienteList', 'onShow']);

                new TMessage('info', _t('The password has been changed'), $messageAction); 
            }

        }
        catch (Exception $e)
        {
            new TMessage('error', $e->getMessage());
        }
    }
    public function onCancelar($param = null) 
    {
        try 
        {
            //code here

        }
        catch (Exception $e) 
        {
            new TMessage('error', $e->getMessage());    
        }
    }

    public function onShow($param = null)
    {               

    } 

}

