<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Order_Master {
    private static function master_install(): void {
        global $wpdb;$charset=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('master_batches')." (
id varchar(40) NOT NULL,
actor bigint unsigned NOT NULL,
payload longtext NOT NULL,
created_at datetime NOT NULL,
applied_at datetime DEFAULT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $charset;");
    }
    // Exact snapshots only: names/phones alone never silently merge customers.
    private static function contact_from_order(array $o): array {
        return ['name'=>VLCRM_Orders_Domain::text($o['customer_name']??'')?:($o['phone1']?:($o['phone2']?:$o['code'])),
            'phone1'=>VLCRM_Orders_Domain::phone($o['phone1']??''),'phone2'=>VLCRM_Orders_Domain::phone($o['phone2']??''),
            'province'=>VLCRM_Orders_Domain::text($o['province']??''),'address'=>VLCRM_Orders_Domain::text($o['address']??''),'notes'=>''];
    }
    private static function contact_key(array $c,string $fallback=''): string {
        $values=[];foreach(['name','phone1','phone2','province','address'] as $k){$values[]=VLCRM_Orders_Domain::text($c[$k]??'');}
        if($values[1]===''&&$values[2]===''){$values[]=$fallback;}
        return hash('sha256',wp_json_encode($values));
    }
    private static function contact_insert(array $profile): int {
        global $wpdb;self::check(false!==$wpdb->insert(self::table('customers'),['payload'=>wp_json_encode($profile),'version'=>1,'updated_at'=>current_time('mysql',true)]),'Không tạo được hồ sơ khách.');
        $id=(int)$wpdb->insert_id;self::audit('customer.save',0,['customer_id'=>$id,'origin'=>'order','after'=>$profile]);return $id;
    }
    private static function master_plan(): array {
        global $wpdb;$rs=$wpdb->get_results('SELECT * FROM '.self::table('orders').' ORDER BY id ASC LIMIT 5001');self::check(count($rs)<=5000,'Vượt 5.000 đơn; cần chia đợt khởi tạo.');
        $orders=array_map([self::class,'order_row'],$rs);$cs=$wpdb->get_results('SELECT * FROM '.self::table('customers').' ORDER BY id ASC LIMIT 10001');self::check(count($cs)<=10000,'Vượt 10.000 hồ sơ; cần chia đợt khởi tạo.');
        $customers=array_map([self::class,'customer_row'],$cs);$known=[];$customerIds=[];
        foreach($customers as $c){$customerIds[$c['id']]=true;if($c['phone1']!==''||$c['phone2']!==''){$known[self::contact_key($c)]??=$c['id'];}}
        $profiles=[];$links=[];$lookups=[];$config=self::config();$registry=$config['order_lookups']??[];
        foreach($orders as $o){
            foreach(['carrier','page','salesperson'] as $field){$name=VLCRM_Orders_Domain::text($o[$field]??'');if($name===''){continue;}$found=false;
                foreach($registry[$field]??[] as $item){foreach(array_merge([$item['name']],$item['aliases']) as $alias){if(self::lookup_key($alias)===self::lookup_key($name)){$found=true;break 2;}}}
                if(!$found){$key=self::lookup_key($name);$lookups[$field][$key]??=['name'=>$name,'aliases'=>[],'active'=>true];}
            }
            if(!empty($o['customer_id'])&&isset($customerIds[$o['customer_id']])){continue;}
            $c=self::contact_from_order($o);$key=self::contact_key($c,$o['code']);
            if(!isset($known[$key])){$profiles[$key]??=$c;}$links[]=['id'=>$o['id'],'version'=>$o['version'],'key'=>$key,'customer_id'=>$known[$key]??0];
        }
        $counts=['orders'=>count($orders),'customers_create'=>count($profiles),'customers_reuse'=>count(array_filter($links,fn($l)=>$l['customer_id']>0)),'orders_link'=>count($links),'carrier'=>count($lookups['carrier']??[]),'page'=>count($lookups['page']??[]),'salesperson'=>count($lookups['salesperson']??[])];
        $fingerprint=hash('sha256',wp_json_encode([$config['revision'],array_map(fn($o)=>[$o['id'],$o['version']],$orders),array_map(fn($c)=>[$c['id'],$c['version']],$customers)]));
        return ['fingerprint'=>$fingerprint,'counts'=>$counts,'profiles'=>$profiles,'links'=>$links,'lookups'=>$lookups];
    }
    public static function master_preview($req): array {
        global $wpdb;$plan=self::master_plan();$id=wp_generate_uuid4();
        self::check(false!==$wpdb->insert(self::table('master_batches'),['id'=>$id,'actor'=>get_current_user_id(),'payload'=>wp_json_encode(['fingerprint'=>$plan['fingerprint']]),'created_at'=>current_time('mysql',true)]),'Không lưu được bản đối chiếu.');
        return ['id'=>$id,'counts'=>$plan['counts'],'lookups'=>array_map('array_values',$plan['lookups']),'note'=>'Chỉ gộp liên hệ giống đầy đủ tên, hai số điện thoại, tỉnh và địa chỉ. Không có SĐT: mỗi mã đơn giữ hồ sơ riêng.'];
    }
    public static function master_apply($req): array {
        global $wpdb;$b=$req->get_json_params();self::check(!empty($b['confirmed']),'Cần xác nhận áp dụng hồ sơ chính thức.');$id=VLCRM_Orders_Domain::text($b['id']??'');
        $wpdb->query('START TRANSACTION');try{
            $config=self::lock_config();$row=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('master_batches').' WHERE id=%s FOR UPDATE',$id));
            self::check($row&&(int)$row->actor===get_current_user_id(),'Bản đối chiếu không thuộc tài khoản này.');$stored=json_decode($row->payload,true);
            if($row->applied_at){$wpdb->query('COMMIT');return $stored['result'];}
            self::check(time()-strtotime($row->created_at.' UTC')<=3600,'Bản đối chiếu quá 60 phút; đọc lại.');$plan=self::master_plan();
            self::check(hash_equals($stored['fingerprint'],$plan['fingerprint']),'Đơn, hồ sơ hoặc cấu hình đã đổi; đọc lại trước khi áp dụng.');
            $created=[];foreach($plan['profiles'] as $key=>$profile){$created[$key]=self::contact_insert($profile);}
            foreach($plan['links'] as $link){$old=self::order_get($link['id'],true);self::check($old&&$old['version']===$link['version'],'Đơn đã thay đổi; đọc lại.');$o=$old;$o['customer_id']=$link['customer_id']?:$created[$link['key']];self::order_store($o,$old,'order.customer.link');}
            foreach($plan['lookups'] as $field=>$items){foreach($items as $item){$key=wp_generate_uuid4();$item['id']=$key;$config['order_lookups'][$field][$key]=$item;}}
            if($plan['lookups']){self::put_config($config);}$result=['counts'=>$plan['counts'],'applied'=>true];
            self::check(false!==$wpdb->update(self::table('master_batches'),['payload'=>wp_json_encode(['result'=>$result]),'applied_at'=>current_time('mysql',true)],['id'=>$id]),'Không lưu được kết quả khởi tạo.');
            self::audit('order.master.apply',0,$result);$wpdb->query('COMMIT');return $result;
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');wp_cache_delete('alloptions','options');throw $e;}
    }
}
