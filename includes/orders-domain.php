<?php
if (!defined('ABSPATH')) { exit; }

/** Order amounts are transaction snapshots, never live catalogue prices. */
final class VLCRM_Orders_Domain {
    public const STATUSES = ['pending'=>'Đơn mới tạo','on-hold'=>'Chờ xử lý','processing'=>'Đang xử lý','completed'=>'Hoàn thành','cancelled'=>'Hủy','refunded'=>'Đã hoàn tiền','failed'=>'Thanh toán thất bại'];
    public static function norm($v): string { return VLCRM_Domain::norm((string)$v); }
    public static function text($v): string { return trim(sanitize_textarea_field((string)$v)); }
    public static function yes($v): bool { return $v===true || $v===1 || in_array(self::norm($v),['true','1','x','co','da thu'],true); }
    public static function amount($v): ?float { $n=VLCRM_Domain::number($v,true); if($n!==null&&$n>1000000000000){throw new InvalidArgumentException('Số tiền vượt giới hạn.');} return $n; }
    public static function date($v): string {
        if(is_numeric($v)&&$v>20000&&$v<100000){return gmdate('Y-m-d',(int)round(((float)$v-25569)*86400));}
        $s=trim((string)$v); foreach(['!Y-m-d','!d/m/Y','!d-m-Y'] as $format){$d=DateTimeImmutable::createFromFormat($format,$s);$e=DateTimeImmutable::getLastErrors();if($d&&(!$e||(!$e['warning_count']&&!$e['error_count']))){return $d->format('Y-m-d');}}
        throw new InvalidArgumentException('Ngày đơn cần đầy đủ ngày/tháng/năm hợp lệ.');
    }
    public static function status($v,bool $paid,bool $historical): string {
        $s=self::text($v);if(isset(self::STATUSES[$s])){return $s;}
        foreach(self::STATUSES as $key=>$label){if(self::norm($s)===self::norm($label)){return $key;}}
        if(in_array(self::norm($s),['don chua xu ly','chua xu ly','don cho xu ly'],true))return 'on-hold';
        if(self::norm($s)==='don moi')return 'pending';
        if($s!==''){throw new InvalidArgumentException('Trạng thái đơn không được nhận diện: '.$s);}
        return $paid?'completed':($historical?'on-hold':'pending');
    }
    public static function phone($v): string {return preg_replace('/[\s.()\-]+/u','',self::text($v));}
    public static function is_call_zalo(string $value): bool {
        $key=preg_replace('/[^a-z0-9]/','',self::norm($value));
        return in_array($key,['callzalo','dienthoaizalo'],true);
    }
    public static function unify_source(array $p): array {
        $page=self::text($p['page']??'');$lead=self::text($p['lead_source']??'');
        if($page!==''&&$lead!==''&&self::norm($page)!==self::norm($lead)&&!isset($p['legacy_source'])){
            $p['legacy_source']=['page'=>$page,'lead_source'=>$lead];
        }
        $p['page']=$page!==''?$page:$lead;if(self::is_call_zalo($p['page']))$p['page']='Call/Zalo';$p['lead_source']=$p['page'];return $p;
    }
    public const RECEIPT_METHODS = ['cash'=>'Tiền mặt','coach'=>'Qua nhà xe','carrier'=>'Qua đơn vị vận chuyển','bank'=>'Chuyển khoản'];
    public static function calculate(array $p): array {
        $p=self::unify_source($p);
        $p['date']=self::date($p['date']??'');
        $p['code']=strtoupper(VLCRM_Domain::text($p['code']??''));
        if($p['code']!==''&&!preg_match('/^[A-Z0-9][A-Z0-9._-]{1,79}$/D',$p['code'])){throw new InvalidArgumentException('Mã đơn không hợp lệ.');}
        foreach(['customer_name','address','province','lead_source','page','tags','salesperson','carrier','tracking','delivery_status','notes'] as $f){$p[$f]=self::text($p[$f]??'');}
        foreach(['phone1','phone2'] as $f){$p[$f]=self::phone($p[$f]??'');}
        $p['name_fallback']=$p['customer_name']==='';if($p['name_fallback']){$p['customer_name']=$p['phone1']?:($p['phone2']?:$p['code']);}
        $method=$p['receipt_method']??'';
        if(!is_string($method)||($method!==''&&!isset(self::RECEIPT_METHODS[$method])))throw new InvalidArgumentException('Cách nhận tiền không hợp lệ.');
        if($method==='')unset($p['receipt_method']);else $p['receipt_method']=$method;
        $note=self::text($p['delivery_note']??'');
        if(strlen($note)>2000)throw new InvalidArgumentException('Lưu ý giao hàng quá dài.');
        if($note==='')unset($p['delivery_note']);else $p['delivery_note']=$note;
        $p['paid_source']=self::yes($p['paid_source']??false);$p['historical']=!empty($p['historical']);
        $p['status']=self::status($p['status']??'',$p['paid_source'],$p['historical']);
        // Explicit cancellation/refund wins; payment is not a shipping event.
        if($p['paid_source']&&!in_array($p['status'],['cancelled','refunded'],true)){$p['status']='completed';}
        $p['shipping']=self::amount($p['shipping']??0);$p['order_discount']=self::amount($p['order_discount']??0);
        if($p['shipping']===null||$p['order_discount']===null){throw new InvalidArgumentException('Cần xác định phí ship/giảm giá đơn (có thể là 0).');}
        $items=$p['items']??[];if(!is_array($items)||!count($items)||count($items)>200){throw new InvalidArgumentException('Đơn cần 1–200 dòng hàng.');}
        $seen=[];$sum=0;$complete=true;$warnings=[];
        foreach($items as &$line){
            if(array_key_exists('proposal_id',$line)){
                if($line['proposal_id']==='')unset($line['proposal_id']);
                elseif(!is_string($line['proposal_id'])||!preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$line['proposal_id']))throw new InvalidArgumentException('Mã đề xuất sản phẩm không hợp lệ.');
            }
            $line['line_id']=strtoupper(VLCRM_Domain::text($line['line_id']??''));
            if(!preg_match('/^[A-Z0-9][A-Z0-9._-]{1,99}$/D',$line['line_id'])||isset($seen[$line['line_id']])){throw new InvalidArgumentException('Mã dòng trống/không hợp lệ hoặc bị trùng.');}
            $seen[$line['line_id']]=true;$line['sku']=strtoupper(VLCRM_Domain::text($line['sku']??''));$line['description']=self::text($line['description']??'');
            if($line['sku']!==''&&!preg_match('/^[A-Z0-9][A-Z0-9_.-]{1,99}$/D',$line['sku'])){throw new InvalidArgumentException('SKU dòng hàng không hợp lệ.');}
            if($line['description']===''&&$line['sku']===''){throw new InvalidArgumentException('Thiếu mô tả và SKU dòng hàng.');}
            $line['qty']=VLCRM_Domain::number($line['qty']??null,true);if(!$line['qty']||$line['qty']>100000){throw new InvalidArgumentException('Số lượng phải là số nguyên dương.');}
            $line['unit_price']=self::amount($line['unit_price']??null);$line['reference_price']=self::amount($line['reference_price']??null);
            $line['total']=$line['unit_price']===null?null:$line['unit_price']*$line['qty'];
            $line['discount_unit']=$line['unit_price']===null||$line['reference_price']===null?null:max($line['reference_price']-$line['unit_price'],0);
            $line['discount_total']=$line['discount_unit']===null?null:$line['discount_unit']*$line['qty'];
            $line['markup_unit']=$line['unit_price']===null||$line['reference_price']===null?null:max($line['unit_price']-$line['reference_price'],0);
            if($line['total']===null){$complete=false;$warnings[]=$line['line_id'].': thiếu giá bán thực tế, chưa tính tổng tiền.';}else{$sum+=$line['total'];}
            if($line['sku']===''&&empty($line['proposal_id'])){$warnings[]=$line['line_id'].': chưa có SKU, giữ hồ sơ để đối chiếu.';}
            if(!empty($line['source_warning'])){$warnings[]=self::text($line['source_warning']);}
        }unset($line);
        if($complete&&$p['order_discount']>$sum+$p['shipping']){throw new InvalidArgumentException('Giảm giá đơn vượt tổng tiền.');}
        if($sum+$p['shipping']>1000000000000){throw new InvalidArgumentException('Tổng đơn vượt giới hạn 1.000 tỷ đồng.');}
        $p['items']=array_values($items);$p['subtotal']=$complete?$sum:null;$p['total']=$complete?$sum+$p['shipping']-$p['order_discount']:null;
        $p['money_complete']=$complete;$p['warnings']=array_values(array_unique($warnings));
        // A source checkbox confirms paid status, not a fabricated receipt/date/method.
        $p['payment_status']=$p['paid_source']?'paid-source':'unconfirmed';
        $p['manual_lock']=!empty($p['manual_lock']);return $p;
    }
    public static function parse(array $matrix): array {
        if(count($matrix)>5000||strlen(wp_json_encode($matrix))>5*1024*1024){throw new InvalidArgumentException('Giới hạn 5 MB và 5.000 dòng.');}
        foreach($matrix as $row){if(!is_array($row)||count($row)>100){throw new InvalidArgumentException('Mỗi dòng nguồn cần là danh sách tối đa 100 ô.');}}
        $aliases=['code'=>['ma don','ma don hang'],'line_id'=>['ma dong','ma dong don'],'date'=>['ngay don'],'customer_name'=>['ten khach'],'phone1'=>['sdt 1','sdt'],'phone2'=>['sdt 2'],'address'=>['dia chi nhan'],'province'=>['tinh/thanh'],'lead_source'=>['nguon khach'],'page'=>['page/kenh','nguon chot','nguon don','nguon khach / nguon chot'],'tags'=>['nhan'],'salesperson'=>['nguoi chot'],'sku'=>['sku'],'description'=>['ten hang / mo ta nguon','ten hang','mo ta nguon'],'qty'=>['so luong','sl'],'unit_price'=>['gia ban','don gia'],'line_total'=>['thanh tien'],'shipping'=>['phi ship khach tra'],'order_discount'=>['giam gia don'],'source_total'=>['tong can thanh toan'],'carrier'=>['don vi van chuyen'],'tracking'=>['ma van don'],'status'=>['trang thai don'],'delivery_status'=>['trang thai giao hang'],'paid_source'=>['thu tien'],'notes'=>['ghi chu'],'source_code'=>['ma don nguon'],'source_page'=>['page/khach nguon'],'source_warning'=>['can chu y'],'reference_price'=>['gia tham chieu (freeship)']];
        $map=[];$header=null;
        foreach(array_slice($matrix,0,30,true) as $i=>$r){$norm=array_map([self::class,'norm'],$r);if(!in_array('ma don',$norm,true)||!in_array('ma dong',$norm,true)){continue;}$header=$i;foreach($aliases as $f=>$names){foreach($names as $n){$idx=array_keys($norm,$n,true);if(count($idx)>1){throw new InvalidArgumentException('Trùng cột tiêu đề '.$n);}if($idx){$map[$f]=$idx[0];break;}}}break;}
        if($header===null){throw new InvalidArgumentException('Cần bảng chuẩn có Mã đơn và Mã dòng. Dùng tab 09/26 Form; không nhập trực tiếp tab ngày nhóm.');}
        foreach(['code','line_id','date','description','qty','unit_price'] as $f){if(!isset($map[$f])){throw new InvalidArgumentException('Thiếu cột bắt buộc: '.$f);}}
        $groups=[];$errors=[];$skipped=0;$seen=[];$bad=[];
        foreach(array_slice($matrix,$header+1,null,true) as $i=>$r){
            $p=[];foreach($map as $f=>$col){$p[$f]=$r[$col]??'';}
            if(trim((string)$p['description'])===''&&trim((string)($p['sku']??''))===''){$skipped++;continue;}
            $code=strtoupper(VLCRM_Domain::text($p['code']));$line=strtoupper(VLCRM_Domain::text($p['line_id']));
            try{
                if(!$code||!$line||strpos($line,$code.'-')!==0){throw new InvalidArgumentException('Mã dòng cần bắt đầu bằng Mã đơn + dấu -.');}
                if(isset($seen[$line])){$bad[$seen[$line]]=true;throw new InvalidArgumentException('Mã dòng bị trùng: '.$line);}$seen[$line]=$code;
                $one=['code'=>$code,'historical'=>true,'items'=>[['line_id'=>$line,'sku'=>$p['sku']??'','description'=>$p['description'],'qty'=>$p['qty'],'unit_price'=>$p['unit_price'],'reference_price'=>$p['reference_price']??null,'source_code'=>self::text($p['source_code']??''),'source_warning'=>self::text($p['source_warning']??'')]],'source_rows'=>[$i+1]];
                foreach(['date','customer_name','phone1','phone2','address','province','lead_source','page','tags','salesperson','carrier','tracking','status','delivery_status','notes','paid_source'] as $f){$one[$f]=$p[$f]??'';}
                if(preg_match('/c[uư][oờ]ng\s*anh/iu',$one['carrier'])){$one['carrier']='Nhà xe Cường Anh';}
                $one['shipping']=trim((string)($p['shipping']??''))===''?0:$p['shipping'];$one['order_discount']=trim((string)($p['order_discount']??''))===''?0:$p['order_discount'];
                $validated=self::calculate($one);
                if(trim((string)($p['line_total']??''))!==''&&$validated['items'][0]['total']!==null&&abs(self::amount($p['line_total'])-$validated['items'][0]['total'])>.01){throw new InvalidArgumentException('Thành tiền khác Giá bán × số lượng.');}
                if(!isset($groups[$code])){$groups[$code]=$one;$groups[$code]['_totals']=[];$groups[$code]['_row']=$i+1;}
                else {
                    $g=&$groups[$code];
                    foreach(['date','customer_name','phone1','phone2','address','province','lead_source','page','salesperson','carrier','tracking','status','delivery_status'] as $f){$a=self::text($g[$f]);$b=self::text($one[$f]);if($a!==''&&$b!==''&&($f==='date'?self::date($a)!==self::date($b):$a!==$b)){throw new InvalidArgumentException('Thông tin chung khác nhau trong đơn: '.$f);}if($a===''){$g[$f]=$one[$f];}}
                    if(self::yes($g['paid_source'])!==self::yes($one['paid_source'])){throw new InvalidArgumentException('Dấu Thu tiền không thống nhất giữa các dòng.');}
                    foreach(['shipping','order_discount'] as $f){if(trim((string)($p[$f]??''))!==''&&self::amount($p[$f])!=0){throw new InvalidArgumentException('Phí ship/giảm giá cấp đơn chỉ nhập ở dòng đầu.');}}
                    $g['items'][]=$one['items'][0];$g['source_rows'][]=$i+1;
                    foreach(['notes','tags'] as $f){if($one[$f]!==''&&$one[$f]!==$g[$f]){$g[$f].="\n".$one[$f];}}
                    unset($g);
                }
                if(trim((string)($p['source_total']??''))!==''){$groups[$code]['_totals'][]=self::amount($p['source_total']);}
            }catch(InvalidArgumentException $e){$bad[$code]=true;$errors[]=['row'=>$i+1,'code'=>$code,'message'=>$e->getMessage()];}
        }
        $orders=[];foreach($groups as $code=>$p){if(isset($bad[$code])){continue;}try{$totals=$p['_totals'];$row=$p['_row'];unset($p['_totals'],$p['_row']);$p=self::calculate($p);foreach($totals as $total){if($p['total']!==null&&abs($p['total']-$total)>.01){throw new InvalidArgumentException('Tổng nguồn khác tổng dòng hàng + Ship − giảm giá.');}}$orders[]=$p;}catch(InvalidArgumentException $e){$errors[]=['row'=>$row??0,'code'=>$code,'message'=>$e->getMessage()];}}
        return ['orders'=>$orders,'errors'=>$errors,'skipped'=>$skipped,'header_row'=>$header+1];
    }
}
