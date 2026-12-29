# Cẩm nang mở rộng PIMS – tiếp nhận, chuyên khoa, hàng chờ khám và biên lai

> Tài liệu bổ sung kiến thức cho trợ lý AI PIMS, đối chiếu trực tiếp từ mã nguồn và giao diện hiện tại (`gateway/routes/web.php`, các màn hình `receptions/*`, `patients/history`, `receipts/show`, `users/form`, `inventory/movements`, `prescriptions/from-reception`).

## Phân quyền chi tiết – vai trò MEDICAL_STAFF và chuyên khoa

- **Nhân viên y tế (`MEDICAL_STAFF`):** tiếp nhận bệnh nhân, tra cứu bệnh nhân cũ theo CCCD 12 số hoặc mã bệnh nhân, xem danh sách **Phiếu tiếp nhận**, sửa CCCD (kèm lý do) hoặc hủy phiếu khi phiếu đang **Chờ khám**, **In biên lai** cho phiếu do chính mình tiếp nhận sau khi dược sĩ đã xác nhận thanh toán, và đổi mật khẩu. Không có quyền kê đơn, xem lịch sử khám của bác sĩ, quản lý kho/thuốc, duyệt đơn, xem báo cáo hay quản lý tài khoản.
- **Quản trị viên (`ADMIN`):** tạo/sửa/khóa/mở khóa/xóa ba nhóm tài khoản nghiệp vụ: **Bác sĩ (`DOCTOR`)**, **Dược sĩ / Nhân viên kho (`PHARMACIST`)** và **Nhân viên y tế (`MEDICAL_STAFF`)**. Khi tạo hoặc sửa tài khoản **Bác sĩ**, bắt buộc chọn **Chuyên khoa / Ngành khám**; các vai trò khác không dùng chuyên khoa.
- **Bác sĩ (`DOCTOR`):** xem **Hàng chờ khám** (chỉ thấy bệnh nhân được phân công cho chính mình), xem **Lịch sử bệnh nhân**, bấm **Bắt đầu khám**, **Tiếp tục / Kê đơn**, xem **Lịch sử đơn** của mình và đổi mật khẩu. Không có quyền tiếp nhận bệnh nhân mới, tính tiền, duyệt đơn hay quản lý kho.
- **Dược sĩ / nhân viên kho (`PHARMACIST`):** xử lý đơn chờ duyệt, thanh toán BHYT/xác nhận tiền, duyệt cấp phát FEFO hoặc từ chối đơn, **In biên lai** sau khi xác nhận đã nhận tiền, quản lý danh mục thuốc/nhà cung cấp, nhập kho, tồn theo lô, biến động kho, xuất hủy, cảnh báo, báo cáo và đổi mật khẩu.

Nếu không thấy menu hoặc gặp lỗi 403, kiểm tra đúng vai trò của tài khoản hoặc liên hệ ADMIN; không dùng tài khoản người khác để vượt quyền.

## Nhân viên y tế – tiếp nhận bệnh nhân

1. Ở menu bên trái, bấm **Tiếp nhận bệnh nhân**.
2. Nếu bệnh nhân đã từng khám, dùng khung **Tìm bệnh nhân đã từng khám**: nhập **CCCD 12 số** hoặc **Mã bệnh nhân**, rồi bấm **Tra cứu**. Nếu tìm thấy, hệ thống tự điền lại thông tin hành chính để bạn kiểm tra và chỉnh sửa trước khi lưu.
3. Trong mục **Thông tin bệnh nhân**, nhập **Họ và tên** (bắt buộc) và **CCCD (12 chữ số)** (bắt buộc). Có thể nhập thêm **Ngày sinh**, **Giới tính**, **Số điện thoại**, **Địa chỉ**. **Mã bệnh nhân** do hệ thống tự tạo theo CCCD sau khi lưu.
4. Trong mục **Bảo hiểm y tế**, chọn **Bệnh nhân có BHYT?**:
   - Chọn **Không** nếu không dùng BHYT.
   - Chọn **Có** thì bắt buộc nhập **Mã thẻ BHYT** và chọn **Mức hưởng** (80%, 95% hoặc 100%).
5. Trong mục **Chuyên môn tiếp nhận**, chọn **Chuyên khoa** trước; sau đó ô **Bác sĩ phụ trách** mới mở và chỉ hiển thị các bác sĩ đang hoạt động thuộc đúng chuyên khoa đã chọn.
6. Nhập **Triệu chứng ban đầu** (nếu có).
7. Kiểm tra lại toàn bộ thông tin rồi bấm **Lưu phiếu tiếp nhận**. Phiếu mới sẽ có trạng thái **Chờ khám** (`WAITING`) và chuyển vào hàng chờ của bác sĩ đã chọn. Có thể bấm **Xem hàng chờ** để kiểm tra ngay.

Lưu ý bảo mật: không dán CCCD, mã thẻ BHYT, tên hoặc số điện thoại bệnh nhân thật vào chatbox AI để nhờ kiểm tra.

## Nhân viên y tế – quản lý phiếu tiếp nhận, sửa CCCD, hủy phiếu và in biên lai

1. Ở menu bên trái, bấm **Phiếu tiếp nhận**.
2. Dùng thanh lọc để tìm theo **mã phiếu, tên, mã bệnh nhân hoặc CCCD**, chọn **Trạng thái** (**Chờ khám**, **Đang khám**, **Đã hoàn tất**, **Đã hủy**) hoặc **Chuyên khoa**, rồi bấm **Lọc**. Trên bảng, số CCCD được che bớt (chỉ hiện 4 số cuối).
3. **Sửa CCCD** (chỉ áp dụng khi phiếu ở trạng thái **Chờ khám**): bấm **Sửa CCCD**, nhập **CCCD mới (12 số)** và **Lý do thay đổi** (tối thiểu 5 ký tự), sau đó bấm **Lưu thay đổi**.
4. **Hủy phiếu** (chỉ áp dụng khi phiếu ở trạng thái **Chờ khám**): bấm **Hủy phiếu** và xác nhận hộp thoại. Phiếu đã bắt đầu khám hoặc đã hoàn tất không hủy được tại đây.
5. **In biên lai:** khi đơn thuốc liên kết với phiếu đã được dược sĩ xác nhận nhận tiền (`PAID`), nút **In biên lai** sẽ xuất hiện trên dòng phiếu do chính bạn tiếp nhận. Bấm **In biên lai** để mở trang biên lai.

## Bác sĩ – hàng chờ khám và bắt đầu khám

1. Ở menu bên trái, bấm **Hàng chờ khám**. Danh sách chỉ hiển thị các bệnh nhân được phân công cho chính bạn.
2. Có thể tìm theo mã phiếu, tên, mã bệnh nhân hoặc CCCD, và lọc theo **Trạng thái**, rồi bấm **Lọc**.
3. Trên dòng bệnh nhân có thể bấm **Lịch sử** (nếu đã có mã bệnh nhân) để xem lịch sử khám và đơn thuốc cũ.
4. Với phiếu đang **Chờ khám** (`WAITING`), bấm **Bắt đầu khám** để chuyển sang trạng thái **Đang khám** (`IN_PROGRESS`).
5. Khi phiếu đang **Đang khám**, bấm **Tiếp tục / Kê đơn** để mở biểu mẫu khám và kê đơn gắn với phiếu tiếp nhận đó.

Bác sĩ không được xem hoặc xử lý phiếu tiếp nhận được giao cho bác sĩ khác. Nếu cần đổi bác sĩ phụ trách, hãy báo nhân viên y tế kiểm tra lại theo quy trình đơn vị.

## Bác sĩ – kê đơn từ phiếu tiếp nhận

1. Từ **Hàng chờ khám**, bấm **Tiếp tục / Kê đơn** ở phiếu đang **Đang khám**.
2. Màn hình **Khám và kê đơn** tự hiển thị thông tin bệnh nhân (họ tên, mã bệnh nhân, ngày sinh, giới tính, CCCD, điện thoại, BHYT, địa chỉ, triệu chứng ban đầu) từ phiếu tiếp nhận.
3. Nhập hoặc chỉnh sửa **Chẩn đoán** (mặc định gợi ý từ triệu chứng ban đầu nếu có).
4. Trong **Danh sách thuốc**, ô **Chọn thuốc** chỉ liệt kê các thuốc còn lô chưa hết hạn (ẩn thuốc đã hết hạn). Nhập **Số lượng** và **Cách dùng**.
5. Bấm **Thêm thuốc** nếu cần thêm dòng thuốc khác; bấm **×** để xóa dòng không cần.
6. Kiểm tra kỹ đơn rồi bấm **Lưu đơn thuốc**. Khi lưu thành công, phiếu tiếp nhận tự chuyển sang **Đã hoàn tất** (`DONE`) và đơn thuốc chuyển sang trạng thái **NEW** chờ dược sĩ thanh toán và cấp phát.
7. Nếu chưa lưu xong, có thể bấm **Quay lại hàng chờ**.

Lưu ý: không hỏi chatbot tư vấn chẩn đoán, kê thuốc hay liều dùng. Chatbot chỉ hướng dẫn thao tác trên phần mềm PIMS.

## Bác sĩ – xem lịch sử bệnh nhân

1. Tại **Hàng chờ khám**, bấm nút **Lịch sử** ở dòng bệnh nhân.
2. Màn hình **Lịch sử bệnh nhân** hiển thị thông tin hành chính (tên, mã bệnh nhân, ngày sinh, giới tính).
3. Bảng **Các lần tiếp nhận trước** liệt kê ngày tiếp nhận, mã phiếu, chuyên khoa/bác sĩ, triệu chứng ghi nhận và trạng thái.
4. Mục **Đơn thuốc đã kê** liệt kê mã đơn, ngày kê, trạng thái, chẩn đoán và danh sách thuốc (mã, tên, số lượng, cách dùng) đã liên kết với mã bệnh nhân.

Chỉ tài khoản **DOCTOR** mới có quyền mở trang Lịch sử bệnh nhân. Chatbot không đọc dữ liệu lịch sử thật từ database.

## Nhân viên y tế và dược sĩ – xem và in biên lai thu tiền

1. **Điều kiện:** Biên lai thu tiền chỉ được phát hành sau khi dược sĩ đã bấm **Xác nhận đã nhận tiền** (trạng thái thanh toán `PAID`).
2. **Nhân viên y tế:** mở **Phiếu tiếp nhận**, tìm phiếu do mình tiếp nhận đã có đơn thanh toán xong, bấm **In biên lai**.
3. **Dược sĩ:** mở biên lai tương ứng từ đơn thuốc đã xác nhận thanh toán.
4. Trên trang **Biên lai thu tiền**, kiểm tra số biên lai, tên bệnh nhân, mã bệnh nhân, mã đơn thuốc, thời gian xác nhận, phương thức (Tiền mặt / Chuyển khoản QR), tổng tiền thuốc, BHYT thanh toán và số tiền bệnh nhân đã thanh toán.
5. Bấm **In biên lai** để mở hộp thoại in (sidebar và các nút điều hướng sẽ tự ẩn khi in), hoặc bấm **Quay lại** để trở về trang trước.

## ADMIN – quản lý tài khoản và chuyên khoa bác sĩ

1. Ở menu bên trái, bấm **Quản lý tài khoản**.
2. Bấm **Thêm tài khoản** (hoặc **Sửa** trên dòng tài khoản cần cập nhật).
3. Nhập **Họ tên**, **Email** và chọn **Vai trò**: **Bác sĩ**, **Dược sĩ / Nhân viên kho** hoặc **Nhân viên y tế**.
4. Nếu chọn **Bác sĩ**, ô **Chuyên khoa / Ngành khám** sẽ hiện ra và **bắt buộc** phải chọn một chuyên khoa (ví dụ: Khám nội, Khám ngoại, Nhi khoa, Tai mũi họng, Răng hàm mặt). Nếu chọn Dược sĩ hoặc Nhân viên y tế, ô chuyên khoa tự ẩn.
5. Chọn **Trạng thái** (**Hoạt động** hoặc **Khóa**). Nhập **Mật khẩu** và **Xác nhận mật khẩu** (tối thiểu 8 ký tự; khi sửa mà không đổi mật khẩu thì để trống cả hai ô).
6. Bấm **Tạo tài khoản** (hoặc **Lưu thay đổi**). Kiểm tra lại vai trò, chuyên khoa và trạng thái ở danh sách.

Nếu một chuyên khoa không có bác sĩ nào đang ở trạng thái **Hoạt động**, nhân viên y tế sẽ thấy thông báo **Chưa có bác sĩ hoạt động** khi tiếp nhận bệnh nhân vào chuyên khoa đó.

## Dược sĩ – giải thích loại biến động kho

Trên trang **Biến động kho**, cột **Loại** hiển thị mã hệ thống kèm dòng tiếng Việt giải thích ngay bên dưới:

- **`IMPORT` – Nhập kho:** phát sinh khi hoàn tất lập phiếu nhập kho (cộng thêm tồn vào lô).
- **`EXPORT_PRESCRIPTION` – Xuất theo đơn thuốc:** phát sinh khi dược sĩ duyệt và cấp phát đơn thuốc theo FEFO (trừ tồn lô).
- **`RESTORE_PRESCRIPTION` – Hoàn kho đơn thuốc:** phát sinh khi quy trình Saga gặp lỗi ở bước cuối và hệ thống tự hoàn lại đúng số lượng vào lô đã trừ.
- **`EXPORT_DISPOSAL` – Xuất hủy:** phát sinh khi xác nhận lập phiếu xuất hủy (trừ tồn lô).

Nhật ký biến động là bất biến, không sửa/xóa trực tiếp. Dùng cột **Tham chiếu** để đối chiếu phiếu nhập, đơn thuốc hoặc phiếu xuất hủy tương ứng.

## Tra cứu nhanh – tình huống tiếp nhận, hàng chờ, chuyên khoa và biên lai

- **Không chọn được Bác sĩ phụ trách khi tiếp nhận:** kiểm tra đã chọn **Chuyên khoa** chưa; nếu hiển thị **Chưa có bác sĩ hoạt động**, nhờ ADMIN kiểm tra tài khoản bác sĩ thuộc chuyên khoa đó có đang hoạt động hay không.
- **Lỗi CCCD khi lưu phiếu tiếp nhận:** CCCD phải đúng **12 chữ số**, chỉ chứa ký tự số.
- **Không lưu được khi chọn có BHYT:** khi chọn **Bệnh nhân có BHYT? = Có**, bắt buộc nhập **Mã thẻ BHYT** và chọn **Mức hưởng** (80%, 95% hoặc 100%).
- **Không sửa được CCCD hoặc không hủy được phiếu:** thao tác **Sửa CCCD** (cần nhập lý do tối thiểu 5 ký tự) và **Hủy phiếu** chỉ khả dụng khi phiếu đang ở trạng thái **Chờ khám**.
- **Không thấy thuốc muốn kê trên form Khám và kê đơn:** form từ phiếu tiếp nhận tự ẩn thuốc đã hết hạn; liên hệ dược sĩ kiểm tra tồn kho và hạn sử dụng lô.
- **Không thấy nút In biên lai:** biên lai chỉ mở khi đơn thuốc liên kết đã được dược sĩ xác nhận **Đã nhận tiền** (`PAID`), và với nhân viên y tế chỉ hiện ở phiếu do chính mình tiếp nhận.
- **Tạo tài khoản Bác sĩ báo lỗi thiếu chuyên khoa:** tài khoản vai trò **Bác sĩ** bắt buộc phải chọn **Chuyên khoa / Ngành khám**.

### Câu hỏi mẫu an toàn để thử trợ lý AI sau khi cập nhật

- “Nhân viên y tế tiếp nhận bệnh nhân có BHYT như thế nào?”
- “Tại sao ô Bác sĩ phụ trách báo Chưa có bác sĩ hoạt động?”
- “Tôi muốn sửa CCCD bị nhập nhầm trên phiếu tiếp nhận thì làm sao?”
- “Bác sĩ xem lịch sử khám của bệnh nhân ở đâu?”
- “RESTORE_PRESCRIPTION trên trang Biến động kho nghĩa là gì?”
- “Khi nào thì in được biên lai thu tiền?”
- “ADMIN tạo tài khoản bác sĩ cần chọn thêm gì?”
