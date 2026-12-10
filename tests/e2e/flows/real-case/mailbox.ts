import { createServer, type Server } from 'node:net';
import { expect } from '@playwright/test';

/** Harus sama dengan MAIL_PORT untuk E2E_REAL_CASE di tests/e2e/start-server.sh. */
const PORT = 8025;

export type Mail = { to: string[]; subject: string };

/**
 * Server SMTP kecil di 127.0.0.1 yang menampung email aplikasi selama real case. Tidak ada email yang keluar dari laptop.
 */
export class Mailbox {
  readonly mails: Mail[] = [];
  private server?: Server;

  async open(): Promise<void> {
    this.server = createServer((socket) => {
      let buffer = '';
      let to: string[] = [];
      let readingData = false;
      const reply = (line: string) => socket.write(line + '\r\n');
      socket.on('error', () => socket.destroy());
      reply('220 real-case');
      socket.on('data', (chunk) => {
        buffer += chunk.toString('utf8');
        for (;;) {
          const separator = readingData ? '\r\n.\r\n' : '\r\n';
          const end = buffer.indexOf(separator);
          if (end < 0) {
            return;
          }
          const part = buffer.slice(0, end);
          buffer = buffer.slice(end + separator.length);
          if (readingData) {
            this.mails.push({ to, subject: subjectOf(part) });
            to = [];
            readingData = false;
            reply('250 OK');
          } else if (/^RCPT TO:/i.test(part)) {
            to.push(part.replace(/^RCPT TO:\s*<([^>]*)>.*$/i, '$1').toLowerCase());
            reply('250 OK');
          } else if (/^DATA/i.test(part)) {
            readingData = true;
            reply('354 Kirim isi email');
          } else if (/^QUIT/i.test(part)) {
            reply('221 Selesai');
            socket.end();
          } else {
            reply('250 OK');
          }
        }
      });
    });
    await new Promise<void>((resolve, reject) => {
      this.server!.once('error', reject).listen(PORT, '127.0.0.1', resolve);
    });
  }

  /** Email dikirim setelah halaman merespons, jadi ditunggu. Mengembalikan semua email yang subjeknya cocok. */
  async expectMail(subject: RegExp): Promise<Mail[]> {
    await expect.poll(() => this.mails.filter((mail) => subject.test(mail.subject)).length, { message: `Email ${subject}` }).toBeGreaterThan(0);
    return this.mails.filter((mail) => subject.test(mail.subject));
  }

  clear(): void {
    this.mails.length = 0;
  }

  async close(): Promise<void> {
    await new Promise<void>((resolve) => (this.server ? this.server.close(() => resolve()) : resolve()));
  }
}

/** Subjek dari header email, termasuk yang dilipat beberapa baris dan dikodekan (=?utf-8?Q?…?= atau =?utf-8?B?…?=). */
function subjectOf(message: string): string {
  const headers = message.split('\r\n\r\n')[0].replace(/\r\n[ \t]+/g, ' ');
  const raw = /^Subject: (.*)$/im.exec(headers)?.[1] ?? '';
  return raw.replace(/\?=\s+=\?/g, '?==?').replace(/=\?utf-8\?([QB])\?([^?]*)\?=/gi, (_, encoding: string, text: string) => (
    encoding.toUpperCase() === 'B'
      ? Buffer.from(text, 'base64').toString('utf8')
      : Buffer.from(text.replace(/_/g, ' ').replace(/=([0-9A-F]{2})/gi, (__, hex: string) => String.fromCharCode(parseInt(hex, 16))), 'latin1').toString('utf8')
  ));
}
