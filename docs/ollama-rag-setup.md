# Trợ lý PIMS chạy local với Ollama

## Tải model embedding

Gemma 4 E2B dùng để soạn câu trả lời. RAG cần thêm model embedding để biến tài liệu/câu hỏi thành vector và tìm đoạn liên quan. Trong PowerShell thường hoặc Windows Terminal, chạy:

```powershell
ollama pull embeddinggemma:300m
```

Model này khoảng 622 MB và được thiết kế cho tìm kiếm/RAG đa ngôn ngữ. Sau khi tải xong, các giá trị mặc định trong `gateway/.env.example` đã chọn `gemma4:e2b` và `embeddinggemma:300m`.

## Chạy gateway trực tiếp trên Windows

Giữ `OLLAMA_BASE_URL=http://127.0.0.1:11434` trong `gateway/.env`. Tạo chỉ mục khi đang ở thư mục `gateway`:

```powershell
php artisan pims:rag-index
```

Sau đó mở PIMS và chatbox sẽ tìm trong cẩm nang local rồi gửi các đoạn phù hợp cho Gemma 4 E2B. Chạy lại lệnh tạo chỉ mục mỗi khi cập nhật file Markdown trong `docs/ai-knowledge-base`.

## Chạy gateway bằng Docker

Compose đặt địa chỉ Ollama thành `http://host.docker.internal:11434`. Ollama trên Windows cần cho phép container truy cập; nếu gateway báo không kết nối được, cấu hình Ollama host để lắng nghe trên mạng Docker và chỉ mở quyền truy cập cần thiết trong Windows Firewall. Ollama API không yêu cầu key, vì vậy không mở cổng này ra Internet.

Sau khi Docker Desktop hoạt động, build gateway và tạo chỉ mục:

```powershell
docker compose up -d --build gateway
docker compose exec gateway php artisan pims:rag-index
```

Chỉ mục được lưu trong `gateway/storage/app/private/pims-rag-index.json` và được tạo lại sau khi thay tài liệu.

## Giới hạn

- Mô hình tạo câu trả lời và embedding chạy trên máy này; không cần Gemini API key.
- Chat tra cứu cẩm nang tĩnh, chưa truy vấn tồn kho/đơn thuốc trong database.
- Không nhập dữ liệu bệnh nhân hoặc bí mật vào chat nếu chưa bổ sung phân quyền và chính sách dữ liệu phù hợp.
