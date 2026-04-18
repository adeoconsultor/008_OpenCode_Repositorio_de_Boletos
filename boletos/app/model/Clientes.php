<?php

class Clientes extends TRecord
{
    const TABLENAME  = 'clientes';
    const PRIMARYKEY = 'id';
    const IDPOLICY   =  'serial'; // {max, serial}

    const DELETEDAT  = 'deleted_at';
    const CREATEDAT  = 'created_at';
    const UPDATEDAT  = 'updated_at';

    private SystemUsers $system_users;

    

    /**
     * Constructor method
     */
    public function __construct($id = NULL, $callObjectLoad = TRUE)
    {
        parent::__construct($id, $callObjectLoad);
        parent::addAttribute('system_users_id');
        parent::addAttribute('cnpj');
        parent::addAttribute('nome');
        parent::addAttribute('nome_fantasia');
        parent::addAttribute('email');
        parent::addAttribute('email_boleto');
        parent::addAttribute('endereco');
        parent::addAttribute('estado');
        parent::addAttribute('municipio');
        parent::addAttribute('senha_hash');
        parent::addAttribute('primeiro_acesso');
        parent::addAttribute('coderp');
        parent::addAttribute('status');
        parent::addAttribute('created_at');
        parent::addAttribute('unitcreated_at');
        parent::addAttribute('userdeleted_at');
        parent::addAttribute('userupdated_at');
        parent::addAttribute('usercreated_at');
        parent::addAttribute('updated_at');
        parent::addAttribute('deleted_at');
            
    }

    /**
     * Method set_system_users
     * Sample of usage: $var->system_users = $object;
     * @param $object Instance of SystemUsers
     */
    public function set_system_users(SystemUsers $object)
    {
        $this->system_users = $object;
        $this->system_users_id = $object->id;
    }

    /**
     * Method get_system_users
     * Sample of usage: $var->system_users->attribute;
     * @returns SystemUsers instance
     */
    public function get_system_users()
    {
    
        // loads the associated object
        if (empty($this->system_users))
            $this->system_users = new SystemUsers($this->system_users_id);
    
        // returns the associated object
        return $this->system_users;
    }

    /**
     * Method getBoletoss
     */
    public function getBoletoss()
    {
        $criteria = new TCriteria;
        $criteria->add(new TFilter('clientes_id', '=', $this->id));
        return Boletos::getObjects( $criteria );
    }
    /**
     * Method getNotasfiscaiss
     */
    public function getNotasfiscaiss()
    {
        $criteria = new TCriteria;
        $criteria->add(new TFilter('clientes_id', '=', $this->id));
        return Notasfiscais::getObjects( $criteria );
    }

    public function set_boletos_clientes_to_string($boletos_clientes_to_string)
    {
        if(is_array($boletos_clientes_to_string))
        {
            $values = Clientes::where('id', 'in', $boletos_clientes_to_string)->getIndexedArray('cnpj', 'cnpj');
            $this->boletos_clientes_to_string = implode(', ', $values);
        }
        else
        {
            $this->boletos_clientes_to_string = $boletos_clientes_to_string;
        }

        $this->vdata['boletos_clientes_to_string'] = $this->boletos_clientes_to_string;
    }

    public function get_boletos_clientes_to_string()
    {
        if(!empty($this->boletos_clientes_to_string))
        {
            return $this->boletos_clientes_to_string;
        }
    
        $values = Boletos::where('clientes_id', '=', $this->id)->getIndexedArray('clientes_id','{clientes->cnpj}');
        return implode(', ', $values);
    }

    public function set_notasfiscais_clientes_to_string($notasfiscais_clientes_to_string)
    {
        if(is_array($notasfiscais_clientes_to_string))
        {
            $values = Clientes::where('id', 'in', $notasfiscais_clientes_to_string)->getIndexedArray('cnpj', 'cnpj');
            $this->notasfiscais_clientes_to_string = implode(', ', $values);
        }
        else
        {
            $this->notasfiscais_clientes_to_string = $notasfiscais_clientes_to_string;
        }

        $this->vdata['notasfiscais_clientes_to_string'] = $this->notasfiscais_clientes_to_string;
    }

    public function get_notasfiscais_clientes_to_string()
    {
        if(!empty($this->notasfiscais_clientes_to_string))
        {
            return $this->notasfiscais_clientes_to_string;
        }
    
        $values = Notasfiscais::where('clientes_id', '=', $this->id)->getIndexedArray('clientes_id','{clientes->cnpj}');
        return implode(', ', $values);
    }

    /**
     * Method onBeforeDelete
     */
    public function onBeforeDelete()
    {
            

        if(Boletos::where('clientes_id', '=', $this->id)->first())
        {
            throw new Exception("Não é possível deletar este registro pois ele está sendo utilizado em outra parte do sistema");
        }
    
        if(Notasfiscais::where('clientes_id', '=', $this->id)->first())
        {
            throw new Exception("Não é possível deletar este registro pois ele está sendo utilizado em outra parte do sistema");
        }
    
    }

    
}

