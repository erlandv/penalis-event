import { BrowserQRCodeReader, IScannerControls } from '@zxing/browser';

interface CheckinConfig {
  endpoint: string;
  nonce: string;
}

interface CheckinParticipant {
  name: string;
  instagram: string;
  attendanceCategory: string;
  ticketCode: string;
  eventTitle: string;
  checkedInAt?: string;
}

interface CheckinResponse {
  ok: boolean;
  code: 'checked_in' | 'already_checked_in' | 'cancelled' | 'invalid' | string;
  message: string;
  participant?: CheckinParticipant;
}

function loadConfig(): CheckinConfig | null {
  const el = document.getElementById('penalis-event-checkin-data');
  if (!el || !el.textContent) {
    return null;
  }
  try {
    return JSON.parse(el.textContent) as CheckinConfig;
  } catch {
    return null;
  }
}

function playBeep(kind: 'success' | 'warn' | 'error'): void {
  try {
    const AudioCtx = window.AudioContext || (window as unknown as { webkitAudioContext: typeof AudioContext }).webkitAudioContext;
    if (!AudioCtx) {
      return;
    }
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.connect(gain);
    gain.connect(ctx.destination);

    if (kind === 'success') {
      osc.type = 'sine';
      osc.frequency.setValueAtTime(784, ctx.currentTime);
      osc.frequency.setValueAtTime(1046, ctx.currentTime + 0.08);
      gain.gain.setValueAtTime(0.14, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.24);
      osc.start();
      osc.stop(ctx.currentTime + 0.25);
    } else {
      osc.type = 'triangle';
      osc.frequency.setValueAtTime(kind === 'warn' ? 440 : 280, ctx.currentTime);
      gain.gain.setValueAtTime(0.16, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.28);
      osc.start();
      osc.stop(ctx.currentTime + 0.3);
    }
  } catch {
    // Audio feedback is optional
  }
}

function escapeHtml(value: string): string {
  return value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

async function initCheckinScanner(): Promise<void> {
  const config = loadConfig();
  if (!config) {
    return;
  }

  const videoEl = document.getElementById('pe-scanner-video') as HTMLVideoElement | null;
  const statusEl = document.getElementById('pe-scanner-status');
  const toggleBtn = document.getElementById('pe-scanner-toggle-btn') as HTMLButtonElement | null;
  const cameraSelect = document.getElementById('pe-camera-select') as HTMLSelectElement | null;
  const resultEl = document.getElementById('pe-checkin-result');
  const manualForm = document.getElementById('pe-manual-checkin-form') as HTMLFormElement | null;
  const manualInput = document.getElementById('pe-manual-token') as HTMLInputElement | null;
  const manualBtn = document.getElementById('pe-manual-submit-btn') as HTMLButtonElement | null;
  const historyList = document.getElementById('pe-history-list');
  const historyCount = document.getElementById('pe-history-count');

  const reader = new BrowserQRCodeReader();
  let controls: IScannerControls | null = null;
  let scanning = false;
  let inFlight = false;
  let lastToken = '';
  let lastTokenAt = 0;
  let totalScans = 0;

  const setStatus = (text: string) => {
    if (statusEl) {
      statusEl.textContent = text;
    }
  };

  const appendHistory = (res: CheckinResponse) => {
    if (!historyList) {
      return;
    }
    if (totalScans === 0) {
      historyList.innerHTML = '';
    }
    totalScans += 1;
    if (historyCount) {
      historyCount.textContent = `${totalScans} scan`;
    }

    const now = new Date();
    const timeStr = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
    const badgeClass =
      res.code === 'checked_in'
        ? 'pe-badge--open'
        : res.code === 'already_checked_in'
          ? 'pe-badge--full'
          : 'pe-badge--cancelled';
    const badgeLabel =
      res.code === 'checked_in'
        ? 'Hadir'
        : res.code === 'already_checked_in'
          ? 'Sudah Hadir'
          : 'Ditolak';

    const title = res.participant
      ? `${res.participant.name} (${res.participant.ticketCode})`
      : res.message;

    const li = document.createElement('li');
    li.className = 'pe-history-item';
    li.innerHTML = `
      <div>
        <strong>${escapeHtml(title)}</strong>
        <div class="pe-muted">${escapeHtml(timeStr)}${res.participant ? ` &middot; ${escapeHtml(res.participant.attendanceCategory)}` : ''}</div>
      </div>
      <span class="pe-badge ${badgeClass}">${badgeLabel}</span>
    `;
    historyList.prepend(li);
  };

  const renderResult = (res: CheckinResponse) => {
    if (!resultEl) {
      return;
    }
    const tone =
      res.ok && res.code === 'checked_in'
        ? 'success'
        : res.code === 'already_checked_in'
          ? 'warning'
          : 'danger';

    resultEl.className = `pe-checkin-result pe-checkin-result--${tone}`;
    resultEl.hidden = false;

    const p = res.participant;
    const metaHtml = p
      ? `<p class="pe-checkin-result__meta">
          <strong>${escapeHtml(p.name)}</strong> (${escapeHtml(p.instagram)})<br>
          ${escapeHtml(p.attendanceCategory)} &middot; <code>${escapeHtml(p.ticketCode)}</code><br>
          <span>${escapeHtml(p.eventTitle)}</span>
        </p>`
      : '';

    resultEl.innerHTML = `
      <p class="pe-checkin-result__title">${escapeHtml(res.message)}</p>
      ${metaHtml}
    `;
  };

  const submitToken = async (rawValue: string, fromCamera: boolean): Promise<void> => {
    const trimmed = rawValue.trim();
    if (!trimmed) {
      return;
    }

    const now = Date.now();
    if (fromCamera && trimmed === lastToken && now - lastTokenAt < 3500) {
      return;
    }
    if (inFlight) {
      return;
    }

    inFlight = true;
    lastToken = trimmed;
    lastTokenAt = now;
    if (fromCamera) {
      setStatus('Memverifikasi tiket...');
    }

    try {
      const response = await fetch(config.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-WP-Nonce': config.nonce,
        },
        body: JSON.stringify({ token: trimmed }),
      });

      const data = (await response.json().catch(() => ({
        ok: false,
        code: 'invalid',
        message: 'Respons server tidak valid.',
      }))) as CheckinResponse;

      renderResult(data);
      appendHistory(data);

      if (data.ok && data.code === 'checked_in') {
        playBeep('success');
      } else if (data.code === 'already_checked_in') {
        playBeep('warn');
      } else {
        playBeep('error');
      }
    } catch {
      const errRes: CheckinResponse = {
        ok: false,
        code: 'network_error',
        message: 'Koneksi gagal. Periksa jaringan lalu coba pindai lagi.',
      };
      renderResult(errRes);
      playBeep('error');
    } finally {
      inFlight = false;
      if (scanning) {
        setStatus('Kamera aktif — arahkan ke QR Code tiket peserta');
      }
    }
  };

  const stopCamera = () => {
    if (controls) {
      controls.stop();
      controls = null;
    }
    scanning = false;
    if (toggleBtn) {
      toggleBtn.textContent = 'Aktifkan Kamera';
    }
    setStatus('Kamera nonaktif. Klik "Aktifkan Kamera" untuk mulai memindai.');
  };

  const startCamera = async (preferredDeviceId?: string) => {
    if (!videoEl) {
      return;
    }
    stopCamera();
    setStatus('Meminta izin akses kamera...');

    try {
      const devices = await BrowserQRCodeReader.listVideoInputDevices();
      if (cameraSelect && devices.length > 0) {
        cameraSelect.innerHTML = '';
        devices.forEach((dev, idx) => {
          const opt = document.createElement('option');
          opt.value = dev.deviceId;
          opt.textContent = dev.label || `Kamera ${idx + 1}`;
          cameraSelect.appendChild(opt);
        });
        cameraSelect.hidden = devices.length <= 1;
      }

      let deviceId = preferredDeviceId;
      if (!deviceId && devices.length > 0) {
        const rear = devices.find((d) => /back|rear|environment/i.test(d.label));
        deviceId = rear ? rear.deviceId : devices[0].deviceId;
      }
      if (cameraSelect && deviceId) {
        cameraSelect.value = deviceId;
      }

      controls = await reader.decodeFromVideoDevice(deviceId, videoEl, (result) => {
        if (result) {
          void submitToken(result.getText(), true);
        }
      });

      scanning = true;
      if (toggleBtn) {
        toggleBtn.textContent = 'Hentikan Kamera';
      }
      setStatus('Kamera aktif — arahkan ke QR Code tiket peserta');
    } catch {
      scanning = false;
      if (toggleBtn) {
        toggleBtn.textContent = 'Coba Aktifkan Kamera';
      }
      setStatus('Kamera tidak tersedia atau izin ditolak. Gunakan input manual di bawah.');
    }
  };

  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      if (scanning) {
        stopCamera();
      } else {
        void startCamera(cameraSelect?.value || undefined);
      }
    });
  }

  if (cameraSelect) {
    cameraSelect.addEventListener('change', () => {
      if (scanning) {
        void startCamera(cameraSelect.value);
      }
    });
  }

  if (manualForm && manualInput) {
    manualForm.addEventListener('submit', async (event) => {
      event.preventDefault();
      const val = manualInput.value.trim();
      if (!val) {
        return;
      }
      if (manualBtn) {
        manualBtn.disabled = true;
      }
      await submitToken(val, false);
      manualInput.value = '';
      manualInput.focus();
      if (manualBtn) {
        manualBtn.disabled = false;
      }
    });
  }

  // Attempt auto-start camera on load; falls back gracefully if permission is blocked.
  void startCamera();
}

void initCheckinScanner();
