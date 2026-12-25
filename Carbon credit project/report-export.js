// ดาวน์โหลดรายงานเป็น Excel และ CSV (ต้องโหลด report-store.js ก่อน)
const REPORT_EXPORT = (() => {
  const R = REPORT, M = R.MONTHS;
  const CFO = 'อบก. EF CFO (ม.ค. 2569) ลำดับ ', CFP = 'อบก. EF CFP (เม.ย. 2569)';
  const MOVE = 'การเผาไหม้แบบเคลื่อนที่', STAY = 'การเผาไหม้แบบอยู่กับที่', LEAK = 'การรั่วไหล', BUY = 'สินค้าและบริการที่ซื้อ';
  // หมวด, แหล่งอ้างอิงค่า EF, CO2 ชีวภาพ (กก. ต่อหน่วย)
  const META = {
    ele: ['ไฟฟ้าที่ซื้อ', CFO + '140', 0], b7: [MOVE, CFO + '114', .11507832], b20: [MOVE, CFO + '117', .3287952],
    e10: [MOVE, CFO + '120', .14967828], e20: [MOVE, CFO + '123', .29935656], gen: [STAY, CFO + '20', .11507832],
    lpg: [STAY, CFO + '6', 0], r32: [LEAK, CFO + '144', 0], r410: [LEAK, CFO + '153', 0], r134: [LEAK, CFO + '147', 0],
    mwa: [BUY, CFP, 0], pwa: [BUY, CFP, 0], a4: [BUY, '', 0], was: ['ของเสียจากการดำเนินงาน', '', 0],
    com: ['การเดินทางของพนักงาน', '', 0], trp: ['การเดินทางเพื่อธุรกิจ', '', 0], sol: ['โครงการลดคาร์บอน', 'อบก. EF Standard T-VER (28 พ.ค. 2568)', 0],
  };
  const HOW = { meter: 'วัดจากมิเตอร์', bill: 'ใบเสร็จ/ใบแจ้งหนี้', est: 'ประมาณการ' };
  const SOURCE = { 'Scope 1': 'การปล่อยโดยตรง', 'Scope 2': 'ไฟฟ้าที่ซื้อ', 'Scope 3': 'ทางอ้อมอื่นๆ' };
  const sum = (list, fn) => list.reduce((t, x) => t + (fn(x) || 0), 0);
  const act = r => R.activity(r.activity), dept = r => R.department(r.dept);
  const meta = id => META[id] || ['รอที่ปรึกษาระบุ', '', 0];
  const isCut = r => R.scope(r.activity) === 'T', hasEf = r => act(r).ef != null, kg = r => r.qty * act(r).ef;
  const scope = id => R.scope(id) === 'T' ? '-' : META[id] ? 'Scope ' + R.scope(id) : 'รอระบุ'; // กิจกรรมที่เพิ่มเองยังไม่รู้ Scope
  const year = r => Number(r.date.slice(0, 4)) + 543, month = r => `${year(r)}-${r.date.slice(5, 7)}`;
  const day = s => s ? new Date(s + 'T00:00:00Z') : '', status = r => r.ok ? 'อนุมัติแล้ว' : 'รอตรวจสอบ';

  const COLS = [['เลขกำกับเอกสาร', 17], ['ประเภทข้อมูล', 17], ['วันที่ของกิจกรรม', 14], ['ปี (พ.ศ.)', 10], ['เดือน', 8], ['ปี-เดือน', 11], ['องค์กร', 24], ['สถานที่', 18], ['แผนก', 22], ['สถานะแผนก', 13], ['กิจกรรม', 28], ['Scope', 9], ['หมวด', 26], ['ปริมาณ', 13], ['หน่วย', 9], ['ที่มาของตัวเลข', 20], ['ค่า EF (kgCO2e/หน่วย)', 16], ['แหล่งอ้างอิง EF', 34], ['kgCO2e', 14], ['tCO2e', 12], ['CO2 ชีวภาพ (kg)', 15], ['ประเภทหลักฐาน', 20], ['เลขที่บนหลักฐาน', 18], ['ชื่อไฟล์หลักฐาน', 22], ['จุดที่วัด/ทะเบียนรถ', 24], ['ผู้บันทึก', 22], ['วันที่บันทึก', 12], ['สถานะ', 14], ['ผู้อนุมัติ', 20], ['วันที่อนุมัติ', 13], ['หมายเหตุ', 30]];
  const row = r => {
    const a = act(r), m = meta(a.id), o = R.state.org;
    return [r.id, isCut(r) ? 'โครงการลดคาร์บอน' : 'การปล่อย', day(r.date), year(r), Number(r.date.slice(5, 7)), month(r), o.name, o.site, dept(r).name, dept(r).off ? 'ลบแล้ว' : 'ใช้งาน', a.name, scope(a.id), m[0], r.qty, a.unit, HOW[r.how], a.ef ?? '', m[1] || 'รอค่า EF', hasEf(r) ? kg(r) : '', hasEf(r) ? kg(r) / 1000 : '', r.qty * m[2], r.doc, r.docNo, r.file, r.point, r.by, day(r.at), status(r), r.okBy || '', day(r.okAt), r.note];
  };
  const letter = name => { const i = COLS.findIndex(c => c[0] === name); return i < 26 ? String.fromCharCode(65 + i) : 'A' + String.fromCharCode(39 + i); };

  // info: { period, year (ค.ศ. เมื่อไฟล์เป็นข้อมูลทั้งปีครบทุกแผนก), dept, want }
  function book(list, info) {
    const W = new ExcelJS.Workbook(), o = R.state.org, emit = list.filter(r => !isCut(r)), cuts = list.filter(isCut);
    W.created = new Date();
    const F = (formula, result) => ({ formula, result }), page = { orientation: 'landscape', fitToPage: true, fitToWidth: 1, fitToHeight: 0 };
    const head = (sheet, n, cols) => {
      const line = sheet.getRow(n); line.height = 34;
      for (let i = 1; i <= cols; i++) Object.assign(line.getCell(i), { fill: { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF1F6B4F' } }, font: { bold: true, color: { argb: 'FFFFFFFF' } }, alignment: { wrapText: true, vertical: 'middle' } });
    };
    const title = sheet => { sheet.getCell('A1').font = { bold: true, size: 18, color: { argb: 'FF1F6B4F' } }; };
    const table = (name, cols, rows, xSplit = 0) => {
      const s = W.addWorksheet(name, { views: [{ state: 'frozen', ySplit: 1, xSplit }] });
      s.columns = cols.map(c => ({ header: c[0], width: c[1], style: c[2] ? { numFmt: c[2] } : {} }));
      s.addRows(rows); head(s, 1, cols.length);
      s.autoFilter = { from: { row: 1, column: 1 }, to: { row: rows.length + 1, column: cols.length } };
      s.pageSetup = page;
      return s;
    };
    const s1 = W.addWorksheet('1 อ่านก่อน'), s2 = W.addWorksheet('2 สรุปผู้บริหาร');
    const range = name => `'3 ข้อมูลดิบ'!$${letter(name)}$2:$${letter(name)}$${list.length + 1}`;
    const waiting = list.filter(r => !hasEf(r)).length;

    s1.columns = [{ width: 30 }, { width: 86 }];
    const guide = [['รายงานคาร์บอนองค์กร', ''], ['องค์กร', o.name || 'ยังไม่ได้ระบุ'], ['สถานที่', o.site || 'ยังไม่ได้ระบุ'], ['ช่วงข้อมูล', info.period], ['แผนกในไฟล์', info.dept || 'ทุกแผนก'], ['รายการในไฟล์', `${info.want || 'ทุกรายการ'} รวม ${list.length} รายการ`], ['วันที่ดาวน์โหลด', R.thaiDate(R.today())], ['', ''],
      ['แผ่นงาน', 'ใช้กับใคร'], ['2 สรุปผู้บริหาร', 'ผู้บริหารและคณะกรรมการ'], ['3 ข้อมูลดิบ', 'ผู้ทำแดชบอร์ดหรือ PivotTable ห้ามเปลี่ยนชื่อหัวคอลัมน์'], ['4 บัญชีคาร์บอน', 'ที่ปรึกษา ใช้กรอกลงแบบฟอร์มทางการของ อบก.'], ['5 หลักฐาน', 'ผู้ทวนสอบ (VVB) ใช้สุ่มตรวจเอกสาร'], ['6 ค่า EF', 'ที่ปรึกษาและผู้ทวนสอบ'], ['7 โครงการลดคาร์บอน', 'ที่ปรึกษาและ VVB สำหรับ T-VER'], ['', ''],
      ['แผนกที่ลบแล้ว', 'ข้อมูลยังอยู่ครบ ดูได้จากคอลัมน์สถานะแผนกในแผ่น 3'], ['วิธีคำนวณ', 'ปริมาณ × ค่า EF = kgCO2e แล้วหาร 1,000 เป็นตัน'], ['CO2 ชีวภาพ', 'มาจากส่วนผสมไบโอดีเซลและเอทานอล รายงานแยก ไม่รวมในยอด Scope 1'], ['โครงการลดคาร์บอน', 'แยกจากยอดปล่อย และยังไม่ใช่คาร์บอนเครดิตจนกว่าจะผ่านผู้ทวนสอบและ อบก. รับรอง'], ['รายการที่รอค่า EF', waiting + ' รายการ ยังไม่รวมในยอด ต้องเติมค่า EF ก่อนสรุปผล'], ['Scope 1 / 2 / 3', 'การปล่อยโดยตรง / ไฟฟ้าที่ซื้อ / ทางอ้อมอื่นๆ'], ['Scope 3', 'รวมเฉพาะกิจกรรมที่บันทึก ยังไม่ครบทั้ง 15 หมวด ให้ที่ปรึกษาช่วยคัดเลือกหมวดที่สำคัญ'], ['การยื่น อบก.', 'ต้องใช้แบบฟอร์มล่าสุดของ อบก. ไฟล์นี้ใช้แทนไม่ได้']];
    s1.addRows(guide);
    s1.getColumn(1).font = { bold: true }; s1.getColumn(2).alignment = { wrapText: true, vertical: 'top' };
    title(s1); head(s1, guide.findIndex(g => g[0] === 'แผ่นงาน') + 1, 2); s1.pageSetup = page;

    // แผ่น 2 ใช้สูตรอ้างอิงแผ่น 3 แก้ข้อมูลดิบแล้วยอดเปลี่ยนตาม
    s2.columns = [{ width: 36 }, { width: 18 }, { width: 18 }];
    const total = sum(emit, kg) / 1000, lines = [], heads = [], percents = [], whole = [];
    const put = (...cells) => lines.push(cells);
    const sumIf = (name, value) => `SUMIFS(${range('tCO2e')},${range('ประเภทข้อมูล')},"${name ? 'การปล่อย' : value}"${name ? `,${range(name)},"=${String(value).replace(/[~*?]/g, '~$&').replace(/"/g, '""')}"` : ''})`;
    put('สรุปคาร์บอนฟุตพริ้นท์ ' + info.period); put(o.name); put();
    heads.push(put('ตัวเลขสำคัญ', 'ค่า', 'หน่วย'));
    const rt = put('ปล่อยรวม', F(sumIf('', 'การปล่อย'), total), 'tCO2e');
    if (info.year && o.target) { const g = put('เป้าหมายต่อปี', o.target, 'tCO2e'); put('ส่วนต่างจากเป้าหมาย', F(`B${rt}-B${g}`, total - o.target), 'tCO2e'); }
    if (info.year && o.base) { const b = put('ปีฐาน ' + (o.baseYear || ''), o.base, 'tCO2e'); percents.push('B' + put('เปลี่ยนแปลงจากปีฐาน', F(`B${rt}/B${b}-1`, total / o.base - 1), '')); }
    if (o.staff) { const s = put('จำนวนพนักงาน', o.staff, 'คน'); whole.push(s); put('ปล่อยต่อพนักงาน', F(`B${rt}/B${s}`, total / o.staff), 'tCO2e/คน'); }
    put('ลดได้จากโครงการ (ยังไม่รับรอง)', F(sumIf('', 'โครงการลดคาร์บอน'), sum(cuts, kg) / 1000), 'tCO2e');
    whole.push(put('รายการที่รอค่า EF (ยังไม่รวมในยอด)', waiting, 'รายการ'));
    percents.push('B' + put('รายการที่อนุมัติแล้ว', F(`COUNTIF(${range('สถานะ')},"อนุมัติแล้ว")/COUNTA(${range('เลขกำกับเอกสาร')})`, list.filter(r => r.ok).length / list.length), ''));
    put();
    const group = (label, column, value, show = x => x, keys = [...new Set(emit.map(value))]) => {
      heads.push(put(label, 'tCO2e', 'สัดส่วน'));
      for (const k of keys) { const v = sum(emit.filter(r => value(r) === k), kg) / 1000, n = lines.length + 1; put(show(k), F(sumIf(column, k), v), F(`IF($B$${rt}=0,0,B${n}/$B$${rt})`, total ? v / total : 0)); percents.push('C' + n); }
      put();
    };
    group('แยกตามที่มา', 'Scope', r => scope(r.activity), k => SOURCE[k], Object.keys(SOURCE));
    group('แยกตามแผนก', 'แผนก', r => dept(r).name);
    group('แยกตามกิจกรรม', 'กิจกรรม', r => act(r).name);
    group('แยกตามเดือน', 'ปี-เดือน', month, k => `${M[k.slice(5) - 1]} ${k.slice(0, 4)}`);
    s2.addRows(lines); s2.getColumn(2).numFmt = '#,##0.00'; title(s2);
    heads.forEach(n => head(s2, n, 3)); percents.forEach(c => { s2.getCell(c).numFmt = '0.0%'; }); whole.forEach(n => { s2.getCell('B' + n).numFmt = '#,##0'; });
    s2.pageSetup = { fitToPage: true, fitToWidth: 1, fitToHeight: 0 };

    const format = n => /^วันที่/.test(n) ? 'dd/mm/yyyy' : ['ปริมาณ', 'kgCO2e', 'CO2 ชีวภาพ (kg)'].includes(n) ? '#,##0.00' : n === 'tCO2e' ? '#,##0.000' : /^ค่า EF/.test(n) ? '0.0000' : '';
    const s3 = table('3 ข้อมูลดิบ', COLS.map(c => [...c, format(c[0])]), list.map(row), 1);
    list.forEach((r, i) => {
      if (!hasEf(r)) return;
      const n = i + 2;
      s3.getCell(letter('kgCO2e') + n).value = F(`${letter('ปริมาณ')}${n}*${letter('ค่า EF (kgCO2e/หน่วย)')}${n}`, kg(r));
      s3.getCell(letter('tCO2e') + n).value = F(`${letter('kgCO2e')}${n}/1000`, kg(r) / 1000);
    });
    const groups = {};
    for (const r of emit) (groups[r.activity + '|' + r.how] ||= []).push(r);
    table('4 บัญชีคาร์บอน', [['Scope', 10], ['หมวด', 28], ['แหล่งปล่อย', 30], ['ปริมาณรวม', 15, '#,##0.00'], ['หน่วย', 9], ['ที่มาของตัวเลข', 20], ['หลักฐาน', 26], ['แผนกที่รับผิดชอบ', 34], ['ค่า EF', 12, '0.0000'], ['แหล่งอ้างอิง EF', 34], ['tCO2e', 13, '#,##0.000'], ['CO2 ชีวภาพ (ตัน)', 15, '#,##0.000'], ['จำนวนเดือนที่มีข้อมูล', 14]],
      Object.values(groups).sort((a, b) => scope(a[0].activity).localeCompare(scope(b[0].activity))).map((g, i) => {
        const r = g[0], a = act(r), m = meta(a.id), q = sum(g, x => x.qty);
        return [scope(a.id), m[0], a.name, q, a.unit, HOW[r.how], [...new Set(g.map(x => x.doc).filter(Boolean))].join(', '), [...new Set(g.map(x => dept(x).name))].join(', '), a.ef ?? '', m[1] || 'รอค่า EF', a.ef == null ? '' : F(`D${i + 2}*I${i + 2}/1000`, q * a.ef / 1000), q * m[2] / 1000, new Set(g.map(month)).size];
      }));
    table('5 หลักฐาน', [['เลขกำกับเอกสาร', 17], ['แผนก', 22], ['กิจกรรม', 28], ['วันที่ของกิจกรรม', 14, 'dd/mm/yyyy'], ['ปริมาณ', 13, '#,##0.00'], ['หน่วย', 9], ['ประเภทหลักฐาน', 20], ['เลขที่บนหลักฐาน', 18], ['ชื่อไฟล์', 22], ['จุดที่วัด', 24], ['ความครบถ้วน', 16], ['ผลตรวจของ VVB', 20], ['ข้อสังเกตของ VVB', 30]],
      list.map(r => [r.id, dept(r).name, act(r).name, day(r.date), r.qty, act(r).unit, r.doc, r.docNo, r.file, r.point, R.hasProof(r) ? 'มีหลักฐาน' : 'ขาดหลักฐาน', '', '']));
    table('6 ค่า EF', [['กิจกรรม', 32], ['Scope', 10], ['หน่วย', 9], ['kgCO2e/หน่วย', 15, '0.0000'], ['CO2 ชีวภาพ (kg/หน่วย)', 16, '0.0000'], ['แหล่งอ้างอิง', 42], ['สถานะ', 16]],
      R.state.activities.map(a => [a.name, R.scope(a.id) === 'T' ? 'T-VER' : scope(a.id), a.unit, a.ef ?? '', meta(a.id)[2], meta(a.id)[1], a.ef == null ? 'รอค่า EF' : 'พร้อมใช้']));
    table('7 โครงการลดคาร์บอน', [['เลขกำกับเอกสาร', 17], ['วันที่ของกิจกรรม', 14, 'dd/mm/yyyy'], ['พารามิเตอร์', 28], ['ค่าที่วัดได้', 14, '#,##0.00'], ['หน่วย', 9], ['เลขมิเตอร์/จุดวัด', 24], ['ค่า EF', 11, '0.0000'], ['แหล่งอ้างอิง EF', 38], ['ลดได้โดยประมาณ (tCO2e)', 17, '#,##0.000'], ['เลขที่บนหลักฐาน', 18], ['สถานะ', 16]],
      cuts.map((r, i) => [r.id, day(r.date), act(r).name, r.qty, act(r).unit, r.point, act(r).ef, meta(r.activity)[1], F(`D${i + 2}*G${i + 2}/1000`, kg(r) / 1000), r.docNo, status(r)]));
    return W;
  }

  function csv(list) {
    const cell = v => {
      v = v instanceof Date ? v.toISOString().slice(0, 10) : String(v ?? '');
      if (/^[=+\-@]./.test(v) && isNaN(v)) v = "'" + v; // กันไม่ให้ Excel รันข้อความเป็นสูตร
      return /[",\r\n]/.test(v) ? `"${v.replace(/"/g, '""')}"` : v;
    };
    return '\ufeff' + [COLS.map(c => c[0]), ...list.map(row)].map(r => r.map(cell).join(',')).join('\r\n');
  }
  // ไฟล์สร้าง Excel ใหญ่ประมาณ 1 MB จึงโหลดเมื่อกดครั้งแรกเท่านั้น
  const load = () => window.ExcelJS ? Promise.resolve() : new Promise((done, fail) => {
    const s = document.createElement('script');
    s.src = 'exceljs.min.js'; s.onload = done; s.onerror = () => { s.remove(); fail(new Error('exceljs')); };
    document.head.append(s);
  });
  function give(name, data, type) {
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([data], { type })); a.download = name;
    document.body.append(a); a.click(); a.remove();
    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
  }
  return {
    async excel(list, info) { await load(); give(`carbon-report-${info.file}.xlsx`, await book(list, info).xlsx.writeBuffer(), 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'); },
    csv(list, info) { give(`carbon-raw-${info.file}.csv`, csv(list), 'text/csv;charset=utf-8'); },
  };
})();
