<?php
$title = 'Tổng quan · TMS OS';
$showShell = true;
$time = (string)($metrics['time'] ?? 'Không rõ');
$cpuPercent = isset($metrics['cpu_percent']) && is_numeric($metrics['cpu_percent']) ? max(0, min(100, (int)$metrics['cpu_percent'])) : null;
$cpuCores = max(1, (int)($metrics['cpu_cores'] ?? 1));
$memoryPercent = (int)($metrics['memory_percent'] ?? 0);
$memoryUsed = (int)($metrics['memory_used_mb'] ?? 0);
$memoryTotal = (int)($metrics['memory_total_mb'] ?? 0);
$storagePercent = (int)($metrics['storage_percent'] ?? 0);
$storageUsed = (float)($metrics['storage_used_gb'] ?? 0);
$storageTotal = (float)($metrics['storage_total_gb'] ?? 0);
$load1 = (float)($metrics['load_1m'] ?? 0);
$load5 = (float)($metrics['load_5m'] ?? 0);
$load15 = (float)($metrics['load_15m'] ?? 0);
$loadRatio = max(0.0, min(1.0, $load1 / $cpuCores));
$dialAngle = -135 + 270 * $loadRatio;
$dialArc = 490 * 0.75 * $loadRatio;
$loadLabel = $loadRatio < 0.5 ? 'Ổn định' : ($loadRatio < 0.85 ? 'Đang bận' : 'Tải cao');
$uptime = (string)($metrics['uptime'] ?? 'Không rõ');
$architecture = (string)($metrics['architecture'] ?? 'Không rõ');
$phpVersion = (string)($metrics['php_version'] ?? PHP_VERSION);
$lanIp = (string)($network['lan_ip'] ?? 'Không phát hiện');
$battery = is_array($battery ?? null) ? $battery : [];
$batteryPercent = isset($battery['percentage']) && is_numeric($battery['percentage']) ? max(0, min(100, (int)$battery['percentage'])) : null;
$batteryDetail = (string)($battery['detail_label'] ?? 'Không đọc được dữ liệu pin');
require dirname(__DIR__) . '/layouts/header.php';
?>
<div class="page-head"><div><p class="eyebrow">Tổng quan hệ thống</p><h1>Tổng quan</h1><p class="page-subtitle"><?=tms_h((string)($metrics['hostname'] ?? 'Thiết bị'))?> · <?=tms_h($architecture)?> · PHP <?=tms_h($phpVersion)?></p></div><span class="page-time badge"><?=tms_h($time)?></span></div>
<?php if (!empty($flash)): ?><div class="alert <?=($flash['type']??'')==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden><?=nl2br(tms_h((string)($flash['message']??'')))?></div><?php endif; ?>
<section class="metric-grid stats">
 <article class="metric-card stat"><span class="stat__label">CPU</span><strong class="stat__value"><?=$cpuPercent===null?'Đang đo':$cpuPercent.'%'?></strong><div class="progress meter"><i class="info" style="width:<?=$cpuPercent??0?>%"></i></div><small class="stat__sub"><?=$cpuCores?> nhân xử lý</small></article>
 <article class="metric-card stat"><span class="stat__label">RAM</span><strong class="stat__value"><?=$memoryPercent?>%</strong><div class="progress meter"><i style="width:<?=min(100,max(0,$memoryPercent))?>%"></i></div><small class="stat__sub"><?=$memoryUsed?> / <?=$memoryTotal?> MB</small></article>
 <article class="metric-card stat"><span class="stat__label">Dung lượng</span><strong class="stat__value"><?=$storagePercent?>%</strong><div class="progress meter"><i class="warn" style="width:<?=min(100,max(0,$storagePercent))?>%"></i></div><small class="stat__sub"><?=$storageUsed?> / <?=$storageTotal?> GB</small></article>
 <article class="metric-card stat metric-card-battery" data-dashboard-battery><span class="stat__label">Pin</span><strong class="stat__value" data-battery-percent><?=$batteryPercent===null?'Không xác định':$batteryPercent.'%'?></strong><div class="progress meter"><i class="good" data-battery-bar style="width:<?=$batteryPercent??0?>%<?=$batteryPercent!==null&&$batteryPercent<20?';background:var(--danger)':''?>"></i></div><small class="stat__sub" data-battery-detail><?=tms_h($batteryDetail)?></small></article>
 <article class="metric-card stat"><span class="stat__label">Tải hệ thống</span><strong class="stat__value"><?=tms_h(number_format($load1,2))?></strong><div class="progress meter"><i style="width:<?=round($loadRatio*100)?>%"></i></div><small class="stat__sub">Load average 1 phút / <?=$cpuCores?> nhân</small></article>
 <article class="metric-card stat"><span class="stat__label">Uptime</span><strong class="stat__value metric-text"><?=tms_h($uptime)?></strong><small class="stat__sub"><?=tms_h((string)($metrics['uptime_type'] ?? 'Thiết bị'))?> đang chạy liên tục</small></article>
</section>
<section class="dashboard-grid">
 <article class="panel-card card dial-card">
  <div class="card-title card__head"><div><p class="eyebrow">Tải hệ thống</p><h2>Đồng hồ tải</h2></div><span class="badge <?=$loadRatio<0.5?'badge--good':($loadRatio<0.85?'badge--warn':'badge--accent')?>"><?=$loadLabel?></span></div>
  <div class="dial-wrap">
   <div class="dial" role="img" aria-label="Đồng hồ tải hệ thống <?=tms_h(number_format($load1,2))?> trên <?=$cpuCores?> nhân">
    <div class="dial__face"></div>
    <svg viewBox="0 0 196 196" aria-hidden="true">
     <circle cx="98" cy="98" r="78" fill="none" class="dial__track" stroke-width="11"/>
     <circle cx="98" cy="98" r="78" fill="none" stroke="url(#tmsDialArc)" stroke-width="11" stroke-linecap="round" stroke-dasharray="<?=round($dialArc,1)?> 490" transform="rotate(135 98 98)"/>
     <defs><linearGradient id="tmsDialArc" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#a70e13"/><stop offset=".55" stop-color="#ed1d24"/><stop offset="1" stop-color="#a70e13"/></linearGradient></defs>
     <?php for($i=0;$i<=10;$i++): $a=deg2rad(-225+27*$i); $x1=98+66*cos($a); $y1=98+66*sin($a); $x2=98+58*cos($a); $y2=98+58*sin($a); ?><line x1="<?=round($x1,1)?>" y1="<?=round($y1,1)?>" x2="<?=round($x2,1)?>" y2="<?=round($y2,1)?>" class="dial__tick"/><?php endfor; ?>
     <g class="dial__needle" style="transform:rotate(<?=round($dialAngle,1)?>deg)"><path d="M98 34 L103 98 L93 98 Z"/></g>
    </svg>
    <div class="dial__center"></div>
    <div class="dial__read"><b><?=tms_h(number_format($load1,2))?></b><span>TẢI 1 PHÚT</span></div>
   </div>
   <div class="dial-side">
    <div class="kv"><span>Tải 5 phút</span><b><?=tms_h(number_format($load5,2))?></b></div>
    <div class="kv"><span>Tải 15 phút</span><b><?=tms_h(number_format($load15,2))?></b></div>
    <div class="kv"><span>CPU</span><b><?=$cpuPercent===null?'Đang đo':$cpuPercent.'%'?></b></div>
    <div class="kv"><span>Pin</span><b><?=$batteryPercent===null?'Không xác định':$batteryPercent.'%'?></b></div>
   </div>
  </div>
 </article>
 <article class="panel-card card"><div class="card-title card__head"><div><p class="eyebrow">Dịch vụ</p><h2>Trạng thái dịch vụ</h2></div><a class="btn btn-secondary btn-small" href="/guardian">Guardian</a></div><div class="service-list rows"><?php foreach(($services??[]) as $name=>$running):?><div class="service-row row"><span class="led <?=$running?'':'led--off'?>" aria-hidden="true"></span><div class="row__main"><strong class="row__name"><?=tms_h((string)$name)?></strong><span class="row__sub"><?=$running?'Tiến trình đang hoạt động':'Không phát hiện tiến trình'?></span></div><b class="status-pill <?=$running?'running':'stopped'?>"><?=$running?'Đang chạy':'Đã dừng'?></b></div><?php endforeach;?></div></article>
</section>
<section class="dashboard-summary-grid">
 <article class="summary-card"><div class="summary-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M2 12h20"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg></div><div><span>IPv4 LAN</span><strong><?=tms_h($lanIp)?></strong><small><?=tms_h((string)($network['gateway']??'Không phát hiện'))?> gateway</small></div><?php if(filter_var($lanIp,FILTER_VALIDATE_IP)):?><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($lanIp)?>">Copy</button><?php endif;?></article>
 <article class="summary-card"><div class="summary-icon">◎</div><div><span>Website</span><strong><?=count($sites??[])?> website</strong><small>Đang được Nginx quản lý</small></div><a class="btn btn-secondary btn-small" href="/websites">Quản lý</a></article>
 <article class="summary-card"><div class="summary-icon">✓</div><div><span>System Check</span><strong><?=count(array_filter($services??[]))?> / <?=count($services??[])?> dịch vụ</strong><small>Kiểm tra môi trường máy chủ</small></div><a class="btn btn-secondary btn-small" href="/diagnostics">Mở</a></article>
</section>
<section class="two-grid">
 <article class="panel-card card"><div class="card-title card__head"><div><p class="eyebrow">Thao tác nhanh</p><h2>Điều khiển nhanh</h2></div></div><form method="post" action="/service/action" class="action-grid" data-action-form><input type="hidden" name="csrf" value="<?=tms_h((string)($csrf??''))?>"><button class="btn btn-primary" name="action" value="start_all">Khởi động tất cả</button><button class="btn btn-secondary" name="action" value="reload_nginx">Nạp lại Nginx</button><button class="btn btn-secondary" name="action" value="restart_php">Khởi động lại PHP</button><button class="btn btn-secondary" name="action" value="start_mariadb">Bật MariaDB</button><button class="btn btn-secondary" name="action" value="start_ssh">Bật SSH</button><button class="btn btn-secondary" name="action" value="backup">Sao lưu ngay</button></form></article>
 <article class="panel-card card"><div class="card-title card__head"><div><p class="eyebrow">Website đang chạy</p><h2>Truy cập nhanh</h2></div><a class="btn btn-secondary btn-small" href="/websites">Tất cả website</a></div><?php if(empty($network['urls'])):?><div class="empty-state">Chưa có website hoặc chưa phát hiện IPv4 LAN.</div><?php else:?><div class="service-list rows"><?php foreach($network['urls'] as $site):?><div class="service-row row network-url-row"><span class="led" aria-hidden="true"></span><div class="row__main"><strong class="row__name"><?=tms_h($site['name'])?></strong><span class="row__sub"><?=tms_h($site['url'])?></span></div><div class="row-actions"><a class="btn btn-primary btn-small" href="<?=tms_h($site['url'])?>" target="_blank">Mở</a><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($site['url'])?>">Copy</button></div></div><?php endforeach;?></div><?php endif;?></article>
</section>
<section class="panel-card card install-app-card">
 <div class="section-title-row"><div><p class="eyebrow">Cài ứng dụng</p><h2>Cài đặt ứng dụng</h2></div><span class="install-badge <?=($pwaStatus??'')==='installed'?'install-badge-done':'install-badge-new'?>"><?=($pwaStatus??'')==='installed'?'Đã cài':'Chưa cài'?></span></div>
 <p class="muted">Cài TMS OS lên màn hình chính để mở nhanh như ứng dụng gốc, không cần mở trình duyệt — hỗ trợ Android và iPhone/iPad.</p>
 <div class="install-actions"><button type="button" class="btn btn-primary" data-pwa-install>Thêm vào màn hình chính - Android</button><button type="button" class="btn btn-secondary" data-ios-instructions>Thêm vào màn hình chính - iOS</button></div>
 <div id="ios-instructions" hidden class="ios-steps"><div><span>1</span>Chạm nút chia sẻ (mũi tên lên hoặc ba chấm) trên thanh trình duyệt.</div><div><span>2</span>Chọn <strong>Thêm vào Màn hình chính</strong> (Add to Home Screen).</div><div><span>3</span>Chạm <strong>Thêm</strong> — biểu tượng TMS OS sẽ hiện trên màn hình chính.</div></div>
</section>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
