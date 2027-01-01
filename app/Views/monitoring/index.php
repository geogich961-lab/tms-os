<?php $title='Giám sát tài nguyên · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php';?>
<div class="page-head"><div><p class="eyebrow">Giám sát</p><h1>Giám sát tài nguyên</h1><p>Lưu tối đa 288 mẫu gần nhất; dữ liệu được lấy trực tiếp từ hệ thống và Termux:API, không dùng dịch vụ ngoài.</p></div><span class="live-dot">LIVE</span></div>
<div class="metrics-live-grid">
<div class="panel-card metric-live"><span>RAM</span><strong data-monitor-value="memory"><?= (int)$data['current']['memory']?>%</strong><div class="mini-progress"><i data-monitor-bar="memory" style="width:<?= (int)$data['current']['memory']?>%"></i></div></div>
<div class="panel-card metric-live"><span>Storage</span><strong data-monitor-value="storage"><?= (int)$data['current']['storage']?>%</strong><div class="mini-progress"><i data-monitor-bar="storage" style="width:<?= (int)$data['current']['storage']?>%"></i></div></div>
<div class="panel-card metric-live"><span>Load 1m</span><strong data-monitor-value="load"><?=tms_h((string)$data['current']['load'])?></strong></div>
</div>
<section class="panel-card"><div class="section-title-row"><h2>Lịch sử RAM</h2><small>Tự làm mới mỗi 30 giây</small></div><canvas id="monitor-chart" height="220" data-history="<?=tms_h(json_encode($data['history']))?>"></canvas></section>

<section class="panel-card"><h2>Thông tin thiết bị</h2><div class="service-list">
<div class="service-row"><strong>Thiết bị</strong><span data-monitor-value="device_model"><?=tms_h((string)($data['device']['model']??'Không xác định'))?></span></div>
<div class="service-row"><strong>Android</strong><span data-monitor-value="android_version"><?=!empty($data['device']['android_version'])?tms_h('Android '.$data['device']['android_version']):'Không xác định'?></span></div>
<div class="service-row"><strong>Kiến trúc</strong><span><span data-monitor-value="architecture"><?=tms_h((string)($data['details']['architecture']??'Không xác định'))?></span> · PHP <?=tms_h((string)($data['details']['php_version']??''))?></span></div>
<div class="service-row"><strong>Uptime</strong><span data-monitor-value="uptime"><?=tms_h((string)($data['details']['uptime']??'Vừa khởi động'))?></span></div>
<div class="service-row"><strong>RAM</strong><span><span data-monitor-value="memory_used_mb"><?=tms_h((string)($data['details']['memory_used_mb']??0))?></span> / <span data-monitor-value="memory_total_mb"><?=tms_h((string)($data['details']['memory_total_mb']??0))?></span> MB</span></div>
<div class="service-row"><strong>Lưu trữ</strong><span><span data-monitor-value="storage_used_gb"><?=tms_h((string)($data['details']['storage_used_gb']??0))?></span> / <span data-monitor-value="storage_total_gb"><?=tms_h((string)($data['details']['storage_total_gb']??0))?></span> GB</span></div>
<div class="service-row"><strong>Tiến trình</strong><span><span data-monitor-value="processes"><?=tms_h((string)($data['details']['processes']??0))?></span> process</span></div>
</div></section>

<section class="panel-card"><h2>Pin &amp; Nhiệt độ</h2><div class="service-list">
<?php
$bat=$data['details']['battery']??[];$pct=$bat['percentage']??null;
$batLabel=($pct!==null)?((int)$pct.'%'):(string)($bat['state_label']??'Không xác định');
?>
<div class="service-row"><strong>Pin</strong><span style="flex:1;min-width:0;display:flex;align-items:center;gap:10px"><span id="battery-bar-row" style="flex:1;display:<?=($pct===null?'none':'flex')?>;align-items:center"><span class="mini-progress" style="flex:1"><i data-monitor-bar="battery" style="width:<?=max(0,min(100,(int)$pct))?>%;<?=((int)$pct<20?'background:var(--danger, #e11d48)':'')?>"></i></span></span><small style="color:var(--muted);font-size:.8rem;white-space:nowrap" data-monitor-value="battery_label"><?=tms_h($batLabel)?><?php if($pct!==null&&!empty($bat['state_label'])):?> · <?=tms_h((string)$bat['state_label'])?><?php endif;?></small></span></div>
<div class="service-row" id="battery-health-row" <?=($pct===null?'style="display:none"':'')?>><strong>Sức khỏe pin</strong><span data-monitor-value="battery_health"><?=tms_h((string)($bat['health']??''))?></span></div>
<div class="service-row" id="battery-current-row" <?=(empty($bat['current'])?'style="display:none"':'')?>><strong>Dòng điện</strong><span data-monitor-value="battery_current"><?=tms_h((string)($bat['current']??''))?></span></div>
<div class="service-row" id="battery-temp-row" <?=(!($bat['temperature']??null)?'style="display:none"':'')?>><strong>Nhiệt độ pin</strong><span data-monitor-value="battery_temp"><?=tms_h((string)($bat['temperature']??''))?></span>°C</div>
<?php $temp=$data['details']['temperature']??null;?>
<div class="service-row"><strong>Nhiệt độ CPU</strong><span data-monitor-value="cpu_temp"><?=$temp!==null?tms_h((string)$temp).'°C':'Không khả dụng'?></span></div>
</div></section>


<?php if(!empty($flash)):?><div class="alert <?=($flash['type']??'')==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden><?=tms_h($flash['message']??'')?></div><?php endif;?>
<?php $sc=$smartCharging??[];?>
<section class="panel-card" id="smart-charging">
<div class="section-title-row"><div><p class="eyebrow">Quản lý nguồn điện</p><h2>Ổ cắm Xiaomi Mi Smart Plug</h2></div><span class="status-pill <?=!empty($sc['enabled'])?'running':'stopped'?>"><?=!empty($sc['enabled'])?'Đang bật':'Đang tắt'?></span></div>
<p>Sony Xperia SO-04J chạy 24/7, dây sạc luôn cắm: tự bật ổ cắm khi pin xuống ngưỡng dưới, tự tắt khi pin đạt ngưỡng trên, đỡ chai pin và đỡ nóng máy. Vòng canh kiểm tra mỗi 5 phút qua mạng nội bộ (miIO), không qua đám mây Xiaomi, và luôn đọc lại trạng thái thật của ổ cắm sau mỗi lệnh — không tin lịch hẹn giờ.</p>
<div class="service-list">
<div class="service-row"><strong>Pin hiện tại</strong><span><?=($sc['battery_percent']??null)!==null?tms_h((string)$sc['battery_percent']).'% · '.tms_h((string)($sc['battery_label']??'')):'Không đọc được pin'?></span></div>
<div class="service-row"><strong>Ổ cắm</strong><span><?php if(empty($sc['configured'])):?>Chưa cấu hình IP/token<?php elseif(($sc['plug_power']??null)===true):?>Đang bật<?php elseif(($sc['plug_power']??null)===false):?>Đang tắt<?php else:?>Không nối được<?php endif;?></span></div>
<?php if(!empty($sc['plug_error'])):?><div class="service-row"><strong>Cảnh báo</strong><span><?=tms_h((string)$sc['plug_error'])?></span></div><?php endif;?>
<?php if(!empty($sc['last_action_at'])):?><div class="service-row"><strong>Lần bật/tắt gần nhất</strong><span><?=($sc['last_action']??'')==='on'?'Bật sạc':'Tắt sạc'?> · <?=tms_h(date('d/m/Y H:i',(int)$sc['last_action_at']))?></span></div><?php endif;?>
<?php if(!empty($sc['last_error'])):?><div class="service-row"><strong>Lỗi gần nhất</strong><span><?=tms_h((string)$sc['last_error'])?></span></div><?php endif;?>
</div>
<form method="post" action="/monitoring/smart-charging/save">
<input type="hidden" name="csrf" value="<?=tms_h((string)($csrf??''))?>">
<label>Địa chỉ IP ổ cắm trong mạng nhà<input type="text" name="plug_ip" value="<?=tms_h((string)($sc['plug_ip']??''))?>" placeholder="192.168.1.50" inputmode="decimal" autocomplete="off"></label>
<label>Token thiết bị (32 ký tự hex)<?=!empty($sc['has_token'])?' — đã lưu, để trống nếu không đổi':''?><input type="password" name="plug_token" value="" placeholder="<?=!empty($sc['has_token'])?'••••••••••••••••':'Dán token trích từ Mi Home'?>" autocomplete="off"></label>
<label>Bật sạc khi pin ≤ (%)<input type="number" name="on_percent" min="5" max="95" value="<?=(int)($sc['on_percent']??40)?>"></label>
<label>Tắt sạc khi pin ≥ (%)<input type="number" name="off_percent" min="5" max="95" value="<?=(int)($sc['off_percent']??80)?>"></label>
<label>Cảnh báo Telegram khi pin ≤ (%) mà không có điện vào<input type="number" name="alert_percent" min="5" max="95" value="<?=(int)($sc['alert_percent']??25)?>"></label>
<label class="check-line"><input type="checkbox" name="enabled" value="1" <?=!empty($sc['enabled'])?'checked':''?>><span>Bật quản lý nguồn điện</span></label>
<label class="check-line"><input type="checkbox" name="notify_telegram" value="1" <?=!empty($sc['notify_telegram'])?'checked':''?>><span>Báo Telegram mỗi lần bật/tắt sạc</span></label>
<button type="submit" class="btn btn-primary">Lưu cấu hình</button>
</form>
<div class="row-actions">
<form method="post" action="/monitoring/smart-charging/test"><input type="hidden" name="csrf" value="<?=tms_h((string)($csrf??''))?>"><input type="hidden" name="power" value="on"><button type="submit" class="btn">Bật ổ cắm thử</button></form>
<form method="post" action="/monitoring/smart-charging/test"><input type="hidden" name="csrf" value="<?=tms_h((string)($csrf??''))?>"><input type="hidden" name="power" value="off"><button type="submit" class="btn">Tắt ổ cắm thử</button></form>
</div>
<details><summary>Cách lấy IP và token ổ cắm từ Mi Home</summary>
<ol>
<li>IP: vào router xem danh sách thiết bị, hoặc Mi Home → ổ cắm → Cài đặt → Thông tin mạng. Nên đặt IP tĩnh/giữ chỗ DHCP cho ổ cắm trong router để IP không đổi.</li>
<li>Token: cách dễ nhất là dùng công cụ trích token Mi Home trên máy tính (đăng nhập tài khoản Xiaomi, chọn đúng ổ cắm, chép chuỗi token 32 ký tự hex). Token là chìa khóa điều khiển ổ cắm trong mạng nhà: chỉ nhập tại đây trong panel, tuyệt đối không gửi qua chat hay chia sẻ cho ai. Panel không hiện lại token sau khi lưu.</li>
<li>Dán IP + token vào form trên, bấm Lưu, rồi bấm Bật/Tắt ổ cắm thử để kiểm chứng trước khi bật vòng canh.</li>
</ol></details>
</section>

<section class="panel-card"><h2>Mạng</h2><div class="service-list">
<div class="service-row"><strong>Network RX / TX</strong><span><span data-monitor-value="network_rx"><?=tms_h((string)($data['details']['network']['rx_mb']??0))?></span> / <span data-monitor-value="network_tx"><?=tms_h((string)($data['details']['network']['tx_mb']??0))?></span> MB</span></div>
</div></section>

<section class="panel-card"><h2>Dịch vụ</h2><div class="service-list"><?php foreach($data['services'] as $name=>$running):?><div class="service-row"><strong><?=tms_h($name)?></strong><span class="status-pill <?=$running?'running':'stopped'?>"><?=$running?'Running':'Stopped'?></span></div><?php endforeach;?></div></section>
<?php require dirname(__DIR__).'/layouts/footer.php';?>
