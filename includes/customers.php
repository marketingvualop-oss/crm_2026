<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Customers {
    private static function customers_install(): void {
        global $wpdb;$charset=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('customers')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
payload longtext NOT NULL,
version bigint unsigned NOT NULL DEFAULT 1,
updated_at datetime NOT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $charset;");
    }
    private static function customer_row($r): ?array {
        if(!$r){return null;}$p=json_decode($r->payload,true);self::check(is_array($p),'Không đọc được hồ sơ khách hàng.');
        return array_merge($p,['id'=>(int)$r->id,'version'=>(int)$r->version,'updated_at'=>$r->updated_at]);
    }
    private static function customer_get(int $id,bool $lock=false): ?array {
        global $wpdb;return self::customer_row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('customers').' WHERE id=%d'.($lock?' FOR UPDATE':''),$id)));
    }
    public static function customers_list($req): array {
        global $wpdb;
        $before=max(0,(int)$req->get_param('before_id'));
        $where=$before?$wpdb->prepare(' WHERE id < %d',$before):'';
        $rs=$wpdb->get_results('SELECT * FROM '.self::table('customers').$where.' ORDER BY id DESC LIMIT 2001');
        return ['customers'=>array_map([self::class,'customer_row'],array_slice($rs,0,2000)),'total'=>(int)$wpdb->get_var('SELECT COUNT(*) FROM '.self::table('customers')),'truncated'=>count($rs)>2000];
    }
    public static function customer_save($req): array {
        global $wpdb;$b=$req->get_json_params();$in=$b['customer']??null;self::check(is_array($in)&&strlen(wp_json_encode($in))<20000,'Hồ sơ khách không hợp lệ.');
        $wpdb->query('START TRANSACTION');try{
            self::lock_config();$id=(int)($in['id']??0);$old=$id?self::customer_get($id,true):null;
            self::check(!$id||$old,'Không tìm thấy khách hàng.');self::check(!$old||(int)($in['version']??0)===$old['version'],'Hồ sơ khách đã đổi; hãy tải lại.');
            $p=[];foreach(['name','phone1','phone2','province','address','notes','segment','follow_up','address_book'] as $key){$p[$key]=VLCRM_Orders_Domain::text($in[$key]??$old[$key]??'');self::check(strlen($p[$key])<5000,'Thông tin khách quá dài.');}
            if($p['follow_up']!==''){self::check(preg_match('/^\d{4}-\d{2}-\d{2}$/D',$p['follow_up'])&&checkdate((int)substr($p['follow_up'],5,2),(int)substr($p['follow_up'],8,2),(int)$p['follow_up']),'Ngày hẹn không hợp lệ.');}
            $p['phone1']=VLCRM_Orders_Domain::phone($p['phone1']);$p['phone2']=VLCRM_Orders_Domain::phone($p['phone2']);
            self::check($p['name']!==''||$p['phone1']!==''||$p['phone2']!=='','Cần tên hoặc số điện thoại khách.');$p['name']=$p['name']?:($p['phone1']?:$p['phone2']);
            $json=wp_json_encode($p);if($old){self::check(1===$wpdb->query($wpdb->prepare('UPDATE '.self::table('customers').' SET payload=%s,version=version+1,updated_at=%s WHERE id=%d AND version=%d',$json,current_time('mysql',true),$id,$old['version'])),'Khách đã đổi ở phiên khác.');}
            else{self::check(false!==$wpdb->insert(self::table('customers'),['payload'=>$json,'version'=>1,'updated_at'=>current_time('mysql',true)]),'Không lưu được khách.');$id=(int)$wpdb->insert_id;}
            self::audit('customer.save',0,['customer_id'=>$id,'before'=>$old,'after'=>$p]);$result=self::customer_get($id);$wpdb->query('COMMIT');return ['customer'=>$result];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function lookup_key(string $s): string {return function_exists('mb_strtolower')?mb_strtolower(trim($s),'UTF-8'):strtolower(trim($s));}
    private static function order_lookup_map(array $p): array {
        $p=VLCRM_Orders_Domain::unify_source($p);$registry=self::config()['order_lookups']??[];
        foreach(['carrier','page','salesperson','tags'] as $field){$value=VLCRM_Orders_Domain::text($p[$field]??'');if($value===''){continue;}
            foreach($registry[$field]??[] as $item){if(empty($item['active'])){continue;}
                foreach(array_merge([$item['name']],$item['aliases']) as $alias){if(self::lookup_key($value)===self::lookup_key($alias)){$p[$field]=$item['name'];break 2;}}
            }
        }$p['lead_source']=$p['page'];return $p;
    }
    public static function order_lookup_save($req): array {
        global $wpdb;$b=$req->get_json_params();$field=$b['field']??'';
        self::check(in_array($field,['carrier','page','salesperson','lead_source','tags'],true),'Loại khai báo không hợp lệ.');
        $wpdb->query('START TRANSACTION');try{
            $c=self::lock_config();self::check(($b['revision']??'')===$c['revision'],'Danh sách đã thay đổi; hãy tải lại.');
            $legacyField=$field==='lead_source';if($legacyField)$field='page';$items=$c['order_lookups'][$field]??[];$id=VLCRM_Orders_Domain::text($b['id']??'');if($legacyField&&$id)$id=$c['source_legacy_ids'][$id]??$id;$old=$id?($items[$id]??null):null;self::check(!$id||$old,'Khai báo không tồn tại.');
            $name=VLCRM_Orders_Domain::text($b['name']??'');self::check($name!==''&&strlen($name)<=200,'Tên cần 1–200 byte.');
            self::check(is_array($b['aliases']??[]),'Tên nguồn phải là danh sách.');$aliases=array_values(array_unique(array_filter(array_map([VLCRM_Orders_Domain::class,'text'],$b['aliases']??[]))));self::check(count($aliases)<=100,'Tối đa 100 tên nguồn.');
            $keys=[];foreach(array_merge([$name],$aliases) as $v){self::check(strlen($v)<=200,'Tên nguồn quá dài.');$keys[]=self::lookup_key($v);}
            foreach($items as $other){if($other['id']===$id){continue;}foreach(array_merge([$other['name']],$other['aliases']) as $v){self::check(!in_array(self::lookup_key($v),$keys,true),'Tên hoặc bí danh đã thuộc một khai báo khác.');}}
            $id=$id?:wp_generate_uuid4();$item=array_merge($old??[],['id'=>$id,'name'=>$name,'aliases'=>$aliases,'active'=>!empty($b['active'])]);$color=VLCRM_Domain::text($b['color']??$old['color']??'');self::check($color===''||(bool)preg_match('/^#[0-9A-Fa-f]{6}$/D',$color),'Màu nền phải là mã hex6.');$item['color']=$color;
            if($field==='carrier'){foreach(['type','contact','phone1','phone2','routes','stations','schedule','notes'] as $key){$v=VLCRM_Orders_Domain::text($b[$key]??$old[$key]??'');self::check(strlen($v)<=10000,'Thông tin vận chuyển quá dài.');$item[$key]=$v;}}
            if($field==='carrier'&&isset(self::carrier_groups146()[$item['type']??'']))$item['color']=self::carrier_groups146()[$item['type']];
            if($field==='salesperson'&&array_key_exists('user_id',$b)){$uid=(int)$b['user_id'];self::check($uid>=0&&(!$uid||get_user_by('id',$uid)),'Tài khoản không tồn tại.');foreach($c['sales_accounts']??[] as $u=>$sid){if($sid===$id||((int)$u===$uid&&$uid)){unset($c['sales_accounts'][$u]);if(isset($items[$sid]))$items[$sid]['user_id']=0;}}if($uid){$c['sales_accounts'][$uid]=$id;}$item['user_id']=$uid;}$items[$id]=$item;
            $c['order_lookups'][$field]=$items;if($field==='page')$c['order_lookups']['lead_source']=$items;self::put_config($c);self::audit('order.lookup.save',0,['field'=>$field,'before'=>$old,'after'=>$items[$id]]);$wpdb->query('COMMIT');return ['item'=>$items[$id]];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    public static function orders_bulk($req): array {
        $b=$req->get_json_params();$items=$b['items']??[];$field=$b['field']??'';$value=$b['value']??'';
        self::check(!empty($b['confirmed'])&&is_array($items)&&count($items)>0&&count($items)<=200,'Xác nhận chọn 1–200 đơn.');
        self::check(in_array($field,['status','carrier','salesperson'],true),'Thao tác hàng loạt không được hỗ trợ.');
        $value=VLCRM_Orders_Domain::text($value);self::check($value!==''&&strlen($value)<=200,'Cần giá trị hợp lệ.');
        if($field==='status'){self::check(isset(VLCRM_Orders_Domain::STATUSES[$value]),'Trạng thái không hợp lệ.');}
        $results=[];$seen=[];
        // Each order commits independently; report partial results, never hide a conflict.
        foreach($items as $i){$id=(int)($i['id']??0);self::check($id>0&&!isset($seen[$id]),'Đơn chọn bị trùng hoặc không hợp lệ.');$seen[$id]=true;}
        foreach($items as $i){$id=(int)$i['id'];try{
            $old=self::order_get($id);self::check($old&&(int)($i['version']??0)===$old['version'],'Đơn đã đổi; tải lại và chọn lại.');
            if($field==='status'&&!in_array($value,['cancelled','refunded'],true)&&$old['paid_source']&&$value!=='completed'){
                throw new InvalidArgumentException('Đơn đã thu theo nguồn; bỏ xác nhận thu trong đơn trước khi đổi trạng thái này.');
            }
            $r=new WP_REST_Request('POST');$r->set_header('Content-Type','application/json');$r->set_body(wp_json_encode(['order'=>array_merge($old,[$field=>$value])]));
            $saved=self::order_save($r);$results[]=['id'=>$id,'success'=>true,'order'=>$saved['order']];
        }catch(Throwable $e){$results[]=['id'=>$id,'success'=>false,'message'=>$e instanceof InvalidArgumentException?$e->getMessage():'Không lưu được đơn; hãy tải lại.'];}}
        return ['results'=>$results,'success'=>count(array_filter($results,fn($r)=>$r['success']))];
    }
}
