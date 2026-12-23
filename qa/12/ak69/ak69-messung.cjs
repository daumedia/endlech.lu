// AK-69 im Browser: node ak69-messung.cjs <playwright-core> <port> <bilderordner> <vorher|nachher>
const { chromium } = require(process.argv[2]);
const [port, ordner, stand] = process.argv.slice(3);
const B = `http://127.0.0.1:${port}`;
(async () => {
  const br = await chromium.launch();
  const ctx = await br.newContext({ viewport: { width: 1280, height: 800 }, locale: 'de-DE' });
  await ctx.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]);
  const p = await ctx.newPage(); const fehler = [];
  p.on('pageerror', (e) => fehler.push(e.message));
  const kasten = p.locator('section[aria-labelledby="newsletter-titel"]');
  const anmelden = async (m) => {
    await p.goto(`${B}/de/login`); await p.fill('[name=_username]', m); await p.fill('[name=_password]', 'user123');
    await Promise.all([p.waitForURL((u) => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]);
    await p.goto(`${B}/de/profile`);
  };
  const zeig = async (n) => console.log(n.padEnd(34), await kasten.locator('p.font-semibold').innerText(), '· Knopf:', (await kasten.locator('button').innerText()).trim());
  const bild = async (n) => { await kasten.evaluate((e) => e.scrollIntoView({ block: 'center' })); await p.screenshot({ path: `${ordner}/${n}.png` }); };
  await anmelden('user@endlech.lu'); await zeig('1 vor dem Wechsel');
  await p.goto(`${B}/de/verify/email-change/ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69ab69`);
  await anmelden('neu@endlech.lu'); await zeig('2 nach dem Wechsel'); await bild(`${stand}-wechsel`);
  if (stand === 'nachher') {
    for (const l of ['lb', 'fr', 'en', 'pt']) { await p.goto(`${B}/${l}/profile`); await zeig(`  ${l}`); }
    await p.goto(`${B}/de/profile`); await p.setViewportSize({ width: 375, height: 812 }); await bild('nachher-wechsel-375');
    console.log('  scrollWidth 375:', await p.evaluate(() => document.documentElement.scrollWidth));
    await p.setViewportSize({ width: 1280, height: 800 });
    await kasten.locator('button').click(); await p.waitForFunction(() => document.querySelector('section[aria-labelledby="newsletter-titel"] input[value=unsubscribe]'));
    await zeig('3 ein Klick auf den Schalter'); await bild('aktion-neu-abonniert');
  }
  console.log('JavaScript-Fehler:', JSON.stringify(fehler));
  await br.close();
})().catch((e) => { console.error(e); process.exit(1); });
