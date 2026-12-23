// node bilder.cjs <playwright-core> <vorher|nachher> <eintrag> <konto>
const { chromium } = require(process.argv[2]); const [stand, eintrag, konto] = process.argv.slice(3);
const B = 'http://127.0.0.1:8099';
(async () => {
  const br = await chromium.launch(); const fehler = [];
  const seite = async (m, pw) => {
    const c = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'de-DE' });
    await c.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
    const p = await c.newPage(); p.on('pageerror', (e) => fehler.push(e.message));
    await p.goto(`${B}/de/login`); await p.fill('[name=_username]', m); await p.fill('[name=_password]', pw);
    await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]);
    return p;
  };
  const a = await seite('admin@endlech.lu', 'admin123');
  const r = await a.goto(`${B}/de/admin/warteliste/partner/${eintrag}`); console.log('Verwaltung', r.status());
  await a.screenshot({ path: `${__dirname}/${stand}-kontakt-des-inhabers.png`, fullPage: true });
  if (stand === 'nachher') {
    const p = await seite(konto, 'Sicher-Passwort-2026!'); await p.goto(`${B}/de/profile`);
    const k = p.locator('section[aria-labelledby="newsletter-titel"]'); console.log('Profil des Fremden:', await k.locator('p.font-semibold').innerText());
    await k.evaluate((e) => e.scrollIntoView({ block: 'center' })); await p.screenshot({ path: `${__dirname}/aktion-eigenes-abo.png` });
  }
  console.log('JavaScript-Fehler:', JSON.stringify(fehler)); await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
