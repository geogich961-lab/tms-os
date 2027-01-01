# Changelog
## [17.1.41] — 2027-01-01

V17.1.41: phá vòng kẹt phát hành V17.1.39/V17.1.40 — payload test dựng source nền từ tag phát hành của bản ngay trước, bản trước chưa phát hành được thì không có tag, tar lỗi, workflow FAILED; máy local có .build cũ nên PASS giả. Nay helper tests/payload_base.php dự phòng lấy source nền từ commit bump/merge trong lịch sử git hoặc tag gần nhất, vẫn mô phỏng nâng cấp thật bảo toàn storage/Cloudflare. Kèm sửa các test ghim version cũ đang FAIL tại main (V17.1.23/24/32/36) sang kiểm tra động khớp config/service-worker. Gồm toàn bộ V17.1.39 vá lỗi 500 thiếu class và V17.1.40 nút Quản lý nguồn điện đúng giao diện.
- Payload test dựng nền dự phòng lịch sử git, hết kẹt phát hành khi bản trước chưa có tag.
- Test ghim version kiểm tra động, không FAIL oan mỗi lần bump.

## [17.1.38] — 2027-01-01

V17.1.38: Quản lý nguồn điện cho Sony Xperia SO-04J chạy 24/7 qua ổ cắm Xiaomi Mi Smart Plug (Mi Home) bằng giao thức miIO nội bộ UDP 54321, PHP thuần không thư viện ngoài, hỗ trợ cả lệnh set_power và MIoT set_properties. Trang Giám sát thêm thẻ Quản lý nguồn điện: pin hiện tại, trạng thái ổ cắm, ngưỡng bật mặc định 40% / tắt 80% chỉnh được, nút bật/tắt thử, nhật ký lần bật/tắt gần nhất, hướng dẫn lấy IP/token từ Mi Home. Vòng canh cron 5 phút chỉ đổi trạng thái khi cần, sau mỗi lệnh đọc lại trạng thái thật của ổ cắm xác nhận và thử lại tối đa 3 lần (bài học lịch Mi Home không chạy làm sập máy 12/11/2026), báo Telegram khi bật/tắt và khi pin thấp mà không có điện vào (lặp tối đa mỗi 30 phút), lỗi ổ cắm ghi log thử lại vòng sau. Token lưu quyền 600, không hiện lại trong panel, không ghi vào log; mặc định tắt tới khi nhập IP/token và bật.
- Tự bật sạc khi pin ≤40%, tắt khi ≥80%, ngưỡng chỉnh được.
- Điều khiển Mi Smart Plug qua miIO nội bộ, không qua đám mây.
- Kiểm chứng trạng thái thật sau mỗi lệnh; token lưu kín quyền 600, cảnh báo Telegram pin thấp không điện.

## [17.1.37] — 2027-01-01

V17.1.37: SSH từ xa qua Cloudflare Tunnel cho Xperia Android 7 không cài được Tailscale. Trang Mạng thêm thẻ SSH từ xa: trạng thái sshd cổng 8022/tunnel/tên người dùng Termux, tên miền SSH gợi ý ssh.<domain panel>, hướng dẫn tạo Public Hostname kiểu SSH localhost:8022 và ứng dụng Cloudflare Access chỉ cho email chủ máy; công tắc chỉ bật khi tích xác nhận đã tạo Access. Bật thì sshd tự khởi động cùng TMS-OS, tắt thì gỡ tự khởi động và tùy chọn dừng sshd đã xác minh cmdline. Lệnh SSH sẵn copy cho Windows/macOS/Linux dùng cloudflared access ssh làm ProxyCommand. Không lưu mật khẩu SSH.
- SSH từ xa qua Cloudflare Tunnel, điều khiển Termux không cần cắm cáp.
- Bắt buộc xác nhận Cloudflare Access trước khi bật, tránh phơi SSH ra Internet.
- sshd tự bật cùng TMS-OS, lệnh SSH sẵn copy cho Windows/macOS/Linux.

## [17.1.36] — 2027-01-01

V17.1.36: Vá gốc rễ phụ thuộc khi cập nhật PHP sau sự cố 01/01/2027: bản trước chỉ nâng php/php-* mà không nâng thư viện phụ thuộc, PHP mới thiếu libssl.so.4/libicuio.so.79 nên panel chết. Worker nay cài php/php-* không kèm --only-upgrade để apt kéo cả cây phụ thuộc, kiểm tra thiếu thư viện bằng php -v và ldd trước khi restart engine, thiếu thì tự bổ sung phụ thuộc rồi kiểm tra lại, vẫn hỏng mới quay lại bản cũ. Hướng dẫn khôi phục thủ công bổ sung apt-get upgrade khi thiếu thư viện.
- Cập nhật PHP kéo cả cây thư viện phụ thuộc, không còn thiếu libssl/libicu.
- Kiểm tra thiếu thư viện trước khi restart engine, tự bổ sung rồi mới quay lại bản cũ.
- Hướng dẫn khôi phục bổ sung apt-get upgrade khi thiếu thư viện.

## [17.1.35] — 2027-01-01

V17.1.35: Vá an toàn cập nhật PHP sau sự cố 01/01/2027 panel chết hẳn khi cập nhật PHP. Cập nhật chuyển sang worker bash độc lập tách khỏi PHP engine: panel chỉ phóng worker rồi trả lời ngay, worker tự apt, restart engine, kiểm tra php -v và panel bằng bash/curl, bản mới không khỏe tự quay lại phiên bản gói cũ. Guardian hoãn sửa PHP khi worker đang cập nhật và bật lại engine khi tiến trình chết. Trang Quản lý PHP thêm trạng thái vòng cập nhật và hướng dẫn khôi phục thủ công trong Termux.
- Cập nhật PHP bằng worker bash độc lập, tự quay lại bản cũ nếu bản mới không khỏe.
- Guardian không restart PHP giữa chừng cập nhật, bật lại engine khi chết.
- Hướng dẫn khôi phục thủ công khi panel không vào được.

## [17.1.34] — 2027-01-01

V17.1.34: Sửa lỗi các nút chồng đè lên nhau (Cường báo trang Quản lý PHP): bóng keycap Atmosphere tràn xuống dưới mặt nút trong khi cụm nút cũ chỉ cách nhau 7-8px và form hàng dưới không có margin. Toàn panel dùng chung khoảng cách cụm nút dọc 16px/ngang 12px đủ chứa bóng keycap, khối nút xếp chồng cách nhau 16px, hàng danh sách chứa nút chừa đệm dưới; kiểm chứng render desktop và điện thoại không chồng đè, không tràn ngang.
- Sửa nút chồng đè toàn panel: khoảng cách cụm nút chứa đủ bóng keycap.
- Trang Quản lý PHP và các trang nhiều nút hết chồng hàng.

## [17.1.33] — 2027-01-01

V17.1.33: Quản lý PHP trong Dịch vụ: phiên bản đang chạy, kiểm tra kho gói, cập nhật bản vá có sao lưu cấu hình và kiểm tra sức khỏe, công tắc tự động cập nhật bản vá 04:15 hằng ngày, nhảy nhánh PHP luôn cần xác nhận tay. PHP cũ cho website legacy: cài PHP 7.4 đặt riêng từ kho cộng đồng TUR bằng trích xuất gói vào thư mục riêng, chọn phiên bản PHP riêng cho từng website qua cổng FastCGI riêng; PHP 8.0-8.4 không có gói cài song song trên Termux/TUR nên ghi rõ chưa có nguồn. Panel luôn chạy PHP hệ thống.
- Quản lý PHP: kiểm tra và cập nhật bản vá an toàn, tự động cập nhật tùy chọn.
- Cài PHP 7.4 đặt riêng cho website cũ, chọn PHP riêng từng website.
- Nhảy nhánh PHP cần xác nhận tay, không tự động.

## [17.1.32] — 2026-12-31

V17.1.32: Giao diện Atmosphere toàn panel theo bản xem thử Cường duyệt: vật liệu chalk nhạt không viền, thẻ nổi raised, ô chỉ số và ô nhập khắc lõm well, nút keycap nổi 5px bấm lún thật, sidebar keypad 12 mục, Tổng quan có dial kim quét tải hệ thống cùng thẻ CPU/RAM/Dung lượng/Pin/Tải/Uptime dạng well từ số liệu thật, trang chủ công khai và đăng nhập cùng chất liệu, đỏ chuyển sắc giữ làm nhấn chủ đạo. Sửa lỗi thừa chữ V trước phiên bản trên trang chủ. CSS thuần không thư viện/CDN, điện thoại một cột nút tối thiểu 44px.
- Giao diện Atmosphere toàn panel: thẻ nổi, ô khắc lõm, nút keycap bấm lún.
- Tổng quan có dial tải hệ thống và thẻ CPU thật.
- Trang chủ hết thừa chữ V, cùng chất liệu Atmosphere.

## [17.1.31] — 2026-12-28

V17.1.31: Sửa phê duyệt đăng nhập qua Telegram không chuyển trạng thái: đường dẫn hỏi kết quả phê duyệt được mở công khai đúng thiết kế (tự xác thực bằng token trình duyệt một lần) thay vì bị hàng rào đăng nhập chuyển hướng, bỏ kiểm tra CSRF/phiên ở bước hỏi kết quả, trang chờ nhận phê duyệt là vào panel ngay, từ chối/hết hạn dừng đếm ngược và báo rõ, lỗi mạng tạm thời tự thử lại. Tin nhắn xác nhận trên Telegram xuống dòng đúng thay vì hiện ký tự 
.
- Phê duyệt đăng nhập Telegram chuyển trạng thái đúng: duyệt xong vào panel ngay.
- Từ chối/hết hạn báo rõ và dừng đếm ngược, lỗi mạng tự thử lại.
- Tin nhắn xác nhận Telegram xuống dòng đúng.

## [17.1.30] — 2026-12-28

V17.1.30: Bo góc favicon và logo TMS OS đồng nhất 22.5%: tạo lại favicon, icon PWA, apple-touch-icon và logo trang chủ/panel/đăng nhập với góc trong suốt thật, icon maskable giữ full-bleed cho hệ điều hành tự cắt, logo tùy chỉnh tải lên cũng được bo góc; đường dẫn icon kèm phiên bản để hết kẹt cache icon vuông cũ. Thêm phê duyệt đăng nhập panel qua Telegram: thiết bị tin cậy đăng nhập bình thường bằng mật khẩu, thiết bị lạ nhập đúng mật khẩu vẫn phải được phê duyệt bằng nút trong Telegram trong 5 phút, từ chối/hết hạn/Telegram lỗi đều chặn; trang Cài đặt bật/tắt và thu hồi thiết bị tin cậy, thiết bị hiện tại được tin cậy ngay khi bật.
- Favicon và logo bo góc 22.5% đồng nhất, hết icon vuông góc nhọn.
- Phê duyệt đăng nhập thiết bị lạ qua Telegram, thiết bị tin cậy vào thẳng bằng mật khẩu.
- Cài đặt: bật/tắt phê duyệt Telegram, danh sách và thu hồi thiết bị tin cậy.

## [17.1.29] — 2026-12-28

V17.1.29: Sửa lỗi 502 trang Thùng rác. Gốc lỗi: vòng lặp menu phụ trong header dùng biến items/it ghi đè dữ liệu thùng rác của view, khiến mỗi mục phát PHP Warning Undefined array key, header FastCGI quá lớn và nginx trả 502; nay biến header có tiền tố tms riêng. Đồng thời thùng rác tương thích ngược định dạng cũ trên máy (id 8 hex, dữ liệu tên payload, deleted_at dạng chuỗi, root home): liệt kê, đếm, khôi phục về đúng tên gốc, xóa/dọn cả hai định dạng; meta thiếu khóa được điền mặc định, meta hỏng bỏ qua không phát warning. Trang Sao lưu và Tác vụ định kỳ cũng chuẩn hóa dữ liệu JSON thiếu khóa tương tự.
- Sửa 502 trang Thùng rác: header không còn ghi đè dữ liệu view.
- Thùng rác đọc được định dạng cũ id 8 hex/payload/deleted_at chuỗi, khôi phục đúng tên gốc.
- Meta thiếu khóa điền mặc định, meta hỏng bỏ qua, không PHP Warning hàng loạt.

## [17.1.28] — 2026-12-28

V17.1.28: Điều chỉnh báo cáo Telegram mỗi giờ theo yêu cầu: bỏ hẳn phần IP (không còn danh sách IP hoạt động, số IP duy nhất và số IP theo đích), giữ tổng yêu cầu, phản hồi 4xx/5xx và truy cập theo Panel/website, đồng thời thêm mục Máy chủ gồm RAM % kèm đã dùng/tổng MB, Dung lượng % kèm đã dùng/tổng GB, Tải hệ thống load average 1 phút, Uptime và Pin % kèm Đang sạc/Không sạc/Đã đầy, nguồn sạc, nhiệt độ nếu máy báo thật. Số liệu lấy đúng nguồn hàng thẻ Tổng quan (SystemService metrics + batteryStatus cache 30 giây) để khớp panel; không đọc được pin ghi Không xác định, không bịa 0%. Lịch gửi mỗi giờ và cấu hình bot/chat giữ nguyên.
- Telegram mỗi giờ: bỏ hẳn phần IP, giữ tổng yêu cầu/4xx/5xx/theo đích.
- Thêm mục Máy chủ: RAM, Dung lượng, Tải hệ thống, Uptime, Pin kèm trạng thái sạc/nhiệt độ.
- Số liệu khớp thẻ Tổng quan; pin không đọc được ghi Không xác định.

## [17.1.27] — 2026-12-28

V17.1.27: Tổng quan thêm thẻ Pin chung hàng với RAM/Dung lượng/Tải hệ thống/Uptime (5 thẻ một hàng trên máy tính, điện thoại xếp gọn không tràn): hiện % pin còn lại, thanh mức pin và dòng phụ Đang sạc/Không sạc/Đã đầy kèm nguồn sạc, nhiệt độ nếu máy báo thật, tự làm mới mỗi 30 giây với cache ở máy chủ để không làm chậm panel. Dữ liệu pin đọc qua Termux:API, dự phòng /sys/class/power_supply; không đọc được thì hiện Không xác định, không báo 0% giả. Đồng thời sửa mục Website báo Ngoại tuyến oan với website dạng ứng dụng chạy cổng riêng: thiếu thư mục gốc hoặc file tĩnh kiểm tra không đạt sẽ để kiểm tra ứng dụng nền phân xử, chỉ khi cổng thật sự không kết nối được mới báo Ngoại tuyến.
- Tổng quan: thẻ Pin % còn lại + Đang sạc/Không sạc/Đã đầy, nguồn sạc và nhiệt độ nếu có, làm mới 30 giây.
- Không đọc được pin hiện Không xác định, không bịa 0%; desktop 5 thẻ một hàng, điện thoại gọn không tràn.
- Website dạng ứng dụng không còn báo Ngoại tuyến oan khi thiếu thư mục gốc/file tĩnh kiểm tra.

## [17.1.26] — 2026-12-27

V17.1.26: Sửa lỗi xem trước tệp trong Tệp tin. File văn bản/code (js, php, html, css, json, md, txt, log...) xem trước dạng văn bản cuộn trong khung kèm nút Sửa/Tải xuống, không còn bị render như ảnh vỡ. Ảnh, video, âm thanh, PDF xem đúng loại; loại không hỗ trợ hiện thông báo rõ kèm nút Tải xuống. Nội dung văn bản escape chống XSS, giới hạn 256 KB đầu kèm ghi chú cắt ngắn, tương thích điện thoại.
- Xem trước văn bản/code dạng cuộn, không còn ảnh vỡ với file js.
- Ảnh/video/âm thanh/PDF xem đúng loại, loại lạ có thông báo + Tải xuống.
- Escape XSS, cắt ngắn 256 KB kèm ghi chú, hộp thoại vừa điện thoại.

## [17.1.25] — 2026-12-27

V17.1.25: Nâng cấp trang Tệp tin kiểu aaPanel. Danh sách dạng bảng cột Tên/Dung lượng/Quyền/Ngày sửa bấm sắp xếp được, chuyển xem Danh sách/Lưới nhớ lựa chọn, dung lượng thư mục tính theo yêu cầu có giới hạn và cache ngắn, panel Thuộc tính kèm sao chép đường dẫn, chọn tất cả kèm tổng dung lượng đã chọn, tải xuống hàng loạt thành ZIP tạm, menu thao tác đủ Mở/Sửa/Xem trước/Tải xuống/Giải nén/Tạo ZIP/Sao chép/Di chuyển/Đổi tên/Phân quyền/Thuộc tính/Xóa theo loại file, tổng số mục và dung lượng thư mục hiện tại. Giữ nguyên phạm vi an toàn Websites/Backups/Logs, chống path traversal, tương thích điện thoại.
- Bảng cột sắp xếp được và xem Danh sách/Lưới nhớ lựa chọn.
- Dung lượng thư mục theo yêu cầu, panel Thuộc tính, chọn tất cả kèm tổng dung lượng.
- Tải xuống hàng loạt ZIP tạm, menu thao tác đủ theo loại file.

## [17.1.24] — 2026-12-27

V17.1.24: Sửa bố cục trang Cơ sở dữ liệu. Trình duyệt bảng không còn hiện mặc định dưới danh sách (trước đây cột bảng kéo dài xuống còn vùng dữ liệu trống); chỉ khi bấm Duyệt dữ liệu ở một cơ sở dữ liệu mới mở khung duyệt toàn chiều rộng của đúng cơ sở dữ liệu đó, cột trái chỉ liệt kê bảng của nó kèm tìm bảng, vùng dữ liệu bên phải hiện hướng dẫn khi chưa chọn bảng và có nút Đóng quay về danh sách. Giữ nguyên duyệt/sửa dòng, tạo, sao lưu, xuất, nhập, xóa và Trình soạn SQL. Tương thích điện thoại một cột, nút bấm lớn, dữ liệu cuộn ngang trong khung.
- Trình duyệt bảng ẩn mặc định, chỉ mở khi bấm Duyệt dữ liệu, có nút Đóng quay về danh sách.
- Cột bảng chỉ của cơ sở dữ liệu đang duyệt kèm tìm bảng; vùng dữ liệu cân đối, không còn khoảng trống lớn.
- Điện thoại một cột, nút tối thiểu 44px, bảng dữ liệu cuộn ngang trong khung.

## [17.1.23] — 2026-12-27

V17.1.23: Làm lại trang Cơ sở dữ liệu kiểu aaPanel. Sửa quét SQLite: tìm mọi file cơ sở dữ liệu thật trong toàn bộ thư mục website (trước đây chỉ quét thư mục public nên trang trống dù máy có dữ liệu), xác minh header SQLite. Danh sách hàng gọn hiện tên, website sở hữu, dung lượng, số bảng, lần sửa gần nhất, kèm tìm kiếm và thao tác Duyệt dữ liệu/Sao lưu/Xuất file/Nhập file/Xóa cho từng mục; xóa và nhập đều sao lưu trước, chỉ thao tác trên file thuộc danh sách quét. Tạo cơ sở dữ liệu mới gắn website chọn sẵn. Khu MariaDB riêng báo rõ trạng thái tắt theo chế độ SQLite. Tương thích điện thoại, nhãn tiếng Việt.
- Quét đúng mọi file SQLite thật trong thư mục website, xác minh header, hiện dung lượng/số bảng/lần sửa gần nhất.
- Thao tác từng cơ sở dữ liệu: duyệt dữ liệu, sao lưu, xuất file, nhập file, xóa kèm xác nhận; sao lưu trước khi nhập/xóa.
- Tạo cơ sở dữ liệu gắn website, khu MariaDB riêng, tìm kiếm lọc, tương thích điện thoại.

## [17.1.22] — 2026-12-27

V17.1.22: Làm lại trang Website gọn kiểu aaPanel. Mỗi website còn một hàng thấp hiện tên, trạng thái, cổng, sức khỏe HTTP và địa chỉ chính; toàn bộ cài đặt (địa chỉ truy cập, thư mục gốc, tên miền, nạp lại/dừng/bật, bản chụp lưu, đổi cổng, xóa) nằm trong mục Chi tiết và cài đặt mở rộng từng website, không mất chức năng nào. Thêm ô tìm kiếm lọc theo tên/cổng, giao diện điện thoại xếp dọc không tràn ngang, nút bấm đủ lớn. Nhãn hiển thị thống nhất tiếng Việt. Chỉ thay đổi lớp giao diện, không đổi cơ chế chạy dịch vụ.
- Trang Website dạng hàng gọn kiểu aaPanel, chi tiết và cài đặt mở rộng từng website, giữ nguyên mọi chức năng và form cũ.
- Tìm kiếm lọc website theo tên/cổng ngay trên trang.
- Tương thích điện thoại: xếp dọc, không tràn ngang, nút bấm tối thiểu 44px.

## [17.1.21] — 2026-12-27

V17.1.21: Giao diện kiểu aaPanel, giữ màu đỏ chuyển sắc đặc trưng của TMS-OS. Menu gộp từ 19 xuống 12 mục tiếng Việt, trang con vào qua tab phụ, mọi đường dẫn cũ giữ nguyên. Sửa trang Guardian báo sai trạng thái: nay đối chiếu thêm nhịp tim daemon, hiện đúng PID và thời điểm kiểm tra, dữ liệu cũ có cảnh báo rõ thay vì báo đã dừng. Nút nguy hiểm tách riêng viền đỏ đậm kèm xác nhận hậu quả, tiêu đề trang thống nhất tiếng Việt, chữ phụ tương phản rõ hơn. Chỉ thay đổi lớp giao diện và cách đọc trạng thái, không đổi cơ chế chạy dịch vụ.
- Menu 12 mục kiểu aaPanel, toàn bộ tiếng Việt, tab phụ cho trang con, giữ nguyên mọi route cũ.
- Guardian báo đúng trạng thái theo nhịp tim daemon, hiện PID và thời điểm kiểm tra, cảnh báo khi dữ liệu cũ.
- Nút nguy hiểm viền đỏ đậm tách khỏi nút chính, xác nhận kèm hậu quả; tiêu đề trang thống nhất, chữ phụ dễ đọc hơn.

## [17.1.20] — 2026-12-26

V17.1.20: Hoàn thiện kênh cập nhật dự phòng CDN. Đo thực tế cho thấy dịch vụ phân giải của jsDelivr trả về số phiên bản mới nhất chứ không phải mã commit, nên panel nay đọc thông tin bản phát hành theo thẻ phiên bản và gốc nhánh gương update-mirror, rồi tải gói từ thư mục phiên bản trên gương. Nhờ vậy bấm Kiểm tra cập nhật trong panel vẫn hoạt động kể cả khi mạng chặn toàn bộ GitHub, checksum SHA-256 vẫn bắt buộc khớp.
- Kiểm tra và tải cập nhật qua kênh gương CDN hoạt động end-to-end khi mạng chặn GitHub.
- Đọc thông tin bản mới theo thẻ phiên bản và nhánh gương update-mirror, gói tải từ thư mục phiên bản trên gương.

## [17.1.19] — 2026-12-26

V17.1.19: Hai sửa quan trọng sau sự cố 26/12/2026. (1) Không bao giờ tắt nhầm tiến trình: khi dừng PHP Engine, hệ thống chỉ tắt tiến trình đã xác minh đúng PHP qua cmdline, không còn giết mù theo PID ghi trong file cũ vốn có thể đã bị cấp lại cho ứng dụng khác. (2) Cập nhật trực tiếp luôn dùng được kể cả khi mạng chặn GitHub: Update Center tự chuyển sang kênh CDN dự phòng (jsDelivr/statically) để kiểm tra và tải gói, vẫn bắt buộc khớp checksum SHA-256 như kênh chính; quy trình phát hành tự đẩy gói lên kênh gương mỗi bản.
- Dừng/khởi động lại PHP Engine chỉ tắt tiến trình đã xác minh đúng PHP qua cmdline, không giết mù theo PID cũ trong pidfile.
- Kênh cập nhật dự phòng qua CDN jsDelivr/statically khi mạng chặn GitHub: kiểm tra bản mới và tải gói trực tiếp trong panel, checksum SHA-256 vẫn bắt buộc.
- Quy trình phát hành tự đẩy gói cập nhật lên nhánh gương update-mirror cho CDN phân phối.

## [17.1.18] — 2026-12-26

V17.1.18: Sửa nhận diện PID nguy hiểm phát hiện khi nghiệm thu V17.1.17 trên Xperia. Cách tra PID PHP Engine theo cổng bằng fuser trên Android trả về danh sách PID không liên quan, khiến panel báo PID PHP Engine là PID của ứng dụng khác và nút restart/stop không an toàn; nay chỉ nhận diện tiến trình PHP thật qua cmdline và bỏ mọi lệnh tắt tiến trình theo cổng. Guardian tự lành khi file PID bị cũ: hệ thống quét tìm daemon thật và ghi lại đúng PID thay vì báo dừng sai khiến watchdog thử khởi động lại mỗi phút; trang Guardian hiển thị PID cập nhật theo thời gian thực. Sau cập nhật có thể khởi động lại PHP Engine an toàn để kích hoạt opcache của V17.1.17.
- Nhận diện PID PHP Engine qua cmdline tiến trình PHP thật, bỏ tra cứu theo cổng bằng fuser vốn chọn nhầm PID ứng dụng khác trên Android.
- Bỏ mọi lệnh tắt tiến trình theo cổng trong script khởi động/khôi phục/PHP engine để không bao giờ tắt nhầm tiến trình lạ.
- Guardian tự lành file PID cũ bằng cách quét daemon thật; watchdog và panel không còn báo dừng sai; PID hiển thị cập nhật theo thời gian thực.

## [17.1.17] — 2026-12-26

V17.1.17: Panel chuyển trang nhanh hơn rõ rệt. Đo thực tế trên Xperia XZ Premium: riêng việc lấy trạng thái dịch vụ cho Dashboard tốn 2,48 giây vì panel gọi script kiểm tra tuần tự 12-15 lần mỗi trang, vòng chờ tiến trình poll mỗi 100ms, PHP chạy không opcache nên parse lại khoảng 50 file mỗi request và chỉ có 2 worker PHP. Nay trạng thái dịch vụ lấy trong một lần gọi kèm cache 5 giây, vòng chờ rút xuống 10ms, PHP engine bật opcache, tăng lên 4 worker, API tải ngầm nhả khóa phiên sớm. Kèm theo: cập nhật xong tự khởi động lại Guardian ngay để chạy bản mới, panel hiển thị PID Guardian thật. Lưu ý: opcache và số worker áp dụng từ lần khởi động lại PHP Engine kế tiếp.
- Trạng thái dịch vụ lấy trong một lần gọi snapshot kèm cache 5 giây thay vì 12-15 lần gọi script tuần tự mỗi trang.
- Vòng chờ tiến trình rút từ 100ms xuống 10ms; PHP engine bật opcache và tăng php-fpm từ 2 lên 4 worker; API tải ngầm nhả khóa phiên sớm để không chặn thao tác chuyển trang.
- Cập nhật xong tự khởi động lại Guardian ngay để chạy bản mới; panel xác minh và hiển thị đúng PID daemon Guardian.

## [17.1.16] — 2026-12-26

V17.1.16: Guardian tự khởi động được kể cả khi mất quyền thực thi. Sự cố 26/12/2026: gói cập nhật giải nén trên thiết bị làm mất quyền thực thi của tms-guardian.sh, Guardian tự gọi trực tiếp chính nó nên chết ngay với Permission denied và watchdog thử khởi động lại mỗi phút đều thất bại, máy mất lớp tự sửa dịch vụ mà không ai hay biết. Nay Guardian tự gọi qua bash ở cả start và restart, không còn phụ thuộc quyền thực thi của file.
- Guardian tự khởi động daemon qua bash thay vì thực thi trực tiếp script, hết lỗi Permission denied khi gói cập nhật làm mất quyền thực thi.
- Lệnh restart của Guardian cũng tự gọi qua bash, watchdog khởi động lại Guardian thành công ngay cả khi file script không có quyền thực thi.

## [17.1.15] — 2026-12-15

V17.1.15: Cảnh báo vận hành tự quản lý quá tải RAM. Sự cố 15/12/2026: RAM điện thoại chạm 90% và Telegram nhận 3 tin cảnh báo giống hệt nhau cùng phút. Nguyên nhân phụ: hơn chục tiến trình Termux API đo pin bị treo tích tụ từ nhiều ngày, mỗi tiến trình giữ khoảng 17 MB RAM. Nay mỗi vòng kiểm tra 15 phút, TMS OS tự dọn các tiến trình Termux API treo quá 120 giây trước khi đo (có nhật ký số tiến trình và RAM trước/sau, tắt được trong trang Thông báo), giữ khóa chống nhiều lượt kiểm tra chạy chồng gửi trùng tin, và mỗi đợt vượt ngưỡng chỉ báo đúng một lần, hồi phục báo đúng một lần (pin nguy kịch vẫn nhắc lại theo khoảng riêng). Ngưỡng RAM mặc định 85%, chỉnh được trong trang Thông báo.
- Tự dọn tiến trình Termux API bị treo quá 120 giây mỗi 15 phút, giải phóng RAM tích tụ; nhật ký tại ~/logs/services/alerts-cleanup.log ghi số tiến trình và RAM khả dụng trước/sau.
- Khóa chống chạy chồng cho vòng kiểm tra cảnh báo: hết cảnh gửi trùng nhiều tin Telegram giống hệt nhau cùng phút.
- Cảnh báo theo cạnh: mỗi đợt vượt ngưỡng (RAM, bộ nhớ, nhiệt độ, Tunnel, pin) chỉ báo một lần, hồi phục báo một lần; pin nguy kịch vẫn nhắc lại theo cooldown khẩn.
- Trang Thông báo thêm công tắc bật/tắt tự dọn tiến trình treo; cron 15 phút vẫn chạy khi chỉ bật tự dọn mà tắt cảnh báo.

## [17.1.14] — 2026-11-14

V17.1.14: Cảnh báo vận hành qua Telegram nay theo dõi thêm PIN CẠN KHI KHÔNG CÓ ĐIỆN VÀO — đúng nguyên nhân làm server tắt nguồn hai đêm 12/11 và 14/11 mà không ai hay biết. Trước đây mục Cảnh báo vận hành (trang Thông báo) chỉ lo pin sạc đầy 100% quá lâu, bộ nhớ, RAM, nhiệt độ và Tunnel rớt. Nay khi pin xuống dưới ngưỡng báo sớm (mặc định 30%) mà máy không có điện vào, Telegram sẽ cảnh báo ngay để kịp bật ổ cắm từ xa hoặc nhờ người cắm sạc; xuống dưới ngưỡng nguy kịch (mặc định 20%) sẽ có cảnh báo khẩn và nhắc lại dày hơn (mặc định mỗi 15 phút). Mọi bất thường (kể cả các loại có từ trước) khi trở lại bình thường đều có thêm một tin Telegram báo đã hồi phục. Các ngưỡng đều chỉnh được trong trang Thông báo, mục Cảnh báo vận hành. Lưu ý: muốn cảnh báo chạy thì mục này phải đang BẬT (kiểm tra mỗi 15 phút) và máy đã cài termux-api để đo pin.
- Cảnh báo vận hành: thêm cảnh báo pin thấp khi không có điện vào — báo sớm ở 30%, báo khẩn ở 20% kèm nhắc lại mỗi 15 phút (các ngưỡng chỉnh được ở trang Thông báo).
- Cảnh báo vận hành: bất thường nào trở lại bình thường (pin có điện vào lại, RAM hạ, Tunnel sống lại...) đều có tin Telegram báo đã hồi phục.
- Giữ nguyên các cảnh báo cũ: bộ nhớ sắp đầy, RAM quá tải, pin đầy quá lâu, quá nóng, Tunnel rớt — cùng cơ chế cooldown chống spam.

## [17.1.13] — 2026-11-11

V17.1.13: Đổi cơ chế tải backup — hết lỗi 520/502 khi tải file backup lớn. Trước đây nút Tải xuống cho PHP đọc file rồi bơm qua trình duyệt bằng readfile(); với file gần 1 GB, toàn bộ dữ liệu phải chảy qua đúng một tiến trình php-cgi, chạy vài phút là bị ngắt giữa chừng (bản 815 MB báo 502, bản 998 MB của volam báo 520). Nay khi bấm Tải xuống, panel tạo một liên kết tĩnh dùng một lần (thư mục mã ngẫu nhiên khó đoán, tự dọn sau 2 giờ) trỏ tới file backup rồi chuyển trình duyệt sang đó; nginx phục vụ file trực tiếp ở tốc độ tối đa và hỗ trợ tải tiếp (Range) khi mạng chập chờn. Nếu không tạo được liên kết, hệ thống tự quay về cách tải cũ nên các file nhỏ không bị ảnh hưởng.
- Backup: tải bản backup lớn (~1 GB) không còn lỗi 520/502 — nginx phục vụ trực tiếp qua liên kết tĩnh dùng một lần.
- Backup: hỗ trợ tải tiếp (Range) — mạng đứt giữa chừng thì trình duyệt nối tiếp được thay vì hỏng cả lượt tải.
- Backup: liên kết tải tự dọn sau 2 giờ; không tạo được liên kết thì tự quay về cách tải cũ.

## [17.1.12] — 2026-11-11

V17.1.12: Tạo backup thủ công nay chạy ở chế độ nền và báo cáo qua Telegram khi xong. Sau khi V17.1.11 sửa xong phần chọn website, việc bấm Tạo backup cho website nặng như volam vẫn lỗi 524 vì quá trình nén chạy đồng bộ ngay trong yêu cầu web, quá ~100 giây thì bị Cloudflare cắt. Nay nút Tạo backup ngay chỉ đăng ký yêu cầu rồi trả về ngay; worker tách rời scripts/tms-manual-backup.php (cùng mẫu với backup tự động chạy nền của V17.1.4) thực hiện việc nén không giới hạn thời gian. Trạng thái đang tạo và kết quả lần tạo gần nhất hiện ngay trên trang Sao lưu, và khi hoàn tất — thành công hay thất bại — hệ thống gửi báo cáo Telegram (thành công kèm phạm vi/website và dung lượng, thất bại kèm lý do).
- Backup: tạo backup thủ công chạy nền — bấm tạo là trả về ngay, hết lỗi 524 khi sao lưu website nặng như volam.
- Backup: báo cáo qua Telegram khi tạo backup thủ công hoàn tất (kèm phạm vi/website + dung lượng) hoặc thất bại (kèm lý do).
- Backup: trang Sao lưu hiện trạng thái đang tạo ở chế độ nền và kết quả lần tạo thủ công gần nhất.

## [17.1.11] — 2026-11-11

V17.1.11: Vá hộp thoại Tạo backup không chọn được website. Ô chọn website trong hộp thoại vốn bị ẩn và không có mã nào hiện nó lên khi chọn phạm vi 'Một website', nên bản sao lưu luôn lặng lẽ lấy website đầu tiên trong danh sách (site mặc định, chỉ vài KB) thay vì website người dùng muốn. Nay ô chọn website hiện đúng khi chọn phạm vi 'Một website', có lựa chọn trống '-- Chọn website --' để tránh gửi nhầm giá trị mặc định, và server từ chối tạo snapshot khi chưa chọn hoặc chọn website không tồn tại, kèm thông báo lỗi rõ ràng.
- Backup: ô chọn website trong hộp thoại Tạo backup nay hiện đúng khi chọn phạm vi 'Một website' — trước đây ô này bị ẩn vĩnh viễn nên không cách nào chọn được website cần sao lưu.
- Backup: select website có lựa chọn trống '-- Chọn website --' và bắt buộc chọn; server báo lỗi rõ ràng khi chưa chọn thay vì lặng lẽ sao lưu website đầu tiên trong danh sách.

## [17.1.10] — 2026-11-11

V17.1.10: Vá banner 'Có phiên bản giao diện mới' hiện lặp vô hạn ở panel. Nguyên nhân: template Nginx gắn cache 1 năm immutable cho mọi file .js, kể cả service-worker.js — chính là file quyết định việc phát hiện bản giao diện mới — nên sau đợt phát hành dồn dập, trình duyệt và Cloudflare ghim các bản service worker khác nhau khiến banner bật lại mãi dù đã bấm Cập nhật. Nay service-worker.js có location riêng với Cache-Control no-cache (áp dụng cho cả cài mới qua install.sh và máy đã cài qua công cụ repair tms-nginx-compat), đồng thời banner chỉ hiện khi bản service worker thật sự mới hơn bản đang chạy và có thêm nút Bỏ qua ghi nhớ theo từng phiên bản.
- Panel: service-worker.js không còn bị cache 1 năm immutable — location riêng no-cache trong template Nginx + hàm repair tms_repair_nginx_service_worker_cache cho máy đã cài (chạy qua scripts/tms-nginx-compat.php, có hiệu lực khi Nginx nạp lại cấu hình).
- Banner PWA: chỉ hiện khi phiên bản service worker mới thật sự lớn hơn phiên bản đang chạy (so qua VERSION đọc tươi), hết hiện lặp do cache cũ lật qua lật lại.
- Banner PWA: thêm nút Bỏ qua — ẩn banner và ghi nhớ theo đúng phiên bản đó, các bản mới hơn sau vẫn báo như thường.

## [17.1.9] — 2026-11-08

V17.1.9: Thêm đường tải dự phòng cho Update Center. Khi đường tải gói qua github.com lỗi (sự cố 504 diện rộng 08/11/2026 khiến không cập nhật được dù api.github.com vẫn thông), UpdateService tự chuyển sang tải qua API asset của GitHub (kèm header Accept: application/octet-stream bắt buộc) cho cả file ZIP và RELEASE.json kiểm checksum. Cả hai đường cùng lỗi mới báo thất bại như trước.
- Update Center: tự chuyển đường tải dự phòng qua GitHub API khi đường tải chính github.com lỗi (504/timeout) — áp dụng cho cả nút Cập nhật ngay, quay về bản cũ và cập nhật qua Telegram.
- Tải checksum RELEASE.json cũng có đường dự phòng tương ứng; vẫn bắt buộc khớp SHA-256 mới cho cài.

## [17.1.8] — 2026-11-08

V17.1.8: Sửa lỗi nút Áp dụng trong mục Gói đã lưu trữ của Update Center. Form xóa hàng loạt từng bọc cả bảng danh sách trong khi mỗi gói có form Áp dụng riêng — HTML cấm form lồng nhau nên trình duyệt bỏ qua form con, biến nút Áp dụng thành nút xóa: bấm Áp dụng là gói bị xóa (user gặp 08/11/2026 khi cập nhật thủ công). Nay checkbox liên kết form xóa qua thuộc tính form=, các form Áp dụng/Xóa từng gói đứng độc lập đúng nghĩa.
- Update Center: nút Áp dụng ở mục Gói đã lưu trữ hoạt động đúng — hết lỗi form lồng nhau khiến bấm Áp dụng lại xóa gói.
- Cập nhật thủ công bằng file ZIP tải lên nay dùng được trọn vẹn: Kiểm tra và lưu -> Áp dụng, không phụ thuộc đường tải GitHub.

## [17.1.7] — 2026-11-08

V17.1.7: Sửa triệt để lỗi panel + website PHP sập sau vài phút trên máy không có php-fpm. Nguyên nhân: engine dự phòng php-cgi chạy trần — mặc định tự thoát sau 500 request và chỉ có 1 tiến trình nối tiếp; watchdog/Guardian sửa liên tục đến cạn hạn mức chung 6 lần/giờ rồi buông. Nay php-cgi chạy dạng pool tự quản (tự hồi sinh, không tự thoát), và hạn mức tự sửa tính theo từng dịch vụ.
- PHP engine: php-cgi chạy pool 4 children tự hồi sinh (PHP_FCGI_CHILDREN) và tắt giới hạn tự thoát sau 500 request (PHP_FCGI_MAX_REQUESTS=0) — panel và website PHP không còn sập sau vài phút.
- PHP engine: máy không có binary php-fpm thì đi thẳng PHP-CGI, bỏ vòng thử khởi động vô ích và WARN lặp trong log.
- Tự phục hồi: hạn mức tự sửa 6 lần/giờ tính theo TỪNG dịch vụ ở cả watchdog và Guardian — một dịch vụ lỗi lặp không còn nuốt hết hạn mức của PHP engine.

## [17.1.6] — 2026-11-08

V17.1.6: Sửa tương thích PHP HTTP cho Website Control Center. Khi thiết bị phải chạy PHP built-in HTTP server, website tạo bởi TMS nay proxy đúng giao thức HTTP và truyền document root riêng; không còn gửi FastCGI nhầm gây 502 cho api/index.php. Nạp lại website cũ để TMS tự chuyển vhost an toàn.
- Website: tự chọn handler theo php-engine-policy (FastCGI hoặc php-http), bảo toàn hai chế độ cài đặt.
- PHP HTTP router: thực thi đúng PHP và trả file tĩnh từ document root của từng website thay vì chỉ root panel.
- Website cũ: nút Nạp lại tự chuyển vhost FastCGI cũ sang php-http khi thiết bị đang dùng engine này, có rollback nếu Nginx không hợp lệ.

## [17.1.5] — 2026-11-08

V17.1.5: Chặn hiệu ứng 'tuyết lăn' dung lượng của bản sao lưu. Trước đây mỗi bản sao lưu toàn hệ thống lại đóng gói cả kho chứa các bản sao lưu trước vào trong, nên dung lượng phình không ngừng (thực tế trên máy: 246MB → 744MB → 2,18GB) và thời gian đẩy lên cloud dài theo từng vòng. Nay gói sao lưu loại trừ thư mục chứa kho backup — mỗi bản chỉ gồm dữ liệu hệ thống thật, dung lượng và thời gian đẩy ổn định trở lại. Khôi phục hệ thống không bị ảnh hưởng (metadata vẫn được giữ trong gói).
- Backup: loại trừ kho chứa bản sao lưu cũ khỏi gói sao lưu mới — hết phình dung lượng qua từng vòng, tạo và đẩy offsite nhanh ổn định như lần đầu.
- Giữ nguyên V17.1.4 (nút Chạy backup ngay chạy ở chế độ nền + khóa chống hai vòng chạy trùng) và V17.1.3 (vòng tự động đẩy offsite đúng bản sao lưu vừa tạo).

## [17.1.4] — 2026-11-08

V17.1.4: Nút 'Chạy backup tự động ngay' chuyển sang chạy ở chế độ nền. Trước đây vòng backup chạy ngay trong trang web: nén và đẩy bản sao lưu lớn lên cloud mất nhiều phút nên bị quá thời gian chờ (lỗi 524) và bị giết giữa chừng — bản sao lưu không lên được cloud, panel còn treo theo. Nay bấm nút là vòng backup chạy nền bằng tiến trình riêng (giống hệt vòng backup theo lịch), bấm xong rời trang thoải mái; kết quả hiện ở trang Backup và qua Telegram khi chạy xong. Thêm khóa chống hai vòng backup chạy chồng nhau; trang Backup hiển thị trạng thái đang chạy nền.
- Backup tự động & Offsite: nút Chạy ngay nay chạy nền — hết lỗi quá thời gian chờ và bị giết giữa chừng khi đẩy bản sao lưu lớn lên cloud qua giao diện web.
- Chống chạy trùng: vòng backup theo lịch, nút bấm tay và tiến trình nền dùng chung một khóa — không bao giờ nén/đẩy hai vòng cùng lúc; trang Backup hiện rõ trạng thái đang chạy nền và tạm vô hiệu nút chạy.
- Giữ nguyên bản vá V17.1.3 (tạo backup trả đúng mã ID để vòng tự động đẩy offsite) và mọi tính năng của V17.1.2.

## [17.1.3] — 2026-11-08

V17.1.3: Sửa lỗi đẩy backup offsite lên cloud luôn báo 'Không tìm thấy tệp archive để đẩy' dù bản sao lưu đã tạo thành công — nguyên nhân là hàm tạo backup trả câu thông báo thay vì mã ID của bản sao lưu cho vòng backup tự động. Nay tạo backup trả đúng ID; thông báo khi tạo backup thủ công giữ nguyên như trước.
- Backup tự động & Offsite: sửa lỗi vòng backup không tìm thấy tệp archive khi đẩy lên cloud (rclone) — bản sao lưu tạo xong nay được đẩy offsite đúng như cấu hình.
- Giữ nguyên mọi hành vi còn lại của V17.1.2: Terminal lệnh thủ công, gói rclone, nút Kiểm tra kết nối rclone, nhãn Thùng rác, hàng Pin đã gộp.

## [17.1.2] — 2026-11-08

V17.1.2: Terminal hỗ trợ lệnh thủ công cho quản trị viên (timeout 60 giây, ghi nhật ký kiểm toán); thêm gói rclone vào Runtime Packages; Backup offsite không còn chặn lưu cấu hình khi chưa cài rclone, có thêm nút Kiểm tra kết nối rclone và hướng dẫn điền remote; nút Thùng rác trong File Manager có thêm chữ; gộp hàng Pin bị trùng trong Resource Monitor.
- Terminal: thêm mục Lệnh thủ công — chạy lệnh bash trong thư mục home, timeout 60 giây, output tối đa 100KB, ghi nhật ký kiểm toán; lệnh chẩn đoán preset giữ nguyên.
- Runtime Packages: thêm gói rclone (cài một chạm) phục vụ Backup offsite lên Google Drive.
- Backup tự động & Offsite: chưa cài rclone/chưa nhập remote không còn chặn lưu cấu hình — backup nội bộ vẫn chạy, offsite báo trạng thái chưa sẵn sàng; thêm chú thích cách điền rclone remote và nút Kiểm tra kết nối rclone.
- File Manager: nút vào Thùng rác có thêm chữ 'Thùng rác' bên cạnh icon cho dễ nhận biết.
- Resource Monitor: gộp hai hàng 'Pin' bị trùng (chữ trạng thái và thanh %) thành một hàng duy nhất.

## [17.1.1] — 2026-11-08

V17.1.1: bản vá nội dung — cập nhật câu chữ trang giới thiệu (landing); giữ nguyên toàn bộ V17.1.0: watchdog/Guardian tự phục hồi khi web treo, bot Telegram polling kèm lệnh /restart từ xa, hai công tắc Telegram /status và /restart độc lập.
- Cập nhật nội dung trang giới thiệu (landing): câu mô tả và đoạn giới thiệu mới.
- Giữ nguyên V17.1.0: watchdog có HTTP health check thật + nhịp tim Guardian, tự leo thang restart PHP/Nginx khi panel treo.
- Bot Telegram polling độc lập panel, lệnh /restart từ xa, hai công tắc /status và /restart bật/tắt độc lập trong trang Cron Jobs.

## [17.1.0] — 2026-11-07

V17.1.0: phát hành chính thức dòng 17.1 — watchdog/Guardian tự phục hồi khi web treo (kiểm tra HTTP thật, leo thang restart PHP/Nginx, hết lỗi chết lặng do kế thừa flock), bot Telegram chuyển sang polling độc lập panel kèm lệnh /restart từ xa, và tách hai công tắc Telegram /status và /restart bật/tắt độc lập.
- Watchdog có HTTP health check thật + nhịp tim Guardian, tự leo thang restart PHP/Nginx khi panel treo, FPM tự tái chế worker kẹt.
- Bot Telegram nhận lệnh qua polling (PHP CLI + cron) nên vẫn hoạt động khi panel sập; lệnh /restart khởi động lại dịch vụ từ xa.
- Hai công tắc Telegram độc lập trong trang Cron Jobs: Lệnh /status (gồm /help, /checkupdate) và Lệnh /restart.
- Kèm toàn bộ tính năng dòng Beta 17.1: File Explorer P0, kiểm tra sức khoẻ website ở tiến trình nền tách biệt.

## [17.0.26] — 2026-09-23

V17.0.26: nâng cấp Update Center với kênh Stable/Beta, danh sách release và khả năng quay về release cũ trực tiếp trong Web Panel.
- Chọn kênh Stable hoặc Beta/Test ngay trong Update Center.
- Beta/Test đọc GitHub prerelease; Stable chỉ đề xuất release chính thức.
- Hiển thị danh sách release tương thích và cho phép chuyển tới release cụ thể.
- Mọi chuyển version vẫn bắt buộc SHA-256, backup source, health check và rollback an toàn.

## [17.0.25] — 2026-09-07

V17.0.25: cô lập Guardian khỏi hot update ứng dụng ngoài; xác nhận lỗi upstream hai lần, tôn trọng external-update.lock và không reload Nginx khi repair PHP.
- Guardian bỏ qua auto-repair trong maintenance window của app ngoài.
- Lỗi 502/504/000 phải lặp lại qua hai probe mới repair PHP.
- Repair PHP không reload Nginx và không chạm Cloudflare Tunnel.
- Giảm nguy cơ một app hot update kéo toàn bộ website trên TMS OS vào 502.

## [17.0.24] — 2026-09-05

V17.0.24: hot update zero-downtime, không restart/reload Nginx, PHP Engine hoặc Cloudflare Tunnel; tự rollback source nếu health-check thất bại.
- Không restart/reload dịch vụ trong Update Center.
- Không chạm Cloudflare Tunnel trong hot update.
- Health-check local sau swap.
- Tự rollback source cũ nếu source mới lỗi.

## [17.0.23] — 2026-09-05

V17.0.23: harden installer để tự sửa Nginx server_names_hash trước mọi kiểm tra, repair và reload.
- Tự thêm server_names_hash_bucket_size 128 và server_names_hash_max_size 4096 khi thiếu.
- Tự nâng cấu hình cũ 32/512 lên giá trị an toàn trước nginx -t.
- Repair idempotent, không chèn trùng directive khi cài/sửa chữa nhiều lần.
- Giữ nguyên cơ chế backup/rollback, website, database và cấu hình Cloudflare.
- Làm mới cache PWA bằng Service Worker V17.0.23.

## [17.0.22] — 2026-09-04

V17.0.22: sửa upload chunk của File Manager và làm Update Center ưu tiên không downtime khi quản trị qua Cloudflare Tunnel.
- Khôi phục endpoint /files/upload-chunk và /files/upload-complete để upload hoạt động khi JavaScript bật.
- Giữ đầy đủ thao tác File Manager, không còn cần tắt JavaScript để tải ZIP.
- Update Center health-check panel trước; chỉ restart riêng PHP khi thật sự cần.
- Chủ động giữ/khôi phục Cloudflare Tunnel và không tự full-stack restart trong worker cập nhật.
- Làm mới cache PWA bằng Service Worker V17.0.22.

## [17.0.21] — 2026-09-04

V17.0.21: sửa lỗi Website Control Center trên Nginx khi server_names_hash bucket mặc định quá nhỏ; tự repair nginx.conf khi nâng cấp và khi mở panel; sửa HTML pattern tên website cho Chrome mới.
- Tự bổ sung server_names_hash_bucket_size 128 và server_names_hash_max_size 4096 vào nginx.conf cũ theo cách idempotent.
- Update Center tự repair, chạy nginx -t và reload Nginx an toàn trước khi xác nhận cập nhật hoàn tất.
- Panel tự repair cấu hình Nginx còn thiếu để các máy nâng cấp từ V17.0.20 không cần cài lại TMS OS.
- Sửa pattern tên website/clone website để tương thích biểu thức chính quy Unicode v trên Chrome mới.
- Làm mới cache PWA bằng Service Worker V17.0.21.

## [17.0.20] — 2026-08-30

V17.0.20: cảnh báo vận hành qua Telegram theo ngưỡng (bộ nhớ, RAM, pin 100% quá lâu, nhiệt độ, Tunnel rớt) kiểm tra mỗi 15 phút; Guardian tự heal Cloudflare Tunnel và crond; cấu hình trong trang Thông báo.
- Cảnh báo Telegram theo ngưỡng: bộ nhớ trống thấp, RAM cạn, pin sạc 100% quá lâu (nguy cơ phồng pin), nhiệt độ pin cao và Cloudflare Tunnel rớt.
- Kiểm tra mỗi 15 phút qua cron job tms-alerts-check; mỗi loại cảnh báo chỉ nhắc lại sau cooldown cấu hình được.
- Cấu hình ngưỡng và chạy thử ngay trong trang Thông báo; đo pin/nhiệt độ cần termux-api.
- Guardian tự khởi động lại cloudflared khi tunnel rớt và crond khi có cron job bật (tuỳ chọn trong cấu hình Guardian).
- Kèm bảo mật V17.0.18 và backup tự động + offsite rclone V17.0.19.

## [17.0.19] — 2026-08-30

V17.0.19: Backup tự động hằng ngày qua cron + đẩy offsite lên cloud bằng rclone + khôi phục một chạm trong Backup Center; tự dọn bản cũ theo retention và thông báo Telegram.
- Backup tự động hằng ngày theo giờ cấu hình qua cron engine sẵn có, bản backup xuất hiện ngay trong Backup Center.
- Đẩy offsite lên Google Drive/S3/Any S3 bằng rclone (pkg install rclone; remote cấu hình bằng rclone config).
- Tự dọn theo retention (1–90 bản), chỉ xoá đúng các bản tự động, không đụng snapshot đã khoá.
- Khôi phục một chạm: dùng đúng luồng Backup Center hiện hữu, tự tạo snapshot an toàn trước khi restore.
- Tuỳ chọn thông báo kết quả (thành công/lỗi) qua Telegram; kèm bản sửa bảo mật V17.0.18.

## [17.0.18] — 2026-08-30

V17.0.18: cứng hoá bảo mật panel — đăng nhập bị khoá tạm sau 5 lần sai liên tiếp; mọi route mặc định yêu cầu đăng nhập trừ danh sách public trắng; thêm CommandRunner làm điểm gọi lệnh hệ thống chuẩn; routes/web.php tổ chức lại dễ đọc.
- Rate limit đăng nhập: sai 5 lần trong 15 phút bị khoá 15 phút, hiển thị thời gian chờ còn lại.
- Default-deny auth middleware ở Router: quên guard() trong controller không còn làm lộ endpoint; /login, /, /status, /telegram/webhook, /api/public-status, /api/updates/run là public có chủ đích.
- API chưa đăng nhập trả JSON 401 AUTH_REQUIRED thống nhất; trang thường redirect /login?next= giữ nguyên điểm đến sau đăng nhập.
- CommandRunner: điểm gọi lệnh hệ thống tập trung với escapeshellarg bắt buộc cho mọi dữ liệu từ request.
- Giữ nguyên các bản sửa V17.0.17: Update Center chịu lỗi kết nối GitHub, giới hạn upload 100M/110M.

## [17.0.17] — 2026-08-30

V17.0.17: Update Center chịu lỗi kết nối GitHub — báo đúng nguyên nhân từng endpoint, ép IPv4 dự phòng, thêm Chẩn đoán kết nối; PHP engine nâng giới hạn upload 100M/110M để upload ZIP thủ công không bị chặn.
- Update Center báo rõ nguyên nhân lỗi từng endpoint GitHub (DNS, TLS, HTTP 403) thay vì thông báo chung chung.
- Ép IPv4 và bỏ endpoint hỏng — chịu lỗi mạng IPv6/DNS phổ biến trên Android.
- Nút Chẩn đoán kết nối GitHub và API /api/updates/diagnose để xác định bước kết nối bị kẹt.
- PHP-CGI, PHP HTTP và PHP-FPM nâng upload_max_filesize/post_max_size lên 100M/110M — gói TMS_OS_LATEST.zip tải thủ công không còn bị từ chối.
- Fallback metadata RELEASE.json và kiểm tra checksum SHA-256 giữ nguyên, bảo toàn storage/Cloudflare khi nâng cấp.

## V16.1.1 (2026-08-22)

- **Hotfix repair installer**: Không còn dừng khi package source thiếu thư mục runtime `storage`.
- **Giữ dữ liệu an toàn**: Repair tự tạo `storage/logs`, `storage/sessions`, `storage/cache` và tiếp tục giữ website, database, tài khoản, cấu hình hiện có.
- **Đóng gói release**: Bổ sung kiểm tra bắt buộc thư mục runtime trước khi tạo ZIP cập nhật.

## V16.1.0 (2026-08-22)

- **Cron Jobs ổn định**: Chạy tác vụ thực tế trên Termux, tự chuẩn hóa ID job, ghi nhận lần chạy/kết quả và giữ nguyên shell giao diện TMS OS trên di động.
- **Telegram an toàn**: Thông báo Cron có xác nhận API; webhook HTTPS `/status` dùng secret, lọc Chat ID, chống update trùng và không trả về bí mật.
- **Báo cáo truy cập theo giờ**: Tổng hợp panel và từng website, request, IP duy nhất, lỗi HTTP và IP khách thật qua Cloudflare Tunnel; không gửi raw log, query, cookie hay token.
- **Cloudflare Tunnel**: Khôi phục IP khách từ `CF-Connecting-IP`, fallback an toàn `X-Forwarded-For` chỉ khi nguồn là loopback cloudflared.
- **Bảo mật**: Thao tác quản trị Cron/Telegram được bảo vệ bởi đăng nhập và CSRF; không bổ sung quyền Root.

## V16.0.25 (2026-08-22)

- **Gỡ bỏ Power Center (Security Revert)**:
  - Loại bỏ hoàn toàn tính năng Power Center (Reboot, Shutdown, Factory Reset) để đảm bảo an toàn cho thiết bị và tuân thủ nguyên tắc không yêu cầu quyền Root.
  - Xóa bỏ mọi logic thực thi lệnh hệ thống cấp cao trong `SystemService` và `UnifiedSystemCoreService`.
  - Dọn dẹp các script hệ thống liên quan (`tms-reset.sh`) để tinh gọn mã nguồn.
- **Bảo mật**: Đưa hệ thống về trạng thái chạy trong môi trường bị cô lập (Non-root), đảm bảo ứng dụng không có quyền can thiệp vào tầng phần cứng của điện thoại.

## V16.0.24 (2026-08-22)
- **Power Center (System Control)**:
  - Thêm trung tâm điều khiển hệ thống tại Dashboard với các tính năng: Reboot Android, Shutdown Android (Yêu cầu Root) và Factory Reset TMS OS.
  - Tích hợp logic thực thi lệnh hệ thống bất đồng bộ trong `UnifiedSystemCoreService` để tránh treo Panel khi thiết bị tắt máy.
- **Factory Reset**: Bổ sung script `tms-reset.sh` để khôi phục cài đặt gốc, xóa sạch dữ liệu cấu hình và database người dùng một cách an toàn.

## V16.0.23 (2026-08-22)
- **Hotfix Service Worker (Syntax Error Fix)**: Sửa lỗi Service Worker và cập nhật cache PWA.

## V16.0.22 (2026-08-22)
- **Tài liệu hóa tối ưu hệ thống**: Bổ sung hướng dẫn Termux:API và Termux:Boot.

## V16.0.21 (2026-08-22)
- **Làm mới Manifest**: Đổi tên manifest PWA để làm mới icon ứng dụng.
