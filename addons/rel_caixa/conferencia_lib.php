<?php
// Match receipts across the entire cash history once, instead of once per paid title.
// All amounts and period summaries remain owned by the existing conference code.
function rc_conference_history_ids($history) {
    $matched=preg_match_all('/t[ií]tulo[^0-9]{0,30}([0-9]+)/iu',(string)$history,$matches);
    if($matched===false)throw new RuntimeException('Histórico de caixa com codificação inválida.');
    $ids=array();foreach($matches[1] as $id)if((string)(int)$id===$id)$ids[(int)$id]=(int)$id;
    return array_values($ids);
}
function rc_conference_missing($db,$from,$until) {
    foreach(array($from,$until) as $date){
        $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$date);
        if(!$parsed||$parsed->format('Y-m-d')!==$date)throw new InvalidArgumentException('Período inválido.');
    }
    $paid=$db->query("SELECT l.id,l.login,l.valorpag FROM sis_lanc l WHERE l.status = 'pago' AND l.deltitulo = 0 AND l.datapag >= '$from' AND l.datapag < '$until'");
    if(!$paid)throw new RuntimeException('Não foi possível consultar títulos pagos.');
    $titles=$paid->fetch_all(MYSQLI_ASSOC);$paid->free();
    if(!$titles)return array();
    $pending=array();foreach($titles as $title)$pending[(int)$title['id']]=true;
    $pending=rc_conference_unmatched_ids($db,$pending);
    $missing=array();foreach($titles as $title)if(isset($pending[(int)$title['id']]))$missing[]=$title;
    return $missing;
}

function rc_conference_unmatched_ids($db,$pending) {
    // Binary result prevents connection charset conversion from undoing the UTF-8 conversion.
    // Streaming keeps memory bounded even on providers with years of cash entries.
    $cash=$db->query("SELECT CAST(CONVERT(historico USING utf8mb4) AS BINARY) AS history FROM sis_caixa WHERE entrada > 0 ORDER BY id DESC",MYSQLI_USE_RESULT);
    if(!$cash)throw new RuntimeException('Não foi possível consultar vínculos no caixa.');
    try {
        while($row=$cash->fetch_assoc()){
            foreach(rc_conference_history_ids($row['history']) as $id)unset($pending[$id]);
            if(!$pending)break;
        }
        if(!empty($db->errno))throw new RuntimeException('Leitura de vínculos interrompida.');
    } finally {$cash->free();}
    return $pending;
}
