/* কটিয়াদি সরকারি স্কুল — ছোট QR Code এনকোডার (ভেন্ডর করা, নিজস্ব কোড)।
   Byte mode, ECC level L, versions 1–6। কোনো বাইরের API বা লাইব্রেরি লাগে না।
   QR স্পেসিফিকেশন অনুযায়ী বানানো: Reed–Solomon ECC, মাস্ক মূল্যায়ন,
   ফরম্যাট তথ্য (BCH)। student-id পেজে পরিচয়পত্রের QR আঁকতে ব্যবহার হয়। */
(function (global) {
  "use strict";

  /* ---------- Galois field GF(256), primitive 0x11D ---------- */
  var EXP = new Array(512), LOG = new Array(256);
  (function () {
    var x = 1;
    for (var i = 0; i < 255; i++) {
      EXP[i] = x; LOG[x] = i;
      x <<= 1;
      if (x & 0x100) x ^= 0x11D;
    }
    for (var j = 255; j < 512; j++) EXP[j] = EXP[j - 255];
  })();
  function gfMul(a, b) {
    if (a === 0 || b === 0) return 0;
    return EXP[LOG[a] + LOG[b]];
  }

  /* ---------- Reed–Solomon (standard shift-register form) ----------
     Divisor: degree coefficients, leading x^degree term (coefficient 1) implicit. */
  function rsGenerator(degree) {
    var result = new Array(degree).fill(0);
    result[degree - 1] = 1;   /* monomial x^0 */
    var root = 1;
    for (var i = 0; i < degree; i++) {
      for (var j = 0; j < degree; j++) {
        result[j] = gfMul(result[j], root);
        if (j + 1 < degree) result[j] ^= result[j + 1];
      }
      root = gfMul(root, 0x02);
    }
    return result;
  }
  function rsRemainder(data, divisor) {
    var result = new Array(divisor.length).fill(0);
    data.forEach(function (b) {
      var factor = b ^ result.shift();
      result.push(0);
      divisor.forEach(function (coef, i) { result[i] ^= gfMul(coef, factor); });
    });
    return result;
  }

  /* ---------- Version table (ECC level L) ----------
     [totalCodewords, eccPerBlock, [[blockCount, dataCodewords], ...], alignPositions] */
  var VERSIONS = [
    null,
    { total: 26, ecc: 7, blocks: [[1, 19]], align: [] },
    { total: 44, ecc: 10, blocks: [[1, 34]], align: [6, 18] },
    { total: 70, ecc: 15, blocks: [[1, 55]], align: [6, 22] },
    { total: 100, ecc: 20, blocks: [[1, 80]], align: [6, 26] },
    { total: 134, ecc: 26, blocks: [[1, 108]], align: [6, 30] },
    { total: 172, ecc: 18, blocks: [[2, 68]], align: [6, 34] }
  ];
  function byteCapacity(v) {
    var dataCw = 0;
    VERSIONS[v].blocks.forEach(function (b) { dataCw += b[0] * b[1]; });
    return Math.floor((dataCw * 8 - 12) / 8);
  }

  /* ---------- Bit buffer ---------- */
  function BitBuffer() { this.bits = []; }
  BitBuffer.prototype.put = function (val, len) {
    for (var i = len - 1; i >= 0; i--) this.bits.push((val >>> i) & 1);
  };
  BitBuffer.prototype.putBytes = function (bytes) {
    for (var i = 0; i < bytes.length; i++) this.put(bytes[i], 8);
  };

  /* ---------- Mask formulas (x = col, y = row) ---------- */
  var MASKS = [
    function (x, y) { return (x + y) % 2 === 0; },
    function (x, y) { return y % 2 === 0; },
    function (x, y) { return x % 3 === 0; },
    function (x, y) { return (x + y) % 3 === 0; },
    function (x, y) { return (Math.floor(y / 2) + Math.floor(x / 3)) % 2 === 0; },
    function (x, y) { return (x * y) % 2 + (x * y) % 3 === 0; },
    function (x, y) { return ((x * y) % 2 + (x * y) % 3) % 2 === 0; },
    function (x, y) { return ((x + y) % 2 + (x * y) % 3) % 2 === 0; }
  ];

  function encode(text) {
    var bytes = (typeof TextEncoder !== "undefined")
      ? Array.prototype.slice.call(new TextEncoder().encode(text))
      : (function () { var a = []; for (var i = 0; i < text.length; i++) a.push(text.charCodeAt(i) & 0xFF); return a; })();
    var version = 0;
    for (var v = 1; v <= 6; v++) {
      if (bytes.length <= byteCapacity(v)) { version = v; break; }
    }
    if (!version) throw new Error("QR: text too long (max 134 bytes)");

    var ver = VERSIONS[version];
    var dataCw = 0;
    ver.blocks.forEach(function (b) { dataCw += b[0] * b[1]; });

    /* ---- data codewords ---- */
    var bb = new BitBuffer();
    bb.put(4, 4);                 /* byte mode */
    bb.put(bytes.length, 8);      /* character count (versions 1–9: 8 bits) */
    bb.putBytes(bytes);
    var capBits = dataCw * 8;
    var term = Math.min(4, capBits - bb.bits.length);
    for (var i = 0; i < term; i++) bb.bits.push(0);
    while (bb.bits.length % 8 !== 0) bb.bits.push(0);
    var pads = [0xEC, 0x11], pi = 0;
    while (bb.bits.length < capBits) { bb.put(pads[pi % 2], 8); pi++; }
    var dataBytes = [];
    for (var j = 0; j < bb.bits.length; j += 8) {
      var b = 0;
      for (var k = 0; k < 8; k++) b = (b << 1) | bb.bits[j + k];
      dataBytes.push(b);
    }

    /* ---- split into blocks, ECC, interleave ---- */
    var gen = rsGenerator(ver.ecc);
    var blocks = [], off = 0;
    ver.blocks.forEach(function (grp) {
      for (var n = 0; n < grp[0]; n++) {
        var d = dataBytes.slice(off, off + grp[1]); off += grp[1];
        blocks.push({ data: d, ecc: rsRemainder(d, gen) });
      }
    });
    var all = [];
    var maxData = Math.max.apply(null, blocks.map(function (b) { return b.data.length; }));
    for (var c = 0; c < maxData; c++) blocks.forEach(function (b) { if (c < b.data.length) all.push(b.data[c]); });
    for (var e = 0; e < ver.ecc; e++) blocks.forEach(function (b) { all.push(b.ecc[e]); });

    /* ---- build matrix with function modules ---- */
    var size = 21 + (version - 1) * 4;
    var modules = [], isFunc = [];
    for (var r = 0; r < size; r++) { modules.push(new Array(size).fill(false)); isFunc.push(new Array(size).fill(false)); }
    function setFunc(row, col, val) { modules[row][col] = !!val; isFunc[row][col] = true; }
    function finder(cx, cy) {
      for (var dy = -4; dy <= 4; dy++) for (var dx = -4; dx <= 4; dx++) {
        var x = cx + dx, y = cy + dy;
        if (x < 0 || y < 0 || x >= size || y >= size) continue;
        var d = Math.max(Math.abs(dx), Math.abs(dy));
        setFunc(y, x, d !== 2 && d !== 4);
      }
    }
    finder(3, 3); finder(size - 4, 3); finder(3, size - 4);
    for (var t = 8; t < size - 8; t++) {   /* timing */
      var val = (t % 2 === 0);
      setFunc(6, t, val); setFunc(t, 6, val);
    }
    ver.align.forEach(function (a) {        /* alignment patterns */
      ver.align.forEach(function (b) {
        if ((a === 6 && b === 6) || (a === 6 && b === size - 7) || (a === size - 7 && b === 6)) return;
        for (var dy = -2; dy <= 2; dy++) for (var dx = -2; dx <= 2; dx++) {
          setFunc(a + dy, b + dx, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
        }
      });
    });
    /* Reserve the format-info areas (value 0 for now) BEFORE data placement:
       data bits must never land there, and mask evaluation must see them as
       fixed 0 function modules — exactly like the reference implementation. */
    for (var fi = 0; fi < 6; fi++) setFunc(fi, 8, false);
    setFunc(7, 8, false); setFunc(8, 8, false); setFunc(8, 7, false);
    for (var fi2 = 9; fi2 < 15; fi2++) setFunc(8, 14 - fi2, false);
    for (var fi3 = 0; fi3 < 8; fi3++) setFunc(8, size - 1 - fi3, false);
    for (var fi4 = 8; fi4 < 15; fi4++) setFunc(size - 15 + fi4, 8, false);
    setFunc(size - 8, 8, false);   /* dark module, real value set later */

    /* ---- place data bits (zigzag) ---- */
    var bits = [];
    all.forEach(function (byte) { for (var i = 7; i >= 0; i--) bits.push((byte >>> i) & 1); });
    var bi = 0;
    for (var right = size - 1; right >= 1; right -= 2) {
      if (right === 6) right = 5;
      for (var vert = 0; vert < size; vert++) {
        for (var jj = 0; jj < 2; jj++) {
          var x = right - jj;
          var upward = ((right + 1) & 2) === 0;
          var y = upward ? size - 1 - vert : vert;
          if (!isFunc[y][x] && bi < bits.length) { modules[y][x] = bits[bi] === 1; bi++; }
        }
      }
    }

    /* ---- mask evaluation + format info ---- */
    function penalty(mods) {
      var n = mods.length, score = 0, r, c, k;
      function runPenalty(line) {
        var s = 0, run = 1, col = line[0];
        for (var i = 1; i <= line.length; i++) {
          if (i < line.length && line[i] === col) { run++; continue; }
          if (run >= 5) s += 3 + (run - 5);
          if (i < line.length) { col = line[i]; run = 1; }
        }
        return s;
      }
      for (r = 0; r < n; r++) score += runPenalty(mods[r]);
      for (c = 0; c < n; c++) { var colArr = []; for (r = 0; r < n; r++) colArr.push(mods[r][c]); score += runPenalty(colArr); }
      for (r = 0; r < n - 1; r++) for (c = 0; c < n - 1; c++) {
        if (mods[r][c] === mods[r][c + 1] && mods[r][c] === mods[r + 1][c] && mods[r][c] === mods[r + 1][c + 1]) score += 3;
      }
      function finderPenalty(line) {
        var s = 0;
        for (var i = 0; i + 10 < line.length; i++) {
          var p1 = true, p2 = true;
          for (k = 0; k < 11; k++) {
            var want1 = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0][k];
            var want2 = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1][k];
            if (line[i + k] !== !!want1) p1 = false;
            if (line[i + k] !== !!want2) p2 = false;
          }
          if (p1 || p2) s += 40;
        }
        return s;
      }
      for (r = 0; r < n; r++) score += finderPenalty(mods[r]);
      for (c = 0; c < n; c++) { var col2 = []; for (r = 0; r < n; r++) col2.push(mods[r][c]); score += finderPenalty(col2); }
      var dark = 0;
      for (r = 0; r < n; r++) for (c = 0; c < n; c++) if (mods[r][c]) dark++;
      var pct = dark * 100 / (n * n);
      score += Math.floor(Math.abs(pct - 50) / 5) * 10;
      return score;
    }
    function applyMask(mask, mods) {
      var out = mods.map(function (row) { return row.slice(); });
      for (var y = 0; y < size; y++) for (var x = 0; x < size; x++) {
        if (!isFunc[y][x] && MASKS[mask](x, y)) out[y][x] = !out[y][x];
      }
      return out;
    }
    var bestMask = 0, bestScore = Infinity, bestMods = null;
    for (var m = 0; m < 8; m++) {
      var cand = applyMask(m, modules);
      var sc = penalty(cand);
      if (sc < bestScore) { bestScore = sc; bestMask = m; bestMods = cand; }
    }
    modules = bestMods;

    /* format info: ECC level L = 01 */
    var data = (1 << 3) | bestMask, rem = data;
    for (var fi = 0; fi < 10; fi++) rem = (rem << 1) ^ ((rem >> 9) * 0x537);
    var fmt = ((data << 10) | rem) ^ 0x5412;
    var bit = function (i) { return ((fmt >>> i) & 1) !== 0; };
    for (var fi2 = 0; fi2 <= 5; fi2++) setFunc(fi2, 8, bit(fi2));
    setFunc(7, 8, bit(6)); setFunc(8, 8, bit(7)); setFunc(8, 7, bit(8));
    for (var fi3 = 9; fi3 < 15; fi3++) setFunc(8, 14 - fi3, bit(fi3));
    for (var fi4 = 0; fi4 < 8; fi4++) setFunc(8, size - 1 - fi4, bit(fi4));
    for (var fi5 = 8; fi5 < 15; fi5++) setFunc(size - 15 + fi5, 8, bit(fi5));
    setFunc(size - 8, 8, true);   /* dark module */
    /* re-apply chosen mask result (format bits are function modules, already set above) */
    for (var y2 = 0; y2 < size; y2++) for (var x2 = 0; x2 < size; x2++) if (!isFunc[y2][x2]) modules[y2][x2] = bestMods[y2][x2];

    return { version: version, size: size, modules: modules, mask: bestMask };
  }

  function toSVG(text, opts) {
    opts = opts || {};
    var res = encode(text);
    var n = res.size, quiet = (opts.quiet === undefined ? 2 : opts.quiet);
    var total = n + quiet * 2, cell = 100 / total;
    var cls = opts.cls || "qr-svg";
    var out = '<svg class="' + cls + '" width="140" height="140" viewBox="0 0 100 100" role="img" aria-label="QR কোড" xmlns="http://www.w3.org/2000/svg">';
    out += '<rect x="0" y="0" width="100" height="100" fill="#fff"/>';
    for (var y = 0; y < n; y++) {
      var row = "";
      for (var x = 0; x < n; x++) if (res.modules[y][x]) row += "M" + ((x + quiet) * cell).toFixed(3) + " " + ((y + quiet) * cell).toFixed(3) + "h" + cell.toFixed(3) + "v" + cell.toFixed(3) + "h-" + cell.toFixed(3) + "Z";
      if (row) out += '<path d="' + row + '" fill="#0B115E"/>';
    }
    return out + "</svg>";
  }

  function renderInto(el, text) {
    if (!el) return false;
    try { el.innerHTML = toSVG(text, { cls: "qr-svg" }); return true; }
    catch (e) { el.innerHTML = '<p class="empty">QR কোড তৈরি করা যায়নি।</p>'; return false; }
  }

  global.QRKGS = { encode: encode, toSVG: toSVG, renderInto: renderInto };
})(typeof window !== "undefined" ? window : globalThis);

/* Node test hook: `node assets/js/qrcode.js "text"` prints the matrix. */
if (typeof module !== "undefined" && require.main === module) {
  var res = QRKGS.encode(process.argv[2] || "");
  console.log("version " + res.version + " size " + res.size + " mask " + res.mask);
  res.modules.forEach(function (row) { console.log(row.map(function (c) { return c ? "1" : "0"; }).join("")); });
}
