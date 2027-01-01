<?php $title='Quản lý PHP · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php';?>
<div class="page-head"><div><p class="eyebrow">Dịch vụ</p><h1>Quản lý PHP</h1><p>Phiên bản PHP hệ thống, tự động cập nhật bản vá và PHP riêng cho từng website.</p></div></div>
<?php if(!empty($flash)):?><div class="alert <?=($flash['type']??'')==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden><?=tms_h($flash['message']??'')?></div><?php endif;?>

<section class="panel-card">
<h2>PHP hệ thống</h2>
<p>Đang chạy: <strong>PHP <?=tms_h($status['current_version'])?></strong>
<?php if($status['candidate_version']!==''):?> · Kho gói: <strong><?=tms_h($status['candidate_version'])?></strong><?php endif;?>
<?php if($status['last_check_at']!==''):?> · Kiểm tra gần nhất: <?=tms_h(date('d/m/Y H:i',strtotime($status['last_check_at'])?:time()))?><?php endif;?></p>
<?php if($status['last_result']!==''):?><p class="muted"><?=tms_h($status['last_result'])?></p><?php endif;?>
<?php $us=$status['update_state']??[]; if(!empty($us['message'])):?><p class="muted">Vòng cập nhật PHP gần nhất: <strong><?=tms_h($us['message'])?></strong><?php if(!empty($us['updated_at'])):?> (<?=tms_h(date('d/m/Y H:i',strtotime($us['updated_at'])?:time()))?>)<?php endif;?></p><?php endif;?>
<p class="muted">Cập nhật chạy ở nền bằng worker độc lập, panel chỉ chớp vài giây khi PHP engine khởi động lại. Bản mới không khỏe, worker tự quay lại bản cũ.</p>
<div class="row-actions">
<form method="post" action="/php/check"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><button class="btn btn-secondary">Kiểm tra cập nhật</button></form>
<?php if($status['update_kind']==='patch'):?>
<form method="post" action="/php/update" data-confirm="Cập nhật PHP bản vá lên <?=tms_h($status['candidate_version'])?>? TMS OS sao lưu cấu hình trước, kiểm tra sức khỏe sau cập nhật và quay lại bản cũ nếu kho còn giữ."><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><button class="btn btn-primary">Cập nhật lên <?=tms_h($status['candidate_version'])?></button></form>
<?php elseif($status['update_kind']==='branch'):?>
<form method="post" action="/php/update" data-confirm="Nhảy nhánh PHP lên <?=tms_h($status['candidate_version'])?> có thể làm website cũ lỗi tương thích. Chỉ tiếp tục khi bạn đã sẵn sàng kiểm tra lại các website."><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="confirm_branch" value="1"><button class="btn btn-danger-outline">Tôi xác nhận nhảy nhánh lên <?=tms_h($status['candidate_version'])?></button></form>
<?php endif;?>
</div>
<form method="post" action="/php/auto-update" class="check-line">
<input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
<input type="hidden" name="enabled" value="<?=$status['auto_update']?'0':'1'?>">
<button class="btn <?=$status['auto_update']?'btn-secondary':'btn-primary'?>"><?=$status['auto_update']?'Tắt tự động cập nhật bản vá':'Bật tự động cập nhật bản vá'?></button>
<span class="muted">Kiểm tra 04:15 hằng ngày, chỉ cập nhật trong cùng nhánh (ví dụ 8.5.x). Nhảy nhánh như 8.6 hay 9.0 luôn cần bạn xác nhận tay.</span>
</form>
</section>

<section class="panel-card">
<h2>Phiên bản PHP cho website</h2>
<p class="muted">Panel TMS-OS luôn chạy PHP hệ thống. Từng website chọn phiên bản riêng trong trang Website, mục Chi tiết và cài đặt.</p>
<div class="trash-list">
<?php foreach($status['versions'] as $version):?>
<div class="trash-item"><div class="trash-info">
<strong><?=tms_h($version['label'])?></strong>
<span class="muted">Cổng FastCGI 127.0.0.1:<?=(int)$version['port']?> · <?=$version['running']?'Đang chạy':'Chưa chạy'?></span>
</div><span class="status-pill <?=$version['running']?'running':''?>"><?=$version['system']?'Mặc định':'Đặt riêng'?></span></div>
<?php endforeach;?>
</div>
<h3>PHP cũ cho website legacy</h3>
<div class="trash-list">
<?php foreach($status['legacy'] as $legacy):?>
<div class="trash-item"><div class="trash-info">
<strong><?=tms_h($legacy['label'])?></strong>
<span class="muted"><?=tms_h($legacy['note'])?></span>
</div>
<?php if($legacy['installed']):?>
<form method="post" action="/php/remove-legacy" data-confirm="Gỡ <?=tms_h($legacy['label'])?> đặt riêng? Chỉ gỡ được khi không website nào còn dùng."><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><input type="hidden" name="id" value="<?=tms_h($legacy['id'])?>"><button class="btn btn-danger-outline">Gỡ</button></form>
<?php elseif($legacy['available']):?>
<form method="post" action="/php/install-legacy" data-confirm="Cài PHP 7.4 đặt riêng từ kho cộng đồng TUR? Gói được trích xuất vào thư mục riêng, không thay PHP hệ thống. PHP 7.4 đã hết hỗ trợ bảo mật, chỉ dùng cho website cũ."><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><button class="btn btn-primary">Cài đặt riêng</button></form>
<?php else:?><span class="status-pill">Chưa có nguồn</span><?php endif;?>
</div>
<?php endforeach;?>
</div>
</section>

<section class="panel-card">
<h2>Khôi phục thủ công khi panel không vào được</h2>
<p class="muted">Nếu cập nhật PHP trục trặc khiến panel 502/mất phản hồi, mở <strong>Termux trên chính thiết bị</strong> và chạy lần lượt:</p>
<ol>
<li><code>php -v</code> — xem PHP còn chạy được không, đang bản nào.</li>
<li><code>tail -n 50 ~/logs/services/php-manager.log</code> — xem vòng cập nhật dừng ở đâu.</li>
<li><code>dpkg --configure -a</code> rồi <code>apt-get install -f -y</code> — sửa gói cài dở dang nếu có.</li>
<li>Nếu <code>php -v</code> báo thiếu thư viện kiểu <code>libssl.so.4</code>/<code>libicuio.so.79</code> not found: chạy <code>apt-get update &amp;&amp; apt-get upgrade -y</code> để nâng đồng bộ thư viện phụ thuộc, rồi <code>php -v</code> kiểm tra lại.</li>
<li><code>bash ~/tms-os/scripts/tms-php-engine.sh restart</code> — bật lại PHP engine, rồi tải lại panel.</li>
<li>PHP vẫn lỗi: quay lại bản cũ bằng <code>apt-get install -y --allow-downgrades php=&lt;phiên bản cũ&gt;</code> (phiên bản cũ ghi trong <code>~/.tms-os/backups/php-*/packages.txt</code>), sau đó chạy lại lệnh restart ở bước 4.</li>
<li>Vẫn chưa được: <code>bash ~/tms-os/scripts/tms-guardian.sh restart</code> và <code>bash ~/tms-os/scripts/start-tms.sh</code> để Guardian + toàn bộ dịch vụ lên lại.</li>
</ol>
</section>
<?php require dirname(__DIR__).'/layouts/footer.php';?>
