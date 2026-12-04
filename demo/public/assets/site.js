(function () {
  'use strict';
  var azHareket = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function fiyatYaz(sayi) {
    var kurus = Math.abs(sayi - Math.round(sayi)) >= 0.005;
    return sayi.toLocaleString('tr-TR', { minimumFractionDigits: kurus ? 2 : 0, maximumFractionDigits: kurus ? 2 : 0 }) + ' TL';
  }

  // Kaide: kavanozlar yavaşça birbirine geçer (pişme rengi değişir gibi).
  var kaide = document.querySelector('[data-kaide]');
  if (kaide && !azHareket) {
    var numuneler = kaide.querySelectorAll('.numune');
    var sira = 0;
    var zamanlayici = null;
    function sonraki() {
      numuneler[sira].classList.remove('gorunur');
      numuneler[sira].setAttribute('aria-hidden', 'true');
      sira = (sira + 1) % numuneler.length;
      numuneler[sira].classList.add('gorunur');
      numuneler[sira].removeAttribute('aria-hidden');
    }
    function baslat() { if (!zamanlayici && numuneler.length > 1) zamanlayici = setInterval(sonraki, 5500); }
    function durdur() { clearInterval(zamanlayici); zamanlayici = null; }
    document.addEventListener('visibilitychange', function () { document.hidden ? durdur() : baslat(); });
    baslat();
  }

  // Kavanoz seçici: seçime göre fotoğraf, arka plan, ad ve fiyat değişir.
  var form = document.querySelector('[data-secici]');
  if (form) {
    var onizleme = form.querySelector('[data-onizleme]');
    var alanlar = {
      ad: form.querySelector('[data-o-ad]'), gramaj: form.querySelector('[data-o-gramaj]'),
      fiyat: form.querySelector('[data-o-fiyat]'), adres: form.querySelector('[data-o-adres]')
    };
    function guncelle() {
      var s = form.querySelector('input[name=urun]:checked');
      if (!s) return;
      var fiyat = parseFloat(s.getAttribute('data-fiyat')) || 0;
      onizleme.className = onizleme.className.replace(/\bton-\d\b/, 'ton-' + s.getAttribute('data-ton')).replace(/\bdolu-\w+\b/, 'dolu-' + s.getAttribute('data-dolu'));
      // Sol sahnede seçilen kavanozun fotoğrafı
      document.querySelectorAll('[data-urun-foto]').forEach(function (f) {
        var bu = f.getAttribute('data-urun-foto') === s.value;
        f.classList.toggle('etkin', bu);
        if (bu) f.removeAttribute('aria-hidden'); else f.setAttribute('aria-hidden', 'true');
      });
      alanlar.ad.textContent = s.getAttribute('data-ad');
      alanlar.gramaj.textContent = s.getAttribute('data-gramaj');
      alanlar.fiyat.textContent = fiyatYaz(fiyat);
      alanlar.adres.href = s.getAttribute('data-adres');
    }
    form.addEventListener('change', guncelle);
  }

  // Sepet sayacı eklenince zıplar.
  document.addEventListener('sepet-degisti', function () {
    document.querySelectorAll('[data-sepet-adet]').forEach(function (r) {
      r.classList.remove('zipla'); void r.offsetWidth; r.classList.add('zipla');
    });
  });

  // Bölümlerin parçaları sırayla belirir (yalnız ekranın altındakiler; betik çalışmazsa içerik zaten görünür).
  if (!azHareket && 'IntersectionObserver' in window) {
    var secici = '.vitrin-bas, .raf-urun, .kivam-yazi, .kivam-kolaj img, .sorular-foto, .sorular h2, .soru-liste details, .isletme-kutu, .kart, .hucre, .horeca-urun, .horeca-ozellik > div';
    var gozcu = new IntersectionObserver(function (girdiler) {
      var sayac = 0;
      girdiler.forEach(function (g) {
        if (!g.isIntersecting) return;
        g.target.style.setProperty('--gecikme', Math.min(sayac++ * 75, 450) + 'ms');
        g.target.classList.add('belirdi');
        gozcu.unobserve(g.target);
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    document.querySelectorAll(secici).forEach(function (el) {
      el.classList.add('belir');
      gozcu.observe(el);
    });
  }
})();
