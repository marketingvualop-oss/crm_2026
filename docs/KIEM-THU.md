# Vua Lốp CRM V0.0.5 — Kiểm tra bản thử

Ngày 02/11/2026. V0.0.5 thay thế các số 1.0.x đã đặt nhầm trước đây; V1 dành cho phát hành chính thức. Chưa cài hoặc ghi dữ liệu lên hosting của người dùng.

## Các kiểm tra đã chạy

316 kiểm tra trong bộ hồi quy và các tính năng mới:

| Nhóm | Số kiểm tra |
|---|---:|
| Nhập dữ liệu, giá/kho, SKU, số đo thực tế, quyền và Cần chú ý | 68 |
| Danh mục/thương hiệu, ứng dụng, nhiều nguồn và nguồn chính/phụ | 48 |
| Transaction, năm bảng, cài lặp và chuyển schema | 13 |
| Google CSV / Service Account với HTTP giả lập | 11 |
| WooCommerce giá/kho, khóa, VND, phiên bản và timeout | 30 |
| Tạo mới, liên kết ID, chống trùng, nháp/đăng ngay, nhiều website, đổi số V0 | 43 |
| UI cơ sở | 25 |
| UI danh mục/nguồn | 23 |
| UI kết nối WooCommerce | 11 |
| Checkbox với CSS WordPress thực | 19 |
| UI Tổng quan CRM, Sản phẩm, chọn và xếp danh sách đồng bộ | 25 |

Các nhóm tính năng máy chủ chạy lại 29 kiểm tra nền; chỉ tính phần bổ sung một lần vào tổng trên. Kiểm tra cú pháp PHP/JavaScript hoàn tất. Cơ sở dữ liệu SQLite sau mỗi nhóm có quick_check=ok; nhật ký PHP/DB của lượt cuối trống.

## Tình huống chính

- Đổi public version 1.0.4 → 0.0.5 không xóa sản phẩm, nguồn hoặc khóa. Schema nội bộ dùng marker riêng; bảng woo_links thêm mới, cài lặp giữ dữ liệu.
- Nhập thiếu giá/0/âm/chữ bỏ từng ô, giữ giá cũ hoặc null thật. SKU trùng giữ cả nhóm, dòng tốt vẫn nhập. Tồn mâu thuẫn/âm giữ nhóm kho cũ; số đo thực tế và Chỉnh riêng được bảo vệ.
- Snapshot KUMHO 198 sản phẩm đã nhận đủ; giữ KUM-23555R19-KL33 khi thiếu giá. Không chỉnh bảng Google Sheet nguồn trong quá trình phát triển.
- Nguồn phụ không ghi đè ngầm hoặc thay bộ nhớ giá/kho nguồn. Cho phép một lần theo SKU/trường không chuyển nguồn chính, không bỏ bảo vệ. Cảnh báo lưu/deduplicate và khắc phục đúng trường.
- Tổng quan không còn danh sách quản lý sản phẩm; có dữ liệu CRM thực và phân biệt website cấu hình với lần đọc API thành công. Không có số doanh thu giả.
- Sản phẩm có sáu thẻ thống kê và bảng; bấm thẻ lọc danh sách. WooCommerce có tìm/lọc/chọn ngay tại trang. Queue dùng cùng cơ chế từ hai trang, bỏ từng SKU/xóa toàn bộ, giữ lựa chọn ngoài bộ lọc/phân trang và hiển thị bộ đếm.
- Đổi website giữ SKU nhưng xóa preview, kết quả cũ và ID nhập tay. Trước đọc ghi Chưa đối chiếu. Preview phân biệt Tạo mới/Cập nhật/Cần chú ý; xác nhận ghi rõ website.
- Tạo sản phẩm simple từ CRM khi chưa có SKU; default draft. Chọn publish chỉ có hiệu lực khi đủ giá/kho; thiếu giá không gửi 0, kho chưa rõ không mặc định có hàng để mua. Sản phẩm ngừng kinh doanh không tạo mới.
- Thuộc tính kỹ thuật/Ứng dụng tham khảo được gửi khi tạo. Chỉ dùng danh mục Woo đã ánh xạ và xác minh; đơn vị kg/cm được đổi sang đơn vị đọc từ website. Không gửi Giá Đại Lý hoặc Ghi chú nội bộ ra nội dung công khai.
- Tạo xong lưu ID theo từng website/sản phẩm/SKU. Cùng SKU trên hai website có hai liên kết riêng. Lần sau cập nhật đúng ID, không tạo trùng, không ghi đè SEO/tên/mô tả website.
- ID nhập tay cho sản phẩm cũ SKU trống hiển thị gán SKU trước khi gửi và giữ tên cũ. ID có mã khác, ID đã mất hoặc SKU liên kết đổi bị chặn. SKU trùng/variable không được tạo bản sao simple.
- Nếu SKU xuất hiện giữa preview và apply, hoặc hai preview cùng chuẩn bị tạo, lượt sau bị chặn trước POST thứ hai. Liên kết dùng khóa/lease ngắn. UUID site_id lưu bằng định dạng chuỗi rõ ràng, tránh wpdb mặc định ép site_id thành số multisite.
- Tạo thành công nhưng mất phản hồi hoặc timeout trước kết quả được giữ uncertain. Không tự lặp POST. Sau khoảng chờ, đối chiếu lại: SKU có thật thì lưu ID; nếu chưa có thì chỉ mở quyền lập preview mới, chưa tự gửi lại.
- Kiểm tra phiên bản sản phẩm/cấu hình/website; batch đã gửi không dùng lại. Không gửi PUT khi không đổi giá/kho; sửa giá không gửi lại nhóm kho đã giống nhau. Giá khuyến mại website giữ riêng.
- Khóa mã hóa, không trả lại REST/audit; HTTPS công khai, không redirect kèm khóa. Quyền chỉ xem không được nhập/gửi/đối chiếu lại lần tạo. Google OAuth readonly và token ở máy chủ.

## Môi trường và giới hạn

- WordPress 7.1.4, PHP 8.5.10 qua PHP.wasm, SQLite Database Integration. SQL viết qua wpdb cho MySQL/InnoDB; chưa chạy trên MySQL/MariaDB hoặc PHP 8.1 thực tế của hosting đích.
- Google và WooCommerce kiểm thử bằng HTTP giả lập; chưa dùng khóa thật hoặc đối chiếu website thật. Giao diện kiểm tra bằng JSDOM/CSS WordPress, chưa kiểm tra hình ảnh trong trình duyệt/thiết bị thật trên hosting.
- Chưa kiểm tra tải đồng thời thực tế hoặc 5.000 sản phẩm. Các tình huống cạnh tranh được kiểm tra bằng phiên bản, reservation và thay đổi dữ liệu giữa các bước.
- Tải tối đa 5.000 sản phẩm, 1.000 chú ý và 100 hoạt động vào UI; DB giữ phần dữ liệu khác. Dashboard ghi rõ phạm vi khi số liệu phụ thuộc danh sách đang tải.
- Tối đa 10 sản phẩm mỗi đợt đồng bộ, từng yêu cầu xử lý một sản phẩm; 500 sản phẩm/lần gán thông tin hàng loạt.
- Brand tạo mới dưới dạng thuộc tính, chưa ánh xạ taxonomy của plugin thương hiệu. Chưa đồng bộ thay đổi thuộc tính/số đo/ảnh/SEO vào sản phẩm website đã có; sau tạo chỉ cập nhật giá/kho theo cấu hình, cùng gán SKU trống khi liên kết có xác nhận.
- Chưa có giao diện chuyển/xóa một liên kết đã xác nhận tới ID khác. Khi ID đã xóa hoặc SKU đổi, chặn để kiểm tra thay vì tự tạo bản sao.
- Không có transaction xuyên hai website, không rollback toàn đợt gửi, không khóa tồn với đơn hàng WooCommerce. Preview kiểm tra trước gửi giảm xung đột nhưng đơn mua vẫn có thể xảy ra trong khoảng kiểm tra/ghi.
- Chưa kéo đơn, khách hàng, doanh số, COD, công nợ hoặc lịch đồng bộ. Bản này là V0.0.5 để tiếp tục thử thực tế.

## Thử sau khi cài

1. Sao lưu DB, tải ZIP thay thế cùng thư mục vualop-crm; chấp nhận số hiển thị chuyển từ tên nhầm V1 sang V0.0.5. Ctrl+F5.
2. Kiểm tra sản phẩm cũ, nguồn Sheet, khóa Woo và checkbox. Bản xem trước cũ phải đọc lại.
3. Vào Sản phẩm: thống kê, bộ lọc, chọn một SKU, mở Danh sách đồng bộ. Vào WooCommerce: tự tìm/chọn được sản phẩm ngay tại trang.
4. Chọn đúng website, chạy test API và preview một SKU đã có. Xác nhận giá/kho thay đổi, SEO không đổi.
5. Thử một SKU chưa có: preview Tạo mới/Bản nháp, xác nhận, xem ID trả về. Mở nháp kiểm tra thuộc tính/đơn vị/giá/kho, bổ sung ảnh và SEO riêng. Gửi lại phải cập nhật ID đó, không tạo thêm.
6. Chỉ chọn Đăng ngay trong cấu hình khi chủ động muốn xuất bản các sản phẩm đủ dữ liệu. Kiểm tra giá hiển thị/thuế/ship ở giỏ hàng.
7. Thử Web 2: ID/giá/kho phải đọc riêng. Nếu timeout, đối chiếu lần tạo trước, không bấm gửi lặp theo preview cũ.


## V0.0.6 — 03/11/2026

- 60 kiểm tra backend đạt, gồm 29 hồi quy sản phẩm/quyền và 31 kiểm tra Đơn hàng.
- Dữ liệu 09/26 Form: 154 đơn, 160 dòng, tổng 486.235.265đ; 137 completed, 17 on-hold.
- Nhập lại không trùng; không tạo phiếu thu từ checkbox; không sửa bảng sản phẩm/kho/Woo.
- Hai lần thu có số tiền/ngày/method; mã sự kiện chống ghi trùng, chặn hoàn vượt số đã nhận.
- Bản xem trước cũ bị chặn; stale ở đơn sau rollback cả thay đổi đơn trước trong cùng batch.
- Giữ đơn chỉnh tay, bảo vệ Hủy sau unlock, cấp số tháng sau số nguồn và không dùng lại mã dòng đã bỏ.
- 25 kiểm tra UI sản phẩm/WooCommerce đạt trên admin.js mới; kiểm tra DOM đơn hàng đạt cho nhiều dòng, SKU, chiết khấu hai chiều, lưu đơn, xác nhận áp dụng và escape XSS.
- Máy thử dùng WordPress/SQLite cục bộ; chưa chạy nghiệm thu tải đồng thời trên MySQL production hoặc cài lên CRM thật.
