<?php
if (!defined('ABSPATH')) { exit; }
/** Stable catalog/source identities and explicit import authority. */
trait VLCRM_Catalog_Sources {
    private static function config(): array {return get_option('vlcrm_catalog_sources',['revision'=>'','terms'=>[],'sources'=>[]]);}
    private static function lock_config(): array {
        global $wpdb;$raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s FOR UPDATE",'vlcrm_catalog_sources'));
        self::check($raw!==null,'Cấu hình chưa sẵn sàng. Hãy tải lại.');return maybe_unserialize($raw);
    }
    private static function put_config(array &$c): void {
        global $wpdb;$c['revision']=wp_generate_uuid4();self::check(false!==$wpdb->update($wpdb->options,['option_value'=>maybe_serialize($c)],['option_name'=>'vlcrm_catalog_sources']),'Không lưu được cấu hình.');wp_cache_delete('vlcrm_catalog_sources','options');wp_cache_delete('alloptions','options');
    }
    private static function clean_name($v): string {return preg_replace('/\s+/u',' ',VLCRM_Domain::text($v));}
    private static function name_key($v): string {return function_exists('mb_strtolower')?mb_strtolower(self::clean_name($v),'UTF-8'):strtolower(self::clean_name($v));}
    private static function lookup_term(array $c,string $type,string $name): ?array {foreach($c['terms'] as $t){if($t['type']===$type&&in_array(self::name_key($name),array_map([self::class,'name_key'],array_merge([$t['name']],$t['aliases']??[])),true)){return $t;}}return null;}
    private static function ref_term(array $c,string $id,string $type,bool $active=true): ?array {if($id===''){return null;}$t=$c['terms'][$id]??null;self::check($t&&$t['type']===$type&&(!$active||$t['active']),'Danh mục/thương hiệu không tồn tại hoặc đã ngừng sử dụng.');return $t;}
    private static function migrate_catalog(): void {
        if(get_option('vlcrm_catalog_sources',null)!==null){self::link_legacy_brands();return;}
        global $wpdb;$s=array_merge(['spreadsheet_id'=>'11h9p9BmrSbxUcwUiCc51oonwrVox1j4aTxm0iChzviE','gid'=>'796936910','tab'=>'KUMHO Full 08_2026','auth_mode'=>'public'],get_option('vlcrm_source',[]));
        $s=array_merge($s,['id'=>'sheet-kumho','type'=>'sheet','name'=>'Google Sheet KUMHO','active'=>true,'default_category_id'=>'','default_brand_id'=>'','allowed_fields'=>[]]);
        $c=['revision'=>wp_generate_uuid4(),'terms'=>[],'sources'=>[$s['id']=>$s]];
        // Migrate only existing brand labels; leave primary source unassigned for explicit review.
        foreach($wpdb->get_col('SELECT payload FROM '.self::table('products').' ORDER BY id') as $raw){$p=json_decode($raw,true);$name=self::clean_name($p['brand']??'');if($name!==''&&!self::lookup_term($c,'brand',$name)){$id=wp_generate_uuid4();$codes=['KUMHO'=>'KUM','MAXXIS'=>'MAX','SAILUN'=>'SAI','DRC'=>'DRC','MICHELIN'=>'MIC','BRIDGESTONE'=>'BRI','ATLANDER'=>'ATL'];$c['terms'][$id]=['id'=>$id,'type'=>'brand','name'=>$name,'code'=>$codes[strtoupper($name)]??'','active'=>true];}}
        add_option('vlcrm_catalog_sources',$c,'',false);self::link_legacy_brands();delete_option('vlcrm_source');
    }
    private static function link_legacy_brands(): void {
        if(!empty(self::config()['brands_linked'])){return;}global $wpdb;$wpdb->query('START TRANSACTION');try{$c=self::lock_config();if(empty($c['brands_linked'])){foreach($wpdb->get_results('SELECT id,payload,version FROM '.self::table('products').' ORDER BY id FOR UPDATE') as $row){$p=json_decode($row->payload,true);if(empty($p['brand_id'])&&!empty($p['brand'])){$t=self::lookup_term($c,'brand',$p['brand']);if($t){$p['brand_id']=$t['id'];self::check(1===$wpdb->query($wpdb->prepare('UPDATE '.self::table('products').' SET payload=%s,version=version+1 WHERE id=%d AND version=%d',wp_json_encode($p),$row->id,$row->version)),'Không chuyển đổi được liên kết thương hiệu.');}}}$c['brands_linked']=true;self::put_config($c);}$wpdb->query('COMMIT');}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function public_sources(array $c): array {return array_values(array_map(static function($s){unset($s['credentials']);$s['has_credentials']=!empty(self::config()['sources'][$s['id']]['credentials']);return $s;},$c['sources']));}
    public static function term_save($req): array {
        global $wpdb;$b=$req->get_json_params();$wpdb->query('START TRANSACTION');try{$c=self::lock_config();self::check(($b['revision']??'')===$c['revision'],'Danh mục đã thay đổi. Hãy tải lại.');$id=VLCRM_Domain::text($b['id']??'');$old=$c['terms'][$id]??null;self::check(!$id||$old,'Không tìm thấy mục.');$type=$old['type']??($b['type']??'');self::check(in_array($type,['category','brand'],true),'Loại danh mục không hợp lệ.');$name=self::clean_name($b['name']??'');self::check($name!==''&&strlen($name)<=160,'Tên cần 1–160 byte.');$same=self::lookup_term($c,$type,$name);self::check(!$same||$same['id']===$id,'Tên đã có trong danh sách, kể cả mục ngừng sử dụng.');$code=strtoupper(VLCRM_Domain::text($b['code']??''));self::check($type!=='brand'||$code===''||(bool)preg_match('/^[A-Z0-9]{2,10}$/D',$code),'Mã hãng cần 2–10 ký tự chữ/số.');if($code!==''&&$type==='brand'){foreach($c['terms'] as $t){self::check($t['type']!=='brand'||$t['id']===$id||$t['code']!==$code,'Mã hãng đã tồn tại.');}}$id=$id?:wp_generate_uuid4();$c['terms'][$id]=['logo'=>$type==='brand'?esc_url_raw($b['logo']??'',['https']):'','id'=>$id,'type'=>$type,'name'=>$name,'aliases'=>array_values(array_unique(array_merge($old['aliases']??[],($old&&$old['name']!==$name)?[$old['name']]:[]))),'code'=>$type==='brand'?$code:'','active'=>!empty($b['active'])];self::put_config($c);self::audit('catalog.save',0,['before'=>$old,'after'=>$c['terms'][$id]]);$wpdb->query('COMMIT');return ['id'=>$id];}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    public static function source_save($req): array {
        global $wpdb;$b=$req->get_json_params();$wpdb->query('START TRANSACTION');try{$c=self::lock_config();self::check(($b['revision']??'')===$c['revision'],'Nguồn đã thay đổi. Hãy tải lại.');$id=VLCRM_Domain::text($b['id']??'');$old=$c['sources'][$id]??null;self::check(!$id||$old,'Không tìm thấy nguồn.');$s=$old??['type'=>$b['type']??'sheet'];self::check(in_array($s['type'],['sheet','file'],true),'Loại nguồn không hợp lệ.');$s['name']=self::clean_name($b['name']??'');self::check($s['name']!==''&&strlen($s['name'])<=160,'Cần tên nguồn tối đa 160 byte.');$s['active']=!empty($b['active']);foreach(['category','brand'] as $type){$k='default_'.$type.'_id';$s[$k]=VLCRM_Domain::text($b[$k]??'');self::ref_term($c,$s[$k],$type,$s[$k]!==($old[$k]??''));}
        $s['allowed_fields']=array_values(array_intersect(['application_ref','note'],is_array($b['allowed_fields']??null)?$b['allowed_fields']:[]));
        if($s['type']==='sheet'){
            $spread=VLCRM_Domain::text($b['spreadsheet_id']??'');if(preg_match('~/spreadsheets/d/([A-Za-z0-9_-]+)~',$spread,$m)){$spread=$m[1];}$gid=VLCRM_Domain::text($b['gid']??'');self::check((bool)preg_match('/^[A-Za-z0-9_-]{10,150}$/D',$spread)&&ctype_digit($gid),'ID bảng tính hoặc GID không hợp lệ.');
            if($old){self::check($spread===$old['spreadsheet_id']&&$gid===$old['gid'],'File/tab định danh nguồn không được đổi. Hãy thêm nguồn mới và gán lại nguồn chính có xác nhận.');}
            foreach($c['sources'] as $other){self::check($other['id']===$id||$other['type']!=='sheet'||$other['spreadsheet_id']!==$spread||$other['gid']!==$gid,'File/tab đã được cấu hình thành một nguồn.');}
            $s['spreadsheet_id']=$spread;$s['gid']=$gid;$s['tab']=VLCRM_Domain::text($b['tab']??'');$s['auth_mode']=$b['auth_mode']??'public';self::check($s['tab']!==''&&in_array($s['auth_mode'],['public','service'],true),'Cần tên tab và cách truy cập hợp lệ.');
            if(!empty($b['service_json'])){$d=json_decode($b['service_json'],true);self::check(is_array($d)&&($d['type']??'')==='service_account'&&!empty($d['private_key'])&&is_email($d['client_email']??''),'JSON Service Account không hợp lệ.');$s['credentials']=self::encrypt(wp_json_encode(['private_key'=>$d['private_key'],'client_email'=>$d['client_email']]));$s['service_email']=$d['client_email'];}
            if(!empty($b['clear_credentials'])){unset($s['credentials'],$s['service_email']);}self::check($s['auth_mode']!=='service'||!empty($s['credentials']),'Nguồn riêng tư cần JSON Service Account.');
        }
        $id=$id?:wp_generate_uuid4();$s['id']=$id;$c['sources'][$id]=$s;self::put_config($c);$safeBefore=$old;$safeAfter=$s;if($safeBefore){unset($safeBefore['credentials']);}$safeAfter['has_credentials']=!empty($s['credentials']);unset($safeAfter['credentials']);self::audit('source.save',0,['id'=>$id,'name'=>$s['name'],'before'=>$safeBefore,'after'=>$safeAfter]);$wpdb->query('COMMIT');return ['id'=>$id];}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function product_refs(array $p,?array $old,array $c): array {
        foreach(['category','brand'] as $type){$k=$type.'_id';$t=self::ref_term($c,$p[$k]??'',$type,($p[$k]??'')!==($old[$k]??''));if($type==='brand'){$p['brand']=$t['name']??'';}}
        $sid=$p['primary_source_id']??'';self::check($sid===''||(isset($c['sources'][$sid])&&($sid===($old['primary_source_id']??'')||!empty($c['sources'][$sid]['active']))),'Nguồn chính không tồn tại.');return $p;
    }
    public static function bulk_products($req): array {
        global $wpdb;$b=$req->get_json_params();$items=$b['items']??[];self::check(is_array($items)&&count($items)>0&&count($items)<=500,'Chọn 1–500 sản phẩm mỗi lần.');$field=$b['field']??'';self::check(in_array($field,['category_id','brand_id','active','primary_source_id'],true),'Trường gán không hợp lệ.');self::check(!empty($b['confirmed']),'Cần xác nhận gán hàng loạt.');$value=VLCRM_Domain::text($b['value']??'');$wpdb->query('START TRANSACTION');try{$c=self::lock_config();self::check(($b['revision']??'')===$c['revision'],'Cấu hình đã đổi. Hãy tải lại.');usort($items,fn($a,$b)=>(int)$a['id']<=>(int)$b['id']);foreach($items as $i){$p=self::get((int)$i['id'],true);self::check($p&&$p['version']===(int)$i['version'],'Sản phẩm đã thay đổi. Hãy tải lại.');$next=$p;if($field==='active'){self::check(in_array($value,['yes','no'],true),'Chọn trạng thái.');$valueBool=$value==='yes';}$next[$field]=$field==='active'?$valueBool:$value;if($field==='primary_source_id'&&$value!==$p['primary_source_id']){$next['source_values']=[];}$next=self::product_refs($next,$p,$c);self::write($next,$p['id'],$p['version'],'product.assign');}$wpdb->query('COMMIT');return ['count'=>count($items)];}catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function source_context(string $id): array {$c=self::config();$s=$c['sources'][$id]??null;self::check($s&&!empty($s['active']),'Hãy chọn nguồn đang sử dụng; cấu hình tại Nguồn dữ liệu.');$s['_config_revision']=$c['revision'];return $s;}
    /** No rejected field may enter the trusted source snapshot. */
    private static function authorized_incoming(array $in,?array $old,array $s,int $row,array &$warnings,array &$conflicts): array {
        if(!$old||($old['primary_source_id']??'')===$s['id']){return $in;}
        $accepted=['sku'=>$in['sku']];
        foreach($in as $k=>$v){if($k==='sku'){continue;}if(in_array($k,$s['allowed_fields']??[],true)){$accepted[$k]=$v;continue;}
            $current=$old[$k]??null;if($k==='category'){$current=self::config()['terms'][$old['category_id']??'']['name']??'';}
            $different=is_numeric($current)&&is_numeric($v)?(float)$current!==(float)$v:(in_array($k,['brand','category'],true)?self::name_key((string)$current)!==self::name_key((string)$v):trim((string)$current)!==trim((string)$v));
            if(in_array($k,['brand','category'],true)){$matched=self::lookup_term(self::config(),$k,(string)$v);if($matched&&$matched['id']===($old[$k.'_id']??'')){$different=false;}}
            if($different){$conflicts[$k]=['before'=>$current,'after'=>$v];$warnings[]=['row'=>$row,'sku'=>$in['sku'],'field'=>$k,'raw'=>(string)$v,'message'=>'Khác nguồn chính hoặc chưa gán nguồn chính: giữ CRM. Có thể chọn Cho phép cập nhật lần này.'];}
        }return $accepted;
    }
    private static function map_terms(array $in,?array $old,array $s,array &$c,array &$proposed,int $row,array &$warnings): array {
        foreach(['category','brand'] as $type){$key=$type.'_id';$name=self::clean_name($in[$type]??'');
            if($name!==''){$t=self::lookup_term($c,$type,$name);if($t&&!$t['active']){$warnings[]=['row'=>$row,'sku'=>$in['sku'],'field'=>$type,'raw'=>$name,'message'=>'Danh mục/thương hiệu đã ngừng sử dụng: giữ liên kết cũ.'];unset($in[$type]);continue;}
                if(!$t){$id=wp_generate_uuid4();$t=['id'=>$id,'type'=>$type,'name'=>$name,'code'=>'','active'=>true];$c['terms'][$id]=$t;$proposed[$id]=$t;}$in[$key]=$t['id'];if($type==='brand'){$in['brand']=$t['name'];}else{unset($in['category']);}
            }elseif(!$old&&!empty($s['default_'.$key])){$t=self::ref_term($c,$s['default_'.$key],$type,false);if($t['active']){$in[$key]=$t['id'];if($type==='brand'){$in['brand']=$t['name'];}}}
        }return $in;
    }
    public static function revise_preview($req): array {
        global $wpdb;$b=$req->get_json_params();$batch=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('imports').' WHERE id=%s',VLCRM_Domain::text($b['id']??'')));
        self::check($batch&&(int)$batch->actor===get_current_user_id()&&!$batch->applied_at,'Không tìm thấy bản xem trước chưa áp dụng của bạn.');$p=json_decode($batch->payload,true);self::check(($p['parser_version']??'')===VLCRM_VERSION&&strtotime($batch->created_at.' UTC')>time()-3600,'Bản xem trước hết hạn. Hãy đọc lại.');$grants=$b['grants']??[];self::check(is_array($grants),'Lựa chọn không hợp lệ.');
        // Rebuild from the stored source matrix, never trust client supplied product values.
        return self::build_preview($p['matrix'],$p['source'],self::source_context($p['source_id']),$grants);
    }
}
