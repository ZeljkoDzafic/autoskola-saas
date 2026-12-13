// Provjera 360 px layouta (nema vodoravnog skrola) kroz puppeteer-core + Chrome. Pokretanje: node scripts/check-360px.mjs [panel] uz aplikaciju na BASE (demo podaci).
// Prije upotrebe: npm i puppeteer-core; promijeni B i ORG prema okruženju. Lozinka je demo lozinka iz DemoSeeder-a.
import puppeteer from 'puppeteer-core';
const B = process.env.BASE ?? 'http://127.0.0.1:8123', ORG = 'f1200000-0000-4000-8000-000000000001', PW = 'Vozacka-Demo-2026!';
// CHROME: putanja do Chrome/Chromium (u Dockeru /usr/bin/chromium; zadano macOS Chrome). SHOTS: direktorij za screenshotove (svijetla tema, 360 px).
const b = await puppeteer.launch({ executablePath: process.env.CHROME ?? '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome', headless: 'new', args: process.env.CHROME ? ['--no-sandbox', '--disable-dev-shm-usage'] : [] });
const SHOTS = process.env.SHOTS;
const shot = async (p, scheme, label, path) => {
  if (!SHOTS || scheme !== 'light') return;
  const { mkdirSync } = await import('node:fs'); mkdirSync(SHOTS, { recursive: true });
  const name = (label + '-' + (path || 'home')).replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').toLowerCase().slice(0, 90);
  await p.screenshot({ path: `${SHOTS}/ekran-${name}-360-svijetlo.png`, fullPage: true }); // naziv po marketing/README.md
};
const probe = () => {
  const vw = document.documentElement.clientWidth, out = [];
  for (const el of document.querySelectorAll('body *')) {
    const r = el.getBoundingClientRect();
    if (r.width > 0 && r.right > vw + 1 && !el.closest('[hidden],.sr-only,.fi-sidebar,[x-cloak]')) {
      const cs = getComputedStyle(el);
      if (cs.position === 'fixed' || cs.visibility === 'hidden') continue;
      out.push(el.tagName.toLowerCase() + '.' + String(el.className).split(' ').slice(0, 2).join('.') + ' r=' + Math.round(r.right));
    }
  }
  return { sw: document.documentElement.scrollWidth, vw, off: out.slice(0, 6) };
};
async function run(label, login, paths) {
  for (const scheme of ['light', 'dark']) {
    const ctx = await b.createBrowserContext();
    const p = await ctx.newPage();
    await p.setViewport({ width: 360, height: 780, isMobile: true, deviceScaleFactor: 1 });
    await p.emulateMediaFeatures([{ name: 'prefers-color-scheme', value: scheme }]);
    if (login) {
      await p.goto(B + login.url, { waitUntil: 'networkidle0', timeout: 90000 });
      await p.waitForSelector('input[type=email]'); await p.type('input[type=email]', login.email); await p.waitForSelector('input[id="form.password"],input[name=password],input[type=password]'); await p.type('input[id="form.password"],input[name=password],input[type=password]', PW);
      await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0', timeout: 90000 }).catch(() => {}), p.keyboard.press('Enter')]);
    }
    for (const path of paths) {
      if (path === '@learning') { // prvi kurs, pa prva tema iz tog kursa (ako je paket objavljen)
        await p.goto(B + '/student/ucenje', { waitUntil: 'networkidle0', timeout: 90000 });
        for (const [kind, sel] of [['kurs', 'a[href*="/student/ucenje/kurs/"]'], ['tema', 'a[href*="/student/ucenje/tema/"]']]) {
          const href = await p.evaluate(q => document.querySelector(q)?.href ?? null, sel);
          if (!href) { console.log(`skip     ${label} ${scheme} learning-${kind} (nema sadrzaja)`); break; }
          await p.goto(href, { waitUntil: 'networkidle0', timeout: 90000 });
          const m = await p.evaluate(probe);
          console.log(`${m.sw > m.vw ? 'OVERFLOW' : 'ok      '} ${label} ${scheme} learning-${kind} ${new URL(p.url()).pathname} sw=${m.sw}/${m.vw} ${m.sw > m.vw ? JSON.stringify(m.off) : ''}`);
          await shot(p, scheme, label, 'ucenje-' + kind);
        }
        continue;
      }
      if (path === '@attempt') { // pokusaj testa: jedan ispit i jedna vjezba iz prve banke, pa stranica pokusaja
        for (const mode of ['exam', 'practice']) {
          await p.goto(B + '/student/testovi', { waitUntil: 'networkidle0', timeout: 90000 });
          const sel = mode === 'exam' ? 'button[name=mode][value=exam]' : 'form:has(input[name=mode][value=practice]) button[type=submit]';
          await p.waitForSelector(sel).catch(() => {});
          if (mode === 'practice') await p.evaluate(() => { const f = [...document.querySelectorAll('form')].find(x => x.querySelector('input[name=mode][value=practice]')); const a = f?.querySelector('[name=area]'); if (a && a.tagName === 'SELECT' && !a.value) a.selectedIndex = 1; });
          await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0', timeout: 90000 }).catch(() => {}), p.click(sel).catch(() => {})]);
          const m = await p.evaluate(probe);
          console.log(`${m.sw > m.vw ? 'OVERFLOW' : 'ok      '} ${label} ${scheme} attempt(${mode}) ${new URL(p.url()).pathname} sw=${m.sw}/${m.vw} ${m.sw > m.vw ? JSON.stringify(m.off) : ''}`);
        }
        continue;
      }
      const r = await p.goto(B + path, { waitUntil: 'networkidle0', timeout: 90000 });
      await new Promise(r => setTimeout(r, 500));
      const m = await p.evaluate(probe);
      console.log(`${m.sw > m.vw ? 'OVERFLOW' : 'ok      '} ${label} ${scheme} ${path} status=${r.status()} sw=${m.sw}/${m.vw} ${m.sw > m.vw ? JSON.stringify(m.off) : ''}`);
      if (r.status() < 400) await shot(p, scheme, label, path);
    }
    await ctx.close();
  }
}
const PROFILE = process.env.PROFILE; // id neprezetog profila iz imenika (opciono)
// Javne stranice: imenik (pretraga, filter cijene, poredak), SEO stranica grada, profil, prijava sadrzaja, demo test (uvod).
if(!process.argv[2]) await run('public', null, ['/', '/skole', '/skole?q=auto&max_price=500&sort=price', '/skole?sort=distance&near_lat=44.54&near_lng=18.67', '/autoskole/' + (process.env.CITY ?? 'tuzla'), '/skole/' + ORG, '/student/prijava', '/zahtjev-za-podatke/brisanje', '/api-docs', '/prijavi-sadrzaj', '/demo-test', ...(PROFILE ? ['/profil/' + PROFILE, '/profil/' + PROFILE + '/preuzmi', '/profil/' + PROFILE + '/ukloni'] : [])]);
// Demo test kroz cijeli tok: pocetak, pitanja, "zavrseno" (registracija/prijava), potvrda e-maila.
async function demoFlow() {
  for (const scheme of ['light', 'dark']) {
    const ctx = await b.createBrowserContext();
    const p = await ctx.newPage();
    await p.setViewport({ width: 360, height: 780, isMobile: true, deviceScaleFactor: 1 });
    await p.emulateMediaFeatures([{ name: 'prefers-color-scheme', value: scheme }]);
    const report = async (path) => {
      await new Promise(r => setTimeout(r, 400));
      const m = await p.evaluate(probe);
      await shot(p, scheme, 'demo', path);
      console.log(`${m.sw > m.vw ? 'OVERFLOW' : 'ok      '} demo ${scheme} ${path} sw=${m.sw}/${m.vw} ${m.sw > m.vw ? JSON.stringify(m.off) : ''}`);
    };
    await p.goto(B + '/demo-test', { waitUntil: 'networkidle0', timeout: 90000 });
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0' }), p.click('form[action$="/demo-test"] button[type=submit]')]);
    await report('/demo-test/pitanja');
    await p.evaluate(() => document.querySelectorAll('fieldset').forEach(f => f.querySelector('input[type=radio]')?.click()));
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0' }), p.click('form button[type=submit]')]);
    await report('/demo-test/zavrseno');
    await p.type('form[action$="/registracija"] input[name=email]', `check-${scheme}-${Date.now()}@example.test`);
    await p.type('form[action$="/registracija"] input[name=password]', 'Provjera-360-lozinka');
    await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle0' }), p.click('form[action$="/registracija"] button[type=submit]')]);
    await report(new URL(p.url()).pathname);
    await ctx.close();
  }
}
if(!process.argv[2]) await demoFlow();
if(!process.argv[2]) await run('student', { url: '/student/prijava', email: 'polaznik@vozacka.test' }, ['/student', '/student/testovi', '/student/vjestine', '/student/rang-lista', '/student/termini', '/student/zakazivanje', '/student/racuni', '/student/privatnost', '/student/ucenje', '@learning', '/student/simulator', '/student/zadaci', '@attempt']);
await run('practice', { url: '/practice/login', email: 'osoblje@vozacka.test' }, ['/practice', '/practice/lessons', '/practice/students', '/practice/profil-skole', '/practice/vehicles', '/practice/sedmica-vozila', '/practice/pregled-skole', '/practice/dospjele-uplate', '/practice/spremnost-za-ispit', '/practice/rokovi-polaznika', '/practice/serije-termina', '/practice/ucenje-kursevi', '/practice/ucenje-teme', '/practice/ucenje-obavezne-teme', '/practice/ucenje-izvjestaj', '/practice/simulator-dodjele', '/practice/rezultati-simulatora', '/practice/konzola-kokpita', '/practice/voznje', '/practice/pravi-ispiti', '/practice/uslovi-za-ispit', '/practice/price-items', '/practice/question-banks', '/practice/questions']);
await run('instructor', { url: '/practice/login', email: 'instruktor@vozacka.test' }, ['/instruktor']);
await b.close();
