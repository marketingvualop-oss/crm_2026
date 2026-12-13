<?php
defined('ABSPATH') || exit;
trait VLCRM_Integration {
    public static function fill_dimensions($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        self::check(!empty($b['confirm'])&&is_array($b['items'])&&count($b['items'])>0&&count($b['items'])<=100,'Chọn từ 1 đến 100 sản phẩm đã xem trước.');
        $wpdb->query('START TRANSACTION');
        try{
            $c=self::lock_config();
            self::check($c['revision']===($b['revision']??''),'Cấu hình đã thay đổi.');
            $profiles=self::templates($c);$count=0;
            foreach($b['items'] as $item){
                $id=(int)$item['id'];$p=self::get($id,true);
                self::check($p&&$p['version']===(int)$item['version'],'Dữ liệu đã thay đổi, hãy tải lại.');
                $cat=$p['category_id']??'';
                $fields=array_column($profiles[$cat]['fields']??[],null,'key');
                $size=preg_replace('/\s+/','',strtoupper($p['size']));
                if(!preg_match('/^(?:LT)?(?:(\d{3})\/(\d{2})|\d{3}|\d{1,2}\.\d{2})(?:ZR|R|-)(\d{2})(?:C|LT)?$/D',$size,$m))continue;
                $prev=self::foundation_data([$id])['specs'][$id][$cat]??[];
                $new=[];
                foreach(['rim'=>$m[3],'width_mm'=>$m[1],'ratio'=>$m[2]] as $k=>$v){
                    if($v!==''&&isset($fields[$k])&&($prev[$k]??'')==='')$new[$k]=$v;
                }
                if(!$new)continue;
                self::check(1===$wpdb->query($wpdb->prepare('UPDATE '.self::table('products').' SET version=version+1, updated_at=%s WHERE id=%d AND version=%d',current_time('mysql',true),$id,$p['version'])),'Không thể cập nhật phiên bản.');
                self::save_specs(['revision'=>$c['revision'],'specs'=>$new],$p,$c);
                self::audit('specs.fill',$id,['added'=>$new]);$count++;
            }
            $wpdb->query('COMMIT');return ['count'=>$count];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function templates(array $c): array {
        $profiles=$c['profiles']??[];
        foreach($c['terms'] as $t){
            $id=$t['id'];
            if($t['type']!=='category'||isset($profiles[$id]))continue;
            $name=VLCRM_Domain::norm($t['name']);
            $list=match(true){
                str_contains($name,'ac quy')=>'capacity_ah:Dung lượng:Ah,voltage:Điện áp:V,model:Model,pole:Vị trí cọc,technology:Công nghệ',
                str_contains($name,'dau')=>'volume_l:Dung tích:L,viscosity:Độ nhớt,series:Dòng sản phẩm,standard:Tiêu chuẩn',
                str_contains($name,'sam')=>'size:Kích thước,rim:Vành:inch,construction:Loại bố,valve:Mã van',
                str_contains($name,'yem')=>'size:Kích thước,rim:Vành:inch,construction:Loại bố',
                str_contains($name,'lop')=>'size:Kích thước,rim:Vành:inch,width_mm:Chiều rộng:mm,ratio:Tỷ lệ:%,tread:Mã gai,pr:PR,load:Chỉ số tải,speed:Tốc độ,features:Đặc tính',
                default=>'model:Model'
            };
            $fields=[];
            foreach(explode(',',$list.',origin:Xuất xứ') as $entry){
                [$key,$label,$unit]=array_pad(explode(':',$entry),3,'');
                $fields[]=['key'=>$key,'name'=>$label,'unit'=>$unit,'filter'=>true,'type'=>$unit?'number':'text','choices'=>[]];
            }
            $profiles[$id]=['main'=>$fields[0]['key'],'brands'=>[],'fields'=>$fields,'template'=>true];
        }
        return $profiles;
    }
    private static function core_columns(): array {return ['sku','name','brand','category','size','tread','pr','load','speed','origin','retail_price','dealer_price','qty','status','note','application_ref'];}
    public static function mapping_save($req): array {
        global $wpdb;
        $b=$req->get_json_params();$wpdb->query('START TRANSACTION');
        try{
            $c=self::lock_config();
            self::check($c['revision']===($b['revision']??null),'Cấu hình đã đổi, hãy tải lại.');
            $channel=$b['channel']??'';$id=(string)$b['id'];$cat=(string)$b['category'];
            $woo=$channel==='woo';
            self::check($woo?isset(self::woo_config()['sites'][$id]):($channel==='source'&&isset($c['sources'][$id])),'Nguồn không hợp lệ.');
            $fields=self::templates($c)[$cat]['fields']??[];
            self::check(isset($c['terms'][$cat])&&$c['terms'][$cat]['type']==='category','Chọn danh mục.');
            $allowed=$woo?['brand']:array_merge(self::core_columns(),['cost']);
            foreach($fields as $field){
                $k=$field['key'];if(in_array($k,['size','tread','pr','load','speed','origin'],true))$allowed[]=$k;else $allowed[]='attr_'.$k;
            }
            $map=[];
            foreach($b['map']??[] as $k=>$v){
                $v=sanitize_text_field($v);if($v==='')continue;
                self::check(in_array($k,$allowed,true)&&strlen($v)<=150,'Trường ánh xạ không hợp lệ.');
                self::check($k!=='cost'||self::cost_access(),'Không được nhập giá vốn.');
                self::check(!in_array(VLCRM_Domain::norm($v),array_map([VLCRM_Domain::class,'norm'],$map),true),'Tên đích hoặc cột nguồn trùng nhau.');
                $map[$k]=$v;
            }
            if(!$woo&&$map){
                $default=$c['sources'][$id]['default_category_id']??'';
                self::check(!$default||$cat===$default,'Chọn danh mục mặc định của nguồn.');
                foreach($c['connections']['source'][$id]??[] as $other=>$existing)self::check(!$existing||$other===$cat,'Xóa bộ ánh xạ cũ của nguồn trước khi đổi danh mục.');
            }
            $c['connections'][$channel][$id][$cat]=$map;
            self::put_config($c);self::audit('mapping.save',0,['channel'=>$channel,'id'=>$id,'category'=>$cat]);
            $wpdb->query('COMMIT');wp_cache_delete('vlcrm_catalog_sources','options');
            return ['connections'=>$c['connections'],'config_revision'=>$c['revision']];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    private static function incoming_map(array $matrix,array $s,array $c): array {
        $maps=array_filter($c['connections']['source'][$s['id']]??[]);
        if(!$maps)return [[],[]];
        $cat=$s['default_category_id']??'';
        if(!$cat&&count($maps)===1)$cat=array_key_first($maps);
        self::check(isset($maps[$cat]),'Chọn danh mục mặc định khớp ánh xạ nguồn.');
        $map=$maps[$cat];$sku=VLCRM_Domain::norm($map['sku']??'SKU');
        foreach(array_slice($matrix,0,30) as $row){
            $h=array_map([VLCRM_Domain::class,'norm'],$row);
            if(!in_array($sku,$h,true))continue;
            $core=$extra=[];
            foreach($map as $key=>$label){
                $indexes=array_keys($h,VLCRM_Domain::norm($label),true);
                self::check(count($indexes)===1,'Thiếu hoặc trùng tiêu đề: '.$label);
                if(in_array($key,self::core_columns(),true))$core[$key]=$indexes[0];else $extra[$key]=$indexes[0];
            }
            return [$core,$extra,$cat,$sku];
        }
        throw new InvalidArgumentException('Không tìm thấy cột mã: '.$sku);
    }
    private static function import_values($mapping,$line,$old,$next,$s,$config,$index,&$warnings,&$changes): array {
        if(empty($mapping[1]))return [];
        $cat=$mapping[2];$result=[];
        $fields=array_column(self::templates($config)[$cat]['fields']??[],null,'key');
        $pid=(int)($old['id']??0);
        $stored=$pid?self::foundation_data([$pid]):[];
        foreach($mapping[1] as $key=>$col){
            $raw=VLCRM_Domain::text($line[$col]??'');
            $warn=static function($msg)use(&$warnings,$index,$key,$next){$warnings[]=['row'=>$index,'sku'=>$next['sku'],'field'=>$key,'raw'=>'','message'=>$msg];};
            if($raw===''){if($key==='cost')$warn('Giá nhập trống, giữ giá cũ.');continue;}
            if(($next['category_id']??'')!==$cat||($old&&($old['primary_source_id']??'')!==$s['id'])){$warn('Khác danh mục hoặc nguồn chính, bỏ qua trường bổ sung.');continue;}
            if($key==='cost'){
                if(!self::cost_access()){$warn('Không có quyền nhập giá vốn.');continue;}
                try{$n=VLCRM_Domain::number($raw,true);}catch(InvalidArgumentException $e){$n=null;}
                if(!$n||$n<0||$n>99999999999999){$warn('Giá nhập sai, giữ giá cũ.');continue;}
                $before=$stored['costs'][$pid]??null;
                if($before===(int)$n)continue;
                if(!empty($stored['costLocks'][$pid])){$warn('Đang khóa giá nhập.');continue;}
                $result['cost']=(int)$n;$changes['cost']=['before'=>$before,'after'=>(int)$n];continue;
            }
            $k=substr($key,5);$f=$fields[$k]??null;
            if(!$f||($f['type']==='number'&&!is_numeric($raw))||($f['type']==='select'&&!in_array($raw,$f['choices'],true))){$warn('Sai thuộc tính, giữ dữ liệu cũ.');continue;}
            $before=$stored['specs'][$pid][$cat][$k]??null;
            if($before===$raw)continue;
            $result['specs'][$k]=$raw;$changes[$key]=['before'=>$before,'after'=>$raw];
        }
        return $result;
    }
    private static function mapped_woo($p,$s,$remote,&$body,&$notes): void {
        $cat=$p['category_id']??'';$c=self::config();
        $map=$c['connections']['woo'][$s['id']][$cat]??[];
        if(!$map)return;
        if($remote && !array_key_exists('attributes',$remote))throw new InvalidArgumentException('Không đọc đủ thuộc tính web.');
        $fields=array_column(self::templates($c)[$cat]['fields']??[],null,'key');
        $data=self::foundation_data([(int)$p['id']])['specs'][$p['id']][$cat]??[];
        $attrs=[];$changed=false;
        foreach($remote['attributes']??[] as $a){
            $attrs[]=array_intersect_key($a,array_flip(['id','name','position','visible','variation','options']));
        }
        foreach($map as $key=>$label){
            $k=substr($key,5);
            if(str_starts_with($key,'attr_')&&!isset($fields[$k]))continue;
            $v=str_starts_with($key,'attr_')?($data[$k]??''):($p[$key]??'');
            if($v===''||$v===null){$notes[]='Bỏ qua thuộc tính trống: '.$label;continue;}
            $v=(string)$v;
            if(str_starts_with($key,'attr_')&&!empty($fields[$k]['unit']))$v.=' '.$fields[$k]['unit'];
            $found=false;
            foreach($attrs as &$a){
                if(VLCRM_Domain::norm($a['name'])!==VLCRM_Domain::norm($label))continue;
                $found=true;
                if(!empty($a['variation'])||!empty($a['id'])){$notes[]='Giữ thuộc tính toàn cục hoặc biến thể: '.$label;break;}
                if($a['options']!==[$v]){$a['options']=[$v];$changed=true;}break;
            }unset($a);
            if(!$found){$attrs[]=['name'=>$label,'options'=>[$v],'visible'=>true,'variation'=>false];$changed=true;}
        }
        if($changed)$body['attributes']=$attrs;
        $target=(int)($s['category_map'][$cat]??0);
        if($remote&&$target&&!isset($remote['categories']))throw new InvalidArgumentException('Không đọc đủ danh mục web.');
        if($remote&&$target&&!in_array($target,array_column($remote['categories']??[],'id'),true)){
            $check=self::woo_request($s,'products/categories/'.$target);
            self::check((int)($check['id']??0)===$target,'Sai danh mục website.');
            $body['categories']=array_map(fn($id)=>['id'=>$id],array_merge(array_column($remote['categories']??[],'id'),[$target]));
        }
    }
}
