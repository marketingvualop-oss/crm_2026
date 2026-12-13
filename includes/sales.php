<?php
if (!defined('ABSPATH')) { exit; }
trait VLCRM_Sales {
    private static function sales_install(): void {
        global $wpdb;$c=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('drafts')." (
id varchar(40) NOT NULL,
actor bigint unsigned NOT NULL,
payload longtext NOT NULL,
version bigint unsigned NOT NULL DEFAULT 1,
order_id bigint unsigned NOT NULL DEFAULT 0,
updated_at datetime NOT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('order_requests')." (
id varchar(80) NOT NULL,
actor bigint unsigned NOT NULL,
hash varchar(64) NOT NULL,
order_id bigint unsigned NOT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('prints')." (
id varchar(80) NOT NULL,
actor bigint unsigned NOT NULL,
order_id bigint unsigned NOT NULL,
hash varchar(64) NOT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY order_id (order_id)
) ENGINE=InnoDB $c;");
    }
    private static function sales_seed(): void {
        global $wpdb;$wpdb->query('START TRANSACTION');try{$c=self::lock_config();if(empty($c['sales110_seeded'])){
            $rows=$wpdb->get_results('SELECT payload FROM '.self::table('orders').' ORDER BY id ASC LIMIT 5000');
            foreach($rows as $r){$o=json_decode($r->payload,true);foreach(['lead_source','tags'] as $f){$values=$f==='tags'?preg_split('/[;,\n]+/u',$o[$f]??''):[$o[$f]??''];foreach($values as $name){$name=VLCRM_Orders_Domain::text($name);if($name==='')continue;$found=false;foreach($c['order_lookups'][$f]??[] as $v){if(self::lookup_key($v['name'])===self::lookup_key($name)){$found=true;break;}}if(!$found){$id=wp_generate_uuid4();$c['order_lookups'][$f][$id]=['id'=>$id,'name'=>$name,'active'=>true,'aliases'=>[],'color'=>''];}}}}
            $c['sales110_seeded']=true;self::put_config($c);} $wpdb->query('COMMIT');
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function sales_unify_sources(): void {
        global $wpdb;$wpdb->query('START TRANSACTION');try{$c=self::lock_config();if(empty($c['sources111_unified'])){
            $items=$c['order_lookups']['page']??[];$ids=[];
            foreach($c['order_lookups']['lead_source']??[] as $oldId=>$v){
                $found=null;foreach($items as $id=>$item){foreach(array_merge([$item['name']],$item['aliases']??[]) as $alias){if(self::lookup_key($alias)===self::lookup_key($v['name'])){$found=$id;break 2;}}}
                if($found!==null){if(empty($items[$found]['color'])&&!empty($v['color']))$items[$found]['color']=$v['color'];}
                else{$found=isset($items[$oldId])?wp_generate_uuid4():$oldId;$copy=$v;$copy['id']=$found;$copy['aliases']=[];$items[$found]=$copy;}
                $ids[$oldId]=$found;
                foreach($v['aliases']??[] as $alias){$taken=false;foreach($items as $id=>$item){foreach(array_merge([$item['name']],$item['aliases']??[]) as $name){if(self::lookup_key($name)===self::lookup_key($alias)){$taken=true;break 2;}}}if(!$taken)$items[$found]['aliases'][]=$alias;}
            }
            $c['legacy_source_lookups']=$c['order_lookups']['lead_source']??[];$c['source_legacy_ids']=$ids;
            $c['order_lookups']['page']=$items;$c['order_lookups']['lead_source']=$items;$c['sources111_unified']=true;self::put_config($c);
            self::audit('order.sources.unify',0,['count'=>count($items)]);
        }$wpdb->query('COMMIT');}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function sales_fix_call_source(): void {
        global $wpdb;$wpdb->query('START TRANSACTION');
        try {
            $c=self::lock_config();
            if(empty($c['sources112_call_fixed'])){
                $items=$c['order_lookups']['page']??[];
                $matches=array_filter($items,fn($v)=>VLCRM_Orders_Domain::is_call_zalo($v['name']));
                $id=array_search('Call/Zalo',array_column($matches,'name','id'),true);
                if($id===false)$id=array_key_first($matches)??wp_generate_uuid4();
                $entry=$items[$id]??['id'=>$id,'name'=>'Call/Zalo','active'=>true,'aliases'=>[],'color'=>''];
                $aliases=['Call Zalo','Điện thoại/Zalo'];
                foreach($matches as $oldId=>$item){
                    $aliases=array_merge($aliases,[$item['name']],$item['aliases']??[]);
                    if(empty($entry['color'])&&!empty($item['color']))$entry['color']=$item['color'];
                    if($oldId!==$id){
                        $c['source_legacy_ids'][$oldId]=$id;
                        foreach($c['source_legacy_ids'] as &$mapped){if($mapped===$oldId)$mapped=$id;}unset($mapped);
                        unset($items[$oldId]);
                    }
                }
                $used=[self::lookup_key('Call/Zalo')=>true];
                foreach($items as $otherId=>$other){if($otherId===$id)continue;foreach(array_merge([$other['name']],$other['aliases']??[]) as $name)$used[self::lookup_key($name)]=true;}
                $entry['name']='Call/Zalo';$entry['aliases']=[];
                foreach($aliases as $alias){$key=self::lookup_key($alias);if(!isset($used[$key])){$entry['aliases'][]=$alias;$used[$key]=true;}}
                $items[$id]=$entry;
                $c['order_lookups']['page']=$items;$c['order_lookups']['lead_source']=$items;
                $c['sources112_call_fixed']=true;self::put_config($c);
            }
            $wpdb->query('COMMIT');
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function phone_key($p): string {$s=preg_replace('/[^0-9+]/','',VLCRM_Orders_Domain::phone($p));if(strpos($s,'+84')===0){$s='0'.substr($s,3);}elseif(strpos($s,'84')===0&&strlen($s)===11){$s='0'.substr($s,2);}return $s;}
    private static function sales_draft(string $id,bool $lock=false) {
        global $wpdb;$r=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('drafts').' WHERE id=%s'.($lock?' FOR UPDATE':''),$id));
        self::check($r&&((int)$r->actor===get_current_user_id()||current_user_can('vlcrm_import')),'Không tìm thấy nháp hoặc không có quyền truy cập.');return $r;
    }
    public static function drafts_list($req): array {
        global $wpdb;$where=current_user_can('vlcrm_import')?'':$wpdb->prepare(' AND actor=%d',get_current_user_id());
        $rs=$wpdb->get_results('SELECT * FROM '.self::table('drafts').' WHERE order_id=0'.$where.' ORDER BY updated_at DESC LIMIT 201');
        return ['drafts'=>array_map(fn($r)=>['draft_id'=>$r->id,'draft_version'=>(int)$r->version,'actor'=>(int)$r->actor,'updated_at'=>$r->updated_at,'order'=>self::project_proposal_lines(VLCRM_Orders_Domain::unify_source(json_decode($r->payload,true)))],array_slice($rs,0,200)),'truncated'=>count($rs)>200];
    }
    public static function draft_save($req): array {
        global $wpdb;$b=$req->get_json_params();$o=$b['order']??null;self::check(is_array($o)&&strlen(wp_json_encode($o))<200000,'Nháp vượt giới hạn hoặc không hợp lệ.');
        $id=VLCRM_Domain::text($b['draft_id']??'');self::check(!$id||preg_match('/^[A-Za-z0-9-]{12,40}$/D',$id),'Mã nháp không hợp lệ.');
        $wpdb->query('START TRANSACTION');try{self::lock_config();$old=$id?self::sales_draft($id,true):null;self::check(!$old||(!(int)$old->order_id&&(int)$old->version===(int)($b['draft_version']??0)),'Nháp đã đổi hoặc đã chuyển thành đơn.');
            $safe=array_intersect_key($o,array_flip(['date','customer_name','phone1','phone2','province','address','lead_source','page','tags','salesperson','carrier','tracking','delivery_status','shipping','notes','receipt_method','delivery_note','items','customer_id','create_customer','source_abbr']));
            $safe=VLCRM_Orders_Domain::unify_source($safe);$safe['status']='pending';$safe['paid_source']=false;$safe['order_discount']=0;
            self::check(is_array($safe['items']??[])&&count($safe['items']??[])<=200,'Tối đa 200 dòng sản phẩm.');
            $items=$safe['items']??[];foreach($items as &$l){$l=array_intersect_key($l,array_flip(['sku','description','qty','unit_price','reference_price','proposal_id']));$l['line_id']='';}unset($l);$safe['items']=$items;self::project_proposal_lines($safe,true);
            if($old){self::check(1===$wpdb->query($wpdb->prepare('UPDATE '.self::table('drafts').' SET payload=%s,version=version+1,updated_at=%s WHERE id=%s AND version=%d',wp_json_encode($safe),current_time('mysql',true),$id,$old->version)),'Nháp đã đổi.');$v=(int)$old->version+1;}
            else{$id=wp_generate_uuid4();self::check(false!==$wpdb->insert(self::table('drafts'),['id'=>$id,'actor'=>get_current_user_id(),'payload'=>wp_json_encode($safe),'version'=>1,'order_id'=>0,'updated_at'=>current_time('mysql',true)]),'Không lưu được nháp.');$v=1;}
            self::audit('order.draft.save',0,['draft_id'=>$id,'version'=>$v]);$wpdb->query('COMMIT');return ['draft_id'=>$id,'draft_version'=>$v];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function sales_match($req): array {
        global $wpdb;$b=$req->get_json_params();$phones=array_values(array_filter(array_map([self::class,'phone_key'],[$b['phone1']??'',$b['phone2']??''])));$matches=[];
        if(!$phones)return ['customers'=>[]];
        foreach($phones as $phone){self::check(strlen($phone)>=6&&strlen($phone)<=20,'Nhập đủ số điện thoại để tìm khách.');}
        $rs=$wpdb->get_results('SELECT * FROM '.self::table('customers').' ORDER BY id ASC LIMIT 10001');self::check(count($rs)<=10000,'Danh bạ vượt giới hạn tìm kiếm hiện tại.');
        foreach($rs as $row){$c=self::customer_row($row);if(array_intersect($phones,array_filter([self::phone_key($c['phone1']),self::phone_key($c['phone2'])]))){$matches[]=$c;}}
        return ['customers'=>array_slice($matches,0,30),'truncated'=>count($matches)>30];
    }
    private static function sales_order_flags(array $o,array $orders): array {
        $repeat=[];$ownId=(int)($o['id']??0);$customer=(int)($o['customer_id']??0);
        if($customer){foreach($orders as $p){if($p['id']!==$ownId&&($p['customer_id']??0)===$customer&&$p['status']==='completed'&&($p['date']<$o['date']||($p['date']===$o['date']&&(!$ownId||$p['id']<$ownId)))){$repeat[]=$p['code'];}}}
        $o['repeat_orders']=$repeat;$o['repeat_customer']=count($repeat)>0;
        $o['needs_reprint']=!empty($o['printed'])&&!in_array($o['printed']['hash'],[self::print_hash($o),self::print_hash($o,true)],true);return $o;
    }
    public static function sales_validate($req): array {
        global $wpdb;$b=$req->get_json_params();$o=$b['order']??[];self::check(is_array($o)&&strlen(wp_json_encode($o))<1000000,'Đơn không hợp lệ.');$warnings=[];$errors=[];$duplicates=[];
        if(!count($o['items']??[]))$errors[]='Chọn ít nhất một sản phẩm.';
        foreach($o['items']??[] as $i=>$l){$prefix='Sản phẩm '.($i+1).': ';if(!is_numeric($l['qty']??null)||$l['qty']<=0||floor((float)$l['qty'])!=$l['qty'])$errors[]=$prefix.'SL phải là số nguyên dương.';
            if(($l['unit_price']??null)===null||$l['unit_price']==='')$warnings[]=$prefix.'chưa có giá bán thực tế.';
            elseif(!is_numeric($l['unit_price'])||$l['unit_price']<0)$errors[]=$prefix.'giá bán không hợp lệ.';
            if(!empty($l['proposal_id'])){
                $linked=self::project_proposal_lines(['items'=>[$l]],true)['items'][0];
                if($linked['proposal_status']==='rejected')$warnings[]=$prefix.'đề xuất đã bị từ chối, cần đối chiếu.';
                continue;
            }
            $p=!empty($l['sku'])?self::sku(strtoupper($l['sku'])):null;if(!$p)$warnings[]=$prefix.'SKU chưa khớp danh mục.';elseif(empty($p['active'])||$p['stock_mode']==='out'||($p['stock_mode']==='quantity'&&$p['qty']<=0))$warnings[]=$prefix.'sản phẩm hết hàng hoặc ngừng kinh doanh.';
        }
        $orders=array_map([self::class,'order_row'],$wpdb->get_results('SELECT * FROM '.self::table('orders').' ORDER BY id DESC LIMIT 5001'));$orders=array_values(array_filter($orders,fn($o)=>self::allow145('view',$o)&&empty($o['trashed_at'])));self::check(count($orders)<=5000,'Vượt giới hạn 5.000 đơn đối chiếu; cần phân trang máy chủ.');
        $ps=array_filter([self::phone_key($o['phone1']??''),self::phone_key($o['phone2']??'')]);$skus=array_filter(array_column($o['items']??[],'sku'));$day=$o['date']??'';
        foreach($orders as $x){if($x['id']===(int)($o['id']??0)||in_array($x['status'],['cancelled','refunded','failed'],true))continue;
            if($ps&&array_intersect($ps,array_filter([self::phone_key($x['phone1']),self::phone_key($x['phone2'])]))&&array_intersect($skus,array_column($x['items'],'sku'))&&abs(strtotime($day.' UTC')-strtotime($x['date'].' UTC'))<=86400){$duplicates[]=['id'=>$x['id'],'code'=>$x['code'],'date'=>$x['date'],'status'=>$x['status']];}}
        $flag=self::sales_order_flags($o,$orders);return ['errors'=>$errors,'warnings'=>$warnings,'duplicates'=>$duplicates,'repeat_customer'=>$flag['repeat_customer'],'repeat_orders'=>$flag['repeat_orders']];
    }
    private static function print_values(array $o, bool $legacy=false): array {
        $out=array_intersect_key($o,array_flip(['code','date','customer_name','phone1','phone2','province','address','carrier','tracking','subtotal','shipping','order_discount','total','items']));
        $out['items']=array_map(fn($l)=>array_intersect_key($l,array_flip(['line_id','sku','description','qty','unit_price','total'])),$o['items']);
        if(!$legacy){
            $payments=$o['payments']??[];
            $out['net_received']=array_reduce($payments,fn($n,$p)=>$n+($p['direction']==='refund'?-1:1)*(int)$p['amount'],0);
            $out['has_payments']=count($payments)>0;
            foreach(['paid_source','status','delivery_note'] as $k){if(array_key_exists($k,$o))$out[$k]=$o[$k];}
        }
        return $out;
    }
    private static function print_hash(array $o, bool $legacy=false): string {
        return hash('sha256',wp_json_encode(self::print_values($o,$legacy)));
    }
    private static function store_defaults(): array {
        return ['name'=>'VUA LỐP HƯNG THỊNH','tagline'=>'PHÂN PHỐI LỐP & ẮC QUY','address'=>'','contact'=>'','phone'=>'0969 062 619','logo_id'=>0];
    }
    private static function store_logo_url(int $id): string {
        if(!$id || !in_array(get_post_mime_type($id),['image/png','image/jpeg','image/webp','image/gif'],true)) return '';
        return esc_url_raw((string)wp_get_attachment_image_url($id,'medium'),['http','https']);
    }
    private static function expose_brand(array $brand): array {
        $brand['logo_url']=self::store_logo_url((int)($brand['logo_id']??0));
        return $brand;
    }
    private static function store_profile(): array {
        $store=get_option('vlcrm_store_profile',[]);
        return self::expose_brand(array_replace(self::store_defaults(),is_array($store)?$store:[]));
    }
    private static function validated_brand(array $input): array {
        $brand=[];
        foreach(['name'=>180,'tagline'=>140,'contact'=>140,'phone'=>45,'address'=>300] as $key=>$limit){
            $value=$input[$key]??'';
            self::check(is_string($value),'Thông tin cửa hàng không hợp lệ.');
            $brand[$key]=sanitize_text_field($value);
            $len=preg_match_all('/./us',$brand[$key]);
            self::check($len!==false&&$len<=$limit,'Thông tin cửa hàng quá dài.');
        }
        self::check($brand['name']!=='','Cần nhập tên cửa hàng.');
        self::check($brand['phone']===''||(bool)preg_match('/^\+?[0-9(). \/-]+$/D',$brand['phone'])&&strlen(preg_replace('/\D/','',$brand['phone']))>=6,'Số điện thoại cửa hàng không hợp lệ.');
        $id=$input['logo_id']??0;
        self::check(is_int($id)&&$id>=0&&(!$id||self::store_logo_url($id) !== ''),'Chọn logo JPG, PNG, WEBP hoặc GIF trong thư viện ảnh WordPress.');
        $brand['logo_id']=$id;
        return $brand;
    }
    public static function store_profile_save($req): array {
        $data=$req->get_json_params();self::check(is_array($data),'Thông tin cửa hàng không hợp lệ.');
        $store=self::validated_brand($data);
        if($store!==get_option('vlcrm_store_profile',null)&&!update_option('vlcrm_store_profile',$store,false)){
            throw new RuntimeException('Không lưu được hồ sơ cửa hàng.');
        }
        return ['store'=>self::expose_brand($store)];
    }
    private static function print_template(): ?array {
        $t=get_option('vlcrm_print_template',null);
        if(!is_array($t))return null;
        if(isset($t['brand'])&&is_array($t['brand']))$t['brand']=self::expose_brand($t['brand']);
        return $t;
    }
    public static function print_template_save($req): array {
        $p=$req->get_json_params();
        $keys=['logo','order','customer','phone','address','carrier','items','sku','subtotal','shipping','total'];
        $blocks=$p['blocks']??null;
        self::check(is_array($blocks)&&count($blocks)===count($keys),'Danh sách khối không hợp lệ.');
        $clean=[];$seen=[];
        foreach($blocks as $b){
            self::check(is_array($b)&&in_array($b['key']??null,$keys,true)&&!in_array($b['key'],$seen,true)&&is_bool($b['visible']??null),'Khối in không hợp lệ hoặc bị trùng.');
            $seen[]=$b['key'];$clean[]=['key'=>$b['key'],'visible'=>$b['visible']];
        }
        self::check(in_array(true,array_column($clean,'visible'),true),'Cần bật ít nhất một khối.');
        $font=$p['font']??0;$margin=$p['margin']??0;
        self::check(is_int($font)&&$font>=8&&$font<=13&&is_int($margin)&&$margin>=2&&$margin<=8,'Cỡ chữ hoặc lề ngoài giới hạn.');
        $width=$p['logo_width']??20;$height=$p['logo_height']??11;
        self::check(is_int($width)&&$width>=8&&$width<=38&&is_int($height)&&$height>=6&&$height<=25,'Khung logo ngoài giới hạn (rộng 8–38 mm, cao 6–25 mm).');
        $brand=$p['brand']??null;
        self::check($brand===null||is_array($brand),'Thông tin riêng của mẫu không hợp lệ.');
        $template=['blocks'=>$clean,'font'=>$font,'margin'=>$margin,'logo_width'=>$width,'logo_height'=>$height,'brand'=>$brand===null?null:self::validated_brand($brand)];
        if($template!==get_option('vlcrm_print_template',null)&&!update_option('vlcrm_print_template',$template,false)){
            throw new RuntimeException('Không lưu được mẫu in.');
        }
        return ['template'=>self::print_template()];
    }
    public static function print_preview($req): array {
        $b=$req->get_json_params();$ids=$b['ids']??[];self::check(is_array($ids)&&count($ids)>0&&count($ids)<=50,'Chọn 1–50 đơn để in.');$out=[];
        foreach(array_unique(array_map('intval',$ids)) as $id){$o=self::order_get($id);self::guard145('print',$o);self::check($o!==null&&empty($o['trashed_at']),'Không tìm thấy đơn in.');$out[]=['order'=>self::print_values($o),'hash'=>self::print_hash($o),'id'=>$id];}return ['orders'=>$out,'template'=>self::print_template(),'store'=>self::store_profile()];
    }
    public static function print_confirm($req): array {
        global $wpdb;$b=$req->get_json_params();self::check(!empty($b['confirmed']),'Xác nhận sau khi in thành công.');$token=VLCRM_Domain::text($b['event_id']??'');self::check((bool)preg_match('/^[a-zA-Z0-9-]{12,80}$/D',$token),'Mã lần in không hợp lệ.');
        $wpdb->query('START TRANSACTION');try{self::lock_config();$id=(int)($b['id']??0);$o=self::order_get($id,true);self::check($o!==null,'Không tìm thấy đơn.');$prior=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('prints').' WHERE id=%s',$token));
            if($prior){self::check((int)$prior->order_id===$id&&(int)$prior->actor===get_current_user_id()&&$prior->hash===($b['hash']??''),'Mã lần in đã dùng.');$wpdb->query('COMMIT');return ['order'=>$o,'duplicate'=>true];}
            self::check(hash_equals(self::print_hash($o),$b['hash']??''),'Nội dung đơn đã đổi sau khi mở phiếu; cần in lại.');$old=$o;$at=current_time('mysql',true);
            self::check(false!==$wpdb->insert(self::table('prints'),['id'=>$token,'actor'=>get_current_user_id(),'order_id'=>$id,'hash'=>$b['hash'],'created_at'=>$at]),'Không lưu được lần in.');
            $o['printed']=['hash'=>$b['hash'],'count'=>(int)($o['printed']['count']??0)+1,'at'=>$at,'actor'=>get_current_user_id(),'name'=>wp_get_current_user()->display_name];$o=self::order_store($o,$old,'order.print.confirm');$wpdb->query('COMMIT');return ['order'=>$o];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
}
