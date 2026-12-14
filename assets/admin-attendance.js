'use strict';

(function initAdminAttendance() {
  const panel = document.getElementById('attendance-panel');
  if (!panel) return;

  const tbody = document.getElementById('attendance-tbody');
  const countEl = document.getElementById('attendance-count');
  const eventFilter = document.getElementById('attendance-event-filter');
  const errorEl = document.getElementById('attendance-admin-error');
  let items = [];

  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    })[c]);
  }

  function showError(message) {
    errorEl.textContent = message;
    errorEl.hidden = false;
  }

  async function api(payload) {
    const response = await fetch('api/admin', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    return { response, data: await response.json() };
  }

  function filtered() {
    const slug = eventFilter ? eventFilter.value : '';
    return slug ? items.filter((item) => item.event_slug === slug) : items;
  }

  function render() {
    const rows = filtered();
    if (countEl) {
      countEl.innerHTML = `<strong>${rows.length} absen</strong>`
        + (rows.length !== items.length ? ` <span>· dari ${items.length} total</span>` : '');
    }
    if (!tbody) return;

    tbody.innerHTML = rows.map((row) => {
      const tests = row.tests || {};
      const links = [
        tests.pre_test ? `<a class="invoice-link" href="${esc(tests.pre_test.url)}" target="_blank" rel="noopener noreferrer">Pre Test</a>` : '',
        tests.post_test ? `<a class="invoice-link" href="${esc(tests.post_test.url)}" target="_blank" rel="noopener noreferrer">Post Test</a>` : '',
        tests.evaluasi ? `<a class="invoice-link" href="${esc(tests.evaluasi.url)}" target="_blank" rel="noopener noreferrer">Evaluasi</a>` : '',
      ].filter(Boolean).join('');
      return `
      <tr>
        <td><strong>${esc(row.name)}</strong></td>
        <td>${esc(row.institution)}</td>
        <td>${esc(row.position)}</td>
        <td>${esc(row.whatsapp)}</td>
        <td><div class="admin-test-links">${links || '<small class="admin-id">Belum</small>'}</div></td>
      </tr>`;
    }).join('')
      || '<tr><td colspan="5" class="admin-empty">Belum ada data absen.</td></tr>';
  }

  async function load() {
    errorEl.hidden = true;
    try {
      const { response, data } = await api({ action: 'attendance_list' });
      if (response.status === 401) { panel.hidden = true; return; }
      if (!response.ok || !data.ok) throw new Error(data.error || 'Gagal memuat data presensi.');
      items = data.items || [];
      panel.hidden = false;
      render();
    } catch (err) {
      showError(err.message);
    }
  }

  document.getElementById('attendance-refresh')?.addEventListener('click', load);

  eventFilter?.addEventListener('change', render);

  document.getElementById('attendance-clear')?.addEventListener('click', async () => {
    if (!window.confirm('Hapus SEMUA data presensi? Tindakan ini tidak bisa dibatalkan.')) return;
    try {
      const { data } = await api({ action: 'attendance_clear' });
      if (!data.ok) throw new Error(data.error || 'Gagal menghapus data presensi.');
      await load();
    } catch (err) {
      showError(err.message);
    }
  });

  document.getElementById('attendance-export')?.addEventListener('click', () => {
    const rows = filtered();
    if (!rows.length) {
      showError('Tidak ada data presensi untuk diekspor.');
      return;
    }

    const lines = [['Nama', 'Asal Institusi', 'Jabatan', 'No WA']];
    rows.forEach((row) => {
      lines.push([row.name, row.institution, row.position, row.whatsapp]);
    });
    // Cegah formula injection: sel yang diawali =, +, -, @ diberi apostrof.
    const csvCell = (value) => {
      let text = String(value ?? '');
      if (/^[=+\-@]/.test(text)) text = "'" + text;
      return '"' + text.replace(/"/g, '""') + '"';
    };
    const csv = lines.map((cols) => cols.map(csvCell).join(',')).join('\r\n');

    const blob = new Blob(['\ufeff' + csv], { type: 'text/csv;charset=utf-8;' });
    const link = document.createElement('a');
    link.href = URL.createObjectURL(blob);
    link.download = 'presensi.csv';
    link.click();
    URL.revokeObjectURL(link.href);
  });

  window.addEventListener('admin:ready', load);
  window.addEventListener('admin:logout', () => { panel.hidden = true; });

  // Jaga-jaga bila panel admin sudah tampil sebelum listener terpasang.
  if (!document.getElementById('admin-panel')?.hidden) {
    load();
  }
})();
