// Erfolgsmeldung schmal in fünf Sprachen, dazu Partner- und Organisationsliste mit Rückkehr: node schmal.cjs <playwright-core> <port>
const { chromium } = require(process.argv[2]); const B = `http://127.0.0.1:${process.argv[3]}`; const pause = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const br = await chromium.launch(); const fehler = [];
  const neu = async (w) => { const c = await br.newContext({ viewport: { width: w, height: 800 }, locale: 'de-DE' }); await c.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]); const p = await c.newPage(); p.z = 0; p.on('pageerror', (e) => fehler.push(e.message));
    await c.route('**/__zaehl', async (r) => { if (JSON.parse(r.request().postData())[0] === 'warteliste_eingetragen') p.z++; await r.fulfill({ status: 204 }); }); return p; };
  const haken = async (p, n) => { await p.focus(`[name="${n}"]`); await p.keyboard.press('Space'); };
  const app = async ([l, w]) => { const p = await neu(w); await p.goto(`${B}/${l}/app`); await haken(p, 'app_waitlist[platform]'); await p.fill('[name="app_waitlist[email]"]', `${l}.schmal@example.org`); await haken(p, 'app_waitlist[consent]');
    await p.press('[name="app_waitlist[email]"]', 'Enter'); await p.waitForSelector('#app-waitlist-form[role=status]'); await pause(800); const k = p.locator('#app-waitlist-form'); await k.evaluate((e) => e.scrollIntoView({ block: 'center' }));
    if (w === 375 && l === 'de') await p.screenshot({ path: `${__dirname}/nachher-meldung-375.png` });
    console.log(`${l} ${w}px Seitenbreite ${await p.evaluate(() => document.documentElement.scrollWidth)}, Ereignisse ${p.z}, Überschrift „${(await k.locator('h3').innerText()).trim()}“`); };
  const liste = async (pfad, name, felder, wahl) => { const p = await neu(1280); await p.goto(`${B}/de/${pfad}`); if (wahl) await p.check(wahl, { force: true }); for (const [n, w] of felder) await p.fill(`[name="${name}[${n}]"]`, w); await haken(p, `${name}[consent]`);
    await p.locator(`form[name=${name}] button[type=submit]`).click(); await pause(1500); const erst = p.z; await p.locator('a[href="/de/restaurants"]:visible').first().click(); await p.waitForURL('**/de/restaurants'); await pause(900); await p.goBack(); await pause(1200);
    console.log(`${pfad}: eingetragen ${erst}, nach Rückkehr insgesamt ${p.z}, Meldung noch da ${await p.locator('[role=status].border-green-700').isVisible()}`); };
  await Promise.all([...[['de', 375], ['fr', 375], ['pt', 320], ['lb', 320], ['en', 320]].map(app),
    liste('partner', 'partner_waitlist', [['restaurantName', 'Haus Zahl'], ['contactName', 'Zoe Zahl'], ['email', 'zoe@example.org'], ['locality', 'Esch']]),
    liste('organisationen/gemeinden', 'organisation_waitlist', [['organisationName', 'Gemeinde Zahl'], ['contactName', 'Alex Zahl'], ['email', 'alex@example.org']])]);
  console.log('JavaScript-Fehler', JSON.stringify(fehler)); await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
