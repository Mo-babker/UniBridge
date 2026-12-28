/* Browser-only Phase 5 smoke test. Requires Playwright + Chromium; no real backend. */
const assert=require('node:assert/strict'),http=require('node:http'),fs=require('node:fs'),path=require('node:path'),{chromium}=require('playwright');
const front=path.resolve(__dirname,'../../frontend');
const mime={'.html':'text/html; charset=utf-8','.js':'application/javascript','.css':'text/css','.png':'image/png'};
const server=http.createServer((req,res)=>{
 const p=path.resolve(front,'.'+new URL(req.url,'http://localhost').pathname.replace(/^\/frontend/,''));
 if(!p.startsWith(front+path.sep)||!fs.existsSync(p)||!fs.statSync(p).isFile()){res.writeHead(404);res.end();return;}
 res.writeHead(200,{'Content-Type':mime[path.extname(p)]||'application/octet-stream'});fs.createReadStream(p).pipe(res);
});
(async()=>{
 let browser;
 try{
  await new Promise(ok=>server.listen(0,'127.0.0.1',ok));
  const base='http://127.0.0.1:'+server.address().port+'/frontend/';
  browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{})});
  const page=await browser.newPage({viewport:{width:1280,height:900}});
  const errors=[];page.on('pageerror',e=>errors.push(String(e)));
  await page.addInitScript(()=>{if(!localStorage.getItem('language'))localStorage.setItem('language','en');sessionStorage.setItem('auth_token','local');});
  let unread=1,failSearch=true;const wrap=items=>({items,page:1,has_more:false});
  await page.route('**/backend/api/**',async route=>{
   const r=route.request(),u=new URL(r.url()),file=u.pathname.split('/').pop(),action=u.searchParams.get('islem');let data;
   if(file==='peer.php'&&failSearch){
    failSearch=false;
    return route.fulfill({status:503,contentType:'application/json',body:JSON.stringify({basari:false,mesaj:'Temporarily unavailable',veri:null})});
   }
   if(file==='auth.php')data={id:1,ad_soyad:'Local Student',rol:'ogrenci',academic_profile:{mentorship_eligible:false}};
   else if(file==='dashboard.php')data={unread,peer:{experiences:1,questions:2,posts:3},industry:{companies:0,representative_invites:0,mentor_invites:0}};
   else if(file==='notifications.php'){if(r.method()==='PUT'){unread=0;data=null;}else if(action==='count')data={unread};else data=wrap([{id:'1',event_type:'peer_post_commented',created_at:'2026-01-01 12:00:00',read_at:unread?null:'2026-01-01 12:30:00',payload:{post_id:8}}]);}
   else if(file==='peer.php')data=wrap([{id:11,name:'Thermodynamics',code:'ME101',university_name:'Local University',department_name:'Mechanical Engineering'}]);
   else if(file==='peer_community.php')data=wrap([{id:8,title:'Study group',body:'Practice together'}]);
   else if(file==='industry.php')data=wrap([{id:3,name:'Local Company',industry:'Engineering'}]);
   else if(file==='yorumlar.php')data={kurs_sayisi:1,bolum_sayisi:1,universite_sayisi:1,yorum_sayisi:0};
   else if(file==='universiteler.php')data=[{id:1,ad:'Local University',sehir:'Local City'}];
   else data=wrap([]);
   await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({basari:true,veri:data})});
  });
  await page.goto(base+'index.html');await page.locator('#featuredUniversities').getByText('Local University').waitFor();
  await page.goto(base+'pages/dashboard.html');await page.getByRole('heading',{name:'Welcome, Local Student'}).waitFor();
  await page.goto(base+'pages/search.html?q=Thermodynamics');
  await page.locator('#ub-search-results').getByText('Temporarily unavailable').waitFor();
  await page.getByRole('button',{name:'Retry'}).click();
  await page.getByRole('heading',{name:'Thermodynamics'}).waitFor();
  assert.equal(await page.locator('#ub-page-status').textContent(),'');
  await page.getByRole('tab',{name:'Mentors'}).click();await page.getByText('Mentor discovery is available only',{exact:false}).waitFor();
  await page.getByRole('tab',{name:'Companies'}).click();await page.getByRole('heading',{name:'Local Company'}).waitFor();
  await page.goto(base+'pages/notifications.html');await page.getByText('Your post received a comment.').waitFor();await page.getByRole('button',{name:'Mark as read',exact:true}).click();await page.getByText('0 unread notifications').waitFor();
  await page.setViewportSize({width:390,height:844});
  await page.goto(base+'pages/dashboard.html');await page.getByRole('heading',{name:'Welcome, Local Student'}).waitFor();
  await page.locator('#ub-menu-toggle').click();assert.equal(await page.locator('#ub-menu-toggle').getAttribute('aria-expanded'),'true');
  await page.keyboard.press('Escape');assert.equal(await page.locator('#ub-menu-toggle').getAttribute('aria-expanded'),'false');
  await page.locator('#themeToggle').click();assert.ok(await page.locator('body').evaluate(e=>e.classList.contains('dark-mode')));
  assert.ok(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));
  await page.locator('[data-lang="tr"]').click();await page.getByRole('heading',{name:'Hoş geldiniz, Local Student'}).waitFor();
  const toggle=page.getByRole('switch',{name:'Karanlık mod'});
  assert.equal(await toggle.getAttribute('aria-checked'),'true');
  await toggle.click();
  assert.equal(await toggle.getAttribute('aria-checked'),'false');
  assert.deepEqual(await page.evaluate(()=>{
    const years=document.createElement('select');
    const labels=[];
    for(const limit of [6,5,4,2]){
      ubDurations.set('123',limit);
      ubYearOptions(years,123,6);
      labels.push([years.options.length,years.value]);
    }
    return [ubDisplay('Faculty of Engineering'),...labels];
  }),['Mühendislik Fakültesi',[7,'6'],[6,''],[5,''],[3,'']]);
  assert.deepEqual(errors,[]);console.log('PASS: mocked Phase 5 desktop and mobile navigation, dashboard, search, notification, theme and language.');
 }finally{await browser?.close();server.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
