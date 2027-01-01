# Kênh thử nghiệm V16.1.0

- [x] Kiểm tra thay đổi V16.1.0 hiện có, mã nguồn chưa commit và trạng thái nhánh `main`.
- [x] Xác nhận các tệp ứng dụng nhúng, đặc biệt Typecho Việt Hóa, không bị loại khỏi nhánh thử nghiệm.
- [x] Tạo nhánh GitHub riêng `develop-v16.1.0` từ mã nguồn V16.1.0 hiện tại, không tạo GitHub Release.
- [x] Thêm script cập nhật nội bộ có sao lưu an toàn, chỉ tải từ nhánh `develop-v16.1.0`.
- [x] Kiểm tra cú pháp script và xác thực URL raw GitHub của kênh thử nghiệm.
- [x] Chuẩn bị đúng một lệnh Termux để điện thoại cài đặt/cập nhật bản thử nghiệm.
- [x] Tích hợp lệnh quay về mã nguồn trước thử nghiệm khi cần.

## Khắc phục lỗi cập nhật nội bộ

- [x] Kiểm tra logic `start-tms.sh` và điều kiện tiến trình Nginx/PHP trước khi restart.
- [x] Sửa script test để dừng tiến trình đang chiếm cổng trước khi khởi động lại dịch vụ.
- [x] Sửa điều kiện kiểm tra script khởi động sau rollback, không phụ thuộc nhầm vào quyền thực thi.
- [x] Kiểm tra đường khôi phục khi health check trả về HTTP 500.
- [x] Đồng bộ bản sửa restart lên `develop-v16.1.0` mà không tác động `main` hoặc GitHub Release.
- [x] Cung cấp lệnh khôi phục panel an toàn cho điện thoại trước lần test tiếp theo.

## Sửa Cron Jobs và Telegram

- [x] Xác định hàm toast chuẩn được nạp trong layout panel thay cho `tms_toast` không tồn tại.
- [x] Sửa JavaScript lưu Telegram và tất cả hành động Cron để không dừng vì lỗi thông báo.
- [x] Kiểm tra endpoint lưu Telegram không trả về dữ liệu nhạy cảm.
- [ ] Kiểm tra cú pháp view/controller và đồng bộ bản vá lên nhánh `develop-v16.1.0`.
- [ ] Hướng dẫn cập nhật lại kênh test và dùng Bot Token mới an toàn.

## Khắc phục bộ thực thi Cron

- [ ] Kiểm tra cách `CronJobService` tạo crontab và yêu cầu gói `cronie` trên Termux.
- [ ] Kiểm tra script khởi động TMS có kích hoạt dịch vụ cron sau cập nhật hay không.
- [ ] Bổ sung cơ chế khởi tạo `crond` không cần root, có PID file và tránh chạy trùng.
- [ ] Xác nhận wrapper ghi lại trạng thái chạy/thành công/thất bại đúng vào danh sách job.
- [ ] Xác thực cron mẫu mỗi phút trong môi trường Termux tương thích và đồng bộ nhánh test.
- [ ] Cung cấp lệnh kiểm tra dịch vụ cron trên điện thoại sau khi cập nhật.

## Khắc phục Job ID Cron rỗng

- [x] Chặn trường ID rỗng từ form tạo hoặc sửa Cron Job.
- [x] Chuẩn hóa tự động các cron job cũ không có ID hợp lệ.
- [x] Xác nhận dòng crontab luôn truyền Job ID hợp lệ tới `cron-wrapper.php`.
- [ ] Đồng bộ bản vá lên `develop-v16.1.0` và hướng dẫn người dùng kiểm tra lại.

## Xác thực thông báo Telegram của Cron

- [x] Kiểm tra phản hồi Telegram API thay vì chỉ trạng thái lệnh Cron.
- [x] Lưu kết quả giao thông báo an toàn, không lưu hoặc hiển thị Bot Token.
- [x] Hiển thị kết quả gửi Telegram gần nhất trên trang Cron Jobs.
- [ ] Kiểm thử và đồng bộ bản vá lên `develop-v16.1.0`.

## Khắc phục lỗi giao Telegram

- [x] Lấy thông báo lỗi Telegram đã được làm sạch từ tác vụ Cron trên điện thoại.
- [x] Xác định nguyên nhân cấu hình, xác thực hoặc kết nối dựa trên mã lỗi thực tế: Chat ID đang là ID bot.
- [ ] Thay Chat ID bằng ID người dùng hoặc nhóm hợp lệ, không thay Bot Token.
- [ ] Kiểm tra lại trạng thái `Đã gửi` bằng Cron Job trên thiết bị thật.

## Hoàn thiện giao diện Cron Job Manager

- [x] Rà soát layout, màu sắc và thành phần dùng chung của giao diện TMS OS.
- [x] Thiết kế lại phần tổng quan Cron, danh sách tác vụ và trạng thái Telegram dễ quét.
- [x] Tối ưu biểu mẫu tạo/sửa tác vụ và cấu hình Telegram cho màn hình điện thoại.
- [ ] Kiểm tra responsive, cú pháp PHP/JavaScript và đồng bộ lên `develop-v16.1.0`.

## Khắc phục giao diện Cron bị vỡ

- [x] Cô lập nguyên nhân: build `V16.1.0-TEST` không được nhận diện, khiến trình duyệt giữ CSS cũ và SVG phóng đại.
- [x] Buộc làm mới CSS/JavaScript sau mỗi lần cập nhật kênh nội bộ và nhận diện đúng build TEST.
- [ ] Xác thực hiển thị trên desktop và mobile trước khi đẩy lại nhánh thử nghiệm.

## Khôi phục shell chung cho Cron

- [x] Xác minh biến hoặc luồng render khiến Cron bỏ qua layout `os-shell`.
- [x] Khôi phục sidebar, header di động, footer và toast dùng chung cho Cron Jobs.
- [ ] Kiểm tra không phát sinh lỗi menu, toast hoặc dialog trên desktop và mobile trước khi đồng bộ.

## Lệnh trạng thái qua Telegram

- [x] Chọn webhook HTTPS bảo mật để phản hồi lệnh gần như tức thì.
- [x] Thiết kế lệnh `/status`, giới hạn Chat ID và nội dung phản hồi không chứa bí mật.
- [x] Thu thập thông tin thiết bị, tài nguyên và dịch vụ TMS OS có sẵn trên Termux.
- [x] Thêm webhook HTTPS có secret, chống gửi trùng, giới hạn kích thước payload và endpoint quản trị có xác thực/CSRF.
- [x] Thêm kiểm thử service cho secret thiếu/sai, sai Chat ID, lệnh không hỗ trợ, chống trùng và báo cáo an toàn.
- [ ] Kiểm thử bot trả lời trên điện thoại và đồng bộ lên `develop-v16.1.0`.

## Báo cáo truy cập Telegram theo giờ

- [x] Kiểm tra định dạng và vị trí access log Nginx của panel cùng các website do TMS OS quản lý.
- [x] Chọn chế độ chi tiết quản trị: IP đầy đủ, số lượt theo panel/website; loại trừ URL truy vấn, cookie, token và log thô.
- [x] Xác định chính sách riêng tư: tổng hợp IP/đếm truy cập, loại trừ URL truy vấn và không đưa log thô vào Telegram.
- [x] Thiết kế tác vụ theo giờ chạy bằng Cron runtime hiện có, không phụ thuộc tác vụ bên ngoài.
- [x] Tạo dịch vụ tổng hợp, lưu mốc xử lý chống báo trùng và gửi Telegram có xác nhận API.
- [x] Bổ sung điều khiển bật/tắt, gửi thử và trạng thái an toàn vào giao diện Cron Jobs.
- [x] Kiểm thử với access log mô phỏng, cấu hình trusted-proxy, endpoint bị chặn khi chưa đăng nhập và không rò token/URL nhạy cảm.
- [ ] Đồng bộ nhánh thử nghiệm và kiểm thử báo cáo thực tế trên điện thoại.
- [ ] Kiểm thử báo cáo thực tế trên điện thoại trước khi xem xét phát hành ổn định.

## Khôi phục IP khách thật qua Cloudflare Tunnel

- [x] Xác minh header IP mà cloudflared thực tế chuyển vào Nginx và nguyên nhân access log ghi `127.0.0.1`.
- [x] Chỉ chọn header đáng tin cậy từ kết nối loopback của cloudflared, không cho truy cập trực tiếp giả IP.
- [x] Bổ sung tương thích Tunnel trong Nginx, bộ tổng hợp báo cáo và website mới tạo.
- [x] Kiểm thử Nginx thực với `CF-Connecting-IP` và fallback `X-Forwarded-For`.
- [ ] Đồng bộ nhánh thử nghiệm và kiểm thử IP công khai thật, IP LAN trực tiếp trên điện thoại.

## Phát hành ổn định V16.1.0

- [x] Rà soát commits, thay đổi tệp và kết quả kiểm thử trên `develop-v16.1.0`.
- [x] Chuẩn hóa metadata phiên bản từ build TEST sang V16.1.0 ổn định.
- [x] Chạy bộ kiểm thử phát hành, kiểm tra trình cài đặt và luồng cập nhật từ `main`.
- [x] Hợp nhất bản đã xác nhận vào `main`, tạo tag và GitHub Release V16.1.0.
- [x] Xác minh release, asset và hướng dẫn cập nhật một chạm sau phát hành.

## Hotfix bộ cài sau phát hành V16.1.0

- [x] Tái hiện gói source từ `main` và xác định vì sao thư mục `storage` không tồn tại sau giải nén.
- [x] Sửa bộ cài repair để tạo các thư mục runtime bắt buộc mà không đụng dữ liệu hiện có.
- [x] Kiểm thử repair với dữ liệu SQLite, website và cấu hình đã tồn tại.
- [x] Đóng gói, xác minh checksum và phát hành hotfix có hướng dẫn cập nhật an toàn.

## Khắc phục báo cáo Telegram không xác nhận sau V16.1.1

- [ ] Rà soát luồng gửi báo cáo, trạng thái đã làm sạch và dữ liệu cấu hình Telegram được giữ sau repair.
- [ ] Tái hiện phản hồi không thành công bằng transport giả, không gọi Telegram thật.
- [ ] Sửa nguyên nhân và thêm hồi quy cho gửi thử/lịch chạy mỗi giờ.
- [ ] Phát hành bản vá cùng hướng dẫn kiểm tra không cần nhập lại bí mật.

## Khắc phục Nginx chặn báo cáo IP sau V16.1.1

- [x] Tái hiện chính xác lỗi kiểm tra cấu hình Nginx trên luồng repair/Termux.
- [x] Phân biệt lỗi thiếu mô-đun với lỗi cú pháp hoặc vị trí chỉ thị Nginx.
- [x] Sửa migration tương thích mà vẫn chỉ tin header IP từ Cloudflare Tunnel loopback.
- [x] Kiểm thử cấu hình thật, bật báo cáo và gửi Telegram trước khi phát hành hotfix.

## Khắc phục worker Cron báo cáo tự động sau V16.1.2

- [x] Tái hiện lỗi thiếu UnifiedSystemCoreService khi chạy scripts/access-report.php độc lập.
- [x] Sửa thứ tự nạp lớp cho worker mà không ảnh hưởng panel hoặc webhook Telegram.
- [x] Thêm hồi quy bootstrap Cron, lỗi được làm sạch và không lộ đường dẫn hay cấu hình nhạy cảm.
- [x] Kiểm thử package/release và phát hành hotfix có hướng dẫn xác nhận lịch tự động.

## Khắc phục Cloudflare Tunnel 1033 sau repair V16.1.3

- [x] Đối chiếu luồng repair/start-tms với điều kiện khởi động cloudflared và file cấu hình Tunnel.
- [x] Sửa cơ chế phục hồi connector sau cập nhật, không đọc hoặc ghi lộ token/certificate Tunnel.
- [x] Thêm hồi quy trạng thái dịch vụ và hướng dẫn khôi phục tức thời an toàn.
- [x] Kiểm thử package rồi phát hành hotfix nếu lỗi thuộc mã nguồn.

## Khắc phục đổi mật khẩu quản trị làm mất quyền đăng nhập

- [x] Tái hiện đổi mật khẩu và đăng nhập lại bằng kho dữ liệu kiểm thử cô lập.
- [x] Đối chiếu nơi ghi, định dạng hash và nơi xác minh thông tin quản trị.
- [x] Sửa lỗi cùng hồi quy cho mật khẩu cũ/mới và lệnh khôi phục an toàn.
- [x] Kiểm thử package rồi phát hành hotfix có hướng dẫn khôi phục truy cập panel.

## Khắc phục website default hiển thị nhưng không thể xóa

- [x] Tái hiện sự khác biệt giữa website được phát hiện từ Nginx và registry quản lý.
- [x] Sửa thao tác xóa default theo quy tắc an toàn, không tác động website khác.
- [x] Thêm hồi quy cho xóa website default và website có registry bình thường.
- [x] Kiểm thử package rồi phát hành hotfix cùng hướng dẫn thao tác trong panel.

## Khẩn cấp: Cloudflare Hosting trống cấu hình tại V16.1.6

- [x] Xác định tệp cấu hình và đường dẫn lưu API Token, tunnel và hostname Cloudflare.
- [x] Đối chiếu điều kiện giao diện hiển thị token/trạng thái với dữ liệu cấu hình thực tế.
- [x] Xác định cách khôi phục dữ liệu hiển thị mà không tạo hoặc xóa tunnel đang hoạt động.
- [x] Chuẩn bị hướng dẫn kiểm tra an toàn trên điện thoại và phương án sửa lỗi bền vững; phát hành GitHub Release V16.1.7.

## Khẩn cấp: Cloudflare account-info HTTP 400 sau V16.1.7

- [x] Đối chiếu phản hồi `account-info` 400 với trạng thái UI/tunnel/route đã khôi phục.
- [x] Sửa endpoint hoặc xử lý phản hồi lỗi để không làm mất các trạng thái Cloudflare hợp lệ.
- [x] Thêm hồi quy và xác minh không tác động tunnel, domain, Remote Access hoặc cấu hình tối ưu.
- [x] Đóng gói hotfix, phát hành GitHub Release V16.1.8 và chuẩn bị hướng dẫn cập nhật an toàn.

## Hướng dẫn quyền Cloudflare API Token sau V16.1.8

- [x] Đối chiếu lỗi xác thực Zone từ giao diện với các quyền API Token Cloudflare cần có.
- [x] Hướng dẫn tạo token tối thiểu có Zone Read, DNS Edit và Cloudflare Tunnel Edit đúng phạm vi account/zone.
- [x] Hướng dẫn thay token an toàn trong TMS OS và xác minh dropdown Domain mà không thay đổi tunnel hoặc DNS đang hoạt động.

## Khẩn cấp: Token Cloudflare đã lộ và báo Invalid access token

- [x] Hướng dẫn thu hồi token đã lộ và tạo token thay thế với đúng quyền/phạm vi.
- [x] Xác minh token mới trong TMS OS mà không thay đổi tunnel token, route DNS hoặc hostname đang chạy.

## Khẩn cấp: Gắn thc.io.vn vào website cổng 8083 trả HTTP 400

- [x] Truy vết điều kiện backend làm endpoint attach từ chối hostname gốc dù token và Zone đã hợp lệ.
- [x] Sửa an toàn luồng gắn hostname, bảo toàn tunnel, game.thc.io.vn, panel và DNS hiện có.
- [x] Kiểm thử hồi quy attach hostname gốc/subdomain và phát hành hotfix V16.1.9 nếu cần.

## Khẩn cấp: Attach vẫn HTTP 400 sau V16.1.9

- [x] Lấy phản hồi lỗi attach đã được làm sạch từ API thực tế và đối chiếu với mã V16.1.9.
- [x] Sửa điều kiện/định dạng API Cloudflare còn thiếu mà không ghi đè ingress hiện hữu.
- [x] Thêm hồi quy và phát hành hotfix V16.1.10 để xác minh gắn `thc.io.vn` vào cổng 8083.

## Khẩn cấp: Cloudflare từ chối service URL tms-os:8083

- [x] Chuẩn hóa service website nội bộ thành URL loopback có scheme trước khi ghi ingress.
- [x] Thêm hồi quy cho website registry cũ trả về dạng `tên-site:cổng` và URL hợp lệ sẵn có.
- [x] Kiểm thử và phát hành hotfix V16.1.10; chờ người dùng xác minh gắn hostname gốc vào cổng 8083.

## Khẩn cấp: Route chưa hiển thị ngay sau khi Cloudflare nhận ingress

- [x] Truy vết phản hồi PUT/GET cấu hình tunnel và cơ chế đồng bộ route sau khi token đã đủ quyền.
- [x] Xử lý độ trễ hoặc khác biệt phản hồi Cloudflare mà không tự ghi đè ingress, DNS hay hostname cũ.
- [x] Thêm hồi quy, phát hành hotfix V16.1.11 và xác minh ZIP/checksum; chờ xác nhận gắn `thc.io.vn` vào cổng 8083 trên thiết bị.

## Khẩn cấp: Điều khiển Tunnel trả HTTP 502/530

- [x] Truy vết luồng dừng/khởi động Cloudflare Tunnel: panel đang chạy qua chính tunnel sẽ mất đường trả HTTP ngay khi connector bị dừng, dẫn tới 502/530.
- [x] Sửa lỗi điều khiển tunnel: chặn dừng từ panel công khai, cho phép dừng trực tiếp từ localhost/LAN, chặn tạo tunnel trùng và bổ sung đồng bộ route không phá hủy.
- [x] Thêm hồi quy, kiểm thử toàn bộ và phát hành V16.1.12; ZIP/RELEASE.json tải lại từ GitHub có checksum khớp.

## Khẩn cấp: Bộ cài từ chối checksum release hợp lệ

- [x] Đối chiếu checksum nhúng trong `install.sh` với `RELEASE.json` và asset V16.1.12.
- [x] Sửa bộ cài để đọc checksum phát hành hiện hành từ RELEASE.json cùng GitHub Release thay vì giữ checksum tĩnh cũ.
- [x] Kiểm thử cú pháp, toàn bộ hồi quy, manifest/ZIP GitHub Release và install.sh tải lại từ nhánh main trước khi yêu cầu chạy lại.

## Khẩn cấp: Connector Cloudflare chưa kết nối sau cập nhật

- [x] Phân tích: helper đã chủ động che toàn bộ stdout/stderr, vì vậy không báo connector có chạy hay lỗi sau cập nhật.
- [x] Sửa helper để kiểm tra cấu hình/PHP/mã nguồn, báo PID hoặc lỗi khởi động rõ ràng và phát hiện cloudflared thoát sớm mà không làm thay đổi tunnel/DNS/token.
- [ ] Xác nhận lại `panel.thc.io.vn` và các route hoạt động sau khôi phục connector.

## Khẩn cấp: Bật Remote Access làm mất route website gốc

- [x] Tái hiện và xác định vì sao ghi ingress cho `panel.thc.io.vn` làm `thc.io.vn` ngừng phục vụ dù tunnel vẫn healthy.
- [x] Sửa luồng Remote Access để hợp nhất và bảo toàn tất cả ingress hostname hiện có, gồm `thc.io.vn`, `game.thc.io.vn` và `panel.thc.io.vn`.
- [x] Thêm hồi quy, kiểm thử package/release và xác minh ZIP/manifest checksum công khai của V16.1.14.
- [ ] Xác nhận trên thiết bị thật rằng `thc.io.vn`, `game.thc.io.vn` và `panel.thc.io.vn` hoạt động đồng thời sau Repair.

## Khẩn cấp: Asset landing website tại thc.io.vn bị 404

- [ ] Xác định các asset landing đang tham chiếu nhầm `/manus-storage/...` trong môi trường Termux cổng 8083.
- [ ] Đóng gói logo, icon và ảnh hero theo đường dẫn được web server TMS OS phục vụ trực tiếp.
- [ ] Kiểm thử không còn 404 asset/lỗi script trên website sau khi cập nhật, không ảnh hưởng các hostname Cloudflare.

## Trang trạng thái công khai

- [x] Rà soát tuyến public, service Cloudflare và dữ liệu trạng thái có thể công bố an toàn.
- [x] Tạo trang và API trạng thái chỉ đọc cho tunnel cùng các hostname đã quản lý.
- [x] Thêm hồi quy không lộ token/cấu hình riêng, kiểm tra cú pháp/toàn bộ test suite và đóng gói bản cập nhật.
- [x] Phát hành V16.1.15, tải lại ZIP/manifest từ GitHub và xác minh checksum công khai.
- [x] Xác nhận trang `/status` hoạt động trên thiết bị thật sau khi cập nhật.

## Đồng bộ giao diện trang trạng thái

- [x] Đối chiếu header, palette, typography và card trang `/status` với giao diện panel TMS OS hiện hành.
- [x] Thiết kế lại điều hướng/chỉ dẫn công khai và các khối trạng thái để đồng bộ trải nghiệm TMS OS trên điện thoại và tablet.
- [x] Kiểm thử mã PHP/JS, hồi quy dữ liệu API công khai và cache PWA sau khi đồng bộ giao diện.
- [x] Phát hành V16.1.16, tải lại ZIP/RELEASE.json từ GitHub và xác minh checksum cùng asset giao diện.
- [ ] Xác nhận giao diện trang `/status` trên thiết bị sau khi cập nhật.

## Tích hợp trạng thái và đồng bộ App Marketplace

- [x] Tích hợp tóm tắt Tunnel/hostname và liên kết chia sẻ `/status` vào đầu Cloudflare Hosting, không tạo menu/chức năng rời rạc.
- [x] Đồng bộ App Marketplace với shell, header, card, typography, spacing và responsive layout hiện hành của TMS OS.
- [x] Bổ sung hồi quy, kiểm tra cú pháp, toàn bộ test suite và responsive rule mobile/tablet; xác nhận logic cài đặt không thay đổi.
- [x] Phát hành V16.1.17, tải lại ZIP/RELEASE.json từ GitHub và xác minh checksum công khai.
- [x] Xác nhận Cloudflare Hosting và App Marketplace trên thiết bị sau khi cập nhật.

## Khẩn cấp: AdGuard Home báo cài thành công nhưng không hiển thị

- [x] Truy vết trạng thái cài đặt AdGuard Home với service, cổng truy cập và điểm mở ứng dụng trong Marketplace; xác định thiếu xác minh runtime và thiếu điểm hiển thị.
- [x] Sửa luồng cài đặt/khởi động và hiển thị cần thiết, không thay đổi Cloudflare Tunnel, DNS, token hay cấu hình dịch vụ đang chạy.
- [x] Thêm hồi quy và chạy toàn bộ test suite, lint PHP/JS/Bash cùng kiểm tra diff.
- [x] Phát hành V16.1.18, tải lại ZIP/RELEASE.json để xác minh checksum công khai.
- [ ] Xác nhận AdGuard Home khởi chạy và hiển thị trên thiết bị sau khi cập nhật.

## Hồi quy mới: AdGuard Home chỉ hiện toast, không hiển thị mục đã cài

- [x] Tái hiện lỗi sau POST cài đặt và kiểm tra vì sao dữ liệu `Ứng dụng đang cài` không xuất hiện sau reload.
- [x] Sửa phản hồi/thông báo và render Marketplace để hiển thị rõ trạng thái, cổng và điểm mở AdGuard Home.
- [x] Bổ sung test hồi quy cho thứ tự hiển thị mục ứng dụng đã cài, cache version và chạy lại toàn bộ test suite.
- [x] Phát hành V16.1.19 sau khi xác minh checksum công khai; giữ lại bước người dùng xác nhận thiết bị.

## Lỗi mới: gói AdGuard Home không giải nén trên Android

- [ ] Đối chiếu URL, HTTP response, định dạng archive và asset ARM64 thực tế mà trình cài tải xuống.
- [ ] Kiểm tra tương thích Android/Termux và sửa trình cài để phân biệt archive hỏng, asset sai nền tảng và binary không chạy.
- [ ] Bổ sung hồi quy cho tải xuống/giải nén AdGuard Home; không báo thành công nếu chưa cài và khởi chạy được.
- [ ] Đóng gói/phát hành bản vá sau khi kiểm thử và xác nhận lại trên thiết bị.

## Yêu cầu mới: tạm loại bỏ AdGuard Home

- [x] Xóa AdGuard Home khỏi catalog App Marketplace và các luồng khởi động/khôi phục liên quan.
- [x] Giữ lại tài liệu và lịch sử lỗi để có thể tích hợp lại ở giai đoạn sau; không xóa dữ liệu ứng dụng khác.
- [x] Kiểm thử xác nhận Marketplace, File Browser, WordPress, Typecho và Cloudflare không bị ảnh hưởng.
- [x] Đóng gói và phát hành V16.1.20 với đúng `TMS_OS_LATEST.zip` và `RELEASE.json`.
- [x] Tải trực tiếp asset công khai, đối chiếu checksum `e3edc1722a153728a317fbcca306f88aa53e4a635a76e3b631fa6f5a59ee85f3` và kiểm tra ZIP hợp lệ.
- [ ] Người dùng xác nhận Marketplace trên điện thoại không còn hiển thị AdGuard Home.

## Khẩn cấp: Update Center không áp dụng V16.1.20

- [x] Tái hiện và truy vết vì sao Update Center vẫn giữ V16.1.19 sau khi bấm Cập nhật ngay; xác định ZIP V16.1.20 chứa config V16.1.19.
- [x] Đối chiếu release metadata, tên asset, checksum và bước thay thế mã nguồn/ghi phiên bản trên thiết bị.
- [x] Sửa luồng cập nhật một chạm để chỉ báo thành công sau khi phiên bản thực tế đổi, không xóa dữ liệu hoặc cấu hình Cloudflare.
- [x] Bổ sung hồi quy và phát hành V16.1.21; asset công khai đã được tải trực tiếp, ZIP chứa Platform V16.1.21 và checksum khớp.

## Nâng cấp Update Center: tự kiểm tra và quản lý release

- [ ] Gộp giao diện Update Center thành một luồng gọn, tự kiểm tra phiên bản khi mở trang và ẩn nút cập nhật nếu đang ở bản mới nhất.
- [ ] Hiển thị rõ phiên bản hiện tại, bản mới nhất và danh sách release GitHub để người dùng chọn nâng cấp hoặc hạ cấp.
- [ ] Thêm cảnh báo hạ cấp, yêu cầu xác nhận sao lưu trước thao tác có rủi ro và giữ rollback an toàn.
- [ ] Hiển thị lựa chọn clear cache sau khi nâng/hạ cấp, đồng thời vẫn cho phép người dùng bỏ qua để tự xóa thủ công.
- [ ] Bổ sung test backend/UI, xác minh responsive và kiểm tra không ảnh hưởng dữ liệu, Tunnel, DNS, token hoặc route.

## Khẩn cấp: installer V16.1.21 lỗi Permission denied khi tạo lock/hash và backup

- [x] Tái hiện và xác định đường dẫn/file lock bị từ chối quyền trong chế độ cài mới và Repair.
- [x] Sửa installer để chuẩn hóa quyền thư mục runtime/backup an toàn trước khi tạo lock, không dùng quyền root và không xóa dữ liệu ngoài lựa chọn của người dùng.
- [x] Bổ sung hồi quy cho hash mật khẩu, lock, backup và hai chế độ cài mới/sửa chữa.
- [x] Phát hành V16.1.22 và hướng dẫn người dùng chạy lại an toàn trên thiết bị mới.

## Bổ sung: hash password vẫn thất bại trên Android Termux

- [x] Tách và kiểm tra riêng bước `password_hash`, không gộp với lỗi backup/lock.
- [x] Sửa cơ chế tạo hash để xử lý được môi trường Termux không tạo được file tạm hoặc lock.
- [x] Thêm hồi quy xác nhận hash hợp lệ và tạo được `panel-secret.php` trong cài mới lẫn Repair.

## Khẩn cấp: V16.1.22 ZIP/RELEASE.json không khớp SHA-256 sau khi tải GitHub

- [x] Kiểm tra trạng thái commit, tag, release và toàn bộ asset V16.1.22 trên GitHub.
- [x] Tái hiện bằng URL tag và URL latest, đồng thời kiểm tra redirect/cache và checksum nhiều lần.
- [x] Truy vết quy trình build để loại bỏ khả năng manifest chứa checksum cũ hoặc asset bị thay thế không đồng bộ.
- [x] Sửa quy trình đóng gói/phát hành theo nguyên tắc tạo ZIP một lần, tính checksum một lần và upload manifest tương ứng.
- [x] Xác minh ZIP công khai giải nén được và checksum khớp RELEASE.json trước khi hướng dẫn người dùng cài lại.

## Khẩn cấp: cài mới V16.1.22 vẫn lỗi tạo lock Permission denied

- [x] Xác định chính xác lock file/thư mục và nhánh installer đang được thiết bị tải.
- [x] Mô phỏng quyền thư mục Termux không ghi được và phân biệt lỗi lock với lỗi hash/TMPDIR.
- [x] Sửa installer để lock nằm trong thư mục runtime riêng có quyền ghi, có fallback an toàn và không dùng quyền root.
- [x] Bổ sung hồi quy riêng cho cài mới, Repair và trường hợp chạy installer từ thư mục không ghi được.
- [x] Đóng gói, phát hành và xác minh asset công khai trước khi yêu cầu người dùng chạy lại.

## Khẩn cấp: V16.1.23 vẫn không cài được trên thiết bị mới

- [x] Thu thập toàn bộ log quanh dòng lỗi và xác định installer/phiên bản thực tế đang chạy.
- [x] Phân biệt lock của apt/pkg với lock `.tms-os` hoặc lock do tiến trình dịch vụ tạo.
- [x] Kiểm tra quyền sở hữu/quyền ghi của `$HOME`, `$PREFIX` và các đường dẫn lock trên Termux.
- [x] Chỉ sửa và phát hành bản mới sau khi tái hiện đúng nguyên nhân, có test hồi quy tương ứng.
- [x] Xác nhận quyền bộ nhớ dùng chung đã cấp nhưng lỗi lock vẫn tái diễn; không coi `termux-setup-storage` là biện pháp sửa lock nội bộ.

## Khẩn cấp: lỗi lock tại bước tạo tài khoản quản trị trên Android cũ

- [x] Đối chiếu dòng 454 trong installer với lệnh thực tế gây `Permission denied (13)`.
- [x] Kiểm tra riêng đường dẫn backup, file hash, file secret và lock/session của PHP tại bước [5/7].
- [x] Sửa cơ chế tạo tài khoản để không phụ thuộc file tạm hoặc thư mục không ghi được.
- [x] Bổ sung hồi quy cho SQLite + tài khoản quản trị trên môi trường quyền hạn chế.

## Khẩn cấp: PHP Engine không khởi động ở bước [6/7]

- [x] Xác định lệnh khởi động PHP thực tế, binary được dùng và file cấu hình PHP/CGI-FPM.
- [x] Thu thập log PHP, PID, cổng và lỗi cấu hình trên môi trường Android/Termux cũ.
- [x] Sửa cơ chế khởi động có fallback tương thích, không báo thành công giả.
- [x] Bổ sung hồi quy cho PHP startup, nginx upstream và trạng thái dịch vụ sau cài mới.

## Khẩn cấp: thiết bị vẫn chạy mã cũ tại dòng 454 sau V16.1.25

- [ ] Tải ZIP tag và latest, kiểm tra nội dung `scripts/install.sh` thực tế bên trong.
- [ ] Đối chiếu dòng ghi `panel-secret.php` và xác nhận có `php -n` trong asset public.
- [ ] Kiểm tra installer một dòng trên `main` có trỏ đúng asset/version hay không.
- [ ] Nếu asset sai, thay bằng ZIP được build lại từ commit chính xác rồi xác minh checksum trước khi yêu cầu chạy lại.

## Khẩn cấp: V16.1.25 vượt checksum nhưng PHP Engine vẫn thất bại ở [6/7]

- [ ] Đọc log `~/logs/services/php-engine.log` và xác định mã lỗi runtime thực tế trên thiết bị.
- [ ] Đối chiếu lệnh PHP-FPM/CGI, PID, cổng 9000 và quyền ghi log/socket.
- [ ] Sửa engine để không báo thất bại giả và tương thích Android/Termux cũ.
- [ ] Bổ sung test hồi quy cho trạng thái process, port và nginx upstream.
- [ ] Chỉ phát hành bản tiếp theo sau khi xác minh lỗi bằng log và test thực tế.

## Khẩn cấp: PHP Engine lock nội bộ bị Permission denied

- [ ] Đối chiếu thông báo trong `php-engine.log` với toàn bộ lệnh tạo lock của `tms-php-engine.sh`.
- [ ] Xác định đường dẫn lock thực tế, quyền sở hữu và quyền ghi của thư mục cha trên Termux.
- [ ] Kiểm tra lock cũ có bị tạo bởi phiên bản trước hoặc tiến trình khác hay không.
- [ ] Sửa lock để dùng file trong runtime có quyền ghi, dọn lock stale an toàn và không dùng `chmod -R 777`.
- [ ] Bổ sung hồi quy cho FPM/CGI, lock stale, restart và cài mới.
- [ ] Chỉ tạo release mới sau khi ZIP, manifest và nội dung engine được kiểm tra đồng nhất.

### Kết quả điều tra PHP Engine ngày 2026-08-24

- [x] Log người dùng xác nhận lỗi lặp lại là `Cannot create lock - Permission denied (13)` ngay khi PHP Engine khởi động; không phải lỗi checksum hay quyền bộ nhớ Android.
- [x] Đối chiếu source cho thấy wrapper gọi `php-fpm` hệ thống trước, còn fallback gọi `php-cgi` nhưng vẫn nạp cấu hình PHP mặc định.
- [x] Sửa fallback thành `php-cgi -n -b 127.0.0.1:9000`, đồng thời dọn cả biến thể CGI cũ/mới khi stop hoặc restart.
- [x] Chạy `bash -n` cho toàn bộ script, toàn bộ test PHP trong `tests/*_test.php`, và `git diff --check`; tất cả đạt.
- [ ] Chưa phát hành bản mới; cần đóng gói từ commit sửa này và xác minh nội dung ZIP cùng checksum trước khi đưa người dùng chạy lại.

- [x] Đóng gói V16.1.26 từ commit d620d1176f1bc7c616c0bfa7e3843d48cec57ebe, tính checksum duy nhất và cập nhật manifest.
- [x] Phát hành asset đúng tên `TMS_OS_LATEST.zip` cùng `RELEASE.json` trên GitHub.
- [x] Tải trực tiếp theo URL tag và latest, xác nhận SHA-256 cùng là `d6e8dc0c0d412cdfdd3ff3ca58bbc4167a7e119cda1410df9c7758ceaf302e43`, ZIP giải nén đạt.

## Blocker mới: PHP Engine vẫn thoát trên V16.1.26

- [ ] Thu thập `php-engine.log` ngay sau lần cài sạch V16.1.26 thất bại.
- [ ] Xác định binary thực tế (`php`, `php-cgi`, `php-fpm`), tiến trình, cổng 9000 và đường dẫn PID/lock trên thiết bị.
- [ ] Kiểm tra trực tiếp lệnh PHP-CGI sạch cấu hình và phản hồi TCP trước khi sửa engine.
- [ ] Đối chiếu cấu hình nginx upstream với chế độ PHP thực tế; không phát hành bản mới khi chưa tái hiện được lỗi runtime.

## Bằng chứng mới: PHP binary tự lỗi lock

- [ ] Đối chiếu `php` và `php-cgi` thực tế là binary hay wrapper/script trên Termux.
- [ ] Tìm toàn bộ đường dẫn lock/session/cache mà PHP hoặc package Termux có thể dùng; không suy đoán từ nginx.
- [ ] Kiểm tra quyền và mount của `$HOME`, `$PREFIX`, `$TMPDIR`, `~/.cache` và các thư mục PHP liên quan.
- [ ] Xác định có cần sửa package PHP/Termux trên thiết bị hay chỉ cần thay biến môi trường runtime.
- [ ] Chỉ cập nhật TMS Engine sau khi phép thử `php-cgi -n` độc lập chạy thành công.

## Blocker môi trường Termux/PHP 8.5.1

- [ ] Xác minh PHP 8.5.1 lỗi độc lập với TMS bằng `php -n -r` và `php-cgi -n`.
- [ ] Kiểm tra package, wrapper, file cấu hình và nguồn lock của PHP/Termux; không kết luận chỉ từ quyền thư mục.
- [ ] Xây dựng cách sửa package PHP an toàn, không xóa dữ liệu TMS hoặc dùng `sudo`/`chmod -R 777`.
- [ ] Thêm preflight vào installer để dừng sớm với hướng dẫn rõ nếu PHP native không tạo lock được.
- [ ] Chỉ phát hành bản TMS mới sau khi `php -n -r` và `php-cgi -n` trên môi trường kiểm thử đều thành công.

## Phát hiện gốc: Termux thiếu `$PREFIX/var/tmp`

- [x] Thêm khởi tạo `$PREFIX/var/tmp` trước mọi lệnh PHP/engine và đặt quyền tối thiểu an toàn.
- [x] Ép PHP Engine dùng `$PREFIX/tmp` hoặc runtime temp riêng có thể ghi, không phụ thuộc thư mục bị thiếu.
- [x] Bổ sung kiểm tra `mktemp` và thông báo lỗi phân biệt `No such file or directory` với `Permission denied`.
- [x] Kiểm thử trực tiếp `php -n`, `php-cgi -n` và khởi động engine trên môi trường thiếu `var/tmp`.
- [ ] Chỉ phát hành bản mới sau khi PHP độc lập và toàn bộ installer đạt.

## Blocker mới: panel chưa lắng nghe cổng 8888 sau khi sửa temp

- [ ] Thu thập trạng thái `php-cgi`, `php-fpm`, Nginx và log khởi động trên thiết bị thật.
- [ ] Xác định lệnh `php-cgi` có hỗ trợ tham số khởi động hiện tại và có tạo upstream cổng 9000 không.
- [ ] Sửa luồng `start-tms.sh`/PHP Engine nếu dịch vụ chưa khởi động sau preflight temp.
- [ ] Kiểm thử lại endpoint `127.0.0.1:8888/login` trước khi phát hành V16.1.27.

## 502 sau khi Nginx hợp lệ: PHP upstream không chạy

- [ ] Thu thập exit code và stderr trực tiếp của `php-cgi -n -b 127.0.0.1:9000`, không che lỗi bằng `|| true`.
- [ ] Xác định PHP đang chạy FPM hay CGI và file/đường dẫn lock thực tế từ log.
- [ ] Phân biệt lỗi lock của PHP native với lỗi netlink khi lấy thông tin mạng.
- [ ] Sửa hoặc đưa ra hướng package reinstall an toàn, sau đó xác nhận upstream cổng 9000 và panel HTTP 200.

## Kết luận native PHP-CGI bị lỗi lock

- [ ] Kiểm tra phiên bản package `php`, `php-cgi`, nguồn repo và danh sách file package trên thiết bị.
- [ ] Kiểm tra các biến môi trường Termux có thể ảnh hưởng tới lock, gồm `TMPDIR`, `PREFIX`, `HOME`, `PHP_INI_SCAN_DIR`.
- [ ] Thử cài lại riêng package PHP theo cách không xóa dữ liệu TMS, chỉ sau khi lưu thông tin phiên bản/package.
- [ ] Thêm preflight `php -n -r` và `php-cgi -n` vào installer để dừng sớm với hướng dẫn package rõ ràng.
- [ ] Chỉ phát hành V16.1.27 khi PHP-CGI native chạy được và endpoint panel không còn 502.

## Phân tích package PHP 8.5.1

- [x] Xác nhận `php`/`php-cgi` cùng thuộc package PHP 8.5.1 từ Termux stable/main aarch64.
- [x] Xác nhận `$PREFIX/var/tmp`, `$PREFIX/var/run` và `$HOME/.tms-os/tmp` đã tồn tại sau preflight.
- [x] Xác nhận PHP CLI `php -n -r` chạy được nhưng FastCGI `php-cgi -b` vẫn thoát exit 255 với lỗi lock.
- [ ] Dùng strace để xác định đường dẫn hoặc syscall gây lỗi trong FastCGI.

## Manh mối LD_PRELOAD/termux-exec

- [ ] So sánh `php-cgi -b` với môi trường mặc định và `env -u LD_PRELOAD`.
- [ ] Đọc nội dung log strace đầy đủ nếu syscall trace đã được tạo.
- [ ] Kiểm tra riêng `99-tms-os.ini` bằng PHP-CGI không dùng cấu hình, rồi mới cân nhắc sửa wrapper.
- [ ] Chỉ vô hiệu hóa preload trong tiến trình PHP nếu thử nghiệm xác nhận nguyên nhân, không sửa profile Termux toàn cục.

## Tái thiết kế bộ cài tương thích nhiều thiết bị

- [ ] Xác định ma trận hỗ trợ theo Android API, kiến trúc CPU, nguồn Termux và phiên bản PHP.
- [x] Tách installer thành các giai đoạn preflight, download/verify, backup, install, migrate, health-check và commit.
- [x] Thiết kế rollback an toàn, giữ nguyên website/database/config khi repair thất bại.
- [ ] Xây dựng lựa chọn engine theo kết quả kiểm thử thực tế, không giả định PHP-CGI/FPM luôn hoạt động.
- [x] Tạo báo cáo chẩn đoán một lần để người dùng gửi lại, tránh chạy nhiều lệnh lặp.
- [ ] Kiểm thử trên profile Android/Termux mô phỏng và tối thiểu một thiết bị thật trước khi phát hành.

## Triển khai installer v2: preflight và rollback

- [x] Viết thư viện shell dùng chung cho report, kiểm tra điều kiện và mã lỗi preflight.
- [x] Viết manifest/staging state để rollback theo từng phiên cài.
- [x] Tích hợp preflight vào root installer trước download/ghi dữ liệu.
- [x] Tích hợp backup, staging và rollback vào sub-installer ở chế độ repair/install.
- [x] Bổ sung test shell cho thiếu temp, PHP-CGI fail, Nginx fail, checksum fail và rollback giữ dữ liệu.
- [x] Chạy bash syntax, shell regression, kiểm tra package sạch và cập nhật hướng dẫn test Termux.

## Kiểm thử installer trên Termux thật

- [ ] Chạy `tests/installer_safety_test.sh` trực tiếp trên thiết bị Termux.
- [ ] Chạy probe PHP-CGI native riêng, ghi exit code và stderr không che lỗi.
- [ ] Lưu báo cáo test một file để phân tích, không xóa dữ liệu TMS OS.
- [ ] Phân loại kết quả và quyết định sửa wrapper hay repair package PHP.

## Kiểm thử trên thiết bị Android mới hoàn toàn

- [ ] Cài Termux từ một nguồn duy nhất và xác nhận phiên bản Android/ABI.
- [x] Chạy kiểm tra môi trường không cài TMSản trước khi cài TMS OS.
- [x] Cài riêng package PHP trên thiết bị mới và kiểm tra `php -n` cùng `php-cgi -n -b`.
- [ ] Gửi báo cáo thiết bị để phân loại tương thích trước khi cài TMS OS.
- [ ] Chỉ chạy installer TMS OS sau khi preflight đạt hoặc người dùng xác nhận profile giới hạn.

## PHP 8.5.1 thất bại ở mọi server mode

- [x] Xác nhận `php -S` cũng thoát 255 với `Cannot create lock`, cả có và không có `LD_PRELOAD`.
- [x] Đặt PHP 8.5.1 server mode vào trạng thái không tương thích, không tiếp tục dùng fallback FPM/CGI/built-in.
- [ ] Bổ sung compatibility gate kiểm tra `php -S` hoặc probe server tương đương trước khi tạo cấu hình Nginx.
- [ ] Nghiên cứu package/version PHP thay thế hoặc kiến trúc runtime không phụ thuộc PHP server mode.
- [ ] Không phát hành V16.1.27 cho đến khi có backend PHP chạy thật trên Termux.

## Universal Compatibility Installer

- [ ] Chuẩn hóa capability profile: Android API, ABI, nguồn Termux, dung lượng, quyền ghi, loopback, battery/background và package manager.
- [ ] Xây dựng dependency planner phân biệt dependency bắt buộc, tùy chọn và không tương thích.
- [ ] Tạo preflight report cho biết thiết bị phù hợp với profile nào, còn thiếu gì và lý do từ chối nếu không thể chạy.
- [ ] Tự cài dependency còn thiếu theo từng transaction, xác minh sau mỗi package và không dùng nguồn không được người dùng chấp thuận.
- [ ] Bổ sung health gate cho PHP CLI, PHP server mode, Nginx, SQLite/MariaDB và endpoint panel trước activate.
- [ ] Tích hợp staging, backup, commit và rollback xuyên suốt toàn bộ dependency/install transaction.
- [ ] Thêm chế độ `--diagnose`, `--plan`, `--install`, `--repair` và `--rollback` cho installer một dòng.
- [ ] Kiểm thử nhiều profile Android/Termux, đặc biệt profile PHP CLI đạt nhưng server mode thất bại.
- [ ] Cập nhật tài liệu cài đặt và chỉ phát hành sau khi test trên thiết bị thật đạt.
- [x] Xóa toàn bộ GitHub Releases ngoại trừ V16.1.21 và xác minh tag/release mục tiêu còn nguyên
- [x] Tạo và xác minh backup độc lập của mã nguồn đúng release v16.1.21 trước khi tiếp tục phát triển
- [x] Kiểm thử ma trận Android API/ABI cho v16.1.21 và xác định mức tối thiểu cài đặt thành công
- [x] Tích hợp Universal Compatibility Installer vào payload V16.1.21, đóng gói và cập nhật asset release có checksum mới
- [x] Sửa test matrix live để kỳ vọng mã lỗi 10 cho Android API 23 và chạy lại toàn bộ UCI matrix
- [x] Tạo tập lệnh tự động kiểm tra integrity payload UCI trên nhiều Android API/ABI, có báo cáo và mã thoát rõ ràng
- [x] Thiết lập GitHub Actions chạy verify-uci-payload.sh khi có build mới và chặn phát hành khi kiểm tra thất bại
- [x] Tạo gói pilot Android thật gồm collector log an toàn, checklist cài đặt/repair/rollback và hướng dẫn thử nghiệm
- [x] Soạn hướng dẫn cài đặt TMS OS UCI từng lệnh cho Sony Xperia XZ Premium chạy Android 7
- [x] Khắc phục tải payload GitHub bị curl 56 trên Android 7 bằng retry, IPv4 fallback và kiểm tra checksum
- [x] Khắc phục lỗi `home: unbound variable` trong installer safety preflight trên Android 7
- [x] Đóng gói lại và thay asset payload v16.1.21 cùng RELEASE.json để phát hành bản vá safety preflight
- [x] Chặn installer tiếp tục, bật auto-start và báo thành công khi người dùng hủy xác nhận Cài mới
- [x] Khắc phục PHP engine không khởi động và 502 Bad Gateway trên Xperia Android 7 sau cài mới
- [x] Đồng bộ nút Start/Restart PHP Engine trong Service Manager với launcher runtime đã kiểm thử
- [ ] Khắc phục cài đặt và phát hiện Redis tùy chọn trên Xperia Android 7
- [x] Kiểm tra chỉ đọc trạng thái dịch vụ Xperia: tiến trình, cổng, phản hồi panel/PHP/Redis và auto-start; phát hiện thiếu Termux:Boot cùng Redis chưa được khôi phục sau reboot.
- [x] Hoàn thiện auto-start Xperia: yêu cầu Termux:Boot rõ ràng và khôi phục Redis tùy chọn sau reboot mà không ảnh hưởng PHP/Nginx/SQLite.
- [x] Chuẩn bị TMS OS V17.0.0 ổn định từ nền V16.1.21 với auto-start Termux:Boot và Redis tùy chọn sau reboot.
- [x] Đóng gói, kiểm thử integrity và phát hành GitHub Release V17.0.0.
- [x] Xóa các GitHub Release cũ sau khi V17.0.0 được xác minh, chỉ giữ V16.1.21 và V17.0.0.
- [x] Khắc phục Update Center V17.0.0 trên Xperia: bước xác nhận sau cập nhật phải luôn trả JSON hợp lệ thay vì HTML.
- [x] Khôi phục cập nhật một chạm trực tiếp từ Update Center trên panel V17 cũ: trả JSON trước restart và tự xác minh sau restart, không cần lệnh Termux.
- [x] Phát hành V17.0.1 hotfix để panel V17.0.0 nhận và áp dụng cập nhật trực tiếp; sau xác minh chỉ giữ V16.1.21 và V17.0.1.
- [x] Khắc phục Runtime Package Cloudflare Tunnel V17.0.1 treo request/panel; chuyển cài đặt sang nền có timeout, trạng thái rõ ràng và không ảnh hưởng PHP/Nginx/SQLite.
- [x] Phát hành V17.0.2 để TMS OS V17.0.1 nhận hotfix Runtime Package Cloudflare Tunnel trực tiếp từ Update Center.
- [x] Khắc phục Update Center trên Xperia: V17.0.2 được phát hiện/tải nhưng bước xác minh vẫn báo V17.0.1, bảo đảm cập nhật một chạm thực sự áp dụng payload trước khi thông báo thành công.
- [x] Khắc phục Update Center Xperia bị kẹt ở “Đang xác minh phiên bản (12/12)” hoặc “cập nhật trong hàng đợi” sau khi source đã đổi version; hoàn tất idempotent, có timeout và tự dọn job cũ.
- [ ] Tái hiện và sửa đường nâng trực tiếp từ source V17.0.2 trên Xperia: worker phải áp dụng đúng payload mới, không kẹt ở xác minh/hàng đợi và không phát hành thêm trước khi kiểm chứng tương thích ngược.
- [ ] Ổn định Xperia đang chạy V17.0.3: xử lý lỗi Update Center không kết nối GitHub và đồng bộ release/giao diện để không đề xuất cập nhật mâu thuẫn.
- [ ] Khôi phục truy cập công khai thc.io.vn và taone.thc.io.vn: hoàn tất Cloudflared cài nền, khởi động tunnel an toàn và hiển thị trạng thái tunnel thực tế thay vì chỉ trạng thái DNS/hostname.
- [x] Đối chiếu chỉ đọc tunnel Cloudflare, CNAME của thc.io.vn/taone.thc.io.vn và connector trên Xperia để xác định nguyên nhân Error 1033 mà không thay đổi DNS, ingress hoặc token.
- [x] Xác định nguyên nhân Cloudflared đã cài nhưng tiến trình connector không duy trì replica trên tunnel; chỉ dùng thông báo lỗi đã làm sạch, không để lộ token hay yêu cầu đổi token.
- [ ] Khôi phục phân giải DNS cho Cloudflared trên Xperia: lỗi SRV lookup qua 8.8.4.4 bị timeout làm connector tự dừng; không thay tunnel, token, ingress, CNAME hay dữ liệu TMS OS.
- [x] Thay thế phương án DNS-only VPN không tương thích bằng resolver cục bộ cho cloudflared/Termux, vì VPN 1.1.1.1 không đổi resolver của connector và làm Xperia mất Internet.
- [x] Xử lý tương thích Wi‑Fi công cộng: hotspot đã xác nhận tunnel tạo bình thường 4 kết nối, cần cơ chế tránh DNS UDP timeout riêng cho connector mà không thay DNS Android hoặc Cloudflare.
- [x] Bổ sung chế độ opt-in “Tương thích Wi‑Fi công cộng”: sao lưu, áp dụng và hoàn tác resolver riêng của Termux khi khởi động cloudflared; không thay DNS Android, tunnel, routes hoặc token.
- [x] Đóng gói và phát hành GitHub hotfix V17.0.4 cho Cloudflare resolver, kiểm tra đường nâng từ V17.0.3 qua Update Center và SHA-256 trước khi Xperia cài thử.
- [ ] Xác minh V17.0.4 trên Xperia tại Wi‑Fi Highland: chỉ xác nhận khắc phục sau khi tunnel lên Active và hostname truy cập được; dừng thử nghiệm nếu mạng chặn DNS công khai hoặc Cloudflare Tunnel ở tầng mạng.
- [x] Điều tra và khôi phục riêng lỗi Cloudflare 504 tại `/updates`: xác nhận trạng thái origin, PHP/Nginx và job cập nhật sau khi phiên đã hết hạn; không bấm cập nhật lặp lại hoặc thay đổi dữ liệu/tunnel trước khi có chẩn đoán.
- [x] Khẩn cấp khôi phục panel local Xperia sau khi bấm Cập nhật nhanh: `127.0.0.1:8888/updates` cũng không phản hồi, cần kiểm tra process/port và trạng thái worker không phá hủy trước khi thử thêm cập nhật.
- [x] Khắc phục triệt để Update Center: sau khi swap source phải khởi động lại dịch vụ bằng cơ chế độc lập, có thời gian chờ/health confirmation và không để panel local mất phản hồi nếu bước restart lỗi.
- [x] Loại bỏ hoàn toàn App Marketplace để tối giản TMS OS: menu, route, controller, service, view, JavaScript, CSS/tài nguyên và liên kết liên quan; không gỡ hoặc can thiệp dịch vụ/website đã cài đặt trước đó.
- [x] Đóng gói và phát hành V17.0.5 từ payload V17.0.4, gồm bootstrap repair cho thiết bị đang ở V17.0.4; xác minh SHA-256, đường nâng, restart health và bảo toàn dữ liệu trước khi Xperia cập nhật.
- [ ] Xác minh thực địa V17.0.5 trên Xperia sau bootstrap repair: Update Center chỉ xác nhận hoàn tất khi panel local phản hồi, sau đó mới thử tùy chọn tương thích Wi-Fi Cloudflare tại Highland.
- [x] Sửa cảnh báo sai sau cập nhật: khi polling nhận `AUTH_REQUIRED` vì phiên cũ bị mất sau restart nhưng version đã đổi, yêu cầu đăng nhập lại rõ ràng thay vì thông báo “Chưa xác nhận cập nhật”.
- [x] Đóng gói và phát hành V17.0.6 từ payload V17.0.5: xác minh SHA-256, đường nâng, giữ phiên sau restart và xử lý re-authentication trước khi Xperia cài.
- [ ] Xác minh thực địa V17.0.6 trên Xperia: Update Center giữ phiên sau restart; nếu hết hạn thực sự, giao diện yêu cầu đăng nhập lại thay vì báo cập nhật chưa được xác nhận.
- [x] Khắc phục trang `/login` hiển thị HTML thô sau re-authentication: luôn nạp layout header/footer và CSS/JS, không làm đổi luồng xác thực hoặc chuyển hướng nội bộ an toàn.
- [x] Đóng gói, phát hành và xác minh V17.0.7: sửa giao diện login sau Update Center, làm mới cache PWA và giữ nguyên dữ liệu/cấu hình runtime.
- [ ] Xác minh thực địa V17.0.7 trên Xperia: đăng nhập lại sau Update Center phải giữ giao diện TMS OS đầy đủ và trở về trang cập nhật an toàn.
- [x] Khắc phục GitHub Actions Verify UCI payload: kiểm tra installer theo đường dẫn phát hành `scripts/install.sh`, không yêu cầu sai `install.sh` ở gốc ZIP và không tạo lại release.
- [x] Xác minh workflow GitHub Actions thủ công với release V17.0.7 sau khi sửa contract UCI, bảo đảm không báo thiếu installer ở gốc ZIP.
- [x] Khắc phục Update Center khi truy cập qua Cloudflare: polling phải chịu được 502 tạm thời trong lúc restart, xác minh bằng trạng thái worker bền vững và không hiển thị cảnh báo “Chưa xác nhận cập nhật” sai.
- [x] Đóng gói, phát hành và xác minh V17.0.8: restart PHP hẹp để không dừng Nginx/Cloudflare trong update; polling kiểm tra source trước khi kết luận thất bại.
- [ ] Xác minh thực địa V17.0.8 trên Xperia từ panel local: cập nhật phải hoàn tất không phát sinh 502 và không còn cảnh báo “Chưa xác nhận cập nhật” sai.
- [x] Tinh gọn Update Center: ẩn hoàn toàn Cập nhật nhanh khi mở trang và khi đã mới nhất; chỉ hiện thông tin bản mới cùng nút cập nhật sau lần Kiểm tra cập nhật xác nhận có release mới.
- [x] Đóng gói, phát hành và xác minh V17.0.9: giao diện Update Center chỉ hiện Cập nhật nhanh sau khi kiểm tra xác nhận có release mới.
- [ ] Xác minh thực địa V17.0.9 trên Xperia: trước khi kiểm tra không có khối Cập nhật nhanh; sau khi phát hiện bản mới mới hiện nút cập nhật bên dưới thông tin release.
- [x] Khắc phục báo cáo Telegram theo giờ ghi mốc UTC thay vì giờ Việt Nam: chuẩn hóa mốc báo cáo theo `Asia/Ho_Chi_Minh` và giữ nguyên lịch, dữ liệu truy cập cùng cấu hình bot.
- [x] Đóng gói và xác minh payload V17.0.10: checksum SHA-256, cấu trúc ZIP, đường nâng V17.0.9 → V17.0.10, storage và cấu hình Cloudflare đều được bảo toàn.
- [x] Phát hành V17.0.10 trên GitHub: đính kèm đúng `TMS_OS_LATEST.zip` và `RELEASE.json`, không tạo tag hoặc release trùng.
- [ ] Xác minh thực địa V17.0.10 trên Xperia: báo cáo Telegram tiếp theo phải hiển thị `Mốc gửi` đúng giờ Việt Nam (+07:00) so với thời điểm Telegram nhận tin.
- [x] Khắc phục Update Center V17.0.9 không có nút cập nhật khả dụng dù đã phát hiện V17.0.10: hợp nhất thông tin release và nút `Cập nhật ngay` vào khung `Phiên bản hiện tại` sau khi kiểm tra thành công.
- [x] Đóng gói và kiểm thử hotfix Update Center V17.0.11: xác minh đường nâng V17.0.9 → V17.0.11 một chạm, checksum, ZIP sạch và bảo toàn dữ liệu runtime/cấu hình dịch vụ.
- [x] Phát hành V17.0.11 trên GitHub: đính kèm đúng `TMS_OS_LATEST.zip` và `RELEASE.json`, không tạo tag hoặc release trùng.
- [ ] Xác minh thực địa V17.0.11 trên Xperia: nút `Cập nhật ngay` phải xuất hiện ngay dưới dòng phát hiện bản mới trong khung `Phiên bản hiện tại`, rồi cập nhật thành công.
- [x] Khắc phục artifact V17.0.11 bị CI từ chối: loại script xác minh nội bộ khỏi ZIP thiết bị, tái tạo checksum/metadata và xác minh lại release hiện có mà không tạo bản phát hành trùng.
- [x] Khắc phục markup form Update Center V17.0.11: đóng đúng thẻ hidden CSRF để nút `Cập nhật ngay` là phần tử HTML có thể thao tác, sau đó phát hành V17.0.12 cho đường nâng thủ công từ V17.0.9.
- [x] Đóng gói và kiểm thử payload V17.0.12: mô phỏng đường nâng V17.0.9 → V17.0.12, xác minh HTML nút cập nhật, checksum, ZIP sạch, UCI matrix và bảo toàn storage/Cloudflare.
- [x] Phát hành V17.0.12 trên GitHub: đính kèm đúng `TMS_OS_LATEST.zip` và `RELEASE.json`, không tạo tag hoặc release trùng.
- [ ] Xác minh thực địa V17.0.12 trên Xperia: nút `Cập nhật ngay` trong khung `Phiên bản hiện tại` phải bấm được, đưa panel lên V17.0.12 và giữ nguyên dữ liệu/cấu hình.
- [x] Khắc phục V17.0.9 từ chối `TMS_OS_LATEST.zip` ở bước `Kiểm tra và lưu`: xác định lỗi tương thích upload/staging và cung cấp đường nâng không yêu cầu cài lại Termux hoặc thay đổi dữ liệu. (Chi tiết: giới hạn upload PHP engine, xem mục V17.0.17)
- [x] Khắc phục hồi quy đường nâng V17.0.9: người dùng phải hạ về V17.0.7 mới có thể cập nhật lên V17.0.12; đã kiểm thử và bảo đảm V17.0.9 tự nâng trực tiếp ở các bản sau, không cần hạ phiên bản trung gian. (Chi tiết: UpdateService chịu lỗi kết nối + giới hạn upload, xem mục V17.0.17)
- [x] Củng cố Update Center sau hồi quy V17.0.9: nút `Cập nhật ngay` dùng submit chuẩn có dự phòng không phụ thuộc riêng vào JavaScript; lỗi tải ZIP thủ công hiển thị nguyên nhân theo mã upload an toàn, không lộ dữ liệu hệ thống.
- [x] Đóng gói và kiểm thử V17.0.13: mô phỏng V17.0.12 → V17.0.13, kiểm tra submit dự phòng, checksum, ZIP, verifier UCI, báo cáo Telegram, worker cập nhật, phiên đăng nhập và bảo toàn storage/Cloudflare.
- [x] Phát hành V17.0.13 trên GitHub: đính kèm đúng `TMS_OS_LATEST.zip` và `RELEASE.json`, không tạo tag hoặc release trùng.
- [ ] Xác minh thực địa V17.0.13 trên Xperia: từ V17.0.12, bấm Kiểm tra cập nhật rồi bấm Cập nhật ngay trong khung Phiên bản hiện tại; xác nhận cập nhật trực tiếp hoàn tất và thông báo lỗi upload (nếu có) rõ ràng.
- [x] Nâng cấp lệnh Telegram `/checkupdate`: kiểm tra bản mới, xác thực quản trị hai bước bằng mật khẩu trước khi áp dụng cập nhật, từ chối tuyệt đối khi sai mật khẩu và không ghi/lộ thông tin nhạy cảm.
- [x] Thêm phản hồi inline cho `/checkupdate`: khi có release mới, hiện đúng hai nút Telegram `Cập nhật` và `Bỏ qua`; nút `Cập nhật` yêu cầu mật khẩu nâng cấp do quản trị viên tự đặt trong Update Center.
- [x] Thêm mục mật khẩu nâng cấp trong Update Center: lưu hash một chiều, xác nhận khi thay đổi, không hiển thị lại giá trị, giới hạn thử sai và hết hạn phiên xác nhận Telegram trước khi áp dụng update.
- [x] Tách riêng tệp mật khẩu nâng cấp và phiên Telegram, ghi nguyên tử quyền 0600; xác thực nonce, hết hạn 5 phút, tối đa 3 lần sai và chống phát lại trước khi gọi hàng đợi GitHub sẵn có.
- [x] Mở rộng webhook Telegram nhận callback_query, xác thực secret/chat/user nhất quán, trả xác nhận callback và duy trì tương thích `/status`, `/help`.
- [x] Bổ sung hồi quy cho `/checkupdate`, nút Cập nhật/Bỏ qua, phiên mật khẩu đúng/sai/hết hạn/phát lại, CSRF Update Center và kiểm tra payload phát hành trước khi đóng gói.
- [ ] Chẩn đoán và khắc phục cài mới bị dừng khi mirror Termux trả HTTP 403: installer phải chọn mirror còn truy cập được hoặc dừng với hướng dẫn an toàn, không báo thiếu PHP gây hiểu nhầm.
- [x] Chẩn đoán và khắc phục Nginx 502 sau cài mới: kiểm tra PHP engine, cổng FastCGI, thư mục runtime và script khởi động trên Termux Android 7; không cài lại hoặc xóa dữ liệu để phục hồi panel.
- [x] Sửa Service Manager để Start/Restart Nginx xác minh PHP runtime trên loopback trước khi báo thành công, bổ sung hồi quy 502 và phát hành hotfix cập nhật trực tiếp.
- [x] Chẩn đoán lỗi Update Center V17.0.14 không kết nối được GitHub trên thiết bị mới để nhận V17.0.15: xác định 3 lỗi mã nguồn — httpGet nuốt toàn bộ lỗi cURL (DNS/TLS/HTTP 403), endpoint `www.github.com/api/v3` không tồn tại, không chịu lỗi IPv6 hỏng phổ biến trên Android.
- [x] Khắc phục V17.0.9 từ chối `TMS_OS_LATEST.zip` ở bước `Kiểm tra và lưu`: PHP engine chạy `-n` không nâng `upload_max_filesize`/`post_max_size` (mặc định 2M/8M) nhỏ hơn gói cập nhật; đã nâng 100M/110M ở php-cgi, php-http và php-fpm.
- [x] Khắc phục hồi quy đường nâng V17.0.9: gỡ blocker upload và thêm đường nâng chịu lỗi (`httpGetDetailed` chi tiết lỗi từng endpoint, ép IPv4 dự phòng, giữ fallback metadata RELEASE.json) để V17.0.9+ tự nâng trực tiếp, không cần hạ bản trung gian.
- [x] Đóng gói, kiểm thử và phát hành V17.0.17: payload 156 files chỉ chứa 5 source root; mô phỏng nâng cấp V17.0.16 → V17.0.17 bảo toàn storage/Cloudflare, refresh Service Worker; bổ sung hồi quy `tests/update_connectivity_resilience_test.php` và `tests/v17_0_17_update_payload_test.php`.
- [x] Xác minh thực địa V17.0.17 trên Xperia: cập nhật một chạm thành công, panel xác nhận V17.0.17, giữ phiên đăng nhập và dữ liệu.
- [x] Xác định lỗi mã nguồn khiến Update Center không kết nối được GitHub: tầng HTTP nuốt toàn bộ lỗi cURL (DNS/TLS/HTTP 403), endpoint `www.github.com/api/v3` không tồn tại và không chịu lỗi IPv6 hỏng phổ biến trên Android. Viết lại `httpGetDetailed` chi tiết lỗi từng endpoint, ép IPv4 dự phòng, bỏ endpoint sai, thêm API `/api/updates/diagnose` và nút Chẩn đoán kết nối trong Update Center.
- [x] Khắc phục V17.0.9 từ chối `TMS_OS_LATEST.zip` ở bước "Kiểm tra và lưu": PHP engine chạy `php-cgi -n`/`php -n`/`php-fpm` không nâng `upload_max_filesize`/`post_max_size` (mặc định 2M/8M) nhỏ hơn gói cập nhật; đã nâng lên 100M/110M ở cả ba chế độ và bổ sung hồi quy `tests/update_connectivity_resilience_test.php`.
- [x] Cứng hoá bảo mật panel V17.0.18: default-deny auth middleware ở Router (public trắng: /, /login, /telegram/webhook, /status, /api/public-status, /api/updates/run token riêng), rate limit đăng nhập 5 lần sai/15 phút khoá 15 phút, CommandRunner làm điểm gọi lệnh chuẩn, tổ chức lại routes/web.php giữ nguyên 134 route.
- [x] Đóng gói, kiểm thử và phát hành V17.0.18: mô phỏng nâng cấp V17.0.17 → V17.0.18, hồi quy security_hardening_test.php.
- [ ] Xác minh thực địa V17.0.18 trên Xperia: đăng nhập đúng vẫn vào được panel; sai 5 lần hiện thông báo khoá; API public status vẫn hoạt động khi chưa đăng nhập.
- [x] Backup tự động V17.0.19: AutoBackupService tạo backup qua BackupService (hiện trong Backup Center, khôi phục một chạm), lịch hằng ngày qua cron engine, retention 1-90 bản chỉ dọn bản [auto], offsite rclone, thông báo Telegram tuỳ chọn, CLI scripts/tms-auto-backup.php.
- [x] Đóng gói, kiểm thử và phát hành V17.0.19: mô phỏng nâng cấp V17.0.18 → V17.0.19, hồi quy auto_backup_service_test.php.
- [ ] Xác minh thực địa V17.0.19 trên Xperia: bật backup tự động, chạy thử ngay, kiểm tra cron job tms-auto-backup xuất hiện và (nếu có rclone) đẩy offsite thành công.
- [x] Cảnh báo vận hành V17.0.20: OperationalAlertsService kiểm tra mỗi 15 phút (bộ nhớ, RAM, pin 100% quá lâu, nhiệt độ, Tunnel rớt) với cooldown từng loại, gửi qua Telegram, cấu hình trong trang Thông báo; Guardian thêm auto-heal cloudflared (dò /proc) và crond với cấu hình CHECK_TUNNEL/CHECK_CRON.
- [x] Đóng gói, kiểm thử và phát hành V17.0.20: mô phỏng nâng cấp V17.0.19 → V17.0.20, hồi quy operational_alerts_service_test.php.
- [ ] Xác minh thực địa V17.0.20 trên Xperia: cài termux-api, bật cảnh báo, thử ngưỡng thấp để nhận Telegram; tunnel rớt phải được Guardian tự khởi động lại.
- [x] Hạ tầng kỹ thuật: CI chạy toàn bộ test PHP trên ubuntu (workflow php-tests, 2 tầng — lỗi môi trường Termux/Windows chỉ cảnh báo), license MIT, CHANGELOG tự sinh từ RELEASE.json (scripts/generate-changelog.php) và đã điền mục V17.0.17–V17.0.20.

- [x] Fix lỗi không thể upload tệp vào thư mục website mới tạo trong TMS OS, gồm kiểm tra quyền thư mục, kích thước request, timeout và phản hồi lỗi.

- [x] Bổ sung kiểm thử hồi quy cho upload vào thư mục website mới tạo và các trường hợp upload thất bại.

- [x] Dọn GitHub Releases: chỉ giữ lại 5 release gần nhất và giữ V17.0.20 làm bản ổn định mới.
- [x] Cập nhật README GitHub với hướng dẫn preflight Termux, cài đủ pkg bắt buộc và kiểm tra trước khi chạy installer TMS OS.

## Phát hành ổn định V17.0.21

- [x] Sửa lỗi Nginx `server_names_hash` khi Website Control Center tạo thêm hostname.
- [x] Tự repair `nginx.conf` cho máy nâng cấp từ V17.0.20 và kiểm tra bằng `nginx -t`.
- [x] Sửa HTML pattern tên website cho Chrome mới.
- [x] Kiểm thử payload V17.0.20 → V17.0.21, bảo toàn storage và Cloudflare.
- [x] Đóng gói, checksum và phát hành GitHub Release V17.0.21.
- [ ] Xác minh thực tế trên thiết bị Android đang chạy TMS OS sau cập nhật.

## Phát hành ổn định V17.1.0

- [x] Gộp toàn bộ dòng Beta 17.1 (beta.1–beta.5) lên `main`: watchdog/Guardian tự phục hồi ca treo HTTP, bot Telegram polling + lệnh /restart từ xa, File Explorer P0, kiểm tra sức khoẻ website bằng tiến trình nền.
- [x] Tách hai công tắc Telegram độc lập trong trang Cron Jobs: Lệnh /status (gồm /help, /checkupdate) và Lệnh /restart; state cũ chỉ có cờ chung tự kế thừa thành cả hai đều bật.
- [x] Bổ sung route/API bật-tắt riêng từng lệnh Telegram và cập nhật test hồi quy telegram_command_service_test.php (polling + tách công tắc + migration).
- [x] Đóng gói, kiểm thử payload và phát hành GitHub Release V17.1.0 (kênh Stable chính thức).
- [ ] Xác minh thực tế trên thiết bị Android đang chạy TMS OS sau cập nhật: chuyển kênh Stable, cập nhật V17.1.0, thử tắt riêng /restart (bot báo đang tắt, /status vẫn chạy) và ngược lại.

## Bản vá nội dung V17.1.1

- [x] Đồng bộ main (đã gồm commit "Update landing.php" 6996c83 của chủ repo: câu mô tả bỏ "để chạy Webserver", đoạn giới thiệu viết lại).
- [x] Bump `Platform V17.1.1` trong config/app.php và `tms-os-v17.1.1` trong public/service-worker.js, kênh stable giữ nguyên.
- [x] Thêm tests/build_v17_1_1_payload.sh + tests/v17_1_1_update_payload_test.php (kiểm checksum, channel stable, 2 công tắc Telegram và nội dung landing mới trong payload).
- [x] Thêm workflow .github/workflows/release-v17.1.1.yml (chủ repo upload qua GitHub web vì GitHub App không ghi được thư mục workflows).
- [ ] Xác minh thực địa trên Xperia: cập nhật thẳng từ V17.1.0-beta.5 lên V17.1.1 qua kênh Stable, mở trang landing thấy nội dung mới, trang Cron Jobs có 2 thẻ công tắc Telegram độc lập.

## Bản vá V17.1.2 — Terminal thủ công, gói rclone, Backup offsite

- [x] Terminal: thêm mục "Lệnh thủ công" cho quản trị viên (TerminalService::runCustom — bash trong thư mục home, timeout 60 giây, output tối đa 100KB, ghi nhật ký kiểm toán ~/.tms-os/logs/terminal-audit.log; route POST /terminal/exec; test tests/terminal_custom_command_test.php).
- [x] Runtime Packages: thêm gói rclone vào catalog (PluginService) để cài một chạm phục vụ Backup offsite.
- [x] Backup tự động & Offsite: bỏ chặn lưu cấu hình khi chưa cài rclone/chưa nhập remote (báo qua offsiteIssue/status thay vì ném lỗi; backup nội bộ vẫn chạy); thêm chú thích cách điền rclone remote, nút "Kiểm tra kết nối rclone" (route POST /backups/auto/check, AutoBackupService::checkRemote); cập nhật tests/auto_backup_service_test.php theo hợp đồng mới; hợp đồng route 151 → 153 trong tests/security_hardening_test.php.
- [x] File Manager: nút vào Thùng rác có thêm chữ "Thùng rác" bên cạnh icon.
- [x] Resource Monitor: gộp 2 hàng "Pin" trùng lặp thành 1 hàng (thanh % + nhãn trạng thái), giữ nguyên hook cập nhật trực tiếp.
- [x] Bump `Platform V17.1.2` trong config/app.php và `tms-os-v17.1.2` trong public/service-worker.js, kênh stable giữ nguyên.
- [ ] Đóng gói, kiểm thử payload và phát hành GitHub Release V17.1.2 (workflow release-v17.1.2.yml do chủ repo upload qua GitHub web như các bản trước).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.2 → Terminal chạy thử lệnh thủ công (ví dụ echo/pwd), Runtime Packages có thẻ rclone và cài được, trang Backup lưu được cấu hình khi chưa cài rclone + nút Kiểm tra kết nối rclone báo đúng, File Manager thấy nút "Thùng rác" có chữ, Resource Monitor chỉ còn 1 hàng Pin.

## Bản vá V17.1.3 — Sửa lỗi đẩy backup offsite

Phát hiện trên máy thật 08/11/2026: backup tự động tạo được bản local nhưng đẩy offsite luôn báo "Không tìm thấy tệp archive để đẩy." Gốc lỗi: `BackupService::create()` trả về câu thông báo thay vì ID bản backup, trong khi `AutoBackupService::runNow()` dùng giá trị trả về đó làm ID để tìm archive — test cũ dùng stub trả ID đúng nên không bắt được.

- [x] `BackupService::create()` trả ID của bản backup vừa tạo (hợp đồng ghi rõ trong code).
- [x] `BackupController::create()` và `WebsiteController::snapshot()` tự dựng câu thông báo như trước (không đổi chữ hiển thị cho người dùng).
- [x] Thêm test tích hợp `tests/backup_offsite_seam_test.php` dùng BackupService thật cho seam create → runNow/pushOffsite.
- [x] Bump `Platform V17.1.3` trong config/app.php và `tms-os-v17.1.3` trong public/service-worker.js, kênh stable giữ nguyên.
- [x] Đóng gói, kiểm thử payload và phát hành GitHub Release V17.1.3 (qua cơ chế release-auto: đẩy release.request.json lên main). ĐÃ PUBLISH 08/11/2026 12:18 +07, checksum khớp khi tải về kiểm chứng — và đây là lần chạy thành công đầu tiên của release-auto.
- [ ] Xác minh thực địa trên Xperia: ĐÃ TEST 08/11 — cập nhật V17.1.3 thành công; bấm "Chạy backup tự động ngay": tạo được bản local và gọi rclone đẩy thật (bản vá đã thông seam) NHƯNG rclone bị giết giữa chừng (exit -1) vì vòng chạy đồng bộ trong request web bị Cloudflare cắt ở ~100 giây (lỗi 524) và PHP-FPM hết thời hạn request — panel treo ~30 phút, hồi lại sau đó. Lỗi kiến trúc này chuyển sang sửa ở V17.1.4 (chạy nền); kiểm chứng đẩy offsite thành công gộp vào mục V17.1.4.

## Bản vá V17.1.4 — Nút chạy backup ngay chuyển sang chạy nền

Nguyên nhân (thực địa 08/11/2026, xem mục V17.1.3): vòng backup chạy đồng bộ trong request web không thể xong với bản sao lưu lớn — bị Cloudflare/FPM cắt giữa chừng. Đường cron theo lịch chạy CLI không dính lỗi này. Giải pháp: nút bấm tay dùng đúng đường CLI như cron.

- [x] `AutoBackupService::requestRun()`: nút bấm chỉ khởi chạy worker CLI `scripts/tms-auto-backup.php` tách rời (nohup + setsid, cùng mẫu PluginService::launchWorker) rồi trả về ngay; `BackupController::autoRun()` gọi requestRun thay runNow.
- [x] Khóa flock `auto-backup-run.lock` bọc mọi vòng `runNow()` (cron + nền): vòng trùng trả `skipped` — không tạo backup, không ghi state, không gửi Telegram; CLI in `SKIP:` và thoát 0. Khóa tự nhả khi tiến trình chết, không kẹt khóa.
- [x] `status()` thêm `running` + `running_since` (dấu vết `auto-backup-running.json`); trang Backup hiện "Đang chạy backup ở chế độ nền" và tạm vô hiệu nút chạy khi đang chạy.
- [x] Test `tests/auto_backup_background_run_test.php`: requestRun khởi chạy đúng lệnh nền; khóa giữ → requestRun không chạy thêm + runNow skip sạch; status running trong/sau vòng chạy; CLI SKIP thoát 0.
- [x] Bump `Platform V17.1.4` trong config/app.php và `tms-os-v17.1.4` trong public/service-worker.js, kênh stable giữ nguyên.
- [x] Đóng gói, kiểm thử payload và phát hành GitHub Release V17.1.4 (release-auto). ĐÃ PUBLISH 08/11/2026 13:09 +07, checksum khớp khi tải về kiểm chứng.
- [ ] Xác minh thực địa trên Xperia: ĐÃ TEST MỘT PHẦN 08/11 — cập nhật V17.1.4 xong, bấm "Chạy backup tự động ngay" lúc 13:13: trang trả về ngay (không 524), hiện "Đang chạy backup ở chế độ nền", nút chạy bị vô hiệu, panel vẫn mượt suốt vòng chạy — phần kiến trúc chạy nền ĐẠT. Vòng này tạo bản `20261108_061341_82876e` tới **2,18 GB** (hiệu ứng tuyết lăn, xem V17.1.5) nên phần đẩy offsite kéo dài; kết quả đẩy cuối cùng + Telegram ✅ còn chờ vòng chạy hoàn tất.

## Bản vá V17.1.5 — Chặn tuyết lăn dung lượng bản sao lưu

Phát hiện thực địa 08/11/2026: `BackupService::pathsFor()` với scope system/config gom cả `~/.tms-os`, trong đó có `.tms-os/backups/archives` chứa mọi archive trước → mỗi bản mới nuốt mọi bản cũ: 246MB (11:58) → 743,92MB (12:20) → 2,18GB (13:13). Không chặn thì dung lượng + thời gian đẩy phình vô hạn theo retention.

- [x] `BackupService::create()`: lệnh tar thêm `--exclude` cho thư mục archives (cả thư mục lẫn nội dung) — áp cho mọi scope; manifest trong gói và metadata vẫn giữ nguyên; file archive đang ghi cũng không tự chui vào chính nó.
- [x] Test `tests/backup_exclude_archives_test.php` dùng BackupService thật + archive cũ giả: bản mới còn dữ liệu cấu hình + manifest nhưng không chứa archive cũ (đã kiểm chứng FAIL trên code cũ, PASS trên code mới).
- [x] Bump `Platform V17.1.5` trong config/app.php và `tms-os-v17.1.5` trong public/service-worker.js, kênh stable giữ nguyên.
- [ ] Đóng gói, kiểm thử payload và phát hành GitHub Release V17.1.5 (release-auto).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.5 → chạy backup (tay hoặc chờ lịch 03:30) → bản mới chỉ còn cỡ dữ liệu hệ thống thật (không cộng dồn các bản cũ), đẩy offsite thành công + Telegram ✅.

## Bản vá V17.1.6 — Website PHP HTTP không còn trả 502

- [x] Website Control Center chọn handler theo `php-engine-policy`: `fastcgi` giữ FastCGI, `php-http` proxy HTTP loopback và truyền `X-TMS-Root` theo document root của từng website.
- [x] Sửa PHP HTTP router: thực thi PHP/đọc file đúng từ root website được canonicalize; không còn `return false` khiến PHP built-in server tìm nhầm trong root panel.
- [x] Nút Nạp lại website tự chuyển vhost FastCGI cũ sang handler php-http khi thiết bị dùng engine này, có validate/reload và rollback nếu lỗi.
- [x] Thêm hồi quy vhost hai chế độ và smoke test website con; test payload mô phỏng V17.1.5 → V17.1.6, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.6 (release-auto).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.6, bấm Nạp lại website Loto, thử `/api/index.php?route=auth/me` và gửi chat; panel không bị 502.

## Bản vá V17.1.7 — php-cgi trần tự thoát sau 500 request làm sập toàn bộ PHP

- [x] Chẩn đoán bằng chứng máy thật 08/11: máy không có binary php-fpm (`command -v php-fpm` rỗng) nên engine luôn rơi về php-cgi trần ở :9000; policy máy là `fastcgi` (bản V17.1.6 đi đường php-http nên không kích hoạt trên máy này).
- [x] Gốc lỗi: `start_cgi()` khởi động php-cgi không đặt `PHP_FCGI_CHILDREN` (1 tiến trình nối tiếp) và giữ mặc định `PHP_FCGI_MAX_REQUESTS=500` — đủ 500 request là tự thoát, không ai hồi sinh. Website Loto (app chat/API) đốt ngân sách request nhanh nên panel sập sau ~5 phút; dừng Loto thì panel sống lâu hơn.
- [x] Vá engine: php-cgi chạy pool tự quản `PHP_FCGI_CHILDREN=4` (manager tự hồi sinh children) + `PHP_FCGI_MAX_REQUESTS=0`; máy thiếu binary php-fpm thì đi thẳng CGI, bỏ vòng thử spawn vô ích + WARN lặp trong log.
- [x] Vá tự phục hồi: hạn mức tự sửa 6 lần/giờ tính THEO TỪNG DỊCH VỤ ở cả watchdog (state key=value theo dịch vụ) và Guardian (đếm event theo service) — một dịch vụ lỗi lặp không còn nuốt hết hạn mức của PHP engine.
- [x] Hồi quy: `tests/php_cgi_pool_test.sh` chạy php-cgi THẬT qua engine script (pool có children, sống qua 650 request; FAIL trên code cũ) + `tests/repair_budget_per_service_test.sh` trích xuất hàm thật của watchdog/Guardian (FAIL trên code cũ); test payload mô phỏng V17.1.6 → V17.1.7, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.7 (release-auto).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.7, BẬT LẠI website Loto, mở panel + dùng Loto liên tục >15 phút — panel, thc.io.vn và loto đều sống; log php-engine không còn chuỗi WARN lặp, tiến trình php-cgi có children.

## Bản vá V17.1.8 — Nút Áp dụng ở "Gói đã lưu trữ" biến thành Xóa (form lồng nhau)

- [x] User gặp 08/11 khi cập nhật thủ công: tải gói lên + "Kiểm tra và lưu" thành công, vào "Gói đã lưu trữ" bấm Áp dụng thì gói bị XÓA (toast "Đã xóa các gói cập nhật được chọn").
- [x] Gốc lỗi trong `app/Views/updates/index.php`: form xóa hàng loạt `<form id="batch-delete-form">` BỌC cả bảng danh sách, trong khi mỗi dòng có form Áp dụng/Xóa riêng — HTML cấm form lồng nhau, trình duyệt bỏ qua thẻ form con nên mọi nút trong bảng đều submit về form XÓA. Nút Áp dụng của mục này chưa bao giờ hoạt động.
- [x] Vá: form batch đóng ngay sau thẻ mở (chỉ giữ csrf), checkbox mỗi gói liên kết qua thuộc tính `form="batch-delete-form"`; các form Áp dụng/Xóa từng gói thành form độc lập đúng nghĩa. Nút xóa hàng loạt vẫn hoạt động qua submit theo id như cũ.
- [x] Hồi quy: `tests/staged_package_forms_test.php` kiểm tra cấu trúc view (PASS trên view mới, FAIL trên view cũ); test payload mô phỏng V17.1.7 → V17.1.8, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.8 (release-auto).
- [ ] Xác minh thực địa trên Xperia: tải gói thủ công lên, bấm Áp dụng ở "Gói đã lưu trữ" — gói được áp dụng thật, không bị xóa.

## Bản vá V17.1.9 — Đường tải dự phòng qua GitHub API khi github.com lỗi 504

- [x] Sự cố thực địa 08/11/2026: đường tải gói qua github.com (browser_download_url) trả HTTP 504 diện rộng nhiều giờ; chẩn đoán trên máy user cho thấy api.github.com vẫn thông → Update Center không cập nhật được V17.1.7/V17.1.8 dù release hoàn toàn bình thường. Sau đó API còn chạm giới hạn 60 lượt/giờ (HTTP 403 danh sách release) — hai đường lỗi độc lập nhau, cần có dự phòng qua lại.
- [x] `UpdateService`: normalize release nay giữ thêm `zip_api_url` + `manifest_api_url` (trường `url` của asset trên API); `stageResolvedRelease()` tải ZIP và RELEASE.json qua `httpGetWithFallback()` — thử đường github.com trước, lỗi thì tự chuyển đường API asset. `httpGetDetailed()` chọn `Accept: application/octet-stream` riêng cho URL API asset (thiếu header này API trả JSON mô tả thay vì file); các URL khác giữ `Accept: */*`.
- [x] Hồi quy: `tests/update_download_fallback_test.php` giả lập đúng sự cố (github.com 504 toàn bộ, chỉ API asset sống) — áp dụng V17.1.8 → V17.1.9 thành công qua đường dự phòng; ca âm tính cả hai đường cùng lỗi thì báo "Tải gói cập nhật thất bại". Test payload mô phỏng nâng cấp, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.9 (release-auto).
- [ ] Xác minh thực địa trên Xperia (kẹt vòng bootstrap: bản vá chỉ có tác dụng từ V17.1.9 trở đi — lần cập nhật TỚI V17.1.9 vẫn phải qua một trong hai đường như hiện tại; từ các bản SAU đó trở đi mới tự chịu được một đường lỗi): cập nhật được khi một trong hai đường GitHub sống; khi github.com 504 mà API còn thông thì vẫn tải được gói.

## Bản vá V17.1.10 — Banner "Có phiên bản giao diện mới" hiện lặp vô hạn

- [x] User báo 11/11/2026: banner PWA "Có phiên bản giao diện mới. [Cập nhật]" ở panel cứ hiện hoài dù đã bấm Cập nhật nhiều lần.
- [x] Chốt gốc lỗi bằng code + bắt trực tiếp trên site thật: template Nginx của panel (scripts/install.sh, block listen 127.0.0.1:8888) gắn `expires 1y` + `Cache-Control "public, immutable"` cho MỌI file `.js` — không chừa `/service-worker.js`. Fetch trực tiếp service-worker.js qua domain thật xác nhận header `max-age=31536000, immutable` (nội dung vẫn đúng bản đang chạy). Sau đợt phát hành dồn dập 08/11 (V17.1.6→V17.1.9 trong một ngày), trình duyệt và Cloudflare ghim các bản service worker khác nhau nên sự kiện `updatefound` kích hoạt lặp lại mãi và app.js hiện banner vô điều kiện.
- [x] Vá Nginx: install.sh thêm `location = /service-worker.js` với `Cache-Control "no-cache"` ngay trước location regex cache tĩnh (cài mới); `app/Core/NginxCompatibility.php` thêm `tms_repair_nginx_service_worker_cache()` (idempotent, ghi nguyên tử, chỉ chèn trong block panel) và `scripts/tms-nginx-compat.php` chạy repair này cùng repair server_names_hash cho máy đã cài — hiệu lực khi Nginx nạp lại cấu hình, đúng nguyên tắc hot update không đụng Nginx.
- [x] Vá banner trong `public/assets/app.js` + `app/Views/layouts/footer.php`: khi có service worker mới, app.js đọc tươi VERSION của script mới và chỉ hiện banner nếu thật sự lớn hơn phiên bản trang đang chạy (cache cũ lật qua lật lại thì im lặng); banner có thêm nút "Bỏ qua" ghi nhớ theo đúng phiên bản đó (localStorage `tms-pwa-dismissed`), bản mới hơn sau vẫn báo.
- [x] Hồi quy: `tests/nginx_service_worker_cache_test.php` (repair trên fixture nginx.conf mô phỏng bản sinh bởi install.sh — chèn đúng vị trí, idempotent, không đụng conf thiếu block panel; assert template install.sh, CLI compat, app.js, footer) — PASS trên code mới, FAIL trên code cũ (thiếu hàm repair); test payload mô phỏng V17.1.9 → V17.1.10, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.10 (release-auto).
- [ ] Xác minh thực địa trên Xperia/trình duyệt của user: cập nhật V17.1.10; dọn một lần cache phía user (purge URL service-worker.js trên Cloudflare + xóa dữ liệu site của panel trong Opera) rồi dùng panel nhiều phiên — banner không còn hiện lặp; chạy `php ~/tms-os/scripts/tms-nginx-compat.php` một lần và khởi động lại dịch vụ Nginx để header no-cache có hiệu lực ở origin.

## Bản vá V17.1.11 — Không chọn được website khi tạo backup

- [x] User báo 11/11/2026: ở trang Sao lưu, hộp thoại "Tạo backup" chọn phạm vi "Một website" nhưng không có chỗ nào để chọn website; bản snapshot tạo ra lặng lẽ là website "default" (1,17 KB) thay vì website cần sao lưu.
- [x] Chốt gốc lỗi bằng code: `app/Views/backups/index.php` có sẵn select website nhưng bị `hidden`, và không có dòng JS nào trong `public/assets/app.js` bật nó lên khi đổi phạm vi (`data-backup-scope`/`data-backup-website` không xuất hiện trong bất kỳ file JS nào). Select bị ẩn vẫn gửi giá trị option đầu tiên khi submit form. Tầng server (BackupController/BackupService) xử lý đúng scope website.
- [x] Vá giao diện trong `public/assets/app.js`: gắn toggle cho `[data-backup-scope]` — chỉ hiện ô chọn website khi phạm vi là "website", đồng bộ ngay khi nạp trang.
- [x] Vá view: select website thêm option trống "-- Chọn website --" đứng đầu + thuộc tính `required` để trình duyệt chặn submit khi chưa chọn, hết đường gửi nhầm website đầu tiên trong danh sách.
- [x] Vá server trong `BackupController::create()`: phạm vi website mà website rỗng → lỗi "Vui lòng chọn website cần sao lưu."; tên không có trong danh sách site → lỗi "Website cần sao lưu không tồn tại." (hàng phòng thủ cuối ở BackupService vốn đã từ chối tên rỗng/ sai định dạng).
- [x] Hồi quy: `tests/backup_website_picker_test.php` (assert view/app.js/controller + hợp đồng BackupService từ chối tên rỗng) — PASS trên code mới, FAIL trên code cũ đúng tại option trống bị thiếu; test payload mô phỏng V17.1.10 → V17.1.11, bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.11 (release-auto).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.11, mở Sao lưu → Tạo backup → chọn phạm vi "Một website" — ô chọn website hiện ra; chọn đúng website (ví dụ volam) và tạo snapshot, kiểm tra thẻ bản sao lưu ghi đúng tên website đó; thử bấm tạo khi vẫn để "-- Chọn website --" phải bị chặn kèm thông báo lỗi.

## Bản vá V17.1.12 — Tạo backup thủ công chạy nền + báo cáo Telegram

- [x] User báo 11/11/2026 (ngay sau khi nghiệm thu V17.1.11): chọn được website volam rồi nhưng bấm "Tạo backup ngay" thì Cloudflare báo 524 — quá trình nén toàn bộ thư mục volam chạy đồng bộ trong request web, quá ~100 giây thì bị cắt. User bổ sung yêu cầu: khi backup xong phải báo cáo qua Telegram.
- [x] Gốc lỗi: `BackupController::create()` gọi thẳng `BackupService::create()` trong request web — cùng họ lỗi 502/524 của mọi tác vụ file nặng qua panel + tunnel sáng 11/11. Mẫu đúng đã có sẵn từ V17.1.4 cho backup tự động (requestRun + worker CLI tách rời).
- [x] Vá `AutoBackupService`: thêm `requestManualCreate()` (ghi file job `manual-backup-job.json`, khởi chạy worker `scripts/tms-manual-backup.php` bằng nohup + setsid như mẫu V17.1.4, trả về ngay), `runManualJob()` (flock riêng `manual-backup-run.lock`; vòng trùng skip sạch — không ghi state, không gửi Telegram; hoàn tất ghi `manual-backup-state.json` + xoá job) và `manualStatus()` cho view.
- [x] Báo cáo Telegram khi tạo xong (theo yêu cầu của user, không qua công tắc notify_telegram của backup tự động): thành công gửi ✅ kèm phạm vi/website + dung lượng định dạng Việt Nam, thất bại gửi ❌ kèm lý do — qua `CronJobService::sendTelegramNotification()`; chưa cấu hình bot thì tự bỏ qua, lỗi thông báo không làm hỏng kết quả backup.
- [x] `BackupController::create()` chuyển sang `requestManualCreate()` (giữ nguyên kiểm tra chọn website của V17.1.11); `index()` truyền trạng thái thủ công; view thêm khối "Trạng thái tạo backup thủ công" (đang chạy nền / kết quả lần gần nhất) ngay trên lưới bản sao lưu.
- [x] Hồi quy: `tests/backup_manual_background_test.php` (6 nhóm ca: request ghi job + khởi chạy worker, trùng vòng skip sạch, thành công + Telegram ✅, thất bại + Telegram ❌, thiếu worker, CLI skip) — PASS trên code mới, FAIL trên code cũ (chưa có requestManualCreate); test payload mô phỏng V17.1.11 → V17.1.12, bảo toàn storage/Cloudflare.
- [x] Lần chạy release-auto đầu tiên (05:09 UTC 11/11) hỏng ở bước "Build and test payload" trên CI: test payload V17.1.12 đòi sẵn file `.build/v17.1.11/release/TMS_OS_LATEST.zip` (chỉ có trên máy dev do đã tải asset về kiểm chứng) mà thiếu nhánh dự phòng dựng payload nền từ tag như các bản trước. Đã sửa: khôi phục nhánh dựng từ tag `v17.1.11`; kiểm chứng tại máy dev bằng cách giấu bản zip chính thức + dựng tag tạm — test PASS đúng đường CI.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.12 (release-auto).
- [x] Xác minh thực địa trên Xperia ĐẠT (12:20–12:23 11/11): tạo backup website volam — trang trả về ngay (không còn 524), khối trạng thái hiện "Đang tạo backup ở chế độ nền"; ~3 phút sau Telegram báo ✅ (snapshot volam 998 MB) và thẻ snapshot xuất hiện trong danh sách.

## Bản vá V17.1.13 — Tải backup lớn bị 520: đổi sang liên kết tĩnh nginx phục vụ trực tiếp

- [x] User báo 11/11/2026 (ngay sau nghiệm thu V17.1.12): backup tạo xong, thẻ snapshot volam 997,90 MB có trong danh sách, nhưng bấm "Tải xuống" thì Cloudflare báo 520 (bản 815 MB buổi sáng báo 502 — cùng một cơ chế).
- [x] Gốc lỗi: `BackupController::download()` dùng `readfile()` — toàn bộ file ~1 GB chảy qua đúng 1 tiến trình php-cgi trong nhiều phút, bị ngắt giữa chừng; Cloudflare thấy origin đóng kết nối bất ngờ nên báo 520/502. File backup không hỏng; Khôi phục tại chỗ không bị ảnh hưởng.
- [x] Vá `BackupService::downloadUrl($id)`: tạo thư mục token ngẫu nhiên (24 ký tự hex từ random_bytes) trong `public/_backup_downloads/<token>/<tên archive>` chứa symlink tới archive + index.html chắn liệt kê; tự dọn các thư mục token cũ hơn 2 giờ mỗi lần tạo liên kết mới. Trả chuỗi rỗng khi không tạo được (thiếu public/, symlink lỗi) để caller fallback.
- [x] Vá `BackupController::download()`: ưu tiên `downloadUrl()` → trả về ngay bằng chuyển hướng `Location:` sang liên kết tĩnh, nginx phục vụ trực tiếp bằng sendfile + hỗ trợ Range (tải tiếp khi đứt mạng); không tạo được liên kết thì giữ nguyên đường `readfile()` cũ — không hồi quy với file nhỏ/máy lạ.
- [x] Hồi quy: `tests/backup_download_link_test.php` — 15/15 PASS trên code mới (mẫu URL, symlink đúng đích, token mới mỗi lần, dọn link >2 giờ, id sai ném lỗi, thiếu public trả rỗng, controller còn fallback), FAIL trên code cũ (chưa có downloadUrl); test payload mô phỏng V17.1.12 → V17.1.13 (giữ nhánh dự phòng dựng payload nền từ tag `v17.1.12` cho CI), bảo toàn storage/Cloudflare; hồi quy picker + tạo nền + auto backup đều xanh.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.13 (release-auto).
- [x] Xác minh thực địa trên Xperia ĐẠT (12:54 11/11): user xác nhận "ok rồi nhé, đang tải xuống bản backup đây".

## Bản vá V17.1.14 — Cảnh báo vận hành: thêm cảnh báo pin cạn khi không có điện vào + tin hồi phục

- [x] Bối cảnh: server tắt nguồn 2 lần (đêm 12/11 và sáng 14/11/2026) cùng một nguyên nhân — ổ cắm WiFi không cấp điện theo hẹn giờ, điện thoại cạn pin tắt hẳn trong lúc chủ máy ngủ/đi vắng, không ai hay biết cho tới khi mọi dịch vụ đã chết. User đề xuất 14/11: bổ sung cảnh báo Telegram khi thiết bị có dấu hiệu bất thường (pin dưới 20%, RAM quá tải, hết bộ nhớ) để xử lý kịp thời.
- [x] Khảo sát: `OperationalAlertsService` (có từ V17.0.20) đã có sẵn khung hoàn chỉnh — cron `tms-alerts-check` mỗi 15 phút, cấu hình `~/.tms-os/config/alerts.json`, gửi qua `CronJobService::sendTelegramNotification()`, trang cấu hình ở Thông báo → Cảnh báo vận hành. Đã có: bộ nhớ sắp đầy, RAM quá tải, pin đầy 100% quá lâu (chống phồng), quá nóng, Tunnel rớt. **Thiếu đúng nhánh gây sự cố: pin ĐANG CẠN + không có điện vào.**
- [x] Mở rộng `collectMetrics()`: đọc thêm trường `plugged` từ `termux-battery-status` để biết máy có đang được cấp điện hay không (AC/USB/WIRELESS so với UNPLUGGED; trạng thái CHARGING/FULL cũng tính là có điện vào).
- [x] Mở rộng `evaluate()`: tách điều kiện vượt ngưỡng (`conditions`) khỏi lọc cooldown; thêm 2 cảnh báo — `battery_low` (pin ≤ ngưỡng báo sớm, mặc định 30%, không sạc) và `battery_critical` (pin ≤ ngưỡng nguy kịch, mặc định 20%, không sạc; cooldown nhắc lại riêng, mặc định 15 phút). Theo dõi `state.active`; key nào hết vi phạm thì vào `state.recovered`.
- [x] `run()`: ngoài tin cảnh báo như cũ, gửi thêm một tin "✅ TMS OS — đã hồi phục" liệt kê các bất thường đã trở lại bình thường; ghi `last_recovered` vào state.
- [x] Cấu hình mới (kẹp an toàn, chuẩn hoá critical luôn thấp hơn low): `check_battery_low` (mặc định bật), `battery_low_percent` (10–60, mặc định 30), `battery_critical_percent` (5–40, mặc định 20), `battery_critical_cooldown_minutes` (5–60, mặc định 15). Trang Thông báo thêm 1 hàng 3 ô số + 1 checkbox, dùng đúng style `auto-backup-row`/`check-line` như các trường sẵn có.
- [x] Hồi quy: `tests/operational_alerts_service_test.php` — toàn bộ ca cũ giữ nguyên và PASS; thêm ca: pin 25% không sạc → báo sớm; pin 25% đang sạc → im lặng; pin 15% không sạc → chỉ báo nguy kịch; status CHARGING (thiếu plugged) vẫn tính là có điện vào; cooldown khẩn 15 phút thắng cooldown thường 30 phút; hồi phục ở tầng evaluate (active/recovered) và qua `run()` (tin Telegram chứa "hồi phục" + nhãn Pin thấp); tắt `check_battery_low` → không báo.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.14 (release-auto).
- [ ] Xác minh thực địa trên Xperia: cập nhật V17.1.14; vào Thông báo → Cảnh báo vận hành: BẬT mục này nếu đang tắt, kiểm tra các ngưỡng pin mới; rút sạc khi pin dưới 30% (hoặc hạ ngưỡng báo sớm xuống trên mức pin hiện tại để thử) → trong 15 phút phải nhận cảnh báo Telegram; cắm sạc lại → nhận tin đã hồi phục.

## Bản vá V17.1.16 — Guardian chết Permission denied khi script mất quyền thực thi

- [x] Sự cố 26/12/2026 trên Xperia: Guardian dừng hẳn, log lặp `nohup: failed to run command '.../tms-guardian.sh': Permission denied`, watchdog thử khởi động lại mỗi phút đều thất bại. Gốc lỗi: mọi caller bên ngoài (panel, watchdog, start-tms, Telegram) đều gọi `bash tms-guardian.sh`, nhưng bên trong script, nhánh `start` lại tự thực thi trực tiếp `nohup "$0" daemon` và `restart` tự gọi `"$0" stop/start` — gói cập nhật giải nén trên thiết bị làm mất quyền thực thi là Guardian không bao giờ chạy lại được.
- [x] Vá `scripts/tms-guardian.sh`: `start` dùng `nohup bash "$0" daemon`, `restart` dùng `bash "$0" stop/start`, không còn phụ thuộc quyền thực thi của file. Nhận diện daemon qua `/proc/PID/cmdline` vẫn khớp vì cmdline vẫn chứa `tms-guardian.sh daemon`. Kiểm chứng sandbox phát hiện thêm lỗi kèm theo: daemon `sleep` foreground khiến trap TERM bị hoãn hết chu kỳ 30s, restart sinh daemon mới chết vì flock còn bị daemon cũ giữ và pidfile trỏ PID đã chết — đã sửa bằng `sleep & wait` + trap thoát ngay.
- [x] Hồi quy: bổ sung assert vào `tests/v17_0_25_guardian_update_isolation_test.php` (bắt buộc tự gọi qua bash, cấm thực thi trực tiếp `"$0"`); test payload mô phỏng V17.1.15 → V17.1.16, bảo toàn storage/Cloudflare, assert Guardian trong ZIP và sau nâng cấp.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.16 (PR #30 merge 8b5c10a, release-auto phát hành 20:20 26/12/2026).
- [x] Xác minh thực địa trên Xperia tối 26/12/2026: Cường cập nhật V17.1.16 qua Update Center, file `tms-guardian.sh` mất quyền thực thi (-rw-------) do gói cập nhật ghi đè, Guardian khởi động từ panel và chạy chu kỳ 30s bình thường không cần chmod. Điểm phụ: Guardian hồi sinh chậm vài phút sau cập nhật, panel không hiển thị PID — xử lý trong V17.1.17.

## Tối ưu tốc độ panel V17.1.17 — chuyển trang chờ 3-4 giây

- [x] Đo thực tế trên Xperia tối 26/12/2026: riêng `serviceStatus()` tốn 2,48 giây (script kiểm tra nền chỉ ~0,1 giây/lần), login localhost 21ms, load ~6,0/8 nhân. Gốc lỗi chồng nhau: panel gọi `tms-service-core.sh` tuần tự 12-15 lần/trang (installed/status/pid từng dịch vụ), vòng chờ tiến trình poll mỗi 100ms làm mỗi lần gọi bị làm tròn lên ~200ms, PHP engine chạy `-n` không opcache nên parse lại ~50 file mỗi request, php-fpm chỉ 2 worker và session lock giữ suốt request khiến chuyển trang phải xếp hàng sau API tải ngầm.
- [x] Vá: `tms-service-core.sh all snapshot` lấy trạng thái mọi dịch vụ trong một lần gọi; `UnifiedSystemCoreService::all()` dùng snapshot + cache file 5 giây (xóa cache ngay khi start/stop/restart); poll tiến trình 100ms/50ms → 10ms ở Unified Core, Service Manager, Plugin và CommandRunner; PHP engine sinh ini runtime bật opcache cho php-fpm/php-cgi/php-http (không nạp extension nào khác, giữ tính chất `-n`), php-fpm 2 → 4 worker; API tải ngầm (Guardian/Monitoring/Thông báo/Service Manager/Runtime Package/Cloudflare) nhả khóa phiên sớm qua `tms_session_release()`.
- [x] Kèm theo: hậu kiểm cập nhật tự khởi động lại Guardian ngay để chạy bản mới (không chờ watchdog vài phút); panel xác minh PID Guardian qua `/proc/PID/cmdline`, không báo chạy sai vì PID tái sử dụng.
- [x] Hồi quy: `tests/v17_1_17_panel_speed_test.php` (snapshot thật trong HOME tạm, cache, poll 10ms, opcache, 4 worker, nhả khóa phiên, Guardian sau cập nhật); test payload mô phỏng V17.1.16 → V17.1.17 bảo toàn storage/Cloudflare.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.17 (PR #31 merge 88fdfda, release-auto phát hành 21:09 26/12/2026).
- [x] Xác minh thực địa trên Xperia tối 26/12/2026: GitHub không kết nối được từ thiết bị (chỉ GitHub bị ngắt ở bước kết nối, mạng/DNS vẫn tốt) nên cập nhật bằng gói ZIP thủ công; trạng thái dịch vụ 0,326 giây lần đầu/gần như tức thì khi có cache (trước 2,48 giây), chuyển trang nhẹ hơn rõ. Chưa khởi động lại PHP Engine vì phát hiện lỗi nhận diện PID (xem V17.1.18), opcache chưa kích hoạt.

## Bản vá V17.1.18 — nhận diện PID chọn nhầm tiến trình ứng dụng khác

- [x] Sự cố nghiệm thu V17.1.17 tối 26/12/2026 trên Xperia: panel báo PID PHP Engine trùng PID tiến trình node của ứng dụng khác. Gốc lỗi: `php_pid()` tra PID theo cổng bằng `fuser 9000/tcp`, trên Android/Termux lệnh này trả danh sách dài PID không liên quan và lớp dịch vụ chọn nhầm một PID trong đó; các script khởi động/khôi phục còn dùng `fuser -k` theo cổng, có nguy cơ tắt nhầm tiến trình lạ. Kèm theo: `guardian.pid` chứa PID cũ đã chết trong khi daemon thật vẫn chạy, panel/watchdog tưởng Guardian dừng và thử khởi động lại mỗi phút không thành.
- [x] Vá: `php_pid()` chỉ nhận diện tiến trình PHP thật qua cmdline (php-fpm master/php-cgi/php-http); bỏ mọi `fuser`/`fuser -k` theo cổng trong service-core, PHP engine, start-tms, recover-panel, dev-channel. Guardian/watchdog/GuardianService quét /proc tìm daemon thật và tự ghi lại pidfile đúng khi pidfile cũ; stop Guardian chỉ tắt đúng daemon đã xác minh cmdline, chờ TERM rồi mới KILL đúng PID đó; trang Guardian cập nhật PID theo poll.
- [x] Hồi quy: `tests/v17_1_18_pid_detection_test.php` (cấm fuser ngoài comment, chạy thật Guardian trong HOME tạm: làm hỏng pidfile thì status tự lành về PID thật, start lại không sinh daemon trùng, stop tắt đúng daemon); test payload mô phỏng V17.1.17 → V17.1.18 bảo toàn storage/Cloudflare.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.18 (PR #32 merge f00cfce, release-auto phát hành 21:55 26/12/2026).
- [x] Xác minh thực địa trên Xperia tối 26/12/2026: cập nhật V17.1.18 bằng ZIP thủ công (GitHub vẫn không kết nối được), PID PHP Engine báo đúng php-fpm master, đã restart PHP Engine kích hoạt opcache, Guardian hiển thị đúng PID, trạng thái dịch vụ ~0,32 giây. Nhưng kiểm tra cuối phát hiện tiến trình ứng dụng khác trên máy không còn chạy sau restart PHP — xem V17.1.19.

## Bản vá V17.1.19 — không giết nhầm PID cũ và kênh cập nhật dự phòng CDN

- [x] Sự cố tối 26/12/2026: sau cập nhật V17.1.18 và restart PHP Engine từ panel, tiến trình ứng dụng khác trên Xperia biến mất. Nghi phạm gốc lỗi: `tms-php-engine.sh stop` giết mù theo PID trong `php-engine.pid` không xác minh cmdline; PID cũ có thể đã bị hệ thống cấp lại cho tiến trình khác. Đo kênh cập nhật cùng tối: toàn bộ hạ tầng GitHub (api/github/raw/codeload/objects/github.io) không kết nối TCP được từ thiết bị, trong khi CDN jsDelivr/statically vào được và lấy được RELEASE.json theo thẻ phiên bản.
- [x] Vá: dừng PHP Engine chỉ tắt tiến trình đã xác minh đúng PHP qua `/proc/PID/cmdline` (`pidfile_engine_pid`), không giết mù theo pidfile. UpdateService thêm kênh gương CDN: khi GitHub không kết nối được, phân giải nhánh `update-mirror` qua data.jsdelivr, đọc RELEASE.json tại commit bất biến, tải gói từ fastly/cdn/statically; tải gói và checksum của kênh chính cũng tự thử URL gương; checksum SHA-256 vẫn bắt buộc khớp. Workflow phát hành tự đẩy RELEASE.json + gói ZIP lên nhánh `update-mirror` mỗi bản.
- [x] Hồi quy: `tests/v17_1_19_update_mirror_test.php` (cấm giết mù theo pidfile, kênh gương CDN trong UpdateService và workflow); test payload mô phỏng V17.1.18 → V17.1.19 bảo toàn storage/Cloudflare.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.19 (PR #33 merge, phát hành 22:13 26/12/2026; bước Publish CDN update mirror được bổ sung vào workflow ngày 27/12/2026 và gói V17.1.19 đã lên nhánh gương update-mirror).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.19, bấm Kiểm tra cập nhật trong panel phải qua được kênh CDN khi GitHub vẫn bị chặn; restart PHP Engine từ panel và tiến trình ứng dụng khác vẫn nguyên vẹn.

## Bản vá V17.1.20 — hoàn thiện kênh cập nhật dự phòng CDN

- [x] Đo thực tế 27/12/2026: nhánh gương `update-mirror` đã có RELEASE.json và gói ZIP V17.1.19, CDN phục vụ đúng; nhưng data.jsdelivr `resolved?branch=update-mirror` trả về số phiên bản mới nhất chứ không phải mã commit như giả định ở V17.1.19, khiến panel bỏ qua kênh gương và vẫn báo lỗi GitHub.
- [x] Vá: `latestReleaseFromCdnMirror()` dùng số phiên bản phân giải được để đọc RELEASE.json theo thẻ phiên bản, dự phòng RELEASE.json gốc nhánh gương; gói ZIP vẫn tải từ thư mục phiên bản trên gương, checksum SHA-256 bắt buộc.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.20 (PR #34 merge e24c2ac, release-auto phát hành sáng 27/12/2026, gói đã lên nhánh gương update-mirror).
- [x] Xác minh thực địa trên Xperia sáng 27/12/2026: cập nhật V17.1.20 qua gói staging, Kiểm tra cập nhật trong panel báo đúng bản mới nhất qua kênh CDN, không còn lỗi GitHub.

## Bản V17.1.21 — giao diện kiểu aaPanel, menu gộp và sửa trạng thái Guardian

- [x] Định hướng Cường duyệt 27/12/2026: bố cục tính năng tương tự aaPanel, giữ màu đỏ chuyển sắc hiện tại (`linear-gradient(45deg,#a70e13,#ed1d24,#a70e13)`, nền sáng, sidebar trắng, đỏ làm điểm nhấn), tinh gọn tối đa nhưng không ảnh hưởng hoạt động toàn bộ server.
- [x] Menu gộp từ 19 mục thành 12 mục tiếng Việt: Tổng quan, Website, Cơ sở dữ liệu, Tệp tin, Dịch vụ, Tác vụ định kỳ, Giám sát, Mạng, Sao lưu, Cập nhật, Cài đặt, Terminal. Trang con (Tên miền Cloudflare, Trình soạn SQL, Guardian/Gói runtime/Module, Nhật ký/Kiểm tra hệ thống/Thông báo) vào qua tab phụ; mọi route cũ giữ nguyên, mục menu sáng đúng khi ở trang con. Kiểm kê trùng lặp: /plugins đã là redirect về /modules, SQL editor và trang trạng thái công khai còn hoạt động nên giữ và thêm lối vào; mật khẩu nâng cấp Telegram trong trang Cập nhật còn dùng thật nên giữ nguyên. Không bỏ tính năng nào vì không có bằng chứng chết; chỉ gộp lối vào.
- [x] Sửa gốc lỗi trang Guardian báo sai trạng thái (27/12/2026 hiện đã dừng/PID trống trong khi daemon chạy thật): lớp cũ chỉ tin một tín hiệu đọc /proc/PID/cmdline, đọc thất bại trên Android hoặc daemon đang khởi động lại sau cập nhật đều bị báo thành đã dừng; JS poll còn báo MariaDB tắt theo SQLite là "Lỗi". Nay GuardianService đối chiếu thêm nhịp tim guardian-status.json: nhịp tim tươi thì báo đang chạy kèm PID/thời điểm kiểm tra, chưa xác minh được PID thì ghi rõ, dữ liệu cũ/không đọc được có cảnh báo thay vì khẳng định đã dừng.
- [x] Bố cục an toàn: nút nguy hiểm (xóa, dừng dịch vụ/website/Guardian, khôi phục, gỡ gói) dùng viền đỏ đậm riêng phân biệt nút chính đỏ chuyển sắc, xác nhận kèm hậu quả; tiêu đề trang thống nhất tiếng Việt, bỏ lệch "TMS OS 6.0/4.0", "Unified Core", "TMS Explorer"; chữ phụ tăng tương phản và cỡ chữ. Chỉ sửa lớp giao diện và cách đọc trạng thái, không đổi cơ chế chạy dịch vụ, không đụng dữ liệu/cấu hình.
- [x] Hồi quy: `tests/v17_1_21_aapanel_ui_guardian_test.php` (menu 12 mục + tab phụ + route cũ nguyên vẹn, Guardian đa tín hiệu trong HOME tạm, nút nguy hiểm, tiêu đề); test payload mô phỏng V17.1.20 → V17.1.21 bảo toàn storage/Cloudflare.
- [x] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.21 (PR #35 merge, release-auto phát hành 27/12/2026, gói đã lên nhánh gương update-mirror).
- [x] Xác minh thực địa trên Xperia 27/12/2026: cập nhật V17.1.21, menu 12 mục đúng, trang Guardian hiện đúng trạng thái/PID/thời điểm kiểm tra, MariaDB hiện Không dùng, Kiểm tra cập nhật báo bản mới nhất, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.22 — trang Website gọn kiểu aaPanel

- [x] Cường báo 27/12/2026 trang Website rối: mỗi website một thẻ rất cao phơi mọi thứ cùng lúc. Nay mỗi website một hàng thấp hiện tên, trạng thái, cổng, sức khỏe HTTP + thời gian phản hồi, địa chỉ chính và cụm thao tác Mở/Quản lý tệp/Nhật ký; toàn bộ còn lại (địa chỉ truy cập LAN/Smart URL, thư mục gốc, tên miền, nạp lại/dừng/bật, bản chụp lưu, đổi cổng, xóa kèm tùy chọn xóa mã nguồn trong khu vực nguy hiểm) nằm trong mục "Chi tiết và cài đặt" mở rộng từng website. Giữ nguyên mọi form/action/name/CSRF, không mất chức năng nào.
- [x] Thêm ô tìm kiếm lọc website theo tên/cổng bằng JS phía client, kèm đếm kết quả và thông báo khi không khớp.
- [x] Tương thích điện thoại: dưới 760px hàng website xếp một cột, nút bấm tối thiểu 44px, khu vực chi tiết một cột, không tràn ngang; nhãn hiển thị thống nhất tiếng Việt (Sức khỏe, Thư mục gốc, Nhật ký, bản chụp lưu). Chỉ sửa lớp view/CSS/JS, không đổi backend/logic dịch vụ.
- [x] Hồi quy: `tests/v17_1_22_website_compact_test.php` (render HTML thật 3 website nhiều trạng thái, đối chiếu đủ form/chức năng cũ, CSS điện thoại); test payload mô phỏng V17.1.21 → V17.1.22 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.22 (chờ Cường duyệt merge, release-auto sau khi merge).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.22, trang Website gọn trên máy tính và điện thoại thật, mở Chi tiết từng website đủ chức năng, tìm kiếm lọc đúng, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.23 — trang Cơ sở dữ liệu kiểu aaPanel

- [x] Cường báo 27/12/2026 trang Cơ sở dữ liệu trống dù máy có file thật `qlkho/app/data/kho.db` và `home/data/landing.sqlite`: quét cũ chỉ tìm trong `~/websites/<site>/public` sâu 3 cấp. Nay quét toàn bộ thư mục website đệ quy tối đa 5 cấp (bỏ vendor/node_modules/cache), cộng thư mục TMS quản lý, xác minh header "SQLite format 3" trước khi liệt kê; Trình soạn SQL dùng chung danh sách quét.
- [x] Bố cục kiểu aaPanel: mỗi cơ sở dữ liệu một hàng thấp hiện tên, website sở hữu, dung lượng, số bảng, lần sửa gần nhất, đường dẫn rút gọn; tìm kiếm lọc theo tên/website; thao tác Duyệt dữ liệu (mở trình duyệt bảng hiện có), Sao lưu, Xuất file tải xuống, Nhập file, Xóa viền đỏ đậm kèm xác nhận hậu quả. Xóa/nhập đều sao lưu trước, chỉ thao tác trên file thuộc danh sách quét (chống path traversal). Tạo mới gắn website chọn sẵn hoặc TMS quản lý.
- [x] Khu MariaDB riêng: báo rõ đang tắt theo chế độ SQLite, không tự đổi chế độ/bật dịch vụ; khi máy ở chế độ MariaDB danh sách và thao tác MariaDB hiện có giữ nguyên.
- [x] Hồi quy: `tests/v17_1_23_database_aapanel_test.php` (HOME tạm giống máy thật: thấy đúng 2 file, loại file .db giả và file trong vendor, tạo/nhập/xóa có sao lưu, render HTML thật, CSS điện thoại); test payload mô phỏng V17.1.22 → V17.1.23 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.23 (Cường tự cập nhật sau khi đưa lên GitHub).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.23, trang Cơ sở dữ liệu hiện đúng kho.db + landing.sqlite, duyệt dữ liệu/sao lưu/xuất file hoạt động, giao diện điện thoại gọn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.24 — sửa bố cục trình duyệt bảng trang Cơ sở dữ liệu

- [x] Cường báo 27/12/2026 sau V17.1.23: dưới danh sách cơ sở dữ liệu lọt cột trình duyệt bảng cũ liệt kê mọi bảng kéo dài xuống, cột phải trống trơn. Gốc lỗi: trình duyệt Navicat cũ luôn render dưới danh sách và JS tự mở cơ sở dữ liệu đầu tiên khi tải trang, cột trái xổ bảng còn vùng dữ liệu bị ẩn. Nay trình duyệt ẩn mặc định, chỉ khi bấm "Duyệt dữ liệu" ở một hàng mới mở khung duyệt toàn chiều rộng của đúng cơ sở dữ liệu đó: đầu khung hiện rõ đang duyệt cơ sở dữ liệu nào kèm nút Đóng quay về danh sách, cột trái chỉ liệt kê bảng của cơ sở dữ liệu đang duyệt kèm tìm bảng, vùng dữ liệu bên phải hiện hướng dẫn ngắn khi chưa chọn bảng thay vì trống trơn.
- [x] Giữ nguyên mọi chức năng: duyệt/sửa dòng, tìm bảng, tạo cơ sở dữ liệu (gắn website ở SQLite; MariaDB tạo theo tên), sao lưu/xuất/nhập/xóa, Trình soạn SQL. Chế độ MariaDB nay cũng có danh sách hàng gọn + nút Duyệt dữ liệu thay vì chỉ trình duyệt cũ. Điện thoại: trình duyệt xếp một cột, cột bảng gọn cuộn trong khung, dữ liệu cuộn ngang trong khung, nút tối thiểu 44px, không tràn trang. Tiếng Việt, đỏ chuyển sắc giữ nguyên.
- [x] Hồi quy: `tests/v17_1_24_database_browser_layout_test.php` (render HTML thật SQLite + MariaDB: trình duyệt ẩn mặc định, không xổ bảng sẵn, khung duyệt có nút Đóng/tìm bảng/hướng dẫn, JS không tự mở khi tải trang và cột bảng giới hạn theo cơ sở dữ liệu đang duyệt, CSS điện thoại); test payload mô phỏng V17.1.23 → V17.1.24 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.24 (chờ đưa lên GitHub, Cường tự cập nhật).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.24, trang Cơ sở dữ liệu không còn cột bảng lọt xuống, bấm Duyệt dữ liệu mở đúng kho/landing, Đóng quay về danh sách, giao diện điện thoại gọn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.25 — nâng cấp trang Tệp tin kiểu aaPanel

- [x] Cường báo 27/12/2026 quản lý file còn cơ bản, thiếu nhiều so với aaPanel dù backend đã có tải lên/tải từ URL/tạo/đổi tên/sao chép/di chuyển/nén/giải nén/phân quyền/thùng rác/xem trước/trình soạn thảo/tìm kiếm. Nay danh sách dạng bảng cột Tên/Dung lượng/Quyền/Ngày sửa bấm tiêu đề sắp xếp tăng/giảm (thư mục ưu tiên trên cùng, trạng thái mũi tên rõ), nút chọn sắp xếp cho điện thoại, chuyển xem Danh sách/Lưới nhớ lựa chọn phía client.
- [x] Dung lượng thư mục tính theo yêu cầu từng thư mục và tổng thư mục hiện tại (giới hạn 20.000 mục quét, cache 60 giây, ghi rõ ước lượng khi chạm giới hạn); tổng số mục/thư mục/tệp và dung lượng tệp của thư mục hiện tại hiện trên thanh công cụ. Panel Thuộc tính: tên, loại, đường dẫn rút gọn kèm sao chép, dung lượng (thư mục kèm số tệp/thư mục con), quyền dạng chữ + bát phân, ngày tạo/sửa.
- [x] Chọn tất cả/bỏ chọn kèm trạng thái chọn một phần, thanh thao tác hàng loạt hiện số mục + tổng dung lượng đã chọn, thêm Tải xuống hàng loạt nén ZIP tạm rồi tải và dọn file tạm, bên cạnh sao chép/di chuyển/nén/phân quyền/xóa. Menu thao tác từng mục đủ Mở/Sửa/Xem trước/Tải xuống/Giải nén/Tạo ZIP/Sao chép/Di chuyển/Đổi tên/Phân quyền/Thuộc tính/Xóa viền đỏ đậm kèm xác nhận, chỉ hiện mục phù hợp loại file.
- [x] Giữ nguyên phạm vi an toàn root Websites/Backups/Logs, route mới (dung lượng/thuộc tính/tải hàng loạt) chống path traversal qua resolveExisting, tải hàng loạt có CSRF, không đụng dữ liệu ứng dụng khác. Điện thoại: cột phụ ẩn thành dòng meta, vẫn sắp xếp qua nút chọn, nút tối thiểu 44px, không tràn ngang.
- [x] Hồi quy: `tests/v17_1_25_file_manager_aapanel_test.php` (HOME tạm: dung lượng/thuộc tính/tải hàng loạt đúng, chặn traversal/root lạ, render HTML thật đủ cột/lưới/chọn tất cả/thuộc tính/menu, CSS điện thoại); mô phỏng JS sắp xếp tên/dung lượng/ngày sửa; test payload mô phỏng V17.1.24 → V17.1.25 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.25 (chờ đưa lên GitHub, Cường tự cập nhật).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.25, trang Tệp tin sắp xếp/lưới/dung lượng thư mục/thuộc tính/chọn tất cả/tải hàng loạt hoạt động, giao diện điện thoại gọn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.26 — sửa lỗi xem trước tệp

- [x] Cường báo 27/12/2026 bấm xem trước file `admin-key.js` hiện biểu tượng ảnh vỡ: JS xem trước mặc định chèn thẻ `img` cho mọi loại không phải video/âm thanh, backend chỉ phân loại ảnh/video/âm thanh nên văn bản/code không có đường xem trước đúng. Nay phân loại đủ ảnh/video/âm thanh/PDF/văn bản; file js/php/html/css/json/md/txt/log xem trước dạng văn bản cuộn trong khung, chèn bằng `textContent` escape XSS, giới hạn 256 KB đầu kèm ghi chú cắt ngắn; loại không hỗ trợ hiện thông báo rõ kèm nút Tải xuống, không bao giờ hiện ảnh vỡ.
- [x] Hộp thoại xem trước có nút Sửa (file sửa được), Tải xuống, Đóng; bấm tên file code mở xem trước văn bản nhất quán menu Sửa/Xem trước. Controller giữ nosniff, thêm CSP `default-src 'none'; sandbox`, header loại/cắt ngắn; phạm vi root và chống traversal giữ nguyên. Điện thoại hộp thoại vừa màn hình, văn bản cuộn trong khung, nút tối thiểu 44px.
- [x] Hồi quy: `tests/v17_1_26_file_preview_test.php` (phân loại từng loại file, js là văn bản, cắt ngắn, render modal, escape XSS); test payload mô phỏng V17.1.25 → V17.1.26 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.26 (chờ đưa lên GitHub, Cường tự cập nhật).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.26, xem trước file js hiện văn bản, ảnh/PDF đúng loại, hộp thoại điện thoại gọn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.27 — thẻ Pin ở Tổng quan + website dạng ứng dụng không báo Ngoại tuyến oan

- [x] Cường yêu cầu 28/12/2026 thêm module trạng thái pin chung hàng 4 thẻ Tổng quan (RAM/Dung lượng/Tải hệ thống/Uptime), gọn gàng: nay hàng có 5 thẻ một hàng trên máy tính, thẻ Pin hiện % còn lại, thanh mức pin, dòng phụ Đang sạc/Không sạc/Đã đầy kèm nguồn sạc/nhiệt độ nếu máy báo thật; điện thoại xếp 2 cột, thẻ Pin trải hết hàng, không tràn ngang.
- [x] Dữ liệu pin đọc qua `termux-battery-status` (Termux:API), dự phòng `/sys/class/power_supply` nếu Android cho phép; cache 30 giây ở máy chủ + endpoint JSON nhẹ tự làm mới 30 giây, không làm chậm panel. Không đọc được pin hiện Không xác định, không báo 0% giả.
- [x] Sửa mục Website báo Ngoại tuyến oan: website dạng ứng dụng chạy cổng riêng thiếu thư mục gốc hoặc file tĩnh `tms-health.txt` không đạt nay để kiểm tra ứng dụng nền phân xử (Đang xác minh rồi Khỏe khi ứng dụng trả lời), chỉ cổng thật sự không kết nối được mới Ngoại tuyến ngay.
- [x] Hồi quy: `tests/v17_1_27_dashboard_battery_test.php` (đang sạc/không sạc/đã đầy/cắm không sạc/không dữ liệu/cache 30 giây/5 thẻ một hàng), `tests/v17_1_27_website_health_app_test.php` (ứng dụng 200, file tĩnh 404, thiếu root, cổng chết); test payload mô phỏng V17.1.26 → V17.1.27 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.27 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.27 trong panel, thẻ Pin hiện đúng % và trạng thái sạc thật của máy, mục Website của ứng dụng đang chạy không còn Ngoại tuyến oan, giao diện điện thoại gọn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.28 — báo cáo Telegram mỗi giờ bỏ IP, thêm thông tin máy chủ

- [x] Cường yêu cầu 28/12/2026 điều chỉnh thông báo Telegram mỗi giờ: bỏ hẳn phần IP (danh sách IP hoạt động, số IP duy nhất, số IP theo đích); giữ tổng yêu cầu, phản hồi 4xx/5xx, truy cập theo Panel/website.
- [x] Thêm mục Máy chủ như hàng thẻ Tổng quan: RAM % + đã dùng/tổng MB, Dung lượng % + đã dùng/tổng GB, Tải hệ thống load average 1 phút, Uptime, Pin % + Đang sạc/Không sạc/Đã đầy + nguồn sạc/nhiệt độ nếu máy báo thật; lấy đúng `SystemService::metrics()` + `MonitoringService::batteryStatus()` để khớp panel, pin không đọc được ghi Không xác định. Lịch gửi và cấu hình bot/chat giữ nguyên, giao diện trang Tác vụ định kỳ cập nhật chữ tương ứng.
- [x] Hồi quy: `tests/v17_1_28_telegram_hourly_server_test.php` (không IP, đủ 5 thông tin máy chủ đúng số mẫu ảnh Tổng quan, pin thiếu dữ liệu), `tests/access_report_service_test.php`, `tests/access_report_worker_bootstrap_test.php`; test payload mô phỏng V17.1.27 → V17.1.28 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.28 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.28 trong panel, báo cáo Telegram giờ kế tiếp không còn IP và số RAM/Dung lượng/Tải/Uptime/Pin khớp Tổng quan, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.29 — sửa lỗi 502 trang Thùng rác

- [x] Cường báo 28/12/2026 vào Thùng rác bị Cloudflare 502, nhật ký nginx: "upstream sent too big header" sau hàng loạt PHP Warning Undefined array key is_dir/name/root/relative/deleted_at/id trong trash.php. Gốc lỗi: vòng lặp menu phụ trong header dùng chung biến `$items`/`$it` ghi đè dữ liệu thùng rác của view (từ V17.1.21), mỗi mục render thành dữ liệu menu thiếu khóa. Nay biến header có tiền tố `tms` riêng, không ghi đè view nào (trang Gói cập nhật dùng `$items` cũng hết bị ảnh hưởng).
- [x] Thùng rác tương thích ngược định dạng cũ trên máy thật (id 8 hex, dữ liệu tên `payload`, `deleted_at` dạng chuỗi, root `home`): liệt kê/đếm/khôi phục về đúng tên gốc/xóa/dọn sạch hoạt động cả hai định dạng; meta thiếu khóa điền mặc định an toàn (tên từ relative, is_dir/dung lượng từ payload, ngày xóa từ chuỗi/id), meta hỏng hoặc id lệch bỏ qua, tuyệt đối không phát PHP Warning khi render. View thùng rác dùng null coalescing mọi khóa.
- [x] Rà trang dữ liệu JSON tương tự: Sao lưu (meta thiếu id/scope/note/created_ts) và Tác vụ định kỳ (job thiếu name/command/schedule) chuẩn hóa ở service + null coalescing ở view, tránh warning hàng loạt cùng mẫu.
- [x] Hồi quy: `tests/v17_1_29_trash_legacy_test.php` (thùng rác hai định dạng + meta thiếu khóa/hỏng/id lệch, render trang thật bắt mọi warning, khôi phục đúng tên, đếm/dọn, chặn id lạ), `tests/file_manager_trash_test.php`; test payload mô phỏng V17.1.28 → V17.1.29 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.29 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.29 trong panel, trang Thùng rác mở được hiện đủ 7 mục cũ, khôi phục/xóa thử một mục, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.30 — logo bo góc + phê duyệt đăng nhập qua Telegram

- [x] Cường báo 28/12/2026 favicon trên tab và logo trang chủ chưa bo góc, trông thô: tạo lại favicon (64/32), apple-touch-icon, icon PWA 192/512 (cả bản solid), tms-app-icon, logo trang chủ/panel/đăng nhập/splash từ logo gốc 2048px với mặt nạ bo góc trong suốt thật 22.5%; icon maskable giữ full-bleed cho hệ điều hành tự cắt theo vùng an toàn. CSS logo trang chủ, sidebar, đăng nhập, xem trước thương hiệu bo 22.5% đồng nhất; favicon/logo/icon kèm tham số phiên bản để hết kẹt cache icon vuông cũ. Logo tùy chỉnh tải lên trong Cài đặt cũng được bo góc bằng GD và sinh đủ favicon/apple-touch/landing.
- [x] Cường chốt thêm phê duyệt đăng nhập panel qua Telegram: thiết bị đã phê duyệt giữ cookie token dài hạn (máy chủ chỉ lưu hash) đăng nhập bình thường bằng mật khẩu; thiết bị lạ nhập đúng mật khẩu vẫn chưa được tạo phiên, Telegram nhận thông báo (tài khoản, thiết bị/trình duyệt, IP, thời gian) kèm nút Phê duyệt/Từ chối mã một lần, chờ tối đa 5 phút, trang đăng nhập hiện trạng thái chờ và tự hỏi kết quả. Từ chối/hết hạn/Telegram lỗi gửi đều chặn đăng nhập (fail-closed), giới hạn yêu cầu chờ theo IP, chỉ đúng chat Telegram đã cấu hình mới phê duyệt được, nhật ký không chứa mật khẩu/token.
- [x] Trang Cài đặt thêm thẻ Phê duyệt đăng nhập qua Telegram: bật/tắt, danh sách thiết bị tin cậy (tên trình duyệt, IP gần nhất, lần dùng cuối), thu hồi từng thiết bị hoặc tất cả. Bật lần đầu thiết bị hiện tại được tin cậy ngay để không tự khóa ngoài panel; chưa lưu Bot Token/Chat ID thì không cho bật và báo rõ. Kênh nhận nút bấm dùng polling Telegram sẵn có, hoạt động cả khi lệnh /status, /restart đang tắt và không tự bật hai lệnh đó.
- [x] Cơ chế sinh icon lúc đóng gói: push snapshot qua GitHub App không nhận file nhị phân nên repo giữ PNG gốc vuông; `scripts/generate-rounded-icons.php` (PHP CLI + GD) sinh lại toàn bộ favicon/icon/logo bo góc 22.5% từ logo gốc 2048px, maskable full-bleed, và builder `tests/build_v17_1_30_payload.sh` chạy script trên cây payload trước khi nén ZIP — gói phát hành chứa icon bo góc thật. Thiếu GD thì script/builder báo lỗi rõ và dừng đóng gói, không ship icon vuông âm thầm (workflow CI/release hiện khai báo extensions zip, mbstring, curl — chưa khai báo gd tường minh).
- [x] Hồi quy: `tests/v17_1_30_logo_login_approval_test.php` (chạy script sinh icon vào thư mục tạm, góc trong suốt thật, maskable không bo cứng, manifest/CSS/cache; Telegram giả lập: thiết bị tin cậy vào thẳng, thiết bị lạ chờ, chat lạ/sai mã bị chặn, phê duyệt thành tin cậy, từ chối/hết hạn chặn, giới hạn tần suất, thu hồi, nhật ký không lộ bí mật); test payload kiểm tra pixel góc icon trực tiếp trong ZIP, mô phỏng V17.1.29 → V17.1.30 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.30 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.30, favicon tab và logo trang chủ bo góc, bật phê duyệt Telegram trong Cài đặt, đăng nhập thử bằng trình duyệt lạ nhận thông báo và bấm Phê duyệt/Từ chối thật, thiết bị tin cậy vào thẳng, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.31 — sửa phê duyệt đăng nhập Telegram không chuyển trạng thái

- [x] Cường báo 28/12/2026 trên iPhone Safari: Telegram đã phê duyệt nhưng trang chờ treo mãi, đếm ngược vẫn chạy, lặp lại 3 lần. Gốc rễ: `/login/approval-status` không nằm trong danh sách public() nên router default-deny chuyển hướng poll (chưa đăng nhập) về `/login` dạng HTML 302; JS đọc JSON thất bại rồi thử lại vô hạn. Test HTTP thật tái hiện đúng HTTP 302 trước khi sửa.
- [x] Sửa triệt để: khai báo public cho `/login/approval-status` (tự xác thực bằng token trình duyệt một lần 256-bit gắn đúng yêu cầu), bỏ kiểm tra CSRF/phiên ở bước hỏi kết quả để cookie phiên mất trên Safari/Cloudflare không chặn oan, sai token vẫn trả invalid. JS trang chờ: nhận approved chuyển vào panel ngay, denied/expired/invalid hiện rõ và dừng đếm ngược, lỗi mạng/HTTP/JSON tạm thời tự thử lại sau 3 giây.
- [x] Tin nhắn xác nhận Telegram xuống dòng thật, hết ký tự literal `\n\n` (chuỗi nháy đơn trong TelegramCommandService).
- [x] Hồi quy: `tests/v17_1_31_login_approval_poll_test.php` chạy máy chủ HTTP thật (php -S): poll không cookie/CSRF trả pending JSON, sai token invalid, phê duyệt giả lập xong poll nhận approved + cookie tin cậy + cookie phiên, vào được /dashboard, yêu cầu tiêu thụ một lần, từ chối trả denied; test payload mô phỏng V17.1.30 → V17.1.31 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.31 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa: cập nhật V17.1.31, đăng nhập panel bằng iPhone Safari thiết bị lạ, bấm Phê duyệt trên Telegram và trang chờ tự vào panel; thử Từ chối thấy báo rõ dừng đếm ngược; tin nhắn xác nhận xuống dòng đúng.

## Bản V17.1.32 — giao diện Atmosphere toàn panel

- [x] Cường gửi template Atmosphere 31/12/2026, duyệt bản xem thử nguyên văn "ok vậy là quá đẹp rồi, làm luôn nhé": áp hệ token Atmosphere vào `public/assets/app.css` phủ toàn bộ class cũ (route/form/action/name/CSRF giữ nguyên, không mất tính năng) — vật liệu chalk nhạt không viền, thẻ nổi raised, ô chỉ số/ô nhập khắc lõm well, nút keycap nổi 5px bấm lún 4px (chính đỏ chuyển sắc, phụ vật liệu, nguy hiểm viền đỏ đậm tách riêng), sidebar keypad 12 mục + Guardian mini theo nhịp tim thật + phiên bản dưới logo, tab phụ/badge/toast/hộp thoại/công tắc/bảng/Tệp tin cùng chất liệu; chế độ tối cùng ngôn ngữ độ sâu trên vật liệu slate đậm. Bỏ tải font Google CDN, CSS thuần không thư viện, tôn trọng prefers-reduced-motion.
- [x] Tổng quan theo bản xem thử: 6 thẻ well CPU/RAM/Dung lượng/Pin/Tải/Uptime, dial kim quét tải hệ thống (SVG thuần, chuẩn hóa theo số nhân), trạng thái dịch vụ + Guardian, danh sách website, điều khiển nhanh và cài ứng dụng giữ nguyên. `SystemService::metrics()` thêm `cpu_percent` (chênh lệch /proc/stat giữa hai lần đọc, lần đầu ghi "Đang đo" không bịa số, không ngủ chờ đo), `cpu_cores`, `load_5m`, `load_15m`.
- [x] Trang chủ công khai đổi chất liệu Atmosphere + đỏ chủ đạo, giữ nguyên nội dung giới thiệu và nút; gộp sửa lỗi thừa chữ V trước phiên bản ("V V17.1.31") chờ từ 29/12. Đăng nhập cùng phong cách, logo bo góc 22,5%.
- [x] Hồi quy: `tests/v17_1_32_atmosphere_ui_test.php` (token/keycap/well/dial, menu đúng 12 mục, route cũ, hết thừa chữ V, render thật Tổng quan + trang chủ không PHP Warning, CPU thật); render Chrome headless desktop 1440px + điện thoại 390px cho Tổng quan/trang thành phần/trang chủ/đăng nhập: tràn ngang 0px, không cắt chữ, nút điện thoại đủ 44px; test payload mô phỏng V17.1.31 → V17.1.32 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.32 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.32 trong panel, cảm giác bấm keycap và dial trên máy thật, chuyển trang không chậm hơn, mọi trang (Website/Cơ sở dữ liệu/Tệp tin/Dịch vụ/Cài đặt/Terminal) cùng phong cách không mất chức năng, trang chủ hết thừa chữ V, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.33 — quản lý PHP, tự động cập nhật bản vá, PHP cũ cho website legacy

- [x] Cường yêu cầu 01/01/2027: PHP đang 8.5.1, kho đã có bản mới; muốn tự động cập nhật khi PHP có phiên bản mới và hỗ trợ nhiều phiên bản PHP cho từng website, vì website cũ đôi khi không chạy trên PHP mới. Nghiên cứu nguồn gói thật: kho chính thức Termux chỉ có một gói `php` bản mới nhất (kèm php-* cùng ABI), không có php8.0–php8.4 cài song song; TUR (kho cộng đồng) chỉ có php7 7.4.33 + php7-fpm và php7.2 7.2.34, cả hai khai CONFLICTS=php và cài cùng $PREFIX/bin/php nên không cài song song bằng apt được.
- [x] Trang Dịch vụ → Quản lý PHP: phiên bản đang chạy, ứng viên trong kho gói (apt-cache policy), kiểm tra cập nhật, cập nhật bản vá có khóa chống chạy trùng + sao lưu cấu hình/gói trước + nâng cả php và extension php-* cùng ABI + khởi động lại PHP engine + kiểm tra sức khỏe panel, không đạt thì quay lại đúng phiên bản gói cũ nếu kho còn giữ. Công tắc tự động cập nhật bản vá 04:15 hằng ngày qua cron; nhảy nhánh (8.5 → 8.6/9.0) không bao giờ tự chạy, luôn cần Cường bấm xác nhận tay trong panel.
- [x] PHP cũ cho website legacy: cài PHP 7.4 đặt riêng từ TUR bằng tải .deb (php7, php7-fpm + thư viện phụ thuộc) rồi trích xuất vào ~/.tms-os/php-versions/php74, không cài vào hệ thống, không xung đột PHP chính; kiểm chứng binary chạy thật sau trích xuất, lỗi thì dọn sạch và báo rõ. Danh mục ghi rõ PHP 8.0–8.4 chưa có nguồn cài song song trên Termux/TUR. Gỡ bản đặt riêng chỉ khi không website nào còn dùng.
- [x] Chọn phiên bản PHP riêng từng website trong Website → Chi tiết và cài đặt: metadata php_version, nginx sinh fastcgi_pass đúng cổng (hệ thống 9000, đặt riêng 9010+ theo thứ tự), pool riêng qua scripts/tms-php-pool.sh (LD_LIBRARY_PATH + extension_dir riêng, chỉ giết PID đã xác minh cmdline, tự bật cùng TMS-OS khi khởi động). Panel luôn chạy PHP hệ thống, không bị website kéo theo.
- [x] Hồi quy: `tests/v17_1_33_php_manager_test.php` (phân loại bản vá/nhảy nhánh/downgrade, parse apt policy, cập nhật bản vá + quay lại khi sức khỏe không đạt bằng kho gói giả lập, nhảy nhánh chờ xác nhận, PHP 7.4 đặt riêng cấp cổng 9010, nginx sinh đúng cổng cho website legacy/mặc định, danh mục legacy 7.4 khả dụng và 8.0–8.4 chưa có nguồn, gỡ bị chặn khi website còn dùng); test payload mô phỏng V17.1.32 → V17.1.33 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.33 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.33, trang Quản lý PHP hiện đúng bản đang chạy/ứng viên kho gói, bật tự động cập nhật bản vá, cài PHP 7.4 đặt riêng từ TUR (binary chạy thật trên máy, website cũ chọn PHP 7.4 mở được), website mặc định và panel nguyên vẹn, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.34 — sửa nút chồng đè toàn panel

- [x] Cường báo 01/01/2027 các nút trang Quản lý PHP chồng đè lên nhau: hàng Kiểm tra cập nhật/Cập nhật lên 8.5.14-2 đè nút Bật tự động cập nhật bản vá ở hàng dưới. Gốc rễ: nút keycap Atmosphere có viền cứng 5px + bóng rơi 10–12px tràn xuống dưới mặt nút, trong khi các cụm nút cũ chỉ cách nhau 7–8px và form hàng dưới không có margin.
- [x] Sửa gốc rễ toàn panel trong `public/assets/app.css`, không chắp vá một trang: token `--btn-gap-row:16px`/`--btn-gap-col:12px` áp cho mọi cụm nút (row-actions, website/database/service actions, update-btn-group, backup/table actions, tab phụ, lưới nút…), khối nút/form xếp chồng trong thẻ cách nhau 16px (đúng ca `.row-actions` + `form.check-line` trang Quản lý PHP), hàng danh sách chứa nút chừa đệm dưới 14px, điện thoại nút tự động cập nhật co giãn không tràn ngang.
- [x] Hồi quy: `tests/v17_1_34_buttons_overlap_test.php` khóa token khoảng cách, danh sách cụm nút vào quy tắc chung, margin khối xếp chồng và bump version; test payload mô phỏng V17.1.33 → V17.1.34 bảo toàn storage/Cloudflare. Render Chrome headless trong sandbox bị chặn bởi chính sách WebGL của trình duyệt nên chưa chụp được desktop/điện thoại ở bước này.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.34 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.34, trang Quản lý PHP hai hàng nút hết chồng đè, các trang nhiều nút (Website/Cơ sở dữ liệu/Dịch vụ) khoảng cách đều, điện thoại không tràn ngang.

## Bản V17.1.35 — vá an toàn cập nhật PHP sau sự cố panel chết hẳn

- [x] Sự cố thật 01/01/2027: Cường bấm Cập nhật PHP 8.5.1 → 8.5.14-2 trong trang Quản lý PHP, panel 502 rồi mất phản hồi hoàn toàn, Telegram /restart không được xử lý, Guardian không cứu được; Xperia ở nhà, chưa có log máy thật. Bằng chứng code của gốc rễ: cập nhật chạy đồng bộ trong request panel (PhpManagerController → runUpdate), apt thay binary/thư viện PHP giữa chừng, restartPhpEngine giết chính engine đang phục vụ request, health check + rollback nằm trong tiến trình PHP sắp bị giết nên không chạy được; không đặt maintenance lock nên Guardian có thể restart PHP giữa chừng apt; vòng quét Telegram và cron tự động đều là PHP nên chết theo; Guardian repair có hạn mức 6 lần/giờ rồi dừng. Chưa rõ apt có cài dở dang/extension lệch ABI hay không — chờ log ~/logs/services/php-manager.log trên Xperia.
- [x] Thiết kế lại: `scripts/tms-php-update-worker.sh` bash độc lập tách khỏi PHP engine — panel/cron chỉ phóng worker bằng nohup rồi trả lời ngay; worker flock chống chạy trùng, ghi trạng thái `~/.tms-os/config/php-update-state.json` + nhật ký, đặt maintenance lock, sao lưu cấu hình + phiên bản gói cũ, apt --only-upgrade cả php/php-*, sửa gói dở dang (dpkg --configure -a, apt-get install -f) khi apt lỗi, restart engine, kiểm tra php -v + panel bằng bash/curl thử lại nhiều vòng, không khỏe tự quay lại đúng phiên bản gói cũ bằng apt --allow-downgrades trong chính worker. Tự động cập nhật bản vá dùng cùng đường này (cron gọi worker auto, nhảy nhánh chờ xác nhận). Không kill PID mù.
- [x] Guardian (bash): nhận diện worker đang cập nhật qua file trạng thái còn tươi thì hoãn repair PHP; nhận diện PHP engine chết hẳn qua cmdline /proc thì bật lại ngay.
- [x] Trang Quản lý PHP hiện trạng thái vòng cập nhật gần nhất + hướng dẫn khôi phục thủ công từng bước trong Termux khi panel không vào được (php -v, nhật ký, dpkg/apt sửa gói dở, restart engine, quay lại bản cũ, restart Guardian/start-tms).
- [x] Hồi quy: `tests/v17_1_35_php_update_safety_test.php` kho gói giả lập qua PATH — cập nhật bản vá thành công, bản mới hỏng tự quay lại đúng phiên bản cũ, nhảy nhánh tự động chờ xác nhận không cài, service chỉ phóng worker không apt trong request, Guardian hoãn/bật lại engine, hướng dẫn khôi phục; test payload mô phỏng V17.1.34 → V17.1.35 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.35 (chờ đưa lên GitHub; Xperia phải khôi phục panel trước mới cập nhật được).
- [] Xác minh thực địa trên Xperia: khôi phục panel theo hướng dẫn Termux, đọc log php-manager xác định apt có dở dang không, cập nhật V17.1.35, bấm cập nhật PHP thấy chạy nền + trạng thái, panel chỉ chớp khi engine restart, Telegram /restart xử lý được, tiến trình ứng dụng khác trên máy nguyên vẹn.

## Bản V17.1.36 — vá gốc rễ phụ thuộc khi cập nhật PHP

- [x] Sự cố thật 01/01/2027 đã rõ gốc rễ phụ thuộc: cập nhật PHP 8.5.1 → 8.5.14-2 chỉ nâng php/php-* (--only-upgrade) mà không nâng thư viện phụ thuộc, PHP mới thiếu libssl.so.4 rồi libicuio.so.79, panel chết; khôi phục bằng apt-get upgrade toàn bộ 98 gói, PHP 8.5.14 chạy, panel 200.
- [x] Worker `scripts/tms-php-update-worker.sh`: cài php/php-* không kèm --only-upgrade để apt kéo cả cây phụ thuộc; kiểm tra thiếu thư viện bằng php -v + ldd trước khi restart engine; thiếu thì tự bổ sung phụ thuộc (apt-get install php/php-* + install -f, tối đa 2 vòng) rồi kiểm tra lại, ghi rõ thư viện thiếu vào nhật ký/trạng thái; bổ sung vẫn hỏng mới quay lại bản cũ, không restart engine với PHP hỏng. Hướng dẫn khôi phục thủ công bổ sung apt-get upgrade khi thiếu thư viện.
- [x] Hồi quy: `tests/v17_1_36_php_dependencies_test.php` kho giả lập — PHP mới thiếu libssl.so.4 tự bổ sung phụ thuộc thành công, bổ sung vẫn hỏng quay lại đúng bản cũ, không còn --only-upgrade; test payload mô phỏng V17.1.35 → V17.1.36 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.36 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.36, trang Quản lý PHP hiện PHP 8.5.14, bật tự động cập nhật bản vá, lần cập nhật PHP kế tiếp kéo cả phụ thuộc và panel chỉ chớp khi engine restart.

## Bản V17.1.37 — SSH từ xa qua Cloudflare Tunnel

- [x] Bối cảnh: Xperia XZ Premium Android 7 không cài được Tailscale; Cường muốn điều khiển Termux từ xa khi không cắm cáp/scrcpy. Đường đi qua chính Cloudflare Tunnel TMS-OS đang chạy (cloudflared --token), OpenSSH cổng 8022, người dùng Termux u0_a316.
- [x] Trang Mạng thêm thẻ SSH từ xa qua Cloudflare Tunnel: trạng thái sshd/cổng 8022/tunnel/tên người dùng Termux thật, tên miền SSH gợi ý ssh.<domain gốc panel> (taone.thc.io.vn → ssh.thc.io.vn) hoặc Cường nhập, hướng dẫn từng bước phía Cloudflare (Public Hostname kiểu SSH trỏ localhost:8022 trong tunnel hiện có + ứng dụng Access/Zero Trust policy chỉ email của Cường + cài cloudflared phía máy khách), cảnh báo bắt buộc Access.
- [x] Công tắc chỉ bật khi tích xác nhận đã tạo Access; bật thì ghi cấu hình + script tự khởi động `~/.tms-os/scripts/start-filebrowser-ssh-remote.sh` (idempotent, xác minh tên tiến trình sshd) và đảm bảo sshd chạy; tắt thì gỡ tự khởi động, tùy chọn dừng sshd chỉ theo PID đã xác minh cmdline; start-tms.sh tôn trọng công tắc tắt sau khi Cường đã chạm công tắc (chưa chạm thì giữ hành vi cũ sshd luôn chạy cho LAN). Không lưu mật khẩu SSH, nhắc passwd mạnh/khóa authorized_keys, nhật ký bật/tắt tại ~/logs/services/remote-ssh.log.
- [x] Lệnh SSH sẵn copy Windows/macOS/Linux dùng `cloudflared access ssh --hostname %h` làm ProxyCommand; giao diện Atmosphere tiếng Việt, điện thoại tương thích.
- [x] Hồi quy: `tests/v17_1_37_remote_ssh_test.php` sshd giả lập — gợi ý tên miền/lệnh, chưa xác nhận Access không bật được, bật đúng cấu hình + tự khởi động + sshd lên, tắt gỡ tự khởi động + dừng sshd đã xác minh; test payload mô phỏng V17.1.36 → V17.1.37 bảo toàn storage/Cloudflare.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.37 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa trên Xperia: cập nhật V17.1.37, Cường tạo tay Public Hostname SSH + ứng dụng Access trên Cloudflare dashboard, bật công tắc trong trang Mạng, SSH từ máy tính ngoài mạng nhà bằng lệnh sẵn copy, khởi động lại máy kiểm tra sshd tự lên, tắt công tắc kiểm tra đường từ xa đóng.

## Bản V17.1.38 — Quản lý nguồn điện qua ổ cắm Xiaomi

- [x] Bối cảnh: Cường có ổ cắm Xiaomi Mi Smart Plug (Mi Home), Xperia chạy TMS-OS 24/7; yêu cầu tự bật sạc khi pin xuống khoảng 30–50% (mặc định 40%, chỉnh được kể cả 20%), tắt khi đạt ngưỡng trên (mặc định 80%) để đỡ chai pin/nóng máy. Sony Xperia SO-04J không root, dây sạc luôn cắm. Token Cường tự nhập trong panel, tuyệt đối không gửi qua chat.
- [x] `app/Services/MiioClient.php`: giao thức miIO nội bộ UDP 54321 PHP thuần — handshake hello lấy device id/timestamp, AES-128-CBC khóa suy từ token (key MD5(token), IV MD5(key+token)), checksum MD5 header 32 byte; hỗ trợ cả họ lệnh cũ set_power/get_prop và họ MIoT set_properties/get_properties (siid 2, piid 1) tùy model/firmware ổ cắm.
- [x] `app/Services/SmartChargingService.php` + worker `scripts/tms-smart-charging.php`: vòng canh cron 5 phút, pin ≤ ngưỡng bật thì bật ổ cắm, ≥ ngưỡng tắt thì tắt, chỉ đổi trạng thái khi cần chống bật/tắt liên tục, báo Telegram khi bật/tắt, lỗi ổ cắm ghi log + trạng thái rồi thử lại vòng sau, không làm sập panel/Guardian.
- [x] Trang Giám sát thẻ Quản lý nguồn điện: pin hiện tại + trạng thái sạc, trạng thái ổ cắm, ngưỡng bật/tắt chỉnh được (5–95%, bật < tắt), công tắc tính năng, nút bật/tắt ổ cắm thử, lần bật/tắt gần nhất, cảnh báo không nối được ổ cắm, hướng dẫn lấy IP/token từ Mi Home. Token + IP lưu `~/.tms-os/config/smart-charging.json` quyền 600, không hiện lại token, không ghi token vào log; mặc định tắt tới khi Cường nhập IP/token và bật.
- [x] Tự kiểm chứng trạng thái thật (bài học lịch Mi Home không chạy làm máy hết pin sập hệ thống đêm 12/11/2026): sau mỗi lệnh đọc lại get_prop power xác nhận, thử lại tối đa 3 lần, đối chiếu máy có đang sạc thật không; lệnh không đạt ghi nhật ký + cảnh báo. Pin ≤ ngưỡng cảnh báo (mặc định 25%) mà không có điện vào thì cảnh báo Telegram, lặp tối đa mỗi 30 phút chống spam.
- [x] Hồi quy: `tests/v17_1_38_smart_charging_test.php` — vector miIO mã hóa/gói/checksum/token sai/gói bị sửa, logic ngưỡng, cấu hình token kín quyền 600 không lộ panel/log, vòng canh ổ cắm giả lập chống bật/tắt thừa + Telegram + lỗi thử lại; test payload mô phỏng V17.1.37 → V17.1.38 bảo toàn storage/Cloudflare; hợp đồng route 170 → 172.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.38 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa: Cường cung cấp IP + token ổ cắm Mi Smart Plug (trích từ Mi Home, đặt IP tĩnh trong router), cập nhật V17.1.38, nhập cấu hình, bấm bật/tắt thử nghe rơ-le ổ cắm, bật vòng canh, xả pin dưới ngưỡng kiểm tra tự bật sạc và đạt ngưỡng trên tự tắt, nhận tin Telegram.

## Bản V17.1.39 — vá lỗi 500 thiếu class sau V17.1.38

- [x] Sự cố thật 01/01/2027: Cường cập nhật V17.1.38, panel lỗi 500 mọi trang — PHP Fatal Class "SmartChargingService" not found tại MonitoringController.php:6. Gốc rễ: public/index.php nạp service theo danh sách cứng, V17.1.38 thêm SmartChargingService + MiioClient nhưng quên thêm vào danh sách nạp.
- [x] Vá: thêm MiioClient, SmartChargingService vào danh sách nạp public/index.php; rà toàn bộ app/Services + app/Controllers đối chiếu danh sách, phát hiện thêm StuckProcessCleaner cũng thiếu (OperationalAlertsService phía web gọi tới, không phải chỉ cron) nên bổ sung luôn. Không còn class nào thiếu, không có ngoại lệ CLI/cron.
- [x] Hồi quy: `tests/v17_1_39_autoload_classes_test.php` khẳng định mọi file app/Services + app/Controllers đều có trong danh sách nạp, không trùng, và nạp thật danh sách trong tiến trình con sạch không fatal, class_exists đủ; test payload mô phỏng V17.1.38 → V17.1.39 bảo toàn storage/Cloudflare, assert ZIP chứa đủ ba class trong public/index.php.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.39 (chờ đưa lên GitHub, Cường tự cập nhật trong panel — panel đang 500 nên có thể cần cập nhật qua SSH/Terminal bằng gói ZIP hoặc UpdateService::apply()).
- [] Xác minh thực địa: Cường cập nhật V17.1.39, panel hết 500 vào được mọi trang, thẻ Quản lý nguồn điện trang Giám sát hiện đúng, nhập IP/token ổ cắm và thử bật/tắt.

## Bản V17.1.40 — sửa nút thẻ Quản lý nguồn điện lạc quẻ

- [x] Cường phản hồi ảnh thẻ Quản lý nguồn điện 01/01/2027: nút Lưu cấu hình đỏ phẳng, Bật/Tắt ổ cắm thử không style, không đúng giao diện Atmosphere. Gốc: monitoring view nút Lưu dùng class btn-primary thiếu btn, nút thử không class.
- [x] Sửa cả ba về hệ nút keycap: Lưu cấu hình btn btn-primary, Bật/Tắt ổ cắm thử btn phụ; khoảng cách cụm nút token V17.1.34, nút tối thiểu 44px. Rà toàn bộ app/Views không còn nút submit thiếu btn ngoài nút chuyên dụng (sheet-action/modal-close/navdb-tab/explorer-*).
- [x] Hồi quy `tests/v17_1_40_smart_charging_buttons_test.php` + payload mô phỏng V17.1.39 → V17.1.40.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.40 (chờ đưa lên GitHub, Cường tự cập nhật trong panel).
- [] Xác minh thực địa: Cường cập nhật V17.1.40, thẻ Quản lý nguồn điện nút đúng keycap Atmosphere trên máy tính và điện thoại, không chồng đè.

## Bản V17.1.41 — phá vòng kẹt phát hành V17.1.39/V17.1.40

- [x] Sự cố: workflow release-auto V17.1.39 và V17.1.40 đều FAILED ở bước Build and test payload. Gốc rễ: payload test dựng source nền từ tag phát hành (v39 test archive tag v17.1.39 của chính bản đang phát hành, v40 test archive v17.1.40), tag chỉ tồn tại sau khi phát hành thành công nên tar lỗi; máy local có sẵn `.build` cũ nên test PASS giả, không lộ lỗi trước khi merge.
- [x] Vá mẫu dùng cho các bản sau: `tests/payload_base.php` dựng nền theo thứ tự tag phát hành → commit trong lịch sử git mà config/app.php ghi đúng bản nền → tag tồn tại gần nhất; vẫn mô phỏng nâng cấp thật bảo toàn storage/Cloudflare. Áp dụng cho payload test V17.1.39, V17.1.40 và V17.1.41 (nền V17.1.40 chưa có tag).
- [x] Sửa test ghim version đang FAIL tại main (V17.1.23/24 database, V17.1.36 php dependencies, V17.1.32 atmosphere thừa chữ V/sidebar) sang kiểm tra động: version config không dưới bản giới thiệu và service-worker khớp config; ghim các test còn lại lên V17.1.41.
- [x] Kiểm chứng clone sạch không có `.build`: build V17.1.41 + payload test PASS từ đầu.
- [ ] Đóng gói, kiểm thử và phát hành GitHub Release V17.1.41 (chờ đưa lên GitHub, Cường tự cập nhật trong panel; bản này gồm V17.1.39 vá 500 + V17.1.40 nút Quản lý nguồn điện).
- [] Xác minh thực địa: Cường cập nhật thẳng V17.1.41, panel hết 500, thẻ Quản lý nguồn điện nút đúng keycap, nhập IP/token ổ cắm thử bật/tắt.
