# WooCommerce trong CRM V0.0.5

## Kết nối

1. Trên website bán hàng: WooCommerce → Cài đặt → Nâng cao → REST API → Thêm khóa. Chọn tài khoản có quyền quản lý WooCommerce, quyền Read/Write.
2. Cài gói vualop-crm-0.0.5.zip thay thế bản CRM hiện tại. Tên V1 trước đó là cách đánh số nhầm, không phải bản phát hành chính thức; số bản mới thấp hơn không làm hạ cấp DB.
3. CRM → WooCommerce → Thêm website. Nhập tên, URL HTTPS chuẩn (ví dụ https://vualop.com.vn), Consumer Key và Secret trực tiếp tại đây, không gửi khóa qua hội thoại.
4. Chọn gửi Giá Freeship/kho, chế độ tạo mới Bản nháp hoặc Đăng ngay khi đủ dữ liệu; mặc định Bản nháp. Có thể ánh xạ mỗi danh mục CRM vào ID danh mục WooCommerce đã tồn tại trên đúng website.
5. Lưu rồi Kiểm tra kết nối. Đây là phép đọc API và tiền tệ VND, không thử ghi vào sản phẩm. Khóa Read-only có thể đọc được nhưng không đủ để đồng bộ.

Nếu 401/403 kiểm tra quyền, khóa và firewall. Nếu website redirect, dùng đúng URL HTTPS chuẩn; không chuyển tiếp Authorization qua redirect. Đổi WordPress salts phải nhập lại khóa đã mã hóa.

Nguồn API: https://woocommerce.com/document/woocommerce-rest-api/
Trường sản phẩm: https://developer.woocommerce.com/docs/apis/rest-api/v3/products/

## Chọn và gửi sản phẩm

- Tại Sản phẩm: tìm/lọc, tích chọn, chọn website và mở Danh sách đồng bộ.
- Hoặc tại WooCommerce: chọn website, dùng danh sách sản phẩm ngay trên trang, tìm/lọc/tích chọn.
- Hai điểm vào dùng cùng queue, có bỏ từng dòng/xóa toàn bộ. Chọn tất cả chỉ áp dụng trang hiện tại. Hiển thị số đã chọn ngoài trang/bộ lọc.
- Tối đa 10 sản phẩm mỗi đợt. Bấm Đối chiếu và xem trước; xem Tạo mới/Cập nhật/Cần chú ý, giá/kho cũ → mới, website và trạng thái xuất bản.
- Xác nhận rồi gửi. Xem kết quả từng SKU, ID website và Lịch sử.
- Đổi website giữ SKU nhưng xóa preview/ID nhập tay; phải đọc lại website mới. Sửa Sheet chỉ có hiệu lực sau khi đã áp dụng vào CRM, rồi đồng bộ WooCommerce.

## Khi chưa có SKU trên website

- Tự tạo sản phẩm simple từ CRM trong đợt đã xác nhận. Tên ban đầu theo CRM, SKU giữ đúng mã, Giá Freeship là giá bán lẻ. Mặc định nháp.
- Chế độ Đăng ngay chỉ áp dụng khi có giá hợp lệ, kho đã biết và cả giá/kho được bật gửi. Thiếu thông tin vẫn giữ nháp, không tự điền giá 0 hoặc tồn giả.
- Thuộc tính gồm thương hiệu, size, gai, PR, tải, tốc độ, xuất xứ, Ứng dụng tham khảo nếu có. Thương hiệu là thuộc tính tham khảo, chưa là taxonomy của plugin brand.
- Danh mục chỉ gửi theo ID đã ánh xạ/xác minh. Số đo dùng giá trị hiệu lực Auto/Thực tế, đổi từ kg/cm sang đơn vị website. Không đọc được đơn vị thì bỏ số đo và báo trước khi gửi.
- Không xuất Ghi chú nội bộ hoặc Giá Đại Lý. CRM chưa có ảnh/SEO thì không tự bịa; bổ sung trên website sau khi tạo nháp.
- Nếu sản phẩm cũ đã có nhưng SKU trống, mở Liên kết sản phẩm cũ/SKU trống tại dòng chọn, nhập đúng ID website rồi xem trước. Hệ thống gán SKU khi xác nhận và giữ tên/nội dung cũ, không ghép chỉ theo tên hoặc size.

## Khi đã có SKU hoặc ID liên kết

- Lưu liên kết riêng CRM/sản phẩm/website/SKU/ID. Lần sau kiểm tra đúng liên kết và cập nhật giá/kho, giữ tiêu đề, mô tả, slug, ảnh, SEO, thuộc tính website.
- Liên kết mất ID hoặc SKU đã đổi: giữ để kiểm tra, không tự tạo bản khác. SKU trùng nhiều sản phẩm, biến thể hoặc loại khác simple: cần xử lý riêng.
- Không tự sửa giá khuyến mại; có sale_price thì bỏ giá và báo. Giá thiếu/0 không xóa giá website.
- Kho còn hàng chưa rõ lượng: tắt quản lý theo số lượng, không tạo kho giả. Hết hàng: số tồn 0. Có số lượng: gửi đúng. Nhóm kho gửi backorders=no.
- Trạng thái Chưa xác định bỏ cập nhật kho sản phẩm cũ. Sản phẩm mới chưa rõ kho giữ nháp và chưa cho bán. Sản phẩm CRM ngừng kinh doanh không tự tạo/ẩn/xóa website.
- Giá Freeship không tự tạo miễn ship hoặc thay thuế; cấu hình giỏ hàng vẫn thuộc website. Kiểm tra một sản phẩm/giỏ hàng thật trước khi mở rộng.

## Gửi trùng, timeout và tồn kho

- Preview 15 phút, thuộc người tạo, chỉ gửi một lần. Thay phiên bản CRM, cấu hình hoặc dữ liệu thì đọc lại.
- Kiểm tra lại SKU/phiên bản trước gửi; nếu SKU vừa xuất hiện sau preview Tạo mới, chặn và yêu cầu đối chiếu, không tự cập nhật một sản phẩm chưa được xem trước.
- Reservation theo website/sản phẩm giảm hai lượt ghi cùng sản phẩm. Không có transaction/khóa tồn chung với website bán hàng.
- Timeout có thể là chưa tạo hoặc đã tạo nhưng mất phản hồi. Không tự lặp POST. Sau ít nhất 5 phút chọn Đối chiếu lần tạo trước: nếu thấy SKU thì lưu ID; nếu chưa có thì mở quyền lập preview mới, không tự gửi lại.
- Nếu lượt bị dừng giữa chừng, xem lịch sử Gửi sang website chưa có Kết quả tương ứng, rồi đọc website để đối chiếu. Không có hoàn tác toàn đợt.
- Website vẫn có thể phát sinh đơn và trừ kho giữa hai bước kiểm tra/ghi. Chưa kéo đơn về CRM; kiểm tra tồn thực trước khi ghi lượng từ CRM.

## Phạm vi thử

Kiểm thử HTTP giả lập trong WordPress/PHP.wasm, DOM bằng JSDOM. Chưa có khóa thật hoặc thao tác trên hosting của người dùng. Chưa xử lý biến thể, chuyển một liên kết đã xác nhận sang ID khác, cập nhật thuộc tính/ảnh/SEO sau tạo, đơn hàng hoặc lịch tự chạy.
