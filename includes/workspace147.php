<?php
defined('ABSPATH') || exit;
trait VLCRM_Workspace147 {
 private static function manager147(): bool {$m=self::member_for146(get_current_user_id());return $m&&!empty($m['manager'])&&empty($m['locked']);}
 private static function can_target147(?array $m): bool {
  if(current_user_can('manage_options'))return true;
  return self::manager147()&&(!$m||empty($m['manager']))&&(!$m||($m['uid']??0)!==get_current_user_id())&&(!$m||empty($m['uid'])||(!user_can((int)$m['uid'],'manage_options')&&!user_can((int)$m['uid'],'edit_posts')));
 }
 private static function visible_team147(): array {
  $team=self::team_view146();if(current_user_can('manage_options'))return $team;
  return array_filter($team,fn($m)=>self::can_target147($m));
 }
 private static function crm_url147(): string {return admin_url('admin.php?page=vualop-crm');}
 private static function boot147(): void {
  add_filter('login_redirect',static function($to,$requested,$u){if($u instanceof WP_User&&!user_can($u,'manage_options')&&self::member_for146($u->ID))return self::crm_url147();return $to;},30,3);
  add_action('admin_init',static function(){
   if(current_user_can('manage_options')||!self::member145())return;
   if(wp_doing_ajax()||wp_doing_cron()||(defined('REST_REQUEST')&&REST_REQUEST))return;
   if(($GLOBALS['pagenow']??'')==='admin-post.php')return;
   if(($GLOBALS['pagenow']??'')==='admin.php'&&($_GET['page']??'')==='vualop-crm')return;
   wp_safe_redirect(self::crm_url147());exit;
  });
 }
 private static function password147(array $b): array {
  $uid=get_current_user_id();$target=absint($b['uid']??$uid);$u=get_userdata($target);self::check((bool)$u,'Tài khoản không tồn tại.');
  if($target!==$uid)self::check(self::can_target147(self::member_for146($target))&&(current_user_can('manage_options')||self::member_for146($target)),'Không có quyền đổi mật khẩu tài khoản này.');
  else self::check(wp_check_password((string)($b['current']??''),$u->user_pass,$uid),'Mật khẩu hiện tại không đúng.');
  $password=$b['password']??'';self::check(is_string($password)&&strlen($password)>=12&&strlen($password)<=128,'Mật khẩu mới cần 12–128 ký tự.');
  self::check($password===($b['confirm']??null),'Hai mật khẩu mới chưa khớp.');
  wp_set_password($password,$target);WP_Session_Tokens::get_instance($target)->destroy_all();
  self::audit('team.password.change',0,['uid'=>$target,'self'=>$target===$uid]);
  return ['changed'=>true,'reauth'=>$target===$uid,'login'=>wp_login_url(self::crm_url147())];
 }
 private static function journal_object147($r): array {
  $h=$r->head??'';
  if(preg_match('/"order_id":(\d+)/',$h,$m)){
   $code=preg_match('/"order_code":"([^"\\\\]*)"/',$h,$c)?$c[1]:('Đơn #'.$m[1]);return ['type'=>'order','id'=>(int)$m[1],'label'=>$code];
  }
  if(!empty($r->product_id)){$p=self::get((int)$r->product_id);return ['type'=>'product','id'=>(int)$r->product_id,'label'=>$p['sku']??('Sản phẩm #'.$r->product_id)];}
  if(preg_match('/"customer_id":(\d+)/',$h,$m))return ['type'=>'customer','id'=>(int)$m[1],'label'=>'Khách #'.$m[1]];
  if(preg_match('/"uid":(\d+)/',$h,$m))return ['type'=>'person','id'=>(int)$m[1],'label'=>get_userdata((int)$m[1])->display_name??('Nhân sự #'.$m[1])];
  if(preg_match('/"member":"([^"\\\\]*)"/',$h,$m)){$person=self::team145()[$m[1]]??null;return ['type'=>'person','id'=>(int)($person['uid']??0),'label'=>$person['name']??$m[1]];}
  if(preg_match('/"name":("(?:[^"\\\\]|\\\\.)*")/u',$h,$m))return ['type'=>'other','id'=>0,'label'=>json_decode($m[1],true)??'Khai báo'];
  return ['type'=>'other','id'=>0,'label'=>str_starts_with($r->action,'team.')?'Đội ngũ / cài đặt':'Hệ thống'];
 }
 private static function dashboard147(array $b): array {
  global $wpdb;$uid=get_current_user_id();$member=self::member_for146($uid);$admin=current_user_can('manage_options');$personal=!$admin&&!self::manager147();
  $sid=$member['sid']??(self::config()['sales_accounts'][$uid]??'');$from=VLCRM_Orders_Domain::text($b['from']??'');$to=VLCRM_Orders_Domain::text($b['to']??'');
  if($from!=='')$from=VLCRM_Orders_Domain::date($from);if($to!=='')$to=VLCRM_Orders_Domain::date($to);self::check(!$from||!$to||$from<=$to,'Khoảng ngày không hợp lệ.');
  $stats=['closed'=>0,'pending'=>0,'on_hold'=>0,'processing'=>0,'shipping'=>0,'completed'=>0,'cancelled'=>0,'value'=>0,'completed_value'=>0];$tasks=[];$recent=[];$days=[];$before=0;$assignedCount=0;
  do{
   $rows=$wpdb->get_results('SELECT * FROM '.self::table('orders').($before?' WHERE id < '.(int)$before:'').' ORDER BY id DESC LIMIT 500');
   foreach($rows as $row){$before=(int)$row->id;$o=self::order_row($row);if(!empty($o['trashed_at'])||!self::allow145('view',$o))continue;
    $mine=$sid&&(($o['salesperson_id']??'')===$sid||($o['salesperson']??'')===wp_get_current_user()->display_name);
    $assigned=!empty($o['assigned_user_id'])?(int)$o['assigned_user_id']===$uid:$mine;
    $visible=!$personal||$mine;$inRange=(!$from||$o['date']>=$from)&&(!$to||$o['date']<=$to);
    $delivery=function_exists('mb_strtolower')?mb_strtolower(trim($o['delivery_status']??''),'UTF-8'):strtolower(trim($o['delivery_status']??''));
    $shipping=!in_array($o['status'],['completed','cancelled','refunded','failed'],true)&&in_array($delivery,['đang vận chuyển','đang giao','đang giao hàng','in_transit','out_for_delivery'],true);
    if($visible&&$inRange){$stats['closed']++;$map=['pending'=>'pending','on-hold'=>'on_hold','processing'=>'processing','completed'=>'completed','cancelled'=>'cancelled'];if(isset($map[$o['status']]))$stats[$map[$o['status']]]++;if($shipping)$stats['shipping']++;
     if(!in_array($o['status'],['cancelled','refunded','failed'],true))$stats['value']+=(float)($o['total']??0);
     if($o['status']==='completed'){$stats['completed_value']+=(float)($o['total']??0);$days[$o['date']]=($days[$o['date']]??0)+(float)($o['total']??0);}
     if(count($recent)<8)$recent[]=['id'=>$o['id'],'code'=>$o['code'],'customer'=>$o['customer_name'],'date'=>$o['date'],'total'=>$o['total'],'status'=>$o['status']];
    }
    if((!$personal||$assigned)&&in_array($o['status'],['pending','on-hold','processing'],true)){$assignedCount++;$tasks[]=['id'=>$o['id'],'code'=>$o['code'],'customer'=>$o['customer_name'],'date'=>$o['date'],'total'=>$o['total'],'status'=>$o['status'],'seller'=>$o['salesperson'],'reason'=>$o['status']==='pending'?'Xác nhận thông tin':($o['status']==='on-hold'?'Kiểm tra và xử lý':'Theo dõi giao hàng')];}
   }
  }while(count($rows)===500);
  usort($tasks,fn($a,$b)=>strcmp($a['date'],$b['date'])?:$a['id']<=>$b['id']);ksort($days);
  return ['personal'=>$personal,'name'=>wp_get_current_user()->display_name,'assigned'=>(bool)$sid,'stats'=>$stats,'tasks'=>array_slice($tasks,0,10),'task_count'=>$assignedCount,'recent'=>$recent,'days'=>array_map(fn($day,$value)=>['date'=>$day,'value'=>$value],array_keys($days),array_values($days)),'from'=>$from,'to'=>$to,'scope'=>$personal?'Người chốt: tài khoản của tôi':'Theo quyền xem đơn','shipping_note'=>'Đang giao chỉ tính khi có tiến độ giao hàng được ghi nhận; không suy từ trạng thái Đang xử lý.'];
 }
}
