/**
 * HZ Components Engine for Laravel Blade
 * Providing HzSelect and HzDatePicker with Jalali, Gregorian, and Hijri calendars.
 */
(function (window, document) {
  'use strict';

  // --- CALENDAR MATHEMATICS & ALGORITHMS ---
  function div(a, b) { return ~~(a / b); }
  function mod(a, b) { return a - ~~(a / b) * b; }
  const breaks = [-61, 9, 38, 199, 426, 686, 756, 818, 1111, 1181, 1210, 1635, 2060, 2097, 2192, 2262, 2324, 2394, 2456, 2490];

  function jalCal(jy, withoutLeap) {
    const bl = breaks.length;
    let gy = jy + 621;
    let leapJ = -14;
    let jp = breaks[0];
    let jm, jump, leap, leapG, march, n, i;
    if (jy < jp || jy >= breaks[bl - 1]) throw new Error('Invalid Jalaali year ' + jy);
    for (i = 1; i < bl; i++) {
      jm = breaks[i]; jump = jm - jp;
      if (jy < jm) break;
      leapJ = leapJ + div(jump, 33) * 8 + div(mod(jump, 33), 4);
      jp = jm;
    }
    n = jy - jp;
    leapJ = leapJ + div(n, 33) * 8 + div(mod(n, 33) + 3, 4);
    if (mod(jump, 33) === 4 && jump - n === 4) leapJ += 1;
    leapG = div(gy, 4) - div((div(gy, 100) + 1) * 3, 4) - 150;
    march = 20 + leapJ - leapG;
    if (withoutLeap) return { gy, march };
    if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
    leap = mod(mod(n + 1, 33) - 1, 4);
    if (leap === -1) leap = 4;
    return { leap, gy, march };
  }

  function jalCalLeap(jy) {
    const bl = breaks.length;
    let jp = breaks[0], jm, jump, leap, n, i;
    if (jy < jp || jy >= breaks[bl - 1]) throw new Error('Invalid Jalaali year ' + jy);
    for (i = 1; i < bl; i++) {
      jm = breaks[i]; jump = jm - jp;
      if (jy < jm) break;
      jp = jm;
    }
    n = jy - jp;
    if (jump - n < 6) n = n - jump + div(jump + 4, 33) * 33;
    leap = mod(mod(n + 1, 33) - 1, 4);
    if (leap === -1) leap = 4;
    return leap;
  }

  function isLeapJalaaliYear(jy) { return jalCalLeap(jy) === 0; }

  function jalaaliMonthLength(jy, jm) {
    if (jm <= 6) return 31;
    if (jm <= 11) return 30;
    if (isLeapJalaaliYear(jy)) return 30;
    return 29;
  }

  function g2d(gy, gm, gd) {
    let d = div((gy + div(gm - 8, 6) + 100100) * 1461, 4) + div(153 * mod(gm + 9, 12) + 2, 5) + gd - 34840408;
    d = d - div(div(gy + 100100 + div(gm - 8, 6), 100) * 3, 4) + 752;
    return d;
  }

  function d2g(jdn) {
    let j, i, gd, gm, gy;
    j = 4 * jdn + 139361631;
    j = j + div(div(4 * jdn + 183187720, 146097) * 3, 4) * 4 - 3908;
    i = div(mod(j, 1461), 4) * 5 + 308;
    gd = div(mod(i, 153), 5) + 1;
    gm = mod(div(i, 153), 12) + 1;
    gy = div(j, 1461) - 100100 + div(8 - gm, 6);
    return { gy, gm, gd };
  }

  function j2d(jy, jm, jd) {
    const r = jalCal(jy, true);
    return g2d(r.gy, 3, r.march) + (jm - 1) * 31 - div(jm, 7) * (jm - 7) + jd - 1;
  }

  function d2j(jdn) {
    const gy = d2g(jdn).gy;
    let jy = gy - 621;
    let r = jalCal(jy, false);
    let jdn1f = g2d(gy, 3, r.march);
    let k = jdn - jdn1f;
    let jm, jd;
    if (k >= 0) {
      if (k <= 185) { jm = 1 + div(k, 31); jd = mod(k, 31) + 1; return { jy, jm, jd }; }
      else { k -= 186; }
    } else { jy -= 1; k += 179; if (r.leap === 1) k += 1; }
    jm = 7 + div(k, 30); jd = mod(k, 30) + 1;
    return { jy, jm, jd };
  }

  function toJalaali(gy, gm, gd) { return d2j(g2d(gy, gm, gd)); }
  function toGregorian(jy, jm, jd) { return d2g(j2d(jy, jm, jd)); }

  function hijriToJdn(hy, hm, hd) {
    return hd + Math.ceil(29.5 * (hm - 1)) + (hy - 1) * 354 + Math.floor((3 + 11 * hy) / 30) + 1948439 - 1;
  }

  function jdnToHijri(jdn) {
    let l = jdn - 1948440 + 10632;
    let n = Math.floor((l - 1) / 10631);
    l = l - 10631 * n + 354;
    let j = Math.floor((10985 - l) / 5316) * Math.floor((50 * l) / 17719) + Math.floor(l / 5670) * Math.floor((43 * l) / 15238);
    l = l - Math.floor((30 - j) / 15) * Math.floor((17719 * j) / 50) - Math.floor(j / 16) * Math.floor((15238 * j) / 43) + 29;
    let m = Math.floor((24 * l) / 709);
    let d = l - Math.floor((709 * m) / 24);
    let y = 30 * n + j - 30;
    return { hy: y, hm: m, hd: d };
  }

  function gregorianToHijri(gy, gm, gd) {
    const jdn = g2d(gy, gm, gd);
    return jdnToHijri(jdn);
  }

  function hijriToGregorian(hy, hm, hd) {
    const jdn = hijriToJdn(hy, hm, hd);
    return d2g(jdn);
  }

  function hijriMonthLength(hy, hm) {
    if (hm === 12) {
      const isLeap = ((11 * hy + 14) % 30) < 11;
      return isLeap ? 30 : 29;
    }
    return hm % 2 === 1 ? 30 : 29;
  }

  function daysInGregorianMonth(gy, gm) {
    return new Date(gy, gm, 0).getDate();
  }

  function pad(n) { return String(n).padStart(2, '0'); }

  function toPersianDigits(n) {
    const persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
    return String(n).split('').map(ch => {
      const code = ch.charCodeAt(0);
      if (code >= 48 && code <= 57) return persian[code - 48];
      return ch;
    }).join('');
  }

  function parseModelValue(val) {
    if (!val) return null;
    if (val instanceof Date) return val;
    const s = String(val).trim();
    let m = s.match(/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})(?:[ T](\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?/);
    if (m) {
      const y = parseInt(m[1]), mo = parseInt(m[2]), d = parseInt(m[3]);
      const h = m[4] ? parseInt(m[4]) : 0;
      const mi = m[5] ? parseInt(m[5]) : 0;
      const sec = m[6] ? parseInt(m[6]) : 0;
      const dt = new Date(y, mo - 1, d, h, mi, sec);
      if (!isNaN(dt.getTime())) return dt;
    }
    const ts = Date.parse(s);
    if (!isNaN(ts)) return new Date(ts);
    return null;
  }

  const monthNames = {
    jalali: ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
    gregorian: ['ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'],
    hijri: ['محرم', 'صفر', 'ربیع‌الاول', 'ربیع‌الثانی', 'جمادی‌الاول', 'جمادی‌الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذوالقعده', 'ذوالحجه'],
  };

  const weekdays = ['شنبه', 'یکشنبه', 'دوشنبه', 'سه‌شنبه', 'چهارشنبه', 'پنج‌شنبه', 'جمعه'];

  const timePresets = [
    { label: '۰۰:۰۰', h: 0, m: 0 },
    { label: '۰۸:۰۰', h: 8, m: 0 },
    { label: '۱۲:۰۰', h: 12, m: 0 },
    { label: '۱۸:۰۰', h: 18, m: 0 },
  ];

  // ==========================================================================
  // HZ-DATEPICKER CLASS
  // ==========================================================================
  class HzDatePicker {
    constructor(element) {
      this.el = element;
      this.input = this.el.querySelector('input[type="hidden"]');
      this.trigger = this.el.querySelector('.hz-datepicker__trigger');
      this.dropdown = this.el.querySelector('.hz-datepicker__dropdown');
      this.valueSpan = this.el.querySelector('.hz-select__value');
      this.clearBtn = this.el.querySelector('.hz-datepicker__clear');

      this.withTime = this.el.dataset.withTime === 'true';
      this.calendarType = this.el.dataset.defaultCalendar || 'jalali';
      this.clearable = this.el.dataset.clearable !== 'false';
      this.submitOnChange = this.el.dataset.submitOnChange === 'true';

      this.selectedDate = parseModelValue(this.input ? this.input.value : null);
      this.timeHour = this.selectedDate ? this.selectedDate.getHours() : 0;
      this.timeMinute = this.selectedDate ? this.selectedDate.getMinutes() : 0;

      const now = new Date();
      if (this.selectedDate) {
        this.initCurrentView(this.selectedDate);
      } else {
        this.initCurrentView(now);
      }

      this.isOpen = false;
      this.initEvents();
      this.updateDisplayValue();
    }

    initCurrentView(date) {
      const gy = date.getFullYear(), gm = date.getMonth() + 1, gd = date.getDate();
      if (this.calendarType === 'jalali') {
        const j = toJalaali(gy, gm, gd);
        this.currentYear = j.jy;
        this.currentMonth = j.jm;
      } else if (this.calendarType === 'hijri') {
        const h = gregorianToHijri(gy, gm, gd);
        this.currentYear = h.hy;
        this.currentMonth = h.hm;
      } else {
        this.currentYear = gy;
        this.currentMonth = gm;
      }
    }

    initEvents() {
      this.trigger.addEventListener('click', (e) => {
        if (e.target.closest('.hz-datepicker__clear')) {
          this.clearDate();
          return;
        }
        this.toggle();
      });

      document.addEventListener('click', (e) => {
        if (!this.el.contains(e.target) && !this.dropdown.contains(e.target)) {
          this.close();
        }
      });

      window.addEventListener('resize', () => { if (this.isOpen) this.updatePosition(); });
      window.addEventListener('scroll', () => { if (this.isOpen) this.updatePosition(); }, true);

      // Render Dropdown Content
      this.render();
    }

    toggle() {
      this.isOpen ? this.close() : this.open();
    }

    open() {
      this.isOpen = true;
      this.el.classList.add('hz-select--open');
      document.body.appendChild(this.dropdown);
      this.dropdown.style.display = 'flex';
      this.render();
      this.updatePosition();
    }

    close() {
      if (!this.isOpen) return;
      this.isOpen = false;
      this.el.classList.remove('hz-select--open');
      this.dropdown.style.display = 'none';
      this.el.appendChild(this.dropdown);
    }

    updatePosition() {
      const rect = this.trigger.getBoundingClientRect();
      const scrollY = window.scrollY || document.documentElement.scrollTop;
      const scrollX = window.scrollX || document.documentElement.scrollLeft;
      const viewportHeight = window.innerHeight;
      const dropdownHeight = this.dropdown.offsetHeight || 440;
      let top = rect.bottom + scrollY + 6;
      if (rect.bottom + dropdownHeight > viewportHeight && rect.top > dropdownHeight) {
        top = rect.top + scrollY - dropdownHeight - 6;
      }
      this.dropdown.style.position = 'absolute';
      this.dropdown.style.top = `${top}px`;
      this.dropdown.style.left = `${Math.max(10, rect.left + scrollX)}px`;
      this.dropdown.style.width = `${Math.max(rect.width, 340)}px`;
    }

    getDaysInMonth() {
      if (this.calendarType === 'jalali') return jalaaliMonthLength(this.currentYear, this.currentMonth);
      if (this.calendarType === 'hijri') return hijriMonthLength(this.currentYear, this.currentMonth);
      return daysInGregorianMonth(this.currentYear, this.currentMonth);
    }

    getDaysInPrevMonth() {
      let py = this.currentYear, pm = this.currentMonth - 1;
      if (pm < 1) { pm = 12; py--; }
      if (this.calendarType === 'jalali') return jalaaliMonthLength(py, pm);
      if (this.calendarType === 'hijri') return hijriMonthLength(py, pm);
      return daysInGregorianMonth(py, pm);
    }

    getGregorianForCalendar(y, m, d) {
      if (this.calendarType === 'jalali') {
        const g = toGregorian(y, m, d);
        return new Date(g.gy, g.gm - 1, g.gd);
      } else if (this.calendarType === 'hijri') {
        const g = hijriToGregorian(y, m, d);
        return new Date(g.gy, g.gm - 1, g.gd);
      } else {
        return new Date(y, m - 1, d);
      }
    }

    render() {
      const now = new Date();
      const nowJ = toJalaali(now.getFullYear(), now.getMonth() + 1, now.getDate());
      const nowH = gregorianToHijri(now.getFullYear(), now.getMonth() + 1, now.getDate());

      let selJ = null, selH = null, selG = null;
      if (this.selectedDate) {
        selG = { gy: this.selectedDate.getFullYear(), gm: this.selectedDate.getMonth() + 1, gd: this.selectedDate.getDate() };
        selJ = toJalaali(selG.gy, selG.gm, selG.gd);
        selH = gregorianToHijri(selG.gy, selG.gm, selG.gd);
      }

      // 1. Tabs
      let html = `
        <div class="hz-datepicker__tabs">
          <button class="hz-datepicker__tab ${this.calendarType === 'jalali' ? 'hz-datepicker__tab--active' : ''}" type="button" data-cal="jalali">
            <i class="fa-solid fa-calendar" style="margin-inline-end:6px;"></i>شمسی
          </button>
          <button class="hz-datepicker__tab ${this.calendarType === 'gregorian' ? 'hz-datepicker__tab--active' : ''}" type="button" data-cal="gregorian">
            <i class="fa-regular fa-calendar" style="margin-inline-end:6px;"></i>میلادی
          </button>
          <button class="hz-datepicker__tab ${this.calendarType === 'hijri' ? 'hz-datepicker__tab--active' : ''}" type="button" data-cal="hijri">
            <i class="fa-solid fa-moon" style="margin-inline-end:6px;"></i>قمری
          </button>
        </div>
      `;

      // 2. Header
      const monthTitle = monthNames[this.calendarType][this.currentMonth - 1];
      const yearTitle = toPersianDigits(this.currentYear);
      html += `
        <div class="hz-datepicker__header">
          <div class="hz-datepicker__nav">
            <button class="hz-datepicker__nav-btn" type="button" data-act="prev-year" title="سال قبل"><i class="fa-solid fa-angles-right"></i></button>
            <button class="hz-datepicker__nav-btn" type="button" data-act="prev-month" title="ماه قبل"><i class="fa-solid fa-chevron-right"></i></button>
          </div>
          <div class="hz-datepicker__current">
            <span class="hz-datepicker__month">${monthTitle}</span>
            <span class="hz-datepicker__year">${yearTitle}</span>
          </div>
          <div class="hz-datepicker__nav">
            <button class="hz-datepicker__nav-btn" type="button" data-act="next-month" title="ماه بعد"><i class="fa-solid fa-chevron-left"></i></button>
            <button class="hz-datepicker__nav-btn" type="button" data-act="next-year" title="سال بعد"><i class="fa-solid fa-angles-left"></i></button>
          </div>
        </div>
      `;

      // 3. Quick selects (Month / Year)
      let mOpts = '';
      monthNames[this.calendarType].forEach((mName, idx) => {
        mOpts += `<option value="${idx + 1}" ${this.currentMonth === idx + 1 ? 'selected' : ''}>${mName}</option>`;
      });
      let yOpts = '';
      for (let y = this.currentYear - 20; y <= this.currentYear + 20; y++) {
        yOpts += `<option value="${y}" ${this.currentYear === y ? 'selected' : ''}>${toPersianDigits(y)}</option>`;
      }
      html += `
        <div class="hz-datepicker__quick">
          <div class="hz-datepicker__quick-selects">
            <select class="hz-datepicker__quick-select" data-quick="month">${mOpts}</select>
            <select class="hz-datepicker__quick-select" data-quick="year">${yOpts}</select>
          </div>
        </div>
      `;

      // 4. Weekdays
      html += `<div class="hz-datepicker__weekdays">`;
      weekdays.forEach(wd => {
        html += `<span class="hz-datepicker__weekday ${wd === 'جمعه' ? 'hz-datepicker__weekday--fri' : ''}">${wd}</span>`;
      });
      html += `</div>`;

      // 5. Days Grid
      const daysInMonth = this.getDaysInMonth();
      const firstDayG = this.getGregorianForCalendar(this.currentYear, this.currentMonth, 1);
      const firstWeekday = (firstDayG.getDay() + 1) % 7;
      const daysInPrev = this.getDaysInPrevMonth();

      html += `<div class="hz-datepicker__days">`;

      // Previous month days
      for (let i = 0; i < firstDayWeekday(firstDayG); i++) {
        const dNum = daysInPrev - firstDayWeekday(firstDayG) + 1 + i;
        html += `<button class="hz-datepicker__day hz-datepicker__day--outside" type="button" disabled>${toPersianDigits(dNum)}</button>`;
      }

      // Current month days
      for (let d = 1; d <= daysInMonth; d++) {
        const gDate = this.getGregorianForCalendar(this.currentYear, this.currentMonth, d);
        const jsWd = (gDate.getDay() + 1) % 7;
        const isFri = jsWd === 6;

        let isToday = false;
        if (this.calendarType === 'jalali') isToday = nowJ.jy === this.currentYear && nowJ.jm === this.currentMonth && nowJ.jd === d;
        else if (this.calendarType === 'hijri') isToday = nowH.hy === this.currentYear && nowH.hm === this.currentMonth && nowH.hd === d;
        else isToday = now.getFullYear() === this.currentYear && (now.getMonth() + 1) === this.currentMonth && now.getDate() === d;

        let isSel = false;
        if (this.selectedDate) {
          if (this.calendarType === 'jalali') isSel = selJ.jy === this.currentYear && selJ.jm === this.currentMonth && selJ.jd === d;
          else if (this.calendarType === 'hijri') isSel = selH.hy === this.currentYear && selH.hm === this.currentMonth && selH.hd === d;
          else isSel = selG.gy === this.currentYear && selG.gm === this.currentMonth && selG.gd === d;
        }

        let classes = ['hz-datepicker__day'];
        if (isToday) classes.push('hz-datepicker__day--today');
        if (isSel) classes.push('hz-datepicker__day--selected');
        if (isFri) classes.push('hz-datepicker__day--weekend');

        html += `<button class="${classes.join(' ')}" type="button" data-day="${d}">${toPersianDigits(d)}</button>`;
      }
      html += `</div>`;

      // 6. Time Picker (if enabled)
      if (this.withTime) {
        html += `
          <div class="hz-datepicker__time">
            <div class="hz-datepicker__time-header">
              <i class="fa-regular fa-clock" style="margin-inline-end:6px;"></i> زمان
            </div>
            <div class="hz-datepicker__time-inputs">
              <div class="hz-datepicker__time-col">
                <button class="hz-datepicker__time-btn" type="button" data-time-act="hour-up"><i class="fa-solid fa-chevron-up"></i></button>
                <input class="hz-datepicker__time-input" type="number" min="0" max="23" value="${this.timeHour}" data-time-inp="hour" />
                <button class="hz-datepicker__time-btn" type="button" data-time-act="hour-down"><i class="fa-solid fa-chevron-down"></i></button>
                <small>ساعت</small>
              </div>
              <span class="hz-datepicker__time-sep">:</span>
              <div class="hz-datepicker__time-col">
                <button class="hz-datepicker__time-btn" type="button" data-time-act="min-up"><i class="fa-solid fa-chevron-up"></i></button>
                <input class="hz-datepicker__time-input" type="number" min="0" max="59" value="${this.timeMinute}" data-time-inp="min" />
                <button class="hz-datepicker__time-btn" type="button" data-time-act="min-down"><i class="fa-solid fa-chevron-down"></i></button>
                <small>دقیقه</small>
              </div>
            </div>
            <div class="hz-datepicker__time-presets">
              ${timePresets.map(p => `<button class="hz-datepicker__time-preset" type="button" data-preset="${p.h}:${p.m}">${p.label}</button>`).join('')}
            </div>
          </div>
        `;
      }

      // 7. Footer
      html += `
        <div class="hz-datepicker__footer">
          <button class="hz-btn hz-btn--ghost" type="button" data-act="today"><i class="fa-solid fa-calendar-day"></i> امروز</button>
          <div style="display:flex; gap:6px;">
            <button class="hz-btn hz-btn--ghost" type="button" data-act="clear"><i class="fa-solid fa-xmark"></i> پاک</button>
            <button class="hz-btn hz-btn--primary" type="button" data-act="confirm"><i class="fa-solid fa-check"></i> تایید</button>
          </div>
        </div>
      `;

      // 8. Preview
      let previewG = '', previewJ = '', previewH = '';
      if (this.selectedDate) {
        previewG = `${selG.gy}/${pad(selG.gm)}/${pad(selG.gd)}`;
        previewJ = `${selJ.jy}/${pad(selJ.jm)}/${pad(selJ.jd)}`;
        previewH = `${selH.hy}/${pad(selH.hm)}/${pad(selH.hd)}`;
        html += `
          <div class="hz-datepicker__preview">
            <small>
              <span>میلادی: ${toPersianDigits(previewG)}</span> •
              <span>شمسی: ${toPersianDigits(previewJ)}</span> •
              <span>قمری: ${toPersianDigits(previewH)}</span>
              ${this.withTime ? ` • ${toPersianDigits(pad(this.timeHour) + ':' + pad(this.timeMinute))}` : ''}
            </small>
          </div>
        `;
      }

      this.dropdown.innerHTML = html;
      this.bindDropdownEvents();
    }

    bindDropdownEvents() {
      // Tabs
      this.dropdown.querySelectorAll('.hz-datepicker__tab').forEach(tab => {
        tab.addEventListener('click', () => {
          this.switchCalendar(tab.dataset.cal);
        });
      });

      // Nav
      this.dropdown.querySelector('[data-act="prev-year"]').addEventListener('click', () => { this.currentYear--; this.render(); });
      this.dropdown.querySelector('[data-act="next-year"]').addEventListener('click', () => { this.currentYear++; this.render(); });
      this.dropdown.querySelector('[data-act="prev-month"]').addEventListener('click', () => {
        this.currentMonth--;
        if (this.currentMonth < 1) { this.currentMonth = 12; this.currentYear--; }
        this.render();
      });
      this.dropdown.querySelector('[data-act="next-month"]').addEventListener('click', () => {
        this.currentMonth++;
        if (this.currentMonth > 12) { this.currentMonth = 1; this.currentYear++; }
        this.render();
      });

      // Quick selects
      const qMonth = this.dropdown.querySelector('[data-quick="month"]');
      const qYear = this.dropdown.querySelector('[data-quick="year"]');
      if (qMonth) qMonth.addEventListener('change', (e) => { this.currentMonth = parseInt(e.target.value); this.render(); });
      if (qYear) qYear.addEventListener('change', (e) => { this.currentYear = parseInt(e.target.value); this.render(); });

      // Day Click
      this.dropdown.querySelectorAll('[data-day]').forEach(btn => {
        btn.addEventListener('click', () => {
          const d = parseInt(btn.dataset.day);
          const gDate = this.getGregorianForCalendar(this.currentYear, this.currentMonth, d);
          this.selectedDate = new Date(gDate.getFullYear(), gDate.getMonth(), gDate.getDate(), this.timeHour, this.timeMinute);
          this.updateValue();
          if (!this.withTime) {
            this.close();
          } else {
            this.render();
          }
        });
      });

      // Time inputs & buttons
      if (this.withTime) {
        const hourInp = this.dropdown.querySelector('[data-time-inp="hour"]');
        const minInp = this.dropdown.querySelector('[data-time-inp="min"]');
        if (hourInp) hourInp.addEventListener('change', (e) => { this.timeHour = Math.min(23, Math.max(0, parseInt(e.target.value) || 0)); this.updateValue(); });
        if (minInp) minInp.addEventListener('change', (e) => { this.timeMinute = Math.min(59, Math.max(0, parseInt(e.target.value) || 0)); this.updateValue(); });

        this.dropdown.querySelector('[data-time-act="hour-up"]')?.addEventListener('click', () => { this.timeHour = (this.timeHour + 1) % 24; this.updateValue(); this.render(); });
        this.dropdown.querySelector('[data-time-act="hour-down"]')?.addEventListener('click', () => { this.timeHour = (this.timeHour + 23) % 24; this.updateValue(); this.render(); });
        this.dropdown.querySelector('[data-time-act="min-up"]')?.addEventListener('click', () => { this.timeMinute = (this.timeMinute + 5) % 60; this.updateValue(); this.render(); });
        this.dropdown.querySelector('[data-time-act="min-down"]')?.addEventListener('click', () => { this.timeMinute = (this.timeMinute + 55) % 60; this.updateValue(); this.render(); });

        this.dropdown.querySelectorAll('[data-preset]').forEach(btn => {
          btn.addEventListener('click', () => {
            const [h, m] = btn.dataset.preset.split(':').map(Number);
            this.timeHour = h;
            this.timeMinute = m;
            this.updateValue();
            this.render();
          });
        });
      }

      // Footer
      this.dropdown.querySelector('[data-act="today"]')?.addEventListener('click', () => {
        const now = new Date();
        this.selectedDate = new Date(now.getFullYear(), now.getMonth(), now.getDate(), this.timeHour, this.timeMinute);
        this.initCurrentView(now);
        this.updateValue();
        this.close();
      });

      this.dropdown.querySelector('[data-act="clear"]')?.addEventListener('click', () => {
        this.clearDate();
      });

      this.dropdown.querySelector('[data-act="confirm"]')?.addEventListener('click', () => {
        this.updateValue();
        this.close();
      });
    }

    switchCalendar(type) {
      if (this.calendarType === type) return;
      const gDate = this.getGregorianForCalendar(this.currentYear, this.currentMonth, 1);
      this.calendarType = type;
      const gy = gDate.getFullYear(), gm = gDate.getMonth() + 1, gd = gDate.getDate();
      if (type === 'jalali') {
        const j = toJalaali(gy, gm, gd);
        this.currentYear = j.jy;
        this.currentMonth = j.jm;
      } else if (type === 'hijri') {
        const h = gregorianToHijri(gy, gm, gd);
        this.currentYear = h.hy;
        this.currentMonth = h.hm;
      } else {
        this.currentYear = gy;
        this.currentMonth = gm;
      }
      this.render();
    }

    clearDate() {
      this.selectedDate = null;
      if (this.input) this.input.value = '';
      this.updateDisplayValue();
      this.close();
      if (this.submitOnChange && this.input && this.input.form) {
        this.input.form.submit();
      }
    }

    updateValue() {
      if (!this.selectedDate) {
        if (this.input) this.input.value = '';
      } else {
        this.selectedDate.setHours(this.timeHour, this.timeMinute, 0, 0);
        const y = this.selectedDate.getFullYear();
        const m = pad(this.selectedDate.getMonth() + 1);
        const d = pad(this.selectedDate.getDate());
        if (this.withTime) {
          const hh = pad(this.timeHour);
          const mm = pad(this.timeMinute);
          if (this.input) this.input.value = `${y}-${m}-${d} ${hh}:${mm}:00`;
        } else {
          if (this.input) this.input.value = `${y}-${m}-${d}`;
        }
      }
      this.updateDisplayValue();
      if (this.submitOnChange && this.input && this.input.form) {
        this.input.form.submit();
      }
    }

    updateDisplayValue() {
      if (!this.selectedDate) {
        const ph = this.el.dataset.placeholder || 'انتخاب تاریخ...';
        this.valueSpan.textContent = ph;
        this.valueSpan.classList.add('hz-select__value--placeholder');
        if (this.clearBtn) this.clearBtn.style.display = 'none';
        return;
      }

      this.valueSpan.classList.remove('hz-select__value--placeholder');
      if (this.clearBtn) this.clearBtn.style.display = 'inline-flex';

      const gy = this.selectedDate.getFullYear();
      const gm = this.selectedDate.getMonth() + 1;
      const gd = this.selectedDate.getDate();

      let datePart = '';
      if (this.calendarType === 'jalali') {
        const j = toJalaali(gy, gm, gd);
        datePart = `${j.jy}/${pad(j.jm)}/${pad(j.jd)}`;
      } else if (this.calendarType === 'hijri') {
        const h = gregorianToHijri(gy, gm, gd);
        datePart = `${h.hy}/${pad(h.hm)}/${pad(h.hd)}`;
      } else {
        datePart = `${gy}/${pad(gm)}/${pad(gd)}`;
      }

      datePart = toPersianDigits(datePart);
      if (this.withTime) {
        const timePart = toPersianDigits(`${pad(this.timeHour)}:${pad(this.timeMinute)}`);
        this.valueSpan.textContent = `${datePart} - ساعت ${timePart}`;
      } else {
        this.valueSpan.textContent = datePart;
      }
    }
  }

  function firstDayWeekday(date) {
    return (date.getDay() + 1) % 7;
  }

  // ==========================================================================
  // HZ-SELECT CLASS (Single & Multi-Select with Search)
  // ==========================================================================
  class HzSelect {
    constructor(element) {
      this.el = element;
      this.isMulti = this.el.classList.contains('hz-select--multi');
      this.trigger = this.el.querySelector('.hz-select__trigger');
      this.dropdown = this.el.querySelector('.hz-select__dropdown');
      this.valueContainer = this.el.querySelector('.hz-select__value');
      this.searchInput = this.dropdown ? this.dropdown.querySelector('.hz-select__search') : null;
      this.searchClear = this.dropdown ? this.dropdown.querySelector('.hz-select__search-clear') : null;
      this.optionsList = this.dropdown ? this.dropdown.querySelector('.hz-select__options') : null;
      this.emptyEl = this.dropdown ? this.dropdown.querySelector('.hz-select__empty') : null;
      this.placeholder = this.el.dataset.placeholder || 'انتخاب کنید...';
      this.submitOnChange = this.el.dataset.submitOnChange === 'true';
      this.creatable = this.el.dataset.creatable === 'true';

      const decodeEntities = (str) => {
        if (!str || typeof str !== 'string' || !str.includes('&')) return str;
        const txt = document.createElement('textarea');
        txt.innerHTML = str;
        return txt.value;
      };

      // Read options from script tag, data attribute, or hidden select
      this.options = [];
      const scriptOpts = this.el.querySelector('script.hz-select__data-options');
      let rawOpts = scriptOpts ? scriptOpts.textContent.trim() : (this.el.dataset.options || this.el.getAttribute('data-options'));

      if (rawOpts) {
        try {
          this.options = JSON.parse(rawOpts);
        } catch (e1) {
          try {
            this.options = JSON.parse(decodeEntities(rawOpts));
          } catch (e2) {
            console.warn('Failed to parse options for hz-select:', e2, rawOpts);
            this.options = [];
          }
        }
      } else {
        // Read options from nested native select or options HTML
        const nativeSelect = this.el.querySelector('select');
        if (nativeSelect) {
          Array.from(nativeSelect.options).forEach(opt => {
            this.options.push({ label: opt.textContent.trim(), value: opt.value });
          });
        }
      }

      if (!Array.isArray(this.options)) {
        this.options = [];
      } else {
        this.options = this.options.map(opt => {
          if (typeof opt === 'object' && opt !== null) {
            return {
              value: String(opt.value !== undefined ? opt.value : (opt.id !== undefined ? opt.id : '')),
              label: String(opt.label !== undefined ? opt.label : (opt.name !== undefined ? opt.name : opt.title || '')),
            };
          }
          return { value: String(opt), label: String(opt) };
        });
      }

      this.isOpen = false;
      this.highlightedIndex = -1;
      this.searchQuery = '';

      // Value
      if (this.isMulti) {
        let rawVal = this.el.dataset.value || this.el.getAttribute('data-value');
        if (rawVal) {
          try {
            this.modelValue = JSON.parse(rawVal);
          } catch (e1) {
            try {
              this.modelValue = JSON.parse(decodeEntities(rawVal));
            } catch (e2) {
              this.modelValue = [];
            }
          }
        } else {
          this.modelValue = [];
        }
        if (!Array.isArray(this.modelValue)) {
          this.modelValue = this.modelValue ? [String(this.modelValue)] : [];
        } else {
          this.modelValue = this.modelValue.map(String);
        }
      } else {
        this.modelValue = this.el.dataset.value !== undefined ? String(this.el.dataset.value) : (this.el.getAttribute('data-value') || '');
      }

      this.initEvents();
      this.renderOptions();
      this.updateDisplay();
    }

    initEvents() {
      this.trigger.addEventListener('click', () => {
        this.toggle();
      });

      document.addEventListener('click', (e) => {
        if (!this.el.contains(e.target) && !this.dropdown.contains(e.target)) {
          this.close();
        }
      });

      window.addEventListener('resize', () => { if (this.isOpen) this.updatePosition(); });
      window.addEventListener('scroll', () => { if (this.isOpen) this.updatePosition(); }, true);

      // Search
      if (this.searchInput) {
        this.searchInput.addEventListener('input', (e) => {
          this.searchQuery = e.target.value.toLowerCase().trim();
          this.renderOptions();
        });
        this.searchInput.addEventListener('keydown', (e) => {
          if (e.key === 'Enter') {
            e.preventDefault();
            const createBtn = this.dropdown.querySelector('.hz-select__option--create');
            if (createBtn) {
              createBtn.click();
              return;
            }
            const firstOpt = this.dropdown.querySelector('.hz-select__option:not(.hz-select__option--create)');
            if (firstOpt) {
              firstOpt.click();
              return;
            }
          }
        });
        if (this.searchClear) {
          this.searchClear.addEventListener('click', () => {
            this.searchInput.value = '';
            this.searchQuery = '';
            this.renderOptions();
            this.searchInput.focus();
          });
        }
      }

      // Toolbar for multi-select
      const selectAllBtn = this.dropdown.querySelector('.hz-select__toolbar-btn:not(.hz-select__toolbar-btn--danger)');
      const clearBtn = this.dropdown.querySelector('.hz-select__toolbar-btn--danger');
      if (selectAllBtn) {
        selectAllBtn.addEventListener('click', () => {
          this.modelValue = this.options.map(o => String(o.value));
          this.updateValue();
          this.renderOptions();
        });
      }
      if (clearBtn) {
        clearBtn.addEventListener('click', () => {
          this.modelValue = [];
          this.updateValue();
          this.renderOptions();
        });
      }

      // Keyboard
      this.el.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') this.close();
        if (!this.isOpen && ['ArrowDown', 'ArrowUp', 'Enter', ' '].includes(e.key)) {
          e.preventDefault();
          this.open();
        }
      });
    }

    toggle() {
      this.isOpen ? this.close() : this.open();
    }

    open() {
      this.isOpen = true;
      this.el.classList.add('hz-select--open');
      document.body.appendChild(this.dropdown);
      this.dropdown.style.display = 'block';
      this.renderOptions();
      this.updatePosition();
      if (this.searchInput) {
        setTimeout(() => this.searchInput.focus(), 50);
      }
    }

    close() {
      if (!this.isOpen) return;
      this.isOpen = false;
      this.el.classList.remove('hz-select--open');
      this.dropdown.style.display = 'none';
      this.el.appendChild(this.dropdown);
      this.searchQuery = '';
      if (this.searchInput) this.searchInput.value = '';
      this.renderOptions();
    }

    updatePosition() {
      const rect = this.trigger.getBoundingClientRect();
      const scrollY = window.scrollY || document.documentElement.scrollTop;
      const scrollX = window.scrollX || document.documentElement.scrollLeft;
      const viewportHeight = window.innerHeight;
      const dropdownHeight = this.dropdown.offsetHeight || 260;
      let top = rect.bottom + scrollY + 6;
      if (rect.bottom + dropdownHeight > viewportHeight && rect.top > dropdownHeight) {
        top = rect.top + scrollY - dropdownHeight - 6;
      }
      this.dropdown.style.position = 'absolute';
      this.dropdown.style.top = `${top}px`;
      this.dropdown.style.left = `${Math.max(10, rect.left + scrollX)}px`;
      this.dropdown.style.width = `${Math.max(rect.width, 200)}px`;
      this.dropdown.style.zIndex = '99999';
    }

    renderOptions() {
      if (!this.optionsList) return;
      const query = (this.searchQuery || '').toLowerCase().trim();
      const filtered = this.options.filter(opt => {
        if (!opt) return false;
        if (!query) return true;
        return String(opt.label || opt.name || opt.value || '').toLowerCase().includes(query);
      });

      this.optionsList.innerHTML = '';

      const exactMatch = this.options.find(opt => {
        const lbl = String(opt.label || '').toLowerCase().trim();
        const val = String(opt.value || '').toLowerCase().trim();
        return lbl === query || val === query;
      });

      const canCreate = this.creatable && query.length > 0 && !exactMatch;

      if (filtered.length === 0 && !canCreate) {
        if (this.emptyEl) this.emptyEl.style.display = 'flex';
        return;
      }
      if (this.emptyEl) this.emptyEl.style.display = 'none';

      filtered.forEach(opt => {
        const item = document.createElement('div');
        item.className = 'hz-select__option';
        const valStr = String(opt.value !== undefined ? opt.value : '');
        const isSel = this.isMulti
          ? this.modelValue.includes(valStr)
          : String(this.modelValue) === valStr;

        if (isSel) item.classList.add('hz-select__option--selected');

        if (this.isMulti) {
          item.innerHTML = `
            <span class="hz-select__checkbox ${isSel ? 'hz-select__checkbox--checked' : ''}">
              <i class="fa-solid fa-check"></i>
            </span>
            <span class="hz-select__option-label">${opt.label}</span>
          `;
        } else {
          item.innerHTML = `
            <span class="hz-select__option-label">${opt.label}</span>
            ${isSel ? '<i class="fa-solid fa-check hz-select__option-check"></i>' : ''}
          `;
        }

        item.addEventListener('click', () => {
          this.selectOption(opt);
        });

        this.optionsList.appendChild(item);
      });

      if (canCreate) {
        const createItem = document.createElement('div');
        createItem.className = 'hz-select__option hz-select__option--create';
        const customText = (this.searchInput ? this.searchInput.value : this.searchQuery).trim();
        createItem.innerHTML = `
          <i class="fa-solid fa-plus-circle" style="color:var(--primary); font-size:1.05rem;"></i>
          <span class="hz-select__option-label">افزودن <strong>«${customText}»</strong> به عنوان مورد جدید</span>
        `;
        createItem.addEventListener('click', (e) => {
          e.stopPropagation();
          const newOpt = { value: customText, label: customText, isCustom: true };
          if (!this.options.some(o => String(o.value) === customText)) {
            this.options.unshift(newOpt);
          }
          this.selectOption(newOpt);
        });
        this.optionsList.appendChild(createItem);
      }
    }

    selectOption(opt) {
      const valStr = String(opt.value);
      if (this.isMulti) {
        const idx = this.modelValue.indexOf(valStr);
        if (idx !== -1) {
          this.modelValue.splice(idx, 1);
        } else {
          this.modelValue.push(valStr);
        }
        this.updateValue();
        this.renderOptions();
      } else {
        this.modelValue = valStr;
        this.updateValue();
        this.close();
      }
    }

    removeChip(val) {
      if (!this.isMulti) return;
      const idx = this.modelValue.indexOf(String(val));
      if (idx !== -1) {
        this.modelValue.splice(idx, 1);
        this.updateValue();
        this.renderOptions();
      }
    }

    updateValue() {
      // Sync hidden inputs
      const hiddenContainer = this.el.querySelector('.hz-select__hidden-inputs');
      if (hiddenContainer) {
        const name = this.el.dataset.name;
        if (this.isMulti) {
          hiddenContainer.innerHTML = this.modelValue.map(v => `<input type="hidden" name="${name}[]" value="${v}">`).join('');
        } else {
          hiddenContainer.innerHTML = `<input type="hidden" name="${name}" value="${this.modelValue}">`;
        }
      }

      this.updateDisplay();

      // Trigger custom change event
      const event = new CustomEvent('change', { detail: { value: this.modelValue } });
      this.el.dispatchEvent(event);

      // Auto submit form if requested
      if (this.submitOnChange) {
        const form = this.el.closest('form');
        if (form) form.submit();
      }
    }

    updateDisplay() {
      if (this.isMulti) {
        if (!this.modelValue || this.modelValue.length === 0) {
          this.valueContainer.innerHTML = `<span class="hz-select__value--placeholder">${this.placeholder}</span>`;
          return;
        }
        const selectedOpts = this.modelValue.map(v => this.options.find(o => String(o.value) === String(v))).filter(Boolean);
        const maxChips = 2;
        const visible = selectedOpts.slice(0, maxChips);
        const hiddenCount = selectedOpts.length - maxChips;

        let chipsHtml = visible.map(opt => `
          <span class="hz-select__chip">
            <span class="hz-select__chip-label">${opt.label}</span>
            <i class="fa-solid fa-xmark hz-select__chip-remove" data-val="${opt.value}"></i>
          </span>
        `).join('');

        if (hiddenCount > 0) {
          chipsHtml += `<span class="hz-select__chip hz-select__chip--more">+${hiddenCount}</span>`;
        }

        this.valueContainer.innerHTML = chipsHtml;

        // Bind chip remove buttons
        this.valueContainer.querySelectorAll('.hz-select__chip-remove').forEach(btn => {
          btn.addEventListener('click', (e) => {
            e.stopPropagation();
            this.removeChip(btn.dataset.val);
          });
        });
      } else {
        const selected = this.options.find(o => String(o.value) === String(this.modelValue));
        if (selected && selected.value !== '') {
          this.valueContainer.textContent = selected.label;
          this.valueContainer.classList.remove('hz-select__value--placeholder');
        } else {
          this.valueContainer.textContent = this.placeholder;
          this.valueContainer.classList.add('hz-select__value--placeholder');
        }
      }
    }

    setOptions(newOptions) {
      this.options = newOptions;
      this.el.dataset.options = JSON.stringify(newOptions);
      const exists = this.isMulti
        ? this.modelValue.some(v => this.options.some(o => String(o.value) === String(v)))
        : this.options.some(o => String(o.value) === String(this.modelValue));
      if (!exists) {
        this.modelValue = this.isMulti ? [] : '';
        this.updateValue();
      }
      this.renderOptions();
      this.updateDisplay();
    }

    setValue(val) {
      if (this.isMulti) {
        this.modelValue = Array.isArray(val) ? val.map(String) : (val ? [String(val)] : []);
      } else {
        this.modelValue = val !== null && val !== undefined ? String(val) : '';
      }
      this.updateValue();
      this.renderOptions();
      this.updateDisplay();
    }

    clear() {
      this.modelValue = this.isMulti ? [] : '';
      this.updateValue();
      this.renderOptions();
      this.updateDisplay();
    }
  }

  // ==========================================================================
  // INITIALIZATION HELPER
  // ==========================================================================
  function initHzComponents(root = document) {
    root.querySelectorAll('.hz-datepicker[data-hz-datepicker]').forEach(el => {
      if (!el._hzDatePicker) el._hzDatePicker = new HzDatePicker(el);
    });

    root.querySelectorAll('.hz-select[data-hz-select]').forEach(el => {
      if (!el._hzSelect) el._hzSelect = new HzSelect(el);
    });
  }

  window.initHzComponents = initHzComponents;

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initHzComponents());
  } else {
    initHzComponents();
  }

})(window, document);
