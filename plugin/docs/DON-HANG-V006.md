# Đơn hàng — V0.0.6

Bản thử nghiệm bổ sung đơn hàng vào plugin hiện có. Nâng cấp thêm hai bảng riêng cho đơn và bản xem trước; giữ bảng sản phẩm, SKU, danh mục, thương hiệu và cấu hình WooCommerce hiện tại. Kích hoạt không tự nhập dữ liệu.

## Sử dụng

1. Cập nhật bằng ZIP `vualop-crm-0.0.6.zip`, giữ thư mục plugin `vualop-crm`.
2. Mở **Đơn hàng → + Nguồn đơn**. Nguồn đơn tách khỏi nguồn bảng giá sản phẩm.
3. Với tháng 9, dùng đúng spreadsheet `1wBwCdZWKE6FedgwhiiLm79IfP8Bv4sglM8hwSO0p8JI`, GID `692741409`, tab `09/26 Form`. Biểu mẫu nguồn điền sẵn để kiểm tra; chỉ lưu khi đúng nguồn mong muốn.
4. Chọn nguồn, đọc Google Sheet công khai hoặc chọn Excel/CSV xuất từ chính nguồn đó. Với bảng riêng tư, dùng file xuất và giữ cùng nguồn logic. Không cần công khai bảng chứa khách hàng.
5. Kiểm tra bản xem trước: số đơn, số dòng, tổng tiền, trạng thái, dòng lỗi, SKU chưa khớp và đơn đang giữ chỉnh sửa CRM.
6. Tích xác nhận rồi áp dụng. Lịch sử nhập không trừ tồn, không tạo/sửa sản phẩm, không gửi đơn/email hoặc thay đổi WooCommerce.

**Đối chiếu dữ liệu đã kiểm thử:** 154 đơn, 160 dòng hàng, tổng cần thanh toán 486.235.265đ, 137 Hoàn thành và 17 Chờ xử lý. Đây là kết quả trên bản dữ liệu kiểm thử đọc ngày 03/11/2026; nếu Sheet thay đổi, đối chiếu theo dữ liệu mới, không ép số lượng.

## Mã và cấu trúc

- Một Mã đơn dùng nhiều Mã dòng cố định, mỗi dòng có SKU/số lượng/giá giao dịch riêng.
- Ví dụ `260903-027-MFB` có `260903-027-MFB-01` và `260903-027-MFB-02`.
- Khi tạo mới thủ công, có thể nhập mã đã quy ước hoặc để trống để cấp tự động theo ngày, số thứ tự tháng và mã nguồn. Sau khi lưu không đổi mã đơn.
- Mã dòng mới được cấp liên tiếp; dòng cũ giữ nguyên khi sửa. Dòng đã nhập không bị xóa chỉ vì biến mất khỏi nguồn.
- Không ghép đơn chỉ vì cùng khách, số điện thoại hoặc ngày. Khóa nhận diện là Mã đơn, Mã dòng và nguồn cố định.

## Giá và chiết khấu

Giá bán là đơn giá thực tế trên đơn, không ghi ngược vào giá sản phẩm. Thành tiền = số lượng × Giá bán. Tổng đơn = tổng thành tiền + Ship − Giảm giá toàn đơn.

Giá tham chiếu của dòng mới trong đơn tạo tại CRM lấy từ Giá Freeship sản phẩm khi lấy thông tin SKU/lưu dòng mới. Giá này được lưu lại; thay đổi giá danh mục không tính lại đơn cũ. Đơn lịch sử không có giá tham chiếu đúng kỳ thì để trống.

Chiết khấu/đơn vị = MAX(Giá tham chiếu − Giá bán; 0). Không trừ phần này thêm lần nữa khỏi thành tiền. Khi sửa Chiết khấu, giao diện tính lại Giá bán; khi sửa Giá bán, tính lại Chiết khấu. Giảm giá toàn đơn là khoản độc lập.

Giá trống giữ chưa xác định, tổng đơn chưa xác định không được cộng vào giá trị đơn hợp lệ. Giá 0 nhập rõ ràng được chấp nhận cho dòng hàng tặng. Ship/giảm giá chỉ nhập ở dòng đầu của đơn nhiều dòng. Tổng/thành tiền nguồn không khớp thì giữ cả đơn để đối chiếu.

## Trạng thái và thanh toán

| Nhãn CRM | Mã nội bộ |
|---|---|
| Đơn mới tạo | pending |
| Chờ xử lý | on-hold |
| Đang xử lý | processing |
| Hoàn thành | completed |
| Hủy | cancelled |
| Đã hoàn tiền | refunded |
| Thanh toán thất bại | failed |

Thu tiền theo nguồn được tích thì đơn Hoàn thành theo quy ước vận hành đã chốt, trừ trạng thái Hủy/Hoàn tiền được giữ. Không tự đánh dấu giao/nhận hàng hoặc bịa ngày/phương thức thu tiền.

**Ghi nhận thu/hoàn tiền** dùng số tiền, ngày thực tế, tiền mặt/chuyển khoản/đơn vị vận chuyển đã chuyển tiền và tham chiếu. Có thể ghi nhiều lần. Mã sự kiện chống gửi lặp cùng giao dịch; không ghi COD thành hai lần thu. Không hoàn quá số tiền thực nhận đã ghi nhận. Nút này chỉ lưu sổ giao dịch CRM, không thực hiện giao dịch ngân hàng.

Thống kê Thực nhận có giao dịch chỉ cộng các bản ghi này, không suy số tiền từ checkbox Thu tiền.

## Bảo vệ dữ liệu

- Đơn đã sửa trong CRM được giữ riêng khi nhập lại, ghi rõ trong bản xem trước. Muốn dùng nguồn lại, chọn **Cho nguồn cập nhật ở lần nhập sau** và xem trước lại.
- Hủy/Hoàn tiền được bảo vệ kể cả khi bỏ giữ chỉnh sửa.
- Bản xem trước thuộc người tạo, hết hạn sau 60 phút và áp dụng một lần. Đơn/cấu hình đổi sau xem trước thì phải đọc lại.
- Không ghi đè mã đơn đã thuộc nguồn khác. Không tự tạo sản phẩm hoặc tự chọn biến thể gần giống khi SKU chưa khớp; giữ mô tả và lưu ý ngay trong đơn.
- Tên khách thiếu thì dùng SĐT 1, thiếu cả hai dùng Mã đơn; số điện thoại thiếu để trống. Không tự tạo khách chung từ dữ liệu trống.
- Nhân viên chỉ xem dùng quyền xem CRM; lưu đơn/giao dịch dùng quyền sửa; nhập dùng quyền nhập; tạo nguồn dùng quyền cài đặt.

## Phạm vi bản thử

- Đọc bảng chuẩn `09/26 Form`, chưa đọc trực tiếp tab gốc `09/26` có ngày theo nhóm. Có nút tải mẫu Excel đơn hàng cho file mới.
- Chưa nhận/đẩy đơn WooCommerce, webhook, API Viettel Post, tồn theo đơn, công sale, hóa đơn hoặc báo cáo lợi nhuận.
- Nguồn Google Sheets đơn hiện đọc CSV công khai theo thao tác tay; chưa Service Account hoặc lịch tự chạy cho đơn. Dùng Excel cho nguồn riêng tư.
- Danh sách tải tối đa 2.000 đơn và hiển thị tối đa 300 kết quả sau lọc. Khi vượt ngưỡng, giao diện ghi rõ phạm vi thống kê; cần phân trang máy chủ trước khi vận hành quy mô lớn.
- Có thể rollback mã plugin về bản trước; dữ liệu hai bảng đơn mới vẫn giữ trong database, không bị xóa khi tắt plugin.

## Kiểm thử

Đã chạy trên WordPress thử nghiệm cục bộ với SQLite: hồi quy sản phẩm và quyền truy cập; parser dữ liệu thật tháng 9; tính tổng/chiết khấu; nhập lại không trùng; giữ chỉnh CRM; chặn khác nguồn và bản xem trước cũ; giao dịch tiền chống ghi lặp; không tác động bảng sản phẩm/kho/Woo. Kiểm thử giao diện bằng DOM cho thêm dòng, lấy SKU, chiết khấu hai chiều, xác nhận áp dụng, gửi biểu mẫu và escape dữ liệu nguồn.

Khóa hàng/transaction dùng SQL MySQL khi chạy trên hosting WordPress. Chưa nghiệm thu tải đồng thời trên MySQL production hoặc kết nối Google riêng tư. Gói phát hành không chứa dữ liệu khách hàng của file kiểm thử.
