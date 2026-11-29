import { chromium } from 'playwright';
import { mkdir, writeFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import path from 'node:path';
const base = process.env.APP_TEST_URL || 'http://127.0.0.1:8088';
const out = path.resolve(import.meta.dirname, '../tests/browser-output');
await mkdir(out, { recursive: true });
const browser = await chromium.launch({ channel: 'chrome', headless: true });
const report = { base, viewports:[], pages:[], interactions:[], errors:[] };
try {
 const page = await browser.newPage({ viewport:{width:1440,height:1000} });
 page.on('pageerror', error=>report.errors.push(error.message));
 const response = await page.goto(base);
 assert.equal(response.status(),200);
 await page.locator('.hero-product').first().waitFor();
 const links = await page.locator('a[href]').evaluateAll(els=>[...new Set(els.map(e=>e.href).filter(h=>h.startsWith(location.origin) && !h.includes('#')))]);
 const paths = [...new Set([...links, ...['/shop','/shop?q=millet','/shop?category=single-seeds','/products/bird-mixed-seeds','/products/red-millet','/products/canary-seed','/products/niger-seed','/blogs','/about','/contact','/cart','/login','/checkout','/account','/policies/privacy','/policies/terms','/policies/shipping-returns'].map(p=>base+p)])];
 for(const url of paths) {
  const r = await page.goto(url); assert.equal(r.status(),200,`HTTP ${url}`);
  await page.evaluate(()=>Promise.all([...document.images].map(img=>img.decode().catch(()=>{}))));
  const broken = await page.locator('img').evaluateAll(imgs=>imgs.filter(img=>!img.complete || !img.naturalWidth).map(img=>img.src));
  assert.deepEqual(broken,[],`broken images ${url}`);
  report.pages.push({url,status:r.status(),images:'loaded'});
 }
 for(const [name,width,height] of [['mobile',390,844],['small-mobile',320,740],['tablet',768,1024],['desktop',1440,1000]]) {
  await page.setViewportSize({width,height});
  for(const route of ['/','/shop','/products/red-millet','/checkout','/contact','/account']) {
   await page.goto(base+route);
   const overflow = await page.evaluate(()=>document.documentElement.scrollWidth > innerWidth);
   assert.equal(overflow,false,`horizontal overflow ${name} ${route}`);
  }
  await page.goto(base);
  await page.evaluate(async()=>{ for(let y=0;y<document.body.scrollHeight;y+=700){scrollTo(0,y);await new Promise(requestAnimationFrame);} scrollTo(0,0); });
  await page.screenshot({path:path.join(out,`${name}-home.png`),fullPage:true,animations:'disabled'});
  report.viewports.push({name,width,height,overflow:false});
 }
 await page.setViewportSize({width:390,height:844});
 await page.goto(base);
 await page.getByRole('button',{name:'Open navigation',exact:true}).click();
 await page.locator('#mobile-navigation').getByRole('link',{name:'Shop seeds'}).click();
 assert.equal(new URL(page.url()).pathname,'/shop'); report.interactions.push('mobile navigation');
 await page.getByRole('button',{name:'Open search',exact:true}).click();
 await page.locator('#site-search').fill('millet');
 await page.getByRole('dialog').getByRole('button',{name:'Search',exact:true}).click();
 assert.equal(await page.locator('.product-card').count(),1); report.interactions.push('search overlay submits filtered results');
 await page.goto(base+'/shop');
 await page.locator('#category').selectOption('single-seeds');
 await page.locator('#sort').selectOption('name-desc');
 await page.getByRole('button',{name:'Apply',exact:false}).click();
 assert.equal(await page.locator('.product-card').count(),2);
 assert.equal(await page.locator('.product-card h3').first().innerText(),'Niger Seed'); report.interactions.push('category filter and descending sort');
 await page.locator('#q').fill('no-such-seed'); await page.getByRole('button',{name:'Apply',exact:false}).click();
 assert.equal(await page.getByRole('heading',{name:'No seeds found'}).count(),1); report.interactions.push('empty search state');
 await page.goto(base+'/products/red-millet'); await page.getByText('Ingredients & usage',{exact:true}).click();
 assert.equal(await page.locator('details[open]').count(),2); report.interactions.push('product accordion');
 await page.goto(base); await page.getByRole('button',{name:'Open search',exact:true}).click(); await page.keyboard.press('Escape');
 assert.equal(await page.getByRole('dialog').isVisible(),false); report.interactions.push('escape dismisses search');
 const missing=await page.goto(base+'/products/not-a-product'); assert.equal(missing.status(),404); report.interactions.push('custom 404');
 await page.emulateMedia({reducedMotion:'reduce'}); await page.goto(base); assert.equal(await page.locator('.will-reveal').count(),0); report.interactions.push('reduced-motion support');
 assert.deepEqual(report.errors,[],'browser JS exceptions');
 await writeFile(path.join(out,'report.json'),JSON.stringify(report,null,2));
 console.log(JSON.stringify(report,null,2));
} finally { await browser.close(); }
