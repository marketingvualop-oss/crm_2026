=== Vua Lốp CRM ===
Contributors: vualop
Tags: crm, inventory, tires, google-sheets, woocommerce
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.4.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

V1.4.0: Xem docs/V1.4.0.md trước khi đồng bộ. Vessa Navy · Sản phẩm — bảng đơn đầy đủ, sửa nhanh và xem nhanh dạng panel bên phải.

== Cài đặt và chuyển từ các bản trước ==
1. Sao lưu cơ sở dữ liệu và plugin đang dùng.
2. WordPress > Plugin > Thêm mới > Tải plugin lên > chọn vualop-crm-1.4.1.zip > thay thế plugin hiện tại. Giữ thư mục vualop-crm.
3. Mở CRM và kiểm tra V1.3.5. Không cần gỡ hoặc xóa dữ liệu.
4. Nâng cấp gộp khai báo Nguồn khách vào Nguồn chốt; các đơn cũ ưu tiên Page/kênh đã có, nếu trống lấy Nguồn khách. File cũ vẫn đọc được.
5. Mở lại bản xem trước import sau nâng cấp nếu cấu hình đã thay đổi.

== Thay đổi V1.3.2 ==
Danh sách và thẻ, lọc nhiều tiêu chí, sửa nhanh, báo giá, tạo đơn từ lựa chọn. Xem docs/V1.3.2.md.

== Thay đổi V1.3.0 ==
* Hệ giao diện Soft Modern: nền trung tính pha xanh nhẹ, menu sáng, thẻ trắng bo góc, bóng mềm và nút đồng bộ. Giữ màu xanh dương cho thao tác chính.
* Bảng đơn giữ một đơn một dòng, ba cột ghim, đầu bảng cố định, dải màu theo ngày, sửa nhanh và chọn cột.
* Thanh trạng thái có chấm màu và trạng thái được chọn rõ hơn; bảo toàn màu tùy chỉnh của nguồn chốt, người chốt và vận chuyển.
* Xem nhanh mở panel bên phải, chia Khách hàng, Vận chuyển, Thu tiền, Sản phẩm, Lưu ý và Lịch sử đơn. Đầu panel và nút thao tác luôn ở ngoài vùng cuộn nội dung.
* Dùng lại nhật ký đơn hiện có, tải khi mở Lịch sử. Đóng bằng Escape và trả focus về nút Xem nhanh.
* Không đổi schema, nghiệp vụ tiền/kho, dữ liệu, API vận chuyển hoặc mẫu phiếu in. Bản này không khắc phục hay xác nhận kết nối tạo vận đơn Viettel Post.

== Thay đổi V1.2.9 ==
* Đơn chờ xác minh hiển thị thông tin chẩn đoán an toàn cho lần gửi mới (HTTP, mã API nếu có, nhóm lỗi). Không lưu hoặc hiện phản hồi thô.
* Quản trị viên có thể gắn mã vận đơn đã tìm thấy, hoặc ghi nhận xác nhận của Viettel Post rằng vận đơn chưa được tạo để mở lại báo cước. Mở lại không gửi tự động.
* Khi tạo lại, CRM giữ mã tham chiếu của lần trước và yêu cầu kiểm tra trùng. Đơn 1.2.8 đang chờ xác minh được giữ nguyên; không thể phục hồi phản hồi cũ mà bản trước không lưu.

== Thay đổi V1.2.8 ==
* Vào Vận chuyển > dòng Viettel Post > Kết nối API để xác thực token, đọc danh sách kho và bật cho đơn thật hoặc thử.
* Đơn đã tạo hoặc nhập trước khi bật vẫn có thể gửi nếu ở Đơn mới / Chưa xử lý / Chờ xử lý, đã lưu hãng Viettel Post và chưa có vận đơn hay tiến độ giao hàng. Không tự gửi.
* Hiện lý do chưa thể tạo vận đơn ngay trong cột Vận chuyển. Đơn đủ điều kiện vẫn cần nhập thông số kiện, xem cước và xác nhận.
* Giữ cấu hình và mã vận đơn đã lưu khi nâng cấp. Không gửi trùng: sau một lần gửi chưa rõ kết quả phải đối chiếu mã; không gửi lại tự động.

== Thay đổi V1.2.7 ==
* Vận chuyển > Kết nối Viettel Post: bật môi trường Development trước, dùng token Partner Development, đọc kho và chọn kho gửi.
* Sau khi bật, tạo một đơn CRM mới và lưu đơn với Vận chuyển = Viettel Post. Mở Tạo vận đơn, nhập trọng lượng gram/kích thước cm, xác nhận kiện lốp đã đóng, xem cước rồi chọn dịch vụ và xác nhận.
* Bản này gửi từng vận đơn, lưu mã và cước hãng bên cạnh đơn. Không cập nhật tiền thực nhận, không tự gửi đơn đã nhập file hoặc đơn có trước mốc, chưa đồng bộ hành trình/webhook.
* Nếu hãng chưa trả kết quả, mã tham chiếu và trạng thái Chờ xác minh được giữ. Kiểm tra Viettel Post trước khi gắn mã đã có bằng Đối chiếu mã; CRM không gửi lại tự động.
* Production dùng kết nối thật đã xác thực và yêu cầu xác nhận riêng. Tắt rồi bật lại hoặc đổi môi trường đặt mốc mới; ký hiệu Thử chỉ dùng cho Development.

== Thay đổi V1.2.6 ==
* Vận chuyển > Kết nối Viettel Post: quản trị viên dán token từ Cấu hình tài khoản Viettel Post, sau đó chọn Xác thực và lưu token.
* CRM gọi API LoginVTP qua máy chủ, chỉ lưu token sau khi xác thực thành công. Có thể kiểm tra lại, thay token hoặc ngắt kết nối.
* Đơn hàng > Cách kết nối Viettel Post: hướng dẫn thiết lập tài khoản, chọn hãng vận chuyển và nhập mã vận đơn thủ công. Chưa tạo vận đơn, tính cước hay đồng bộ trạng thái.
* Bảng đơn: Khách hàng rộng 270px, địa chỉ 13px, SKU ẩn ở bảng, nút Edit ngang tên sản phẩm.
* Nhãn Thu tiền mở dropdown để xác nhận, đổi cách nhận hoặc ghi từng khoản thực nhận; giao dịch thu một phần không đổi tiến độ xử lý đơn.
* Tìm kiếm bỏ dấu, cho đổi thứ tự từ khóa và chuẩn hóa dấu trong mã/size ở Sản phẩm, Đơn hàng, Khách hàng và hộp chọn sản phẩm.
* Có thể đề xuất sản phẩm chưa có khi chốt đơn; vào Sản phẩm > Chờ duyệt để duyệt, ghép SKU hoặc từ chối. CRM tự tạo bảng đề xuất khi cập nhật; giữ nguyên các dòng đơn đã lưu.

== Thay đổi V1.2.5 ==
* Giữ bố cục trang Đơn hàng; tăng độ rõ của dải trạng thái và nhóm nút thao tác.
* Lịch lọc làm nổi ngày hôm nay theo giờ Việt Nam, không cho chọn ngày tương lai và bỏ lịch sử dùng gần đây.
* Nút Nhặt hàng xuất hiện ở Chờ xử lý, hiển thị các dòng sản phẩm theo từng mã đơn trong bộ lọc hiện tại (qua các trang đã tải). Có sao chép danh sách; thao tác không cập nhật trạng thái hoặc tồn kho.

== Thay đổi V1.2.4 ==
* CRM dùng Google Sans qua Google Fonts với font hệ thống dự phòng. Cân lại chữ ở bảng đơn và bộ lọc.
* Xem trước, in và lưu PDF dùng Inter đóng gói trong plugin, hỗ trợ tiếng Việt. Giữ khổ giấy và cỡ chữ mẫu đã lưu.

== Thay đổi V1.2.3 ==
* Xem nhanh: phần thu tiền và giao dịch hiển thị chữ đen 16 px. Đã thu tiền có nền xanh lá, Chưa thu có nền cam.
* Menu Cửa hàng: quản trị viên cài tên đơn vị, người liên hệ, số điện thoại và logo từ thư viện ảnh WordPress.
* In đơn PDF: mặc định lấy thông tin cửa hàng; có thể ghi đè riêng trong mẫu, thay logo và chỉnh chiều rộng/cao khung logo theo mm. Ảnh giữ tỷ lệ.
* Ngày đơn nằm sát đáy phiếu 100 x 150 mm. Trình duyệt hỗ trợ chân trang theo từng trang (như Chrome/Edge mới) giữ ngày đúng đơn khi in nhiều trang hoặc nhiều đơn.
* Giữ mẫu in và dữ liệu đơn cũ, không đổi cấu trúc bảng cơ sở dữ liệu.

== Thay đổi V1.2.2 ==
* Bỏ phần giới thiệu dư ở đầu CRM; đưa Tải lại và lối tắt sản phẩm lên thanh trên.
* Thống nhất trạng thái thu tiền, thêm cách nhận tiền và bộ lọc theo cách nhận. Không tạo giao dịch khi chỉ khai báo cách nhận.
* Mẫu COPY bàn giao ghi từng mặt hàng, phí giao hàng một lần, tổng đơn và lưu ý khi có.
* Phiếu 100 x 150 mm tách địa chỉ và Tỉnh/TP. Cho bật/tắt giá khi xem trước, in hoặc lưu PDF từ hộp thoại in. Lưu ý giao hàng là trường riêng, không in ghi chú nội bộ.
* Giữ dải màu theo ngày từ V1.2.1; không đổi cấu trúc bảng cơ sở dữ liệu. Chưa kết nối Viettel Post.

== Thay đổi V1.2.1 ==
* Dải xanh dương/cam đất luân phiên theo ngày trong danh sách đơn.
* Có vạch nhẹ khi sang ngày mới; cụm cùng ngày giữ màu khi qua trang.

== Thay đổi V1.2.0 ==
* Không gian CRM toàn màn hình, ẩn menu và admin bar WordPress trong CRM.
* Khung danh sách đơn cao 100dvh; cố định công cụ, đầu cột, phân trang và ghim ba cột đầu.
* Thanh trạng thái/công cụ chung hàng, thao tác hàng loạt có hàng riêng.
* Icon xem nhanh/copy/in trong ô mã đơn, bỏ cột Thao tác.
* Sidebar thu gọn thành icon, nhớ lựa chọn; tài khoản có liên kết về WordPress.
* Giữ nguyên cấu trúc cơ sở dữ liệu.

== Thay đổi V1.1.9 ==
* Ghim ba cột Đơn / Ngày, Khách hàng, Sản phẩm bằng kích thước thực tế.
* Gộp sửa sản phẩm vào một popup; bỏ bút chì riêng SL và giá.
* Chọn cột đầy đủ, khóa ba cột ghim, nhớ tùy chọn theo trình duyệt.
* Cân chỉnh bề rộng bảng, vùng cuộn, và menu Import đơn hàng.

== Thay đổi V1.1.8 ==
* Ghim tiêu đề, ô chọn và mã đơn. Xem mọi mặt hàng trên cùng một đơn.
* Sửa nhanh ngày, số lượng, giá bán và phí ship. Lọc riêng vận chuyển và thu tiền.
* Chi tiết đơn có lịch sử từ nhật ký CRM. Không đổi cấu trúc cơ sở dữ liệu.

== Thay đổi V1.1.1 ==
- Một Nguồn chốt trên bảng đơn, popup và menu khai báo. Mẫu nhập mới dùng một cột Nguồn chốt.
- Đơn mới nhất theo ngày lên trước; bấm bút chì để sửa nhanh ngày, SL và giá bán, rồi Lưu thay đổi.
- In phiếu chỉ hiển thị thông tin in; nhãn Đã in sau xác nhận. Thông tin bảo vệ nguồn nằm trong chi tiết đơn.
- Màu từng lựa chọn của vận chuyển, nguồn, người chốt; dropdown gọn theo giá trị đang chọn.
- Thẻ thống kê Tổng quan và Sản phẩm nằm trên một hàng, cuộn ngang trên màn hình hẹp.

== Giao diện ==
- Tổng quan toàn CRM: tổng số sản phẩm, nguồn đang dùng, website đã cấu hình, lần kiểm tra API, Cần chú ý, việc cần xử lý và hoạt động gần đây.
- Sản phẩm: sáu thẻ thống kê, danh sách, tìm SKU/tên/size/gai, lọc thương hiệu/danh mục/kho/thiếu giá/nguồn chính, gán hàng loạt, xuất CSV và đồng bộ nhanh.
- Bấm thẻ thống kê lọc bảng; thống kê theo phạm vi sản phẩm đang tải. Nếu vượt 5.000 dòng, ghi rõ phạm vi và tổng số trong CRM.
- WooCommerce: chọn website, xem lần kiểm tra API, tìm/lọc/chọn sản phẩm ngay tại trang và đưa vào cùng cơ chế danh sách đồng bộ.
- Checkbox có tích trắng/nền xanh, chọn một phần/toàn trang, nền hàng đã chọn và focus bàn phím. Chọn tất cả chỉ chọn trang hiện tại.
- Giữ lựa chọn qua lọc/phân trang; hiển thị số đã chọn ngoài trang/bộ lọc; bỏ từng dòng hoặc xóa toàn bộ. Sản phẩm không còn trong dữ liệu đã tải sau refresh được bỏ khỏi lựa chọn.
- Đổi website giữ SKU đã chọn nhưng xóa dữ liệu đối chiếu/ID nhập tay; phải xem trước lại website mới.
- Chưa có doanh số/đơn hàng giả trên Tổng quan. Đơn hàng đã bổ sung ở V0.0.6; đồng bộ đơn WooCommerce, API COD và công sale vẫn để giai đoạn sau.

== Sản phẩm, danh mục và nguồn ==
- SKU duy nhất toàn CRM. Danh mục và thương hiệu phẳng, ID cố định, thêm/sửa/ngừng sử dụng, mã hãng gợi ý SKU. Đổi tên hãng không đổi SKU, vẫn nhận tên nguồn cũ qua tên đối chiếu.
- Ứng dụng tham khảo là văn bản riêng với Ghi chú nội bộ. Nhận cả Xe sử dụng tham khảo và Xe tham khảo, có Chỉnh riêng/Dùng lại nguồn.
- Giá Đại Lý và Giá Freeship độc lập; Giá Freeship là giá bán lẻ cuối cùng. Hai giá hiện vẫn dùng chung một cờ Chỉnh riêng.
- Còn hàng chưa rõ số lượng: qty trống. Hết hàng: 0. Biết lượng: đúng số nguyên thực tế. Không tạo số tồn giả.
- Cân nặng/kích thước Auto kế thừa bộ tính Shopee 1.3.0 của Vua Lốp; sửa giá trị chuyển sang Số liệu thực tế. Auto không tính size thiếu tỷ lệ hông. Số đo thực tế được giữ khi nhập nguồn.
- Mỗi sản phẩm có nguồn chính. Nguồn khác không tự ghi đè hoặc thay bộ nhớ nguồn; chỉ bổ sung ứng dụng/ghi chú nếu được cấp quyền. Cho phép một lần chọn theo SKU/trường, không bỏ Chỉnh riêng hoặc đổi nguồn chính.
- Nguồn Google Sheets/file có ID cố định; cấu hình tên, tab, mặc định danh mục/hãng, quyền bổ sung và trạng thái. Tạm ngưng không xóa sản phẩm. Tên file không quyết định quyền cập nhật.
- Google định danh bằng spreadsheet ID + GID, đọc CSV công khai hoặc Service Account readonly, không ghi ngược nguồn và không tự chạy lịch.
- Khi nâng cấp từ bản chưa gán nguồn chính: đối chiếu đúng nhóm SKU rồi gán có xác nhận, không tự tin cậy file vừa nhập gần nhất.

== Nhập Excel/CSV và Cần chú ý ==
- Mẫu .xlsx thật tại examples/Vua-Lop-CRM-Mau-nhap-san-pham.xlsx gồm San_pham và Huong_dan. Có Danh mục sản phẩm, Ứng dụng tham khảo, Ghi chú riêng. Xóa/thay dòng minh họa trước khi nhập.
- Hỗ trợ .xlsx, .xls, .csv; 5 MB/file, tối đa 5.000 dòng, dữ liệu nguồn/JSON 8 MB. Chọn tab, tìm hàng SKU trong 30 dòng đầu, bỏ dòng phân nhóm.
- Đọc nguồn > xem trước > xác nhận > áp dụng. Tải lại chỉ tải dữ liệu CRM; sửa Sheet phải đọc lại nguồn rồi áp dụng.
- Giá thiếu/0/âm/chữ/sai bỏ từng ô, không thành 0 hoặc xóa giá cũ. SKU thiếu/sai/trùng giữ cả nhóm, dòng tốt khác vẫn nhập. Không xóa sản phẩm vắng khỏi nguồn.
- Kho sai/mâu thuẫn giữ nhóm kho cũ; mới chưa rõ thì Chưa xác định. Ô kỹ thuật/ứng dụng trống giữ dữ liệu hiện có.
- Tên danh mục/hãng mới phải xác nhận tạo trong preview. Cấu hình nguồn/danh mục hoặc sản phẩm thay đổi sau preview thì đọc lại. Preview 60 phút, thuộc người tạo, chỉ áp dụng một lần.
- Cần chú ý lưu lâu dài; nhận diện theo ID nguồn/SKU/trường, có lọc và đánh dấu kiểm tra; nhập hợp lệ sau đó khắc phục đúng trường. Mục cũ 0.1.1 theo nhãn không tự gộp sang ID mới.
- Tối đa 1.000 mục chú ý, 100 audit gần nhất tải vào UI; DB vẫn giữ dữ liệu khác.

== WooCommerce ==
- Nhiều website HTTPS, REST API gốc, Consumer Key/Secret Read/Write. Nhập khóa trực tiếp trong CRM; mã hóa trên máy chủ, không trả lại hoặc ghi khóa vào audit.
- Sản phẩm > chọn dòng > website > Danh sách đồng bộ; hoặc tìm/chọn ngay tại WooCommerce. Tối đa 10 sản phẩm mỗi đợt, từng yêu cầu xử lý một sản phẩm.
- Chưa có SKU khớp: xem trước Tạo mới rồi tạo sản phẩm simple từ CRM khi xác nhận. Có SKU khớp/ID liên kết: cập nhật giá/kho được phép, giữ tiêu đề/mô tả/slug/ảnh/SEO đã chỉnh riêng.
- Mặc định tạo nháp; cấu hình từng website có Đăng ngay khi đủ giá/kho. Thiếu giá bán, kho chưa rõ hoặc tắt xuất giá/kho giữ nháp; không tạo giá 0 hoặc tồn giả.
- Tạo mới gửi tên, SKU, giá/kho, thuộc tính kỹ thuật/Ứng dụng tham khảo đang có. Danh mục dùng ánh xạ ID tùy chọn; hãng là thuộc tính tham khảo, chưa ánh xạ taxonomy của plugin thương hiệu.
- Đọc đơn vị website trước khi gửi cân nặng/kích thước, đổi từ kg/cm của CRM. Không xác minh được đơn vị hoặc danh mục thì bỏ riêng trường và báo trong preview.
- Ghi chú nội bộ, Giá Đại Lý, khóa và thông tin quản trị không đưa vào mô tả công khai. Chưa có ảnh/nội dung thì không tự bịa hoặc lấy ảnh khác.
- Sản phẩm cũ SKU trống: nhập ID website tại dòng đã chọn, xem trước gán SKU và liên kết; không ghép theo tên/size. SKU trùng/biến thể/loại khác simple được giữ để xử lý riêng.
- Liên kết riêng theo từng website/sản phẩm/SKU/ID WooCommerce. ID đã liên kết bị xóa hoặc đổi mã sẽ chặn để kiểm tra, không tự tạo bản sao.
- Giá Freeship hợp lệ ghi regular_price. Website có sale_price thì bỏ giá và báo; không xóa khuyến mại. Chỉ gửi giá VND sang website dùng VND.
- Còn hàng không rõ lượng -> manage_stock=false; hết hàng -> 0; lượng cụ thể -> đúng số. Khi gửi kho đặt backorders=no. Không sửa giá/kho website ở những trường bị bỏ qua.
- Giá Freeship không tự sửa phí ship/thuế/khuyến mại trên website. Kiểm tra sản phẩm và giỏ hàng sau lần thử đầu.
- Preview 15 phút, có xác nhận, kiểm tra phiên bản CRM/website/cấu hình. Không gửi lại batch đã dùng. Khóa liên kết ngắn để tránh hai lượt đồng bộ cùng sản phẩm.
- Timeout sau gửi: Chưa rõ kết quả, không tự lặp POST. Sau ít nhất 5 phút, Đối chiếu lần tạo trước: nếu thấy SKU thì liên kết ID; nếu chưa thấy thì mới mở quyền lập preview mới. Chưa có rollback xuyên hai website.
- Có audit bắt đầu/gửi/kết quả/đối chiếu, không ghi khóa bí mật. Xem docs/WOOCOMMERCE.md.
- Chưa kéo đơn website về CRM hoặc khóa tồn xuyên hệ thống. Website phát sinh đơn có thể làm tồn thay đổi; đối chiếu số lượng trước khi ghi từ CRM.

== Nguồn KUMHO ==
ID: 11h9p9BmrSbxUcwUiCc51oonwrVox1j4aTxm0iChzviE
GID: 796936910
Tab: KUMHO Full 08_2026
Không dùng KUMHO_SYNC đồng thời làm nguồn chính. Mẫu cấu hình không chứa khóa hoặc dữ liệu kinh doanh nạp sẵn.
KUM-23555R19-KL33 thiếu giá vẫn nhập thông tin và đưa giá vào Cần chú ý.
Google riêng tư: bật Sheets API, tạo Service Account và chia sẻ quyền Viewer; khóa mã hóa AES-256-GCM theo WordPress auth salt. Đổi salts cần nhập lại khóa Google và WooCommerce.

== Dữ liệu và phân quyền ==
Administrator: cấu hình nguồn/website/khóa, xem, sửa và nhập.
Vua Lốp Quản lý: xem, sửa, nhập, chú ý và đồng bộ website đã cấu hình.
Vua Lốp Nhân viên: chỉ xem và xuất, không ghi/nhập/đồng bộ.
REST yêu cầu đăng nhập, capabilities và nonce WordPress trong giao diện.
5 bảng InnoDB: prefix_vlcrm_products, audit, imports, attention, woo_links.
Danh mục/nguồn tại option vlcrm_catalog_sources; kết nối tại vlcrm_woo, khóa mã hóa. Không tạo mật khẩu mặc định.
Môi trường kiểm thử và giới hạn xem docs/KIEM-THU.md. Chưa cài hoặc xác minh kết nối trên hosting người dùng trong quá trình phát triển.

== Changelog ==

= 1.4.4 =
* Làm lại dòng đơn hàng thành thẻ liền khối xuyên qua các cột ghim.
* Bỏ lối tắt Nhập sản phẩm khỏi menu sản phẩm; giữ chức năng nhập.


= 1.4.3 =
* Tách dòng đơn và sản phẩm thành thẻ; thêm nhóm vận chuyển và nhãn sidebar thu gọn.
* In các đơn chưa in hoặc cần in lại từ lựa chọn trong bộ lọc.


= 1.4.2 =
* Cập nhật tổng số lượng và tiền hàng ngay khi sửa trong popup.
* Lọc theo trạng thái in, cải thiện cỡ chữ và phân tách dòng trên hai bảng.
* Hiển thị sẵn số điện thoại thứ hai và làm rõ nhà vận chuyển trên phiếu in.

= 0.0.5 =
- Đổi cách đánh số bản thử về V0; V1 dành cho bản phát hành chính thức.
- Tách Tổng quan CRM; Sản phẩm có thống kê và danh sách đầy đủ.
- Danh sách đồng bộ dùng chung tại Sản phẩm/WooCommerce, tìm/lọc/chọn ngay tại cả hai trang.
- Tạo mới sản phẩm WooCommerce khi chưa có SKU, lưu liên kết riêng từng website; gán SKU cho sản phẩm cũ theo ID có xem trước.
- Cấu hình nháp/đăng ngay, dữ liệu kỹ thuật/danh mục/số đo khi tạo; giữ SEO sau tạo.
- Chống gửi trùng, giữ lần tạo chưa rõ kết quả và đối chiếu trước khi cho thử lại.
- Schema nội bộ độc lập số phát hành, giữ dữ liệu khi chuyển từ các bản đặt nhầm tên V1.

= Các tên trước đã đặt nhầm =
1.0.4: vá checkbox và trạng thái chọn toàn trang/một phần.
1.0.3: kết nối WooCommerce chủ động giá/kho theo SKU.
1.0.2: danh mục, thương hiệu, ứng dụng, nhiều nguồn và chống cập nhật chồng.
0.1.1: nhập thiếu giá, Cần chú ý, mẫu .xlsx, sửa dbDelta.
0.1.0: bản đầu sản phẩm, bảng giá, Auto/Thực tế và phân quyền.


== V0.0.6 — Đơn hàng ==
* Thêm trang Đơn hàng: tìm/lọc, chi tiết, tạo/sửa đơn nhiều dòng SKU.
* Nguồn Đơn hàng riêng: nhập XLSX/XLS/CSV hoặc đọc Google Sheets CSV công khai.
* Bộ đọc chuẩn 09/26 Form: gộp theo Mã đơn, định danh Mã dòng, phí cấp đơn một lần.
* Giá bán giao dịch, giá tham chiếu chụp tại lúc tạo dòng mới, chiết khấu không trừ hai lần.
* Xem trước/ap dụng có phiên bản, nguồn cố định, bảo vệ chỉnh riêng và Hủy/Hoàn tiền.
* Giao dịch thu/hoàn có số tiền/ngày/phương thức, chống ghi trùng theo mã sự kiện.
* Nhập lịch sử không trừ tồn, không gửi WooCommerce/email, không tạo sản phẩm từ SKU chưa khớp.
* File cũ 09/26 ngày theo nhóm: dùng tab chuẩn 09/26 Form; chưa hỗ trợ đọc thẳng bố cục cũ.
* Google Sheets riêng tư: tải Excel và chọn cùng nguồn Đơn hàng để nhập.
* Không tự nhập đơn khi kích hoạt/nâng cấp. Người dùng xem trước và xác nhận trong tab Đơn hàng.

== V0.0.7 — Sửa tab Đơn hàng ==
Nhận cấu hình quyền khi khởi tạo thay vì lúc tải dependency trước cấu hình WordPress. Giữ nguyên schema và dữ liệu.

== V0.0.8 ==
Bảng đơn theo dòng sản phẩm, sửa trực tiếp, lọc và thao tác hàng loạt. Menu Import đơn hàng và Khách hàng riêng. Hồ sơ khách độc lập với địa chỉ nhận trên đơn. Sửa CSV Việt Nam. Hướng dẫn docs/DON-HANG-V008.md.

== V0.0.9 ==
Dropdown và menu khai báo Vận chuyển / Nguồn chốt / Người chốt; ánh xạ tên nguồn khi nhập/lưu. Popup xem nhanh và màn hình sửa đơn riêng. Trạng thái đơn trong cột Vận chuyển. Chữ lớn hơn, cột gọn hơn, thu gọn menu WordPress. Bộ lọc khoảng ngày hai lịch, mốc nhanh và các khoảng gần đây. Xem docs/DON-HANG-V009.md.

== V1.0.0 ==
Popup tạo đơn; chọn tên sản phẩm tự lấy SKU/giá; menu Đơn hàng thu gọn; cột vận chuyển gọn một trạng thái; sửa checkbox. Khởi tạo khách/khai báo chính thức từ đơn đang lưu có đối chiếu, xác nhận và chống trùng. Thêm vai trò Vua Lốp · Chốt đơn riêng. Xem docs/V1.0.0-VAN-HANH.md.

== V1.1.0 ==
Một đơn một dòng, popup chọn nhiều sản phẩm có tìm/lọc, giá bán thực tế với giá gốc gạch ngang. Nguồn khách/Nhãn, hồ sơ vận chuyển và màu nhãn. Lưu nháp máy chủ, chống lưu lặp, tìm khách/mua lại, nhân bản, Đơn của tôi. Sao chép và in100x150 có xác nhận Đã in/Cần in lại. Xem docs/V1.1.0-HUONG-DAN.md.

== V1.1.1 ==
Gộp Nguồn khách/Nguồn chốt, ngày mới nhất trước, bút chì sửa nhanh, tách thông tin in khỏi khóa nguồn, nhãn màu gọn và KPI một hàng. Xem docs/V1.1.1-HUONG-DAN.md.

== V1.1.2 ==
Gộp Call/Zalo, Call Zalo và Điện thoại/Zalo thành một nguồn đơn; áp dụng khi đọc đơn cũ, nhập và lưu đơn.

== V1.1.3 ==
Menu theo nhóm, báo cáo đơn và thực thu, giao diện đơn gọn, thiết kế mẫu in 100 × 150 mm. Chọn Lưu dưới dạng PDF trong hộp thoại in.

== V1.1.4 ==
Ghim menu bên trái trên máy tính; nút 📌 bật/tắt và ghi nhớ lựa chọn trên trình duyệt.

== V1.1.5 ==
Menu trái luôn hiển thị khi cuộn nội dung trên máy tính. Bỏ nút ghim.

== V1.1.6 ==
Bảng đơn Gọn/Chi tiết, ngăn sửa bên phải, tab công việc và thao tác theo đơn đã chọn.

== V1.1.7 ==
Phân biệt lỗi kết nối, phiên hết hạn và lỗi làm mới sau khi lưu đơn thành công.

== 1.3.5 ==
Bộ lọc đa chọn, lưu bộ lọc và cải tiến nhập liệu.

== 1.3.4 ==
Lọc toàn danh mục, nháp chờ duyệt, lịch sử sản phẩm và nhân bản.

== 1.3.3 ==
Bộ mẫu theo danh mục, lọc theo giá trị thực, xem trước bổ sung quy cách, khóa giá nhập và ánh xạ từng nguồn. Hướng dẫn: docs/V1.3.3.md.
