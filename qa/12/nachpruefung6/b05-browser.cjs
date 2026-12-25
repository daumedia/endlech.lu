// QA 12, sechste Nachprüfung — Profil, Einführung, Webhook und Statuswechsel im echten Browser. DB endlech_test_b8.
// BASIS ist der Arbeitsstand; der Server trägt BREVO_WEBHOOK_TOKEN=qa-attrappe.
const { chromium } = require('/opt/homebrew/lib/node_modules/playwright-core'); const { execFileSync, spawn } = require('child_process');
const B = process.env.BASIS, MAIL = 'user@endlech.lu';
const my = q => ['exec', '-i', 'endlech-database-1', 'mysql', '-uroot', '-proot', '-N', '--default-character-set=utf8mb4', 'endlech_test_b8', '-e', q];
const sql = q => execFileSync('docker', my(q), { stdio: ['ignore', 'pipe', 'ignore'] }).toString().trim();
const raeumen = () => sql(`delete from marketing_contact where email in ('${MAIL}','qa25@example.org'); update user set marketing_consent_at=null, is_verified=1 where email='${MAIL}'; delete from partner_waitlist_entry where email='qa25@example.org'; delete from organisation_waitlist_entry where email='qa25@example.org'; delete from app_waitlist_entry where email='qa25@example.org'`);
const kontakt = (m = MAIL) => sql(`select sync_state, ifnull(funnel_status,'-'), origin, locale, if(revoked_at is null,'nie gesperrt',if(consent_at>revoked_at,'aufgehoben','gesperrt')) from marketing_contact where email='${m}'`).replace(/\t/g, ' ') || 'kein Kontakt';
const aus = (...x) => console.log(...x);
(async () => {
  raeumen(); const vorher = sql('select onboarding_due, onboarding_shown_at from user where email="' + MAIL + '"');
  const br = await chromium.launch({ executablePath: process.env.EXE || undefined });
  const neu = async (mail, pw) => { const c = await br.newContext({ viewport: { width: 375, height: 812 }, locale: 'de-DE' }); await c.addCookies([{ name: 'cookie_consent', value: 'declined', url: B }]); const p = await c.newPage(); p.on('pageerror', e => aus('JS-FEHLER', e.message)); p.on('response', r => { if (r.status() >= 500) aus('HTTP', r.status(), r.url()); });
    await p.goto(B + '/de/login'); await p.fill('[name=_username]', mail); await p.fill('[name=_password]', pw); await Promise.all([p.waitForURL(u => !u.pathname.endsWith('/login')), p.press('[name=_password]', 'Enter')]); return p; };
  try {
    const p = await neu(MAIL, 'user123'); const form = 'form[action$="/profile/newsletter"]';
    const profil = async () => { await p.goto(B + '/de/profile'); return (await p.locator('section[aria-labelledby=newsletter-titel] p.font-semibold').innerText()) + ' / Knopf „' + (await p.locator(form + ' button').innerText()) + '“'; };
    const klick = async () => { await p.locator(form + ' button').click(); await p.waitForTimeout(900); };
    const weg = async () => { const t = []; await p.goto(B + '/de/einfuehrung/willkommen'); for (let i = 0; i < 6 && p.url().includes('/einfuehrung/'); i++) { t.push((await p.locator('h1').innerText()).replace(/\s+/g, ' ').match(/Schritt \d von \d/)[0]); const u = p.url(); await p.locator('main a, main button').filter({ hasText: /^\s*(Weiter|Restaurants suchen)\s*$/ }).first().click(); await p.waitForFunction(x => location.href !== x, u, { timeout: 5000 }); await p.waitForTimeout(200); } return t.join(' → ') + ' → ' + new URL(p.url()).pathname; };
    const hook = async e => (await fetch(B + '/marketing/brevo/webhook', { method: 'POST', headers: { 'Content-Type': 'application/json', Authorization: 'Bearer qa-attrappe' }, body: JSON.stringify({ event: e, email: MAIL }) })).status;
    aus('AK-34 vorher:', await profil()); aus('AK-12/14 nicht abonniert:', await weg()); aus('  AK-15/32: Konto', sql(`select ifnull(marketing_consent_at,'ohne Einwilligung') from user where email='${MAIL}'`), '·', kontakt());
    await profil(); await klick(); aus('AK-35 abonniert:', await profil(), '·', kontakt()); aus('AK-13/14 abonniert:', await weg());
    sql(`update marketing_contact set sync_state='synced', synced_at=now() where email='${MAIL}'`);
    aus('contactDeleted:', await hook('contactDeleted')); aus('BF-246:', await profil(), '·', kontakt()); aus('BF-246 Einführung:', await weg());
    await p.waitForTimeout(1100);
    await p.goto(B + '/de/einfuehrung/newsletter'); await p.locator('main input[type=checkbox]').check(); const u = p.url(); await p.locator('button[form="einfuehrung-newsletter"]').first().click(); await p.waitForFunction(x => location.href !== x, u); aus('AK-33 über die Einführung:', await profil(), '·', kontakt());
    await klick(); aus('AK-36 abbestellt:', await profil(), '·', kontakt());
    await klick(); aus('AK-35 wieder:', await profil(), '·', kontakt()); aus('unsubscribed:', await hook('unsubscribed')); aus('AK-37:', await profil(), '·', kontakt(), '· Einwilligung', sql(`select ifnull(marketing_consent_at,'weg') from user where email='${MAIL}'`));
    // Statuswechsel der drei Wartelisten
    const a = await neu('admin@endlech.lu', 'admin123');
    const g = "'qa25@example.org','confirmed',now(),now(),now()-interval 1 day,now()-interval 1 day,'fr',now(),now()", s = 'email,status,confirmed_at,self_confirmed_at,consent_at,marketing_consent_at,locale,created_at,updated_at';
    for (const [art, q] of [['partner', `insert into partner_waitlist_entry (restaurant_name,contact_name,locality,${s}) values ('Q','Q','E',${g})`], ['organisation', `insert into organisation_waitlist_entry (type,organisation_name,contact_name,sponsorship_interests,collaboration_interests,${s}) values ('company','Q','Q','[]','[]',${g})`], ['app', `insert into app_waitlist_entry (platform,${s}) values ('ios',${g})`]]) {
      sql("delete from marketing_contact where email='qa25@example.org'"); const id = sql(q + '; select last_insert_id()'); const url = `${B}/de/admin/warteliste/${art}/${id}`;
      const setze = async w => { await a.goto(url); await a.selectOption('form[action$="/status"] select', w); const t = Date.now(); await a.locator('form[action$="/status"] button[type=submit]').click(); await a.waitForLoadState('networkidle'); await a.waitForTimeout(300); return Date.now() - t; };
      await setze('contacted'); aus(`Status ${art}:`, sql(`select status from ${art}_waitlist_entry where id=${id}`), '·', kontakt('qa25@example.org'), '·', (await a.locator('[role=alert]').first().innerText().catch(() => 'keine Meldung')).replace(/\s+/g, ' '));
      if (art === 'partner') { // Eintrag dauerhaft belegt
        await a.goto(url); await a.selectOption('form[action$="/status"] select', 'converted'); const h = spawn('docker', my(`start transaction; select id from partner_waitlist_entry where id=${id} for update; select sleep(4); rollback`), { stdio: 'ignore' }); await a.waitForTimeout(900); const t = Date.now(); await a.locator('form[action$="/status"] button[type=submit]').click(); await a.waitForSelector('[role=alert]'); aus(`Eintrag belegt: nach ${Date.now() - t} ms „`, (await a.locator('[role=alert]').first().innerText()).replace(/\s+/g, ' '), '“ · Status', sql(`select status from partner_waitlist_entry where id=${id}`)); await new Promise(r => h.on('close', r)); }
    }
  } finally { raeumen(); const [d, x] = vorher.split('\t'); sql(`update user set onboarding_due=${d}, onboarding_shown_at=${!x || x === 'NULL' ? 'null' : `'${x}'`} where email='${MAIL}'`); aus('aufgeräumt, Kontakte:', sql('select count(*) from marketing_contact')); await br.close(); }
})();
