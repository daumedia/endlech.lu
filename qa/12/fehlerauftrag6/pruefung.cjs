// Bau 12, sechster Fehlerauftrag: node pruefung.cjs <playwright-core> <vorher|nachher> <port> <datenbank> <db-container>
const { chromium } = require(process.argv[2]); const [stand, port, db, box] = process.argv.slice(3);
const { execFileSync } = require('child_process'); const B = `http://127.0.0.1:${port}`, PW = 'Sicher-Passwort-2026!';
const sql = (q) => execFileSync('docker', ['exec', box, 'mysql', '-uroot', '-proot', '-N', db, '-e', q], { stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
const pause = (ms) => new Promise((r) => setTimeout(r, ms)); const zeig = (t, w) => console.log(t.padEnd(62), typeof w === 'string' ? w : JSON.stringify(w));
const INHABER = `inga.inhaber.${stand}@example.org`;
(async () => {
  const br = await chromium.launch(); const fehler = []; const z = [];
  const neu = async (vp = { width: 1280, height: 900 }) => {
    const c = await br.newContext({ viewport: vp, locale: 'de-DE' }); await c.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
    await c.route('**/__zaehl', async (r) => { z.push(JSON.parse(r.request().postData())); await r.fulfill({ status: 204 }); });
    const p = await c.newPage(); p.on('pageerror', (e) => fehler.push(e.message)); p.on('dialog', (d) => d.accept()); return p;
  };
  const anmelden = async (p, m, pw) => { await p.goto(`${B}/de/login`); await p.fill('[name=_username]', m); await p.fill('[name=_password]', pw); await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]); };
  const eintragen = async (p, mail) => {
    await p.goto(`${B}/de/app`); await p.locator('[name="app_waitlist[platform]"][value=ios]').check({ force: true }); await p.fill('[name="app_waitlist[email]"]', mail);
    await p.locator('[name="app_waitlist[consent]"]').check({ force: true }); await p.locator('[name="app_waitlist[marketingConsent]"]').check({ force: true });
    await p.locator('form[name=app_waitlist] button[type=submit]').click(); await p.waitForSelector('#app-waitlist-form[role=status]'); await pause(900);
  };
  const lage = () => zeig('  Vormerkung | Brevo-Kontakt der Adresse', `${sql(`select concat(platform,' ',status) from app_waitlist_entry where email='${INHABER}'`) || 'WEG'} | ${sql(`select sync_state from marketing_contact where email='${INHABER}'`) || 'keiner'}`);
  const ereignisse = () => z.splice(0).filter((e) => e[0] === 'warteliste_eingetragen').length;

  // Der Inhaber trägt sich ein, bestätigt und wird übertragen.
  let p = await neu(); await eintragen(p, INHABER); zeig('BF-247 eingetragen, Ereignisse', ereignisse());
  zeig('  Fokus auf der Erfolgsmeldung', await p.evaluate(() => document.activeElement?.id || document.activeElement?.tagName));
  for (let i = 1; i <= 2; i++) {
    await p.locator('a[href="/de/restaurants"]:visible').first().click(); await p.waitForURL('**/de/restaurants'); await pause(900); await p.goBack(); await p.waitForURL('**/de/app'); await pause(1200);
    zeig(`BF-247 Rückkehr ${i}, Ereignisse / Meldung noch da`, [ereignisse(), await p.locator('#app-waitlist-form[role=status]').isVisible()]);
  }
  await p.locator('#app-waitlist-form').evaluate((e) => e.scrollIntoView({ block: 'center' })); await p.screenshot({ path: `${__dirname}/${stand}-rueckkehr-warteliste.png` });
  await p.goto(`${B}/de/app/confirmation/${sql(`select confirmation_token from app_waitlist_entry where email='${INHABER}'`)}`);
  sql(`update marketing_contact set sync_state='synced', synced_at=now() where email='${INHABER}'`); lage();

  // Ein Fremder legt ein Konto mit dieser Adresse an, bestätigt nie, lädt die Daten und löscht das Konto.
  p = await neu(); await p.goto(`${B}/de/register`); await p.fill('[name$="[name]"]', 'Fritz Fremd'); await p.fill('[name$="[email]"]', INHABER);
  for (const f of await p.locator('input[type=password]').all()) await f.fill(PW); for (const f of await p.locator('form input[type=checkbox][required]').all()) await f.check({ force: true });
  await p.locator('form button[type=submit]').last().click(); await pause(1500); await anmelden(p, INHABER, PW);
  zeig('Konto des Fremden bestätigt?', sql(`select is_verified from user where email='${INHABER}'`));
  const r = await p.request.get(`${B}/de/profile/daten`); zeig(`OF-09 Export ${r.status()}, appWaitlist`, (await r.json()).appWaitlist);
  await p.goto(`${B}/de/profile`); const f = p.locator('form[action$="/profile/loeschen"]'); await f.locator('[name=password]').fill(PW); await f.locator('button[type=submit]').click(); await pause(1800);
  zeig('OF-08 Konto des Fremden gelöscht, verbliebene Konten', sql(`select count(*) from user where email='${INHABER}'`)); lage();
  p = await neu(); await anmelden(p, 'admin@endlech.lu', 'admin123'); await p.goto(`${B}/de/admin/warteliste?source=app`); await p.screenshot({ path: `${__dirname}/${stand}-verwaltung-app-warteliste.png` });

  // Gegenprobe: bestätigtes Konto.
  if (stand === 'nachher') {
    const M = 'bea.bestaetigt@example.org'; p = await neu(); await eintragen(p, M); await p.goto(`${B}/de/app/confirmation/${sql(`select confirmation_token from app_waitlist_entry where email='${M}'`)}`);
    await p.goto(`${B}/de/register`); await p.fill('[name$="[name]"]', 'Bea Bestätigt'); await p.fill('[name$="[email]"]', M); for (const x of await p.locator('input[type=password]').all()) await x.fill(PW); for (const x of await p.locator('form input[type=checkbox][required]').all()) await x.check({ force: true });
    await p.locator('form button[type=submit]').last().click(); await pause(1500); await p.goto(`${B}/de/verify/${sql(`select verification_token from user where email='${M}'`)}`); await anmelden(p, M, PW);
    zeig('Gegenprobe Export, Plattform', (await (await p.request.get(`${B}/de/profile/daten`)).json()).appWaitlist?.platform ?? 'fehlt');
    await p.goto(`${B}/de/profile`); const g = p.locator('form[action$="/profile/loeschen"]'); await g.locator('[name=password]').fill(PW); await g.locator('button[type=submit]').click(); await pause(1800);
    zeig('Gegenprobe nach Löschen: Vormerkungen | Kontakt', `${sql(`select count(*) from app_waitlist_entry where email='${M}'`)} | ${sql(`select sync_state from marketing_contact where email='${M}'`)}`);
  }
  zeig('JavaScript-Fehler', fehler); await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
