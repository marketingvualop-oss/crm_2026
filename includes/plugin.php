<?php
if (!defined('ABSPATH')) { exit; }
final class VLCRM_Plugin {
    use VLCRM_Team;
    use VLCRM_Accounts;
    use VLCRM_Workspace147;
    use VLCRM_Catalog_Sources;
    use VLCRM_WooCommerce;
    use VLCRM_Viettel_Post;
    use VLCRM_Shipments;
    use VLCRM_Product_Proposals;
    use VLCRM_Orders;
    use VLCRM_Customers;
    use VLCRM_Order_Master;
    use VLCRM_Sales;
    use VLCRM_Foundation; use VLCRM_Integration;
    private const VTP_OPTION = 'vlcrm_viettel_post';
    private const VTP_LOGIN = 'https://partner.viettelpost.vn/v2/user/LoginVTP';
    private static function table(string $name): string { global $wpdb; return $wpdb->prefix.'vlcrm_'.$name; }
    public static function install(): void {
        global $wpdb;require_once ABSPATH.'wp-admin/includes/upgrade.php';$c=$wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('products')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
sku varchar(100) NOT NULL,
payload longtext NOT NULL,
version bigint unsigned NOT NULL DEFAULT 1,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY sku (sku)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('audit')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
actor bigint unsigned NOT NULL,
action varchar(60) NOT NULL,
product_id bigint unsigned NOT NULL DEFAULT 0,
detail longtext NOT NULL,
created_at datetime NOT NULL,
PRIMARY KEY  (id),
KEY created_at (created_at)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('imports')." (
id varchar(40) NOT NULL,
actor bigint unsigned NOT NULL,
payload longtext NOT NULL,
created_at datetime NOT NULL,
applied_at datetime DEFAULT NULL,
PRIMARY KEY  (id)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('attention')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
issue_key varchar(64) NOT NULL,
source_key varchar(64) NOT NULL,
batch_id varchar(40) NOT NULL,
source varchar(255) NOT NULL,
source_row int unsigned NOT NULL,
sku varchar(100) NOT NULL,
field_name varchar(60) NOT NULL,
raw_value longtext NOT NULL,
message text NOT NULL,
severity varchar(20) NOT NULL,
status varchar(20) NOT NULL DEFAULT 'pending',
actor bigint unsigned NOT NULL,
created_at datetime NOT NULL,
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY issue_key (issue_key),
KEY status (status),
KEY source_key (source_key)
) ENGINE=InnoDB $c;");
        dbDelta('CREATE TABLE '.self::table('woo_links')." (
id bigint unsigned NOT NULL AUTO_INCREMENT,
site_id varchar(40) NOT NULL,
product_id bigint unsigned NOT NULL,
sku varchar(100) NOT NULL,
remote_id bigint unsigned DEFAULT NULL,
status varchar(20) NOT NULL,
operation_id varchar(40) NOT NULL DEFAULT '',
updated_at datetime NOT NULL,
PRIMARY KEY  (id),
UNIQUE KEY site_product (site_id,product_id),
UNIQUE KEY site_sku (site_id,sku),
UNIQUE KEY site_remote (site_id,remote_id)
) ENGINE=InnoDB $c;");
        $roles=['administrator'=>['vlcrm_view','vlcrm_edit','vlcrm_import','vlcrm_settings','vlcrm_orders','vlcrm_customers','vlcrm_payments'],'vlcrm_manager'=>['read','vlcrm_view','vlcrm_edit','vlcrm_import','vlcrm_orders','vlcrm_customers','vlcrm_payments'],'vlcrm_staff'=>['read','vlcrm_view'],'vlcrm_sales'=>['read','vlcrm_view','vlcrm_orders','vlcrm_customers']];
        add_role('vlcrm_manager','Vua Lốp · Quản lý',['read'=>true]);add_role('vlcrm_staff','Vua Lốp · Nhân viên (chỉ xem)',['read'=>true]);add_role('vlcrm_sales','Vua Lốp · Chốt đơn',['read'=>true]);
        foreach($roles as $name=>$caps){$role=get_role($name);if($role){foreach($caps as $cap){$role->add_cap($cap);}}}
        self::orders_install();self::shipments_install();self::proposals_install();self::customers_install();self::master_install();self::sales_install();
        self::migrate_catalog();self::sales_seed();self::sales_unify_sources();self::sales_fix_call_source();self::vtp_seed_carrier();
        update_option('vlcrm_schema',VLCRM_SCHEMA_VERSION,false);
    }
    public static function boot(): void {
        self::boot147();
        foreach(['vlcrm_sales_manager'=>'Sales Manager','vlcrm_sales_executive'=>'Sales Executive'] as $role=>$name)if(!get_role($role))add_role($role,$name,['read'=>true]);
        if(!get_role('vlcrm_sales145'))add_role('vlcrm_sales145','Vua Lốp · Sales',['read'=>true]);
        add_filter('wp_authenticate_user',static function($u){
          if($u instanceof WP_User && !user_can($u,'manage_options') && (self::member_for146($u->ID)||array_intersect(['vlcrm_sales145','vlcrm_sales_manager','vlcrm_sales_executive'],$u->roles))){
           foreach(self::team145() as $m)if(($m['uid']??0)===$u->ID&&empty($m['locked']))return $u;
           return new WP_Error('vlcrm_locked','Tài khoản chưa kích hoạt.');
          }return $u;
        },30);
        add_action('set_user_role',static function($id,$role){
          $m=self::member_for146((int)$id);if(!$m)return;$team=self::team145();
          if(in_array($role,['vlcrm_sales_manager','vlcrm_sales_executive'],true)){
            $manager=$role==='vlcrm_sales_manager';if((bool)($m['manager']??false)===$manager)return;$team[$m['key']]['manager']=$manager;
          }elseif(!in_array($role,['administrator','vlcrm_sales145'],true)){$team[$m['key']]['locked']=true;WP_Session_Tokens::get_instance($id)->destroy_all();}else return;
          update_option('vlcrm_team145',$team,false);
        },20,2);
        add_filter('user_has_cap',static function($caps,$wanted,$args,$user){
          if(!empty($caps['manage_options']))return $caps;
          $m=self::member_for146($user->ID);if(!$m)return $caps;$p=self::rights146($m);
          foreach(['view'=>true,'orders'=>true,'payments'=>$p['pay'],'customers'=>$p['clients'],'edit'=>$p['products'],'cost'=>$p['cost'],'import'=>false,'settings'=>false] as $key=>$on)$caps['vlcrm_'.$key]=empty($m['locked'])&&(bool)$on;
          return $caps;
        },20,4);
        add_filter('auth_cookie_expiration',static function($length,$id){return self::member_for146($id)?(int)get_option('vlcrm_session146',24)*HOUR_IN_SECONDS:$length;},20,2);
        add_action('wp_login',static function($login,$u){if(self::member_for146($u->ID))update_user_meta($u->ID,'vlcrm_last_login',gmdate('Y-m-d H:i:s'));},10,2);
        add_filter('get_avatar_url',static function($url,$id){$u=$id instanceof WP_User?$id:(is_numeric($id)?get_userdata((int)$id):null);return $u?(self::avatar146($u->ID)?:$url):$url;},20,2);
        if(get_option('vlcrm_specs_schema')!=='1'){self::foundation_install();}
        if(get_option('vlcrm_schema')!==VLCRM_SCHEMA_VERSION){self::install();}
        add_action('admin_menu',function(){add_menu_page('Vua Lốp CRM','Vua Lốp CRM','vlcrm_view','vualop-crm',[self::class,'screen'],'dashicons-store',3);});
        add_action('admin_enqueue_scripts',function($hook){if($hook!=='toplevel_page_vualop-crm'){return;}$url=plugin_dir_url(VLCRM_DIR.'vualop-crm.php');
            wp_enqueue_style('vlcrm-google-sans','https://fonts.googleapis.com/css2?family=Google+Sans:wght@400..700&display=swap',[],null);
            wp_enqueue_style('vlcrm',$url.'assets/admin.css',['vlcrm-google-sans'],VLCRM_ASSET_VERSION);
            wp_enqueue_style('vlcrm-order-grid',$url.'assets/order-grid.css',['vlcrm'],VLCRM_ASSET_VERSION);
            wp_enqueue_script('vlcrm-xlsx',$url.'vendor/xlsx.full.min.js',[],'0.20.3',true);
            wp_enqueue_script('vlcrm-search',$url.'assets/search.js',[],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm-orders',$url.'assets/orders.js',['vlcrm-xlsx','vlcrm-search'],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm-order-grid',$url.'assets/order-grid.js',['vlcrm-orders'],VLCRM_ASSET_VERSION,true);
            $sales_deps=['vlcrm-order-grid'];
            $can_pick_logo=current_user_can('vlcrm_settings')&&current_user_can('upload_files');
            if($can_pick_logo){wp_enqueue_media();$sales_deps[]='media-editor';}
            wp_enqueue_script('vlcrm-sales',$url.'assets/sales.js',$sales_deps,VLCRM_ASSET_VERSION,true);
            wp_enqueue_style('vlcrm-sales',$url.'assets/sales.css',['vlcrm-order-grid'],VLCRM_ASSET_VERSION);
            wp_enqueue_script('vlcrm-dashboard',$url.'assets/ui/dashboard.js',[],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm-motion',$url.'assets/ui/motion.js',[],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm',$url.'assets/admin.js',['vlcrm-xlsx','vlcrm-orders','vlcrm-order-grid','vlcrm-sales','vlcrm-motion','vlcrm-dashboard'],VLCRM_ASSET_VERSION,true);
            wp_enqueue_style('vlcrm-workspace',$url.'assets/workspace.css',['vlcrm-sales'],VLCRM_ASSET_VERSION);
            wp_enqueue_style('vlcrm-soft-modern',$url.'assets/soft-modern.css',['vlcrm-workspace'],VLCRM_ASSET_VERSION);
            wp_enqueue_style('vlcrm-ui-foundation',$url.'assets/ui/foundation.css',['vlcrm-soft-modern'],VLCRM_ASSET_VERSION);
            wp_enqueue_script('vlcrm-workspace',$url.'assets/workspace.js',['vlcrm'],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm-team',$url.'assets/team.js',['vlcrm-workspace'],VLCRM_ASSET_VERSION,true);
            wp_enqueue_script('vlcrm-accounts',$url.'assets/accounts.js',['vlcrm-team'],VLCRM_ASSET_VERSION,true);
            wp_localize_script('vlcrm','VLCRM',['teamEnabled'=>true,'isAdmin'=>current_user_can('manage_options'),'isManager'=>self::manager147(),'avatar'=>self::avatar146(get_current_user_id()),'carrierGroups'=>self::carrier_groups146(),'adminUrl'=>esc_url_raw(admin_url()),'root'=>esc_url_raw(rest_url('vualop-crm/v1/')),'nonce'=>wp_create_nonce('wp_rest'),'user'=>wp_get_current_user()->display_name,'canCost'=>self::cost_access(),'canEdit'=>current_user_can('vlcrm_edit'),'canOrders'=>current_user_can('vlcrm_orders'),'userId'=>get_current_user_id(),'canCustomers'=>current_user_can('vlcrm_customers'),'canPayments'=>current_user_can('vlcrm_payments'),'canImport'=>current_user_can('vlcrm_import'),'canSettings'=>current_user_can('vlcrm_settings'),'version'=>VLCRM_VERSION,'printTemplate'=>self::print_template(),'storeProfile'=>self::store_profile(),'canPickLogo'=>$can_pick_logo,'assetBase'=>$url,'templateUrl'=>$url.'examples/Vua-Lop-CRM-Mau-nhap-san-pham.xlsx']);
        });
        add_action('rest_api_init',[self::class,'routes']);
    }
    public static function screen(): void { if(!current_user_can('vlcrm_view')){return;} echo '<div id="vlcrm-app"><p>Đang tải Vua Lốp CRM…</p></div>'; }
    public static function routes(): void {
        $routes=[['/team','POST','team_api','vlcrm_view'],['/catalog-draft','POST','catalog_draft','vlcrm_edit'],['/product-history','GET','product_history','vlcrm_edit'],['/specs/fill','POST','fill_dimensions','vlcrm_edit'],['/mapping','POST','mapping_save','vlcrm_settings'],['/profiles','POST','save_profile','vlcrm_edit'],['/shipping/viettel-post/reconcile','POST','vtp_ship_reconcile','vlcrm_settings'],['/shipping/viettel-post/launch','POST','vtp_ship_setup','vlcrm_settings'],['/shipping/viettel-post/quote','POST','vtp_ship_quote','vlcrm_orders'],['/shipping/viettel-post/create','POST','vtp_ship_create','vlcrm_orders'],['/product-proposals','GET','proposals_list','vlcrm_edit'],['/product-proposals/create','POST','proposal_create','vlcrm_orders'],['/product-proposals/review','POST','proposal_review','vlcrm_edit'],['/product-proposals/(?P<id>[a-f0-9-]{36})/orders','GET','proposal_orders','vlcrm_edit'],['/shipping/viettel-post/setup','POST','vtp_setup','vlcrm_settings'],['/sales/store-profile','POST','store_profile_save','vlcrm_settings'],['/sales/print-template','POST','print_template_save','vlcrm_settings'],['/sales/drafts','GET','drafts_list','vlcrm_orders'],['/sales/drafts/save','POST','draft_save','vlcrm_orders'],['/sales/match','POST','sales_match','vlcrm_view'],['/sales/validate','POST','sales_validate','vlcrm_orders'],['/sales/print','POST','print_preview','vlcrm_view'],['/sales/print/confirm','POST','print_confirm','vlcrm_orders'],['/orders/master/preview','POST','master_preview','vlcrm_settings'],['/orders/master/apply','POST','master_apply','vlcrm_settings'],['/orders/lookups','POST','order_lookup_save','vlcrm_settings'],['/customers','GET','customers_list','vlcrm_view'],['/customers/save','POST','customer_save','vlcrm_customers'],['/orders/bulk','POST','orders_bulk','vlcrm_orders'],['/orders/(?P<id>\d+)/history','GET','order_history','vlcrm_view'],['/orders','GET','order_list','vlcrm_view'],['/orders/trash','POST','order_trash','vlcrm_orders'],['/orders/save','POST','order_save','vlcrm_orders'],['/orders/unlock','POST','order_unlock','vlcrm_import'],['/orders/payment','POST','order_payment','vlcrm_payments'],['/orders/source','POST','order_source_save','vlcrm_settings'],['/orders/preview','POST','order_preview','vlcrm_import'],['/orders/apply','POST','order_apply','vlcrm_import'],['/orders/sheet','POST','order_sheet','vlcrm_import'],['/woo/resolve','POST','woo_resolve','vlcrm_import'],['/woo','GET','woo_state','vlcrm_view'],['/woo/settings','POST','woo_save','vlcrm_settings'],['/woo/test','POST','woo_test','vlcrm_import'],['/woo/preview','POST','woo_preview','vlcrm_import'],['/woo/apply','POST','woo_apply','vlcrm_import'],['/catalog','POST','term_save','vlcrm_edit'],['/sources','POST','source_save','vlcrm_settings'],['/bulk','POST','bulk_products','vlcrm_edit'],['/preview-revise','POST','revise_preview','vlcrm_import'],['/state','GET','state','vlcrm_view'],['/products','POST','save_product','vlcrm_edit'],['/preview','POST','preview','vlcrm_import'],['/apply','POST','apply','vlcrm_import'],['/sheet','POST','sheet','vlcrm_import'],['/settings','POST','settings','vlcrm_settings'],['/attention/(?P<id>\d+)','POST','attention','vlcrm_edit']];
        foreach($routes as [$path,$method,$fn,$cap]){register_rest_route('vualop-crm/v1',$path,['methods'=>$method,'permission_callback'=>static fn()=>current_user_can($cap),'callback'=>static function($req) use($fn){try{self::protect145($fn,$req);return self::$fn($req);}catch(InvalidArgumentException $e){return new WP_Error('vlcrm_validation',$e->getMessage(),['status'=>422]);}catch(Throwable $e){error_log('Vua Lop CRM: '.$e->getMessage());return new WP_Error('vlcrm_failure','Không thể lưu dữ liệu. Vui lòng tải lại và thử lại; quản trị viên xem nhật ký máy chủ.',['status'=>500]);}}]);}
    }
    private static function check(bool $ok,string $message): void { if(!$ok){throw new InvalidArgumentException($message);} }
    private static function row($row): ?array {if(!$row){return null;}$p=json_decode($row->payload,true);if(!is_array($p)){throw new RuntimeException('Invalid stored product');}$p=array_merge(VLCRM_Domain::defaults(),$p);$c=self::config();if(empty($p['brand_id'])&&$p['brand']!==''){$t=self::lookup_term($c,'brand',$p['brand']);$p['brand_id']=$t['id']??'';}if(!empty($p['brand_id'])){$p['brand']=$c['terms'][$p['brand_id']]['name']??$p['brand'];}$p['measurements']=VLCRM_Domain::measure($p);return array_merge($p,['id'=>(int)$row->id,'version'=>(int)$row->version,'updated_at'=>$row->updated_at]);}
    private static function get(int $id,bool $lock=false): ?array {global $wpdb;return self::row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('products').' WHERE id=%d'.($lock?' FOR UPDATE':''),$id)));}
    private static function sku(string $sku): ?array {global $wpdb;return self::row($wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('products').' WHERE sku=%s',$sku)));}
    private static function audit(string $action,int $id,array $detail): void {global $wpdb;if(false===$wpdb->insert(self::table('audit'),['actor'=>get_current_user_id(),'action'=>$action,'product_id'=>$id,'detail'=>wp_json_encode($detail),'created_at'=>current_time('mysql',true)])){throw new RuntimeException('Audit insert failed');}}
    public static function state($req): array {
        global $wpdb;$rows=$wpdb->get_results('SELECT * FROM '.self::table('products').((int)$req->get_param('before')>0?' WHERE id < '.(int)$req->get_param('before'):'').' ORDER BY id DESC LIMIT 5001');
        $logs=$wpdb->get_results('SELECT id,actor,action,product_id,detail,created_at FROM '.self::table('audit').' ORDER BY id DESC LIMIT 100',ARRAY_A);
        if(self::member145())$logs=[];foreach($logs as &$l){$l['detail']=json_decode($l['detail'],true);$u=get_userdata((int)$l['actor']);$l['actor_name']=$u?$u->display_name:'Tài khoản đã xóa';}unset($l);
        $products=array_map([self::class,'row'],array_slice($rows,0,5000));
        $pics=[];$links=[];$ids=[];
        foreach($products as &$item){
            $ids[]=(int)$item['id'];
            if(!empty($item['catalog_image_id'])){$pics[$item['id']]=wp_get_attachment_image_url((int)$item['catalog_image_id'],'medium')?:'';}
            if(!current_user_can('vlcrm_edit')){unset($item['dealer_price'],$item['source_values'],$item['field_sources']);}
        }unset($item);
        if($ids){foreach($wpdb->get_results('SELECT product_id,site_id,status FROM '.self::table('woo_links').' WHERE product_id IN ('.implode(',',$ids).')',ARRAY_A) as $link){$links[$link['product_id']][]=$link;}}
        if(!current_user_can('vlcrm_edit')){foreach($logs as &$log){$log['detail']=[];}unset($log);}
        return self::foundation_data($ids)+['pending_count'=>current_user_can('vlcrm_edit')?(int)$wpdb->get_var("SELECT COUNT(*) FROM ".self::table('product_proposals')." WHERE status='pending'"):0,'pics'=>(object)$pics,'linkMap'=>(object)$links,'product_total'=>(int)$wpdb->get_var('SELECT COUNT(*) FROM '.self::table('products')),'products'=>$products,'truncated'=>count($rows)>5000,'logs'=>$logs,'attention'=>$wpdb->get_results('SELECT * FROM '.self::table('attention')." ORDER BY CASE status WHEN 'pending' THEN 0 WHEN 'reviewed' THEN 1 ELSE 2 END,updated_at DESC,id DESC LIMIT 1000",ARRAY_A),'attention_total'=>(int)$wpdb->get_var('SELECT COUNT(*) FROM '.self::table('attention')." WHERE status='pending'"),'settings'=>self::public_settings(),'sources'=>self::public_sources(self::config()),'terms'=>array_values(self::config()['terms']),'config_revision'=>self::config()['revision']]+(current_user_can('vlcrm_settings')?['viettel_post'=>self::vtp_status(),'viettel_shipping'=>self::vtp_ship_public(true)]:[]);
    }
    private static function public_settings(): array {$s=self::config()['sources']['sheet-kumho']??[];return ['spreadsheet_id'=>$s['spreadsheet_id']??'','gid'=>$s['gid']??'','tab'=>$s['tab']??'','auth_mode'=>$s['auth_mode']??'public','service_email'=>$s['service_email']??'','has_credentials'=>!empty($s['credentials'])];}
    private static function write(array $p,int $id,int $version,string $action): array {
        global $wpdb;$p=VLCRM_Domain::validate($p);$before=$id?self::get($id):null;
        if($id){$changed=$wpdb->query($wpdb->prepare('UPDATE '.self::table('products').' SET sku=%s,payload=%s,version=version+1,updated_at=%s WHERE id=%d AND version=%d',$p['sku'],wp_json_encode($p),current_time('mysql',true),$id,$version));self::check($changed===1,'Sản phẩm đã được sửa ở phiên khác hoặc SKU bị trùng. Hãy tải lại.');}
        else {self::check(!self::sku($p['sku']),'SKU đã tồn tại.');self::check(false!==$wpdb->insert(self::table('products'),['sku'=>$p['sku'],'payload'=>wp_json_encode($p),'version'=>1,'updated_at'=>current_time('mysql',true)]),'Không tạo được sản phẩm; kiểm tra SKU.');$id=(int)$wpdb->insert_id;}
        self::audit($action,$id,['before'=>$before,'after'=>$p]);return self::get($id);
    }
    public static function save_product($req): array {
        global $wpdb;$body=$req->get_json_params();self::check(is_array($body)&&is_array($body['product']??null),'Thiếu dữ liệu sản phẩm.');self::check(strlen(wp_json_encode($body))<=200000,'Sản phẩm vượt giới hạn dữ liệu.');$in=$body['product'];$id=(int)($in['id']??0);
        $wpdb->query('START TRANSACTION');try{
            $config=self::lock_config();
            $draft=$body['draft_id']??'';
            if($draft){
                $q=self::proposal_row(self::proposal_id($draft),true);
                $stored=json_decode($q->payload??'[]',true);
                self::check(!$id&&$q&&$q->status==='pending'&&isset($stored['_rev'])&&$stored['_rev']===($body['draft_rev']??null),'Bản nháp đã thay đổi. Tải lại.');
                self::check(!isset($stored['private_cost'])||self::cost_access(),'Cần người có quyền giá nhập duyệt.');
            }
            $old=$id?self::get($id,true):null;self::check(!$id||$old!==null,'Không tìm thấy sản phẩm.');
            if(isset($in['catalog_image_id'])){$img=absint($in['catalog_image_id']);if($img!==(int)($old['catalog_image_id']??0)){self::check(current_user_can('upload_files')&&(!$img||(wp_attachment_is_image($img)&&current_user_can('read_post',$img))),'Ảnh không hợp lệ.');}$in['catalog_image_id']=$img;}
            $allowed=array_intersect_key($in,VLCRM_Domain::defaults());unset($allowed['source_values'],$allowed['field_sources']);$p=array_merge(VLCRM_Domain::defaults(),$old??[],$allowed);
            $p=self::product_refs($p,$old,$config);if(($p['primary_source_id']??'')!==($old['primary_source_id']??'')){self::check(!empty($body['confirm_source_change']),'Hãy xác nhận đổi nguồn chính.');$p['source_values']=[];}
            // Reset source values atomically only on an explicit lock -> source transition.
            foreach(['price_override'=>['dealer_price','retail_price'],'stock_override'=>['stock_mode','qty'],'application_override'=>['application_ref']] as $flag=>$fields){if(($p['primary_source_id']??'')===($old['primary_source_id']??'')&&!empty($old[$flag])&&empty($p[$flag])){foreach($fields as $f){if(array_key_exists($f,$old['source_values']??[])){$p[$f]=$old['source_values'][$f];}}}}
            $result=self::write($p,$id,(int)($in['version']??0),'product.save');self::save_specs($body,$result,$config);
            if($draft){
                self::check(1===$wpdb->update(self::table('product_proposals'),['status'=>'approved','reviewer'=>get_current_user_id(),'reviewed_at'=>current_time('mysql',true),'product_id'=>$result['id']],['id'=>$draft,'status'=>'pending']),'Không thể duyệt.');
                self::audit('product.proposal.approved',$result['id'],['proposal_id'=>$draft]);
            }
            $wpdb->query('COMMIT');return ['product'=>$result];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    public static function preview($req): array {
        $b=$req->get_json_params();self::check(is_array($b)&&is_array($b['matrix']??null),'Thiếu bảng dữ liệu.');self::check(strlen(wp_json_encode($b['matrix']))<=8*1024*1024,'Dữ liệu vượt 8 MB.');$source=self::source_context(VLCRM_Domain::text($b['source_id']??''));self::check($source['type']==='file','Chọn nguồn nhập file.');return self::build_preview($b['matrix'],$source['name'].' · '.VLCRM_Domain::text($b['source']??'File tải lên'),$source);
    }
    private static function build_preview(array $matrix,string $source,array $s,array $grants=[]): array {
        global $wpdb;$config=self::config();$revision=$config['revision'];self::check(($s['_config_revision']??'')===$revision,'Cấu hình đã đổi trong lúc đọc nguồn. Hãy đọc lại.');$mapping=self::incoming_map($matrix,$s,$config);
        if(!empty($mapping[2])&&empty($s['default_category_id']))$s['default_category_id']=$mapping[2];
        $parsed=VLCRM_Domain::parse($matrix,$mapping);
        if(isset($mapping[1]['cost']))foreach($parsed['errors'] as &$err){$err['raw']='';}unset($err);$entries=[];$proposed=[];$summary=['create'=>0,'update'=>0,'unchanged'=>0,'blocked'=>count($parsed['errors']),'attention'=>0,'skipped'=>$parsed['skipped']];
        foreach($parsed['items'] as $item){$raw=$item['product'];$old=self::sku($raw['sku']);if($old&&empty($item['name_supplied'])){unset($raw['name']);}if(isset($raw['stock_mode'])&&!array_key_exists('qty',$raw)){$raw['qty']=null;}$conflicts=[];$in=self::authorized_incoming($raw,$old,$s,$item['row'],$parsed['warnings'],$conflicts);
            $approved=[];foreach(($grants[$raw['sku']]??[]) as $field){self::check(is_string($field)&&isset($conflicts[$field]),'Trường cho phép không nằm trong xung đột nguồn.');$in[$field]=$raw[$field];$approved[]=$field;}
            // Stock is an atomic group: approve all conflicting stock fields together.
            $stockConflicts=array_intersect(['stock_mode','qty'],array_keys($conflicts));if(array_intersect($approved,['stock_mode','qty'])){self::check(!array_diff($stockConflicts,$approved),'Cần chọn đầy đủ các trường tồn kho đang xung đột.');}
            if($approved){$parsed['warnings']=array_values(array_filter($parsed['warnings'],static fn($w)=>!($w['row']===$item['row']&&in_array($w['field'],$approved,true)&&str_starts_with($w['message'],'Khác nguồn chính'))));}
            $in=self::map_terms($in,$old,$s,$config,$proposed,$item['row'],$parsed['warnings']);if(!$old){$in['primary_source_id']=$s['id'];}
            $next=VLCRM_Domain::merge($old??['stock_mode'=>'unknown'],$in);$next['field_sources']=$old['field_sources']??[];foreach($in as $field=>$value){if(in_array($field,['sku','primary_source_id'],true)){continue;}$prior=$next['field_sources'][$field]??null;if(!$prior||$prior['source_id']!==$s['id']||wp_json_encode($prior['value'])!==wp_json_encode($value)){$next['field_sources'][$field]=['source_id'=>$s['id'],'row'=>$item['row'],'actor'=>get_current_user_id(),'at'=>current_time('mysql',true),'value'=>$value];}}$changes=[];foreach($next as $k=>$v){if(in_array($k,['measurements','source_values','field_sources'],true)){continue;}if(wp_json_encode($old[$k]??null)!==wp_json_encode($v)){$changes[$k]=['before'=>$old[$k]??null,'after'=>$v];}}
            $supp=self::import_values($mapping,$matrix[$item['row']-1],$old,$next,$s,$config,$item['row'],$parsed['warnings'],$changes);
            $kind=$old?($changes?'update':'unchanged'):'create';$summary[$kind]++;$entries[]=['supplement'=>$supp,'row'=>$item['row'],'id'=>$old['id']??0,'version'=>$old['version']??0,'kind'=>$kind,'before'=>$old,'product'=>$next,'changes'=>$changes,'conflicts'=>$conflicts,'approved'=>$approved,'valid_fields'=>array_keys($in),'protected'=>array_keys(array_filter(['Giá riêng'=>$old['price_override']??false,'Kho riêng'=>$old['stock_override']??false,'Ứng dụng riêng'=>$old['application_override']??false]))];}
        $summary['attention']=count($parsed['warnings'])+count($parsed['errors']);$id=wp_generate_uuid4();$payload=['matrix'=>$matrix,'source_id'=>$s['id'],'config_revision'=>$revision,'proposed_terms'=>array_values($proposed),'entries'=>$entries,'errors'=>$parsed['errors'],'warnings'=>$parsed['warnings'],'parser_version'=>VLCRM_VERSION,'summary'=>$summary,'source'=>$source,'source_key'=>hash('sha256',$s['id']),'header_row'=>$parsed['header_row']];
        self::check(false!==$wpdb->insert(self::table('imports'),['id'=>$id,'actor'=>get_current_user_id(),'payload'=>wp_json_encode($payload),'created_at'=>current_time('mysql',true)]),'Không lưu được bản xem trước.');
        $wpdb->query('DELETE FROM '.self::table('imports')." WHERE applied_at IS NULL AND created_at < DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)");
        self::lock_read_stats($s['id'],'last_read',['at'=>current_time('mysql',true),'summary'=>$summary]);unset($payload['matrix']);return array_merge($payload,['id'=>$id]);
    }
    private static function lock_read_stats(string $id,string $key,array $value): void {
        global $wpdb;$wpdb->query('START TRANSACTION');try{$c=self::lock_config();if(isset($c['sources'][$id])){$c['sources'][$id][$key]=$value;self::put_stats($c);}$wpdb->query('COMMIT');}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function put_stats(array $c): void {global $wpdb;self::check(false!==$wpdb->update($wpdb->options,['option_value'=>maybe_serialize($c)],['option_name'=>'vlcrm_catalog_sources']),'Không lưu kết quả nguồn.');wp_cache_delete('vlcrm_catalog_sources','options');}
    public static function apply($req): array {
        global $wpdb;$b=$req->get_json_params();$id=sanitize_text_field($b['id']??'');$wpdb->query('START TRANSACTION');try{
            $config=self::lock_config();$batch=$wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('imports').' WHERE id=%s FOR UPDATE',$id));self::check($batch && (int)$batch->actor===get_current_user_id(),'Bản xem trước không tồn tại hoặc không thuộc tài khoản này.');
            self::check(!$batch->applied_at,'Bản nhập đã áp dụng.');self::check(strtotime($batch->created_at.' UTC')>time()-3600,'Bản xem trước hết hạn sau 60 phút; hãy đọc lại nguồn.');$p=json_decode($batch->payload,true);self::check(($p['parser_version']??'')===VLCRM_VERSION,'Plugin đã cập nhật. Hãy đọc và xem trước nguồn lại trước khi áp dụng.');
            self::check(($p['kind']??'product')==='product','Đây không phải bản nhập sản phẩm.');self::check(($p['config_revision']??'')===$config['revision'],'Cấu hình nguồn hoặc danh mục đã đổi. Hãy xem trước lại.');self::check(!empty($config['sources'][$p['source_id']]['active']),'Nguồn đã tạm ngưng.');if(!empty($p['proposed_terms'])){self::check(!empty($b['confirm_terms']),'Hãy xác nhận tạo danh mục/thương hiệu mới.');foreach($p['proposed_terms'] as $t){$config['terms'][$t['id']]=$t;}self::put_config($config);}
            foreach($p['entries'] as $entry){$current=$entry['id']?self::get((int)$entry['id'],true):null;self::check(!$entry['id']||($current && $current['version']===$entry['version']),'Có sản phẩm thay đổi sau khi xem trước. Hãy xem trước lại.');if(!$entry['id']){self::check(!self::sku($entry['product']['sku']),'SKU mới đã được tạo ở phiên khác. Hãy xem trước lại.');}
                // Also persist source snapshots on unchanged records, enabling a later override reset.
                if(!empty($entry['supplement'])||!$current||wp_json_encode(VLCRM_Domain::validate($current))!==wp_json_encode($entry['product'])){$saved=self::write($entry['product'],(int)$entry['id'],(int)$entry['version'],'import.product');
                if(!empty($entry['supplement'])) self::save_specs($entry['supplement']+['revision'=>$config['revision']],$saved,$config);}}
            self::save_attention($id,$p);$config['sources'][$p['source_id']]['last_apply']=['at'=>current_time('mysql',true),'summary'=>$p['summary']];self::put_stats($config);
            self::check(1===$wpdb->update(self::table('imports'),['applied_at'=>current_time('mysql',true)],['id'=>$id]),'Không đánh dấu được bản nhập.');self::audit('import.apply',0,['source'=>$p['source'],'summary'=>$p['summary'],'batch'=>$id,'source_id'=>$p['source_id'],'grants'=>array_map(static fn($e)=>['sku'=>$e['product']['sku'],'fields'=>$e['approved']],array_values(array_filter($p['entries'],static fn($e)=>!empty($e['approved']))))]);$wpdb->query('COMMIT');return ['summary'=>$p['summary']];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function save_attention(string $batch,array $p): void {
        global $wpdb;$table=self::table('attention');$now=current_time('mysql',true);$sourceKey=$p['source_key'];$current=[];
        $issues=array_merge(array_map(static fn($x)=>array_merge($x,['severity'=>'field']),$p['warnings']??[]),array_map(static fn($x)=>array_merge($x,['severity'=>'row']),$p['errors']??[]));
        foreach($issues as $issue){
            $sku=$issue['sku']??'';$field=$issue['field']??'product';$identity=$sku!==''?($sku.($issue['severity']==='row'?':row:'.$issue['row']:'')):('row:'.$issue['row'].':'.hash('sha256',$issue['raw']??''));$key=hash('sha256',$sourceKey.'|'.$identity.'|'.$field);$current[$key]=true;
            $existing=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE issue_key=%s FOR UPDATE",$key),ARRAY_A);
            $data=['source_key'=>$sourceKey,'batch_id'=>$batch,'source'=>wp_html_excerpt($p['source'],200,''),'source_row'=>(int)$issue['row'],'sku'=>substr($sku,0,100),'field_name'=>$field,'raw_value'=>$issue['raw']??'','message'=>$issue['message'],'severity'=>$issue['severity'],'status'=>'pending','actor'=>get_current_user_id(),'updated_at'=>$now];
            if($existing){if($existing['status']==='reviewed'&&$existing['raw_value']===$data['raw_value']&&$existing['message']===$data['message']){$data['status']='reviewed';}self::check(false!==$wpdb->update($table,$data,['id'=>(int)$existing['id']]),'Không cập nhật được mục chú ý.');}
            else{$data['issue_key']=$key;$data['created_at']=$now;self::check(false!==$wpdb->insert($table,$data),'Không lưu được mục chú ý.');}
        }
        foreach($p['entries'] as $entry){$sku=$entry['product']['sku'];$fields=array_merge($entry['valid_fields'],['product']);$existing=$wpdb->get_results($wpdb->prepare("SELECT id,issue_key,field_name FROM $table WHERE source_key=%s AND sku=%s AND status<>'resolved' FOR UPDATE",$sourceKey,$sku),ARRAY_A);
            foreach($existing as $issue){if(!isset($current[$issue['issue_key']])&&in_array($issue['field_name'],$fields,true)){self::check(false!==$wpdb->update($table,['status'=>'resolved','updated_at'=>$now],['id'=>(int)$issue['id']]),'Không đánh dấu được mục đã khắc phục.');}}
        }
    }
    public static function attention($req): array {
        global $wpdb;$id=(int)$req['id'];$body=$req->get_json_params();$status=$body['status']??'reviewed';self::check(in_array($status,['reviewed','pending'],true),'Trạng thái kiểm tra không hợp lệ.');$table=self::table('attention');
        $wpdb->query('START TRANSACTION');try{$issue=$wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d FOR UPDATE",$id),ARRAY_A);self::check((bool)$issue,'Không tìm thấy mục chú ý.');self::check($issue['status']!=='resolved','Mục đã được khắc phục bởi lần nhập sau.');self::check(false!==$wpdb->update($table,['status'=>$status,'updated_at'=>current_time('mysql',true)],['id'=>$id]),'Không lưu được trạng thái kiểm tra.');self::audit('attention.'.$status,0,['attention_id'=>$id,'sku'=>$issue['sku'],'message'=>$issue['message']]);$wpdb->query('COMMIT');return ['id'=>$id,'status'=>$status];}catch(Throwable $e){$wpdb->query('ROLLBACK');wp_cache_delete('vlcrm_catalog_sources','options');throw $e;}
    }
    private static function encrypt(string $raw): string {self::check(function_exists('openssl_encrypt'),'Máy chủ cần OpenSSL để lưu thông tin kết nối.');$iv=random_bytes(12);$tag='';$cipher=openssl_encrypt($raw,'aes-256-gcm',hash('sha256',wp_salt('auth'),true),OPENSSL_RAW_DATA,$iv,$tag);self::check($cipher!==false,'Không mã hóa được thông tin kết nối.');return base64_encode($iv.$tag.$cipher);}
    private static function credentials(array $s): array {$raw=base64_decode($s['credentials']??'',true);self::check($raw!==false&&strlen($raw)>28,'Chưa cấu hình tài khoản kết nối.');$text=openssl_decrypt(substr($raw,28),'aes-256-gcm',hash('sha256',wp_salt('auth'),true),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16));$d=json_decode((string)$text,true);self::check(is_array($d)&&!empty($d['private_key']),'Không đọc được khóa. Nếu đổi WordPress salts, hãy nhập lại JSON.');return $d;}
    public static function settings($req): array {throw new InvalidArgumentException('Hãy dùng mục Nguồn dữ liệu để cấu hình từng nguồn.');}
    private static function response($r): string {self::check(!is_wp_error($r),'Không kết nối được Google. Kiểm tra mạng máy chủ.');$code=wp_remote_retrieve_response_code($r);self::check($code===200,'Google trả mã '.$code.'. Kiểm tra quyền đọc bảng và tên tab.');$body=wp_remote_retrieve_body($r);self::check(strlen($body)<8*1024*1024,'Bảng vượt giới hạn 8 MB.');return $body;}
    private static function token(array $s): string {
        $cache_key='vlcrm_gt_'.hash('sha256',($s['credentials']??''));$cached=get_transient($cache_key);if($cached){return $cached;}$d=self::credentials($s);$enc=static fn($x)=>rtrim(strtr(base64_encode($x),'+/','-_'),'=');$now=time();$h=$enc(wp_json_encode(['alg'=>'RS256','typ'=>'JWT']));$p=$enc(wp_json_encode(['iss'=>$d['client_email'],'scope'=>'https://www.googleapis.com/auth/spreadsheets.readonly','aud'=>'https://oauth2.googleapis.com/token','iat'=>$now,'exp'=>$now+3600]));$sig='';self::check(openssl_sign($h.'.'.$p,$sig,$d['private_key'],OPENSSL_ALGO_SHA256),'Không ký được yêu cầu Google.');
        $body=self::response(wp_safe_remote_post('https://oauth2.googleapis.com/token',['timeout'=>25,'redirection'=>0,'limit_response_size'=>100000,'body'=>['grant_type'=>'urn:ietf:params:oauth:grant-type:jwt-bearer','assertion'=>$h.'.'.$p.'.'.$enc($sig)]]));$token=json_decode($body,true)['access_token']??'';self::check($token!=='','Google không cấp quyền đọc.');set_transient($cache_key,$token,3000);return $token;
    }
    public static function sheet($req): array {
        $b=$req->get_json_params();$s=self::source_context(VLCRM_Domain::text($b['source_id']??''));self::check($s['type']==='sheet','Chọn nguồn Google Sheets.');$base='https://docs.google.com/spreadsheets/d/'.rawurlencode($s['spreadsheet_id']);
        if($s['auth_mode']==='service'){$meta=json_decode(self::response(wp_safe_remote_get('https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($s['spreadsheet_id']).'?fields=sheets.properties',['timeout'=>30,'redirection'=>0,'limit_response_size'=>1000000,'headers'=>['Authorization'=>'Bearer '.self::token($s)]])),true);$title=null;foreach(($meta['sheets']??[]) as $tab){if((string)$tab['properties']['sheetId']===(string)$s['gid']){$title=$tab['properties']['title'];break;}}self::check($title!==null,'Không tìm thấy tab theo GID đã cấu hình.');$s['tab']=$title;$range="'".str_replace("'","''",$s['tab'])."'!A1:AZ5000";$url='https://sheets.googleapis.com/v4/spreadsheets/'.rawurlencode($s['spreadsheet_id']).'/values/'.rawurlencode($range).'?valueRenderOption=UNFORMATTED_VALUE';$body=self::response(wp_safe_remote_get($url,['timeout'=>30,'redirection'=>0,'limit_response_size'=>8*1024*1024,'headers'=>['Authorization'=>'Bearer '.self::token($s)]]));$matrix=json_decode($body,true)['values']??[];}
        else {$url=$base.'/export?format=csv&gid='.rawurlencode($s['gid']);$body=self::response(wp_safe_remote_get($url,['timeout'=>30,'redirection'=>3,'limit_response_size'=>8*1024*1024]));self::check(stripos(ltrim($body),'<!doctype')!==0&&stripos(ltrim($body),'<html')!==0,'Google trả trang đăng nhập; dùng Service Account hoặc import file.');$fp=fopen('php://temp','r+');fwrite($fp,preg_replace('/^\xEF\xBB\xBF/','',$body));rewind($fp);$matrix=[];while(($row=fgetcsv($fp,0,',','"','\\'))!==false){$matrix[]=$row;if(count($matrix)>5000){break;}}fclose($fp);}
        return self::build_preview($matrix,$s['name'].' · '.$s['tab'],$s);
    }
}
