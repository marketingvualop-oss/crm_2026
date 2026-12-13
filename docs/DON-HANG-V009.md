# Vua Lốp CRM V0.0.9 — Đơn hàng

Ngày: 03/11/2026. Gói cập nhật thay thế plugin hiện tại; thư mục gốc vualop-crm.

## Thay đổi

- Vận chuyển, Nguồn chốt (Page/kênh), Người chốt dùng dropdown ở bảng đơn và trang chi tiết. Mỗi trường có menu quản lý riêng dưới Đơn hàng.
- Quản trị viên thêm/sửa tên chuẩn, tên nguồn/bí danh, bật/ngừng sử dụng. Bí danh nhập mỗi dòng một tên; tên không được trùng giữa hai khai báo cùng loại, kể cả mục ngừng dùng. Khai báo có ID cố định; đơn lưu tên tại thời điểm ghi nhận.
- “Đọc tên từ đơn đã nhập” hiển thị các tên chưa khai báo để đối chiếu rồi thêm từng tên. Nếu hai cách viết thuộc cùng đơn vị, thêm làm bí danh vào một khai báo. Không tự hợp nhất theo tên gần giống.
- Khi xem trước Excel/CSV/Google Sheet hoặc lưu đơn, tên nguồn khớp chính xác sau bỏ khoảng trắng đầu/cuối, không phân biệt hoa/thường, được chuyển sang tên chuẩn đang dùng. Nguồn chốt tương ứng cột Page/kênh; Nguồn khách vẫn là trường riêng. Các nguồn đơn hiện tại dùng cùng danh sách khai báo.
- Tên chưa khai báo hoặc đã ngừng dùng vẫn giữ trên đơn và xuất hiện trong lựa chọn hiện tại. Đổi khai báo không sửa hàng loạt đơn cũ; cần nhập lại có xem trước hoặc sửa đơn. Đơn khóa chỉnh riêng tiếp tục được bảo vệ. Không thay đổi Google Sheet gốc.
- “Chi tiết” mở popup xem nhanh: tên/mã đơn, trạng thái, khách/nhận hàng, vận chuyển, nguồn/người chốt, các dòng sản phẩm, phí và tổng, các giao dịch đã ghi và lưu ý. Không suy ra phiếu thu từ dấu Đã thu theo nguồn.
- “Chỉnh sửa” trong popup chuyển sang màn hình chi tiết riêng trong CRM, thay thế toàn bộ vùng bảng, bố cục ba phần Cài đặt chung / Khách hàng–Nhận hàng / Vận chuyển–Nguồn chốt, bên dưới là sản phẩm, phí, ghi chú, giao dịch. Nút trở lại giữ bộ lọc bảng. Sửa nhanh trên bảng vẫn hoạt động.
- Có cảnh báo trước khi bỏ thay đổi chưa lưu ở trang chi tiết. Phải lưu đơn trước khi ghi giao dịch hoặc mở khóa nguồn, tránh mất nội dung đang sửa.
- Cột Vận chuyển hiển thị đơn vị vận chuyển + trạng thái đơn + mã vận đơn + tiến độ giao; bỏ cột Trạng thái độc lập. Các giá trị vẫn lưu riêng, dùng trạng thái WooCommerce đã chốt.
- Tăng cỡ chữ khoảng 2px, tăng độ tương phản chữ chính/phụ; thu gọn mã đơn, người chốt, số lượng và các cột tiền. Bảng vẫn cuộn ngang khi cần giữ đủ dữ liệu.
- Khi vào CRM, kích hoạt nút thu gọn WordPress có sẵn nếu menu đang mở; người dùng vẫn có thể mở lại bằng nút native. Chỉ gọi trên trang CRM, không thêm bộ menu WordPress mới.
- Bộ lọc ngày dạng một nút, hai lịch trên màn hình rộng (một lịch trên mobile), chọn tháng/năm, chọn khoảng, các mốc nhanh và tối đa 4 khoảng dùng gần đây. Hủy không áp dụng, Cập nhật áp dụng cả hai đầu ngày. Ngày hiện dd/mm/yyyy; “hôm nay” theo Asia/Ho_Chi_Minh. Lọc bảng, KPI và số lượng trạng thái thống nhất; giữ bản nháp khi đổi lọc. Chưa triển khai so sánh kỳ.

## Kiểm thử và phạm vi

Đạt 85 kiểm tra backend WordPress/SQLite (75 hồi quy +10 khai báo/ánh xạ/quyền/xung đột), 59 kiểm tra jsdom đơn/khách/lịch/popup/chi tiết/menu WordPress và 27 kiểm tra UI sản phẩm/Woo. Bao gồm fixture lịch sử 154 đơn/160 dòng/tổng486.235.265, nhập lại không trùng, khóa sửa riêng, thiếu giá, phiên bản xung đột và bảo vệ giao dịch.

Chưa kiểm tra hiển thị thực tế trong trình duyệt CRM/MySQL nhiều người dùng đồng thời; gói này chưa được cài lên CRM thật. Không tự gửi đơn sang Woo, gửi email hay trừ kho. Các kiểm thử/fixture khách thật không nằm trong ZIP.

Giới hạn kế thừa: tối đa 2.000 đơn đã tải và 2.000 hồ sơ khách; thống kê, phát hiện tên từ nguồn và lọc chỉ trên phần đã tải. Trang khách hiển thị tối đa 300 kết quả. Nguồn Sheet dùng cơ chế đọc CSV công khai hiện tại hoặc nhập Excel xuất từ Sheet riêng tư; không thêm đồng bộ nền.

## Dùng sau cập nhật

1. Trong Đơn hàng, mở từng menu Vận chuyển / Nguồn chốt / Người chốt.
2. Đọc tên từ đơn đã nhập; kiểm tra tên chuẩn, bổ sung bí danh và lưu. Có thể khai báo trước khi nhập dữ liệu mới.
3. Đọc lại nguồn ở Import đơn hàng để xem ánh xạ trước khi áp dụng. Bản xem trước có trước khi đổi khai báo phải đọc lại.
4. Thử popup Chi tiết → Chỉnh sửa → Lưu → Trở lại; thử đổi trạng thái trong cột Vận chuyển và lọc ngày.
