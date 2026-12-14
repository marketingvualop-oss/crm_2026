<?php
/** WordPress users are the identity source; CRM stores only membership and scope. */
defined('ABSPATH') || exit;
trait VLCRM_Accounts {
 private static function carrier_groups146(): array {
  $base=['Đơn vị vận chuyển'=>'#e3efff','Nhà xe'=>'#eee9ff','Xe ôm / Shipper'=>'#fff0da','Lấy tại cửa hàng'=>'#e7f5ee','Giao tận nơi'=>'#e2f4f5','Khách lắp đặt'=>'#fce9f0'];return array_replace($base,get_option('vlcrm_carrier_groups146',[]));
 }
 private static function carrier_type146(array $v): string {
  if(!empty($v['type']))return $v['type'];$name=$v['name']??'';
  if(($v['api_provider']??'')==='viettelpost'||preg_match('/viettel|SPX|GHN|GHTK|J&T|Vietnam Post|VNPost/iu',$name))return 'Đơn vị vận chuyển';
  if(preg_match('/shipper|xe ôm/iu',$name))return 'Xe ôm / Shipper';
  if(preg_match('/nhà xe|^xe\s/iu',$name))return 'Nhà xe';
  if(preg_match('/^(lấy tại cửa hàng|lấy tại kho|khách lấy tại kho)$/iu',$name))return 'Lấy tại cửa hàng';
  if(preg_match('/^giao tận nơi$/iu',$name))return 'Giao tận nơi';
  if(preg_match('/^(khách lắp đặt|lắp đặt tại gara)$/iu',$name))return 'Khách lắp đặt';
  return '';
 }
 private static function carrier_lookups146(): array {
  $lookups=self::config()['order_lookups']??[];$groups=self::carrier_groups146();
  foreach($lookups['carrier']??[] as $id=>$v){$type=self::carrier_type146($v);$lookups['carrier'][$id]['type']=$type;if(isset($groups[$type]))$lookups['carrier'][$id]['color']=$groups[$type];}return $lookups;
 }
 private static function roles146(): array {
  return get_option('vlcrm_roles146',[self::base145(false),self::base145(true)]);
 }
 private static function rights146(array $m): array {return array_replace(self::defaults145(!empty($m['manager'])),$m['rights']??[]);}
 private static function validate_rights146($input): array {
  self::check(is_array($input),'Danh sách quyền không hợp lệ.');$out=[];
  foreach(self::base145() as $k=>$v){$n=(int)($input[$k]??0);self::check(in_array($n,[0,1,2],true),'Giá trị quyền không hợp lệ.');$out[$k]=$n;}
  foreach(['edit','print','pay','ship','trash','restore'] as $key)self::check($out['view']>=$out[$key],'Quyền xem đơn phải bao phủ quyền thao tác.');
  self::check(!$out['cost']||$out['products'],'Xem giá nhập cần quyền quản lý sản phẩm.');return $out;
 }
 private static function member_for146(int $id): ?array {
  foreach(self::team145() as $k=>$m)if(!empty($m['uid'])&&(int)$m['uid']===$id)return $m+['key'=>$k];return null;
 }
 private static function member_sync146(array $m): void {
  if(empty($m['uid']))return;$u=get_userdata((int)$m['uid']);if(!$u||user_can($u,'manage_options'))return;
  $p=self::rights146($m);
  if(!array_diff($u->roles,['subscriber','vlcrm_sales145','vlcrm_sales_manager','vlcrm_sales_executive'])){
   $role=!empty($m['manager'])?'vlcrm_sales_manager':'vlcrm_sales_executive';if($u->roles!==[$role])$u->set_role($role);
  }
  foreach(['view'=>true,'orders'=>true,'payments'=>$p['pay'],'customers'=>$p['clients'],'edit'=>$p['products'],'cost'=>$p['cost']] as $key=>$on)$u->add_cap('vlcrm_'.$key,empty($m['locked'])&&(bool)$on);
 }
 private static function team_view146(): array {
  $out=[];foreach(self::team145() as $key=>$m){$u=!empty($m['uid'])?get_userdata((int)$m['uid']):null;
   $out[$key]=array_merge($m,['name'=>$u?$u->display_name:$m['name'],'email'=>$u?$u->user_email:($m['email']??''),'login'=>$u?$u->user_login:'','missing'=>!empty($m['uid'])&&!$u,'avatar'=>$u?self::avatar146($u->ID):'','last_login'=>$u?get_user_meta($u->ID,'vlcrm_last_login',true):'','sessions'=>$u?count(WP_Session_Tokens::get_instance($u->ID)->get_all()):0]);
  }return $out;
 }
 private static function avatar146(int $uid): string {return esc_url_raw(get_user_meta($uid,'vlcrm_avatar146',true));}
 private static function bind146(array &$c,array &$m,string $key): void {
  $items=$c['order_lookups']['salesperson']??[];$id=$m['sid']??'';
  if(!$id){$matches=array_filter($items,fn($v)=>$v['name']===$m['name']);self::check(count($matches)<=1,'Trùng tên người chốt.');$id=array_key_first($matches)??wp_generate_uuid4();}
  foreach($c['sales_accounts']??[] as $u=>$s)self::check($s!==$id||(int)$u===(int)$m['uid'],'Người chốt đã gắn với tài khoản khác.');
  foreach($items as $otherId=>$other)if($otherId!==$id)self::check(!in_array($m['name'],array_merge([$other['name']],$other['aliases']??[]),true),'Tên nhân sự trùng một người chốt đã có.');
  $old=$items[$id]??['aliases'=>[]];$aliases=$old['aliases'];if(!empty($old['name'])&&$old['name']!==$m['name'])$aliases[]=$old['name'];
  $m['sid']=$id;$c['sales_accounts'][$m['uid']]=$id;
  $c['order_lookups']['salesperson'][$id]=array_merge($old,['id'=>$id,'name'=>$m['name'],'aliases'=>array_values(array_unique($aliases)),'active'=>empty($m['locked']),'color'=>$m['color']??'','user_id'=>$m['uid']]);
 }
 private static function identity_save146(array $b): array {
  global $wpdb;
  self::check(current_user_can('manage_options')||self::manager147(),'Không có quyền quản lý nhân sự.');
  $wpdb->query('START TRANSACTION');
  try {
   $c=self::lock_config();$team=self::team145();self::check(($b['revision']??'')===hash('sha256',wp_json_encode($team)),'Danh sách nhân sự đã thay đổi; tải lại.');
   $key=sanitize_key($b['key']??'');$old=$key?($team[$key]??null):null;self::check(!$key||$old,'Hồ sơ không tồn tại.');
   self::check(self::can_target147($old),'Không được quản lý tài khoản cùng cấp hoặc cấp cao hơn.');
   if(!current_user_can('manage_options')){self::check(empty($b['manager']),'Manager chỉ quản lý Executive.');$b['rights']=array_replace(self::defaults145(),$old['rights']??[]);self::check(empty($b['link_uid']),'Chỉ Admin liên kết tài khoản WordPress.');}
   $key=$key?:'member_'.wp_generate_uuid4();$m=$old??[];
   $m['name']=sanitize_text_field($b['name']??'');$m['phone']=sanitize_text_field($b['phone']??'');$m['email']=sanitize_email($b['email']??'');$m['manager']=!empty($b['manager']);$m['locked']=!empty($b['locked']);$m['color']=sanitize_hex_color($b['color']??'')?:'';
   self::check($m['name']!==''&&strlen($m['name'])<=150,'Cần tên nhân sự, tối đa 150 byte.');
   $rights=self::validate_rights146($b['rights']??self::defaults145($m['manager']));$defaults=self::defaults145($m['manager']);$m['rights']=array_filter($rights,fn($v,$k)=>$v!==$defaults[$k],ARRAY_FILTER_USE_BOTH);
   $uid=(int)($old['uid']??0);$link=absint($b['link_uid']??0);$u=$uid?get_userdata($uid):null;
   if($uid)self::check($u&&!user_can($u,'manage_options')&&$uid!==get_current_user_id(),'Không chỉnh Admin hoặc tài khoản đã xóa qua hồ sơ Sales.');
   if(!$uid&&$link){
    $u=get_userdata($link);self::check($u&&!user_can($u,'manage_options')&&!user_can($u,'edit_posts')&& !self::member_for146($link),'Chỉ liên kết tài khoản WordPress chưa gắn CRM, không có quyền biên tập/quản trị.');$uid=$link;
    $m['name']=$u->display_name;$m['email']=$u->user_email;
   }
   foreach($team as $k=>$other)if($k!==$key)self::check(($other['name']??'')!==$m['name'],'Tên nhân sự đã có.');
   if(!$uid&&!empty($b['create'])){
    self::check(current_user_can('create_users')||self::manager147(),'Không có quyền tạo nhân sự.');
    self::check(!$m['locked']&&is_email($m['email'])&&strtolower($m['email'])!=='xuan.vualop@gmail.com','Cần email thật và trạng thái hoạt động để tạo tài khoản.');
    self::check(!email_exists($m['email']),'Email đã tồn tại; dùng Liên kết WordPress.');
    $login=sanitize_user($b['login']??'',true);self::check($login!==''&&validate_username($login)&&!username_exists($login),'Tên đăng nhập trống, không hợp lệ hoặc đã dùng.');
    $probe=$m;$probe['uid']=PHP_INT_MAX;$probeConfig=$c;self::bind146($probeConfig,$probe,$key);
    $uid=wp_insert_user(['user_login'=>$login,'user_email'=>$m['email'],'display_name'=>$m['name'],'user_pass'=>wp_generate_password(40,true,true),'role'=>!empty($m['manager'])?'vlcrm_sales_manager':'vlcrm_sales_executive']);
    self::check(!is_wp_error($uid),'Không tạo được tài khoản WordPress.');$u=get_userdata($uid);
   }
   if($uid){
    self::check(is_email($m['email']),'Email không hợp lệ.');$taken=email_exists($m['email']);self::check(!$taken||(int)$taken===$uid,'Email thuộc tài khoản khác.');
    $m['uid']=$uid;self::bind146($c,$m,$key);
    $result=wp_update_user(['ID'=>$uid,'display_name'=>$m['name'],'user_email'=>$m['email']]);self::check(!is_wp_error($result),'Không cập nhật được người dùng.');
   }
   $team[$key]=$m;self::put_config($c);update_option('vlcrm_team145',$team,false);
   if($uid){update_user_meta($uid,'vlcrm_phone146',$m['phone']);self::member_sync146($m);if($m['locked']||!empty($b['logout']))WP_Session_Tokens::get_instance($uid)->destroy_all();}
   self::audit('team.member.save',0,['member'=>$key,'uid'=>$uid,'before'=>$old,'after'=>$m]);$wpdb->query('COMMIT');
   return ['key'=>$key,'uid'=>$uid];
  } catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_team145','options');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
 }
 private static function account_api146(array $b): array {
  global $wpdb;$op=$b['op'];$admin=current_user_can('manage_options');$uid=get_current_user_id();
  if($op==='carrier_groups')return ['groups'=>self::carrier_groups146(),'revision'=>hash('sha256',wp_json_encode(self::carrier_groups146()))];
  if($op==='carrier_groups_save'){
   self::check($admin,'Chỉ Admin được sửa nhóm vận chuyển.');$groups=self::carrier_groups146();self::check(($b['revision']??'')===hash('sha256',wp_json_encode($groups)),'Nhóm đã thay đổi; tải lại.');
   foreach($groups as $key=>$v){$color=sanitize_hex_color($b['groups'][$key]??'');self::check((bool)$color,'Màu nhóm không hợp lệ.');$groups[$key]=$color;}
   update_option('vlcrm_carrier_groups146',$groups,false);self::audit('carrier.groups.save',0,['groups'=>$groups]);return ['saved'=>true,'groups'=>$groups];
  }
  if($op==='dashboard')return self::dashboard147($b);
  if($op==='password_update')return self::password147($b);
  if($op==='account_save')return self::identity_save146($b);
  if(in_array($op,['roles_save','policy_save','wp_users'],true))self::check($admin,'Chỉ Admin được thực hiện.');
  if($op==='roles_save'){
   self::check(($b['revision']??'')===hash('sha256',wp_json_encode(self::roles146())),'Bộ quyền đã thay đổi.');
   $roles=[self::validate_rights146($b['roles'][0]??[]),self::validate_rights146($b['roles'][1]??[])];
   update_option('vlcrm_roles146',$roles,false);foreach(self::team145() as $m)self::member_sync146($m);
   self::audit('team.roles.save',0,['roles'=>$roles]);return ['saved'=>true];
  }
  if($op==='policy_save'){
   $hours=absint($b['hours']??24);self::check($hours>=1&&$hours<=336,'Thời hạn phiên: 1–336 giờ.');update_option('vlcrm_session146',$hours);
   $times=['pending'=>min(43200,absint($b['pending']??15)),'on-hold'=>min(43200,absint($b['hold']??120))];update_option('vlcrm_remind145',$times);
   self::audit('team.policy.save',0,['session_hours'=>$hours,'reminders'=>$times]);return ['saved'=>true];
  }
  if($op==='session_end'){
   $target=absint($b['uid']??0);self::check((current_user_can('manage_options')||self::manager147())&&self::can_target147(self::member_for146($target)),'Không có quyền với tài khoản này.');self::check($target&&$target!==$uid&&self::member_for146($target),'Chọn nhân sự CRM khác.');self::check(!user_can($target,'manage_options'),'Không đăng xuất Admin.');
   WP_Session_Tokens::get_instance($target)->destroy_all();self::audit('team.session.end',0,['uid'=>$target]);return ['saved'=>true];
  }
  if($op==='wp_users'){
   $query=sanitize_text_field($b['query']??'');self::check(strlen($query)>=2,'Nhập ít nhất 2 ký tự.');
   $list=get_users(['number'=>20,'search'=>'*'.$query.'*','search_columns'=>['user_login','user_email','display_name']]);$out=[];
   foreach($list as $u)if(!user_can($u,'manage_options')&&!user_can($u,'edit_posts')&&!self::member_for146($u->ID))$out[]=['id'=>$u->ID,'name'=>$u->display_name,'login'=>$u->user_login,'email'=>$u->user_email];return ['users'=>$out];
  }
  if(in_array($op,['transfer_preview','transfer_apply'],true))return self::transfer146($b);
  if($op==='personal_save'){
   $name=sanitize_text_field($b['name']??'');self::check($name!==''&&strlen($name)<=150,'Cần tên hợp lệ.');
   $member=self::member_for146($uid);
   foreach(self::team145() as $m)if(($m['uid']??0)!==$uid)self::check($m['name']!==$name,'Tên đã có trong đội ngũ.');
   $result=wp_update_user(['ID'=>$uid,'display_name'=>$name]);self::check(!is_wp_error($result),'Không lưu được hồ sơ.');
   update_user_meta($uid,'vlcrm_phone146',sanitize_text_field($b['phone']??''));update_user_meta($uid,'description',sanitize_textarea_field($b['bio']??''));
   if($member){$wpdb->query('START TRANSACTION');try{$c=self::lock_config();$team=self::team145();$m=$team[$member['key']];$m['name']=$name;$m['phone']=sanitize_text_field($b['phone']??'');self::bind146($c,$m,$member['key']);$team[$member['key']]=$m;self::put_config($c);update_option('vlcrm_team145',$team,false);$wpdb->query('COMMIT');}catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}}
   self::audit('team.profile.save',0,['uid'=>$uid]);return ['saved'=>true];
  }
  if($op==='avatar_save')return self::avatar_save146($b);
  if($op==='accounts'){
   self::check($admin||self::manager147(),'Chỉ Admin hoặc Manager xem nhân sự.');
   $page=max(1,absint($b['page']??1));$q=sanitize_text_field($b['query']??'');$action=sanitize_text_field($b['action']??'');
   $where=' WHERE 1=1';$args=[];if(!$admin){$actors=[get_current_user_id()];foreach(self::visible_team147() as $m)if(!empty($m['uid']))$actors[]=(int)$m['uid'];$where.=' AND actor IN ('.implode(',',array_unique($actors)).')';}
   if($q!==''){$where.=' AND (action LIKE %s OR actor IN (SELECT ID FROM '.$wpdb->users.' WHERE display_name LIKE %s))';$args[]='%'.$wpdb->esc_like($q).'%';$args[]='%'.$wpdb->esc_like($q).'%';}
   if($action!==''){$where.=' AND action=%s';$args[]=$action;}
   $sql='SELECT id,actor,action,product_id,created_at,LEFT(detail,1024) AS head FROM '.self::table('audit').$where.' ORDER BY id DESC LIMIT 21 OFFSET '.(($page-1)*20);
   $rows=$wpdb->get_results($args?$wpdb->prepare($sql,...$args):$sql);$more=count($rows)>20;
   $logs=array_map(fn($r)=>['id'=>(int)$r->id,'actor'=>get_userdata($r->actor)->display_name??'Tài khoản đã xóa','action'=>$r->action,'time'=>$r->created_at,'object'=>self::journal_object147($r)],array_slice($rows,0,20));
   $team=self::team145();return ['admin'=>$admin,'manager'=>self::manager147(),'team'=>self::visible_team147(),'revision'=>hash('sha256',wp_json_encode($team)),'roles'=>self::roles146(),'role_revision'=>hash('sha256',wp_json_encode(self::roles146())),'logs'=>$logs,'more'=>$more,'page'=>$page,'hours'=>(int)get_option('vlcrm_session146',24),'times'=>get_option('vlcrm_remind145',['pending'=>15,'on-hold'=>120]),'wp_url'=>admin_url('users.php')];
  }
  self::check($op==='personal','Thao tác không hợp lệ.');
  $u=wp_get_current_user();$member=self::member_for146($uid);$sid=$member['sid']??(self::config()['sales_accounts'][$uid]??'');
  $from=sanitize_text_field($b['from']??gmdate('Y-m-01'));$to=sanitize_text_field($b['to']??gmdate('Y-m-d'));
  foreach([$from,$to] as $v)self::check((bool)preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v),'Khoảng ngày không hợp lệ.');self::check($from<=$to,'Ngày bắt đầu phải trước ngày kết thúc.');
  $stats=['orders'=>0,'completed'=>0,'sales'=>0,'valid_value'=>0];$before=0;
  if($sid){do{$sql='SELECT * FROM '.self::table('orders').($before?' WHERE id < '.(int)$before:'').' ORDER BY id DESC LIMIT 500';$rows=$wpdb->get_results($sql);foreach($rows as $row){$o=self::order_row($row);$before=(int)$row->id;if(!empty($o['trashed_at'])||$o['date']<$from||$o['date']>$to||(($o['salesperson_id']??'')!==$sid&&($o['salesperson']??'')!==$u->display_name))continue;$stats['orders']++;if(!in_array($o['status'],['cancelled','refunded','failed'],true))$stats['valid_value']+=(float)($o['total']??0);if($o['status']==='completed'){$stats['completed']++;$stats['sales']+=(float)($o['total']??0);}}}while(count($rows)===500);}
  return ['id'=>$uid,'name'=>$u->display_name,'email'=>$u->user_email,'login'=>$u->user_login,'phone'=>get_user_meta($uid,'vlcrm_phone146',true),'bio'=>get_user_meta($uid,'description',true),'avatar'=>self::avatar146($uid),'role'=>$admin?'Admin':($member?(!empty($member['manager'])?'Sales Manager':'Sales Executive'):'Người dùng WordPress'),'stats'=>$stats,'from'=>$from,'to'=>$to,'assigned'=>(bool)$sid,'password'=>admin_url('profile.php').'#password','logout'=>wp_logout_url(home_url()),'admin'=>$admin];
 }
 private static function avatar_save146(array $b): array {
  $raw=$b['image']??'';self::check(is_string($raw)&&strlen($raw)<=2800000,'Ảnh tối đa 2MB.');$bytes=base64_decode($raw,true);self::check($bytes!==false&&strlen($bytes)<=2097152,'Ảnh không hợp lệ.');$info=@getimagesizefromstring($bytes);
  self::check($info&&in_array($info['mime'],['image/jpeg','image/png','image/webp'],true)&&$info[0]<=4096&&$info[1]<=4096,'Chỉ nhận JPG, PNG, WebP, tối đa 4096px.');
  require_once ABSPATH.'wp-admin/includes/image.php';require_once ABSPATH.'wp-admin/includes/file.php';
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']];$upload=wp_upload_bits('crm-avatar-'.get_current_user_id().'-'.wp_generate_uuid4().'.'.$ext,null,$bytes);self::check(empty($upload['error']),'Không tải được ảnh lên.');
  $id=wp_insert_attachment(['post_mime_type'=>$info['mime'],'post_title'=>'Ảnh hồ sơ CRM','post_status'=>'inherit','post_author'=>get_current_user_id()],$upload['file']);self::check(!is_wp_error($id)&&$id,'Không tạo được ảnh.');wp_update_attachment_metadata($id,wp_generate_attachment_metadata($id,$upload['file']));
  $url=wp_get_attachment_image_url($id,'thumbnail')?:$upload['url'];update_user_meta(get_current_user_id(),'vlcrm_avatar146',$url);self::audit('team.avatar.save',0,['uid'=>get_current_user_id(),'attachment'=>$id]);return ['avatar'=>$url];
 }
 private static function transfer146(array $b): array {
  global $wpdb;self::check(current_user_can('manage_options')||self::manager147(),'Không có quyền chuyển giao.');$source=self::member_for146(absint($b['from']??0));$target=self::member_for146(absint($b['to']??0));
  self::check($source&&$target&&$source['uid']!==$target['uid']&&empty($target['locked']),'Chọn hai tài khoản CRM khác nhau, người nhận đang hoạt động.');
  self::check(current_user_can('manage_options')||(self::can_target147($source)&&self::can_target147($target)),'Manager chỉ chuyển giao giữa các Executive.');$c=self::config();self::check(!empty($source['sid'])&&!empty($target['sid']),'Cả hai tài khoản cần liên kết người chốt.');
  $apply=$b['op']==='transfer_apply';$entries=$b['entries']??[];
  if($apply){self::check(!empty($b['confirmed'])&&count($entries)>0&&count($entries)<=200,'Xác nhận chuyển tối đa 200 đơn mỗi lần.');$wpdb->query('START TRANSACTION');}
  try{
   if($apply){self::lock_config();self::check(($b['revision']??'')===hash('sha256',wp_json_encode(self::team145())),'Nhân sự đã đổi; xem trước lại.');foreach($entries as $e){$o=self::order_get(absint($e['id']),true);self::check($o&&$o['version']===(int)$e['version']&&empty($o['trashed_at'])&&in_array($o['status'],['pending','on-hold','processing'],true),'Đơn đã đổi hoặc không còn mở, xem trước lại.');self::check(!empty($o['assigned_user_id'])?(int)$o['assigned_user_id']===(int)$source['uid']:(($o['salesperson_id']??'')===$source['sid']||($o['salesperson']??'')===$source['name']),'Đơn không thuộc nhân sự chuyển.');$p=$o;$p['assigned_user_id']=(int)$target['uid'];self::order_store($p,$o,'order.team.transfer');}self::audit('team.transfer',0,['from'=>$source['uid'],'to'=>$target['uid'],'count'=>count($entries)]);$wpdb->query('COMMIT');return ['count'=>count($entries)];}
   $out=[];$before=0;do{$rows=$wpdb->get_results('SELECT * FROM '.self::table('orders').($before?' WHERE id < '.(int)$before:'').' ORDER BY id DESC LIMIT 500');foreach($rows as $r){$before=(int)$r->id;$o=self::order_row($r);if(empty($o['trashed_at'])&&in_array($o['status'],['pending','on-hold','processing'],true)&&(!empty($o['assigned_user_id'])?(int)$o['assigned_user_id']===(int)$source['uid']:(($o['salesperson_id']??'')===$source['sid']||($o['salesperson']??'')===$source['name'])))$out[]=['id'=>$o['id'],'code'=>$o['code'],'version'=>$o['version']];if(count($out)>=201)break;}}while(count($rows)===500&&count($out)<201);
   return ['entries'=>array_slice($out,0,200),'more'=>count($out)>200,'revision'=>hash('sha256',wp_json_encode(self::team145()))];
  }catch(Throwable $e){if($apply)$wpdb->query('ROLLBACK');throw $e;}
 }
}
