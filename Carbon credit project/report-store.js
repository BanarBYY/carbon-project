// ข้อมูลของหน้ารายงาน: แผนก กิจกรรม ค่า EF และข้อมูลองค์กร
// ตอนนี้เก็บไว้ในเบราว์เซอร์ (localStorage) แยกตามผู้ใช้ ยังไม่ได้เชื่อม MySQL
const REPORT = (() => {
  // id, ชื่อ, หน่วย, ค่า EF (kgCO2e ต่อหน่วย, null = รอค่า), หลักฐานที่ใช้
  const activities = [
    ['ele', 'ไฟฟ้าที่ซื้อ', 'kWh', 0.475, 'ใบแจ้งค่าไฟฟ้า'],
    ['b7', 'ดีเซล B7 (รถ)', 'ลิตร', 2.5503727392, 'ใบเสร็จน้ำมัน'],
    ['e10', 'แก๊สโซฮอล์ 91/95 (E10)', 'ลิตร', 2.0102831172, 'ใบเสร็จน้ำมัน'],
    ['lpg', 'ก๊าซหุงต้ม LPG', 'กก.', 3.11328294444444, 'ใบเสร็จค่าแก๊ส'],
    ['sol', 'ไฟฟ้าจากโซลาร์ที่ใช้เอง', 'kWh', 0.4682, 'บันทึกมิเตอร์'], // โครงการลดคาร์บอน ไม่ใช่การปล่อย
    ['b20', 'ดีเซล B20 (รถ)', 'ลิตร', 2.197578006, 'ใบเสร็จน้ำมัน'],
    ['e20', 'แก๊สโซฮอล์ E20', 'ลิตร', 1.7881022224, 'ใบเสร็จน้ำมัน'],
    ['gen', 'ดีเซล B7 (เครื่องปั่นไฟ/หม้อไอน้ำ)', 'ลิตร', 2.518436988, 'ใบเสร็จน้ำมัน'],
    ['r32', 'เติมน้ำยาแอร์ R-32', 'กก.', 677, 'ใบงานซ่อมบำรุง'],
    ['r410', 'เติมน้ำยาแอร์ R-410A', 'กก.', 1923.5, 'ใบงานซ่อมบำรุง'],
    ['r134', 'เติมน้ำยาแอร์ R-134a', 'กก.', 1300, 'ใบงานซ่อมบำรุง'],
    ['mwa', 'น้ำประปา (นครหลวง)', 'ลบ.ม.', 0.7836, 'ใบแจ้งค่าน้ำ'],
    ['pwa', 'น้ำประปา (ส่วนภูมิภาค)', 'ลบ.ม.', 0.5167, 'ใบแจ้งค่าน้ำ'],
    ['a4', 'กระดาษ A4', 'กก.', null, 'ใบสั่งซื้อ'],
    ['was', 'ขยะที่ส่งกำจัด', 'กก.', null, 'ใบชั่งน้ำหนักขยะ'],
    ['com', 'พนักงานเดินทางมาทำงาน', 'กม.', null, 'แบบสำรวจพนักงาน'],
    ['trp', 'เดินทางไปทำงานนอกสถานที่', 'กม.', null, 'ใบเบิกค่าเดินทาง'],
  ].map(([id, name, unit, ef, doc]) => ({ id, name, unit, ef, doc }));
  // id คงเดิมเสมอแม้เปลี่ยนชื่อ, usual = กิจกรรมที่แผนกนี้มักบันทึก
  const departments = [
    ['prod', 'ฝ่ายผลิต', ['ele', 'lpg', 'gen', 'was']],
    ['ship', 'ขนส่ง', ['b7', 'b20', 'e10', 'e20']],
    ['bldg', 'อาคารและซ่อมบำรุง', ['ele', 'mwa', 'pwa', 'r32', 'r410', 'r134', 'gen', 'sol', 'was']],
    ['hr', 'ฝ่ายบุคคล (HR)', ['com', 'trp']],
    ['buy', 'จัดซื้อ', ['a4']],
    ['sale', 'ฝ่ายขาย', ['e10', 'e20', 'trp']],
    ['acc', 'บัญชีและธุรการ', ['a4', 'trp']],
  ].map(([id, name, usual]) => ({ id, name, usual }));
  const org = { name: '', site: '', target: 0, staff: 0, baseYear: 0, base: 0, approver: '' };

  const KEY = 'carbon-data-' + REPORT_USER;
  const blank = () => JSON.parse(JSON.stringify({ activities, departments, org, records: [], lastNo: 0 }));
  let state;
  try { state = JSON.parse(localStorage.getItem(KEY)); } catch { /* อ่านไม่ได้ให้เริ่มจากว่าง */ }
  if (!state?.records) {
    state = blank();
    // รุ่นก่อนมีข้อมูลตัวอย่างปนอยู่: เก็บเฉพาะแผนก กิจกรรม และการตั้งค่าที่ผู้ใช้แก้เอง
    try {
      const old = JSON.parse(localStorage.getItem('carbon-report-' + REPORT_USER));
      const demo = { name: 'บริษัท ตัวอย่าง จำกัด', site: 'สำนักงานใหญ่', target: 720, staff: 180, baseYear: 2568, base: 745, approver: 'ฝ่ายความยั่งยืน' };
      if (old?.departments) {
        const strip = ({ count, tons, ...x }) => x;
        state.departments = old.departments.map(strip);
        state.activities = old.activities.map(strip);
        for (const k in demo) if (old.org[k] !== demo[k]) state.org[k] = old.org[k];
      }
    } catch { /* ไม่มีข้อมูลรุ่นก่อน */ }
  }
  // เปิดหลายแท็บ: พออีกแท็บบันทึก แท็บนี้จะได้ข้อมูลใหม่ทันที
  const listeners = [];
  const reload = () => {
    try { const s = JSON.parse(localStorage.getItem(KEY)); if (s?.records) { Object.assign(state, s); listeners.forEach(fn => fn()); } } catch { /* ใช้ข้อมูลเดิมต่อ */ }
  };
  addEventListener('storage', ev => { if (ev.key === KEY) reload(); });
  addEventListener('pageshow', ev => { if (ev.persisted) reload(); });
  // ที่มาของการปล่อย: 1 การปล่อยโดยตรง, 2 ไฟฟ้าที่ซื้อ, 3 ทางอ้อมอื่นๆ, T โครงการลดคาร์บอน (ไม่นับเป็นการปล่อย)
  const SCOPE = { ele: '2', b7: '1', b20: '1', e10: '1', e20: '1', gen: '1', lpg: '1', r32: '1', r410: '1', r134: '1', sol: 'T' };
  const save = () => { try { localStorage.setItem(KEY, JSON.stringify(state)); return true; } catch { return false; } };

  const MONTHS = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
  const pad = n => String(n).padStart(2, '0');
  return {
    get state() { return state; },
    save,
    onChange: fn => listeners.push(fn),
    scope: id => SCOPE[id] || '3',
    department: id => state.departments.find(d => d.id === id),
    activity: id => state.activities.find(a => a.id === id),
    count: (kind, item) => state.records.filter(r => r[kind] === item.id).length,
    tons: r => { const ef = state.activities.find(a => a.id === r.activity)?.ef; return ef == null ? null : r.qty * ef / 1000; },
    clean: s => s.trim().replace(/\s+/g, ' '),
    same: (a, b) => a.toLowerCase() === b.toLowerCase(),
    hasProof: r => !!(r.docNo || r.file),
    MONTHS,
    today: () => { const d = new Date(); return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`; },
    thaiDate: s => { const [y, m, d] = s.split('-').map(Number); return `${d} ${MONTHS[m - 1]} ${y + 543}`; },
    num: (n, d = 0) => Number(n).toLocaleString('en-US', { minimumFractionDigits: d, maximumFractionDigits: d }),
    qty: n => Number(n).toLocaleString('en-US', { maximumFractionDigits: 2 }),
    esc: s => String(s ?? '').replace(/[&<>"']/g, c => '&#' + c.charCodeAt(0) + ';'),
    // กล่องยืนยัน: คืนค่า true เมื่อกดยืนยัน
    ask(title, text, action, danger = false) {
      const d = document.createElement('dialog');
      d.className = 'ask';
      d.setAttribute('aria-labelledby', 'ask-title');
      d.innerHTML = `<h2 id="ask-title">${title.split(/("[^"]*")/).map(t => t[0] === '"' ? `<span>${this.esc(t)}</span>` : this.esc(t)).join('')}</h2><p>${this.esc(text)}</p><form method="dialog"><button class="btn" value="no" autofocus>ยกเลิก</button><button class="btn ${danger ? 'btn-red' : 'btn-main'}" value="yes">${this.esc(action)}</button></form>`;
      document.body.append(d);
      d.showModal();
      return new Promise(done => {
        const end = ok => { d.close(); d.remove(); done(ok); };
        d.querySelector('form').addEventListener('submit', ev => { ev.preventDefault(); end(ev.submitter?.value === 'yes'); });
        d.addEventListener('cancel', ev => { ev.preventDefault(); end(false); }); // กด Esc
      });
    },
    // กรอกค้างไว้แล้วกดกระดิ่งหรือเมนู ให้ถามก่อนออกจากหน้า
    guard(form) {
      let dirty = false;
      for (const type of ['input', 'change']) form.addEventListener(type, () => { dirty = true; });
      document.addEventListener('click', async ev => {
        const link = ev.target.closest('.bell, .bottom-nav a');
        if (!link || !dirty) return;
        ev.preventDefault();
        if (await this.ask('ออกจากหน้านี้ใช่ไหม', 'ข้อมูลที่กรอกไว้ยังไม่ได้บันทึกและจะหายไป', 'ออกจากหน้านี้', true)) location.href = link.href;
      });
    },
    // ข้อความที่จะโชว์หลังเปลี่ยนหน้า
    flash(text) { try { sessionStorage.setItem('flash', text); } catch { /* ไม่โชว์ก็ได้ */ } },
    showFlash() { try { const t = sessionStorage.getItem('flash'); if (t) { sessionStorage.removeItem('flash'); appToast(t); } } catch { /* ไม่โชว์ก็ได้ */ } },
  };
})();
