// EC-09 mit Verzögerung im Browser (Server frei), Warteliste ×3 Listen, BF-164/BF-156: node b02-browser.cjs <playwright-core> <konto>
const { chromium } = require(process.argv[2]); const E = process.argv[3], B = 'http://127.0.0.1:8094'; const pause = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const br = await chromium.launch(); const ctx = await br.newContext({ viewport: { width: 1280, height: 800 } }); await ctx.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
  let verzug = 0; const z = []; await ctx.route('**/zaehler.js*', async (r) => { await pause(verzug); await r.continue().catch(() => {}); }); await ctx.route('**/__zaehl', async (r) => { z.push(JSON.parse(r.request().postData())); await r.fulfill({ status: 204 }); });
  const p = await ctx.newPage(); const pfad = () => new URL(p.url()).pathname; const zeig = (t) => { console.log(t.padEnd(72), JSON.stringify(z)); z.length = 0; }; p.on('dialog', (d) => d.accept());
  const anm = async () => { await p.goto(B + '/de/login'); await p.fill('[name=_username]', E); await p.fill('[name=_password]', 'Sicher-Passwort-2026!'); await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]); };
  await anm(); await pause(600); z.length = 0;
  for (const [t, v, warte] of [['Skript 3 s verspätet, Seite bleibt offen', 3000, 4500], ['Skript 3 s verspätet, Seite nach 0,5 s verlassen', 3000, 0], ['Skript 7 s verspätet (über der Obergrenze)', 7000, 9000]]) {
    verzug = v; await p.goto(B + '/de/profile'); await p.click('main a[href="/de/einfuehrung"]'); await p.waitForSelector('#einfuehrung-titel');
    if (warte) await pause(warte); else { await pause(500); await p.locator('nav a[href*="/einfuehrung/eintraege"]').click(); await p.waitForURL('**/eintraege'); await pause(5000); } zeig(`EC-09 ${t} (${pfad()})`); }
  verzug = 0;
  await p.goto(B + '/de/partner'); for (const [n, w] of [['restaurantName', 'Haus Zahl'], ['contactName', 'Zoe Zahl'], ['email', `br-p-${Date.now()}@example.org`], ['locality', 'Esch']]) await p.fill(`[name="partner_waitlist[${n}]"]`, w);
  await p.locator('[name="partner_waitlist[consent]"]').check({ force: true }); await p.locator('form[name=partner_waitlist] button[type=submit]').click(); await pause(1500); zeig('Partner-Warteliste eingetragen');
  for (let i = 1; i < 3; i++) { await p.locator('header a[href="/de/restaurants"], a[href="/de/restaurants"]').first().click(); await pause(1000); await p.goBack(); await pause(1500); zeig(`  Partner-Warteliste ${i}. Rückkehr aus Turbos Speicher`); }
  await p.goto(B + '/de/profile'); await p.fill('[name="profile[name]"]', 'Bea Umbenannt'); await p.locator('button[type=submit]', { hasText: 'Änderungen speichern' }).click(); await pause(1500); await p.goto(B + '/de/profile'); console.log('BF-164 Name nach Speichern mit Bild:', await p.inputValue('[name="profile[name]"]'), '· Bild noch da:', await p.locator('header img[src*=avatars]').count());
  await p.goto(B + '/de/'); await p.evaluate(() => document.querySelector('form[action$="/logout"]').requestSubmit()); await pause(1500); await p.goto(B + '/de/profile'); console.log('BF-156 nach Abmelden: /profile →', pfad()); await anm(); console.log('BF-156 wieder angemeldet →', pfad());
  // BF-156 Registrierung → Link → Anmeldung in derselben Sitzung
  await p.evaluate(() => document.querySelector('form[action$="/logout"]').requestSubmit()); await pause(1200); await p.goto(B + '/de/register'); const n = `br-reg-${Date.now()}@example.org`;
  await p.fill('[name$="[name]"]', 'Rita Browser'); await p.fill('[name$="[email]"]', n); for (const f of await p.locator('input[type=password]').all()) await f.fill('Sicher-Passwort-2026!'); for (const f of await p.locator('form input[type=checkbox][required]').all()) await f.check({ force: true });
  await p.locator('form button[type=submit]').last().click(); await pause(1800); console.log('Registrierung im Browser →', pfad());
  const t = require('child_process').execSync(`docker exec endlech-qa12-lauf6 mysql -uroot -proot -N -e "select verification_token from endlech.user where email='${n}'" 2>/dev/null`).toString().trim();
  await p.goto(`${B}/de/verify/${t}`); console.log('Bestätigungslink →', pfad()); if (pfad().endsWith('/login')) { await p.fill('[name=_username]', n); await p.fill('[name=_password]', 'Sicher-Passwort-2026!'); await p.press('[name=_password]', 'Enter'); await pause(1800); console.log('Anmeldung in derselben Sitzung →', pfad()); }
  await br.close(); })().catch((e) => { console.error(e); process.exit(1); });
