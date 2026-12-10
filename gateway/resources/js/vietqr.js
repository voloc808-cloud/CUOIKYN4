const tlv = (tag, value) => {
    if (value.length > 99) throw new Error('Trường VietQR quá dài');
    return tag + String(value.length).padStart(2, '0') + value;
};

export function makeVietQRContent({ bankId, accountId, amount, description }) {
    if (!/^\d{6}$/.test(bankId) || !/^[0-9]{1,19}$/.test(accountId) || !Number.isSafeInteger(amount) || amount <= 0) {
        throw new Error('Thông tin nhận tiền không hợp lệ');
    }
    const note = String(description).replace(/[^A-Za-z0-9 -]/g, '').slice(0, 25);
    const beneficiary = tlv('00', bankId) + tlv('01', accountId);
    const merchantAccount = tlv('00', 'A000000727') + tlv('01', beneficiary) + tlv('02', 'QRIBFTTA');
    const payload = tlv('00', '01') + tlv('01', '12') + tlv('38', merchantAccount)
        + tlv('53', '704') + tlv('54', String(amount)) + tlv('58', 'VN')
        + (note ? tlv('62', tlv('08', note)) : '') + '6304';
    let crc = 0xffff;
    for (const character of payload) {
        crc ^= character.charCodeAt(0) << 8;
        for (let i = 0; i < 8; i++) crc = (crc & 0x8000) ? ((crc << 1) ^ 0x1021) & 0xffff : (crc << 1) & 0xffff;
    }
    return payload + crc.toString(16).toUpperCase().padStart(4, '0');
}
