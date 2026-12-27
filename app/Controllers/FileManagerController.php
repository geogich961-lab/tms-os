<?php
declare(strict_types=1);
final class FileManagerController
{
    public function __construct(private AuthService $auth,private FileManagerService $files){}
    private function guard(): void { if(!$this->auth->check())tms_redirect('/login'); }
    public function index(): void { $this->guard();$root=(string)($_GET['root']??'websites');$path=(string)($_GET['path']??'');$q=trim((string)($_GET['q']??''));try{$listing=$this->files->browse($root,$path);if($q!=='')$listing['items']=$this->files->search($root,$path,$q);tms_view('files.index',['listing'=>$listing,'roots'=>$this->files->roots(),'query'=>$q,'trashCount'=>$this->files->trashCount(),'flash'=>tms_pull_flash(),'csrf'=>tms_csrf_token()]);}catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect('/files');}}
    public function editor(): void { $this->guard();$root=(string)($_GET['root']??'websites');$file=(string)($_GET['file']??'');try{$doc=$this->files->read($root,$file);tms_view('files.editor',['document'=>$doc,'root'=>$root,'cmMode'=>$this->editorMode($doc['name']??$file),'csrf'=>tms_csrf_token(),'flash'=>tms_pull_flash()]);}catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect('/files');}}
    private function editorMode(string $name): string { $ext=strtolower(pathinfo($name,PATHINFO_EXTENSION)); return match($ext){ 'php'=>'php','html','htm'=>'htmlmixed','css'=>'css','js'=>'javascript','json'=>'application/json','xml'=>'xml','sql'=>'text/x-sql','sh'=>'shell','yml','yaml'=>'yaml','md'=>'markdown',default=>'' }; }
    public function upload(): void { $this->mutate(function(){ $r=(string)($_POST['root']??'websites');$p=(string)($_POST['path']??'');$n=$this->files->upload($r,$p,$_FILES['upload']??[]);return ['Đã tải lên: '.$n,$r,$p];}); }
    public function uploadChunk(): void
    {
        $this->guard();
        if(!tms_verify_csrf($_POST['csrf']??null)){ $this->json(['ok'=>false,'message'=>'Phiên không hợp lệ.'],419); return; }
        try{
            $result=$this->files->uploadChunk((string)($_POST['root']??'websites'),(string)($_POST['path']??''),$_FILES['chunk']??[],(string)($_POST['upload_id']??''),(int)($_POST['chunk_index']??-1),(int)($_POST['total_chunks']??0),(string)($_POST['name']??''),(int)($_POST['total_size']??-1));
            $this->json(['ok'=>true]+$result);
        }catch(Throwable $e){ $this->json(['ok'=>false,'message'=>$e->getMessage()],400); }
    }
    public function completeUpload(): void
    {
        $this->guard();
        if(!tms_verify_csrf($_POST['csrf']??null)){ $this->json(['ok'=>false,'message'=>'Phiên không hợp lệ.'],419); return; }
        try{ $this->json(['ok'=>true]+$this->files->completeUpload((string)($_POST['upload_id']??''))); }
        catch(Throwable $e){ $this->json(['ok'=>false,'message'=>$e->getMessage()],400); }
    }
    public function create(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$p=(string)$_POST['path'];$this->files->create($r,$p,(string)$_POST['name'],(string)($_POST['kind']??'file')==='folder');return ['Đã tạo thành công.',$r,$p];}); }
    public function rename(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rel=(string)$_POST['relative'];$this->files->rename($r,$rel,(string)$_POST['new_name']);return ['Đã đổi tên.',$r,dirname($rel)==='.'?'':dirname($rel)];}); }
    public function delete(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rels=(array)($_POST['relatives']??[]); if(empty($rels))$rels[]=(string)($_POST['relative']??''); $n=$this->files->trashBatch($r,$rels); return ['Đã chuyển '.$n.' mục vào thùng rác.',$r,dirname($rels[0]??'')==='.'?'':dirname($rels[0]??'')];}); }
    public function archive(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rels=(array)($_POST['relatives']??[]); if(empty($rels))$rels[]=(string)($_POST['relative']??''); $n=$this->files->archiveBatch($r,$rels); return ['Đã tạo '.$n,$r,dirname($rels[0]??'')==='.'?'':dirname($rels[0]??'')];}); }
    public function extract(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rel=(string)$_POST['relative'];$this->files->extract($r,$rel);return ['Đã giải nén.',$r,dirname($rel)==='.'?'':dirname($rel)];}); }
    public function chmod(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rels=(array)($_POST['relatives']??[]); if(empty($rels))$rels[]=(string)($_POST['relative']??''); $rec=(string)($_POST['recursive']??'')==='1'; foreach($rels as $rel) if($rel!=='') $this->files->chmod($r,$rel,(string)$_POST['mode'],$rec); return ['Đã cập nhật quyền cho '.count($rels).' mục.',$r,dirname($rels[0]??'')==='.'?'':dirname($rels[0]??'')];}); }
    private function isDir(string $root,string $rel): bool { try{ $r=$this->files->browse($root,$rel); return $r['relative']===$rel && count($r['items'])>=0; }catch(Throwable $e){ return false; } }
    public function copy(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rels=(array)($_POST['relatives']??[]); if(empty($rels))$rels[]=(string)($_POST['relative']??''); $target=(string)($_POST['target_path']??''); $ovr=(string)($_POST['overwrite']??'')==='1'; foreach($rels as $rel) if($rel!=='') $this->files->copy($r,$rel,$target,$ovr); return ['Đã sao chép '.count($rels).' mục.',$r,dirname($rels[0]??'')==='.'?'':dirname($rels[0]??'')];}); }
    public function move(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rels=(array)($_POST['relatives']??[]); if(empty($rels))$rels[]=(string)($_POST['relative']??''); $dstRoot=(string)($_POST['target_root']??$r); $target=(string)($_POST['target_path']??''); foreach($rels as $rel){ if($rel==='')continue; if($dstRoot!==$r) $this->files->moveBetweenRoots($r,$rel,$dstRoot,$target); else $this->files->move($r,$rel,$target); } return ['Đã di chuyển '.count($rels).' mục.',$dstRoot,$target];}); }
    public function perms(): void { $this->guard();$r=(string)($_GET['root']??'websites');$rel=(string)($_GET['relative']??'');try{$p=$this->files->permissions($r,$rel);tms_view('files.perms',['root'=>$r,'relative'=>$rel,'perms'=>$p,'csrf'=>tms_csrf_token(),'flash'=>tms_pull_flash()]);}catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect(tms_url('/files',['root'=>$r,'path'=>dirname($rel)==='.'?'':dirname($rel)]));} }
    public function applyPerms(): void { $this->mutate(function(){ $r=(string)$_POST['root'];$rel=(string)$_POST['relative'];$rec=(string)($_POST['recursive']??'')==='1'; $this->files->chmod($r,$rel,(string)$_POST['mode'],$rec); return ['Đã cập nhật quyền.',$r,dirname($rel)==='.'?'':dirname($rel)];}); }
    public function save(): void { $this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/files');}$r=(string)$_POST['root'];$f=(string)$_POST['file'];try{$this->files->save($r,$f,(string)($_POST['content']??''));tms_flash('success','Đã lưu tệp.');}catch(Throwable $e){tms_flash('error',$e->getMessage());}tms_redirect(tms_url('/files/editor',['root'=>$r,'file'=>$f])); }
    public function download(): void { $this->guard();try{$d=$this->files->download((string)($_GET['root']??'websites'),(string)($_GET['file']??''));header('Content-Type: '.$d['mime']);header('Content-Length: '.$d['size']);header('Content-Disposition: attachment; filename="'.rawurlencode($d['name']).'"');readfile($d['path']);exit;}catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect('/files');}}
    public function preview(): void { $this->guard();try{$p=$this->files->preview((string)($_GET['root']??'websites'),(string)($_GET['file']??''));header('Content-Type: '.$p['mime']);header('Content-Length: '.$p['send_size']);header('Content-Disposition: inline; filename="'.rawurlencode($p['name']).'"');header('X-Content-Type-Options: nosniff');header("Content-Security-Policy: default-src 'none'; sandbox");header('X-TMS-Preview-Kind: '.$p['kind']);header('X-TMS-Preview-Truncated: '.($p['truncated']?'1':'0'));header('X-TMS-Preview-Total: '.$p['size']);$fh=fopen($p['path'],'rb');if($fh){$left=$p['send_size'];while($left>0&&!feof($fh)){$chunk=fread($fh,min(65536,$left));if($chunk===false||$chunk==='')break;echo $chunk;$left-=strlen($chunk);}fclose($fh);}exit;}catch(Throwable $e){http_response_code(404);header('Content-Type: text/plain; charset=UTF-8');echo 'Không thể xem trước: '.$e->getMessage();exit;}}
    public function trashList(): void { $this->guard();try{tms_view('files.trash',['items'=>$this->files->listTrash(),'csrf'=>tms_csrf_token(),'flash'=>tms_pull_flash()]);}catch(Throwable $e){tms_flash('error',$e->getMessage());tms_redirect('/files');}}
    public function trashRestore(): void { $this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/files/trash');}try{$n=$this->files->restoreTrash((string)($_POST['id']??''));tms_flash('success','Đã khôi phục: '.$n);}catch(Throwable $e){tms_flash('error',$e->getMessage());}tms_redirect('/files/trash'); }
    public function trashDelete(): void { $this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/files/trash');}try{$this->files->deleteTrashItem((string)($_POST['id']??''));tms_flash('success','Đã xóa vĩnh viễn.');}catch(Throwable $e){tms_flash('error',$e->getMessage());}tms_redirect('/files/trash'); }
    public function trashEmpty(): void { $this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/files/trash');}try{$n=$this->files->emptyTrash();tms_flash('success','Đã dọn sạch thùng rác ('.$n.' mục).');}catch(Throwable $e){tms_flash('error',$e->getMessage());}tms_redirect('/files/trash'); }
    public function dirSize(): void { $this->guard(); try{ $this->json(['ok'=>true]+$this->files->dirSize((string)($_GET['root']??'websites'),(string)($_GET['relative']??''))); }catch(Throwable $e){ $this->json(['ok'=>false,'message'=>$e->getMessage()],400); } }
    public function properties(): void { $this->guard(); try{ $this->json(['ok'=>true,'properties'=>$this->files->properties((string)($_GET['root']??'websites'),(string)($_GET['relative']??''))]); }catch(Throwable $e){ $this->json(['ok'=>false,'message'=>$e->getMessage()],400); } }
    public function downloadBatch(): void
    {
        $this->guard();
        if(!tms_verify_csrf($_POST['csrf']??null)){ tms_flash('error','Phiên không hợp lệ.'); tms_redirect('/files'); }
        try{
            $d=$this->files->downloadBatch((string)($_POST['root']??'websites'),(array)($_POST['relatives']??[]));
            header('Content-Type: application/zip'); header('Content-Length: '.$d['size']);
            header('Content-Disposition: attachment; filename="'.rawurlencode($d['name']).'"');
            readfile($d['path']); @unlink($d['path']); exit;
        }catch(Throwable $e){ tms_flash('error',$e->getMessage()); tms_redirect('/files'); }
    }
    public function remoteDownload(): void
    {
        $this->guard();
        if(!tms_verify_csrf($_POST['csrf']??null)){ $this->json(['ok'=>false,'message'=>'Phiên không hợp lệ.'],419); return; }
        try{
            $result=$this->files->remoteDownload((string)($_POST['root']??'websites'),(string)($_POST['path']??''),(string)($_POST['url']??''));
            $this->json(['ok'=>true]+$result);
        }catch(Throwable $e){ $this->json(['ok'=>false,'message'=>$e->getMessage()],400); }
    }
    private function json(array $payload,int $status=200): void { http_response_code($status); header('Content-Type: application/json; charset=UTF-8'); echo json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES); }
    private function mutate(callable $cb): void { $this->guard();if(!tms_verify_csrf($_POST['csrf']??null)){tms_flash('error','Phiên không hợp lệ.');tms_redirect('/files');}try{[$m,$r,$p]=$cb();tms_flash('success',$m);}catch(Throwable $e){$r=(string)($_POST['root']??'websites');$p=(string)($_POST['path']??'');tms_flash('error',$e->getMessage());}tms_redirect(tms_url('/files',['root'=>$r,'path'=>$p])); }
}

