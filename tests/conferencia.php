<?php
require dirname(__DIR__).'/addons/rel_caixa/conferencia_lib.php';
function conference_check($ok,$label){if(!$ok)throw new RuntimeException($label);}
conference_check(rc_conference_history_ids('Recebimento do TÍTULO: 123; titulo 456')===array(123,456),'Acentos, maiúsculas e múltiplos IDs');
conference_check(rc_conference_history_ids('titulo: 1234')===array(1234),'Não confundir prefixos de IDs');
conference_check(rc_conference_history_ids('Lançamento manual')===array(),'Manual sem vínculo');
conference_check(rc_conference_history_ids('titulo 00123')===array(),'Preserva comparação literal do identificador');
if(!defined('MYSQLI_ASSOC'))define('MYSQLI_ASSOC',1);if(!defined('MYSQLI_USE_RESULT'))define('MYSQLI_USE_RESULT',1);
class ConferenceResult {public $rows,$i=0,$freed=false;function __construct($rows){$this->rows=$rows;}function fetch_all($mode){return $this->rows;}function fetch_assoc(){return $this->i<count($this->rows)?$this->rows[$this->i++]:null;}function free(){$this->freed=true;}}
class ConferenceDb {public $calls=array(),$cash,$paid;function __construct($titles,$history){$this->paid=new ConferenceResult($titles);$this->cash=new ConferenceResult($history);}function query($sql,$mode=null){$this->calls[]=array($sql,$mode);return count($this->calls)===1?$this->paid:$this->cash;}}
$titles=array(array('id'=>12,'login'=>'a','valorpag'=>'10.00'),array('id'=>123,'login'=>'b','valorpag'=>'20.00'),array('id'=>456,'login'=>'c','valorpag'=>'30.00'));
$db=new ConferenceDb($titles,array(array('history'=>'Recebimento do título 123 e titulo 456')));
$missing=rc_conference_missing($db,'2026-12-06','2026-12-13');
conference_check($missing===array($titles[0]),'Preserva IDs ausentes e valores');
conference_check(count($db->calls)===2&&$db->cash->freed,'Duas consultas, cursor liberado');
conference_check(strpos($db->calls[1][0],'data')===false&&strpos($db->calls[1][0],'entrada > 0')!==false,'Vínculos em qualquer data, só entradas positivas');
conference_check($db->calls[1][1]===MYSQLI_USE_RESULT,'Leitura de histórico sem buffer completo');
$db=new ConferenceDb(array(),array());conference_check(rc_conference_missing($db,'2026-12-06','2026-12-13')===array()&&count($db->calls)===1,'Sem pagos não varre caixa');
try{rc_conference_missing($db,"2026-12-06' OR 1=1",'2026-12-13');throw new RuntimeException('Aceitou data inválida');}catch(InvalidArgumentException $expected){}
$db=new ConferenceDb($titles,array(array('history'=>"título \xff")));try{rc_conference_missing($db,'2026-12-06','2026-12-13');throw new Exception('Aceitou histórico inválido');}catch(RuntimeException $expected){conference_check($db->cash->freed,'Libera cursor em falhas');}
echo "OK: conferência linear, IDs, múltiplos vínculos, datas, valores e memória limitada.\n";
