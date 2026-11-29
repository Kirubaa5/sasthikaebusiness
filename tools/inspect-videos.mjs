import { chromium } from 'playwright';
import { mkdir, writeFile, stat } from 'node:fs/promises';
import path from 'node:path';
import { pathToFileURL } from 'node:url';
const root=path.resolve(import.meta.dirname,'..');
const out=path.join(root,'docs','video-review');
await mkdir(out,{recursive:true});
const browser=await chromium.launch({channel:'chrome',headless:true});
const records=[];
try {
 const page=await browser.newPage({viewport:{width:960,height:720}});
 for(const second of ['13','14','15']) {
  const name=`WhatsApp Video 2026-11-29 at 12.06.${second} PM.mp4`;
  await page.goto(pathToFileURL(path.join(root,'assets',name)).href);
  const metadata=await page.locator('video').evaluate(async video=>{
   if(video.readyState<1) await new Promise((resolve,reject)=>{video.addEventListener('loadedmetadata',resolve,{once:true});video.addEventListener('error',reject,{once:true});});
   video.pause();video.muted=true;
   return {duration:video.duration,width:video.videoWidth,height:video.videoHeight};
  });
  for(const [label,fraction] of [['start',.1],['middle',.5],['end',.9]]) {
   await page.locator('video').evaluate(async(video,time)=>{await new Promise(resolve=>{video.addEventListener('seeked',resolve,{once:true});video.currentTime=time;});},metadata.duration*fraction);
   await page.locator('video').screenshot({path:path.join(out,`${second}-${label}.png`)});
  }
  records.push({file:name,bytes:(await stat(path.join(root,'assets',name))).size,...metadata});
 }
 await writeFile(path.join(out,'metadata.json'),JSON.stringify(records,null,2));
 console.log(JSON.stringify(records,null,2));
} finally {await browser.close();}
