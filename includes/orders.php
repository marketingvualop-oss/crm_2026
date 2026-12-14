<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Orders {
    private static function orders_install(): void {
        global $wpdb;$charset=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('orders')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
code varchar(80) NOT NULL,
source_id varchar(40) NOT NULL DEFAULT '',
payload longtext NOT NULL,
version bigint unsigned NOT NULL DEFAULT 1,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY code (code),
KEY source_id (source_id)
) ENGINE=InnoDB $charset;");
        dbDelta('CREATE TABLE '.self::table('order_imports')." (
id varchar(40) NOT NULL,
actor bigint unsigned NOT NULL,
payload longtext NOT NULL,
created_at datetime NOT NULL,
applied_at datetime DEFAULT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $charset;");
    }
    private static function order_row($r): ?array {
        if(!$r){return null;}$p=json_decode($r->payload,true);self::check(is_array($p),'Không đọc được dữ liệu đơn.');
        return array_merge(self::project_proposal_lines(VLCRM_Orders_Domain::unify_source($p)),['id'=>(int)$r->id,'code'=>$r->code,'source_id'=>$r->source_id,'version'=>(int)$r->version,'updated_at'=>$r->updated_at]);
    }
    private static function order_get(int $id,bool $lock=false): ?array {global $wpdb;return self::order_row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('orders').' WHERE id=%d'.($lock?' FOR UPDATE':''),$id)));}
    private static function order_code(string $code): ?array {global $wpdb;return self::order_row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('orders').' WHERE code=%s',$code)));}
    private static function order_sources(): array {return self::config()['order_sources']??[];}
    public static function order_source_save($req): array {
        global $wpdb;$b=$req->get_json_params();$wpdb->query('START TRANSACTION');try{
            $c=self::lock_config();self::check(($b['revision']??'')===$c['revision'],'Cấu hình đã thay đổi, hãy tải lại.');
            $id=VLCRM_Domain::text($b['id']??'');$old=$c['order_sources'][$id]??null;self::check(!$id||$old,'Nguồn đơn không tồn tại.');
            $s=$old??['id'=>wp_generate_uuid4(),'type'=>($b['type']??'file')];self::check(in_array($s['type'],['file','sheet'],true),'Loại nguồn không hợp lệ.');
            $s['name']=VLCRM_Domain::text($b['name']??'');self::check($s['name']!==''&&strlen($s['name'])<=200,'Cần tên nguồn đơn.');$s['active']=!empty($b['active']);
            if($s['type']==='sheet'){foreach(['spreadsheet_id','gid','tab'] as $f){$new=VLCRM_Domain::text($b[$f]??'');self::check(!$old||$new===($old[$f]??''),'Định danh Sheet/tab cố định; hãy tạo nguồn mới.');$s[$f]=$new;}self::check((bool)preg_match('/^[A-Za-z0-9_-]{20,100}$/D',$s['spreadsheet_id'])&&(bool)preg_match('/^\d{1,20}$/D',$s['gid']),'ID hoặc GID Google Sheet không hợp lệ.');}
            $c['order_sources'][$s['id']]=$s;self::put_config($c);self::audit('order.source.save',0,['source_id'=>$s['id'],'name'=>$s['name']]);$wpdb->query('COMMIT');return ['id'=>$s['id']];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function order_source(string $id): array {$s=self::order_sources()[$id]??null;self::check($s&&!empty($s['active']),'Hãy chọn nguồn đơn đang hoạt động.');return $s;}
    private static function order_link(array $p): array {
        foreach($p['items'] as &$line){if(!empty($line['proposal_id']))continue;$product=$line['sku']!==''?self::sku($line['sku']):null;$line['product_id']=$product['id']??null;
            if(!$product&&$line['sku']!==''){$p['warnings'][]=$line['line_id'].': SKU chưa có trong CRM: '.$line['sku'];}
        }unset($line);$p['warnings']=array_values(array_unique($p['warnings']));return self::project_proposal_lines($p,true);
    }
    private static function order_payload(array $p): array {foreach(['id','version','updated_at'] as $k){unset($p[$k]);}foreach($p['items'] as &$l){if(!empty($l['proposal_id']))unset($l['proposal_status'],$l['catalog_sku'],$l['product_id']);}unset($l);return $p;}
    private static function order_store(array $p,?array $old,string $action): array {
        self::record145($p,$old,$action);
        global $wpdb;self::check(empty($old['trashed_at'])||$action==='order.restore','Cần khôi phục đơn trong thùng rác trước.');$p=self::order_payload($p);$json=wp_json_encode($p);self::check(strlen($json)<=1000000,'Đơn vượt giới hạn 1 MB.');
        if($old){self::check($p['code']===$old['code'],'Không đổi mã đơn đã tạo.');$n=$wpdb->query($wpdb->prepare('UPDATE '.self::table('orders').' SET payload=%s,version=version+1,updated_at=%s WHERE id=%d AND version=%d',$json,current_time('mysql',true),$old['id'],$old['version']));self::check($n===1,'Đơn đã đổi ở phiên khác; hãy tải lại.');$id=$old['id'];}
        else{self::check(false!==$wpdb->insert(self::table('orders'),['code'=>$p['code'],'source_id'=>$p['source_id']??'','payload'=>$json,'version'=>1,'updated_at'=>current_time('mysql',true)]),'Không tạo được đơn; mã đơn đã tồn tại.');$id=(int)$wpdb->insert_id;}
        self::audit($action,0,['order_id'=>$id,'order_code'=>$p['code'],'before'=>$old,'after'=>$p]);return self::order_get($id);
    }
    private static function order_history_changes(array $old,array $new,string $action): array {
        $changes=[];
        $fields=['assigned_user_id'=>'Người được giao','edit_reason'=>'Lý do sửa','date'=>'Ngày đơn','status'=>'Trạng thái','carrier'=>'Vận chuyển','tracking'=>'Mã vận đơn','delivery_status'=>'Tiến độ giao hàng','page'=>'Nguồn chốt','salesperson'=>'Người chốt','customer_name'=>'Tên khách','phone1'=>'SĐT 1','phone2'=>'SĐT 2','province'=>'Tỉnh/thành','address'=>'Địa chỉ giao hàng','customer_id'=>'Hồ sơ khách','shipping'=>'Phí ship','total'=>'Tổng đơn','paid_source'=>'Xác nhận thu','receipt_method'=>'Cách nhận tiền','delivery_note'=>'Lưu ý giao hàng','tags'=>'Nhãn','notes'=>'Ghi chú'];
        $fmt=static function($v,string $k): string {
            if($k==='paid_source')return $v?'Đã xác nhận':'Chưa xác nhận';
            if($v===null||$v==='')return '—';
            if($k==='status')return VLCRM_Orders_Domain::STATUSES[$v]??(string)$v;
            if(in_array($k,['shipping','total','unit_price'],true))return number_format((float)$v,0,',','.').' ₫';
            return is_scalar($v)?(string)$v:'—';
        };
        $add=static function(string $label,$a,$b,string $k) use(&$changes,$fmt): void {
            $a=$fmt($a,$k);$b=$fmt($b,$k);
            if($a!==$b)$changes[]=['label'=>$label,'before'=>$a,'after'=>$b];
        };
        foreach($fields as $k=>$label)$add($label,$old[$k]??null,$new[$k]??null,$k);
        $items=static function(array $o): array {
            $map=[];
            foreach($o['items']??[] as $i=>$line)$map[($line['line_id']??'')?:'#'.($i+1)]=$line;
            return $map;
        };
        $before=$items($old);$after=$items($new);
        $title=static function(array $l): string {
            return implode(' · ',array_filter([$l['description']??'',$l['sku']??'']));
        };
        foreach(array_unique(array_merge(array_keys($before),array_keys($after))) as $key){
            $a=$before[$key]??null;$b=$after[$key]??null;
            if(!$a||!$b){
                $line=$a??$b;$value=$title($line).' × '.$line['qty'].' · '.$fmt($line['unit_price']??null,'unit_price');
                $add('Sản phẩm',$a?$value:null,$b?$value:null,'item');continue;
            }
            $add('Sản phẩm',$title($a),$title($b),'item');
            $suffix=' · '.(($b['sku']??'')?:($b['description']??''));
            $add('SL'.$suffix,$a['qty']??null,$b['qty']??null,'qty');
            $add('Giá bán'.$suffix,$a['unit_price']??null,$b['unit_price']??null,'unit_price');
        }
        if($action==='order.print.confirm')$add('Số lần in',$old['printed']['count']??0,$new['printed']['count']??0,'print');
        if($action==='order.payment'){
            $format=static function(array $order): string {
                $sum=0;foreach($order['payments']??[] as $p)$sum+=($p['direction']==='refund'?-1:1)*(int)$p['amount'];
                return number_format($sum,0,',','.').' ₫';
            };
            $add('Thực nhận',$format($old),$format($new),'payment');
        }
        return $changes;
    }
    public static function order_history($req) {
        global $wpdb;$id=(int)$req['id'];$cursor=max(0,(int)$req['before']);
        if(!self::order_get($id))return new WP_Error('vlcrm_order_not_found','Không tìm thấy đơn hàng.',['status'=>404]);
        // Order snapshots always begin with this numeric ID; the comma keeps ID 1 distinct from 10.
        $prefix=$wpdb->esc_like('{"order_id":'.$id.',').'%';
        $table=self::table('audit');
        $sql="SELECT id,actor,action,detail,created_at FROM $table WHERE action LIKE %s AND detail LIKE %s";
        $args=['order.%',$prefix];
        if($cursor){$sql.=' AND id < %d';$args[]=$cursor;}
        $rows=$wpdb->get_results($wpdb->prepare($sql.' ORDER BY id DESC LIMIT 16',$args));
        if($wpdb->last_error)throw new RuntimeException('Cannot read order audit');
        $events=[];$actors=[];
        foreach(array_slice($rows,0,15) as $row){
            $d=json_decode($row->detail,true);
            if(($d['order_id']??null)!==$id||!isset($d['after']))continue;
            $old=$d['before']??null;$actor=(int)$row->actor;
            if(!array_key_exists($actor,$actors))$actors[$actor]=$actor?(get_userdata($actor)->display_name??'Tài khoản #'.$actor):'Hệ thống';
            $events[]=['id'=>(int)$row->id,'action'=>$row->action,'actor'=>$actors[$actor],'at'=>$row->created_at,'created'=>$old===null,'changes'=>$old===null?[]:self::order_history_changes($old,$d['after'],$row->action)];
        }
        return ['events'=>$events,'next_before'=>count($rows)>15?(int)$rows[14]->id:null];
    }
    public static function order_trash($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        $restore=$b['restore']??null;
        self::check(is_bool($restore),'Thao tác không hợp lệ.');
        $wpdb->query('START TRANSACTION');
        try{
            self::lock_config();
            $o=self::order_get((int)($b['id']??0),true);
            self::check($o && $o['version']===(int)($b['version']??0),'Đơn đã thay đổi. Hãy tải lại.');
            self::check($restore===!empty($o['trashed_at']),'Trạng thái thùng rác đã thay đổi.');
            $p=$o;
            if($restore){unset($p['trashed_at']);}
            else{$p['trashed_at']=current_time('mysql',true);}
            self::order_store($p,$o,$restore?'order.restore':'order.trash');
            $wpdb->query('COMMIT');
            return ['success'=>true];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function order_list($req): array {
        global $wpdb;
        $before=max(0,(int)$req->get_param('before_id'));
        $where=$before?$wpdb->prepare(' WHERE id < %d',$before):'';
        $records=$wpdb->get_results('SELECT * FROM '.self::table('orders').$where.' ORDER BY id DESC LIMIT 2001');$orders=array_map([self::class,'order_row'],array_slice($records,0,2000));
        $cursor=$records[1999]->id??null;
        $orders=array_filter($orders,fn($o)=>self::allow145('view',$o));$trash=[];foreach($orders as $k=>$o){if(!empty($o['trashed_at'])){$trash[]=array_intersect_key($o,array_flip(['id','code','date','customer_name','total','version','trashed_at']));unset($orders[$k]);}}
        $orders=array_values($orders);
        $registry=self::config()['order_lookups']['salesperson']??[];foreach($orders as &$o){if(empty($o['salesperson_id'])){foreach($registry as $v){if(in_array($o['salesperson'],array_merge([$v['name']],$v['aliases']),true)){$o['salesperson_id']=$v['id'];break;}}}}unset($o);$orders=array_map(fn($o)=>self::sales_order_flags($o,$orders),$orders);$summary=['count'=>0,'completed'=>0,'on_hold'=>0,'order_value'=>0,'completed_value'=>0,'received'=>0,'incomplete_money'=>0];
        foreach($orders as $o){$summary['count']++;if($o['total']===null){$summary['incomplete_money']++;}elseif(!in_array($o['status'],['cancelled','refunded','failed'],true)){$summary['order_value']+=$o['total'];}
            if($o['status']==='completed'){$summary['completed']++;$summary['completed_value']+=$o['total']??0;}if($o['status']==='on-hold'){$summary['on_hold']++;}
            foreach($o['payments']??[] as $payment){$summary['received']+=($payment['direction']==='refund'?-1:1)*$payment['amount'];}
        }
        return ['lookups'=>self::carrier_lookups146(),'salesperson_id'=>self::config()['sales_accounts'][get_current_user_id()]??'','trash'=>$trash,'cursor'=>$cursor,'orders'=>self::vtp_ship_order_list($orders),'shipping_vtp'=>self::vtp_ship_public(),'total'=>(int)$wpdb->get_var('SELECT COUNT(*) FROM '.self::table('orders')),'truncated'=>count($records)>2000,'summary'=>$summary,'sources'=>array_values(self::order_sources()),'statuses'=>VLCRM_Orders_Domain::STATUSES,'revision'=>self::config()['revision']];
    }
    public static function order_save($req): array {
        global $wpdb;$b=$req->get_json_params();$in=$b['order']??null;self::check(is_array($in)&&strlen(wp_json_encode($in))<=1000000,'Dữ liệu đơn không hợp lệ.');$id=(int)($in['id']??0);
        $wpdb->query('START TRANSACTION');try{
            $config=self::lock_config();$request=VLCRM_Domain::text($b['request_id']??'');$requestHash=hash('sha256',wp_json_encode($in));$draftRow=null;
            if(!$id&&$request!==''){self::check((bool)preg_match('/^[a-zA-Z0-9-]{12,80}$/D',$request),'Mã yêu cầu không hợp lệ.');$r=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('order_requests').' WHERE id=%s',$request));if($r){self::check((int)$r->actor===get_current_user_id()&&$r->hash===$requestHash,'Yêu cầu đã được lưu với nội dung khác. Hãy tải lại đơn đã tạo.');$saved=self::order_get((int)$r->order_id);$wpdb->query('COMMIT');return ['order'=>$saved,'duplicate'=>true];}}
            if(!$id&&!empty($b['draft_id'])){$draftRow=self::sales_draft(VLCRM_Domain::text($b['draft_id']),true);if((int)$draftRow->order_id){$saved=self::order_get((int)$draftRow->order_id);$wpdb->query('COMMIT');return ['order'=>$saved,'duplicate'=>true];}self::check((int)$draftRow->version===(int)($b['draft_version']??0),'Nháp đã đổi; tải lại trước khi tạo đơn.');}
            $old=$id?self::order_get($id,true):null;self::check(!$id||$old,'Không tìm thấy đơn.');self::check(!$old||(int)($in['version']??0)===$old['version'],'Đơn đã đổi, hãy tải lại.');
            if($old)self::guard145('edit',$old);else self::guard145('create');
            $allowed=['code','date','customer_name','phone1','phone2','address','province','lead_source','page','tags','salesperson','carrier','tracking','delivery_status','notes','status','paid_source','receipt_method','delivery_note','shipping','order_discount','items','manual_lock','customer_id'];
            $p=array_merge($old??[],array_intersect_key($in,array_flip($allowed)));
            if(array_key_exists('page',$in)&&!array_key_exists('lead_source',$in)){$p['lead_source']=$in['page'];}elseif(array_key_exists('lead_source',$in)&&!array_key_exists('page',$in)){$p['page']=$in['lead_source'];}
            $customerId=(int)($p['customer_id']??0);self::check($customerId>=0&&(!$customerId||self::customer_get($customerId)!==null),'Hồ sơ khách hàng không tồn tại.');if(array_key_exists('customer_id',$p)){$p['customer_id']=$customerId;}
            if(!$old&&empty($p['salesperson'])&&self::member145())$p['salesperson']=self::member145()['name'];
            $p['salesperson_id']=($p['salesperson']??'')===($old['salesperson']??'')?($old['salesperson_id']??''):'';foreach($config['order_lookups']['salesperson']??[] as $person){if(($p['salesperson']??'')===$person['name']){$p['salesperson_id']=$person['id'];break;}}$p['historical']=$old['historical']??false;$p['source_id']=$old['source_id']??'';$p['payments']=$old['payments']??[];
            if(!$old){$p['code']=strtoupper(VLCRM_Domain::text($p['code']??''));if($p['code']===''){
                $day=VLCRM_Orders_Domain::date($p['date']??'');$month=substr($day,0,7);$abbr=strtoupper(VLCRM_Domain::text($in['source_abbr']??'CZ'));self::check((bool)preg_match('/^[A-Z0-9]{2,8}$/D',$abbr),'Mã nguồn cần 2–8 chữ/số.');
                $counter=(int)($config['order_counters'][$month]??0);
                do{$counter++;$code=gmdate('ymd',strtotime($day.' UTC')).'-'.str_pad((string)$counter,3,'0',STR_PAD_LEFT).'-'.$abbr;}while(self::order_code($code));
                $p['code']=$code;$config['order_counters'][$month]=$counter;self::put_config($config);
            }}
            self::check(!$old||$p['code']===$old['code'],'Mã đơn đã tạo không được đổi.');
            $next=(int)($old['next_line']??1);$oldNext=$next;$oldLines=array_column($old['items']??[],null,'line_id');
            self::check(is_array($p['items']??null),'Cần danh sách dòng hàng.');
            foreach($p['items'] as &$line){$lid=$line['line_id']??'';if($lid===''){$line['line_id']=$p['code'].'-'.str_pad((string)$next++,2,'0',STR_PAD_LEFT);}else{self::check(strpos($lid,$p['code'].'-')===0,'Mã dòng không thuộc đơn.');$suffix=substr($lid,strlen($p['code'])+1);if(ctype_digit($suffix)){self::check(!$old||isset($oldLines[$lid])||(int)$suffix>=$oldNext,'Không dùng lại mã dòng đã bỏ.');$next=max($next,(int)$suffix+1);}}
                if(isset($oldLines[$line['line_id']])&&strtoupper(VLCRM_Domain::text($oldLines[$line['line_id']]['sku']??''))===strtoupper(VLCRM_Domain::text($line['sku']??''))){$line['reference_price']=$oldLines[$line['line_id']]['reference_price']??null;}
                // Reference defaults only for a NEW manual line; never reprice old/history.
                if(!isset($oldLines[$line['line_id']])&&empty($p['historical'])&&!array_key_exists('reference_price',$line)){$product=!empty($line['sku'])?self::sku(strtoupper($line['sku'])):null;$line['reference_price']=$product['retail_price']??null;}
            }unset($line);$p['next_line']=$next;$p['manual_lock']=$old?true:!empty($p['manual_lock']);
            $p=self::order_lookup_map($p);$p=self::order_link(VLCRM_Orders_Domain::calculate($p));if(!empty($in['create_customer'])&&empty($p['customer_id'])){self::check(current_user_can('vlcrm_customers'),'Không có quyền tạo hồ sơ khách.');$profile=self::contact_from_order($p);$matches=$wpdb->get_results('SELECT * FROM '.self::table('customers').' ORDER BY id ASC LIMIT 10001');self::check(count($matches)<=10000,'Cần chọn hồ sơ khách hiện có.');$key=self::contact_key($profile,$p['code']);foreach($matches as $row){$candidate=self::customer_row($row);if(($profile['phone1']!==''||$profile['phone2']!=='')&&self::contact_key($candidate)===$key){$p['customer_id']=$candidate['id'];break;}}if(empty($p['customer_id'])){$p['customer_id']=self::contact_insert($profile);}}$result=self::order_store($p,$old,'order.save');if(!$id&&$request!==''){self::check(false!==$wpdb->insert(self::table('order_requests'),['id'=>$request,'actor'=>get_current_user_id(),'hash'=>$requestHash,'order_id'=>$result['id']]),'Không lưu được mã chống lặp.');}if($draftRow){self::check(false!==$wpdb->update(self::table('drafts'),['order_id'=>$result['id']],['id'=>$draftRow->id]),'Không chuyển được nháp.');}$wpdb->query('COMMIT');return ['order'=>$result];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    public static function order_unlock($req): array {
        global $wpdb;$b=$req->get_json_params();$wpdb->query('START TRANSACTION');try{self::lock_config();$old=self::order_get((int)($b['id']??0),true);self::check($old&&(int)($b['version']??0)===$old['version'],'Đơn đã đổi; hãy tải lại.');self::check(!empty($b['confirmed']),'Cần xác nhận dùng lại dữ liệu nguồn ở lần nhập sau.');$p=$old;$p['manual_lock']=false;$p=self::order_store($p,$old,'order.unlock');$wpdb->query('COMMIT');return ['order'=>$p];}catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function order_payment($req): array {
        global $wpdb;$b=$req->get_json_params();$wpdb->query('START TRANSACTION');try{self::lock_config();$old=self::order_get((int)($b['id']??0),true);self::check($old!==null,'Không tìm thấy đơn.');
            $event=VLCRM_Domain::text($b['event_id']??'');self::check((bool)preg_match('/^[A-Za-z0-9-]{12,80}$/D',$event),'Cần mã giao dịch cố định.');
            foreach($old['payments']??[] as $p){if($p['id']===$event){self::check($p['amount']==($b['amount']??null)&&$p['direction']===($b['direction']??'')&&$p['date']===($b['date']??'')&&$p['method']===($b['method']??''),'Mã giao dịch đã dùng với thông tin khác.');$wpdb->query('COMMIT');return ['order'=>$old,'duplicate'=>true];}}
            self::check((int)($b['version']??0)===$old['version'],'Đơn đã đổi; hãy tải lại.');$amount=VLCRM_Orders_Domain::amount($b['amount']??null);self::check($amount>0,'Số tiền phải lớn hơn 0.');$direction=$b['direction']??'';$method=VLCRM_Domain::text($b['method']??'');self::check(in_array($direction,['receive','refund'],true)&&isset(VLCRM_Orders_Domain::RECEIPT_METHODS[$method]),'Loại thu/hoàn hoặc phương thức không hợp lệ.');
            if(!empty($b['table_receipt'])){
                self::check($direction==='receive'&&!$old['paid_source']&&!in_array($old['status'],['cancelled','failed','refunded'],true),'Đơn này không còn mở để thu tiền từ bảng.');
                $currentNet=0;foreach($old['payments']??[] as $entry){$currentNet+=($entry['direction']==='refund'?-1:1)*$entry['amount'];}
                self::check($old['total']===null||$currentNet<$old['total'],'Đơn đã thu đủ theo giao dịch.');
                self::check(VLCRM_Orders_Domain::date($b['date']??'')<=(new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh')))->format('Y-m-d'),'Ngày nhận tiền không thể ở tương lai.');
            }
            $p=$old;$p['payments'][]=['id'=>$event,'direction'=>$direction,'amount'=>$amount,'date'=>VLCRM_Orders_Domain::date($b['date']??''),'method'=>$method,'reference'=>VLCRM_Domain::text($b['reference']??''),'actor'=>get_current_user_id(),'created_at'=>current_time('mysql',true)];
            $net=0;foreach($p['payments'] as $entry){$net+=($entry['direction']==='refund'?-1:1)*$entry['amount'];}self::check($net>=0,'Không hoàn quá số tiền thực nhận đã ghi nhận.');
            $p['manual_lock']=true;$p=self::order_store($p,$old,'order.payment');$wpdb->query('COMMIT');return ['order'=>$p];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function order_preview($req): array {$b=$req->get_json_params();self::check(is_array($b['matrix']??null),'Cần dữ liệu Excel/CSV.');return self::order_build_preview($b['matrix'],VLCRM_Domain::text($b['source_id']??''));}
    private static function order_build_preview(array $matrix,string $sourceId): array {
        global $wpdb;$source=self::order_source($sourceId);$parsed=VLCRM_Orders_Domain::parse($matrix);$entries=[];$summary=['create'=>0,'update'=>0,'unchanged'=>0,'protected'=>0,'blocked'=>count($parsed['errors']),'lines'=>0,'total'=>0,'completed'=>0,'on_hold'=>0];
        foreach($parsed['orders'] as $incoming){$p=self::order_link(self::order_lookup_map($incoming));$p['source_id']=$sourceId;$p['manual_lock']=false;$p['payments']=[];$p['next_line']=1;foreach($p['items'] as $l){$suffix=substr($l['line_id'],strlen($p['code'])+1);if(ctype_digit($suffix)){$p['next_line']=max($p['next_line'],(int)$suffix+1);}}
            $old=self::order_code($p['code']);$kind='create';
            if($old){
                if($old['source_id']!==$sourceId){$parsed['errors'][]=['row'=>$p['source_rows'][0]??0,'code'=>$p['code'],'message'=>'Mã đơn thuộc nguồn khác; chưa cấp quyền ghi đè.'];$summary['blocked']++;continue;}
                if(!empty($old['manual_lock'])){$p=self::order_payload($old);$kind='protected';}
                else{
                    // Missing rows do not delete historical lines or receipts.
                    $oldLines=array_column($old['items'],null,'line_id');
                    foreach($p['items'] as &$line){$previous=$oldLines[$line['line_id']]??null;if($previous){if(!empty($previous['proposal_id'])){$line=$previous;continue;}foreach(['unit_price','reference_price'] as $field){if($line[$field]===null&&($previous[$field]??null)!==null){$line[$field]=$previous[$field];$p['warnings'][]=$line['line_id'].': giá nguồn trống, giữ giá đã lưu.';}}if($line['sku']===''&&$previous['sku']!==''){$line['sku']=$previous['sku'];}}}unset($line);
                    $ids=array_column($p['items'],'line_id');foreach($old['items'] as $line){if(!in_array($line['line_id'],$ids,true)){$p['items'][]=$line;$p['warnings'][]='Nguồn không còn dòng '.$line['line_id'].': giữ lại trong CRM.';}}
                    if(isset($old['legacy_source'])&&!isset($p['legacy_source'])){$p['legacy_source']=$old['legacy_source'];}if(isset($old['printed'])){$p['printed']=$old['printed'];}if(isset($old['salesperson_id'])){$p['salesperson_id']=$old['salesperson_id'];}if(array_key_exists('customer_id',$old)){$p['customer_id']=$old['customer_id'];}$p['payments']=$old['payments']??[];foreach(['receipt_method','delivery_note','assigned_user_id','created_by'] as $localField){if(isset($old[$localField])){$p[$localField]=$old[$localField];}}$p['next_line']=max($p['next_line'],$old['next_line']??1);
                    if(in_array($old['status'],['cancelled','refunded'],true)){$p['status']=$old['status'];}
                    $preservedWarnings=$p['warnings'];$p=self::order_link(VLCRM_Orders_Domain::calculate($p));$p['warnings']=array_values(array_unique(array_merge($p['warnings'],$preservedWarnings)));
                    $kind=self::order_payload($old)==$p?'unchanged':'update';
                }
            }
            $summary[$kind]++;$summary['lines']+=count($p['items']);$summary['total']+=$p['total']??0;if($p['status']==='completed'){$summary['completed']++;}if($p['status']==='on-hold'){$summary['on_hold']++;}
            $entries[]=['kind'=>$kind,'id'=>$old['id']??0,'version'=>$old['version']??0,'order'=>$p,'before'=>$old];
        }
        $id=wp_generate_uuid4();$data=['id'=>$id,'parser_version'=>VLCRM_VERSION,'source_id'=>$sourceId,'source_name'=>$source['name'],'revision'=>self::config()['revision'],'entries'=>$entries,'summary'=>$summary,'errors'=>$parsed['errors'],'skipped'=>$parsed['skipped'],'header_row'=>$parsed['header_row']];
        self::check(false!==$wpdb->insert(self::table('order_imports'),['id'=>$id,'actor'=>get_current_user_id(),'payload'=>wp_json_encode($data),'created_at'=>current_time('mysql',true)]),'Không lưu được bản xem trước.');return $data;
    }
    public static function order_apply($req): array {
        global $wpdb;$b=$req->get_json_params();self::check(!empty($b['confirmed']),'Cần xác nhận nhập hồ sơ đơn, không tác động kho/website.');$wpdb->query('START TRANSACTION');try{
            $c=self::lock_config();$batch=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('order_imports').' WHERE id=%s FOR UPDATE',VLCRM_Domain::text($b['id']??'')));
            self::check($batch&&(int)$batch->actor===get_current_user_id()&&!$batch->applied_at,'Bản xem trước không tồn tại, thuộc người khác hoặc đã áp dụng.');self::check(time()-strtotime($batch->created_at.' UTC')<3600,'Bản xem trước hết hạn 60 phút.');$p=json_decode($batch->payload,true);self::check(($p['parser_version']??'')===VLCRM_VERSION,'Plugin đã đổi; hãy xem trước lại.');self::check($p['revision']===$c['revision'],'Cấu hình đã đổi, hãy xem trước lại.');self::order_source($p['source_id']);$result=['create'=>0,'update'=>0,'unchanged'=>0,'protected'=>0];$counterChanged=false;
            foreach($p['entries'] as $e){$old=$e['id']?self::order_get((int)$e['id'],true):null;self::check(!$e['id']||($old&&$old['version']===$e['version']),'Đơn đã đổi sau xem trước, chưa nhập đợt này.');self::check($e['id']||!self::order_code($e['order']['code']),'Mã đơn vừa được tạo ở phiên khác; hãy xem trước lại.');
                if(in_array($e['kind'],['create','update'],true)){self::order_store($e['order'],$old,'order.import');}$result[$e['kind']]++;
                if(preg_match('/^(\d{2})(\d{2})\d{2}-(\d+)-[A-Z0-9]+$/D',$e['order']['code'],$match)){$month='20'.$match[1].'-'.$match[2];$number=(int)$match[3];if($number>($c['order_counters'][$month]??0)){$c['order_counters'][$month]=$number;$counterChanged=true;}}
            }
            self::check(1===$wpdb->query($wpdb->prepare('UPDATE '.self::table('order_imports').' SET applied_at=%s WHERE id=%s AND applied_at IS NULL',current_time('mysql',true),$batch->id)),'Đợt nhập vừa được áp dụng.');
            if($counterChanged){self::put_config($c);}self::audit('order.import.apply',0,['batch_id'=>$batch->id,'source_id'=>$p['source_id'],'summary'=>$result,'blocked'=>$p['summary']['blocked']]);$wpdb->query('COMMIT');return $result;
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    public static function order_sheet($req): array {
        $b=$req->get_json_params();$s=self::order_source(VLCRM_Domain::text($b['source_id']??''));self::check($s['type']==='sheet','Chọn nguồn Google Sheet đơn hàng.');
        $body=self::response(wp_safe_remote_get('https://docs.google.com/spreadsheets/d/'.rawurlencode($s['spreadsheet_id']).'/export?format=csv&gid='.rawurlencode($s['gid']),['timeout'=>30,'redirection'=>3,'limit_response_size'=>5*1024*1024+1]));
        self::check(strlen($body)<=5*1024*1024&&stripos(ltrim($body),'<html')!==0&&stripos(ltrim($body),'<!doctype')!==0,'Không đọc được CSV; với bảng riêng tư hãy tải Excel rồi chọn cùng nguồn logic để nhập.');
        $fp=fopen('php://temp','r+');fwrite($fp,preg_replace('/^\xEF\xBB\xBF/','',$body));rewind($fp);$matrix=[];while(($row=fgetcsv($fp,0,',','"','\\'))!==false){$matrix[]=$row;self::check(count($matrix)<=5000,'Nguồn vượt 5.000 dòng.');}fclose($fp);return self::order_build_preview($matrix,$s['id']);
    }
}
