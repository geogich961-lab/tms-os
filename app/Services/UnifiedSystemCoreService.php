<?php
declare(strict_types=1);

/**
 * TMS OS V13 Unified Core
 * Single source of truth for service discovery, status, PID, metrics and versions.
 */
final class UnifiedSystemCoreService
{
    private string $home;
    private string $prefix;
    private string $coreScript;

    public function __construct()
    {
        $this->home=getenv('HOME')?:'/data/data/com.termux/files/home';
        $this->prefix=getenv('PREFIX')?:'/data/data/com.termux/files/usr';
        $this->coreScript=$this->home.'/tms-os/scripts/tms-service-core.sh';
    }

    public function definitions(): array
    {
        // V14.0.3: MariaDB chỉ xuất hiện trong danh sách dịch vụ khi chế độ database là mariadb.
        $defs = [
            'nginx'=>['name'=>'Nginx','process'=>'nginx','version'=>'nginx -v','log'=>$this->home.'/logs/services/nginx.log'],
            'php'=>['name'=>'PHP Engine','process'=>'php-fpm','version'=>'php -r '.escapeshellarg('echo PHP_VERSION;'),'log'=>$this->home.'/logs/services/php-engine.log'],
            'ssh'=>['name'=>'OpenSSH','process'=>'sshd','version'=>'ssh -V','log'=>$this->home.'/logs/services/sshd.log'],
            'redis'=>['name'=>'Redis','process'=>'redis-server','version'=>'redis-server --version','log'=>$this->home.'/logs/services/redis.log'],
        ];
        $modeFile = $this->home . '/.tms-os/db-mode';
        $dbMode = is_file($modeFile) ? trim((string)@file_get_contents($modeFile)) : 'mariadb';
        if ($dbMode === 'mariadb') {
            $defs['mariadb'] = ['name'=>'MariaDB','process'=>'mariadbd','version'=>'mariadb --version','log'=>$this->home.'/logs/services/mariadb.log'];
        }
        return $defs;
    }

    public function all(bool $withVersion=true): array
    {
        // V17.1.17: cache 5 giây + một lần gọi snapshot gộp. Trước đây mỗi
        // trang gọi script kiểm tra tuần tự 12-15 lần (installed/status/pid
        // từng dịch vụ), đo thực tế trên Xperia tốn ~2,5 giây cho riêng
        // trạng thái dịch vụ của Dashboard. Cache bị xóa ngay khi có thao
        // tác start/stop/restart qua core() nên trạng thái sau thao tác
        // không bị trễ.
        $cached=$this->readStatusCache($withVersion);
        if($cached!==null)return $cached;
        $defs=$this->definitions();
        $snapshot=$this->snapshot();
        $result=[];
        foreach($defs as $id=>$def){
            if($snapshot===null||!isset($snapshot[$id])){
                $result[$id]=$this->service($id,$withVersion);
                continue;
            }
            $installed=$snapshot[$id]['installed'];
            $running=$installed&&$snapshot[$id]['running'];
            $pid=$running?$snapshot[$id]['pid']:0;
            $metrics=$pid>0?$this->metrics($pid):['memory_mb'=>0.0,'threads'=>0,'uptime'=>'—'];
            $version='Không xác định';
            if($withVersion&&$installed){$r=$this->run($def['version'],4);$text=preg_replace('/\s+/',' ',trim($r['output']));if($text!=='')$version=mb_substr($text,0,100);}
            $result[$id]=array_merge([
                'id'=>$id,'name'=>$def['name'],'installed'=>$installed,'running'=>$running,'pid'=>$pid,
                'version'=>$version,'log'=>$def['log'],
            ],$metrics);
        }
        $this->writeStatusCache($withVersion,$result);
        return $result;
    }

    /** Một lần gọi tms-service-core.sh lấy trạng thái mọi dịch vụ. */
    private function snapshot(): ?array
    {
        $r=$this->core('all','snapshot');
        if($r['code']!==0||trim($r['output'])==='')return null;
        $out=[];
        foreach(preg_split('/\R/',trim($r['output']))?:[] as $line){
            $parts=explode('|',trim($line));
            if(count($parts)!==4)continue;
            [$id,$installed,$running,$pid]=$parts;
            $out[$id]=['installed'=>$installed==='1','running'=>$running==='1','pid'=>preg_match('/^\d+$/',$pid)?(int)$pid:0];
        }
        return $out===[]?null:$out;
    }

    private function statusCacheFile(): string
    {
        return $this->home.'/.tms-os/service-status-cache.json';
    }

    private function readStatusCache(bool $withVersion): ?array
    {
        $file=$this->statusCacheFile();
        if(!is_file($file)||time()-(int)@filemtime($file)>5)return null;
        $data=@json_decode((string)@file_get_contents($file),true);
        if(!is_array($data)||($data['withVersion']??null)!==$withVersion||!is_array($data['data']??null))return null;
        // Danh mục dịch vụ có thể đổi theo db-mode; cache thiếu/thừa mục
        // so với definitions hiện tại thì bỏ qua, đo lại từ đầu.
        if(array_keys($data['data'])!==array_keys($this->definitions()))return null;
        return $data['data'];
    }

    private function writeStatusCache(bool $withVersion,array $result): void
    {
        $file=$this->statusCacheFile();
        @mkdir(dirname($file),0700,true);
        @file_put_contents($file,json_encode(['withVersion'=>$withVersion,'data'=>$result],JSON_UNESCAPED_UNICODE|JSON_PRESERVE_ZERO_FRACTION),LOCK_EX);
        @chmod($file,0600);
    }

    private function clearStatusCache(): void
    {
        @unlink($this->statusCacheFile());
    }

    public function service(string $id,bool $withVersion=true): array
    {
        $defs=$this->definitions();
        if(!isset($defs[$id]))throw new InvalidArgumentException('Dịch vụ không hợp lệ.');
        $installed=$this->core($id,'installed')['code']===0;
        $running=$installed && $this->core($id,'status')['code']===0;
        $pid=0;
        if($running){$raw=trim($this->core($id,'pid')['output']);if(preg_match('/^\d+$/',$raw))$pid=(int)$raw;}
        $metrics=$pid>0?$this->metrics($pid):['memory_mb'=>0.0,'threads'=>0,'uptime'=>'—'];
        $version='Không xác định';
        if($withVersion&&$installed){$r=$this->run($defs[$id]['version'],4);$text=preg_replace('/\s+/',' ',trim($r['output']));if($text!=='')$version=mb_substr($text,0,100);}
        return array_merge([
            'id'=>$id,'name'=>$defs[$id]['name'],'installed'=>$installed,'running'=>$running,'pid'=>$pid,
            'version'=>$version,'log'=>$defs[$id]['log'],
        ],$metrics);
    }

    public function summary(): array
    {
        $all=$this->all(false);$installed=0;$running=0;
        foreach($all as $item){if($item['installed'])$installed++;if($item['running'])$running++;}
        return ['services'=>$all,'total'=>count($all),'installed'=>$installed,'running'=>$running,'stopped'=>max(0,$installed-$running)];
    }

    public function isRunning(string $id): bool{return $this->service($id,false)['running'];}
    public function pid(string $id): int{return $this->service($id,false)['pid'];}

    public function core(string $id,string $action): array
    {
        if(!is_file($this->coreScript))return ['code'=>127,'output'=>'Không tìm thấy Unified Service Core.','timed_out'=>false];
        $timeout=in_array($action,['status','pid','installed','snapshot'],true)?5:40;
        $result=$this->run('bash '.escapeshellarg($this->coreScript).' '.escapeshellarg($id).' '.escapeshellarg($action),$timeout);
        if(in_array($action,['start','stop','restart'],true))$this->clearStatusCache();
        return $result;
    }

    public function run(string $command,int $timeout=8): array
    {
        $process=@proc_open(['bash','-lc',$command],[1=>['pipe','w'],2=>['pipe','w']],$pipes);
        if(!is_resource($process))return ['code'=>127,'output'=>'Không thể khởi chạy lệnh.','timed_out'=>false];
        stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);$start=microtime(true);$output='';$timed=false;$exit=null;
        while(true){$output.=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);$s=proc_get_status($process);if(!$s['running']){$exit=(int)$s['exitcode'];break;}if(microtime(true)-$start>$timeout){$timed=true;proc_terminate($process,15);usleep(200000);$s=proc_get_status($process);if($s['running'])proc_terminate($process,9);break;}usleep(10000) /* V17.1.17: poll 10ms, tránh làm tròn mỗi lệnh lên ~200ms */;}
        $output.=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$closed=proc_close($process);
        return ['code'=>$exit!==null?$exit:$closed,'output'=>trim($output),'timed_out'=>$timed];
    }

    private function metrics(int $pid): array
    {
        $status=@file('/proc/'.$pid.'/status',FILE_IGNORE_NEW_LINES)?:[];$memoryKb=0;$threads=0;
        foreach($status as $line){if(str_starts_with($line,'VmRSS:'))$memoryKb=(int)filter_var($line,FILTER_SANITIZE_NUMBER_INT);elseif(str_starts_with($line,'Threads:'))$threads=(int)filter_var($line,FILTER_SANITIZE_NUMBER_INT);}
        $uptime='—';$stat=@file_get_contents('/proc/'.$pid.'/stat');$sys=(float)trim((string)@file_get_contents('/proc/uptime'));
        if(is_string($stat)&&$stat!==''&&$sys>0){$parts=preg_split('/\s+/',trim($stat));$ticks=(int)($parts[21]??0);$hz=100;$seconds=max(0,(int)($sys-($ticks/$hz)));$uptime=$this->formatDuration($seconds);}
        return ['memory_mb'=>round($memoryKb/1024,1),'threads'=>$threads,'uptime'=>$uptime];
    }

    private function formatDuration(int $s): string
    { $d=intdiv($s,86400);$h=intdiv($s%86400,3600);$m=intdiv($s%3600,60);return $d>0?"{$d} ngày {$h} giờ":($h>0?"{$h} giờ {$m} phút":"{$m} phút"); }
}
