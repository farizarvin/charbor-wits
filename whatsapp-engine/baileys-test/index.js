import { makeWASocket, DisconnectReason, useMultiFileAuthState } from 'baileys';
import qrcodeTerminal from 'qrcode-terminal';
import { rmSync, existsSync } from 'fs';

async function startConnection() {
    console.log('🚀 Memulai koneksi WhatsApp...\n');

    const { state, saveCreds } = await useMultiFileAuthState('auth_info');

    const sock = makeWASocket({
        printQRInTerminal: false,
        auth: state,
        logger: {
            level: 'silent',
            trace: () => { }, debug: () => { }, info: () => { },
            warn: () => { }, error: () => { }, fatal: () => { },
            child: () => ({
                trace: () => { }, debug: () => { }, info: () => { },
                warn: () => { }, error: () => { }, fatal: () => { }
            })
        },
        browser: ['Chrome', 'Chrome', '110.0.0'],
        connectTimeoutMs: 30000,
    });

    sock.ev.on('connection.update', async (update) => {
        const { connection, lastDisconnect, qr } = update;

        if (qr) {
            console.clear();
            console.log('✅ QR CODE BERHASIL! Scan dengan WhatsApp di HP Anda:\n');
            qrcodeTerminal.generate(qr, { small: true });
            console.log('\n⏳ QR berlaku 60 detik. Scan sekarang!\n');
        }

        if (connection === 'open') {
            console.log('🎉 WhatsApp TERHUBUNG SUKSES!');
            process.exit(0);
        }

        if (connection === 'close') {
            const statusCode = lastDisconnect?.error?.output?.statusCode;
            const reason = lastDisconnect?.error?.message;
            console.log(`Koneksi terputus. Kode: ${statusCode}, Alasan: ${reason}`);

            if (statusCode === 405 || statusCode === 401) {
                console.log('Session tidak valid, reset dan mencoba ulang dalam 3 detik...');
                if (existsSync('auth_info')) rmSync('auth_info', { recursive: true });
                setTimeout(startConnection, 3000);
            } else if (statusCode !== DisconnectReason.loggedOut) {
                console.log('Mencoba reconnect dalam 5 detik...');
                setTimeout(startConnection, 5000);
            }
        }
    });

    sock.ev.on('creds.update', saveCreds);
}

startConnection();
