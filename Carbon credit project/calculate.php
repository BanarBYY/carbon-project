<?php
require_once 'functions.php';
require_login();
$pageTitle = 'คำนวณ';
$activeNav = 'calculate';
$svg = fn($p) => '<svg width="32" height="32" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
$learn = [
    ['<circle cx="18" cy="18" r="12"/><path d="m27 27 8 8M13 18l4 4 7-8"/>', 'เข้าข่ายไหม', 'ควรเริ่มจากวัดฟุตพรินท์ หรือมีโอกาสทำคาร์บอนเครดิต ถ้ายังไม่คุ้มก็บอกตรงๆ'],
    ['<circle cx="20" cy="20" r="15"/><path d="M15 12v16M15 12h6a4 4 0 0 1 0 8h-6M15 20h7a4 4 0 0 1 0 8h-7M19 9v22"/>', 'ประหยัดกี่บาท', 'เห็นเงินที่ประหยัดได้ต่อปี และใช้เวลากี่ปีถึงคืนทุน'],
    ['<path d="M8 33C6 17 16 7 34 7c0 18-10 28-24 24M8 33c4-9 10-14 17-18"/>', 'ลดคาร์บอนได้เท่าไหร่', 'ตัวเลขคร่าวๆ เอาไปคุยกับหัวหน้า คู่ค้า หรือธนาคารต่อได้'],
];
$faq = [
    'ธุรกิจเล็กๆ ทำได้ไหม?' => 'วัดฟุตพรินท์ทำได้ทุกขนาด ส่วนคาร์บอนเครดิต ถ้าใช้พลังงานไม่เยอะ เงินจากเครดิตอาจไม่คุ้มค่าทำเอกสาร ลองเช็กก่อนได้ เราจะบอกตรงๆ',
    'กฎหมายบังคับหรือยัง?' => 'ตอนนี้โครงการคาร์บอนเครดิตของ อบก. ยังเป็นแบบสมัครใจ แต่คู่ค้าบางรายเริ่มขอข้อมูลคาร์บอนแล้ว',
    'ใครเป็นคนตัดสินว่าผ่าน?' => 'ผู้ตรวจจากภายนอกและ อบก. เป็นคนตัดสิน เราช่วยเตรียมเอกสารให้ แต่รับประกันผลแทนไม่ได้',
    'ข้อมูลที่กรอกไปไหน?' => 'หน้านี้ไม่ส่งสิ่งที่คุณกรอกให้ใคร ทีมงานจะเห็นก็ต่อเมื่อคุณส่งผลมาให้เอง',
];
$steps = ['เช็กและคำนวณ' => 'รู้ก่อนว่าคุ้มไหม', 'ส่งผลให้ทีมงาน' => 'คุยกันว่าควรเริ่มตรงไหน', 'ส่งบิลและเอกสาร' => 'เราช่วยกรอกแบบฟอร์มให้', 'ผู้ตรวจและ อบก. พิจารณา' => 'เราช่วยตามเอกสารให้'];
require 'app-header.php';
?>
<link rel="stylesheet" href="<?= asset('calculate.css') ?>">
<div class="c-top">เช็กคาร์บอนธุรกิจ<?= bell() ?></div>
<main class="screen calc" id="screen">

  <!-- 1 หน้าแรก -->
  <div data-view="home">
    <section class="c-hero">
      <h1>ธุรกิจคุณลดค่าไฟได้เท่าไหร่<br>แล้วทำคาร์บอนเครดิต<br>ได้ไหม?</h1>
      <p>ไม่ต้องรู้เรื่องคาร์บอนมาก่อน ตอบคำถามสั้นๆ แล้วดูเลย<br>ว่าธุรกิจคุณทำอะไรได้ ประหยัดกี่บาท และได้อะไรกลับมา</p>
      <a class="b b-main" href="#check">เช็กธุรกิจของฉัน</a>
      <div class="demo">
        <svg id="roof" viewBox="0 0 480 210" role="img" aria-label="ภาพโรงงานติดแผงโซลาร์บนหลังคา"></svg>
        <div class="demo-in">
          <label for="demo-kw"><span>ลองเลื่อนดู ถ้าติดโซลาร์</span><b id="demo-v"></b></label>
          <input type="range" id="demo-kw" min="10" max="500" step="10" value="100">
          <small>ประหยัดค่าไฟได้ประมาณ</small>
          <strong id="demo-save"></strong>
          <div class="kv"><div><small>ลดคาร์บอน</small><b id="demo-ton"></b></div><div><small>ถ้าขายเครดิตได้หมด</small><b id="demo-credit"></b></div></div>
          <small class="fine" id="demo-note"></small>
        </div>
      </div>
    </section>
    <section class="c-sec c-learn">
      <h2>เช็กเสร็จ คุณจะรู้ 3 เรื่องนี้</h2>
      <?php foreach ($learn as [$path, $title, $text]): ?>
      <div class="learn"><?= $svg($path) ?><div><h3><?= $title ?></h3><p><?= $text ?></p></div></div>
      <?php endforeach; ?>
    </section>
    <section class="c-sec c-two">
      <h2>สองเรื่องนี้ไม่เหมือนกันนะ</h2>
      <div class="pan"><h3>คาร์บอนฟุตพรินท์</h3><p>วัดว่าธุรกิจเราปล่อยคาร์บอนเท่าไหร่</p>
        <ul><li>ทำได้ทุกธุรกิจ ไม่ต้องลุ้นว่าเข้าข่ายไหม</li><li>เหมาะกับคนที่คู่ค้าหรือธนาคารเริ่มขอข้อมูล</li><li>เริ่มจากบิลค่าไฟกับใบเสร็จน้ำมัน</li></ul>
        <a class="b" href="#check">เช็กว่าควรเริ่มไหม</a></div>
      <div class="pan green"><h3>คาร์บอนเครดิต</h3><p>ลงมือลดคาร์บอน แล้วขอเครดิตมาขายได้</p>
        <ul><li>ต้องผ่านเงื่อนไขของ อบก.</li><li>เหมาะกับคนที่กำลังจะเปลี่ยนหรือติดตั้งของใหม่</li><li>เงินก้อนหลักมาจากค่าไฟที่ลดลง เครดิตเป็นของแถม</li></ul>
        <a class="b b-white" href="#check">เช็กว่าเข้าข่ายไหม</a></div>
    </section>
    <section class="c-sec faq">
      <h2>คำถามที่น่าจะสงสัย</h2>
      <?php $first = true; foreach ($faq as $q => $a): ?>
      <details<?= $first ? ' open' : '' ?>><summary><?= $q ?></summary><p><?= $a ?></p></details>
      <?php $first = false; endforeach; ?>
    </section>
    <section class="c-sec c-steps">
      <h2>แล้วต้องทำยังไงต่อ?</h2>
      <ol><?php $i = 0; foreach ($steps as $title => $text): ?><li><i><?= ++$i ?></i><div><b><?= $title ?></b><small><?= $text ?></small></div></li><?php endforeach; ?></ol>
    </section>
    <section class="c-foot">
      <h2>อยากรู้ว่าของคุณทำได้จริงไหม?</h2>
      <p>ลองเช็กก่อน แล้วส่งผลให้ทีมงานช่วยดูต่อได้</p>
      <a class="b b-ghost" href="#check">เช็กธุรกิจของฉัน</a>
      <small>เช็กคาร์บอนธุรกิจ · ตัวเลขในเว็บเป็นการประมาณเบื้องต้น</small>
    </section>
  </div>

  <!-- 2 คำถาม -->
  <div data-view="check" class="c-check" hidden></div>

  <!-- 3–4 ผลเช็กและเครื่องคำนวณ -->
  <div data-view="calc" hidden>
    <div class="c-calc">
      <section class="verdict" id="verdict" hidden></section>
      <section class="pan" aria-label="กรอกข้อมูล">
        <h2>อยากเปลี่ยนอะไรบ้าง?</h2>
        <p class="hint">เลือกได้หลายอย่าง เดี๋ยวรวมยอดให้</p>
        <div class="picks" id="picks"></div>
        <div id="items"></div>
        <div id="other" class="item" hidden><label class="field"><b>อยากทำอะไร เล่าให้ฟังหน่อย</b><small>เขียนสั้นๆ ก็ได้ แล้วส่งผลให้ทีมงานช่วยดูต่อ</small><textarea id="other-text" maxlength="400"></textarea></label></div>
        <div id="prices" class="item"></div>
        <button type="button" class="b" data-act="reset">เริ่มใหม่</button>
      </section>
      <div class="c-right">
      <section class="money" aria-label="ผลที่ได้">
        <p id="r-label"></p><strong id="r-save"></strong><span class="tag" id="r-sample">คิดจากตัวเลขตัวอย่าง</span>
        <div class="kv"><div><small>ลดคาร์บอน</small><b id="r-ton"></b></div><div><small>ถ้าขายเครดิตได้หมด</small><b id="r-credit"></b></div><div><small>คืนทุนใน</small><b id="r-pay"></b></div><div><small id="r-years-l"></small><b id="r-years"></b></div></div>
        <a class="b b-white" href="#send">ส่งให้ทีมงาน</a>
        <a class="b b-ghost" href="#check" id="more">เช็กต่อว่าเข้าข่ายไหม</a>
      </section>
      <section class="pan src"><h3>เงินที่ได้ต่อปีมาจากไหน</h3><div id="bars"></div><small id="credit-note"></small></section>
      <details class="pan how"><summary>คิดยังไง?</summary><ol id="how"></ol></details>
      <small class="disc">เป็นตัวเลขคร่าวๆ นะ ยังไม่ได้หักค่าบริการ ค่าทำเอกสาร และค่าผู้ตรวจ เครดิตจริงต้องมีผู้ตรวจมาเช็ก และ อบก. อนุมัติก่อน</small>
      </div>
    </div>
    <div class="c-foot slim"><small>เช็กคาร์บอนธุรกิจ · ตัวเลขในเว็บเป็นการประมาณเบื้องต้น</small></div>
  </div>

  <!-- 5 ส่งผลให้ทีมงาน -->
  <div data-view="send" class="c-send" hidden>
    <a class="b" id="send-back" href="#calc">← กลับไปหน้าผล</a>
    <h2>ส่งผลให้ทีมงาน</h2>
    <p>กรุณาตรวจสอบข้อมูลก่อนส่ง ทีมงานจะ<br>ติดต่อกลับเพื่อให้คำแนะนำเพิ่มเติม</p>
    <section class="pan">
      <label class="field"><b>ชื่อบริษัท</b><input id="s-company" maxlength="80" autocomplete="organization" placeholder="บริษัท ตัวอย่าง จำกัด"></label>
      <label class="field"><b>ชื่อผู้ติดต่อ</b><input id="s-person" maxlength="60" autocomplete="name" placeholder="ชื่อและนามสกุล"></label>
      <label class="field"><b>ต้องการให้ทีมงานช่วยเรื่องใดเพิ่มเติม (ไม่บังคับ)</b><textarea id="s-more" maxlength="400" placeholder="เช่น ขอทราบงบประมาณ&#10;หรือขอนัดเข้าดูหน้างาน"></textarea></label>
      <div class="attach"><b>ผลประเมินที่แนบไปด้วย</b><p id="s-result"></p></div>
      <button type="button" class="b b-main" data-act="sheet">ส่งผล</button>
      <small>ใช้ข้อมูลนี้เพื่อติดต่อกลับเรื่องผลประเมินเท่านั้น</small>
    </section>
  </div>
</main>
<div class="c-bar" id="bar" hidden><small>ประหยัดได้ประมาณ</small><b id="bar-save"></b></div>

<!-- 5.1 เลือกช่องทาง -->
<div class="sheet-wrap" id="sheet" hidden>
  <div class="sheet" role="dialog" aria-modal="true" aria-labelledby="sheet-t">
    <div class="sheet-head"><h3 id="sheet-t">เลือกช่องทางที่สะดวก</h3><button type="button" class="b" data-act="close">ปิด</button></div>
    <p class="hint">ระบบเตรียมข้อความไว้ให้แล้ว</p>
    <?php foreach ([
        ['line', '<path d="M20 7c9 0 15 5 15 12 0 6-6 10-12 14-2 1-3 1-2-2-9 0-16-5-16-12S11 7 20 7zM13 19h.1M20 19h.1M27 19h.1"/>', 'LINE', 'เปิดแชทพร้อมข้อความ แล้วกดส่ง'],
        ['mail', '<rect x="5" y="9" width="30" height="22" rx="3"/><path d="m6 11 14 11 14-11"/>', 'อีเมล', 'เปิดอีเมลพร้อมข้อความ'],
        ['tel', '<path d="M12 5h5l2 8-4 3c2 4 5 7 9 9l3-4 8 2v5c0 4-3 6-6 6C17 33 6 22 6 11c0-3 2-6 6-6z"/>', 'โทรศัพท์', 'โทรหาทีมงานได้โดยตรง'],
        ['copy', '<rect x="13" y="13" width="20" height="22" rx="3"/><path d="M27 13V8a3 3 0 0 0-3-3H10a3 3 0 0 0-3 3v17a3 3 0 0 0 3 3h3"/>', 'คัดลอกผลแบบละเอียด', 'นำไปส่งทางช่องทางอื่นได้'],
    ] as [$key, $path, $title, $text]): ?>
    <button type="button" class="channel" data-channel="<?= $key ?>"><?= $svg($path) ?><span><b><?= $title ?></b><small><?= $text ?></small></span></button>
    <?php endforeach; ?>
  </div>
</div>
<script src="<?= asset('calculate-data.js') ?>"></script>
<script src="<?= asset('calculate.js') ?>"></script>
<?php require 'app-footer.php'; ?>
