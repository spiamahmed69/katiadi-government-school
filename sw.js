/* কটিয়াদি সরকারি স্কুল — Service Worker (PWA)।
   শুধু স্ট্যাটিক সম্পদ (CSS/JS/ছবি/ম্যানিফেস্ট) ক্যাশ করে।
   ডাইনামিক PHP পেজ বা API কখনো ক্যাশ করে না — তাই পুরনো ফলাফল/নোটিশ দেখাবে না। */
const CACHE = 'kgs-v2';
const STATIC_ASSETS = [
  './offline.html',
  './site.webmanifest',
  './assets/css/style.css?v=5',
  './assets/js/main.js?v=3',
  './assets/js/qrcode.js?v=1',
  './assets/img/favicon.png',
  './assets/img/icon-192.png',
  './assets/img/icon-512.png',
  './assets/img/hero.jpg',
  './assets/img/assembly.jpg',
  './assets/img/classroom.jpg',
  './assets/img/computer-lab.jpg',
  './assets/img/cultural.jpg',
  './assets/img/library.jpg',
  './assets/img/playground.jpg',
  './assets/img/science-lab.jpg'
];
self.addEventListener('install', function (e) {
  e.waitUntil(caches.open(CACHE).then(function (c) { return c.addAll(STATIC_ASSETS); }).then(function () { return self.skipWaiting(); }));
});
self.addEventListener('activate', function (e) {
  e.waitUntil(caches.keys().then(function (keys) {
    return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
  }).then(function () { return self.clients.claim(); }));
});
self.addEventListener('fetch', function (e) {
  if (e.request.method !== 'GET') return;
  var url = new URL(e.request.url);
  if (url.origin !== self.location.origin) return; /* বাইরের সম্পদ ক্যাশ নয় */
  if (e.request.mode === 'navigate') {
    /* পেজ: সবসময় নেটওয়ার্ক, ব্যর্থ হলে অফলাইন পেজ */
    e.respondWith(fetch(e.request).catch(function () { return caches.match('./offline.html'); }));
    return;
  }
  if (url.pathname.indexOf('/assets/') !== -1) {
    /* স্ট্যাটিক সম্পদ: ক্যাশ-প্রথম, না থাকলে নেটওয়ার্ক থেকে এনে ক্যাশে রাখো */
    e.respondWith(caches.match(e.request).then(function (hit) {
      if (hit) return hit;
      return fetch(e.request).then(function (res) {
        if (res && res.status === 200) {
          var copy = res.clone();
          caches.open(CACHE).then(function (c) { c.put(e.request, copy); });
        }
        return res;
      });
    }));
  }
});
