<?php $title='Mạng · TMS OS';$showShell=true;require dirname(__DIR__).'/layouts/header.php'; ?>
<div class="page-head"><div><p class="eyebrow">Kết nối máy chủ</p><h1>Mạng</h1></div><span class="page-time"><?=tms_h($network['hostname'])?></span></div>
<?php if(!empty($flash)):?><div class="alert <?=($flash['type']??'')==='success'?'alert-success':'alert-error'?>" data-flash-toast="<?=($flash['type']??'')==='success'?'success':'error'?>" hidden><?=tms_h($flash['message']??'')?></div><?php endif;?>
<section class="metric-grid network-metrics">
 <article class="metric-card"><span>IPv4 trong Wi-Fi</span><strong class="metric-text" data-copy-value="<?=tms_h($network['lan_ip'])?>"><?=tms_h($network['lan_ip'])?></strong><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($network['lan_ip'])?>">Sao chép</button></article>
 <article class="metric-card"><span>Bộ định tuyến</span><strong class="metric-text"><?=tms_h($network['gateway'])?></strong><small>Gateway mạng nội bộ</small></article>
 <article class="metric-card"><span>Trạng thái LAN</span><strong class="metric-text"><?=filter_var($network['lan_ip'],FILTER_VALIDATE_IP)?'Sẵn sàng':'Chưa xác định'?></strong><small>Các máy phải cùng Wi-Fi</small></article>
 <article class="metric-card"><span>Truy cập Internet</span><strong class="metric-text">Cloudflare</strong><small><?=!empty($network['packages']['Cloudflared'])?'Đã cài CLI':'Chưa cài CLI'?></small></article>
</section>
<section class="two-grid">
 <article class="panel-card"><div class="card-title"><p class="eyebrow">Địa chỉ truy cập</p><h2>Website trong mạng LAN</h2></div>
 <?php if(empty($network['urls'])):?><div class="empty-state">Chưa tạo được URL LAN. Hãy kiểm tra kết nối Wi-Fi và website.</div><?php else:?><div class="service-list"><?php foreach($network['urls'] as $site):?><div class="service-row network-url-row"><div><strong><?=tms_h($site['name'])?></strong><span><?=tms_h($site['url'])?></span></div><div class="row-actions"><a class="btn btn-primary btn-small" href="<?=tms_h($site['url'])?>" target="_blank">Mở</a><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($site['url'])?>">Copy</button></div></div><?php endforeach;?></div><?php endif;?>
 </article>
 <article class="panel-card"><div class="card-title"><p class="eyebrow">Môi trường</p><h2>Thành phần hệ thống</h2></div><div class="service-list"><?php foreach($network['packages'] as $name=>$ready):?><div class="service-row"><div><strong><?=tms_h($name)?></strong><span><?=$ready?'Đã sẵn sàng':'Chưa được cài đặt'?></span></div><b class="status-pill <?=$ready?'running':'stopped'?>"><?=$ready?'OK':'Thiếu'?></b></div><?php endforeach;?></div></article>
</section>
<section class="panel-card remote-ssh-card">
 <div class="card-title"><p class="eyebrow">Cứu hộ từ xa</p><h2>SSH từ xa qua Cloudflare Tunnel</h2></div>
 <p class="remote-ssh-intro">Điều khiển Termux từ bất cứ đâu qua chính tunnel Cloudflare đang chạy, không cần cắm cáp hay Tailscale. Đường này chỉ an toàn khi đã có Cloudflare Access khóa trước cửa.</p>
 <div class="service-list">
  <div class="service-row"><div><strong>SSH từ xa</strong><span><?=$remoteSsh['enabled']?'Đang bật · '.tms_h($remoteSsh['hostname']):'Đang tắt'?></span></div><b class="status-pill <?=$remoteSsh['enabled']?'running':'stopped'?>"><?=$remoteSsh['enabled']?'Bật':'Tắt'?></b></div>
  <div class="service-row"><div><strong>OpenSSH (sshd)</strong><span><?=$remoteSsh['sshd_installed']?('Cổng '.$remoteSsh['port'].' · '.($remoteSsh['port_listening']?'đang nghe kết nối':($remoteSsh['sshd_running']?'đang chạy':'chưa chạy'))):'Chưa cài gói openssh'?></span></div><b class="status-pill <?=$remoteSsh['sshd_running']?'running':'stopped'?>"><?=$remoteSsh['sshd_running']?'Đang chạy':'Đã dừng'?></b></div>
  <div class="service-row"><div><strong>Cloudflare Tunnel</strong><span><?=$remoteSsh['tunnel_running']?'cloudflared đang chạy trên máy':'cloudflared chưa chạy — kiểm tra trang Tên miền Cloudflare'?></span></div><b class="status-pill <?=$remoteSsh['tunnel_running']?'running':'stopped'?>"><?=$remoteSsh['tunnel_running']?'Đang chạy':'Đã dừng'?></b></div>
  <div class="service-row"><div><strong>Tên người dùng Termux</strong><span><?=tms_h($remoteSsh['username']!==''?$remoteSsh['username']:'Chưa xác định')?></span></div><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($remoteSsh['username'])?>">Sao chép</button></div>
 </div>
 <?php if(!$remoteSsh['enabled']):?>
 <div class="alert alert-error remote-ssh-warning"><strong>Bắt buộc làm phía Cloudflare trước khi bật.</strong> Chưa có Access mà bật SSH là phơi cổng SSH ra Internet cho mọi người dò mật khẩu.</div>
 <ol class="remote-ssh-steps">
  <li>Vào Cloudflare Dashboard → Zero Trust → Networks → Tunnels, mở tunnel TMS-OS đang chạy, thêm <strong>Public Hostname</strong>: subdomain <code>ssh</code>, domain của bạn, Type chọn <strong>SSH</strong>, URL <code>localhost:<?=$remoteSsh['port']?></code>.</li>
  <li>Vào Zero Trust → Access → Applications → Add an application → Self-hosted, đặt tên miền đúng tên miền SSH ở dưới, tạo policy <strong>Allow</strong> chỉ gồm email của bạn.</li>
  <li>Trên máy tính cài <code>cloudflared</code> một lần để làm cầu nối xác thực Access.</li>
  <li>Quay lại đây, tích xác nhận đã tạo Access rồi bấm Bật SSH từ xa.</li>
 </ol>
 <form method="post" action="/network/remote-ssh/enable" class="remote-ssh-form">
  <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
  <label class="remote-ssh-field"><span>Tên miền SSH</span><input type="text" name="hostname" value="<?=tms_h($remoteSsh['hostname'])?>" placeholder="ssh.thc.io.vn" autocomplete="off" required></label>
  <label class="check-line"><input type="checkbox" name="access_confirmed" value="1"><span>Tôi đã tạo ứng dụng Cloudflare Access cho tên miền này, policy chỉ cho email của tôi.</span></label>
  <div class="row-actions"><button class="btn btn-primary">Bật SSH từ xa</button></div>
 </form>
 <?php else:?>
 <div class="remote-ssh-commands">
  <div class="remote-ssh-command"><span>Windows (PowerShell)</span><code><?=tms_h($remoteSsh['commands']['windows'])?></code><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($remoteSsh['commands']['windows'])?>">Sao chép lệnh</button></div>
  <div class="remote-ssh-command"><span>macOS / Linux</span><code><?=tms_h($remoteSsh['commands']['unix'])?></code><button class="btn btn-secondary btn-small" data-copy="<?=tms_h($remoteSsh['commands']['unix'])?>">Sao chép lệnh</button></div>
 </div>
 <p class="remote-ssh-note">Lần đầu kết nối, trình duyệt sẽ mở trang đăng nhập Cloudflare Access; qua được lớp đó mới tới mật khẩu SSH. Máy khách cần cài sẵn <code>cloudflared</code>.</p>
 <form method="post" action="/network/remote-ssh/disable" class="remote-ssh-form" data-confirm="Tắt SSH từ xa? Đường cứu hộ qua Cloudflare Tunnel sẽ đóng, nhớ xóa Public Hostname SSH trên Cloudflare.">
  <input type="hidden" name="csrf" value="<?=tms_h($csrf)?>">
  <label class="check-line"><input type="checkbox" name="stop_sshd" value="1"><span>Dừng luôn sshd (không còn nhu cầu SSH trong mạng nội bộ). Phiên SSH đang mở sẽ bị ngắt.</span></label>
  <div class="row-actions"><button class="btn btn-danger-outline">Tắt SSH từ xa</button></div>
 </form>
 <?php endif;?>
 <p class="remote-ssh-note">Bảo mật: TMS-OS không lưu mật khẩu SSH. Hãy đặt mật khẩu mạnh bằng lệnh <code>passwd</code> trong Termux, tốt hơn nữa là dùng khóa SSH (<code>~/.ssh/authorized_keys</code>). Bật/tắt được ghi nhật ký tại <code>~/logs/services/remote-ssh.log</code>.</p>
</section>
<?php require dirname(__DIR__).'/layouts/footer.php';?>
