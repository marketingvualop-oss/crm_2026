<?php
if (!defined('ABSPATH')) { exit; }

trait VLCRM_Product_Proposals {
    private static function proposals_install(): void {
        global $wpdb;
        $charset = $wpdb->get_charset_collate();
        dbDelta('CREATE TABLE '.self::table('product_proposals')." (
id varchar(36) NOT NULL,
payload text NOT NULL,
status varchar(16) NOT NULL DEFAULT 'pending',
product_id bigint unsigned NOT NULL DEFAULT 0,
actor bigint unsigned NOT NULL,
reviewer bigint unsigned NOT NULL DEFAULT 0,
reason varchar(500) NOT NULL DEFAULT '',
created_at datetime NOT NULL,
reviewed_at datetime DEFAULT NULL,
PRIMARY KEY  (id),
KEY status_created (status,created_at)
) ENGINE=InnoDB $charset;");
    }

    private static function proposal_id($id): string {
        self::check(is_string($id) && (bool)preg_match('/^[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}$/D',$id),'Mã đề xuất sản phẩm không hợp lệ.');
        return $id;
    }

    private static function proposal_row(string $id, bool $lock=false) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare('SELECT * FROM '.self::table('product_proposals').' WHERE id=%s'.($lock?' FOR UPDATE':''),$id));
    }

    private static function proposal_fields($raw): array {
        self::check(is_array($raw),'Thiếu thông tin sản phẩm đề xuất.');
        $data=[];
        foreach(['name'=>250,'brand'=>100,'size'=>100,'tread'=>100,'sku'=>100] as $k=>$len){
            $v=$raw[$k]??'';
            self::check(is_string($v),'Thông tin sản phẩm không hợp lệ.');
            $v=VLCRM_Domain::text($v); self::check(strlen($v)<=$len*3,'Thông tin sản phẩm quá dài.');
            $data[$k]=$v;
        }
        $data['sku']=strtoupper($data['sku']);
        self::check($data['name']!=='','Nhập tên sản phẩm.');
        self::check($data['sku']===''||preg_match('/^[A-Z0-9][A-Z0-9_.-]{1,99}$/D',$data['sku']),'SKU cần 2–100 ký tự: chữ, số, dấu -, _ hoặc .');
        return $data;
    }

    public static function proposal_create($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        $id=self::proposal_id($b['id']??null);
        $data=self::proposal_fields($b['product']??null);
        $actor=get_current_user_id();
        $wpdb->query('START TRANSACTION');
        try {
            self::lock_config();
            $old=self::proposal_row($id,true);
            if($old){
                self::check((int)$old->actor===$actor && json_decode($old->payload,true)===$data,'Đề xuất đã tồn tại với nội dung khác.');
                $wpdb->query('COMMIT');
                return ['id'=>$id,'product'=>$data,'status'=>$old->status];
            }
            if($data['sku']!==''){
                self::check(!self::sku($data['sku']),'SKU đã có trong danh mục. Hãy chọn sản phẩm đó hoặc sửa SKU đề xuất.');
            }
            self::check(false!==$wpdb->insert(self::table('product_proposals'),[
                'id'=>$id,'payload'=>wp_json_encode($data),'status'=>'pending','actor'=>$actor,'created_at'=>current_time('mysql',true)
            ]),'Không lưu được đề xuất sản phẩm.');
            self::audit('product.proposal.create',0,['proposal_id'=>$id,'name'=>$data['name'],'sku'=>$data['sku']]);
            $wpdb->query('COMMIT');
            return ['id'=>$id,'product'=>$data,'status'=>'pending'];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }

    private static function project_proposal_lines(array $o, bool $strict=false): array {
        global $wpdb;
        // The product association is resolved by the proposal ID. Prices, names and SKUs on invoices remain snapshots.
        static $known=[];
        foreach($o['items']??[] as $i=>$line){
            if(!array_key_exists('proposal_id',$line)||$line['proposal_id']==='')continue;
            $id=self::proposal_id($line['proposal_id']);
            if(!array_key_exists($id,$known)||$strict){
                $known[$id]=$wpdb->get_row($wpdb->prepare('SELECT q.status,q.product_id,p.sku AS catalog_sku FROM '.self::table('product_proposals').' q LEFT JOIN '.self::table('products').' p ON p.id=q.product_id WHERE q.id=%s',$id));
            }
            $p=$known[$id];
            if($strict)self::check($p!==null,'Không tìm thấy đề xuất sản phẩm. Hãy chọn lại dòng hàng.');
            $o['items'][$i]['proposal_status']=$p->status??'missing';
            $o['items'][$i]['product_id']=isset($p->catalog_sku)?(int)$p->product_id:null;
            $o['items'][$i]['catalog_sku']=$p->catalog_sku??'';
        }
        return $o;
    }


    public static function product_history($req): array {
        global $wpdb;
        $id=absint($req->get_param('id'));
        self::check($id>0,'Thiếu mã sản phẩm.');
        $rows=$wpdb->get_results($wpdb->prepare('SELECT actor,action,detail,created_at FROM '.self::table('audit').' WHERE product_id=%d ORDER BY id DESC LIMIT 100',$id),ARRAY_A);
        foreach($rows as &$row){
            $row['actor_name']=get_userdata($row['actor'])->display_name??'Hệ thống';
            $d=json_decode($row['detail'],true);unset($row['detail']);
            foreach(($d['after']??[]) as $k=>$v){
                $old=$d['before'][$k]??null;
                if($v!==$old&&is_scalar($old??'')&&is_scalar($v??'')&&array_key_exists($k,VLCRM_Domain::defaults()))$row['changes'][$k]=[$old,$v];
            }
        }
        return ['items'=>$rows];
    }
    public static function catalog_draft($req): array {
        global $wpdb;
        $b=$req->get_json_params();
        $p=$b['product']??[];
        self::check(is_array($p)&&empty($p['id']),'Chỉ lưu nháp sản phẩm mới.');
        $data=self::proposal_fields($p);
        foreach($p as $k=>$v){
            if((array_key_exists($k,VLCRM_Domain::defaults())||preg_match('/^attr_[a-z0-9_]{1,40}$/D',$k))&&is_scalar($v)&&!in_array($k,['field_sources','source_values','id','version'],true)){
                $data[$k]??=is_string($v)?sanitize_textarea_field($v):$v;
            }
        }
        if(self::cost_access()&&is_numeric($p['private_cost']??null)){
            $data['private_cost']=$p['private_cost'];$data['_lock']=!empty($p['_lock']);
        }
        $data['_rev']=wp_generate_uuid4();
        $json=wp_json_encode($data);
        self::check($json&&strlen($json)<64000,'Bản nháp quá dài.');
        $id=empty($b['id'])?wp_generate_uuid4():self::proposal_id($b['id']);
        $wpdb->query('START TRANSACTION');
        try{
            if(empty($b['id'])){
                $ok=$wpdb->insert(self::table('product_proposals'),['id'=>$id,'actor'=>get_current_user_id(),'created_at'=>current_time('mysql',true),'payload'=>$json,'status'=>'pending']);
            }else{
                $row=self::proposal_row($id,true);
                $old=json_decode($row->payload??'[]',true);
                self::check($row&&$row->status==='pending'&&isset($old['_rev'])&&$old['_rev']===($b['rev']??null),'Bản nháp đã thay đổi.');
                self::check(!isset($old['private_cost'])||self::cost_access(),'Cần quyền giá nhập.');
                $ok=$wpdb->update(self::table('product_proposals'),['payload'=>$json],['id'=>$id]);
            }
            self::check($ok===1,'Không lưu được bản nháp.');
            self::audit('product.draft',0,['proposal_id'=>$id]);
            $wpdb->query('COMMIT');return ['id'=>$id];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
    public static function proposals_list($req): array {
        global $wpdb;
        $status=$req->get_param('status')??'pending';$page=max(1,min(1000,(int)$req->get_param('pg')));
        self::check(in_array($status,['pending','approved','linked','rejected'],true),'Trạng thái đề xuất không hợp lệ.');
        $rows=$wpdb->get_results($wpdb->prepare('SELECT * FROM '.self::table('product_proposals').' WHERE status=%s ORDER BY created_at DESC,id DESC LIMIT 31 OFFSET %d',$status,($page-1)*30));
        return ['items'=>array_map(static function($r){
            $user=get_userdata((int)$r->actor);
            return ['id'=>$r->id,'product'=>array_diff_key(json_decode($r->payload,true),self::cost_access()?[]:['private_cost'=>1,'_lock'=>1]),'status'=>$r->status,'actor_name'=>$user?$user->display_name:'Tài khoản đã xóa','created_at'=>$r->created_at,'reason'=>$r->reason,'product_id'=>(int)$r->product_id];
        },array_slice($rows,0,30)),'more'=>count($rows)>30];
    }

    public static function proposal_orders($req): array {
        global $wpdb;
        $id=self::proposal_id($req['id']);
        $before=max(0,(int)$req->get_param('before'));
        // Locate the exact JSON key/value; projection does not rewrite old order rows.
        $pattern='%'.$wpdb->esc_like('"proposal_id":"'.$id.'"').'%';
        $rows=$before
            ?$wpdb->get_results($wpdb->prepare('SELECT id,code FROM '.self::table('orders').' WHERE id<%d AND payload LIKE %s ORDER BY id DESC LIMIT 31',$before,$pattern))
            :$wpdb->get_results($wpdb->prepare('SELECT id,code FROM '.self::table('orders').' WHERE payload LIKE %s ORDER BY id DESC LIMIT 31',$pattern));
        return ['orders'=>array_slice($rows,0,30),'next_before'=>count($rows)>30?(int)$rows[29]->id:null];
    }

    public static function proposal_review($req): array {
        global $wpdb;
        $b=$req->get_json_params();$id=self::proposal_id($b['id']??null);$action=$b['action']??'';
        $wpdb->query('START TRANSACTION');
        try{
            $config=self::lock_config();$row=self::proposal_row($id,true);
            self::check($row&&$row->status==='pending','Đề xuất đã được xử lý hoặc không tồn tại. Tải lại danh sách.');
            $productId=0;$reason='';
            if($action==='approve'){self::check(!isset(json_decode($row->payload,true)['_rev']),'Mở bản nháp đầy đủ để duyệt.');
                $input=$b['product']??null;$data=self::proposal_fields($input);
                $p=array_merge(VLCRM_Domain::defaults(),$data,['stock_mode'=>'unknown']);
                foreach(['brand_id','category_id'] as $k){self::check(is_string($input[$k]??''),'Danh mục/thương hiệu không hợp lệ.');$p[$k]=VLCRM_Domain::text($input[$k]??'');}
                $p=self::product_refs($p,null,$config);
                $p=self::write($p,0,0,'product.proposal.approve');
                $productId=$p['id'];$status='approved';
            }elseif($action==='link'){
                $p=self::sku(strtoupper(VLCRM_Domain::text($b['sku']??'')));
                self::check($p!==null,'Không tìm thấy SKU trong danh mục. Kiểm tra lại mã chính xác.');
                $productId=$p['id'];$status='linked';
            }else{
                self::check($action==='reject'&&is_string($b['reason']??null),'Thao tác duyệt không hợp lệ.');
                $reason=VLCRM_Domain::text($b['reason']);
                self::check($reason!==''&&strlen($reason)<=500,'Nhập lý do từ chối (tối đa 500 byte).');$status='rejected';
            }
            self::check(1===$wpdb->update(self::table('product_proposals'),[
                'status'=>$status,'product_id'=>$productId,'reviewer'=>get_current_user_id(),'reason'=>$reason,'reviewed_at'=>current_time('mysql',true)
            ],['id'=>$id,'status'=>'pending']),'Không lưu được kết quả duyệt.');
            self::audit('product.proposal.'.$status,$productId,['proposal_id'=>$id,'reason'=>$reason]);
            $wpdb->query('COMMIT');
            return ['id'=>$id,'status'=>$status,'product_id'=>$productId];
        }catch(Throwable $e){$wpdb->query('ROLLBACK');throw $e;}
    }
}
