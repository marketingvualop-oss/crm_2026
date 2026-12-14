<?php
defined('ABSPATH') || exit;
trait VLCRM_Team {
 private static string $reason145='';
 private static function defaults145($manager=false){return self::roles146()[$manager?1:0];}
 private static function base145($manager=false){
    return $manager ? array_fill_keys(['view','edit','create','print','trash','pay','assign','ship','products','clients','closed','restore','propose'],2)+['cost'=>0] :
    ['view'=>1,'edit'=>1,'create'=>2,'print'=>1,'trash'=>0,'pay'=>0,'assign'=>0,'ship'=>1,'products'=>0,'clients'=>2,'closed'=>0,'restore'=>0,'propose'=>2,'cost'=>0];
 }
 private static function team145(){
    return get_option('vlcrm_team145',[
     'xuan'=>['name'=>'Xuân','manager'=>true,'email'=>'Xuan.vualop@gmail.com'],
     'huong'=>['name'=>'Hương'],'ly'=>['name'=>'Ly','locked'=>true],'hieu'=>['name'=>'Hiếu']]);
 }
 private static function member145(){
    if(current_user_can('manage_options'))return null;
    foreach(self::team145() as $m)if(!empty($m['uid'])&&$m['uid']==get_current_user_id())return $m;
    return array_intersect(['vlcrm_sales145','vlcrm_sales_manager','vlcrm_sales_executive'],wp_get_current_user()->roles)?['locked'=>true]:null;
 }
 private static function allow145($key,$o=null){
    $m=self::member145();if(!$m)return true;
    $p=array_replace(self::defaults145(!empty($m['manager'])),$m['rights']??[]);
    $n=$p[$key]??0;
    if($o&&in_array($key,['view','edit','print','ship'],true)&&!empty($o['assigned_user_id'])&&(int)$o['assigned_user_id']===get_current_user_id())return empty($m['locked'])&&(bool)$n;
    return empty($m['locked'])&&$n&&(!$o||$n===2||(!empty($m['sid'])&&(!empty($o['salesperson_id'])?$o['salesperson_id']===$m['sid']:($o['salesperson']??'')===$m['name'])));
 }
 private static function guard145($key,$o=null){
    self::check(self::allow145($key,$o),'Không có quyền thực hiện trên đơn này.');
 }
 private static function protect145($fn,$req){
    self::$reason145=sanitize_text_field($req->get_json_params()['edit_reason']??'');
    $m=self::member145();if(!$m)return;
    self::check(empty($m['locked']),'Tài khoản đang bị khóa.');
    $map=['order_payment'=>'pay','print_preview'=>'print','print_confirm'=>'print','customer_save'=>'clients','proposal_create'=>'propose','vtp_ship_quote'=>'ship','vtp_ship_create'=>'ship','orders_bulk'=>'edit'];
    if(isset($map[$fn]))self::guard145($map[$fn]);
    if($fn==='order_payment')self::guard145('pay',self::order_get(absint($req->get_json_params()['id']??0)));
    if($fn==='order_history')self::guard145('view',self::order_get((int)$req['id']));
 }
 private static function record145(&$p,$old,$action){
    $uid=get_current_user_id();
    if($action==='order.import'){self::check(!$old||$old['status']!=='completed','Đơn hoàn thành cần chỉnh riêng kèm lý do.');return;}
    $key=['order.print.confirm'=>'print','order.trash'=>'trash','order.restore'=>'restore','order.payment'=>'pay'][$action]??($old?'edit':'create');
    self::guard145($key,$old);
    if($old&&$key!=='print'&&$old['status']==='completed'){
      self::guard145('closed',$old);
      if($action==='order.save'){
        $why=sanitize_text_field(self::$reason145);
        self::check($why!=='','Cần nhập lý do sửa đơn hoàn thành.');
        $p['edit_reason']=$why;
      }
    }
    if($action==='order.save'){
      if(!$old){$p['created_by']=$uid;$p['assigned_user_id']=$uid;}
      if(($old['salesperson']??'')!==($p['salesperson']??'')&&($old||self::member145())) {
       if($old||!self::allow145('edit',$p))self::guard145('assign',$old);
      }
      if(!$old&&self::member145()&&!self::allow145('assign'))self::check(($p['salesperson']??'')===self::member145()['name'],'Chọn đúng người chốt của tài khoản.');
      if((bool)($old['paid_source']??false)!==(bool)($p['paid_source']??false)){
        self::guard145('pay',$old?:$p);$p['receipt_by']=$uid;
      }
    }
    $p['updated_by']=$uid;
    if($key==='pay')$p['receipt_by']=$uid;
 }
 public static function team_api($req){
    global $wpdb;
    $admin=current_user_can('manage_options');$uid=get_current_user_id();
    $b=$req->get_json_params()?:[];$op=$b['op']??'feed';
    if(in_array($op,['dashboard','password_update','carrier_groups','carrier_groups_save','accounts','account_save','roles_save','policy_save','session_end','transfer_preview','transfer_apply','personal','personal_save','avatar_save','wp_users'],true))return self::account_api146($b);
    self::check($op!=='save','Hãy tải lại CRM để dùng trang Tài khoản mới.');
    $team=self::team145();$prefs=get_user_meta($uid,'vlcrm_preferences',true)?:[];
    $others=[];$editing=absint($b['editing']??0);
    if($editing){
      $order=self::order_get($editing);
      if($order&&self::allow145('view',$order)){
        $key='vlcrm_here_'.$editing;
        $live=array_filter(get_transient($key)?:[],fn($v)=>$v>time()-40);
        unset($live[$uid]);foreach($live as $id=>$t)$others[]=get_userdata($id)->display_name??'Sales';
        $live[$uid]=time();set_transient($key,$live,45);
      }
    }
    $times=get_option('vlcrm_remind145',['pending'=>15,'on-hold'=>120]);
    if($admin&&$op==='times'){
      foreach($times as $key=>$v)$times[$key]=min(43200,absint($b[$key]??$v));
      update_option('vlcrm_remind145',$times);
    }
    if($op==='prefs'){
      $prefs=array_intersect_key(array_map('boolval',$b['prefs']),array_flip(['toast','desktop','sound','money','quiet']));
      update_user_meta($uid,'vlcrm_preferences',$prefs);
    }
    if($op==='one'){
      $ids=get_user_meta($uid,'vlcrm_read145',true)?:[];
      array_unshift($ids,absint($b['id']));update_user_meta($uid,'vlcrm_read145',array_slice(array_unique($ids),0,150));
    }
    if($op==='read')update_user_meta($uid,'vlcrm_seen',max((int)get_user_meta($uid,'vlcrm_seen',true),absint($b['last'])));
    $feed=[];$log=[];$seen=(int)get_user_meta($uid,'vlcrm_seen',true);
    $last=(int)$wpdb->get_var('SELECT MAX(id) FROM '.self::table('audit'));
    if($op==='feed'&&isset($b['cursor'])&&(int)$b['cursor']===$last)return ['unchanged'=>true,'read'=>get_user_meta($uid,'vlcrm_read145',true)?:[],'others'=>$others,'seen'=>$seen,'prefs'=>$prefs,'times'=>$times];
    $rows=$wpdb->get_results('SELECT id,actor,action,created_at,LEFT(detail,180) AS head FROM '.self::table('audit').' ORDER BY id DESC LIMIT 150');
    foreach($rows as $r){
      $name=get_userdata($r->actor)->display_name??'CRM';
      $entry=['id'=>(int)$r->id,'actor'=>$name,'time'=>$r->created_at,'action'=>$r->action];
      if($admin&&$op==='team')$log[]=$entry;
      if($uid==$r->actor||count($feed)>=35||!in_array($r->action,['order.save','order.payment','order.trash','order.restore'],true)||!preg_match('/^\{"order_id":(\d+),/',$r->head,$x))continue;
      $o=self::order_get((int)$x[1]);if(!$o||!self::allow145('view',$o))continue;
      $d=json_decode($wpdb->get_var($wpdb->prepare('SELECT detail FROM '.self::table('audit').' WHERE id=%d',$r->id)),true);
      $a=$d['after']??[];$old=$d['before']??[];$states=VLCRM_Orders_Domain::STATUSES;
      $title=match($r->action){
        'order.trash'=>'Đã chuyển vào thùng rác','order.restore'=>'Đã khôi phục','order.payment'=>'Cập nhật thu tiền',
        default=>!$old?'Đơn mới':(($old['status']??'')!==($a['status']??'')?($states[$old['status']]??'').' → '.($states[$a['status']]??''): (($old['salesperson']??'')!==($a['salesperson']??'')?'Phân công: '.$a['salesperson']:'Cập nhật đơn'))};
      $feed[]=$entry+['order'=>$o['id'],'code'=>$o['code'],'title'=>$title,'total'=>$a['total']??null];
    }
    return ['cursor'=>$last,'others'=>$others,'times'=>$times,'read'=>get_user_meta($uid,'vlcrm_read145',true)?:[],'feed'=>$feed,'prefs'=>$prefs,'seen'=>$seen,'admin'=>$admin,'team'=>$admin&&$op==='team'?$team:[],'log'=>$log,'defaults'=>[self::defaults145(),self::defaults145(true)],'profile'=>admin_url('profile.php'),'logout'=>wp_logout_url(home_url())];
 }
}
