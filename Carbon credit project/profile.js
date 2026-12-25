// หน้าข้อมูลส่วนตัว: ธีม ภาษา แจ้งเตือน และรูปโปรไฟล์
(() => {
  const $ = id => document.getElementById(id), root = document.documentElement;
  const show = (id, text) => { $(id).querySelector('em').textContent = text; };
  let busy = false;
  async function save(fields) {
    if (busy) return null;
    busy = true;
    try {
      const body = new FormData();
      for (const [k, v] of Object.entries({ ...fields, csrf_token: PROFILE.csrf })) body.append(k, v);
      const r = await fetch('profile-api.php', { method: 'POST', body }), text = await r.text();
      let j;
      try { j = JSON.parse(text); } catch { throw new Error('อ่านข้อมูลไม่ได้ กรุณาตรวจ config.php และเปิด MySQL'); }
      if (r.status === 401) location.href = 'index.php';
      if (j.error) throw new Error(j.error);
      return j;
    } catch (err) {
      appToast(err instanceof TypeError ? 'ติดต่อเซิร์ฟเวอร์ไม่ได้ กรุณาตรวจว่าเปิด Apache อยู่' : err.message);
      return null;
    } finally { busy = false; }
  }

  const drawTheme = () => show('theme', root.dataset.theme === 'dark' ? 'มืด' : 'สว่าง');
  $('theme').addEventListener('click', () => {
    root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem('theme', root.dataset.theme); } catch { /* ใช้ได้เฉพาะหน้านี้ */ }
    drawTheme();
  });
  drawTheme();

  $('lang').addEventListener('click', async () => {
    if (await save({ action: 'lang', value: root.lang === 'en' ? 'th' : 'en' })) location.reload();
  });
  $('notify').addEventListener('click', async () => {
    const on = root.dataset.notify === 'off';
    if (!await save({ action: 'notify', value: on ? 1 : 0 })) return;
    root.dataset.notify = on ? 'on' : 'off'; // จุดเขียวบนกระดิ่งหายหรือกลับมาทันที
    show('notify', on ? 'เปิด' : 'ปิด');
    appToast(on ? 'เปิดการแจ้งเตือนแล้ว' : 'ปิดการแจ้งเตือนแล้ว');
  });

  // ---------- รูปโปรไฟล์ ----------
  function photoMenu() {
    const d = document.createElement('dialog');
    d.className = 'ask';
    d.setAttribute('aria-labelledby', 'ask-title');
    d.innerHTML = '<h2 id="ask-title">รูปโปรไฟล์</h2><p>รูปจะถูกตัดเป็นวงกลม</p><form method="dialog" class="stack"><button class="btn btn-main" value="new">เลือกรูปใหม่</button><button class="btn btn-red" value="remove">ลบรูป</button><button class="btn" value="">ยกเลิก</button></form>';
    document.body.append(d);
    d.addEventListener('close', () => d.remove());
    d.addEventListener('submit', async ev => {
      const v = ev.submitter.value;
      if (v === 'new') $('photo-file').click();
      if (v === 'remove' && await save({ action: 'photo_delete' })) { $('photo').hidden = true; $('photo').removeAttribute('src'); appToast('ลบรูปโปรไฟล์แล้ว'); }
    });
    d.showModal();
  }
  $('photo-edit').addEventListener('click', () => $('photo').hidden ? $('photo-file').click() : photoMenu());
  $('photo-file').addEventListener('change', async ev => {
    const file = ev.target.files[0];
    ev.target.value = '';
    if (!file) return;
    let blob;
    try {
      const img = new Image(), url = URL.createObjectURL(file);
      img.src = url;
      await img.decode().finally(() => URL.revokeObjectURL(url));
      // ตัดตรงกลางเป็นสี่เหลี่ยมจัตุรัส 512px และตัดข้อมูลแฝงในรูป เช่น ตำแหน่งที่ถ่าย
      const c = Object.assign(document.createElement('canvas'), { width: 512, height: 512 }), g = c.getContext('2d'), side = Math.min(img.naturalWidth, img.naturalHeight);
      g.fillStyle = '#fff'; g.fillRect(0, 0, 512, 512);
      g.drawImage(img, (img.naturalWidth - side) / 2, (img.naturalHeight - side) / 2, side, side, 0, 0, 512, 512);
      blob = await new Promise(done => c.toBlob(done, 'image/jpeg', .88));
    } catch { return appToast('เปิดรูปนี้ไม่ได้ กรุณาใช้ไฟล์ JPG PNG หรือ WEBP'); }
    appToast('กำลังบันทึกรูป');
    const j = await save({ action: 'photo', photo: blob });
    if (j) { $('photo').src = j.photo; $('photo').hidden = false; appToast('เปลี่ยนรูปโปรไฟล์แล้ว'); }
  });
  addEventListener('load', () => { if (PROFILE.flash) appToast(PROFILE.flash); });
})();
