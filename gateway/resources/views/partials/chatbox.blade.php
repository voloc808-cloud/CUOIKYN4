<style>
    .pims-chat-launcher{position:fixed;right:28px;bottom:26px;width:72px;height:72px;border:0;border-radius:50%;background:#3549e8;color:#fff;box-shadow:0 8px 24px #17255455;display:grid;place-items:center;z-index:1040;cursor:pointer;transition:transform .2s,box-shadow .2s}
    .pims-chat-launcher:hover{transform:translateY(-3px);box-shadow:0 12px 28px #17255466}
    .pims-chat-launcher svg{width:54px;height:54px}
    .pims-chat-panel{position:fixed;right:28px;bottom:112px;width:min(370px,calc(100vw - 32px));height:min(520px,calc(100vh - 145px));background:#fff;border-radius:18px;box-shadow:0 16px 55px #102a4340;z-index:1041;display:none;overflow:hidden;border:1px solid #e6ebf2;flex-direction:column}
    .pims-chat-panel.is-open{display:flex;animation:pims-chat-in .18s ease-out}
    @keyframes pims-chat-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
    .pims-chat-head{background:#3549e8;color:#fff;padding:15px 17px;display:flex;align-items:center;gap:11px}
    .pims-chat-avatar{width:38px;height:38px;border-radius:50%;background:#fff;color:#3549e8;display:grid;place-items:center;font-size:21px}
    .pims-chat-head strong{display:block;font-size:15px}.pims-chat-head small{opacity:.82}
    .pims-chat-close{margin-left:auto;border:0;background:transparent;color:white;font-size:24px;line-height:1;cursor:pointer;padding:4px 7px}
    .pims-chat-messages{flex:1;overflow:auto;padding:16px;background:#f7f9fc;display:flex;flex-direction:column;gap:11px}
    .pims-chat-message{max-width:86%;padding:10px 12px;border-radius:14px;font-size:14px;line-height:1.45;white-space:pre-wrap;overflow-wrap:anywhere}
    .pims-chat-message.bot{align-self:flex-start;background:white;color:#26364a;border:1px solid #e8edf3;border-bottom-left-radius:4px}
    .pims-chat-message.user{align-self:flex-end;background:#3549e8;color:#fff;border-bottom-right-radius:4px}
    .pims-chat-suggestions{display:flex;flex-wrap:wrap;gap:7px;margin-top:9px}
    .pims-chat-suggestions button{background:#fff;border:1px solid #d9defc;color:#3549e8;border-radius:16px;padding:5px 9px;font-size:12px;cursor:pointer}
    .pims-chat-form{display:flex;gap:8px;padding:12px;border-top:1px solid #edf0f4;background:#fff}
    .pims-chat-form input{flex:1;min-width:0;border:1px solid #dce2ea;border-radius:22px;padding:10px 13px;font-size:14px;outline:none}
    .pims-chat-form input:focus{border-color:#3549e8;box-shadow:0 0 0 3px #3549e81a}
    .pims-chat-form button{width:40px;height:40px;border:0;border-radius:50%;background:#3549e8;color:white;font-size:18px;cursor:pointer}
    .pims-chat-note{text-align:center;color:#8a96a6;font-size:11px;padding:0 12px 9px;background:#fff}
    @media(max-width:575px){.pims-chat-launcher{right:16px;bottom:16px;width:62px;height:62px}.pims-chat-panel{right:12px;bottom:88px;height:min(520px,calc(100vh - 110px))}}
</style>

<button class="pims-chat-launcher" id="pimsChatLauncher" type="button" aria-label="Mở trợ lý PIMS" aria-expanded="false" aria-controls="pimsChatPanel">
    <svg viewBox="0 0 64 64" aria-hidden="true"><path fill="currentColor" d="M32 5C17 5 6 15 6 29c0 9 5 16 13 20l-2 9 11-5c2 .5 3 .7 5 .7 15 0 27-10 27-24S47 5 32 5Z"/><rect x="14" y="17" width="36" height="25" rx="12.5" fill="white"/><path d="M22 29q4-4 8 0m5 0q4-4 8 0m-11 5q3 3 6 0" fill="none" stroke="#3549e8" stroke-width="2.5" stroke-linecap="round"/></svg>
</button>
<section class="pims-chat-panel" id="pimsChatPanel" aria-label="Trợ lý PIMS" aria-hidden="true">
    <header class="pims-chat-head"><div class="pims-chat-avatar" aria-hidden="true">✦</div><div><strong>Trợ lý PIMS</strong><small id="pimsChatScope">Hỗ trợ theo trang hiện tại</small></div><button class="pims-chat-close" id="pimsChatClose" type="button" aria-label="Đóng chat">×</button></header>
    <div class="pims-chat-messages" id="pimsChatMessages" aria-live="polite">
        <div class="pims-chat-message bot">Xin chào! Mình là trợ lý PIMS. Bạn cần hỗ trợ thao tác nào trong hệ thống?</div>
        <div class="pims-chat-suggestions" id="pimsChatSuggestions"></div>
    </div>
    <form class="pims-chat-form" id="pimsChatForm"><input id="pimsChatInput" type="text" maxlength="500" placeholder="Nhập câu hỏi của bạn..." autocomplete="off" aria-label="Nhập câu hỏi"><button type="submit" aria-label="Gửi tin nhắn">➤</button></form>
    <div class="pims-chat-note">Câu trả lời dựa trên cẩm nang PIMS; không gửi thông tin bệnh nhân.</div>
</section>

<script>
(() => {
    const launcher = document.getElementById('pimsChatLauncher');
    const panel = document.getElementById('pimsChatPanel');
    const close = document.getElementById('pimsChatClose');
    const form = document.getElementById('pimsChatForm');
    const input = document.getElementById('pimsChatInput');
    const messages = document.getElementById('pimsChatMessages');
    const currentPage = @json(request()->route()?->getName() ?? 'dashboard');
    const currentRole = @json($currentUser['role_code'] ?? '');
    const chatUserKey = @json($currentUser['id'] ?? $currentUser['email'] ?? 'user');
    const chatStorageKey = `pims-chat-${chatUserKey}`;
    let savedChat = null;
    try {
        const navigationType = performance.getEntriesByType('navigation')[0]?.type;
        if (navigationType === 'reload') sessionStorage.removeItem(chatStorageKey);
        else savedChat = JSON.parse(sessionStorage.getItem(chatStorageKey) || 'null');
    } catch (error) {
        savedChat = null;
    }
    const pageInfo = currentPage.startsWith('prescriptions.')
        ? ['Đơn thuốc', ['Trạng thái đơn có nghĩa là gì?', 'Điều kiện duyệt đơn là gì?']]
        : currentPage.startsWith('inventory.receipts')
            ? ['Nhập kho', ['Tôi cần điền thông tin nào cho lô?', 'Lỗi mã lô trùng nghĩa là gì?']]
            : currentPage === 'inventory.batches'
                ? ['Tồn theo lô', ['Tồn theo lô hiển thị những gì?', 'Lô hết hạn được tính như thế nào?']]
                : currentPage === 'inventory.movements'
                    ? ['Biến động kho', ['Tôi xem lịch sử thay đổi kho thế nào?', 'Những nghiệp vụ nào làm thay đổi tồn?']]
                    : currentPage.startsWith('inventory.disposals')
                        ? ['Xuất hủy', ['Thông tin nào cần kiểm tra trước khi xuất hủy?', 'Lỗi không đủ tồn xử lý thế nào?']]
                        : currentPage === 'inventory.alerts'
                            ? ['Cảnh báo', ['Cảnh báo hạn dùng được tính thế nào?', 'Cảnh báo tồn thấp nghĩa là gì?']]
                            : currentPage.startsWith('reports.')
                                ? ['Báo cáo', ['Báo cáo nào có trong PIMS?', 'Tôi có thể tải báo cáo định dạng nào?']]
                                : currentPage.startsWith('users.')
                                    ? ['Quản lý tài khoản', ['Tôi có thể quản lý vai trò nào?', 'Vì sao không thể tự khóa tài khoản?']]
                                    : currentPage === 'profile.password'
                                        ? ['Đổi mật khẩu', ['Tôi cần làm gì nếu quên mật khẩu?', 'Tôi nên bảo vệ mật khẩu thế nào?']]
                                        : currentPage.startsWith('medicines.')
                                            ? ['Danh mục thuốc', ['Tôi có thể sửa thông tin thuốc nào?', 'Vì sao không xóa được thuốc?']]
                                            : currentPage.startsWith('suppliers.')
                                                    ? ['Nhà cung cấp', ['Từng bước ngừng hoạt động một nhà cung cấp?', 'Ngừng hoạt động khác gì với xóa?']]
                                                : ['Tổng quan', ['Trang tổng quan hiển thị thông tin gì?', 'Trợ lý có xem được dữ liệu kho hiện tại không?']];
    if (currentPage.startsWith('prescriptions.') && currentRole === 'PHARMACIST') {
        pageInfo[0] = 'Đơn thuốc / Thanh toán';
        pageInfo[1] = ['Từng bước tính tiền và duyệt đơn thế nào?', 'Khi nào bấm Xác nhận đã nhận tiền?'];
    } else if (currentPage.startsWith('prescriptions.') && currentRole === 'DOCTOR') {
        pageInfo[0] = 'Kê đơn / Lịch sử đơn';
        pageInfo[1] = ['Từng bước tạo đơn thuốc thế nào?', 'Thông tin thuốc nào hiển thị khi kê đơn?'];
    }
    document.getElementById('pimsChatScope').textContent = `Hỗ trợ trang: ${pageInfo[0]}`;
    const suggestions = document.getElementById('pimsChatSuggestions');
    pageInfo[1].forEach((question) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = question;
        button.addEventListener('click', () => send(question));
        suggestions.appendChild(button);
    });
    const setOpen = (open) => { panel.classList.toggle('is-open', open); panel.setAttribute('aria-hidden', String(!open)); launcher.setAttribute('aria-expanded', String(open)); if (open) input.focus(); persistChat(); };
    launcher.addEventListener('click', () => setOpen(!panel.classList.contains('is-open')));
    close.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') setOpen(false); });

    const persistChat = () => {
        try {
            const history = [...messages.querySelectorAll('.pims-chat-message')].slice(-60).map((bubble) => ({
                text: bubble.textContent,
                type: bubble.classList.contains('user') ? 'user' : 'bot',
            }));
            sessionStorage.setItem(chatStorageKey, JSON.stringify({ history, open: panel.classList.contains('is-open') }));
        } catch (error) {}
    };
    const addMessage = (text, type) => { const bubble = document.createElement('div'); bubble.className = `pims-chat-message ${type}`; bubble.textContent = text; messages.appendChild(bubble); messages.scrollTop = messages.scrollHeight; persistChat(); };
    if (Array.isArray(savedChat?.history) && savedChat.history.length) {
        messages.querySelectorAll('.pims-chat-message').forEach((bubble) => bubble.remove());
        savedChat.history.forEach((item) => addMessage(String(item.text || ''), item.type === 'user' ? 'user' : 'bot'));
    }
    setOpen(Boolean(savedChat?.open));
    const send = async (value) => {
        const question = value.trim();
        if (!question) return;
        addMessage(question, 'user');
        input.disabled = true;
        form.querySelector('button').disabled = true;
        const waiting = document.createElement('div');
        waiting.className = 'pims-chat-message bot';
        waiting.textContent = 'Đang tra cẩm nang và tạo câu trả lời. Lần đầu có thể lâu hơn khi Ollama nạp model...';
        messages.appendChild(waiting);
        messages.scrollTop = messages.scrollHeight;
        try {
            const response = await fetch(@json(route('assistant.chat')), {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ message: question, page: currentPage }),
            });
            const data = await response.json();
            waiting.textContent = response.ok ? data.answer : (data.message || 'Trợ lý đang bận. Bạn thử lại sau nhé.');
        } catch (error) {
            waiting.textContent = 'Không kết nối được với trợ lý. Bạn thử lại sau nhé.';
        } finally {
            persistChat();
            input.disabled = false;
            form.querySelector('button').disabled = false;
            input.focus();
            messages.scrollTop = messages.scrollHeight;
        }
    };
    form.addEventListener('submit', (event) => { event.preventDefault(); send(input.value); input.value = ''; });
    document.querySelectorAll('form').forEach((logoutForm) => {
        if (logoutForm.action.endsWith('/logout')) logoutForm.addEventListener('submit', () => sessionStorage.removeItem(chatStorageKey));
    });
})();
</script>
