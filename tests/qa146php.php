<?php
define('ABSPATH','/');$opts=[];$uid=1;$users=[];$events=[];
function get_option($k,$d=false){global $opts;return $opts[$k]??$d;}
function update_option($k,$v,...$rest){global $opts;$opts[$k]=$v;return true;}
function get_current_user_id(){global $uid;return $uid;}
function wp_get_current_user(){return get_userdata(get_current_user_id());}
function get_userdata($id){global $users;return $users[$id]??false;}
function current_user_can($key){return user_can(get_current_user_id(),$key);}
function user_can($u,$key){if(is_int($u))$u=get_userdata($u);return !empty($u->caps[$key]);}
function wp_json_encode($v){return json_encode($v,JSON_UNESCAPED_UNICODE);}
function sanitize_text_field($v){return strip_tags((string)$v);}
function sanitize_key($v){return preg_replace('/[^a-z0-9_\-]/','',strtolower($v));}
function sanitize_email($v){return filter_var($v,FILTER_SANITIZE_EMAIL);}
function sanitize_hex_color($v){return preg_match('/^#[0-9a-f]{6}$/i',$v)?$v:null;}
function wp_cache_delete(...$args){}
function absint($v){return abs((int)$v);}
function is_email($v){return filter_var($v,FILTER_VALIDATE_EMAIL);}
function email_exists($email){global $users;foreach($users as $u)if($u->user_email===$email)return $u->ID;return false;}
function is_wp_error($v){return false;}
function wp_update_user($b){global $users;foreach($b as $k=>$v)if($k!=='ID')$users[$b['ID']]->$k=$v;return $b['ID'];}
function wp_generate_uuid4(){static $i=0;return 'fake-uuid-'.++$i;}
function update_user_meta(...$args){}
class U{public $caps=[];public $roles=['vlcrm_sales145'];function __construct(public $ID,public $display_name,public $user_email){}function set_role($r){$this->roles=[$r];}function add_cap($k,$v){$this->caps[$k]=$v;}}
class DB{public $users='wp_users';public $n=0;function query($s){return 1;}function get_results($s){global $orders;return array_map(fn($o)=>(object)$o,array_values($orders??[]));}}
$wpdb=new DB();
class Sessions{public $count=0;function destroy_all(){$this->count++;}function get_all(){return [];} }
class WP_Session_Tokens {static $instances=[];static function get_instance($id){return self::$instances[$id]??=new Sessions;}}
// Traits below are copied from the installable source by the runner.
function sanitize_user($s,$strict=false){return preg_replace('/[^a-z0-9_.\-]/i','',$s);}
function validate_username($s){return strlen($s)>0;}
function username_exists($s){global $users;foreach($users as $u)if(($u->user_login??'')===$s)return $u->ID;return false;}
function wp_generate_password(...$a){return 'random-password-for-local-test-only';}
function wp_insert_user($b){global $users;$id=count($users)+1;$u=new U($id,$b['display_name'],$b['user_email']);$u->user_login=$b['user_login'];$u->roles=[$b['role']];$users[$id]=$u;return $id;}
