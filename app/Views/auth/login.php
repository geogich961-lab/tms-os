<?php
$title = 'Đăng nhập';
$showShell = false;
require dirname(__DIR__) . '/layouts/header.php';
?>
<main class="auth-shell">
  <section class="login-card">
    <div style="text-align: center;">
      <img class="brand-logo login-logo" src="<?= tms_h(tms_brand_icon('logo')) ?>" alt="TMS OS" style="margin-bottom: 10px;">
      <p class="brand-tagline" style="color: #ed1d24; font-weight: 600; margin-bottom: 20px;">Mini Android VPS by THCGaming</p>
    </div>
    <?php if (!empty($notice)): ?>
      <div class="alert alert-success"><?= tms_h($notice) ?></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= tms_h($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($waiting)): ?>
      <div class="alert alert-success" id="login-approval-waiting">
        <strong>Đang chờ phê duyệt qua Telegram.</strong><br>
        Thiết bị này chưa được tin cậy. Hãy bấm <strong>Phê duyệt</strong> trong tin nhắn Telegram vừa gửi tới bạn trong 5 phút; không phê duyệt, đăng nhập sẽ bị từ chối.
        <span id="login-approval-countdown"></span>
      </div>
      <p class="muted" style="text-align:center"><a href="/login">Quay lại đăng nhập</a></p>
      <script>
      (function(){
        var id=<?= json_encode($waiting['id']) ?>, token=<?= json_encode($waiting['browser_token']) ?>;
        var next=<?= json_encode($next ?? '/dashboard') ?>;
        var expiresAt=<?= (int)$waiting['expires_at'] ?>*1000;
        var box=document.getElementById('login-approval-waiting');
        var countdown=document.getElementById('login-approval-countdown');
        function tick(){
          var left=Math.max(0,Math.round((expiresAt-Date.now())/1000));
          if(countdown) countdown.textContent=' Còn khoảng '+Math.floor(left/60)+':'+String(left%60).padStart(2,'0')+'.';
        }
        tick(); var timer=setInterval(tick,1000);
        function finish(html,isError){
          clearInterval(timer);
          if(isError) box.className='alert alert-error';
          box.innerHTML=html;
        }
        function poll(){
          fetch('/login/approval-status',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({id:id,token:token,next:next})})
            .then(function(r){ if(!r.ok) throw new Error('http '+r.status); return r.json(); })
            .then(function(data){
              if(data.status==='approved'){ finish('<strong>Đã được phê duyệt.</strong> Đang vào panel…',false); location.href=data.next||next; return; }
              if(data.status==='denied'){ finish('<strong>Đăng nhập đã bị từ chối qua Telegram.</strong> Hãy đăng nhập lại nếu muốn gửi yêu cầu mới.',true); return; }
              if(data.status==='expired'||data.status==='invalid'){ finish('<strong>Yêu cầu phê duyệt đã hết hạn.</strong> Hãy đăng nhập lại để gửi yêu cầu mới.',true); return; }
              setTimeout(poll,3000);
            })
            .catch(function(){ setTimeout(poll,3000); });
        }
        setTimeout(poll,1500);
      })();
      </script>
    <?php else: ?>
    <form method="post" action="/login" class="stack">
      <input type="hidden" name="csrf" value="<?= tms_h($csrf) ?>">
      <input type="hidden" name="next" value="<?= tms_h($next ?? '/dashboard') ?>">
      <label><span>Tài khoản</span><input name="username" required></label>
      <label><span>Mật khẩu</span><input type="password" name="password" required></label>
      <button class="btn btn-primary btn-block">Đăng nhập</button>
    </form>
    <?php endif; ?>
  </section>
</main>
<?php require dirname(__DIR__) . '/layouts/footer.php'; ?>
