// BF-183 / EC-09 im Browser: node bf183-messung.cjs <playwright-core> <port> <bilderordner>
const { chromium } = require(process.argv[2]);
const [port, ordner] = [process.argv[3], process.argv[4]];
const B = `http://127.0.0.1:${port}`;
const pause = (ms) => new Promise((r) => setTimeout(r, ms));
(async () => {
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 800 }, locale: 'de-DE' });
  await ctx.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
  const fremd = [], fehler = [];
  let skript = 'normal';
  await ctx.route('**/*', async (r) => {
    const u = r.request().url();
    if (!u.startsWith(B)) { fremd.push(u); return r.abort(); }
    if (u.includes('/zaehler.js')) {
      if (skript === 'blockiert') return r.abort();
      if (skript === 'langsam') await pause(2000);
    }
    return r.continue();
  });
  const p = await ctx.newPage();
  p.on('pageerror', (e) => fehler.push(e.message));
  const calls = () => p.evaluate(() => window.__z ?? []);
  const zeig = async (n) => console.log(n.padEnd(70), JSON.stringify(await calls()));
  await p.goto(`${B}/de/login`); await p.fill('[name=_username]', 'user@endlech.lu'); await p.fill('[name=_password]', 'user123');
  await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]);

  const start = async (l) => {
    await p.goto(`${B}/${l}/profile`, { waitUntil: 'load' });
    await p.evaluate(() => { window.__gleich = true; });
    await p.click(`a[href="/${l}/einfuehrung"]`);
    await p.waitForSelector('[data-usage-event-name-value="einfuehrung_begonnen"]', { state: 'attached' });
  };
  await p.goto(`${B}/de/profile`); await p.locator('a[href="/de/einfuehrung"]').scrollIntoViewIfNeeded();
  await p.screenshot({ path: `${ordner}/profil-${port}.png` });
  await start('de'); await pause(3000);
  console.log('Turbo-Besuch (gleiches Dokument):', await p.evaluate(() => window.__gleich === true));
  await zeig('1 Profil voll geladen -> „Einführung ansehen" (Turbo), 3 s');
  await p.screenshot({ path: `${ordner}/einfuehrung-${port}.png` });
  await p.locator('main a[href*="/einfuehrung/"], main form button').first().click(); await pause(1200);
  const zwischen = new URL(p.url()).pathname; await p.goBack(); await pause(1500);
  await zeig(`2 weiter nach ${zwischen}, zurück (${new URL(p.url()).pathname})`);
  await p.goto(`${B}/de/einfuehrung`); await pause(1500); await zeig('3 voller Seitenaufruf /de/einfuehrung');
  for (const l of ['lb', 'fr', 'en', 'pt']) { await start(l); await pause(1500); await zeig(`4 Neustart aus dem Profil, ${l}`); }
  await p.setViewportSize({ width: 375, height: 812 }); await start('de'); await pause(1500); await zeig('5 Neustart aus dem Profil, 375 px');
  console.log('  scrollWidth 375:', await p.evaluate(() => document.documentElement.scrollWidth));
  await p.screenshot({ path: `${ordner}/einfuehrung-375-${port}.png` });
  await p.setViewportSize({ width: 1280, height: 800 });
  skript = 'langsam'; await start('de'); await p.locator('main a[href*="/einfuehrung/"], main form button').first().click(); await pause(4000);
  await zeig(`6 Skript 2 s verspätet, Seite vorher verlassen (${new URL(p.url()).pathname})`);
  skript = 'blockiert'; await start('de'); await pause(6500); await zeig('7 Zählskript blockiert, 6,5 s');
  console.log('JavaScript-Fehler:', JSON.stringify(fehler), '· fremde Anfragen:', JSON.stringify([...new Set(fremd)]));
  await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
