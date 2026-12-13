<?php
if (!defined('ABSPATH')) { exit; }
final class VLCRM_Domain {
    public static function text($v): string { return trim(sanitize_text_field((string)$v)); }
    public static function defaults(): array {
        return ['catalog_image_id'=>0,'sku'=>'','name'=>'','brand'=>'','brand_id'=>'','category_id'=>'','primary_source_id'=>'','application_ref'=>'','application_override'=>false,'size'=>'','tread'=>'','pr'=>'','load'=>'','speed'=>'','origin'=>'','dealer_price'=>null,'retail_price'=>null,'stock_mode'=>'available','qty'=>null,'active'=>true,'price_override'=>false,'stock_override'=>false,'weight_mode'=>'auto','weight'=>null,'dimensions_mode'=>'auto','length'=>null,'width'=>null,'height'=>null,'source_values'=>[],'field_sources'=>[], 'source_spec'=>'', 'note'=>''];
    }
    public static function sku(string $brand, string $size, string $tread): string {
        $codes=['KUMHO'=>'KUM','MAXXIS'=>'MAX','SAILUN'=>'SAI','ATLANDER'=>'ATL','DRC'=>'DRC','MICHELIN'=>'MC','BRIDGESTONE'=>'BST'];
        $brand=strtoupper(trim($brand));
        if (!isset($codes[$brand])) { throw new InvalidArgumentException('Hãng chưa có mã SKU chuẩn; hãy nhập SKU đã xác nhận.'); }
        $s=preg_replace('/[.\/\-\s]+/', '', str_replace('ZR','R',strtoupper(trim($size))));
        $t=preg_replace('/\s+/', '', strtoupper(trim($tread)));
        if (!$s || !$t) { throw new InvalidArgumentException('Cần size và mã gai để gợi ý SKU.'); }
        return $codes[$brand].'-'.$s.'-'.$t;
    }
    public static function number($v, bool $integer=false): ?float {
        if ($v===null || trim((string)$v)==='') { return null; }
        if (is_string($v)) {
            $v=preg_replace('/[\s\x{00a0}₫đ]/u','',trim($v));
            // Giá VND: chấp nhận 1.250.000, 1,250,000 hoặc số thuần; không đọc 1.2 triệu thành 12.
            if (preg_match('/^\d{1,3}(?:[.,]\d{3})+$/',$v)) { $v=str_replace([',','.'],'',$v); }
        }
        if (!is_numeric($v) || !is_finite((float)$v) || (float)$v<0 || ($integer && floor((float)$v)!=(float)$v)) { throw new InvalidArgumentException('Giá/số lượng phải là số không âm hợp lệ.'); }
        return (float)$v;
    }
    public static function validate(array $p): array {
        $p=array_merge(self::defaults(), $p);
        foreach (['sku','name','brand','brand_id','category_id','primary_source_id','size','tread','pr','load','speed','origin','source_spec'] as $k) { $p[$k]=self::text($p[$k]); }
        foreach(['application_ref','note'] as $k){$p[$k]=trim(sanitize_textarea_field((string)$p[$k]));}
        $p['sku']=strtoupper($p['sku']);
        if (!preg_match('/^[A-Z0-9][A-Z0-9_.-]{1,99}$/D',$p['sku'])) { throw new InvalidArgumentException('SKU cần 2–100 ký tự: chữ, số, dấu -, _ hoặc .'); }
        if (!$p['name']) { throw new InvalidArgumentException('Thiếu tên sản phẩm.'); }
        foreach (['dealer_price','retail_price'] as $k) { $p[$k]=self::number($p[$k],true); }
        foreach (['active','price_override','stock_override','application_override'] as $k) { $p[$k]=!empty($p[$k]); }
        if (!in_array($p['stock_mode'],['available','out','quantity','unknown'],true)) { throw new InvalidArgumentException('Trạng thái kho không hợp lệ.'); }
        $p['qty']=self::number($p['qty'],true);
        if ($p['stock_mode']==='quantity' && $p['qty']===null) { throw new InvalidArgumentException('Chế độ số lượng cần số tồn cụ thể.'); }
        if ($p['stock_mode']==='out') { $p['qty']=0; }
        if (in_array($p['stock_mode'],['available','unknown'],true)) { $p['qty']=null; }
        foreach (['weight_mode','dimensions_mode'] as $k) { if (!in_array($p[$k],['auto','actual'],true)) { throw new InvalidArgumentException('Nguồn số đo không hợp lệ.'); } }
        foreach (['weight','length','width','height'] as $k) { $p[$k]=self::number($p[$k]); }
        if ($p['weight_mode']==='actual' && (!$p['weight'] || $p['weight']>1000)) { throw new InvalidArgumentException('Cân nặng thực tế cần lớn hơn 0 và không quá 1.000 kg.'); }
        if ($p['dimensions_mode']==='actual') { foreach (['length','width','height'] as $k) { if (!$p[$k] || $p[$k]>1000) { throw new InvalidArgumentException('Kích thước thực tế cần lớn hơn 0 và không quá 1.000 cm.'); } } }
        if ($p['weight_mode']==='auto') { $p['weight']=null; }
        if ($p['dimensions_mode']==='auto') { foreach (['length','width','height'] as $k) { $p[$k]=null; } }
        $p['measurements']=self::measure($p);
        return array_intersect_key($p,array_flip(array_merge(array_keys(self::defaults()),['measurements'])));
    }
    public static function measure(array $p): array {
        $auto=null; $s=str_replace('ZR','R',strtoupper(trim($p['size'])));
        if (preg_match('/^(?:LT)?(\d{3})\s*[\/\-]\s*(\d{2})\s*R\s*(\d{2})(?:C|LT)?$/D',$s,$m)) {
            $w=(float)$m[1]; $a=(float)$m[2]; $rim=(float)$m[3];
            if ($w>=100 && $w<=450 && $a>=20 && $a<=95 && $rim>=10 && $rim<=30) {
                $dia=($rim*25.4+2*$w*$a/100)/10; $key="$m[1]/$m[2]R$m[3]";
                $refs=['175/80R14'=>7.5,'185/55R15'=>7.5,'205/55R17'=>9,'205/60R16'=>8,'235/50R19'=>12];
                $source=isset($refs[$key])?'Tham chiếu theo size':'Ước tính theo size';
                if (isset($refs[$key])) { $kg=$refs[$key]; } else {
                    $scores=[]; foreach ($refs as $rk=>$rv) { preg_match('/(\d+)\/(\d+)R(\d+)/',$rk,$rm); $rw=(float)$rm[1];$ra=(float)$rm[2];$rr=(float)$rm[3];$rd=($rr*25.4+2*$rw*$ra/100)/10;
                        $dist=max(.15,sqrt(pow(($w-$rw)/30,2)+pow(($a-$ra)/15,2)+pow(($rim-$rr)/3,2)));
                        $scores[]=['d'=>$dist,'kg'=>$rv*sqrt(max(1,($w/10)*$dia)/(($rw/10)*$rd))]; }
                    usort($scores,fn($x,$y)=>$x['d']<=>$y['d']);$num=0;$den=0;
                    foreach(array_slice($scores,0,3) as $x){$wt=1/($x['d']*$x['d']);$num+=$x['kg']*$wt;$den+=$wt;}
                    $kg=round(max(4,min(25,$num/$den))*2)/2;
                }
                $auto=['weight'=>$kg,'length'=>floor($dia),'width'=>floor($dia),'height'=>floor($w/10),'source'=>$source];
            }
        }
        return ['weight'=>$p['weight_mode']==='actual'?$p['weight']:($auto['weight']??null),'length'=>$p['dimensions_mode']==='actual'?$p['length']:($auto['length']??null),'width'=>$p['dimensions_mode']==='actual'?$p['width']:($auto['width']??null),'height'=>$p['dimensions_mode']==='actual'?$p['height']:($auto['height']??null),'weight_source'=>$p['weight_mode']==='actual'?'Số liệu thực tế':($auto['source']??'Chưa đủ thông tin'),'dimensions_source'=>$p['dimensions_mode']==='actual'?'Số liệu thực tế':($auto?'Auto · Một lốp, chưa bao bì':'Chưa đủ thông tin')];
    }
    public static function norm($v): string { return strtolower(remove_accents(trim((string)$v))); }
    public static function parse(array $matrix,array $mapping=[]): array {
        if (count($matrix)>5000) { throw new InvalidArgumentException('Tối đa 5.000 dòng/lần.'); }
        $aliases=['sku'=>['sku'],'name'=>['ten san pham','ten hang'],'brand'=>['hang','thuong hieu'],'category'=>['danh muc san pham','danh muc'],'application_ref'=>['ung dung tham khao','xe su dung tham khao','xe tham khao'],'size'=>['kich co','size','quy cach'],'tread'=>['ma gai'],'pr'=>['pr'],'load'=>['chi so tai'],'speed'=>['ky hieu toc do'],'origin'=>['xuat xu'],'dealer_price'=>['gia dai ly'],'retail_price'=>['gia ban le freeship','gia freeship'],'status'=>['tinh trang hang chuan','tinh trang hang','tinh trang'],'qty'=>['ton kho','so luong ton'],'note'=>['ghi chu','ghi chu noi bo']];
        $header=null;$map=[];
        foreach(array_slice($matrix,0,30,true) as $i=>$row){$h=array_map([self::class,'norm'],$row); if(in_array($mapping[3]??'sku',$h,true)){ $header=$i; foreach($aliases as $k=>$names){foreach($names as $n){$pos=array_search($n,$h,true);if($pos!==false){$map[$k]=$pos;break;}}}break;}}
        foreach($map as $k=>$col){if(in_array($col,$mapping[1]??[],true)||in_array($col,$mapping[0]??[],true))unset($map[$k]);}
        $map=($mapping[0]??[])+$map;
        if($header===null||!isset($map['sku'])){throw new InvalidArgumentException('Không tìm thấy hàng tiêu đề có SKU trong 30 dòng đầu.');}
        $items=[];$errors=[];$warnings=[];$skipped=0;$frequencies=[];
        foreach(array_slice($matrix,$header+1) as $r){$sku=strtoupper(self::text($r[$map['sku']]??''));if($sku!==''){$frequencies[$sku]=($frequencies[$sku]??0)+1;}}
        $attention=static function(int $row,string $sku,string $field,$raw,string $message) use (&$warnings): void {
            $warnings[]=['row'=>$row,'sku'=>$sku,'field'=>$field,'raw'=>self::text($raw===null?'':(is_scalar($raw)?$raw:wp_json_encode($raw))),'message'=>$message];
        };
        foreach(array_slice($matrix,$header+1,null,true) as $i=>$row){if(!is_array($row)||count($row)>100){throw new InvalidArgumentException('Dòng dữ liệu không hợp lệ.');} $p=[];foreach($map as $k=>$col){$p[$k]=$row[$col]??'';}
            if(!trim((string)($p['sku']??''))){if(trim((string)($p['brand']??''))||trim((string)($p['tread']??''))||trim((string)($p['name']??''))){$errors[]=['row'=>$i+1,'sku'=>'','field'=>'sku','raw'=>wp_json_encode($row),'message'=>'Dòng sản phẩm thiếu SKU; tạm giữ cả dòng, không nhập.'];}else{$skipped++;}continue;}
            try{
                $nameSupplied=!empty($p['name']);foreach(['name','brand','category','application_ref','size','tread','pr','load','speed','origin','note'] as $optional){if(isset($p[$optional])&&trim((string)$p[$optional])===''){unset($p[$optional]);}}
                if(isset($map['application_ref'])&&!isset($mapping[0]['application_ref'])){foreach(['ung dung tham khao','xe su dung tham khao','xe tham khao'] as $alias){$col=array_search($alias,$h,true);if($col!==false&&$col!==$map['application_ref']&&trim((string)($row[$col]??''))!==''&&trim((string)($row[$col]??''))!==trim((string)($p['application_ref']??''))){$attention($i+1,self::text($p['sku']??''),'application_ref',$row[$col],'Hai cột ứng dụng khác nhau: ưu tiên cột chuẩn theo thứ tự Ứng dụng tham khảo, Xe sử dụng tham khảo, Xe tham khảo; hãy kiểm tra.');}}}
                $p['sku']=strtoupper(self::text($p['sku']));if(($frequencies[$p['sku']]??0)>1){throw new InvalidArgumentException('SKU trùng trong nguồn; tạm giữ tất cả dòng có mã '.$p['sku']);}
                foreach(['dealer_price','retail_price'] as $k){
                    $raw=$p[$k]??null;$label=$k==='retail_price'?'Giá Freeship':'Giá Đại Lý';
                    if($raw===null||trim((string)$raw)===''){
                        unset($p[$k]);$attention($i+1,$p['sku'],$k,$raw,$label.' trống/không có cột: bỏ qua giá này, giữ giá cũ nếu đã có.');
                    } else {try{$n=self::number($raw,true);if($n<=0){throw new InvalidArgumentException('Giá phải lớn hơn 0.');}$p[$k]=$n;}
                        catch(InvalidArgumentException $e){unset($p[$k]);$attention($i+1,$p['sku'],$k,$raw,$label.' không hợp lệ: bỏ qua giá này, giữ giá cũ nếu đã có.');}}
                }
                $invalidStatus=false;
                if(isset($p['status'])){$status=self::norm($p['status']);
                    if(in_array($status,['het hang','huy khuon','out','outofstock'],true)){$p['stock_mode']='out';$p['qty']=0;}
                    elseif(in_array($status,['con hang','available','instock'],true)){$p['stock_mode']='available';}
                    elseif($status===''||$status==='chua xac dinh'){$p['stock_mode']='unknown';}
                    else{$invalidStatus=true;$attention($i+1,$p['sku'],'stock_mode',$p['status'],'Tình trạng không hợp lệ: bỏ qua nhóm tồn kho, giữ kho cũ nếu đã có.');unset($p['qty']);}
                    if($status==='huy khuon'){$p['active']=false;}
                }
                if(!$invalidStatus){
                    $rawQty=isset($map['qty'])?($row[$map['qty']]??''):'';
                    if(trim((string)$rawQty)!==''){
                        try{$n=self::number($rawQty,true);
                            if(($p['stock_mode']??'')==='out'){if($n>0){$attention($i+1,$p['sku'],'stock_mode',$rawQty,'Hết hàng nhưng số tồn lớn hơn 0: bỏ qua nhóm tồn kho, giữ kho cũ nếu đã có.');unset($p['stock_mode'],$p['qty']);}else{$p['qty']=0;}}
                            else{$p['qty']=$n;$p['stock_mode']='quantity';}
                        }catch(InvalidArgumentException $e){$attention($i+1,$p['sku'],'qty',$rawQty,'Số tồn không hợp lệ: bỏ qua nhóm tồn kho, giữ kho cũ nếu đã có.');unset($p['stock_mode'],$p['qty']);}
                    }elseif(($p['stock_mode']??'')!=='out'){unset($p['qty']);}
                }
                unset($p['status']);
                if(!empty($p['size'])) {
                    $p['source_spec']=self::text($p['size']);
                    if(preg_match('/^((?:LT)?\d{3}\/\d{2}\s*(?:ZR|R)\s*\d{2}(?:C|LT)?|(?:LT)?\d{3}(?:ZR|R)\d{2}(?:C|LT)?|\d{1,2}\.\d{2}(?:R|-)\d{2}(?:C|LT)?|\d{2}X\d{1,2}\.\d{2}R\d{2}(?:LT)?)/i',trim((string)$p['size']),$sm)) {
                        $p['size']=str_replace('ZR','R',strtoupper(preg_replace('/\s+/','',$sm[1])));
                        $tail=trim(substr(trim($p['source_spec']),strlen($sm[0])));
                        if(preg_match('/^(\d{2,3}(?:\/\d{2,3})?)([A-Z])(?:\s|$)/i',$tail,$lm)){if(empty($p['load'])){$p['load']=$lm[1];}if(empty($p['speed'])){$p['speed']=strtoupper($lm[2]);}}
                    }
                }
                if(!empty($p['size'])&&!preg_match('/^(?:LT)?(?:\d{3}\/\d{2}R\d{2}(?:C|LT)?|\d{3}R\d{2}(?:C|LT)?|\d{1,2}\.\d{2}(?:R|-)\d{2}(?:C|LT)?|\d{2}X\d{1,2}\.\d{2}R\d{2}(?:LT)?)$/i',$p['size'])){$attention($i+1,$p['sku'],'size',$p['source_spec'],'Chưa nhận diện được quy cách: giữ nguyên thông tin nguồn, cần kiểm tra size.');}
                if(empty($p['name'])){$p['name']=trim(implode(' ',array_filter([$p['brand']??'', $p['size']??'', $p['tread']??''])))?:$p['sku'];}
                // Validate supplied fields while preserving missing fields on existing records during merge.
                self::validate(array_merge(self::defaults(),$p));
                $items[]=['row'=>$i+1,'product'=>$p,'name_supplied'=>$nameSupplied,'valid_fields'=>array_values(array_unique(array_merge(array_keys($p),isset($map['qty'])&&isset($p['stock_mode'])?['qty']:[])))];
            }catch(InvalidArgumentException $e){$errors[]=['row'=>$i+1,'sku'=>self::text($p['sku']??''),'field'=>'product','raw'=>wp_json_encode($row),'message'=>$e->getMessage()];}
        }
        if(!$items&&!$errors){throw new InvalidArgumentException('Không có sản phẩm có SKU trong bảng.');}
        return ['items'=>$items,'errors'=>$errors,'warnings'=>$warnings,'skipped'=>$skipped,'header_row'=>$header+1];
    }
    public static function merge(array $old,array $incoming): array {
        $p=array_merge(self::defaults(),$old);$source=$p['source_values'];
        foreach(['dealer_price','retail_price','stock_mode','qty','application_ref'] as $k){if(array_key_exists($k,$incoming)){$source[$k]=$incoming[$k];}}
        if(isset($incoming['stock_mode'])&&!array_key_exists('qty',$incoming)){$source['qty']=null;}
        foreach($incoming as $k=>$v){if(in_array($k,['dealer_price','retail_price'],true)&&$p['price_override']){continue;}if(in_array($k,['stock_mode','qty'],true)&&$p['stock_override']){continue;}if($k==='application_ref'&&$p['application_override']){continue;}$p[$k]=$v;}
        if(isset($incoming['stock_mode'])&&!array_key_exists('qty',$incoming)&&!$p['stock_override']){$p['qty']=null;}
        $p['source_values']=$source;return self::validate($p);
    }
}
