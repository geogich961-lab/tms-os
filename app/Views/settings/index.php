<?php $title='Cài đặt · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php';?>
<div class="page-head"><div><p class="eyebrow">Cài đặt</p><h1>Cài đặt</h1></div></div>
<?php if($flash):?><div class="alert <?=$flash['type']==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=$flash['type']==='success'?'success':'error'?>" hidden><?=tms_h((string)$flash['message'])?></div><?php endif;?>
<section class="settings-grid">
<article class="panel-card appearance-card">
	  <div class="section-title-row" style="flex-wrap: wrap; gap: 12px;"><div><p class="eyebrow">Appearance Center</p><h2>Giao diện & Thông báo</h2></div></div>
	  <p class="muted">Cấu hình chế độ hiển thị và thông báo hệ thống.</p>
	  <form method="post" action="/settings/appearance" class="stack" id="appearance-form">
	    <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">

	    <label><span>Chế độ mặc định</span><select name="default_theme"><option value="light" <?=$ui['default_theme']==='light'?'selected':''?>>Sáng</option><option value="dark" <?=$ui['default_theme']==='dark'?'selected':''?>>Tối</option></select></label>
	    <label><span>Thời gian hiển thị thông báo (giây)</span><input type="number" name="toast_duration" value="<?=tms_h($ui['toast_duration'])?>" min="1" max="60"></label>
	    <div class="row-actions"><button class="btn btn-primary">Lưu cài đặt</button></div>
	  </form>
	</article>
<article class="panel-card appearance-card">
  <div class="section-title-row" style="flex-wrap: wrap; gap: 12px;"><div><p class="eyebrow">Brand Center</p><h2>Logo &amp; Thương hiệu</h2></div><div id="brand-preview" style="flex-shrink: 0;"><img class="brand-preview-img" src="<?=tms_h(tms_brand_icon('192'))?>" alt="Logo" id="brand-preview-img"></div></div>
  <p class="muted">Đổi logo của TMS OS. Logo mới được áp dụng cho trang đăng nhập, menu, biểu tượng trên màn hình chính Android và iPhone/iPad.</p>
  <p class="security-note"><strong>Yêu cầu hình ảnh:</strong> định dạng PNG, JPG hoặc WebP · kích thước tối thiểu <strong>128x128px</strong> · tối đa <strong>2048x2048px</strong> · dung lượng tối đa <strong>2 MB</strong> · khuyến nghị <strong>512x512px</strong> vuông để icon hiển thị đẹp nhất trên mọi thiết bị.</p>
  <form method="post" action="/settings/logo" enctype="multipart/form-data" class="stack" id="brand-form">
    <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
    <label><span>Chọn tệp logo mới</span><input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" required></label>
    <div class="row-actions"><button class="btn btn-primary" id="brand-apply" disabled>Áp dụng logo</button><button type="button" class="btn btn-secondary" data-reset-brand>Khôi phục logo TMS mặc định</button></div>
  </form>
</article>
<article class="panel-card appearance-card">
  <div class="section-title-row" style="flex-wrap: wrap; gap: 12px;"><div><p class="eyebrow">Bảo mật đăng nhập</p><h2>Phê duyệt đăng nhập qua Telegram</h2></div></div>
  <p class="muted">Thiết bị đã được phê duyệt đăng nhập bình thường chỉ bằng mật khẩu. Thiết bị lạ nhập đúng mật khẩu vẫn bị giữ lại: Telegram gửi thông báo kèm nút Phê duyệt/Từ chối, không phê duyệt trong 5 phút thì đăng nhập bị từ chối.</p>
  <?php $la=$loginApproval??['enabled'=>false,'telegram_configured'=>false,'devices'=>[]]; ?>
  <?php if(!$la['telegram_configured']):?>
  <p class="security-note"><strong>Chưa cấu hình Telegram:</strong> cần lưu Bot Token và Chat ID ở trang Tác vụ định kỳ trước khi bật tính năng này.</p>
  <?php endif;?>
  <form method="post" action="/settings/login-approval" class="stack">
    <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
    <?php if($la['enabled']):?>
    <p><strong>Đang bật.</strong> <?=count($la['devices'])?> thiết bị tin cậy.</p>
    <div class="row-actions"><button class="btn btn-secondary" name="action" value="disable" data-confirm="Tắt phê duyệt đăng nhập qua Telegram? Thiết bị lạ sẽ chỉ cần mật khẩu như trước.">Tắt phê duyệt Telegram</button></div>
    <?php else:?>
    <div class="row-actions"><button class="btn btn-primary" name="action" value="enable" <?=$la['telegram_configured']?'':'disabled'?>>Bật phê duyệt Telegram</button></div>
    <p class="muted">Thiết bị hiện tại sẽ được tin cậy ngay khi bật, bạn không bị khóa ngoài panel.</p>
    <?php endif;?>
  </form>
  <?php if(!empty($la['devices'])):?>
  <h3>Thiết bị tin cậy</h3>
  <div class="stack">
    <?php foreach($la['devices'] as $device):?>
    <div class="row-actions" style="justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px">
      <span><strong><?=tms_h($device['name'])?></strong><br><span class="muted">IP gần nhất: <?=tms_h($device['ip']!==''?$device['ip']:'không rõ')?> · Dùng cuối: <?=$device['last_used_at']?date('d/m/Y H:i',$device['last_used_at']):'chưa rõ'?></span></span>
      <form method="post" action="/settings/login-approval/revoke" data-confirm="Thu hồi thiết bị tin cậy này? Lần đăng nhập sau trên thiết bị đó sẽ cần phê duyệt Telegram.">
        <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
        <input type="hidden" name="id" value="<?=tms_h($device['id'])?>">
        <button class="btn btn-danger-outline btn-small">Thu hồi</button>
      </form>
    </div>
    <?php endforeach;?>
    <form method="post" action="/settings/login-approval/revoke" data-confirm="Thu hồi tất cả thiết bị tin cậy, kể cả thiết bị hiện tại? Lần đăng nhập sau sẽ cần phê duyệt Telegram.">
      <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
      <input type="hidden" name="id" value="">
      <button class="btn btn-danger-outline">Thu hồi tất cả thiết bị</button>
    </form>
  </div>
  <?php endif;?>
</article>
<article class="panel-card"><h2>Xóa cache</h2><p class="muted">Sau khi cập nhật phiên bản mới, hãy xóa cache để giao diện tải lại dữ liệu mới nhất. Thao tác này xóa các session cũ, tệp tạm trên máy chủ và buộc trình duyệt/PWA tải lại toàn bộ giao diện (CSS, JS, biểu tượng).</p><form method="post" action="/settings/cache" class="stack"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><p class="security-note">Phiên đăng nhập hiện tại của bạn vẫn được giữ nguyên.</p><div class="row-actions"><button type="button" class="btn btn-secondary" data-clear-cache>Xóa cache</button></div></form></article>
<article class="panel-card"><h2>Đổi mật khẩu quản trị</h2><form method="post" action="/settings/password" class="stack"><input type="hidden" name="csrf" value="<?=tms_h($csrf)?>"><label><span>Mật khẩu mới</span><input type="password" name="new_password" minlength="8" required></label><label><span>Xác nhận mật khẩu</span><input type="password" name="confirm_password" minlength="8" required></label><button class="btn btn-primary">Đổi mật khẩu</button></form></article>
<article class="panel-card"><h2>Thông tin hệ thống</h2><dl class="detail-list single"><div><dt>Sản phẩm</dt><dd>TMS OS by THCGaming</dd></div><div><dt>Kênh phát hành</dt><dd>Platform Stable</dd></div><div><dt>Panel</dt><dd>127.0.0.1:8888</dd></div></dl><p class="security-note">Panel chỉ lắng nghe localhost. Không công khai cổng 8888 trực tiếp ra Internet.</p></article>
</section><?php require dirname(__DIR__).'/layouts/footer.php';?>
