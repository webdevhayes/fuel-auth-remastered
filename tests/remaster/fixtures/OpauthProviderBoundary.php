<?php
/** Local implementation of the third-party Opauth boundary; never runs strategies. */
class Opauth
{
    public array $config;
    public bool $autorun;
    public array $validated=[];
    public function __construct(array $config,$autorun=true){$this->config=$config;$this->autorun=$autorun;}
    public function validate($hash,$timestamp,$signature,&$reason){
        $this->validated=[$hash,$timestamp,$signature];
        if($signature!=='valid-signature'){$reason='fixture signature rejected';return false;}
        return true;
    }
}
