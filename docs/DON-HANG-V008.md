# Vua Lốp CRM V0.0.8 — Bảng đơn hàng và Khách hàng

## Cập nhật

Cài ZIP V0.0.8 thay bản cũ, giữ thư mục `vualop-crm`. Bản này bổ sung bảng hồ sơ khách hàng; giữ các bảng đơn, sản phẩm và cấu hình hiện có. Nâng cấp không tự nhập đơn, tạo hồ sơ khách hoặc đồng bộ WooCommerce.

Không nhập lại tháng 9 chỉ để có giao diện mới. Các đơn đang lưu tự xuất hiện trong giao diện mới sau nâng cấp. Sao lưu database theo quy trình quản trị WordPress trước khi nâng cấp; gói này không chứa database hoặc dữ liệu khách hàng thật.

## Danh sách đơn hàng

- Một dòng sản phẩm là một dòng bảng. Một đơn nhiều sản phẩm vẫn giữ cùng mã đơn, mã dòng độc lập. Chọn checkbox ở bất kỳ dòng nào sẽ chọn toàn bộ đơn.
- Mặc định theo ngày tăng dần, có phân cách ngày, các dòng cùng đơn luôn liền nhau. Có thể đổi ngày giảm dần. Tìm theo tên hàng/SKU cũng giữ đầy đủ các dòng của đơn phù hợp.
- Tổng quan gồm các chỉ số nhỏ trên một hàng ngang. Chỉ số theo bộ lọc ngày, Page/kênh, người chốt, vận chuyển, thu tiền và tìm kiếm; tab trạng thái có số lượng tương ứng.
- Cột Khách hàng: tên, số điện thoại, tỉnh/thành nổi bật; địa chỉ chi tiết nhỏ hơn. Bấm để sửa thông tin nhận hàng và liên kết hồ sơ khách.
- Cột Sản phẩm: tên ở trên, SKU ở dưới; tìm sản phẩm theo tên hoặc SKU. SKU mới phải khớp chính xác; tên trùng không tự chọn SKU. Đơn lịch sử giữ giá bán và giá tham chiếu lịch sử, không tự lấy giá hiện tại.
- Sửa ngày, thông tin bán hàng, vận chuyển, sản phẩm, số lượng, giá, chiết khấu, phí, trạng thái và ghi chú trực tiếp. Giá tham chiếu lịch sử chỉ đọc. Thành tiền, tổng, thực nhận chỉ đọc và tính lại.
- Chiết khấu = max(giá tham chiếu − giá bán, 0). Sửa chiết khấu điều chỉnh giá bán; không trừ chiết khấu lần hai khỏi thành tiền. Ship và giảm giá toàn đơn chỉ tính/nhập một lần tại dòng đầu.
- Ô số nhập giá trị số thuần, không dùng dấu phân cách hàng nghìn. Tổng tiền hiển thị theo định dạng Việt Nam. Giá trống vẫn khác 0.
- Ô/dòng đổi được tô và đánh dấu Chưa lưu. Tab chuyển ô; Enter xác nhận ô; Esc trả lại giá trị khi ô nhận focus. Chọn Lưu thay đổi để ghi theo từng đơn. Bỏ thay đổi hủy tất cả các chỉnh sửa chưa ghi.
- Chuyển trang/tải lại trong CRM bị chặn khi còn chỉnh sửa. Trình duyệt cảnh báo trước khi đóng/tải lại cả trang nếu còn thay đổi. Không tự lưu theo từng ký tự.
- Lỗi phiên bản ở một đơn không ghi đè dữ liệu mới. Các đơn khác có thể lưu; báo kết quả từng đơn, giữ lại bản sửa thất bại để đối chiếu. Tải lại sau khi bỏ thay đổi để nhận phiên bản mới.
- Bật/tắt cột ghi nhớ trên trình duyệt. Ngày, mã đơn, khách, sản phẩm luôn có. Giữ cố định các cột đầu trên màn hình rộng; màn hình hẹp cho cuộn ngang.
- Hiển thị tối đa 30 đơn/trang; không cắt giữa các dòng cùng đơn. Toàn bộ bộ lọc làm việc trên tối đa 2.000 đơn đã tải; có chỉ báo khi vượt giới hạn. Chưa có phân trang phía máy chủ cho kho dữ liệu lớn.

## Thao tác hàng loạt

Đổi trạng thái, gán đơn vị vận chuyển, gán người chốt cho tối đa 200 đơn/lần. Trước khi ghi có xác nhận số đơn; hiển thị số đơn đã chọn ngoài bộ lọc và có Bỏ chọn. Mỗi đơn lưu riêng, báo rõ các đơn xung đột. Đơn đã thu theo nguồn cần bỏ xác nhận thu trước khi đổi sang trạng thái khác Hoàn thành, ngoại trừ Hủy/Hoàn tiền. Không tạo phiếu thu hoặc thực hiện hoàn tiền khi đổi trạng thái.

## Import đơn hàng

Nằm trong menu con Đơn hàng → Import đơn hàng. Giữ luồng nguồn cố định → đọc file/Sheet → xem trước → xác nhận → áp dụng. File CSV nay đọc dưới dạng dữ liệu thô để giữ `500.000`, số điện thoại bắt đầu bằng 0 và mã dòng trước khi backend chuẩn hóa. Excel XLS/XLSX tiếp tục được hỗ trợ.

## Khách hàng

- Menu con Đơn hàng → Khách hàng có Hồ sơ khách hàng và Liên hệ chưa gán hồ sơ.
- Đơn lịch sử chưa liên kết vẫn xuất hiện trong danh sách liên hệ; không tạo hàng trăm hồ sơ trùng hoặc tự gộp chỉ vì tên/số điện thoại giống nhau.
- Tạo/sửa hồ sơ gồm tên, hai số điện thoại, tỉnh/thành, địa chỉ, ghi chú. Giữ số 0 đầu. Mỗi hồ sơ có phiên bản để phát hiện xung đột.
- Trong box khách của đơn: chọn hồ sơ đã có, hoặc tạo hồ sơ từ thông tin nhận hàng. Chọn Dùng thông tin hồ sơ để điền địa chỉ vào đơn có chủ đích, rồi áp dụng vào bản sửa đơn và Lưu thay đổi.
- Lưu hồ sơ là thao tác độc lập. Chỉnh hồ sơ không ghi đè địa chỉ trên các đơn cũ. Sửa thông tin nhận hàng trên một đơn chỉ đổi đơn đó, áp dụng chung mọi dòng sản phẩm trong đơn.
- Gán hồ sơ được bảo toàn sau nhập lại nguồn, kể cả khi mở lại quyền cập nhật nguồn. Danh sách hồ sơ hiển thị số đơn/mã đơn liên quan trong dữ liệu đã tải.
- Không xóa/gộp hồ sơ trong phiên bản này. Tối đa 2.000 hồ sơ được tải, hiển thị 300 kết quả tìm kiếm, có cảnh báo giới hạn.

## Quyền và kiểm thử

Nhân viên chỉ xem không có quyền ghi đơn, khách hoặc thao tác hàng loạt. Các API kiểm tra quyền trên máy chủ; bản xem trước không thay thế kiểm tra quyền. Đơn chỉnh tay tiếp tục giữ quyền bảo vệ khỏi nguồn. Bản này không tự trừ kho, gửi email hoặc nhận/đẩy đơn WooCommerce.

Đã kiểm thử bằng WordPress/SQLite cục bộ và jsdom, gồm hồi quy nhập lịch sử 154 đơn/160 dòng, số tiền, chống trùng, xung đột phiên bản, khách độc lập và sửa nhanh. Chưa nghiệm thu tải đồng thời/MySQL trên CRM thật. Bản xem giao diện minh họa ngoại tuyến: `docs/preview.html`; mọi thay đổi tại đó chỉ trong bộ nhớ trang.
