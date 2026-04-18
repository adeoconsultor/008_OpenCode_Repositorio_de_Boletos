<?php

class Notasfiscais extends TRecord
{
    const TABLENAME  = 'notasfiscais';
    const PRIMARYKEY = 'id';
    const IDPOLICY   =  'serial'; // {max, serial}

    const DELETEDAT  = 'deleted_at';
    const CREATEDAT  = 'created_at';
    const UPDATEDAT  = 'updated_at';

    private Clientes $clientes;

    

    /**
     * Constructor method
     */
    public function __construct($id = NULL, $callObjectLoad = TRUE)
    {
        parent::__construct($id, $callObjectLoad);
        parent::addAttribute('filial');
        parent::addAttribute('nfiscal');
        parent::addAttribute('serie');
        parent::addAttribute('datanfiscal');
        parent::addAttribute('valor');
        parent::addAttribute('clientes_id');
        parent::addAttribute('coderp');
        parent::addAttribute('nome');
        parent::addAttribute('cnpj');
        parent::addAttribute('xmldanfe');
        parent::addAttribute('danfe');
        parent::addAttribute('chverpsf2');
        parent::addAttribute('created_at');
        parent::addAttribute('unitcreated_at');
        parent::addAttribute('userdeleted_at');
        parent::addAttribute('userupdated_at');
        parent::addAttribute('usercreated_at');
        parent::addAttribute('updated_at');
        parent::addAttribute('deleted_at');
            
    }

    /**
     * Method set_clientes
     * Sample of usage: $var->clientes = $object;
     * @param $object Instance of Clientes
     */
    public function set_clientes(Clientes $object)
    {
        $this->clientes = $object;
        $this->clientes_id = $object->id;
    }

    /**
     * Method get_clientes
     * Sample of usage: $var->clientes->attribute;
     * @returns Clientes instance
     */
    public function get_clientes()
    {
    
        // loads the associated object
        if (empty($this->clientes))
            $this->clientes = new Clientes($this->clientes_id);
    
        // returns the associated object
        return $this->clientes;
    }

    
}

