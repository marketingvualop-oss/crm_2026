<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Shipments {
    private static function shipments_install(): void {
        global $wpdb;
        $charset=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('shipments')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
order_id bigint unsigned NOT NULL,
provider varchar(20) NOT NULL,
environment varchar(12) NOT NULL,
reference varchar(80) NOT NULL,
tracking varchar(80) DEFAULT NULL,
status varchar(20) NOT NULL,
detail text NOT NULL,
actor bigint unsigned NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY ship_order (provider,environment,order_id),
UNIQUE KEY ship_tracking (provider,environment,tracking)
) ENGINE=InnoDB $charset;");
    }
    private static function vtp_ship_config(): array {
        $c=get_option('vlcrm_vtp_shipping',[]);
        return is_array($c)?$c:[];
    }
    private static function vtp_ship_ready(array $c): bool {
        return !empty($c['scope'])&&in_array($c['env']??'', ['development','production'],true)
            &&!empty($c['warehouse'])&&($c['env']==='development'
                ?!empty($c['dev_key'])
                :!empty(self::vtp_config()['credentials'])&&hash_equals($c['credential_id']??'',hash('sha256',self::vtp_config()['credentials'])));
    }
    private static function vtp_ship_public(bool $admin=false): array {
        $c=self::vtp_ship_config();
        return ['active'=>self::vtp_ship_ready($c),'env'=>$c['env']??'','start'=>$c['start']??'','warehouse'=>$admin?($c['warehouse']['name']??''):''];
    }
    private static function vtp_ship_request(string $env,string $route,string $token='',?array $payload=null): array {
        self::check(in_array($env,['development','production'],true),'Môi trường Viettel Post không hợp lệ.');
        $host=$env==='development'?'https://partnerdev.viettelpost.vn':'https://partner.viettelpost.vn';
        $args=['method'=>$payload===null?'GET':'POST','timeout'=>18,'redirection'=>0,'sslverify'=>true,'limit_response_size'=>524288,'headers'=>['Accept'=>'application/json','Content-Type'=>'application/json']];
        if($payload!==null)$args['body']=wp_json_encode($payload);
        if($token!=='')$args['headers']['Token']=$token;
        $r=wp_safe_remote_request($host.$route,$args);
        $body=is_wp_error($r)?null:json_decode(wp_remote_retrieve_body($r),true);
        $http=is_wp_error($r)?0:(int)wp_remote_retrieve_response_code($r);
        return ['ok'=>$http>=200&&$http<300&&is_array($body)&&($body['error']??false)===false&&(!isset($body['status'])||(int)$body['status']===200),'body'=>is_array($body)?$body:[],'http'=>$http];
    }
    private static function vtp_ship_failure(array $r): array {
        $http=$r['http'];$body=$r['body'];$status=$body['status']??null;
        $status=(is_int($status)||is_string($status)&&preg_match('/^\d{3}$/D',$status))?(int)$status:null;
        $raw=$body['message']??'';
        $message=is_string($raw)?strtolower(substr($raw,0,600)):'';
        $summary='Chưa xác nhận được mã vận đơn. Kiểm tra bên Viettel Post trước khi gửi lại.';
        if($http===0)$summary='CRM không nhận được phản hồi HTTP. Hãng vẫn có thể đã tạo vận đơn.';
        elseif($http>=500)$summary='Máy chủ Viettel Post báo lỗi. Chưa xác định vận đơn đã được tạo hay chưa.';
        elseif(preg_match('/duplicate|already exists|trùng/u',$message))$summary='Viettel Post báo mã bị trùng hoặc đã tồn tại. Hãy đối chiếu mã tham chiếu.';
        elseif(preg_match('/blocking create order|price does not apply/',$message))$summary='Viettel Post báo lỗi cấu hình gửi hoặc dịch vụ không áp dụng. Kiểm tra tài khoản, kho, dịch vụ và tuyến gửi.';
        elseif($http===401||$http===403||preg_match('/token invalid|invalid token|token is required/',$message))$summary='Viettel Post hoặc cổng API từ chối xác thực/quyền gửi. Kiểm tra kết nối API.';
        elseif(preg_match('/incorrect data|invalid/',$message)&&preg_match_all('/\b(?:sender_(?:address|ward|district|province|phone)|receiver_(?:address|ward|district|province|phone)|order_service|money_collection|order_payment|delivery_date|groupaddress_id|product_weight|product_type)\b/',$message,$fields)){
            $summary='Viettel Post báo dữ liệu không hợp lệ: '.implode(', ',array_unique(array_map('strtoupper',$fields[0]))).'.';
        }elseif(!empty($r['ok']))$summary='Viettel Post trả phản hồi thành công nhưng CRM chưa đọc được mã vận đơn hợp lệ.';
        return ['message'=>$summary,'http'=>$http,'api_status'=>$status];
    }
    private static function vtp_ship_token(string $env,array $c): string {
        if($env==='development')return self::vtp_secret(['credentials'=>$c['dev_key']??'']);
        $config=self::vtp_config();
        self::check(!empty($config['credentials']),'Hãy xác thực token Viettel Post thật trước.');
        $r=self::vtp_ship_request($env,'/v2/user/LoginVTP','',['token'=>self::vtp_secret($config)]);
        $token=$r['body']['data']['token']??null;
        self::check($r['ok']&&is_string($token)&&$token!==''&&!preg_match('/[\r\n]/',$token),'Không lấy được phiên Viettel Post thật. Kiểm tra token.');
        return $token;
    }
    private static function vtp_ship_warehouses(string $env,array $c): array {
        $r=self::vtp_ship_request($env,'/v2/user/listInventory',self::vtp_ship_token($env,$c));
        self::check($r['ok']&&is_array($r['body']['data']??null),'Chưa đọc được kho Viettel Post. Kiểm tra môi trường, token và quyền tài khoản.');
        $warehouses=[];
        foreach($r['body']['data'] as $w){
            if(!is_array($w))continue;
            $keys=array_change_key_case($w,CASE_LOWER);
            $id=(int)($keys['groupaddressid']??$keys['groupaddress_id']??0);
            $address=VLCRM_Domain::text($keys['address']??'');$phone=VLCRM_Domain::text($keys['phone']??'');$name=VLCRM_Domain::text($keys['name']??'');
            if(!$id||$address===''||strlen($address)>150||!preg_match('/^[+0-9 ().-]{7,20}$/D',$phone)||$name===''||strlen($name)>150)continue;
            $warehouses[$id]=['id'=>$id,'name'=>$name,'address'=>$address,'phone'=>$phone,'customer'=>(int)($keys['cusid']??$keys['cus_id']??0)];
        }
        return $warehouses;
    }
    public static function vtp_ship_setup($req): array {
        $b=$req->get_json_params();$action=$b['action']??'';$c=self::vtp_ship_config();
        if($action==='disable'){
            delete_option('vlcrm_vtp_shipping');
            return ['settings'=>self::vtp_ship_public(true),'message'=>'Đã tắt tạo vận đơn. Vận đơn đã lưu vẫn hiển thị.'];
        }
        $env=$b['env']??'';
        self::check(in_array($action,['warehouses','enable'],true)&&in_array($env,['development','production'],true),'Chọn môi trường Viettel Post.');
        $candidate=$env==='development'?['dev_key'=>$c['dev_key']??'']:['credential_id'=>hash('sha256',self::vtp_config()['credentials']??'')];
        if ($env==='development' && !empty($b['token'])) {
            $token=$b['token'];self::check(is_string($token)&&preg_match('/\A[!-~]{1,4096}\z/D',trim($token))===1,'Token Partner thử không hợp lệ.');
            $candidate['dev_key']=self::encrypt(trim($token));
        }
        if($action==='enable'&&$env==='production')self::check(($b['live']??false)===true,'Xác nhận bật cho vận đơn thật.');
        $warehouses=self::vtp_ship_warehouses($env,$candidate);
        if($action==='warehouses') return ['warehouses'=>array_values(array_map(static fn($v)=>array_intersect_key($v,array_flip(['id','name','address'])),$warehouses))];
        $warehouse=$warehouses[(int)($b['warehouse_id']??0)]??null;
        self::check($warehouse!==null,'Chọn kho lấy hàng trong danh sách Viettel Post.');
        // A new scope invalidates quotes when the connection or environment is reconfigured.
        $next=$candidate+['scope'=>wp_generate_uuid4(),'env'=>$env,'warehouse'=>$warehouse,'start'=>gmdate('c')];
        self::check(update_option('vlcrm_vtp_shipping',$next,false),'Không lưu được cài đặt vận chuyển.');
        return ['settings'=>self::vtp_ship_public(true),'message'=>'Đã bật Viettel Post cho các đơn đủ điều kiện.'];
    }
    private static function vtp_ship_now(): DateTimeImmutable {
        return new DateTimeImmutable('now',new DateTimeZone('Asia/Ho_Chi_Minh'));
    }
    private static function vtp_key(string $v): string {
        return preg_replace('/[^a-z0-9]/','',VLCRM_Orders_Domain::norm($v));
    }
    private static function vtp_seed_carrier(): void {
        global $wpdb;
        $wpdb->query('START TRANSACTION');
        try {
            $config=self::lock_config();
            $rows=$config['order_lookups']['carrier']??[];$chosen=null;$best=-1;
            foreach($rows as $id=>$entry){
                if(($entry['api_provider']??'')==='viettelpost'){$wpdb->query('COMMIT');return;}
                $names=array_merge([$entry['name']??''],$entry['aliases']??[]);
                if(!array_filter($names,static fn($name)=>str_starts_with(self::vtp_key($name),'viettelpost')))continue;
                $score=(empty($entry['active'])?0:2)+(self::vtp_key($entry['name']??'')==='viettelpost'?1:0);
                if($score>$best){$best=$score;$chosen=$id;}
            }
            if($chosen===null){
                $chosen=wp_generate_uuid4();
                $rows[$chosen]=['id'=>$chosen,'name'=>'Viettel Post','aliases'=>[],'active'=>true,'type'=>'Chuyển phát'];
            }
            $rows[$chosen]['api_provider']='viettelpost';
            $config['order_lookups']['carrier']=$rows;
            self::put_config($config);
            $wpdb->query('COMMIT');
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function vtp_ship_carrier(string $name,array $rows,bool $requireActive=true): bool {
        $key=self::vtp_key($name);
        if($key==='')return false;
        foreach($rows as $row){
            if(($row['api_provider']??'')!=='viettelpost')continue;
            $keys=array_map([self::class,'vtp_key'],array_merge([$row['name']??''],$row['aliases']??[]));
            return (!$requireActive||!empty($row['active']))&&(in_array($key,$keys,true)||str_starts_with($key,'viettelpost'));
        }
        return str_starts_with($key,'viettelpost');
    }
    private static function vtp_ship_blocker(array $o,array $c,?array $rows=null): string {
        $rows=$rows??(self::config()['order_lookups']['carrier']??[]);
        if(!self::vtp_ship_carrier($o['carrier']??'',$rows))return 'Chọn và lưu đơn vị vận chuyển Viettel Post đang sử dụng.';
        if(!empty($o['tracking']))return 'Đơn đã có mã vận đơn.';
        if(!in_array($o['status']??'',['pending','on-hold'],true))return 'Chỉ tạo vận đơn cho Đơn mới, Chưa xử lý hoặc Chờ xử lý.';
        $delivery=self::vtp_key($o['delivery_status']??'');
        if(!in_array($delivery,['','chogiao','chuagiao','chogui','chuagui','choguihang','chuaguihang','chuabangiao','chobangiao','chuaxuly','choxuly'],true))return 'Đơn đã có tiến độ giao hàng. Hãy đối chiếu trước khi gửi.';
        return self::vtp_ship_ready($c)?'':'Viettel Post chưa bật tạo vận đơn.';
    }
    private static function vtp_ship_eligible(array $o,array $c): bool {
        return self::vtp_ship_blocker($o,$c)==='';
    }
    private static function shipment_public($row): array {
        $d=json_decode($row->detail,true)?:[];
        return ['status'=>$row->status,'tracking'=>$row->tracking,'reference'=>$row->reference,'env'=>$row->environment,
            'cod'=>$d['cod']??null,'fee'=>$d['final_fee']??$d['quote_fee']??null,'service'=>$d['service']??'','reported_cod'=>$d['reported_cod']??null,'failure'=>$d['failure']??null];
    }
    private static function vtp_ship_order_list(array $orders): array {
        global $wpdb;
        if(!$orders)return [];
        $c=self::vtp_ship_config();$ids=array_map('intval',array_column($orders,'id'));
        $rows=$wpdb->get_results("SELECT * FROM ".self::table('shipments')." WHERE provider='viettelpost' AND order_id IN (".implode(',',$ids).') ORDER BY id ASC');
        $by=[];$carrierRows=self::config()['order_lookups']['carrier']??[];
        foreach($rows??[] as $r)$by[(int)$r->order_id][]=self::shipment_public($r);
        foreach($orders as &$o){
            $o['shipments']=$by[$o['id']]??[];
            $o['vtp_selected']=self::vtp_ship_carrier($o['carrier']??'',$carrierRows,false);
            $blocker=self::vtp_ship_blocker($o,$c,$carrierRows);
            $last=$o['shipments']?end($o['shipments']):null;
            $retry=$last&&$last['status']==='ready_retry'&&$last['env']===($c['env']??'');
            $o['vtp_can_ship']=$blocker===''&&(!$last||$retry);
            if($last&&$last['status']==='ready_retry'&&!$retry&&$blocker==='')$blocker='Chọn đúng môi trường của lần gửi trước để tạo lại.';

            $o['vtp_blocker']=($o['vtp_selected']&&!$last||$last&&$last['status']==='ready_retry')?$blocker:'';
        }unset($o);
        return $orders;
    }
    private static function vtp_ship_find(int $id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM ".self::table('shipments')." WHERE provider='viettelpost' AND order_id=%d ORDER BY id DESC LIMIT 1",$id));
    }
    private static function vtp_ship_int($v,int $low,int $high,string $error): int {
        self::check((is_int($v)||is_string($v))&&preg_match('/\A\d{1,13}\z/D',(string)$v)&&$v>=$low&&$v<=$high,$error);
        return (int)$v;
    }
    private static function vtp_ship_party(array $n): array {
        $n=array_change_key_case($n,CASE_UPPER);
        $p=(int)($n['PROVINCE_ID']??0);
        $d=(int)($n['DISTRICT_ID']??0);
        $w=(int)($n['WARD_ID']??$n['WARDS_ID']??0);
        self::check($p>0&&$w>0,'Viettel Post chưa xác định được tỉnh/xã. Nhập lại địa chỉ đầy đủ rồi tính cước.');
        return ['province'=>$p,'district'=>$d>0?$d:null,'ward'=>$w,'label'=>VLCRM_Domain::text($n['ADDRESS']??'')?:implode(', ',array_filter(array_map([VLCRM_Domain::class,'text'],[$n['WARD_NAME']??$n['WARDS_NAME']??'',$n['DISTRICT_NAME']??'',$n['PROVINCE_NAME']??''])))];
    }
    public static function vtp_ship_quote($req): array {
        $b=$req->get_json_params();$o=self::order_get((int)($b['id']??0));self::guard145('ship',$o);self::check(empty($o['trashed_at']),'Đơn đang trong thùng rác.');$c=self::vtp_ship_config();
        self::check($o!==null,'Không tìm thấy đơn.');
        $attempt=self::vtp_ship_find($o['id']);
        self::check(!$attempt||($attempt->status==='ready_retry'&&$attempt->environment===($c['env']??'')),'Đơn đã có lần gửi Viettel Post. Hãy kiểm tra mã và trạng thái trước khi thao tác.');
        $blocker=self::vtp_ship_blocker($o,$c);
        self::check($blocker==='',$blocker);
        self::check(($b['packed_tires']??false)===true,'Xác nhận đây là kiện lốp đã đóng gói.');
        self::check($o['total']!==null&&$o['subtotal']!==null,'Điền đủ giá trên đơn trước khi tính cước.');
        $name=VLCRM_Domain::text($o['customer_name']??'');$phone=preg_replace('/[^0-9+]/','',$o['phone1']??'');
        $address=VLCRM_Domain::text($b['address']??'');
        self::check($name!==''&&strlen($name)<=150&&preg_match('/^(?:0\d{9}|\+?84\d{9})$/D',$phone)&&$address!==''&&strlen($address)<=150,'Cần tên, số điện thoại Việt Nam và địa chỉ nhận đầy đủ (tối đa 150 byte).');
        $phone=preg_replace('/^\+?84/','0',$phone);
        $qty=0;$productName='';
        foreach($o['items'] as $line){
            $desc=VLCRM_Domain::text($line['description']??'');
            $label=strtolower(remove_accents($desc.' '.($line['sku']??'')));
            self::check(!preg_match('/ac[\s-]*quy|binh[\s-]*dien|dau[\s-]*(?:nhon|may)|nhot|castrol|acqgs/i',$label),'Đợt thử chỉ nhận kiện lốp; đơn có ắc quy hoặc dầu nhờn.');
            $qty+=(int)$line['qty'];
            if($productName==='')$productName=$desc;
        }
        $productName=wp_html_excerpt($productName?:'Lốp ô tô',40,'');
        self::check($qty>0,'Đơn chưa có sản phẩm.');
        $net=0;foreach($o['payments']??[] as $p)$net+=($p['direction']==='refund'?-1:1)*(int)$p['amount'];
        $remaining=!empty($o['paid_source'])?0:max(0,(int)$o['total']-$net);
        $cod=self::vtp_ship_int($b['cod']??null,0,$remaining,'COD vượt số còn phải thu hoặc không hợp lệ.');
        $payer=$b['payer']??'';self::check(in_array($payer,['sender','receiver'],true),'Chọn bên trả cước.');
        self::check($payer!=='receiver'||(int)$o['shipping']===0,'Đơn đã tính phí ship cho khách. Chọn người gửi trả cước để tránh thu trùng.');
        $w=$c['warehouse'];
        $body=['SENDER_ADDRESS'=>$w['address'],'RECEIVER_ADDRESS'=>$address,'PRODUCT_TYPE'=>'HH','PRODUCT_PRICE'=>(int)$o['subtotal'],'MONEY_COLLECTION'=>$cod,'TYPE'=>1];
        foreach(['weight'=>['PRODUCT_WEIGHT',1000000],'length'=>['PRODUCT_LENGTH',500],'width'=>['PRODUCT_WIDTH',500],'height'=>['PRODUCT_HEIGHT',500]] as $k=>[$api,$max])$body[$api]=self::vtp_ship_int($b[$k]??null,1,$max,'Nhập đúng cân nặng (gram) và ba kích thước kiện (cm), bằng số nguyên dương.');
        $r=self::vtp_ship_request($c['env'],'/v2/order/getPriceAllNlp',self::vtp_ship_token($c['env'],$c),$body);
        self::check($r['ok'],'Viettel Post chưa báo được cước. Kiểm tra địa chỉ, kiện hàng và quyền dịch vụ.');
        $d=$r['body']['data']??$r['body'];
        self::check(is_array($d)&&is_array($d['RESULT']??null),'Viettel Post chưa trả danh sách dịch vụ tương thích.');
        $sender=self::vtp_ship_party(is_array($d['SENDER_ADDRESS']??null)?$d['SENDER_ADDRESS']:[]);
        $recipient=self::vtp_ship_party(is_array($d['RECEIVER_ADDRESS']??null)?$d['RECEIVER_ADDRESS']:[]);
        $services=[];
        foreach($d['RESULT'] as $s){
            $code=$s['MA_DV_CHINH']??'';
            if(is_string($code)&&preg_match('/^[A-Z0-9_-]{1,20}$/Di',$code)&&is_numeric($s['GIA_CUOC']??null)&&$s['GIA_CUOC']>=0)
                $services[$code]=['code'=>$code,'name'=>VLCRM_Domain::text($s['TEN_DICHVU']??$code),'fee'=>(int)$s['GIA_CUOC'],'eta'=>VLCRM_Domain::text($s['THOI_GIAN']??'')];
        }
        self::check((bool)$services,'Không có dịch vụ khả dụng với kiện này.');
        unset($body['TYPE']);
        $body+=['GROUPADDRESS_ID'=>$w['id'],'SENDER_FULLNAME'=>$w['name'],'SENDER_PHONE'=>$w['phone'],'RECEIVER_FULLNAME'=>$name,'RECEIVER_PHONE'=>$phone,
            'PRODUCT_NAME'=>$productName,'PRODUCT_QUANTITY'=>$qty,'ORDER_PAYMENT'=>$payer==='sender'?($cod>0?3:1):($cod>0?2:4),'ORDER_SERVICE_ADD'=>'','ORDER_NOTE'=>''];
        if($w['customer']>0)$body['CUS_ID']=$w['customer'];
        foreach(['SENDER'=>$sender,'RECEIVER'=>$recipient] as $prefix=>$part){
            foreach(['PROVINCE','DISTRICT','WARD'] as $f)$body[$prefix.'_'.$f]=$part[strtolower($f)];
        }
        $id=wp_generate_uuid4();
        self::check(set_transient('vlcrm_vtp_quote_'.$id,['actor'=>get_current_user_id(),'order'=>$o['id'],'version'=>$o['version'],'scope'=>$c['scope'],'env'=>$c['env'],'body'=>$body,'services'=>$services,'retry_key'=>$attempt?$attempt->id.':'.$attempt->updated_at:null],300),'Không lưu được báo cước; thử lại.');
        return ['quote_id'=>$id,'expires_in'=>300,'services'=>array_values($services),'sender'=>$sender,'recipient'=>$recipient,'warehouse'=>$w['name'],'env'=>$c['env'],'cod'=>$cod,'shipping'=>(int)$o['shipping']];
    }
    public static function vtp_ship_create($req): array {
        global $wpdb;
        $b=$req->get_json_params();$c=self::vtp_ship_config();
        $qid=$b['quote_id']??'';
        self::check(is_string($qid)&&preg_match('/^[a-f0-9-]{36}$/D',$qid)&&($b['confirm']??false)===true,'Cần xác nhận địa chỉ, dịch vụ và số tiền trước khi gửi.');
        $q=get_transient('vlcrm_vtp_quote_'.$qid);$service=$b['service']??'';
        self::check(is_array($q)&&$q['actor']===get_current_user_id()&&$q['scope']===($c['scope']??'')&&is_string($service)&&isset($q['services'][$service])&&self::vtp_ship_ready($c),'Báo cước đã hết hạn hoặc cấu hình đã đổi. Vui lòng tính lại.');
        $token=self::vtp_ship_token($q['env'],$c);
        $table=self::table('shipments');
        self::check(false!==$wpdb->query('START TRANSACTION'),'Không thể khóa đơn để gửi.');
        try{
            $o=self::order_get($q['order'],true);self::guard145('ship',$o);self::check(empty($o['trashed_at']),'Đơn đang trong thùng rác.');
            self::check(self::vtp_ship_config()===$c&&self::vtp_ship_ready($c),'Cấu hình kết nối vừa thay đổi. Vui lòng kiểm tra trước khi gửi.');
            self::check($o&&$o['version']===$q['version']&&self::vtp_ship_eligible($o,$c),'Đơn đã thay đổi hoặc không đủ điều kiện. Kiểm tra lại trước khi gửi.');
            $attempt=self::vtp_ship_find($o['id']);
            self::check(!$attempt||($attempt->status==='ready_retry'&&$attempt->environment===$q['env']),'Đơn đã có lần gửi. Kiểm tra trạng thái trước khi thao tác.');
            self::check(($q['retry_key']??null)===($attempt?$attempt->id.':'.$attempt->updated_at:null),'Cần tính lại cước sau khi mở lại lần gửi.');
            $ref=$attempt?$attempt->reference:'VLCRM-'.$o['id'].'-'.substr(hash('sha256',home_url().'|'.$o['code']),0,12);
            $detail=['service'=>$service,'cod'=>$q['body']['MONEY_COLLECTION'],'quote_fee'=>$q['services'][$service]['fee']];
            if($attempt){
                $previous=json_decode($attempt->detail,true)?:[];
                foreach(['retry_at','retry_by','retry_evidence'] as $key)if(isset($previous[$key]))$detail[$key]=$previous[$key];
                $rowId=(int)$attempt->id;
                self::check(1===$wpdb->update($table,['status'=>'checking','detail'=>wp_json_encode($detail),'actor'=>get_current_user_id(),'updated_at'=>current_time('mysql',true)],['id'=>$rowId,'status'=>'ready_retry']),'Không giữ được mã tham chiếu; chưa gửi đơn.');
            }else{
                self::check(1===$wpdb->insert($table,['order_id'=>$o['id'],'provider'=>'viettelpost','environment'=>$q['env'],'reference'=>$ref,'status'=>'checking','detail'=>wp_json_encode($detail),'actor'=>get_current_user_id(),'updated_at'=>current_time('mysql',true)]),'Không giữ được mã tham chiếu; chưa gửi đơn.');
                $rowId=(int)$wpdb->insert_id;
            }
            self::check(false!==$wpdb->query('COMMIT'),'Không xác nhận được lần gửi trong CRM.');
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
        // Reserve before HTTP. An interrupted response remains blocked for manual verification.
        $body=$q['body']+['ORDER_NUMBER'=>$ref,'ORDER_SERVICE'=>$service,'CHECK_UNIQUE'=>true,'DELIVERY_DATE'=>self::vtp_ship_now()->modify('+1 hour')->format('d/m/Y H:i:s')];
        $r=self::vtp_ship_request($q['env'],'/v2/order/createOrder',$token,$body);
        $d=is_array($r['body']['data']??null)?$r['body']['data']:[];
        $tracking=(string)($d['ORDER_NUMBER']??'');
        if($r['ok']&&preg_match('/^[A-Za-z0-9-]{3,80}$/D',$tracking)){
            if(is_numeric($d['MONEY_TOTAL']??null))$detail['final_fee']=(int)$d['MONEY_TOTAL'];
            if(is_numeric($d['MONEY_COLLECTION']??null))$detail['reported_cod']=(int)$d['MONEY_COLLECTION'];
            if(1===$wpdb->update($table,['status'=>'created','tracking'=>$tracking,'detail'=>wp_json_encode($detail),'updated_at'=>current_time('mysql',true)],['id'=>$rowId,'status'=>'checking'])){
                delete_transient('vlcrm_vtp_quote_'.$qid);
                return ['status'=>'created','tracking'=>$tracking,'reference'=>$ref,'env'=>$q['env'],'cod'=>$detail['cod'],'fee'=>$detail['final_fee']??$detail['quote_fee'],'reported_cod'=>$detail['reported_cod']??null];
            }
        }
        $detail['failure']=self::vtp_ship_failure($r);
        if($r['ok']&&preg_match('/^[A-Za-z0-9-]{3,80}$/D',$tracking)){
            $detail['failure']['message']='Hãng đã trả mã nhưng CRM chưa lưu được. Đối chiếu mã đã có bên Viettel Post.';
        }
        $wpdb->update($table,['detail'=>wp_json_encode($detail),'updated_at'=>current_time('mysql',true)],['id'=>$rowId,'status'=>'checking']);
        return ['status'=>'checking','reference'=>$ref,'env'=>$q['env'],'message'=>$detail['failure']['message'],'failure'=>$detail['failure']];

    }
    public static function vtp_ship_reconcile($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        $o=self::order_get((int)($b['id']??0));
        $r=$o?self::vtp_ship_find($o['id']):null;
        self::check($r&&$r->status==='checking'&&($b['reference']??null)===$r->reference,'Lần gửi này không còn ở trạng thái Chờ xác minh.');
        self::check(strtotime($r->updated_at.' UTC')<=time()-90,'Lần gửi có thể vẫn đang xử lý. Chờ ít nhất 90 giây trước khi đối chiếu.');
        if(($b['outcome']??'')==='not_created'){
            self::check(empty($r->tracking)&&empty($o['tracking'])&&($b['confirmed']??false)===true,'Chỉ mở lại sau khi Viettel Post xác nhận chưa tạo vận đơn.');
            $evidence=$b['evidence']??null;
            self::check(is_string($evidence),'Nhập mã yêu cầu hỗ trợ hoặc ghi chú xác nhận từ Viettel Post.');
            $evidence=VLCRM_Domain::text($evidence);
            self::check(strlen($evidence)>=5&&strlen($evidence)<=240,'Nhập mã yêu cầu hỗ trợ hoặc ghi chú xác nhận từ Viettel Post (5–240 byte).');
            $detail=json_decode($r->detail,true)?:[];
            $detail['retry_at']=current_time('mysql',true);$detail['retry_by']=get_current_user_id();$detail['retry_evidence']=$evidence;
            self::check(1===$wpdb->update(self::table('shipments'),['status'=>'ready_retry','detail'=>wp_json_encode($detail),'updated_at'=>current_time('mysql',true)],['id'=>(int)$r->id,'status'=>'checking']),'Không mở lại được; hãy tải lại đơn.');
            return ['status'=>'ready_retry','env'=>$r->environment,'message'=>'Đã mở lại. Vào Tạo vận đơn để xem cước mới và tự xác nhận gửi.'];
        }
        $code=$b['tracking']??'';
        self::check(($b['confirmed']??false)===true&&is_string($code)&&preg_match('/^[A-Za-z0-9-]{3,80}$/D',$code),'Cần mã vận đơn đã kiểm chứng theo mã tham chiếu tại Viettel Post.');
        $detail=json_decode($r->detail,true)?:[];$detail['reconciled_by']=get_current_user_id();
        self::check(1===$wpdb->update(self::table('shipments'),['status'=>'created','tracking'=>$code,'detail'=>wp_json_encode($detail),'updated_at'=>current_time('mysql',true)],['id'=>(int)$r->id,'status'=>'checking']),'Không gắn được mã vận đơn; kiểm tra mã đã dùng ở đơn khác.');
        return ['status'=>'created','tracking'=>$code,'env'=>$r->environment,'message'=>'Đã gắn mã Viettel Post sau khi đối chiếu.'];
    }
}
