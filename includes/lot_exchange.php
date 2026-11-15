<?php
/** Обмен объектами без выполнения SQL и распаковки архивов. */
final class TorgiLotExchange {
    public static function export(PDO $db): array {
        $rows=$db->query('SELECT l.*,n.notice_number,n.trade_type,n.auction_form,n.platform,n.applications_start_at,n.applications_end_at,n.auction_start_at FROM lots l JOIN notices n ON n.id=l.notice_id ORDER BY l.id')->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as &$row)unset($row['id'],$row['notice_id'],$row['owner_id']);
        return ['format'=>'torgizemley-lots','version'=>1,'created_at'=>gmdate('c'),'lots'=>$rows];
    }
    public static function import(PDO $db,string $json):int {
        if(strlen($json)>10*1024*1024)throw new InvalidArgumentException('Размер файла не должен превышать 10 МБ.');
        $data=json_decode($json,true,32,JSON_THROW_ON_ERROR);
        if(!is_array($data)||($data['format']??'')!=='torgizemley-lots'||($data['version']??0)!==1||!is_array($data['lots']??null)||count($data['lots'])>1000)throw new InvalidArgumentException('Нужен файл обмена ТоргиЗемлей, не более 1000 объектов.');
        $db->beginTransaction();$count=0;
        try{foreach($data['lots'] as $row){
            if(!is_array($row))throw new InvalidArgumentException('Некорректная строка объекта.');
            foreach($row as $value)if(!is_scalar($value)&&$value!==null)throw new InvalidArgumentException('Поля объекта должны содержать текст или число.');
            $subject=trim((string)($row['subject']??''));$slug=(string)($row['slug']??'');$notice=trim((string)($row['notice_number']??''));
            if($subject===''||mb_strlen($subject)>512||!preg_match('/^[a-z0-9-]{1,200}$/D',$slug)||$notice===''||strlen($notice)>64)throw new InvalidArgumentException('Проверьте название, адрес и номер извещения.');
            $dates=[];foreach(['applications_start_at','applications_end_at','auction_start_at'] as $key){$value=$row[$key]??null;if($value!==null&&$value!==''&&(!preg_match('/^\d{4}-\d\d-\d\d[ T]\d\d:\d\d(?::\d\d)?$/D',(string)$value)||strtotime((string)$value)===false||!checkdate((int)substr((string)$value,5,2),(int)substr((string)$value,8,2),(int)substr((string)$value,0,4))))throw new InvalidArgumentException('Некорректная дата.');$dates[$key]=$value?:null;}
            if($dates['applications_start_at']&&$dates['applications_end_at']&&strtotime($dates['applications_start_at'])>strtotime($dates['applications_end_at']))throw new InvalidArgumentException('Нарушен порядок дат.');
            if($dates['applications_end_at']&&$dates['auction_start_at']&&strtotime($dates['applications_end_at'])>strtotime($dates['auction_start_at']))throw new InvalidArgumentException('Нарушен порядок дат торгов.');
            $q=$db->prepare('SELECT id,applications_start_at,applications_end_at,auction_start_at FROM notices WHERE notice_number=?');$q->execute([$notice]);$existing=$q->fetch(PDO::FETCH_ASSOC);$noticeId=$existing['id']??false;
            if($existing)foreach($dates as $key=>$value){$normalized=$value?date('Y-m-d H:i:s',strtotime($value)):null;if($normalized!==$existing[$key])throw new InvalidArgumentException('Даты уже существующего извещения отличаются от файла. Импорт отменён.');}
            if(!$noticeId){$db->prepare('INSERT INTO notices(notice_number,trade_type,auction_form,platform,applications_start_at,applications_end_at,auction_start_at)VALUES(?,?,?,?,?,?,?)')->execute([$notice,substr((string)($row['trade_type']??''),0,255),substr((string)($row['auction_form']??''),0,255),substr((string)($row['platform']??''),0,255),...array_values($dates)]);$noticeId=$db->lastInsertId();}
            $values=['slug'=>$slug,'notice_id'=>$noticeId,'lot_number'=>max(1,(int)($row['lot_number']??1)),'subject'=>$subject];
            foreach(['description'=>16000,'region'=>100,'location'=>512,'ownership_form'=>255,'property_category'=>255,'lot_status'=>64,'characteristics'=>16000,'extra_attributes'=>16000,'lot_url'=>255] as $key=>$max){$value=(string)($row[$key]??'');if(mb_strlen($value)>$max)throw new InvalidArgumentException('Превышена длина поля '.$key);if($key==='lot_url'&&$value!==''&&(!filter_var($value,FILTER_VALIDATE_URL)||!preg_match('~^https?://~i',$value)))throw new InvalidArgumentException('Некорректная ссылка.');$values[$key]=$key==='description'?safeHtml($value):$value;}
            foreach(['starting_price','deposit_amount','auction_step_amount','final_price'] as $key){$value=$row[$key]??null;if($value!==null&&$value!==''&&!preg_match('/^\d{1,18}(?:\.\d{1,2})?$/D',(string)$value))throw new InvalidArgumentException('Некорректная сумма.');$values[$key]=$value===''?null:$value;}
            $columns=array_keys($values);$db->prepare('INSERT INTO lots(`'.implode('`,`',$columns).'`) VALUES('.implode(',',array_fill(0,count($values),'?')).')')->execute(array_values($values));$count++;
        }$db->commit();return $count;}catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
    }
}
