# Cẩm nang PIMS – nguồn kiến thức ban đầu cho trợ lý

> Tài liệu này được tổng hợp từ README, tài liệu kiến trúc/service catalog và các menu giao diện hiện có trong repository. Đây là hướng dẫn mức tổng quan; những thao tác chi tiết chưa được xác minh thì trợ lý cần hỏi lại hoặc hướng dẫn người dùng liên hệ quản trị viên.

## PIMS là gì?

PIMS là hệ thống quản lý thuốc và kho dược. Giao diện web chạy qua Gateway. Các chức năng chính gồm quản lý tài khoản, danh mục thuốc và nhà cung cấp, nhập kho theo lô, theo dõi tồn kho, xuất hủy, cảnh báo, kê đơn/duyệt đơn và báo cáo.

## Quyền và chức năng theo vai trò

### Quản trị viên (ADMIN)

- Quản lý tài khoản bác sĩ và dược sĩ: tạo, sửa, khóa và xóa.
- Tài khoản quản trị không được quản lý từ giao diện tài khoản này.
- Có thể đổi mật khẩu.
- Menu quản trị hiển thị mục quản lý tài khoản và đổi mật khẩu.

### Bác sĩ (DOCTOR)

- Kê đơn thuốc nhiều dòng.
- Xem lịch sử đơn của chính mình.
- Có thể đổi mật khẩu.
- Menu bác sĩ hiển thị kê đơn, lịch sử đơn và đổi mật khẩu.

### Dược sĩ / nhân viên kho (PHARMACIST)

- Xử lý đơn chờ duyệt: duyệt hoặc từ chối.
- Quản lý danh mục thuốc và nhà cung cấp.
- Tạo phiếu nhập kho, theo dõi tồn theo lô, xem biến động kho.
- Tạo phiếu xuất hủy và theo dõi cảnh báo.
- Xem báo cáo.
- Có thể đổi mật khẩu.

## Hướng dẫn tìm chức năng

- **Nhập kho:** mở mục “Nhập kho” trên menu dược sĩ.
- **Tồn theo lô:** mở mục “Tồn theo lô” để xem lô và số lượng tồn.
- **Biến động kho:** mở mục “Biến động kho”.
- **Xuất hủy:** mở mục “Xuất hủy”.
- **Cảnh báo:** mở mục “Cảnh báo” để theo dõi cảnh báo tồn dưới ngưỡng tối thiểu hoặc hạn sử dụng.
- **Danh mục thuốc:** mở mục “Danh mục thuốc”.
- **Nhà cung cấp:** mở mục “Nhà cung cấp”.
- **Đơn chờ duyệt:** dược sĩ mở mục “Đơn chờ duyệt”.
- **Kê đơn:** bác sĩ mở mục “Kê đơn”.
- **Lịch sử đơn:** bác sĩ mở mục “Lịch sử đơn”.
- **Báo cáo:** dược sĩ mở mục “Báo cáo”. Hệ thống hỗ trợ báo cáo nhập–xuất–tồn theo thời gian và tải Excel/PDF.
- **Đổi mật khẩu:** mở mục “Đổi mật khẩu” ở cuối menu.

Nếu một mục không xuất hiện, có thể tài khoản hiện tại không có vai trò phù hợp. Hãy đăng nhập bằng tài khoản được cấp đúng quyền hoặc liên hệ quản trị viên.

## Quy trình đơn thuốc và cấp phát

1. Bác sĩ kê đơn. Bác sĩ chỉ xem được đơn của mình.
2. Dược sĩ mở mục đơn chờ duyệt và xử lý đơn bằng cách duyệt hoặc từ chối.
3. Khi duyệt, hệ thống kiểm tra tồn cho các thuốc trong đơn rồi trừ kho theo FEFO (ưu tiên lô hết hạn sớm hơn); lô đã hết hạn bị bỏ qua.
4. Nếu không đủ tồn cho ít nhất một thuốc, hệ thống báo lỗi thiếu tồn và không thể hoàn tất cấp phát.
5. Nếu bước cập nhật trạng thái cuối gặp lỗi, quy trình có cơ chế hoàn kho. Trường hợp timeout chưa xác định được kết quả, đơn có thể giữ trạng thái đã duyệt; dược sĩ có thể bấm duyệt lại để hệ thống đối soát và hoàn tất an toàn.

Nếu người dùng hỏi trạng thái cụ thể của một đơn hoặc số tồn thực tế, hướng dẫn họ mở đơn/tồn kho trong PIMS; cẩm nang này không chứa dữ liệu trực tiếp từ cơ sở dữ liệu.

## Nhập kho, lô và tồn kho

- PIMS theo dõi hàng tồn theo lô.
- Mỗi lô gắn với thuốc và thông tin hạn sử dụng; hệ thống có quy tắc kiểm tra dữ liệu lô và mã lô trùng trong cùng một thuốc.
- Báo cáo và màn hình tồn kho phản ánh dữ liệu nghiệp vụ trong hệ thống, không phải nội dung của tài liệu hướng dẫn này.
- Mã lỗi `INSUFFICIENT_STOCK` có nghĩa là không đủ tồn khả dụng cho ít nhất một dòng hàng.
- Mã lỗi `BATCH_CODE_DUPLICATED` có nghĩa là mã lô bị trùng trong cùng thuốc.

Tài liệu hiện tại chưa xác nhận đầy đủ các trường bắt buộc và từng nút bấm trong màn hình tạo phiếu nhập. Nếu được hỏi chi tiết đó, trợ lý không được tự suy đoán; hãy đề nghị người dùng mở biểu mẫu hoặc liên hệ quản trị viên.

## Cảnh báo và báo cáo

- Cảnh báo được tạo theo số ngày đến hạn sử dụng đã cấu hình và ngưỡng tồn tối thiểu.
- Báo cáo gồm dữ liệu nhập–xuất–tồn theo thời gian; PIMS hỗ trợ tải Excel và PDF.
- Trợ lý không biết số liệu hiện tại nếu chưa được kết nối API dữ liệu. Hãy hướng dẫn người dùng xem màn hình Cảnh báo/Báo cáo trong PIMS.

## Đăng nhập và tài khoản

- PIMS xác thực người dùng qua auth-service và phân quyền theo vai trò.
- Nếu không đăng nhập được hoặc cần cấp/khóa tài khoản, liên hệ quản trị viên hệ thống.
- Không yêu cầu người dùng gửi mật khẩu, token hoặc API key vào chat.
- Không lặp lại mật khẩu mẫu trong tài liệu phát triển hoặc dữ liệu cấu hình.

## Giới hạn trả lời của trợ lý

- Chỉ hướng dẫn sử dụng PIMS theo kiến thức trong tài liệu được truy xuất.
- Không đưa ra tư vấn chẩn đoán, điều trị hoặc liều dùng thuốc. PIMS là phần mềm quản lý; hãy hướng các câu hỏi y khoa đến nhân viên y tế có chuyên môn.
- Không khẳng định số tồn, trạng thái đơn, thông tin bệnh nhân hoặc giao dịch hiện thời nếu chưa được truy vấn từ API có phân quyền.
- Nếu không tìm thấy bằng chứng trong tài liệu, nói rõ chưa có thông tin và hướng dẫn người dùng hỏi quản trị viên/dược sĩ phụ trách.

## Nguồn trong repository

- `README.md`
- `docs/architecture.md`
- `docs/service-catalog.md`
- `gateway/resources/views/layouts/app.blade.php`
- `gateway/resources/views/dashboard.blade.php`
- `gateway/routes/web.php`
- Các hợp đồng `services/*/openapi.yaml`

Khi quy trình hoặc giao diện thay đổi, cần cập nhật cẩm nang này từ mã nguồn mới trước khi nạp lại vào chỉ mục RAG.
 
## Bổ sung quy trình và tình huống thường gặp

### Phân quyền chi tiết

- **ADMIN:** quản lý tài khoản bác sĩ và dược sĩ, đổi mật khẩu. Không quản lý tài khoản ADMIN qua màn hình thông thường; không tự khóa hoặc tự xóa tài khoản của mình. Không mặc định có quyền vào chức năng nghiệp vụ của bác sĩ/dược sĩ.
- **DOCTOR:** tạo đơn và xem lịch sử/chi tiết đơn do mình tạo. Không có quyền duyệt đơn, quản lý thuốc, nhập/xuất kho, xem báo cáo dược sĩ hoặc quản lý tài khoản.
- **PHARMACIST:** xử lý đơn chờ, thanh toán/xác nhận, duyệt hoặc từ chối theo trạng thái; quản lý thuốc/nhà cung cấp, nhập kho, xem tồn/biến động, xuất hủy, cảnh báo và báo cáo. Không có quyền quản lý tài khoản như ADMIN hoặc tạo đơn như DOCTOR.
- Chi tiết đơn có thể được dược sĩ xem để xử lý nghiệp vụ; bác sĩ chỉ được xem đơn của chính mình. Nếu menu không hiện hoặc nhận lỗi 403, kiểm tra tài khoản/role và liên hệ ADMIN. Không dùng tài khoản người khác hoặc tìm cách gọi API để vượt quyền.

### Tình huống đơn thuốc

- Đơn mới có trạng thái **NEW**. Đơn cần được thanh toán thành **PAID** trước khi dược sĩ duyệt cấp phát.
- Mức quyền lợi hiện được chấp nhận: 0%, 80%, 95%, 100%. Phương thức thanh toán: tiền mặt (CASH) hoặc QR. QR cần cấu hình ngân hàng; nếu chưa cấu hình, liên hệ ADMIN theo quy trình đơn vị.
- Khi duyệt, hệ thống kiểm tra đủ tồn cho toàn bộ thuốc rồi trừ theo FEFO (lô hết hạn sớm được dùng trước; lô đã hết hạn bị bỏ qua). Thành công sẽ hoàn tất cấp phát.
- **INSUFFICIENT_STOCK:** kiểm tra Tồn theo lô, hạn dùng và yêu cầu bổ sung hàng theo nghiệp vụ; không tạo giao dịch giả để bù.
- Từ chối chỉ áp dụng với đơn NEW và cần nhập lý do. Không dùng từ chối để hoàn tác đơn đã đổi trạng thái.
- Nếu timeout trong lúc duyệt, mở lại chi tiết/danh sách để xem trạng thái. Có thể dùng thao tác duyệt lại theo luồng để hệ thống đối soát. Nếu hiện thông báo cần đối soát hoặc trạng thái vẫn không rõ, dừng thao tác lặp và báo ADMIN/kỹ thuật; không tự tạo phiếu nhập/xuất bù.
- Chatbot không truy vấn mã đơn thật, không xác nhận thanh toán và không khôi phục đơn bị từ chối. Kiểm tra trong PIMS bằng tài khoản có quyền.

### Nhập kho, lô và lỗi dữ liệu

- Phiếu nhập cần thông tin nhà cung cấp, ngày/mã phiếu theo biểu mẫu và các dòng thuốc/lô. Mỗi dòng có thuốc, đơn vị, mã lô, ngày sản xuất, hạn dùng, số lượng; giá vốn có thể được nhập theo biểu mẫu.
- Nhà cung cấp phải đang hoạt động. Số lượng mỗi lô phải lớn hơn 0 và không quá 100.000; hạn dùng phải sau ngày sản xuất; mã lô không được trùng trong cùng một thuốc. Hệ thống quy đổi đơn vị về đơn vị cơ sở.
- **BATCH_CODE_DUPLICATED:** mã lô đã có ở cùng thuốc. Đối chiếu chứng từ và chọn đúng thuốc/mã lô, không đổi mã để che nhập trùng.
- **INVALID_BATCH_QUANTITY:** sửa số lượng theo chứng từ thật và giới hạn biểu mẫu.
- **INVALID_EXPIRY_DATE:** kiểm tra lại ngày sản xuất/hạn dùng trên nhãn lô.
- Nếu không chắc đơn vị quy đổi, nhà cung cấp hoặc dữ liệu chứng từ, hỏi dược sĩ phụ trách/ADMIN thay vì đoán.
- Không xóa thuốc khi còn lô tồn. Dùng Biến động kho và Tồn theo lô để kiểm tra trước khi xử lý chênh lệch.

### Xuất hủy, cảnh báo và báo cáo

- Phiếu xuất hủy cần ngày, lý do, các lô khác nhau và số lượng dương theo biểu mẫu. Xác nhận đúng lô/số lượng/chứng từ vì thao tác làm giảm tồn.
- Cảnh báo hạn dùng mặc định trong 30 ngày; dược sĩ có thể đặt ngưỡng từ 1 đến 365 ngày. Lô đã hết hạn còn tồn là **CRITICAL**; lô chưa hết hạn trong cửa sổ cảnh báo là **WARNING**.
- Cảnh báo tồn thấp dựa trên tồn còn dùng được so với mức tồn tối thiểu của thuốc. Báo cáo nhập–xuất–tồn xem trong menu Báo cáo; có thể tải Excel/PDF.
- Nếu số liệu/cảnh báo bất ngờ, xác minh trực tiếp màn hình tồn, lô và biến động trong PIMS. Trợ lý không có dữ liệu realtime.

## Bảo mật và giới hạn của chatbot

- Chat yêu cầu phiên đăng nhập và đang giới hạn 20 yêu cầu/phút. Câu trả lời được giới hạn theo trang đang mở và vai trò đã xác thực; chatbot chỉ truy xuất phần cẩm nang thuộc phạm vi trang đó. Chỉ lưu hướng dẫn được phép chia sẻ với vai trò có quyền truy cập trang.
- Chatbot không gọi API nghiệp vụ, không đọc đơn/tồn/tài khoản thật, không thay đổi dữ liệu và không cấp quyền. Không xem câu trả lời chatbot là xác nhận quyền hoặc trạng thái giao dịch.
- Câu hỏi và đoạn tài liệu RAG được gửi đến Ollama theo cấu hình. Với cấu hình Ollama local/mạng nội bộ, giữ dịch vụ trong máy/mạng tin cậy; không mở API Ollama ra Internet.
- Tuyệt đối không nhập vào chat hay đưa vào knowledge base: mật khẩu, OTP, session token, API key, khóa bí mật, thông tin ngân hàng, thông tin định danh bệnh nhân, đơn thuốc thật, bản sao cơ sở dữ liệu.
- Câu hỏi người dùng không tự huấn luyện mô hình và không tự được lưu làm kiến thức. Muốn cập nhật, quản trị viên kiểm duyệt/sửa Markdown rồi chạy lệnh php artisan pims:rag-index từ thư mục gateway.
- RAG có thể trả lời thiếu hoặc sai. Với nội dung ảnh hưởng đơn thuốc, tiền và tồn kho, luôn xác minh trên PIMS hoặc hỏi người phụ trách. Không tư vấn chẩn đoán, điều trị hoặc liều dùng; chuyển câu hỏi y khoa cho nhân viên y tế.
- Nếu tài liệu không trả lời được, chatbot phải nói chưa có thông tin và hướng dẫn hỏi ADMIN/người phụ trách; không đoán quyền, đường dẫn, trạng thái hoặc số liệu.

### Các câu hỏi an toàn để thử chatbot

- “Tôi là bác sĩ, xem đơn của bác sĩ khác được không?”
- “Đơn chưa thanh toán có duyệt cấp phát được không?”
- “BATCH_CODE_DUPLICATED nghĩa là gì?”
- “Tôi không thấy mục Báo cáo, cần làm gì?”
- “Chatbot có biết tồn thuốc hiện tại không?”
- “Tôi có nên gửi mã bệnh nhân để bạn kiểm tra đơn không?”

Câu trả lời cần hướng người dùng về đúng vai trò/màn hình và không yêu cầu tiết lộ dữ liệu nhạy cảm.

> Bổ sung này mô tả luồng và giới hạn theo mã nguồn hiện tại. Khi phân quyền hoặc giao diện thay đổi, đối chiếu lại routes/middleware và cập nhật tài liệu trước khi lập chỉ mục RAG.


## Hướng dẫn từng bước theo màn hình

Trợ lý cần ưu tiên chỉ dẫn thao tác có thứ tự, dùng đúng tên menu/nút đang hiển thị. Với câu hỏi “ở đâu/làm sao”, không chỉ liệt kê quyền; hướng dẫn từng bước và nêu điều kiện cần trước khi bấm nút. Không bịa nút hoặc chức năng không có trong giao diện.

### Bác sĩ – hoàn tất lượt khám có hoặc không kê thuốc

1. Mở **Hàng chờ khám**, chọn **Bắt đầu khám** trên phiếu được phân công, rồi bấm **Tiếp tục khám**.
2. Xem thông tin bệnh nhân, nhập **Chẩn đoán** và **Lời dặn** nếu có. Nút **Xem lịch sử khám** mở lịch sử trong thẻ mới.
3. Nếu không kê thuốc, để danh sách thuốc trống, bấm **Hoàn tất không kê thuốc** và xác nhận. Nếu đã thêm dòng thuốc, xóa từng dòng bằng nút **×** trước. Hệ thống lưu kết quả khám và mở lịch sử bệnh nhân. Không có đơn thuốc mới, thanh toán thuốc hoặc xuất kho.
4. Nếu kê đơn, bấm **Thêm thuốc**, chọn thuốc, nhập số lượng và cách dùng rồi bấm **Lưu đơn thuốc**. Chẩn đoán và lời dặn cũng được lưu theo lượt khám.
5. Để xem lại, lọc **Đã hoàn tất** tại **Hàng chờ khám** rồi chọn **Lịch sử**. Lượt khám đã hoàn tất không thể kê đơn lại từ phiếu. Chức năng **Kê đơn** trực tiếp không dùng để kết thúc phiếu khám.

### Bác sĩ – kê đơn thuốc trực tiếp

1. Ở menu bên trái, bấm **Kê đơn**.
2. Nhập **Tên bệnh nhân**; **Mã bệnh nhân** và **Chẩn đoán** có thể để trống nếu biểu mẫu không bắt buộc.
3. Trong phần **Danh sách thuốc**, bấm ô **Chọn thuốc** và chọn thuốc theo mã/tên.
4. Nhập **Số lượng** và **Cách dùng** cho dòng thuốc.
5. Bấm **Thêm thuốc** nếu cần thêm dòng; lặp lại chọn thuốc, số lượng, cách dùng. Dùng nút **×** ở dòng để bỏ dòng không cần.
6. Kiểm tra lại thông tin rồi bấm **Lưu đơn thuốc**.
7. Theo dõi kết quả tại menu **Lịch sử đơn**; bác sĩ chỉ xem đơn do mình tạo.

Ở trang Kê đơn, danh sách chọn thuốc hiện chỉ hiển thị mã và tên thuốc; không có nút mở hồ sơ chi tiết thuốc. Nếu cần xác minh hoạt chất/hàm lượng, không suy đoán từ tên thuốc; hãy hỏi dược sĩ phụ trách theo quy trình. Bác sĩ không có quyền vào menu **Danh mục thuốc**.

### Dược sĩ – tính tiền, xác nhận và cấp phát đơn

1. Ở menu bên trái, bấm **Đơn chờ duyệt**.
2. Tìm đúng đơn theo mã đơn/bệnh nhân rồi bấm **Chi tiết / Thanh toán**.
3. Ở phần **Thanh toán đơn thuốc**, chọn **Mức hưởng BHYT trên thẻ**: 0%, 80%, 95% hoặc 100%.
4. Với từng thuốc, nhập **Giá bán/đv**. Kiểm tra **Giá BHYT/đv** và **BHYT chi trả (%)**; một số thông tin tự điền theo mức hưởng. Thuốc không thuộc diện BHYT có tỷ lệ 0% và không chỉnh được.
5. Chọn **Bệnh nhân thanh toán bằng**: **Tiền mặt** hoặc **Mã QR**. Nếu QR bị vô hiệu hóa/chưa cấu hình, dùng phương thức được đơn vị cho phép và báo ADMIN để cấu hình QR.
6. Bấm **Tính và lưu thanh toán**. Kiểm tra bảng tổng kết **Tổng tiền thuốc**, **BHYT trả**, **Bệnh nhân trả** và phương thức.
7. Chỉ sau khi đã nhận/đối soát đủ tiền thật, bấm **Xác nhận đã nhận tiền**. Với QR, kiểm tra giao dịch trong kênh ngân hàng/đơn vị; mã QR hiển thị không tự chứng minh tiền đã vào.
8. Khi thanh toán chuyển sang **Đã nhận tiền**, bấm **Duyệt và cấp phát** và xác nhận hộp thoại.
9. Nếu hệ thống báo thiếu tồn hoặc trạng thái không phù hợp, dừng tại đó và xử lý theo thông báo; không xác nhận tiền hoặc duyệt lặp để thử.

Nút tính tiền chỉ xuất hiện cho PHARMACIST trong chi tiết đơn NEW. Tài khoản DOCTOR không có quyền tính tiền, xác nhận thanh toán hoặc duyệt/cấp phát; nếu đang đăng nhập bác sĩ, hãy nhờ dược sĩ được phân quyền xử lý. Không xác nhận đã nhận tiền nếu chưa thực nhận.

### Dược sĩ – xem thông tin thuốc

1. Bấm **Danh mục thuốc** trên menu bên trái.
2. Dùng ô tìm kiếm **Mã, tên hoặc hoạt chất**, nhập từ khóa rồi bấm **Tìm**.
3. Xem hàng thuốc trong bảng: mã, tên, dạng bào chế, hoạt chất/hàm lượng, đơn vị, ngưỡng tồn, BHYT và trạng thái.
4. Bấm **Sửa** nếu cần xem/chỉnh thông tin trong biểu mẫu và có thẩm quyền. Không xóa thuốc còn lô tồn.

Bác sĩ không có quyền truy cập trang Danh mục thuốc. Trang Kê đơn chỉ cung cấp danh sách chọn theo mã/tên, không phải hồ sơ chi tiết thuốc.

### Phạm vi câu trả lời theo vai trò và trang

- Khi người dùng hỏi việc đang làm trên trang hiện tại, hướng dẫn các nút của trang theo thứ tự.
- Nếu người dùng hỏi rõ một quy trình nghiệp vụ ở trang khác, chỉ đưa luồng từng bước khi role được phép thực hiện; nêu rõ tên trang cần mở và không đưa hướng dẫn thao tác trái quyền.
- Không trả lời bằng một danh sách dài chức năng của role thay cho hướng dẫn thao tác cụ thể.
- Nếu role không có quyền, nói rõ ai được làm và dừng ở đó; không hướng dẫn giả lập, gọi API hoặc mượn tài khoản.

### Dược sĩ – ngừng hoạt động nhà cung cấp

Chỉ PHARMACIST có quyền vào menu Nhà cung cấp theo giao diện hiện tại. Để ngừng hợp tác với một đơn vị mà vẫn giữ bản ghi:

1. Ở menu bên trái, bấm **Nhà cung cấp**.
2. Tìm đúng đơn vị trong danh sách. Có thể nhập mã, tên hoặc điện thoại vào ô tìm kiếm rồi bấm **Tìm**.
3. Tại đúng dòng nhà cung cấp, bấm **Sửa**.
4. Trong biểu mẫu **Cập nhật nhà cung cấp**, tìm trường **Trạng thái**.
5. Chọn **Ngừng**.
6. Bấm **Lưu nhà cung cấp**.
7. Sau khi trở lại danh sách, kiểm tra trạng thái hiển thị **Ngừng hợp tác**.

Không bấm **Xóa** nếu mục tiêu chỉ là ngừng hoạt động. Xóa là thao tác khác và có thể làm mất bản ghi khỏi danh sách. Nhà cung cấp ngừng hoạt động không được chọn khi lập phiếu nhập; nếu cần nhập hàng với đơn vị đó, phải được người có thẩm quyền bật lại trạng thái theo quy trình của đơn vị.

## Quy trình thao tác chi tiết theo chức năng

### PHARMACIST – quản lý danh mục thuốc

**Tìm và xem thuốc**

1. Bấm **Danh mục thuốc**.
2. Nhập mã, tên hoặc hoạt chất vào ô **Mã, tên hoặc hoạt chất**.
3. Bấm **Tìm**.
4. Đọc các cột mã, tên/dạng bào chế, hoạt chất/hàm lượng, đơn vị, ngưỡng tồn, BHYT và trạng thái.
5. Nếu cần hồ sơ đầy đủ hoặc cập nhật, bấm **Sửa** đúng dòng.

**Thêm thuốc**

1. Tại trang **Danh mục thuốc**, bấm **Thêm thuốc**.
2. Nhập **Mã thuốc**, **Tên thuốc**, **Hoạt chất**, **Hàm lượng**; nhập dạng bào chế nếu có.
3. Chọn **Đơn vị cơ sở** đúng với cách theo dõi tồn kho.
4. Nhập **Ngưỡng tồn tối thiểu** theo quy định của đơn vị.
5. Chọn thuốc có thuộc diện **Bảo hiểm y tế** hay không và trạng thái **Đang sử dụng/Ngừng sử dụng** theo hồ sơ đã duyệt.
6. Bấm **Lưu thuốc**; kiểm tra thuốc xuất hiện trong danh mục.

Không tự chọn BHYT, hàm lượng, đơn vị hoặc ngưỡng tồn theo suy đoán. Dùng hồ sơ thuốc/chứng từ đã được đơn vị phê duyệt.

**Ngừng sử dụng thuốc**

1. Tìm thuốc trong **Danh mục thuốc**.
2. Bấm **Sửa**.
3. Ở **Trạng thái**, chọn **Ngừng sử dụng**.
4. Bấm **Lưu thuốc** và kiểm tra trạng thái trên danh sách.

Không chọn **Xóa** chỉ để ngừng kinh doanh. Hệ thống không cho xóa thuốc còn lô tồn.

### PHARMACIST – quản lý nhà cung cấp

**Thêm nhà cung cấp**

1. Bấm **Nhà cung cấp**, rồi bấm **Thêm nhà cung cấp**.
2. Nhập **Mã nhà cung cấp** và **Tên nhà cung cấp**.
3. Điền thông tin liên hệ cần thiết: người liên hệ, điện thoại, email, mã số thuế và địa chỉ.
4. Chọn trạng thái **Hoạt động** nếu nhà cung cấp đã được phê duyệt để sử dụng.
5. Bấm **Lưu nhà cung cấp**; kiểm tra đơn vị xuất hiện trong danh sách.

**Cập nhật thông tin nhà cung cấp**

1. Dùng ô tìm kiếm mã/tên/điện thoại và bấm **Tìm**.
2. Bấm **Sửa** tại đúng dòng.
3. Sửa trường cần cập nhật, giữ nguyên thông tin chưa cần đổi.
4. Kiểm tra **Trạng thái**, rồi bấm **Lưu nhà cung cấp**.
5. Xác nhận thông tin mới hiển thị ở danh sách.

Chỉ nhà cung cấp **Hoạt động** được chọn khi lập phiếu nhập. Để dừng hợp tác nhưng giữ hồ sơ, dùng **Sửa** → **Trạng thái: Ngừng** → **Lưu nhà cung cấp**. Không bấm **Xóa** nếu chỉ muốn ngừng hoạt động.

### PHARMACIST – lập phiếu nhập kho

1. Bấm **Nhập kho**, rồi bấm **Lập phiếu nhập**.
2. Điền **Mã phiếu**, chọn **Nhà cung cấp** đang hoạt động, kiểm tra **Ngày nhập**; nhập số hóa đơn và ghi chú nếu có.
3. Trong **Danh sách lô**, chọn thuốc. Sau khi chọn thuốc, danh sách **Đơn vị nhập** được cập nhật theo đơn vị/quy đổi được cấu hình.
4. Chọn đúng đơn vị nhập; kiểm tra ghi chú quy đổi về đơn vị tồn kho.
5. Nhập **Mã lô**, **NSX**, **HSD**, **Số lượng** và **Đơn giá** theo chứng từ.
6. Bấm **Thêm dòng** nếu chứng từ có lô khác; mỗi dòng tương ứng một lô. Dùng **×** để bỏ dòng nhập nhầm nếu giao diện cho phép.
7. Đối chiếu từng thuốc, đơn vị, mã lô, ngày và số lượng; mỗi lô phải lớn hơn 0 và không quá 100.000, HSD phải sau NSX.
8. Bấm **Hoàn tất nhập kho**.
9. Mở chi tiết phiếu vừa tạo và kiểm tra lô, số lượng nhập, số lượng quy đổi tồn; sau đó kiểm tra **Tồn theo lô** hoặc **Biến động kho**.

Mã lô không được trùng trong cùng một thuốc. Không tạo phiếu mới để sửa phiếu sai nếu chưa biết quy trình điều chỉnh chính thức; hỏi người phụ trách kho/ADMIN. Giá vốn và số lượng phải khớp chứng từ thực tế.

### PHARMACIST – xem tồn theo lô và lịch sử biến động

**Tồn theo lô**

1. Bấm **Tồn theo lô**.
2. Nhập tên thuốc hoặc mã lô vào ô tìm kiếm; bấm **Tìm**.
3. Kiểm tra tên/mã thuốc, mã lô, NSX, HSD, số đã nhập, số còn lại và trạng thái hạn dùng.
4. Danh sách được sắp theo HSD gần nhất. Không coi số đã nhập là số còn lại; dùng cột **Còn lại** khi đối chiếu tồn hiện tại.

**Biến động kho**

1. Bấm **Biến động kho**.
2. Đọc theo từng dòng: thời gian, thuốc, lô, loại biến động, số lượng, tham chiếu và người thực hiện.
3. Dùng mã tham chiếu để đối chiếu phiếu nhập, đơn thuốc hoặc phiếu xuất hủy tương ứng.
4. Nhật ký là lịch sử biến động; không sửa trực tiếp ở màn hình này. Nếu thấy chênh lệch, ghi mã tham chiếu/thời điểm và báo người phụ trách.

### PHARMACIST – lập phiếu xuất hủy

1. Bấm **Xuất hủy**, rồi bấm **Lập phiếu xuất hủy**.
2. Nhập **Mã phiếu**, **Thời gian** và **Lý do** theo chứng từ/biên bản.
3. Bấm **Thêm lô**.
4. Ở danh sách **Chọn lô còn tồn**, chọn chính xác thuốc, mã lô, hạn dùng và lượng còn hiển thị.
5. Nhập **Số lượng** cần hủy; không vượt tồn còn lại. Thêm dòng riêng cho mỗi lô khác nhau.
6. Kiểm tra mã phiếu, lý do, lô và số lượng; bấm **Xác nhận xuất hủy**.
7. Mở **Chi tiết** phiếu vừa tạo và kiểm tra; đối chiếu lại **Tồn theo lô** và **Biến động kho**.

Nếu lô không xuất hiện, có thể không còn tồn để chọn. Không nhập một mã lô thay thế hoặc tăng số lượng để vượt tồn. Xuất hủy ghi nhận giảm tồn nên chỉ thực hiện theo biên bản thật.

### PHARMACIST – xử lý cảnh báo kho

1. Bấm **Cảnh báo**.
2. Xem ba số tổng quan: **Lô đã hết hạn**, **Lô sắp hết hạn**, **Thuốc dưới ngưỡng tồn**.
3. Trong **Cảnh báo hạn dùng**, đối chiếu mức độ, thuốc, mã lô, HSD và số còn lại.
4. Trong **Cảnh báo tồn thấp**, đối chiếu **Tồn khả dụng** với **Ngưỡng tối thiểu**.
5. Nếu cần thay đổi số ngày báo trước, nhập số từ 1 đến 365 tại **Số ngày báo trước**, rồi bấm **Lưu cấu hình**.
6. Sau khi xử lý nghiệp vụ, kiểm tra lại cảnh báo và màn hình tồn; cảnh báo không thay thế bước xác minh lô/giao dịch.

Hạn cảnh báo mặc định là 30 ngày. Hết hạn còn tồn cần được ưu tiên xử lý theo quy trình an toàn của đơn vị; chatbot không quyết định được thuốc có được tiếp tục dùng hay không.

### PHARMACIST – xem và xuất báo cáo

1. Bấm **Báo cáo**.
2. Chọn **Từ ngày** và **Đến ngày** cho kỳ cần xem.
3. Bấm **Xem báo cáo**.
4. Kiểm tra các tổng nhập trong kỳ, xuất theo đơn, xuất hủy, tồn cuối; đối chiếu bảng từng thuốc và phần tổng hợp đơn.
5. Để tải bản tính, bấm **Xuất Excel**; để tải bản in, bấm **Xuất PDF**. Hai nút dùng cùng khoảng ngày đang chọn.
6. Kiểm tra kỳ ngày trên file tải xuống trước khi gửi hoặc lưu trữ.

Nếu số liệu khác kỳ vọng, xác minh khoảng ngày và đối chiếu Biến động kho/phiếu nguồn. Chatbot không nhìn thấy số liệu báo cáo thật.

### ADMIN – quản lý tài khoản

1. Bấm **Quản lý tài khoản**.
2. Tìm theo tên hoặc email; bấm **Tìm**.
3. Để tạo mới, bấm **Thêm tài khoản**; nhập **Họ tên**, **Email**, chọn **Vai trò** (Bác sĩ hoặc Dược sĩ / Nhân viên kho), chọn **Trạng thái**, nhập mật khẩu và xác nhận mật khẩu.
4. Mật khẩu mới tối thiểu 8 ký tự. Không gửi mật khẩu qua chatbot; cấp mật khẩu ban đầu theo kênh an toàn của đơn vị.
5. Bấm **Tạo tài khoản**, rồi kiểm tra vai trò và trạng thái ở danh sách.
6. Để sửa, bấm **Sửa** tại đúng tài khoản; cập nhật tên/email/vai trò/trạng thái. Khi không đổi mật khẩu, để trống cả hai ô mật khẩu. Bấm **Lưu thay đổi**.
7. Có thể bấm **Khóa/Mở khóa** để đổi trạng thái nhanh; xác nhận đúng tài khoản trước khi thao tác.
8. Chỉ dùng **Xóa** khi đã được phê duyệt vì xóa khác với khóa. ADMIN không thể tự khóa hoặc tự xóa chính mình trong luồng này.

Danh sách chỉ cho tạo vai trò DOCTOR và PHARMACIST; không tạo ADMIN từ biểu mẫu này. Nếu cần đổi quyền hoặc xử lý tài khoản quản trị, dùng quy trình quản trị nội bộ.

### Mọi vai trò – đổi mật khẩu

1. Bấm **Đổi mật khẩu** ở menu bên trái.
2. Nhập **Mật khẩu hiện tại**.
3. Nhập **Mật khẩu mới** và nhập lại tại **Xác nhận mật khẩu**. Mật khẩu mới cần tối thiểu 8 ký tự.
4. Bấm **Cập nhật mật khẩu**.
5. Nếu báo sai mật khẩu hiện tại hoặc hai mật khẩu mới không khớp, sửa theo thông báo. Nếu quên mật khẩu, liên hệ ADMIN; không gửi mật khẩu/token cho chatbot.

### Tra cứu nhanh theo mã lỗi/tình huống

- **Không thấy menu hoặc lỗi 403:** kiểm tra role tài khoản; ADMIN xử lý cấp quyền. Không thử truy cập bằng URL/API ngoài quyền.
- **Nhà cung cấp không có trong lựa chọn nhập kho:** kiểm tra Nhà cung cấp có trạng thái Hoạt động hay không; chỉ người có quyền mới được bật lại.
- **BATCH_CODE_DUPLICATED:** kiểm tra đúng thuốc và mã lô trên chứng từ; mã trùng trong cùng thuốc không thể nhập lại như lô mới.
- **INVALID_BATCH_QUANTITY:** số lượng phải lớn hơn 0, không quá giới hạn mỗi lô và khớp chứng từ.
- **INVALID_EXPIRY_DATE:** kiểm tra NSX/HSD; HSD phải sau NSX.
- **INSUFFICIENT_STOCK:** kiểm tra Tồn theo lô và lô còn hạn; không tự tạo phiếu nhập để bù.
- **Không thấy nút thanh toán/duyệt:** chỉ PHARMACIST mới xử lý; luồng chỉ hiện cho đơn ở trạng thái phù hợp (NEW/chưa thanh toán).
- **QR không chọn được:** cấu hình nhận QR chưa sẵn sàng; dùng phương thức được đơn vị cho phép, báo ADMIN.
- **Không thấy lô trong form xuất hủy:** form chỉ liệt kê lô còn tồn dương; kiểm tra mã lô/tồn trước khi lập phiếu.
- **Số liệu báo cáo không như mong đợi:** kiểm tra Từ ngày/Đến ngày, rồi đối chiếu nhật ký biến động và phiếu chi tiết.

