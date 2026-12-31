<?php $ui=tms_ui_settings(); ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <title>TMS OS - Mini Android VPS</title>
    <link rel="stylesheet" href="/assets/app.css?v=<?=tms_asset_version()?>">
    <link rel="manifest" href="/tms-pwa-v21.json?v=<?=tms_asset_version()?>">
    <link rel="icon" type="image/png" href="/assets/favicon.png?v=<?=tms_asset_version()?>">
    <meta name="theme-color" content="#a70e13">
    <style>
        /* Atmosphere: vật liệu chalk nhạt không viền, thẻ nổi, nút keycap
           bấm lún, đỏ chuyển sắc TMS-OS làm nhấn chủ đạo (V17.1.32). */
        :root{
            --chalk-50:#fbfcfd;--chalk-100:#f7f9fb;--chalk-350:#edf1f5;--chalk-600:#dfe5ec;
            --chalk-700:#d1dae3;--chalk-800:#c9d2dc;--ink:#1f2733;--ink-2:#46505e;--ink-3:#5c6775;
            --red-grad:linear-gradient(45deg,#a70e13,#ed1d24,#a70e13);
            --raise:0 0 3px rgb(31 39 51/8%),-6px -6px 14px rgb(255 255 255/70%),10px 12px 28px rgb(31 39 51/14%),inset 0 1px 0 #fff;
            --well:inset 0 0 3px rgb(31 39 51/12%),inset 5px 5px 12px rgb(31 39 51/16%),inset -4px -4px 10px rgb(255 255 255/75%);
        }
        body{
            margin:0;padding:20px 14px;background:var(--chalk-600);min-height:100vh;min-height:100dvh;
            display:flex;align-items:center;justify-content:center;color:var(--ink);
            font-family:system-ui,-apple-system,"Segoe UI",Roboto,"Helvetica Neue",sans-serif;
        }
        .landing-container{
            width:100%;max-width:500px;padding:34px 26px;text-align:center;
            display:flex;flex-direction:column;gap:20px;border-radius:30px;
            background:linear-gradient(160deg,var(--chalk-100),var(--chalk-350));box-shadow:var(--raise);
        }
        .brand-section{display:flex;align-items:center;justify-content:center;gap:18px;text-align:left}
        .brand-logo-large{
            width:92px;height:92px;object-fit:contain;border-radius:22.5%;
            box-shadow:0 4px 0 #7d0a0e,0 12px 22px rgb(237 29 36/35%),inset 0 1px 0 rgb(255 255 255/50%);
        }
        .brand-info{color:var(--ink-2);font-weight:600;font-size:1rem;line-height:1.45}
        .brand-info p{margin:6px 0}
        .version-tag{
            display:inline-block;font-weight:800;font-size:1.05rem;margin-top:6px;color:#a70e13;
            background:var(--chalk-700);box-shadow:inset 2px 2px 5px rgb(31 39 51/16%),inset -1px -1px 3px rgb(255 255 255/75%);
            padding:4px 14px;border-radius:999px;
        }
        .intro-box{
            background:var(--chalk-700);box-shadow:var(--well);color:var(--ink-2);
            padding:24px;border-radius:26px;text-align:left;font-size:.98rem;line-height:1.65;font-weight:600;
        }
        .btn-landing,.btn-install{
            display:block;text-align:center;text-decoration:none;border-radius:18px;font-weight:800;
            transition:transform 260ms cubic-bezier(.2,.7,.2,1),box-shadow 260ms cubic-bezier(.2,.7,.2,1);
        }
        .btn-landing{
            background:var(--red-grad);color:#fff;padding:20px;font-size:1.4rem;
            box-shadow:0 5px 0 #7d0a0e,0 12px 24px rgb(237 29 36/35%),inset 0 1px 0 rgb(255 255 255/50%);
        }
        .btn-install{
            background:linear-gradient(180deg,var(--chalk-50),#eef2f6);color:var(--ink);
            padding:17px;font-size:1.12rem;line-height:1.3;
            box-shadow:0 5px 0 var(--chalk-800),0 10px 20px rgb(31 39 51/14%),inset 0 1px 0 #fff;
        }
        .btn-landing:active,.btn-install:active{transform:translateY(4px);transition-duration:90ms}
        .btn-landing:active{box-shadow:0 1px 0 #7d0a0e,0 5px 12px rgb(237 29 36/35%),inset 0 1px 0 rgb(255 255 255/50%)}
        .btn-install:active{box-shadow:0 1px 0 var(--chalk-800),0 4px 10px rgb(31 39 51/10%),inset 0 1px 0 #fff}
        @media (prefers-reduced-motion:reduce){.btn-landing,.btn-install{transition-duration:1ms}.btn-landing:active,.btn-install:active{transform:none}}
        @media (min-width:768px){.landing-container{max-width:560px}}
    </style>
</head>
<body>
    <div class="landing-container">
        <div class="brand-section">
            <img src="/assets/logo-landing.png?v=<?=tms_asset_version()?>" alt="TMS OS" class="brand-logo-large">
            <div class="brand-info">
                <p>• Bạn đang sử dụng TMS OS Tận dụng thiết bị Android cũ thành một mini VPS.</p>
                <p>• Phiên bản hiện tại<br><span class="version-tag"><?=tms_h(preg_replace('/^Platform /','',$build))?></span></p>
            </div>
        </div>

        <div class="intro-box">
            Giới thiệu: TMS OS là một dự án được xây dựng bằng AI, nên không tránh khỏi các sai sót và lỗi không mong muốn, THCGaming chỉ đưa vào các tính năng phù hợp với nhu cầu cá nhân. Nếu các bạn có nhiều ý tưởng hơn, muốn thêm nhiều tính năng hữu ích hơn có thể góp ý cho mình để tiếp tục cập nhật thêm vào các phiên bản sắp tới, rất cảm ơn sự quan tâm và góp ý của các bạn.
        </div>

        <a href="/dashboard" class="btn-landing">Truy cập Panel</a>

        <a href="#" class="btn-install" onclick="tmsInstallPWA(event)">Thêm TMS OS<br>lên màn hình chính</a>
    </div>

    <script>
        let deferredPrompt;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            // Hiện nút cài đặt khi trình duyệt sẵn sàng
            const btn = document.querySelector('.btn-install');
            if (btn) btn.style.display = 'block';
        });

        function tmsInstallPWA(e) {
            e.preventDefault();
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        const btn = document.querySelector('.btn-install');
                        if (btn) btn.style.display = 'none';
                    }
                    deferredPrompt = null;
                });
            } else {
                // Kiểm tra xem có đang ở chế độ standalone không (đã cài đặt)
                const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
                if (isStandalone) {
                    alert('TMS OS đã được cài đặt trên màn hình chính.');
                    return;
                }
                
                // Check if iOS
                const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
                if (isIOS) {
                    alert('Để cài đặt trên iOS: Chạm vào nút Chia sẻ trong Safari và chọn "Thêm vào Màn hình chính".');
                } else {
                    alert('Trình duyệt của bạn chưa sẵn sàng hoặc không hỗ trợ cài đặt tự động. Vui lòng sử dụng menu trình duyệt (ba chấm) để chọn "Cài đặt ứng dụng" hoặc "Thêm vào màn hình chính".');
                }
            }
        }
        
        // Ẩn nút nếu đã cài đặt
        window.addEventListener('DOMContentLoaded', () => {
            const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
            if (isStandalone) {
                const btn = document.querySelector('.btn-install');
                if (btn) btn.style.display = 'none';
            }
        });

        // Đăng ký Service Worker tại Landing Page
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js?v=<?=tms_asset_version()?>')
                    .then(reg => console.log('SW Registered'))
                    .catch(err => console.log('SW Error:', err));
            });
        }
    </script>
</body>
</html>
