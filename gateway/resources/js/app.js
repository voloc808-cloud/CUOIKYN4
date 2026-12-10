import './bootstrap';
import QRCode from 'qrcode';
import { makeVietQRContent } from './vietqr';

const paymentCanvas = document.getElementById('payment-qr');
if (paymentCanvas) {
    const errorMessage = document.getElementById('payment-qr-error');
    try {
        const payment = JSON.parse(paymentCanvas.dataset.payment);
        const content = makeVietQRContent(payment);
        QRCode.toCanvas(paymentCanvas, content, { width: 240, margin: 2 }).then(() => {
            if (errorMessage) errorMessage.textContent = '';
        }).catch(() => {
            if (errorMessage) errorMessage.textContent = 'Không vẽ được mã QR.';
        });
    } catch (error) {
        if (errorMessage) errorMessage.textContent = 'Không tạo được mã QR. Hãy kiểm tra cấu hình tài khoản nhận tiền.';
    }
}
