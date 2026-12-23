// Browserprüfung Feature 12, sechster Durchlauf: node b01-browser.cjs <playwright-core> <bilder> <zaehlerordner> <konten.json> <testbild>
const { chromium } = require(process.argv[2]); const fs = require('fs');
const [bilder, Z, K, testbild] = [process.argv[3], process.argv[4], JSON.parse(process.argv[5]), process.argv[6]];
const B = 'http://127.0.0.1:8094', PW = 'Sicher-Passwort-2026!';
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
const log = () => { try { return fs.readFileSync(Z + '/log', 'utf8').trim().split('\n').filter(Boolean).map((z) => JSON.parse(z)); } catch { return []; } };
const leer = () => { try { fs.unlinkSync(Z + '/log'); } catch {} };
const zeig = (t) => console.log(t.padEnd(78), JSON.stringify(log()));
(async () => {
  const br = await chromium.launch();
  const neu = async (vp = { width: 1280, height: 800 }, cookie = true, extra = {}) => {
    const ctx = await br.newContext({ viewport: vp, locale: 'de-DE', ...extra });
    if (cookie) await ctx.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
    const p = await ctx.newPage(); p.fehler = []; p.fremd = [];
    p.on('pageerror', (e) => p.fehler.push(e.message)); p.on('dialog', (d) => d.accept());
    p.on('request', (r) => { if (!r.url().startsWith(B) && !r.url().startsWith('data:')) p.fremd.push(r.url()); });
    return p;
  };
  const anmelden = async (p, e, pw = PW) => { await p.goto(B + '/de/login'); await p.fill('[name=_username]', e); await p.fill('[name=_password]', pw); await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]); };
  const pfad = (p) => new URL(p.url()).pathname;
  const weiter = async (p) => { await p.locator('nav a[href*="/einfuehrung"]').last().click(); await pause(700); };
  const profilLink = async (p) => { await p.goto(B + '/de/profile', { waitUntil: 'load' }); await p.evaluate(() => { window.__gleich = 1; }); await p.click('main a[href="/de/einfuehrung"]'); await p.waitForSelector('#einfuehrung-titel'); };

  // ---- AK-01/50/51: vollständiger Durchlauf mit Bild und Newsletter
  fs.rmSync(Z + '/verzug', { force: true }); fs.rmSync(Z + '/blockiert', { force: true }); leer();
  let p = await neu(); await anmelden(p, K.voll); console.log('AK-01 im Browser nach der Anmeldung:', pfad(p)); await pause(1200);
  await weiter(p); await weiter(p); console.log('Bildschirm:', pfad(p));
  await p.setInputFiles('input[type=file]', testbild); await p.click('main form button[type=submit]'); await pause(1500);
  console.log('Bild im Kopf:', await p.locator('header img[src*="avatars"]').count());
  await weiter(p); await p.check('input[type=checkbox][name*=consent]'); await p.click('button[form=einfuehrung-newsletter]'); await p.waitForURL('**/restaurants'); await pause(1500);
  zeig('AK-50/51 Durchlauf mit Bild + Newsletter');
  leer(); for (let i = 0; i < 2; i++) { await p.click('a[href^="/de/restaurants/"] >> nth=0'); await pause(900); await p.goBack(); await pause(1200); }
  zeig('BF-177 zweimal weg und zurück zur Restaurantliste');
  // ---- AK-52
  leer(); await p.goto(B + '/de/profile'); await pause(500); const vorher = await p.locator('script[src*="zaehler"]').count();
  for (let i = 0; i < 2; i++) { await p.click('form[action$="/profile/newsletter"] button'); await pause(1200); }
  await pause(5500); zeig('AK-52 Profilschalter zweimal (Zählskript im Profil: ' + vorher + ')');
  // ---- EC-09 / BF-183
  for (const [n, v] of [['normal', 150], ['2 s verspätet', 2000]]) {
    fs.writeFileSync(Z + '/verzug', String(v)); leer(); const q = await neu(); await anmelden(q, K.voll); await profilLink(q); await pause(v + 2500);
    console.log('Turbo-Besuch:', await q.evaluate(() => window.__gleich === 1)); zeig('EC-09 Neustart aus dem Profil, Skript ' + n);
    leer(); await weiter(q); await q.goBack(); await pause(1500); zeig('EC-09 danach Weiter und Zurück (Zurück = neue Anzeige?)'); await q.context().close();
  }
  fs.writeFileSync(Z + '/verzug', '2500'); leer(); { const q = await neu(); await anmelden(q, K.voll); await profilLink(q); await pause(300); await weiter(q); await pause(5000); zeig('EC-09 Seite vor dem Skript verlassen → ' + pfad(q)); console.log('JS-Fehler', q.fehler); await q.context().close(); }
  fs.writeFileSync(Z + '/verzug', '150'); fs.writeFileSync(Z + '/blockiert', ''); leer(); { const q = await neu(); await anmelden(q, K.voll); await profilLink(q); await pause(6500); zeig('EC-09 Zählskript blockiert'); console.log('JS-Fehler', q.fehler); await q.context().close(); } fs.rmSync(Z + '/blockiert');
  // ---- beenden + Ausstieg über Kopfzeile
  leer(); { const q = await neu(); await anmelden(q, K.beenden); await pause(800); await weiter(q); await q.locator('nav a[href="/de/restaurants"]', { hasText: 'Einführung beenden' }).click(); await q.waitForURL('**/restaurants'); await pause(900); zeig('AK-50 „Einführung beenden“ auf Bildschirm 2'); await q.context().close(); }
  // ---- Regression der übrigen Auslöser
  leer(); { const q = await neu(); await q.goto(B + '/de/restaurants/1'); await pause(900); const l = q.locator('a[data-usage-event-name-value]').first(); console.log('Klick-Auslöser:', await l.getAttribute('data-usage-event-name-value')); await l.evaluate((a) => a.addEventListener('click', (e) => e.preventDefault())); await l.click(); await pause(600); zeig('Klick-Auslöser Detailseite, ein Klick');
    leer(); fs.writeFileSync(Z + '/verzug', '2500'); const q2 = await neu(); await q2.goto(B + '/de/restaurants/1', { waitUntil: 'commit' }); await q2.waitForSelector('a[data-usage-event-name-value]'); await q2.evaluate(() => {}); const l2 = q2.locator('a[data-usage-event-name-value]').first(); await l2.evaluate((a) => a.addEventListener('click', (e) => e.preventDefault())); await pause(700); await l2.click(); await pause(200); await l2.click(); await pause(4500); zeig('zwei Klicks, bevor das Skript da ist'); fs.writeFileSync(Z + '/verzug', '150');
    leer(); await q.goto(B + '/de/app'); await q.fill('[name="app_waitlist[email]"]', `br-wl-${Date.now()}@example.org`); await q.locator('[name="app_waitlist[platform]"][value=ios]').check({ force: true }); await q.locator('[name="app_waitlist[consent]"]').check({ force: true }); await q.locator('form[name=app_waitlist] button[type=submit]').click(); await pause(2000); zeig('Warteliste eingetragen');
    leer(); await q.click('a[href="/de/restaurants"] >> nth=0'); await pause(1200); await q.goBack(); await pause(2000); zeig('Warteliste: weg und zurück (Turbos Speicher)'); console.log('JS-Fehler', q.fehler, 'fremde Anfragen', q.fremd); }
  // ---- AK-65 Sprache
  { const q = await neu(); await anmelden(q, K.sprache); await weiter(q); const l = q.locator('a[href="/fr/einfuehrung/eintraege"], a[href*="/fr/einfuehrung/eintraege"]').first(); console.log('AK-65 Umschalter vorhanden:', await l.count()); await l.evaluate((a) => a.click()); await pause(1200); console.log('AK-65 nach Umschalten:', pfad(q), '·', (await q.textContent('h1')).replace(/\s+/g, ' ').trim()); await q.context().close(); }
  // ---- AK-66/67 Tastatur
  { const q = await neu(); await anmelden(q, K.tastatur); await pause(600);
    const fokus = () => q.evaluate(() => { const e = document.activeElement; const c = getComputedStyle(e); const r = e.getBoundingClientRect(); return `${e.tagName}${e.id ? '#' + e.id : ''} „${(e.innerText || e.name || '').replace(/\s+/g, ' ').trim().slice(0, 40)}“ outline ${c.outlineStyle} ${c.outlineWidth} ${c.outlineColor}`; });
    for (const s of [1, 2, 3, 4]) {
      console.log(`AK-67 Bildschirm ${s} (${pfad(q)}) Fokus beim Erscheinen:`, await fokus(), '· title', await q.title());
      if (s === 4) break;
      let ziel = false; const weg = []; for (let i = 0; i < 12 && !ziel; i++) { await q.keyboard.press('Tab'); const f = await fokus(); weg.push(f); ziel = /„Weiter“/.test(f); }
      console.log('AK-66 Tab-Weg:', weg.map((w) => w.match(/„.*?“/)[0]).join(' → '), '· alle mit Rahmen:', weg.every((w) => /outline (solid|auto) [1-9]/.test(w))); await q.keyboard.press('Enter'); await pause(900); }
    const weg4 = []; for (let i = 0; i < 6; i++) { await q.keyboard.press('Tab'); const f = await fokus(); weg4.push(f); if (/consent/.test(f)) await q.keyboard.press('Space'); if (/Restaurants suchen/.test(f)) break; }
    console.log('AK-66 Bildschirm 4:', weg4.join(' | ')); await q.keyboard.press('Enter'); await pause(1500); console.log('AK-66 Ende:', pfad(q), '· Meldung', (await q.locator('[role=alert],[role=status]').allInnerTexts()).join('|').slice(0, 120)); await q.context().close(); }
  // ---- AK-18/68 Telefon
  for (const w of [375, 320]) { const q = await neu({ width: w, height: w === 375 ? 667 : 568 }, true, { isMobile: true, hasTouch: true }); if (w === 375) await anmelden(q, K.telefon); else { await anmelden(q, K.telefon); }
    for (const s of ['', '/eintraege', '/profilbild', '/newsletter']) { for (const l of ['de', 'fr', 'pt', 'lb', 'en']) { await q.goto(`${B}/${l}/einfuehrung${s}`); const r = await q.evaluate(() => { const nav = document.querySelector('main nav') || document.querySelector('#einfuehrung-titel').closest('div').querySelector('nav'); const kn = [...nav.querySelectorAll('a,button')].map((k) => { const b = k.getBoundingClientRect(); return [k.innerText.trim(), Math.round(b.width), Math.round(b.height)]; }); window.scrollTo(0, 1e6); const letzte = [...nav.querySelectorAll('a,button')].at(-1).getBoundingClientRect(); const leiste = [...document.querySelectorAll('nav')].find((n) => getComputedStyle(n).position === 'fixed'); const lb = leiste?.getBoundingClientRect(); return { sw: document.documentElement.scrollWidth, kopf: !!document.querySelector('header')?.offsetHeight, leiste: lb ? Math.round(lb.height) : 0, klein: kn.filter((k) => k[1] < 44 || k[2] < 44), verdeckt: lb ? letzte.bottom > lb.top && letzte.top < lb.bottom : false }; });
      const ok = r.sw <= w && r.kopf && r.leiste > 0 && !r.klein.length && !r.verdeckt; if (!ok || l === 'de') console.log(`AK-18/68 ${w}px ${l}${s || '/willkommen'}:`, ok ? 'ok' : 'ABWEICHUNG', JSON.stringify(r)); }
      await q.goto(`${B}/de/einfuehrung${s}`); await q.screenshot({ path: `${bilder}/telefon-${w}${s.replace('/', '-') || '-willkommen'}.png` }); }
    await q.context().close(); }
  // ---- BF-156/164: mit Bild Profil speichern, abmelden, wieder anmelden
  { const q = await neu(); await anmelden(q, K.voll); await q.goto(B + '/de/profile'); await q.fill('[name="profile[name]"]', 'Bea Umbenannt'); await q.locator('form[action$="/profile/edit"] button[type=submit]:not([form])').click(); await pause(1500); console.log('BF-164 Name nach Speichern mit Bild:', await q.inputValue('[name="profile[name]"]'));
    await q.goto(B + '/de/'); await q.evaluate(() => { const f = document.querySelector('form[action$="/logout"]'); f.requestSubmit(); }); await pause(1500); await q.goto(B + '/de/profile'); console.log('BF-156 nach Abmelden /profile →', pfad(q)); await anmelden(q, K.voll); console.log('BF-156 wieder angemeldet →', pfad(q)); }
  await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
