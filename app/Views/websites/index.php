<?php $title='Website · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php';?>
<div class="page-head website-page-head"><div><p class="eyebrow">Website</p><h1>Website</h1><p class="page-subtitle">Quản lý, nhân bản và tạo bản chụp lưu an toàn cho từng website.</p></div><div class="row-actions head-actions"><a class="btn btn-secondary" href="/websites/hosts">Tải hosts LAN</a><button class="btn btn-secondary" data-dialog-open="clone-site">Nhân bản</button><button class="btn btn-primary" data-dialog-open="create-site">+ Tạo website</button></div></div>
<?php if(!empty($flash)):?><div class="alert <?=($flash['type']??'')==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden><?=nl2br(tms_h($flash['message']??''))?></div><?php endif;?>
<div class="website-toolbar"><label class="website-search"><span class="website-search-label">Tìm website</span><input type="search" data-website-search placeholder="Tìm theo tên hoặc cổng…" autocomplete="off"></label><span class="website-count" data-website-count><?=count($sites)?> website</span></div>
<section class="website-list">
<?php foreach($sites as $site):$status=$site['status']??'unknown';$label=['running'=>'Đang chạy','stopped'=>'Đã dừng','error'=>'Lỗi cấu hình','starting'=>'Đang khởi động'][$status]??'Không rõ';$health=$site['health_status']??'unknown';$healthPending=!empty($site['health_pending']);$healthLabel=$healthPending?'Đang xác minh':['healthy'=>'Khỏe','warning'=>'Cảnh báo','error'=>'HTTP lỗi','offline'=>'Ngoại tuyến','stopped'=>'Đã dừng'][$health]??'Chưa kiểm tra';?>
<article class="panel-card website-row" data-website-row data-search="<?=tms_h(strtolower($site['name'].' '.(int)$site['port']))?>">
<div class="website-row-main">
<div class="website-row-title"><h2><?=tms_h($site['name'])?></h2><span class="status-pill <?=$status==='running'?'running':($status==='error'?'stopped':'')?>"><?=tms_h($label)?></span></div>
<div class="website-row-meta"><span>Cổng <strong><?= (int)$site['port']?></strong></span><span class="website-health">Sức khỏe: <strong><?=tms_h($healthLabel)?></strong><?php if(!empty($site['health_http_status'])):?> · HTTP <?= (int)$site['health_http_status']?> · <?= (int)($site['health_latency_ms']??0)?> ms<?php elseif(!empty($site['health_message'])):?> · <?=tms_h($site['health_message'])?><?php endif;?></span><a class="website-main-url" href="<?=tms_h($site['local_url'])?>" target="_blank"><?=tms_h($site['local_url'])?></a></div>
</div>
<div class="website-row-actions"><?php if($status==='running'):?><a class="btn btn-primary" href="<?=tms_h($site['local_url'])?>" target="_blank">Mở</a><?php endif;?><a class="btn btn-secondary" href="<?=tms_url('/files',['root'=>'websites','path'=>$site['name'].'/public'])?>">Quản lý tệp</a><a class="btn btn-secondary" href="<?=tms_url('/websites/logs',['name'=>$site['name']])?>">Nhật ký</a></div>
<details class="website-details">
<summary><span>Chi tiết và cài đặt</span></summary>
<div class="website-details-body">
<div class="website-detail-section"><h3>Địa chỉ truy cập</h3>
<div class="local-domain-box">
<div><span>Trên thiết bị</span><a href="<?=tms_h($site['local_url'])?>" target="_blank"><?=tms_h($site['local_url'])?></a></div>
<?php if(!empty($site['lan_available'])):?>
<div><span>Thiết bị khác cùng Wi-Fi · Khuyên dùng</span><a href="<?=tms_h($site['lan_direct_url'])?>" target="_blank"><?=tms_h($site['lan_direct_url'])?></a></div>
<div><span>Tên ngắn LAN · cần tải hosts</span><a href="<?=tms_h($site['lan_url'])?>" target="_blank"><?=tms_h($site['lan_url'])?></a></div>
<details class="smart-url-details"><summary>Địa chỉ thông minh không cần hosts</summary><a href="<?=tms_h($site['lan_smart_url'])?>" target="_blank"><?=tms_h($site['lan_smart_url'])?></a></details>
<small>Máy truy cập phải cùng Wi-Fi với điện thoại. Địa chỉ trực tiếp dùng IP <?=tms_h($site['lan_ip'])?> và không cần sửa hosts.</small>
<?php else:?>
<div><span>Cùng mạng LAN</span><strong>Chưa phát hiện IP Wi-Fi</strong></div><small>Hãy kết nối Wi-Fi rồi bấm Làm mới. TMS OS sẽ không dùng 127.0.0.1 làm địa chỉ LAN.</small>
<?php endif;?>
</div></div>
<div class="website-detail-section"><h3>Thư mục gốc</h3>
<div class="site-path"><code><?=tms_h($site['root'])?></code></div></div>
<div class="website-detail-section"><h3>Tên miền</h3>
<form method="post" action="/websites/domains" class="domain-form"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><label><span>Tên miền trên thiết bị</span><input name="local_domain" value="<?=tms_h($site['local_domain'])?>"></label><label><span>Tên miền LAN tùy chọn</span><input name="lan_domain" value="<?=tms_h($site['lan_domain'])?>"></label><button class="btn btn-secondary">Áp dụng tên miền</button></form></div>
<div class="website-detail-section"><h3>Vận hành</h3>
<div class="site-control-grid"><form method="post" action="/websites/action"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><?php if($status==='stopped'):?><button class="btn btn-primary btn-block" name="action" value="start">Bật website</button><?php else:?><div class="two-button"><button class="btn btn-secondary" name="action" value="restart">Nạp lại</button><button class="btn btn-danger-outline" name="action" value="stop">Dừng</button></div><?php endif;?></form><form method="post" action="/websites/snapshot"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><button class="btn btn-secondary btn-block">Tạo bản chụp lưu</button></form></div>
<form method="post" action="/websites/update" class="inline-port-form"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><label class="website-port-label"><span>Cổng</span><input name="port" type="number" min="1024" max="65535" value="<?= (int)$site['port']?>"></label><button class="btn btn-secondary">Đổi cổng</button></form></div>
<div class="website-detail-section"><h3>Phiên bản PHP</h3>
<form method="post" action="/websites/php-version" class="inline-port-form"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><label class="website-port-label"><span>PHP cho website này</span><select name="php_version"><?php foreach(($phpVersions??[]) as $pv):?><option value="<?=tms_h($pv['id'])?>" <?=($site['php_version']??'system')===$pv['id']?'selected':''?>><?=tms_h($pv['label'])?></option><?php endforeach;?></select></label><button class="btn btn-secondary">Áp dụng PHP</button></form>
<small class="muted">Website cũ không chạy trên PHP mới thì chọn bản đặt riêng tại đây. Cài thêm bản cũ trong Dịch vụ, mục Quản lý PHP.</small></div>
<div class="website-detail-section website-danger-zone"><h3>Khu vực nguy hiểm</h3>
<form method="post" action="/websites/delete" class="delete-site-form" data-confirm="TMS OS sẽ tạo bản chụp lưu trước khi xóa website này. Tiếp tục?"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="name" value="<?=tms_h($site['name'])?>"><label class="check-line"><input type="checkbox" name="delete_files" value="1"><span>Xóa toàn bộ mã nguồn website</span></label><button class="btn btn-danger-outline">Xóa website</button></form></div>
</div>
</details>
</article><?php endforeach;?>
<p class="website-empty" data-website-empty hidden>Không tìm thấy website nào khớp từ khóa.</p>
</section>
<dialog id="create-site" class="tms-dialog"><form method="post" action="/websites/create" class="form-stack"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><div class="dialog-head"><h2>Tạo website</h2><button type="button" data-dialog-close>×</button></div><label>Tên website<input name="name" required pattern="[A-Za-z0-9_\-]{2,40}" placeholder="demo"></label><label>Cổng <small class="muted">Để trống để TMS OS tự chọn</small><input name="port" type="number" min="1024" max="65535" placeholder="Tự động"></label><button class="btn btn-primary">Tạo và kiểm tra</button></form></dialog>
<dialog id="clone-site" class="tms-dialog"><form method="post" action="/websites/clone" class="form-stack"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><div class="dialog-head"><h2>Nhân bản website</h2><button type="button" data-dialog-close>×</button></div><label>Website nguồn<select name="source" required><?php foreach($sites as $site):?><option value="<?=tms_h($site['name'])?>"><?=tms_h($site['name'])?></option><?php endforeach;?></select></label><label>Tên website mới<input name="name" required pattern="[A-Za-z0-9_\-]{2,40}"></label><label>Cổng mới <small class="muted">Để trống để tự chọn</small><input name="port" type="number" min="1024" max="65535" placeholder="Tự động"></label><button class="btn btn-primary">Nhân bản an toàn</button></form></dialog>
<?php require dirname(__DIR__).'/layouts/footer.php';?>
