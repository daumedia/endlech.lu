// BF-247 auf allen fünf Formularen der drei Wartelisten: zählt genau einmal, Meldung bleibt nach der Rückkehr sichtbar.
// Dazu AK-20 (beide Verweise führen ans Ziel) und die Lage bei verspätetem Zählskript. node b03… <playwright-core> <konto> <bilder>
const { chromium } = require(process.argv[2]); const [E, bilder] = [process.argv[3], process.argv[4]], B = 'http://127.0.0.1:8094'; const pause = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const br = await chromium.launch(); const ctx = await br.newContext({ viewport: { width: 1280, height: 900 }, locale: 'de-DE' }); await ctx.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
  let verzug = 0; const z = []; await ctx.route('**/zaehler.js*', async (r) => { await pause(verzug); await r.continue().catch(() => {}); }); await ctx.route('**/__zaehl', async (r) => { z.push(JSON.parse(r.request().postData())); await r.fulfill({ status: 204 }); });
  const p = await ctx.newPage(); const fehler = []; p.on('pageerror', (e) => fehler.push(e.message));
  const listen = [['/de/app', 'app_waitlist', { email: 1 }, async () => p.locator('[name="app_waitlist[platform]"][value=android]').check({ force: true })],
    ['/de/partner', 'partner_waitlist', { restaurantName: 'Haus Zahl', contactName: 'Zoe Zahl', email: 1, locality: 'Esch' }],
    ['/de/organisationen/gemeinden', 'organisation_waitlist', { organisationName: 'Gemeinde Zahl', contactName: 'Zoe Zahl', email: 1, communeName: 'Esch' }],
    ['/de/organisationen/unternehmen', 'organisation_waitlist', { organisationName: 'Firma Zahl', contactName: 'Zoe Zahl', email: 1 }],
    ['/de/organisationen', 'organisation_waitlist', { organisationName: 'Firma Zahl', contactName: 'Zoe Zahl', email: 1 }, async () => p.locator('[name="organisation_waitlist[type]"][value=company]').check({ force: true })]];
  let n = 0;
  for (const v of [0, 2500]) for (const [url, f, felder, vor] of (v ? listen.slice(0, 1) : listen)) {
    verzug = 0; await p.goto(B + url); verzug = v; if (vor) await vor(); await pause(200);
    for (const [k, w] of Object.entries(felder)) await p.fill(`[name="${f}[${k}]"]`, w === 1 ? `br-z${++n}-${Date.now()}@example.org` : w);
    await p.locator(`[name="${f}[consent]"]`).check({ force: true }); z.length = 0;
    await p.locator(`form[name=${f}] button[type=submit]`).click(); await pause(1500 + v);
    const meldung = async () => { const l = p.locator('main [role=status], main [role=alert]').filter({ hasText: /\S/ }).first(); return (await l.count()) ? `${await l.isVisible() ? 'sichtbar' : 'UNSICHTBAR'} „${(await l.innerText()).replace(/\s+/g, ' ').slice(0, 60)}“` : 'KEINE'; };
    const box = async () => p.evaluate(() => { const t = document.querySelector('[data-usage-event-name-value="warteliste_eingetragen"]'); return t ? `Auslöser da, hidden=${t.hidden}, Höhe ${t.offsetHeight}` : 'Auslöser weg'; });
    console.log(`${url}${v ? ' (Skript verspätet)' : ''} eingetragen:`, JSON.stringify(z.splice(0)), '· Meldung', await meldung(), '·', await box());
    if (url === '/de/organisationen/gemeinden') await p.screenshot({ path: bilder + '/warteliste-vor.png' });
    for (let i = 1; i < 4; i++) { await p.evaluate(() => { window.__g = 1; }); await p.locator('a[href="/de/restaurants"]').first().click(); await p.waitForURL('**/restaurants'); await pause(700); await p.goBack(); await pause(1300); console.log(`   ${i}. Rückkehr (Turbo-Speicher: ${await p.evaluate(() => window.__g === 1)}):`, JSON.stringify(z.splice(0).filter((e) => e[0] === 'warteliste_eingetragen')), '· Meldung', await meldung(), '·', await box()); }
    if (url === '/de/organisationen/gemeinden') await p.screenshot({ path: bilder + '/warteliste-nach-rueckkehr.png' });
  }
  console.log('JS-Fehler', JSON.stringify(fehler));
  await p.goto(B + '/de/login'); await p.fill('[name=_username]', E); await p.fill('[name=_password]', 'Sicher-Passwort-2026!'); await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]);
  for (const t of ['Restaurant vorschlagen', 'Zur App-Warteliste']) { await p.goto(B + '/de/einfuehrung'); await p.locator('main a', { hasText: t }).click(); await pause(1200); console.log(`AK-20 „${t}“ →`, new URL(p.url()).pathname, '·', (await p.locator('h1').first().innerText()).replace(/\s+/g, ' ')); }
  await br.close(); })().catch((e) => { console.error(e); process.exit(1); });
