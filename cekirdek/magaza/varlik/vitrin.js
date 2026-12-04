(function () {
  'use strict';

  // PayTR dönüşü çerçeve içinde açıldıysa üst pencereye taşı.
  if (document.body && document.body.classList.contains('cerceve-kir') && window.top !== window.self) {
    var bag = document.querySelector('a[target=_top]');
    window.top.location.href = bag ? bag.href : window.location.href;
    return;
  }

  function bildir(mesaj, tur) {
    var eski = document.querySelector('.bildirim-anlik');
    if (eski) eski.remove();
    var p = document.createElement('p');
    p.className = 'bildirim bildirim-anlik bildirim-' + (tur || 'tamam');
    p.setAttribute('role', tur === 'hata' ? 'alert' : 'status');
    p.textContent = mesaj;
    if (tur !== 'hata') {
      var bag = document.createElement('a');
      bag.href = '/sepet';
      bag.textContent = 'Sepete git';
      p.appendChild(document.createTextNode(' '));
      p.appendChild(bag);
    }
    document.body.appendChild(p);
    setTimeout(function () { p.classList.add('kapaniyor'); setTimeout(function () { p.remove(); }, 400); }, 4000);
  }

  // Sepete ekle: sayfa yenilenmeden
  document.addEventListener('submit', function (o) {
    var f = o.target;
    if (!f.hasAttribute('data-sepete-ekle') || !window.fetch) return;
    o.preventDefault();
    var dugme = f.querySelector('button[type=submit]');
    if (dugme) dugme.disabled = true;
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json' }, credentials: 'same-origin' })
      .then(function (y) { return y.json(); })
      .then(function (s) {
        bildir(s.mesaj, s.ok ? 'tamam' : 'hata');
        if (s.ok) {
          document.querySelectorAll('[data-sepet-adet]').forEach(function (r) { r.textContent = s.adet; r.hidden = s.adet < 1; });
          document.dispatchEvent(new CustomEvent('sepet-degisti', { detail: s }));
        }
      })
      .catch(function () { f.submit(); })
      .finally(function () { if (dugme) dugme.disabled = false; });
  });

  // Sepette adet değişince kendiliğinden güncelle
  document.querySelectorAll('[data-otomatik-gonder]').forEach(function (k) {
    k.addEventListener('change', function () { if (k.form) k.form.submit(); });
  });

  // Ödeme formu: fatura türü ve fatura adresi alanları
  var turlar = document.querySelectorAll('[data-fatura-tur]');
  var ayni = document.querySelector('[data-fatura-ayni]');
  function faturaGoster() {
    var secili = document.querySelector('[data-fatura-tur]:checked');
    document.querySelectorAll('[data-fatura]').forEach(function (b) {
      b.hidden = !secili || b.getAttribute('data-fatura') !== secili.value;
    });
    var adres = document.querySelector('[data-fatura-adres]');
    if (adres && ayni) adres.hidden = ayni.checked;
  }
  turlar.forEach(function (r) { r.addEventListener('change', faturaGoster); });
  if (ayni) ayni.addEventListener('change', faturaGoster);
  if (turlar.length) faturaGoster();

  // Ürün galerisi: küçük resimler, oklar (klavyede sol/sağ), fare üstünde büyüteç
  var ana = document.querySelector('.urun-ana-gorsel');
  var kucukler = Array.prototype.slice.call(document.querySelectorAll('.urun-kucuk'));
  var sira = 0;
  var azHareketG = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function goster(n) {
    if (!ana || !kucukler.length) return;
    sira = (n + kucukler.length) % kucukler.length;
    var d = kucukler[sira];
    var img = ana.querySelector('img');
    var kaynak = ana.querySelector('source');
    if (kaynak) kaynak.remove();
    if (img) {
      var yeni = d.getAttribute('data-buyuk');
      if (azHareketG) { img.removeAttribute('srcset'); img.src = yeni; }
      else {
        ana.classList.add('geciyor');
        setTimeout(function () {
          img.removeAttribute('srcset'); img.src = yeni;
          var ac = function () { ana.classList.remove('geciyor'); };
          if (img.complete) ac(); else { img.onload = ac; img.onerror = ac; }
        }, 180);
      }
    }
    kucukler.forEach(function (x) { x.removeAttribute('aria-current'); });
    d.setAttribute('aria-current', 'true');
    var no = document.querySelector('[data-galeri-no]');
    if (no) no.textContent = sira + 1;
  }
  kucukler.forEach(function (d, n) { d.addEventListener('click', function () { goster(n); }); });
  document.querySelectorAll('[data-galeri-ok]').forEach(function (b) {
    b.addEventListener('click', function () { goster(sira + parseInt(b.getAttribute('data-galeri-ok'), 10)); });
  });
  if (ana && kucukler.length > 1) {
    document.addEventListener('keydown', function (o) {
      if (/INPUT|TEXTAREA|SELECT/.test((o.target.tagName || ''))) return;
      if (o.key === 'ArrowLeft') goster(sira - 1);
      if (o.key === 'ArrowRight') goster(sira + 1);
    });
    // Dokunmatik: kaydırarak geçiş
    var x0 = null;
    ana.addEventListener('touchstart', function (o) { x0 = o.touches[0].clientX; }, { passive: true });
    ana.addEventListener('touchend', function (o) {
      if (x0 === null) return;
      var dx = o.changedTouches[0].clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) goster(sira + (dx < 0 ? 1 : -1));
    });
  }
  if (ana && ana.hasAttribute('data-buyutec') && window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
    ana.addEventListener('mousemove', function (o) {
      if (o.target.closest('.galeri-ok, .galeri-sayac')) { ana.classList.remove('buyuk'); return; }
      var img = ana.querySelector('img');
      if (!img) return;
      var r = ana.getBoundingClientRect();
      img.style.transformOrigin = ((o.clientX - r.left) / r.width * 100) + '% ' + ((o.clientY - r.top) / r.height * 100) + '%';
      ana.classList.add('buyuk');
    });
    ana.addEventListener('mouseleave', function () { ana.classList.remove('buyuk'); });
  }
})();

// Kampanya slaytı: parmakla kaydırılır (scroll-snap), 6 saniyede bir kendisi geçer; üstüne gelince bekler.
// Hareketli görsel (MP4) yalnız görünür slayttayken indirilir ve oynar; slayt video bitmeden geçmez.
(function () {
  'use strict';
  var azHareket = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var dar = window.matchMedia ? window.matchMedia('(max-width: 700px)') : null;

  function gorunur(v) { return v.offsetWidth > 0 || v.offsetHeight > 0; }
  function videolar(kare) { return Array.prototype.filter.call(kare.querySelectorAll('video[data-video]'), gorunur); }
  function oynat(kare) {
    videolar(kare).forEach(function (v) {
      if (!v.getAttribute('src')) { v.preload = 'auto'; v.src = v.getAttribute('data-video'); }
      if (azHareket) { v.controls = true; return; }
      // Telefonda adres çubuğu kayınca resize gelir; oynayan video baştan başlamasın.
      if (!v.paused) return;
      try { v.currentTime = 0; } catch (h) { /* henüz yüklenmedi */ }
      var p = v.play();
      if (p && p.catch) p.catch(function () { /* güç tasarrufu: kapak görünür kalır */ });
    });
  }
  function durdur(kare) {
    kare.querySelectorAll('video[data-video]').forEach(function (v) { if (!v.paused) v.pause(); });
  }
  // Slaytta kalma süresi: en az 6 sn, video daha uzunsa bir turu (en çok 30 sn).
  function sure(kare) {
    var v = videolar(kare)[0];
    var s = v && isFinite(v.duration) ? v.duration * 1000 : 0;
    return Math.max(6000, Math.min(s, 30000));
  }

  document.querySelectorAll('[data-kampanya]').forEach(function (alan) {
    var iz = alan.querySelector('[data-kampanya-iz]');
    var kareler = alan.querySelectorAll('[data-kare]');
    var noktalar = alan.querySelectorAll('[data-kampanya-nokta]');
    if (!iz || !kareler.length) return;
    if (kareler.length < 2) {
      oynat(kareler[0]);
      if (dar) dar.addEventListener('change', function () { durdur(kareler[0]); oynat(kareler[0]); });
      return;
    }
    var sira = 0, sayac = null, bekle = false, durdu = azHareket, kaydirmaZaman = null;

    function goster(i, yumusak) {
      sira = (i + kareler.length) % kareler.length;
      iz.scrollTo({ left: kareler[sira].offsetLeft - iz.offsetLeft, behavior: yumusak === false || azHareket ? 'auto' : 'smooth' });
      isaretle();
    }
    function isaretle() {
      kareler.forEach(function (k, n) {
        k.classList.toggle('etkin', n === sira); k.setAttribute('aria-hidden', n === sira ? 'false' : 'true'); k.tabIndex = n === sira ? 0 : -1;
        if (n === sira) oynat(k); else durdur(k);
      });
      noktalar.forEach(function (d, n) { if (n === sira) d.setAttribute('aria-current', 'true'); else d.removeAttribute('aria-current'); });
    }
    function adim() {
      if (bekle || document.hidden) { sayac = setTimeout(adim, 1500); return; }
      goster(sira + 1);
      kur();
    }
    function kur() {
      clearTimeout(sayac);
      if (!durdu) sayac = setTimeout(adim, sure(kareler[sira]));
    }
    // Video süresi öğrenilince sayaç ona göre yeniden kurulur.
    kareler.forEach(function (k, n) {
      k.querySelectorAll('video[data-video]').forEach(function (v) {
        v.addEventListener('loadedmetadata', function () { if (n === sira) kur(); });
      });
    });
    iz.addEventListener('scroll', function () {
      clearTimeout(kaydirmaZaman);
      kaydirmaZaman = setTimeout(function () {
        var en = iz.clientWidth || 1;
        var yeni = Math.round(iz.scrollLeft / en);
        if (yeni !== sira && yeni >= 0 && yeni < kareler.length) { sira = yeni; isaretle(); kur(); }
      }, 80);
    }, { passive: true });
    alan.addEventListener('mouseenter', function () { bekle = true; });
    alan.addEventListener('mouseleave', function () { bekle = false; });
    alan.addEventListener('focusin', function () { bekle = true; });
    alan.addEventListener('focusout', function () { bekle = false; });
    var geri = alan.querySelector('[data-kampanya-geri]');
    var ileri = alan.querySelector('[data-kampanya-ileri]');
    if (geri) geri.addEventListener('click', function () { goster(sira - 1); kur(); });
    if (ileri) ileri.addEventListener('click', function () { goster(sira + 1); kur(); });
    noktalar.forEach(function (d) { d.addEventListener('click', function () { goster(parseInt(d.getAttribute('data-kampanya-nokta'), 10)); kur(); }); });
    iz.addEventListener('keydown', function (o) {
      if (o.key === 'ArrowRight') { o.preventDefault(); goster(sira + 1); kur(); }
      if (o.key === 'ArrowLeft') { o.preventDefault(); goster(sira - 1); kur(); }
    });
    window.addEventListener('resize', function () { goster(sira, false); });
    if (dar) dar.addEventListener('change', function () { durdur(kareler[sira]); oynat(kareler[sira]); });
    isaretle();
    kur();
  });
})();
