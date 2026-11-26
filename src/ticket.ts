import QRCode from 'qrcode';

interface TicketPayload {
  ticketUrl: string;
  ticketCode: string;
  seriesName: string;
  editionName: string;
  participantName: string;
  instagram: string;
  attendanceCategory: string;
  dateLabel: string;
  timeLabel: string;
  venue: string;
  status: string;
  logoUrl: string;
}

function loadTicketData(): TicketPayload | null {
  const el = document.getElementById('penalis-event-ticket-data');
  if (!el || !el.textContent) {
    return null;
  }
  try {
    return JSON.parse(el.textContent) as TicketPayload;
  } catch {
    return null;
  }
}

function loadImage(src: string): Promise<HTMLImageElement | null> {
  return new Promise((resolve) => {
    if (!src) {
      resolve(null);
      return;
    }
    const img = new Image();
    img.crossOrigin = 'anonymous';
    img.onload = () => resolve(img);
    img.onerror = () => resolve(null);
    img.src = src;
  });
}

function drawWrappedText(
  ctx: CanvasRenderingContext2D,
  text: string,
  x: number,
  y: number,
  maxWidth: number,
  lineHeight: number,
  maxLines = 3
): number {
  const words = text.trim().split(/\s+/);
  let line = '';
  let currentY = y;
  let lineCount = 0;

  for (let i = 0; i < words.length; i += 1) {
    const testLine = line ? `${line} ${words[i]}` : words[i];
    if (ctx.measureText(testLine).width > maxWidth && line) {
      lineCount += 1;
      if (lineCount >= maxLines) {
        ctx.fillText(`${line}...`, x, currentY);
        return currentY + lineHeight;
      }
      ctx.fillText(line, x, currentY);
      line = words[i];
      currentY += lineHeight;
    } else {
      line = testLine;
    }
  }

  if (line) {
    ctx.fillText(line, x, currentY);
    currentY += lineHeight;
  }

  return currentY;
}

async function renderDownloadableTicket(data: TicketPayload): Promise<string> {
  const width = 1080;
  const height = 1350;
  const canvas = document.createElement('canvas');
  canvas.width = width;
  canvas.height = height;
  const ctx = canvas.getContext('2d');
  if (!ctx) {
    throw new Error('Canvas unavailable');
  }

  // Outer warm paper background
  ctx.fillStyle = '#f5f2ec';
  ctx.fillRect(0, 0, width, height);

  // Main ticket card container
  const cardX = 64;
  const cardY = 64;
  const cardW = width - 128;
  const cardH = height - 128;
  const radius = 36;

  ctx.save();
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.clip();

  // White body
  ctx.fillStyle = '#ffffff';
  ctx.fillRect(cardX, cardY, cardW, cardH);

  // Top dark violet gradient header
  const headerH = 310;
  const grad = ctx.createLinearGradient(cardX, cardY, cardX + cardW, cardY + headerH);
  grad.addColorStop(0, '#1f1635');
  grad.addColorStop(1, '#4c1d95');
  ctx.fillStyle = grad;
  ctx.fillRect(cardX, cardY, cardW, headerH);

  // Brand logo or wordmark
  const logoImg = await loadImage(data.logoUrl);
  if (logoImg && logoImg.naturalWidth > 0) {
    const logoH = 44;
    const logoW = (logoImg.naturalWidth / logoImg.naturalHeight) * logoH;
    const off = document.createElement('canvas');
    off.width = Math.ceil(logoW);
    off.height = logoH;
    const octx = off.getContext('2d');
    if (octx) {
      octx.drawImage(logoImg, 0, 0, logoW, logoH);
      octx.globalCompositeOperation = 'source-in';
      octx.fillStyle = '#ffffff';
      octx.fillRect(0, 0, logoW, logoH);
      ctx.drawImage(off, cardX + 56, cardY + 48);
    }
  } else {
    ctx.fillStyle = '#ffffff';
    ctx.font = '700 32px system-ui, -apple-system, sans-serif';
    ctx.fillText('PENALIS', cardX + 56, cardY + 82);
  }

  // E-ticket badge
  ctx.fillStyle = 'rgba(255,255,255,0.16)';
  ctx.beginPath();
  ctx.roundRect(cardX + cardW - 220, cardY + 48, 164, 42, 21);
  ctx.fill();
  ctx.fillStyle = '#ffffff';
  ctx.font = '700 18px system-ui, -apple-system, sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('E-TIKET RESMI', cardX + cardW - 138, cardY + 75);
  ctx.textAlign = 'left';

  // Series eyebrow & Edition title
  ctx.fillStyle = '#d8b4fe';
  ctx.font = '700 22px system-ui, -apple-system, sans-serif';
  ctx.fillText(data.seriesName.toUpperCase(), cardX + 56, cardY + 148);

  ctx.fillStyle = '#ffffff';
  ctx.font = '800 42px system-ui, -apple-system, sans-serif';
  drawWrappedText(ctx, data.editionName, cardX + 56, cardY + 204, cardW - 112, 52, 2);

  // Dashed divider
  ctx.strokeStyle = '#d6cfc4';
  ctx.lineWidth = 3;
  ctx.setLineDash([12, 10]);
  ctx.beginPath();
  ctx.moveTo(cardX + 44, cardY + headerH + 34);
  ctx.lineTo(cardX + cardW - 44, cardY + headerH + 34);
  ctx.stroke();
  ctx.setLineDash([]);

  // QR Code centered
  const qrCanvas = document.createElement('canvas');
  await QRCode.toCanvas(qrCanvas, data.ticketUrl, {
    width: 340,
    margin: 2,
    errorCorrectionLevel: 'M',
    color: { dark: '#1c1917', light: '#ffffff' },
  });

  const qrBoxSize = 372;
  const qrBoxX = cardX + (cardW - qrBoxSize) / 2;
  const qrBoxY = cardY + headerH + 74;

  ctx.fillStyle = '#fbfaf8';
  ctx.strokeStyle = '#e5e0d8';
  ctx.lineWidth = 2;
  ctx.beginPath();
  ctx.roundRect(qrBoxX, qrBoxY, qrBoxSize, qrBoxSize, 24);
  ctx.fill();
  ctx.stroke();
  ctx.drawImage(qrCanvas, qrBoxX + 16, qrBoxY + 16, 340, 340);

  // Ticket code
  ctx.fillStyle = '#1c1917';
  ctx.font = '700 30px ui-monospace, SFMono-Regular, Menlo, monospace';
  ctx.textAlign = 'center';
  ctx.fillText(data.ticketCode, cardX + cardW / 2, qrBoxY + qrBoxSize + 48);
  ctx.textAlign = 'left';

  // Participant & event details block
  const infoStartY = qrBoxY + qrBoxSize + 96;
  const leftX = cardX + 56;
  const colW = (cardW - 140) / 2;

  const drawField = (label: string, value: string, x: number, y: number, maxW: number): number => {
    ctx.fillStyle = '#78716c';
    ctx.font = '700 18px system-ui, -apple-system, sans-serif';
    ctx.fillText(label.toUpperCase(), x, y);
    ctx.fillStyle = '#1c1917';
    ctx.font = '700 28px system-ui, -apple-system, sans-serif';
    return drawWrappedText(ctx, value || '-', x, y + 36, maxW, 34, 2);
  };

  const row1Bottom = Math.max(
    drawField('Nama Peserta', data.participantName, leftX, infoStartY, colW),
    drawField('Instagram', data.instagram, leftX + colW + 28, infoStartY, colW)
  );

  const row2Y = row1Bottom + 24;
  const dateAndTime = [data.dateLabel, data.timeLabel].filter(Boolean).join(' · ');
  const row2Bottom = Math.max(
    drawField('Hadir Sebagai', data.attendanceCategory, leftX, row2Y, colW),
    drawField('Jadwal', dateAndTime || 'Menyusul', leftX + colW + 28, row2Y, colW)
  );

  if (data.venue) {
    drawField('Lokasi', data.venue, leftX, row2Bottom + 24, cardW - 112);
  }

  // Footer strip
  ctx.fillStyle = '#f7f9f8';
  ctx.fillRect(cardX, cardY + cardH - 76, cardW, 76);
  ctx.fillStyle = '#57534e';
  ctx.font = '600 20px system-ui, -apple-system, sans-serif';
  ctx.textAlign = 'center';
  ctx.fillText('Tunjukkan QR Code ini kepada panitia saat registrasi ulang · penalis.com/event', cardX + cardW / 2, cardY + cardH - 30);

  ctx.restore();

  // Outer card border
  ctx.strokeStyle = '#e5e0d8';
  ctx.lineWidth = 3;
  ctx.beginPath();
  ctx.roundRect(cardX, cardY, cardW, cardH, radius);
  ctx.stroke();

  return canvas.toDataURL('image/png');
}

async function initTicketPage(): Promise<void> {
  const data = loadTicketData();
  if (!data) {
    return;
  }

  const qrCanvas = document.getElementById('pe-ticket-qr-canvas') as HTMLCanvasElement | null;
  if (qrCanvas) {
    try {
      await QRCode.toCanvas(qrCanvas, data.ticketUrl, {
        width: 220,
        margin: 2,
        errorCorrectionLevel: 'M',
        color: { dark: '#1c1917', light: '#ffffff' },
      });
    } catch {
      // Canvas fallback silently ignored if blocked
    }
  }

  const feedback = document.getElementById('pe-ticket-feedback');
  const setFeedback = (msg: string) => {
    if (feedback) {
      feedback.textContent = msg;
    }
  };

  const downloadBtn = document.getElementById('pe-download-ticket-btn') as HTMLButtonElement | null;
  if (downloadBtn) {
    downloadBtn.addEventListener('click', async () => {
      const original = downloadBtn.textContent || 'Unduh Tiket (PNG)';
      downloadBtn.disabled = true;
      downloadBtn.textContent = 'Menyiapkan PNG...';
      try {
        const pngUrl = await renderDownloadableTicket(data);
        const a = document.createElement('a');
        a.href = pngUrl;
        a.download = `tiket-${data.ticketCode.toLowerCase()}.png`;
        document.body.appendChild(a);
        a.click();
        a.remove();
        setFeedback('Gambar tiket berhasil diunduh.');
      } catch {
        setFeedback('Gagal membuat gambar tiket. Kamu tetap bisa screenshot halaman ini.');
      } finally {
        downloadBtn.disabled = false;
        downloadBtn.textContent = original;
      }
    });
  }

  const shareBtn = document.getElementById('pe-share-ticket-btn') as HTMLButtonElement | null;
  if (shareBtn) {
    shareBtn.addEventListener('click', async () => {
      const shareTitle = `Tiket ${data.seriesName} — ${data.editionName}`;
      if (navigator.share) {
        try {
          await navigator.share({
            title: shareTitle,
            text: `Tiket digital Penalis (${data.ticketCode})`,
            url: data.ticketUrl,
          });
          return;
        } catch {
          // User cancelled or share unsupported; fall back to clipboard.
        }
      }

      try {
        await navigator.clipboard.writeText(data.ticketUrl);
        setFeedback('Tautan tiket berhasil disalin ke clipboard.');
      } catch {
        setFeedback('Salin tautan langsung dari address bar browser.');
      }
    });
  }
}

void initTicketPage();
