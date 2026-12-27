<?php
declare(strict_types=1);
final class DatabaseController
{
 public function __construct(private AuthService $auth,private DatabaseService $db){}
 private function guard():void{if(!$this->auth->check())tms_redirect('/login');}
 public function index():void{$this->guard();
 try{$items=$this->db->all();$error=null;}catch(Throwable $e){$items=[];$error=$e->getMessage();}
 $modeFile=(getenv('HOME')?:'/data/data/com.termux/files/home').'/.tms-os/db-mode';
 $driver=is_file($modeFile)?trim((string)@file_get_contents($modeFile)):'mariadb';
 $driver=$driver==='sqlite'?'SQLite':'MariaDB';
 // Chuẩn hóa: trong SQLite mode, items là mảng có cấu trúc (name/source/path/site/size/mtime/tables);
 // MariaDB mode trả mảng tên thuần. View nhận cả hai dạng.
 $databases=[];
 foreach($items as $item){
   if(is_array($item)){
     $databases[]=['name'=>$item['name'],'source'=>$item['source'],'site'=>$item['site'],'size'=>$item['size'],'path'=>$item['path'],'rel_path'=>$item['rel_path'] ?? $item['path'],'mtime'=>$item['mtime'] ?? 0,'tables'=>$item['tables'] ?? null,'db_key'=>$item['db_key'] ?? (($item['source'] ?? '')==='website' ? 'w__'.($item['site'] ?? '').'__'.md5($item['path'] ?? '') : 'm__'.($item['name'] ?? ''))];
   }else{
     $databases[]=['name'=>(string)$item,'source'=>'managed','site'=>'','size'=>0,'path'=>'','rel_path'=>'','mtime'=>0,'tables'=>null,'db_key'=>'m__'.(string)$item];
   }
 }
 $sites=[];
 try{$sites=$this->db->siteNames();}catch(Throwable){}
 tms_view('databases.index',['databases'=>$databases,'sites'=>$sites,'error'=>$error,'flash'=>tms_pull_flash(),'csrf'=>tms_csrf_token(),'driver'=>$driver]);}
 public function create():void{$this->act(function(){ $site=(string)($_POST['site'] ?? ''); if($site!==''){$this->db->createForSite((string)$_POST['name'],$site);return;} $this->db->create((string)$_POST['name']); },'Đã tạo cơ sở dữ liệu.');}
 public function drop():void{
   $path=(string)($_POST['path'] ?? '');
   $this->act(function() use ($path){
     if($path !== ''){$this->db->dropByPath($path);return;}
     $this->db->drop((string)$_POST['name']);
   },'Đã xóa cơ sở dữ liệu (đã sao lưu trước khi xóa vào thư mục backups/database).');}
 public function export():void{
   $path=(string)($_POST['path'] ?? '');
   $this->act(function() use ($path){
     if($path !== ''){
       // File thuộc danh sách quét: xuất theo đường dẫn (service xác minh danh sách quét)
       $this->db->exportByPath($path);
       return;
     }
     $name=(string)$_POST['name'];
     $this->db->export($name);
   },'Đã sao lưu cơ sở dữ liệu vào thư mục backups/database.');}
 /** Xuất file SQL tải xuống trực tiếp. */
 public function download():void{
   $this->guard();
   if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/databases');}
   try{
     $path=(string)($_POST['path'] ?? '');
     $file=$path !== '' ? $this->db->exportByPath($path) : $this->db->export((string)$_POST['name']);
     header('Content-Type: application/sql; charset=utf-8');
     header('Content-Disposition: attachment; filename="'.basename($file).'"');
     header('Content-Length: '.(string)filesize($file));
     readfile($file);
   }catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect('/databases');}
 }
 public function import():void{
   $path=(string)($_POST['path'] ?? '');
   $this->act(function() use ($path){
     if($path !== ''){$this->db->importByPath($path,$_FILES['sql']??[]);return;}
     $this->db->import((string)$_POST['name'],$_FILES['sql']??[]);
   },'Đã nhập SQL (đã sao lưu trước khi nhập).');}
 /** Mang file SQLite từ website về thư mục quản lý của TMS OS. */
 public function adopt():void{
   $path=(string)($_POST['path'] ?? '');
   $this->act(fn()=>$this->db->moveToManaged($path),'Đã mang cơ sở dữ liệu về thư mục quản lý.');}
 private function act(callable $fn,string $msg):void{$this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/databases');}try{$fn();tms_flash('success',$msg);}catch(Throwable $e){tms_flash('error',$e->getMessage());}tms_redirect('/databases');}
}
