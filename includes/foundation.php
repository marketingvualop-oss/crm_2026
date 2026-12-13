<?php
defined('ABSPATH') || exit;
trait VLCRM_Foundation {
    private static function foundation_install(): void {
        global $wpdb;
        require_once ABSPATH.'wp-admin/includes/upgrade.php';
        $table=self::table('product_specs');
        dbDelta("CREATE TABLE $table (
product_id bigint unsigned NOT NULL,
cost bigint unsigned DEFAULT NULL,
specs longtext NOT NULL,
PRIMARY KEY  (product_id)
) ENGINE=InnoDB ".$wpdb->get_charset_collate().";");
        if($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($table)))===$table){
            update_option('vlcrm_specs_schema','1',false);
        }
    }
    private static function cost_access(): bool {
        return current_user_can('vlcrm_edit') && (current_user_can('manage_options') || current_user_can('vlcrm_cost'));
    }
    private static function foundation_data(array $ids): array {
        global $wpdb;
        $locks=$costs=$values=[];
        $select=self::cost_access()?'product_id,specs,cost':'product_id,specs';
        if($ids && get_option('vlcrm_specs_schema')==='1'){
            foreach($wpdb->get_results("SELECT $select FROM ".self::table('product_specs').' WHERE product_id IN ('.implode(',',$ids).')') as $r){
                $values[$r->product_id]=json_decode($r->specs,true)?:[];
                if(!empty($values[$r->product_id]['_locked']))$locks[$r->product_id]=true;unset($values[$r->product_id]['_locked']);if(isset($r->cost))$costs[$r->product_id]=(int)$r->cost;
            }
        }
        return ['connections'=>current_user_can('vlcrm_settings')?(object)(self::config()['connections']??[]):null,'costLocks'=>self::cost_access()?(object)$locks:null,'profiles'=>(object)self::templates(self::config()),'specs'=>(object)$values,'costs'=>(object)$costs,'specs_ready'=>get_option('vlcrm_specs_schema')==='1'];
    }
    public static function save_profile($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        $wpdb->query('START TRANSACTION');
        try{
            $c=self::lock_config();
            self::check(($b['revision']??null)===$c['revision'],'Cấu hình đã thay đổi. Hãy tải lại.');
            $id=(string)($b['category']??'');
            self::check($id!=='','Chọn danh mục.');
            self::ref_term($c,$id,'category',false);
            $brands=array_unique(array_map('strval',$b['brands']??[]));
            foreach($brands as $brand)self::ref_term($c,$brand,'brand',false);
            $fields=[];
            self::check(is_array($b['fields'])&&count($b['fields'])<=60,'Tối đa 60 thuộc tính.');
            foreach($b['fields'] as $f){
                $key=(string)$f['key'];
                $name=sanitize_text_field($f['name']);
                self::check(preg_match('/^[a-z][a-z0-9_]{0,39}$/D',$key)&&!isset($fields[$key])&&$name!==''&&!in_array($key,['constructor','prototype'],true),'Kiểm tra tên và mã thuộc tính, không được trùng.');
                self::check(in_array($f['type'],['text','number','select'],true),'Kiểu không hợp lệ.');
                $choices=array_values(array_unique(array_filter(array_map('sanitize_text_field',$f['choices']??[]),'strlen')));
                self::check($f['type']!=='select'||$choices,'Hãy nhập các lựa chọn.');
                $fields[$key]=['key'=>$key,'name'=>$name,'type'=>$f['type'],'example'=>sanitize_text_field($f['example']??''),'choices'=>$choices,'unit'=>sanitize_text_field($f['unit']??''),'parent'=>sanitize_key($f['parent']??''),'filter'=>!empty($f['filter'])];
            }
            foreach($fields as $f){$path=[];while($f['parent']!==''){self::check(isset($fields[$f['parent']])&&!isset($path[$f['key']]),'Thuộc tính cha không tồn tại hoặc phụ thuộc vòng.');$path[$f['key']]=1;$f=$fields[$f['parent']];}}
            $main=(string)($b['main']??'');
            self::check(!$main||isset($fields[$main]),'Chọn lại thuộc tính chính.');
            $profile=['main'=>$main,'fields'=>array_values($fields),'brands'=>array_values($brands)];
            self::check(strlen(wp_json_encode($profile))<100000,'Bộ thuộc tính quá lớn.');
            $c['profiles'][$id]=$profile;
            self::put_config($c);
            $wpdb->query('COMMIT');
            wp_cache_delete('vlcrm_catalog_sources','options');
            return ['profiles'=>self::templates($c),'config_revision'=>$c['revision']];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function save_specs(array $body,array $p,array $config): void {
        global $wpdb;
        if(!isset($body['specs'])&&!array_key_exists('cost',$body))return;
        $table=self::table('product_specs');
        $id=(int)$p['id'];
        $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE product_id=%d FOR UPDATE",$id));
        self::check(!$wpdb->last_error,'Không đọc được bảng thuộc tính.');
        $cost=$row->cost??null;
        if(array_key_exists('cost',$body)){
            self::check(self::cost_access(),'Không có quyền sửa giá nhập.');
            $cost=trim((string)$body['cost']);
            self::check($cost===''||preg_match('/^[0-9]{1,14}$/D',$cost),'Giá nhập phải là số nguyên không âm.');
            if($cost==='')$cost=null;
        }
        $values=json_decode($row->specs??'[]',true)?:[];
        if(isset($body['cost_lock'])&&self::cost_access())$values['_locked']=(bool)$body['cost_lock'];
        $cat=$p['category_id']??'';
        if(isset($body['specs'])){
            self::check(($body['revision']??null)===$config['revision'],'Cấu hình thay đổi, hãy tải lại.');
            foreach(self::templates($config)[$cat]['fields']??[] as $f){
                $k=$f['key'];
                if(!isset($body['specs'][$k]))continue;
                $v=sanitize_text_field($body['specs'][$k]);
                if($v!==''&&$f['type']==='number')self::check(is_numeric($v),'Kiểm tra '.$f['name']);
                if($v!==''&&$f['type']==='select')self::check(in_array($v,$f['choices'],true),'Chọn lại '.$f['name']);
                $values[$cat][$k]=$v;
            }
        }
        self::check(false!==$wpdb->replace($table,['product_id'=>$id,'cost'=>$cost,'specs'=>wp_json_encode($values)]),'Không lưu được giá nhập hoặc thuộc tính.');
    }
}
