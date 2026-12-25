(function () {
  'use strict';

  var csrf = (document.querySelector('meta[name=csrf]') || {}).content || '';
  var bildirimAlan = document.querySelector('.bildirim-alan');
  var zamanlayici;

  function bildir(mesaj, tur) {
    if (!bildirimAlan) return;
    bildirimAlan.innerHTML = '';
    var p = document.createElement('p');
    p.className = 'bildirim bildirim-' + (tur || 'tamam');
    p.textContent = mesaj;
    if ((tur || 'tamam') === 'tamam' && document.body.dataset.site) {
      var bag = document.createElement('a');
      bag.href = document.body.dataset.site;
      bag.target = '_blank';
      bag.rel = 'noopener';
      bag.textContent = 'Sitede gör';
      p.appendChild(document.createTextNode(' '));
      p.appendChild(bag);
    }
    bildirimAlan.appendChild(p);
    clearTimeout(zamanlayici);
    if (tur !== 'hata') zamanlayici = setTimeout(function () { p.remove(); }, 5000);
  }

  // Uzun süren işlem: düğme kilitlenir, bekleme yazısı görünür (çift tıklama ikinci eşitlemeyi başlatmasın).
  document.addEventListener('submit', function (o) {
    var f = o.target;
    if (!f.hasAttribute('data-bekle') || o.defaultPrevented) return;
    var d = f.querySelector('button[type=submit]');
    if (d) {
      // Değeri gönderilsin diye gizli alana taşı, sonra kilitle.
      var g = document.createElement('input');
      g.type = 'hidden'; g.name = d.name; g.value = d.value;
      f.appendChild(g);
      setTimeout(function () { d.disabled = true; d.setAttribute('aria-busy', 'true'); }, 0);
    }
    var p = document.createElement('p');
    p.className = 'aciklama';
    p.setAttribute('role', 'status');
    p.textContent = f.getAttribute('data-bekle');
    f.appendChild(p);
  });

  // Silme onayı: tarayıcı penceresi yerine sayfa içi kutu
  var kutu = document.getElementById('onay-kutusu');
  var bekleyen = null, basilan = null;
  document.addEventListener('submit', function (o) {
    var f = o.target;
    if (!f.hasAttribute('data-sil') || f.dataset.onaylandi || !kutu || !kutu.showModal) return;
    o.preventDefault();
    bekleyen = f;
    // Basılan düğme (ör. islem=sil) yeniden gönderimde de gitmeli; yoksa sunucu işlemi "kaydet" sanar.
    basilan = o.submitter && o.submitter.form === f ? o.submitter : null;
    document.getElementById('onay-metni').textContent = f.getAttribute('data-sil');
    kutu.querySelector('[data-onay-evet]').textContent = f.getAttribute('data-sil-dugme') || 'Evet, sil';
    kutu.showModal();
  }, true);
  if (kutu) {
    kutu.querySelector('[data-onay-vazgec]').addEventListener('click', function () { kutu.close(); bekleyen = null; });
    kutu.querySelector('[data-onay-evet]').addEventListener('click', function () {
      if (!bekleyen) return;
      bekleyen.dataset.onaylandi = '1';
      kutu.close();
      if (bekleyen.requestSubmit) {
        bekleyen.requestSubmit(basilan);
      } else {
        if (basilan && basilan.name) {
          var gizli = document.createElement('input');
          gizli.type = 'hidden';
          gizli.name = basilan.name;
          gizli.value = basilan.value;
          bekleyen.appendChild(gizli);
        }
        bekleyen.submit();
      }
    });
  }

  // Satırdan fiyat değiştirme: sayfa yenilenmeden kaydeder
  document.addEventListener('submit', function (o) {
    var f = o.target;
    if (!f.classList.contains('fiyat-form')) return;
    o.preventDefault();
    var dugme = f.querySelector('button');
    dugme.disabled = true;
    fetch(f.action, { method: 'POST', body: new FormData(f), headers: { Accept: 'application/json', 'X-CSRF': csrf }, credentials: 'same-origin' })
      .then(function (y) { return y.json(); })
      .then(function (s) {
        if (s.ok) {
          var kutu = f.querySelector('input[name=fiyat]');
          kutu.value = s.deger;
          kutu.defaultValue = s.deger;
          bildir('Kaydedildi: ' + s.ad + ', ' + s.fiyat);
        } else {
          bildir(s.mesaj || 'Kaydedilemedi.', 'hata');
        }
      })
      .catch(function () { bildir('Bağlantı kurulamadı. Lütfen yeniden deneyin.', 'hata'); })
      .finally(function () { dugme.disabled = false; });
  });

  // Ürün listesi: arama ve kategori süzgeci
  var ara = document.getElementById('urun-ara');
  var kat = document.getElementById('urun-kategori');
  // "SIVI", "sıvı" ve "sivi" aynı ürünü bulsun: küçük harf, aksansız.
  function sade(m) {
    return m.toLocaleLowerCase('tr').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/ı/g, 'i').trim();
  }
  function suz() {
    var q = ara ? sade(ara.value) : '';
    var k = kat ? kat.value : '';
    var gorunen = 0;
    document.querySelectorAll('[data-urun]').forEach(function (s) {
      var uygun = (!q || sade(s.dataset.ad).indexOf(q) !== -1) && (!k || s.dataset.kategori === k);
      s.hidden = !uygun;
      if (uygun) gorunen++;
    });
    var bos = document.getElementById('urun-bos');
    if (bos) bos.hidden = gorunen !== 0;
  }
  if (ara) ara.addEventListener('input', suz);
  if (kat) kat.addEventListener('change', suz);

  // Fotoğraf seçimi: önizleme ve yüklemeden önce küçültme
  var EN_BUYUK = 2000;
  function kucult(girdi, dosya) {
    return new Promise(function (coz) {
      if (!window.createImageBitmap || !window.DataTransfer) return coz(dosya);
      createImageBitmap(dosya, { imageOrientation: 'from-image' }).then(function (b) {
        var sinir = parseInt(girdi.getAttribute('data-kucult'), 10) || EN_BUYUK;
        var oran = Math.min(1, sinir / Math.max(b.width, b.height));
        if (oran === 1 && dosya.size < 2097152) return coz(dosya);
        var t = document.createElement('canvas');
        t.width = Math.round(b.width * oran);
        t.height = Math.round(b.height * oran);
        var c = t.getContext('2d');
        c.fillStyle = '#fff';
        c.fillRect(0, 0, t.width, t.height);
        c.drawImage(b, 0, 0, t.width, t.height);
        t.toBlob(function (blob) {
          if (!blob) return coz(dosya);
          var ad = dosya.name.replace(/\.[^.]+$/, '') + '.jpg';
          var yeni = new File([blob], ad, { type: 'image/jpeg' });
          var dt = new DataTransfer();
          dt.items.add(yeni);
          girdi.files = dt.files;
          coz(yeni);
        }, 'image/jpeg', 0.88);
      }).catch(function () { coz(dosya); });
    });
  }
  // MP4: küçültülmez; ilk karesi kapak resmi olarak yanındaki gizli alana konur (sitede video gelene kadar görünür).
  var VIDEO_EN_BUYUK = 15 * 1024 * 1024;
  function kapakCikar(girdi, dosya, onizleme) {
    var kapak = girdi.parentElement.querySelector('input[data-kapak]');
    if (kapak) kapak.value = '';
    if (!kapak || !window.DataTransfer) return;
    var v = document.createElement('video');
    var adres = URL.createObjectURL(dosya);
    v.muted = true;
    v.playsInline = true;
    v.preload = 'auto';
    // Bazı tarayıcılar (ör. Windows'ta WebKit) seçilen dosyayı önizleyemez ama video sağlamdır: dosya silinmez,
    // kapaksız yüklenir. Bozuk/HEVC/MOV dosyayı sunucu anlaşılır mesajla reddeder.
    v.addEventListener('error', function () {
      URL.revokeObjectURL(adres);
      var bilgi = girdi.parentElement.querySelector('.secim-bilgi');
      if (bilgi && !bilgi.hidden) bilgi.textContent += ' Önizleme bu tarayıcıda gösterilemiyor, kaydedince kontrol edilir.';
    }, { once: true });
    v.addEventListener('loadeddata', function () { v.currentTime = Math.min(0.1, (v.duration || 1) / 2); }, { once: true });
    v.addEventListener('seeked', function () {
      var sinir = parseInt(girdi.getAttribute('data-kucult'), 10) || EN_BUYUK;
      var oran = Math.min(1, sinir / Math.max(v.videoWidth, v.videoHeight));
      var t = document.createElement('canvas');
      t.width = Math.round(v.videoWidth * oran);
      t.height = Math.round(v.videoHeight * oran);
      if (!t.width || !t.height) return;
      t.getContext('2d').drawImage(v, 0, 0, t.width, t.height);
      t.toBlob(function (blob) {
        URL.revokeObjectURL(adres);
        if (!blob) return;
        var dt = new DataTransfer();
        dt.items.add(new File([blob], 'kapak.jpg', { type: 'image/jpeg' }));
        kapak.files = dt.files;
        if (onizleme) { onizleme.src = URL.createObjectURL(blob); onizleme.hidden = false; }
      }, 'image/jpeg', 0.9);
    }, { once: true });
    v.src = adres;
  }
  document.querySelectorAll('input[data-kucult]').forEach(function (g) {
    g.addEventListener('change', function () {
      var d = g.files && g.files[0];
      var onizleme = g.parentElement.querySelector('.onizleme');
      var bilgi = g.parentElement.querySelector('.secim-bilgi');
      if (bilgi) bilgi.hidden = true;
      if (!d) { if (onizleme) onizleme.hidden = true; return; }
      if (/^video\//.test(d.type) || /\.(mp4|m4v|mov)$/i.test(d.name)) {
        if (onizleme) onizleme.hidden = true;
        if (bilgi) {
          bilgi.textContent = 'Video seçildi: ' + d.name + ' (' + (d.size / 1048576).toFixed(1).replace('.', ',') + ' MB). Kaydet\'e basınca yüklenir.';
          bilgi.hidden = false;
        }
        if (d.size > VIDEO_EN_BUYUK) {
          g.value = '';
          if (bilgi) bilgi.hidden = true;
          bildir('Video çok büyük (' + (d.size / 1048576).toFixed(1).replace('.', ',') + ' MB), en fazla 15 MB olabilir. Canva\'da indirirken kaliteyi 720p seçin ya da videoyu kısaltın.', 'hata');
          return;
        }
        kapakCikar(g, d, onizleme);
        return;
      }
      if (/\.(heic|heif)$/i.test(d.name) || /heic|heif/i.test(d.type)) {
        g.value = '';
        if (onizleme) onizleme.hidden = true;
        bildir('Bu fotoğraf biçimi desteklenmiyor, lütfen JPG olarak yükleyin.', 'hata');
        return;
      }
      kucult(g, d).then(function (son) {
        if (onizleme) { onizleme.src = URL.createObjectURL(son); onizleme.hidden = false; }
        if (g.form && g.form.hasAttribute('data-otomatik')) g.form.requestSubmit();
      });
    });
  });

  // Çoklu fotoğraf: her biri tarayıcıda küçültülür, yükleme hızlı ve sunucu sınırının altında kalır.
  document.querySelectorAll('input[data-kucult-cok]').forEach(function (g) {
    g.addEventListener('change', function () {
      var dosyalar = Array.prototype.slice.call(g.files || []);
      var en = parseInt(g.getAttribute('data-kucult-cok'), 10) || 10;
      if (dosyalar.length > en) {
        bildir('Bir seferde en fazla ' + en + ' fotoğraf seçin.', 'hata');
        dosyalar = dosyalar.slice(0, en);
      }
      dosyalar = dosyalar.filter(function (d) { return !/\.(heic|heif)$/i.test(d.name) && !/heic|heif/i.test(d.type); });
      if (!window.DataTransfer) return;
      var gecici = document.createElement('input');
      gecici.type = 'file';
      Promise.all(dosyalar.map(function (d) { return kucult(gecici, d); })).then(function (sonlar) {
        var dt = new DataTransfer();
        sonlar.forEach(function (s) { dt.items.add(s); });
        g.files = dt.files;
        var sayi = g.parentElement.querySelector('.secim-sayisi');
        if (sayi) sayi.textContent = sonlar.length ? sonlar.length + ' fotoğraf seçildi' : '';
      });
    });
  });

  // Dosyalı formlarda ilerleme göstergesi
  document.querySelectorAll('form[data-yukleme]').forEach(function (f) {
    f.addEventListener('submit', function (o) {
      if (o.defaultPrevented || !window.XMLHttpRequest) return;
      var dosyaVar = Array.prototype.some.call(f.querySelectorAll('input[type=file]'), function (g) { return g.files && g.files.length; });
      if (!dosyaVar) return;
      o.preventDefault();
      // Sunucu tek seferde 18 MB'tan fazlasını almaz (iki video birden): aşarsa form boş gider, önceden söyle.
      var toplam = 0;
      f.querySelectorAll('input[type=file]').forEach(function (g) { Array.prototype.forEach.call(g.files || [], function (d) { toplam += d.size; }); });
      if (toplam > 17 * 1024 * 1024) {
        bildir('Seçilen dosyalar birlikte çok büyük. Önce birini seçip kaydedin, sonra ötekini ekleyin.', 'hata');
        return;
      }
      var dugme = f.querySelector('button[type=submit]');
      var cubuk = document.createElement('progress');
      cubuk.className = 'ilerleme';
      cubuk.max = 100;
      cubuk.value = 0;
      cubuk.setAttribute('aria-label', 'Yükleniyor');
      if (dugme) {
        dugme.parentElement.after(cubuk);
        dugme.disabled = true;
      } else {
        f.appendChild(cubuk);
      }
      var x = new XMLHttpRequest();
      x.open('POST', f.getAttribute('action') || location.href);
      x.upload.addEventListener('progress', function (a) { if (a.lengthComputable) cubuk.value = a.loaded / a.total * 100; });
      x.addEventListener('load', function () {
        document.open();
        history.replaceState(null, '', x.responseURL);
        document.write(x.responseText);
        document.close();
        if (f.dataset.capa) location.hash = f.dataset.capa;
      });
      x.addEventListener('error', function () {
        cubuk.remove();
        if (dugme) dugme.disabled = false;
        bildir('Fotoğraf yüklenemedi. Bağlantınızı kontrol edin; sorun sürerse dosyanın adını kısaltıp yeniden deneyin.', 'hata');
      });
      // new FormData(f) basılan düğmeyi (ör. islem=yukle) taşımaz; elle eklenmezse sunucu işlemi tanımaz.
      var veri = new FormData(f);
      var basilan = o.submitter;
      if (basilan && basilan.name && !veri.has(basilan.name)) veri.append(basilan.name, basilan.value);
      x.send(veri);
    });
  });

  // Ürün listesi: boş kalan başlıkları gizle
  function gruplariGuncelle() {
    document.querySelectorAll('[data-grup]').forEach(function (b) {
      var s = b.nextElementSibling, dolu = false;
      while (s && !s.hasAttribute('data-grup')) {
        if (!s.hidden) dolu = true;
        s = s.nextElementSibling;
      }
      b.hidden = !dolu;
    });
  }
  if (ara) ara.addEventListener('input', gruplariGuncelle);
  if (kat) kat.addEventListener('change', gruplariGuncelle);

  // Panel turu: sayfalar arasında ?tur=N ile ilerler
  var turVeri = document.getElementById('tur-adimlari');
  var adimlar = [];
  try { adimlar = JSON.parse(turVeri ? turVeri.textContent : '[]'); } catch (h) { adimlar = []; }
  var GORULDU = 'sb_tur_goruldu';
  function goruldu() { try { return localStorage.getItem(GORULDU) === '1'; } catch (h) { return false; } }
  function gorulduYap() { try { localStorage.setItem(GORULDU, '1'); } catch (h) { /* gizli sekme */ } }

  function adimaGit(n) {
    var a = adimlar[n];
    if (!a) return;
    location.href = a.yol + (a.yol.indexOf('?') === -1 ? '?' : '&') + 'tur=' + n;
  }

  function turGoster(n) {
    var a = adimlar[n];
    if (!a) return;
    var perde = document.createElement('div');
    perde.className = 'tur-perde';
    var isik = document.createElement('div');
    isik.className = 'tur-isik';
    var k = document.createElement('div');
    k.className = 'tur-kutu';
    k.setAttribute('role', 'dialog');
    k.setAttribute('aria-labelledby', 'tur-baslik');
    k.setAttribute('aria-describedby', 'tur-metin');
    var sayac = document.createElement('p');
    sayac.className = 'tur-sayac';
    sayac.textContent = (n + 1) + ' / ' + adimlar.length;
    var bolum = document.createElement('p');
    bolum.className = 'tur-bolum';
    bolum.textContent = a.bolum || '';
    var b = document.createElement('h2');
    b.id = 'tur-baslik';
    b.textContent = a.baslik;
    var m = document.createElement('p');
    m.id = 'tur-metin';
    m.textContent = a.metin;
    var dugmeler = document.createElement('div');
    dugmeler.className = 'tur-dugmeler';
    function dugmeYap(metin, sinif, is) {
      var d = document.createElement('button');
      d.type = 'button';
      d.className = 'dugme ' + sinif;
      d.textContent = metin;
      d.addEventListener('click', is);
      dugmeler.appendChild(d);
      return d;
    }
    function kapat() {
      gorulduYap();
      [perde, isik, k].forEach(function (e) { e.remove(); });
      window.removeEventListener('resize', yerlestir);
      window.removeEventListener('scroll', yerlestir, true);
      document.removeEventListener('keydown', tus);
      var u = new URL(location.href);
      u.searchParams.delete('tur');
      history.replaceState(null, '', u.pathname + u.search);
      var davetKutu = document.querySelector('[data-tur-davet]');
      if (davetKutu) davetKutu.hidden = true;
    }
    dugmeYap('Kapat', 'dugme-sessiz-koyu', kapat);
    if (n > 0) dugmeYap('Geri', 'dugme-ikincil', function () { adimaGit(n - 1); });
    var ileri = n < adimlar.length - 1
      ? dugmeYap('İleri', 'dugme-birincil', function () { adimaGit(n + 1); })
      : dugmeYap('Bitir', 'dugme-birincil', function () { gorulduYap(); location.href = '/yonetim/'; });
    [sayac, bolum, b, m, dugmeler].forEach(function (e) { k.appendChild(e); });
    [perde, isik, k].forEach(function (e) { document.body.appendChild(e); });

    // Eski tarayıcı seçiciyi tanımazsa kutu ekranın ortasında açılır, tur yarıda kalmaz.
    var hedef = null;
    try { hedef = document.querySelector(a.hedef); } catch (h) { hedef = null; }
    function yerlestir() {
      var pay = 12;
      var gen = Math.min(window.innerWidth - pay * 2, 360);
      k.style.width = gen + 'px';
      var ky = k.offsetHeight;
      if (!hedef) {
        isik.hidden = true;
        k.style.left = (window.innerWidth - gen) / 2 + 'px';
        k.style.top = Math.max(pay, (window.innerHeight - ky) / 2) + 'px';
        return;
      }
      var r = hedef.getBoundingClientRect();
      var enAlt = window.innerHeight - pay;
      isik.style.left = r.left - 6 + 'px';
      isik.style.top = r.top - 6 + 'px';
      isik.style.width = r.width + 12 + 'px';
      isik.style.height = r.height + 12 + 'px';
      var ust;
      if (r.bottom + pay + ky + 6 <= enAlt) ust = r.bottom + pay + 6;
      else if (r.top - pay - ky - 6 >= pay) ust = r.top - pay - ky - 6;
      else ust = enAlt - ky;
      k.style.top = Math.max(pay, ust) + 'px';
      k.style.left = Math.min(Math.max(pay, r.left), window.innerWidth - gen - pay) + 'px';
    }
    function tus(o) { if (o.key === 'Escape') kapat(); }
    document.addEventListener('keydown', tus);
    window.addEventListener('resize', yerlestir);
    window.addEventListener('scroll', yerlestir, true);
    if (hedef) hedef.scrollIntoView({ block: 'center' });
    yerlestir();
    ileri.focus({ preventScroll: true });
  }

  document.querySelectorAll('[data-tur-baslat]').forEach(function (d) {
    d.addEventListener('click', function () { adimaGit(0); });
  });
  var davet = document.querySelector('[data-tur-davet]');
  if (davet && !goruldu()) davet.hidden = false;
  var gec = document.querySelector('[data-tur-gec]');
  if (gec) gec.addEventListener('click', function () { gorulduYap(); davet.hidden = true; });
  var turNo = new URLSearchParams(location.search).get('tur');
  if (turNo !== null && adimlar[Number(turNo)]) turGoster(Number(turNo));

  // Kaydedilmemiş değişiklik varken sayfadan ayrılınca uyar
  var kirli = false;
  document.querySelectorAll('form.form').forEach(function (f) {
    f.addEventListener('input', function () { kirli = true; });
    f.addEventListener('submit', function () { kirli = false; });
  });
  function fiyatKirli() {
    return Array.prototype.some.call(document.querySelectorAll('.fiyat-form input[name=fiyat]'), function (k) {
      return k.value !== k.defaultValue;
    });
  }
  window.addEventListener('beforeunload', function (o) {
    if (!kirli && !fiyatKirli()) return;
    o.preventDefault();
    o.returnValue = '';
  });
})();
