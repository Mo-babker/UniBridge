// Runs both locals against a freshly seeded, disposable local instance. Mutates local records.
const {chromium}=require('playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const base=new URL(process.env.UNIBRIDGE_LOCAL_FRONTEND||'http://localhost/muhendislik_platform/frontend/');
assert.ok(['localhost','127.0.0.1'].includes(base.hostname)&&process.env.UNIBRIDGE_TEST_CONFIRM==='disposable');
const accounts=new Map();
for(const line of fs.readFileSync(process.env.UNIBRIDGE_LOCAL_CREDENTIALS,'utf8').replace(/^\uFEFF/,'').split(/\r?\n/)){
 const m=line.match(/^(\w+)@unibridge\.example\.test \| ([a-f0-9]+)$/);
 if(m)accounts.set(m[1],m[2]);
}
assert.equal(accounts.size,6,'Use the full local CLI output saved in UTF-8');
const errors=[];
const go=(p,file)=>p.goto(new URL('pages/'+file+'.html',base).href);
const btn=(p,name)=>p.getByRole('button',{name,exact:true});
async function login(browser,key){
 const p=await browser.newPage({viewport:{width:1280,height:880}});
 p.setDefaultTimeout(9000);
 p.on('pageerror',e=>{errors.push(String(e));console.error(e.message);});
 p.on('response',r=>{if(r.status()>=400)errors.push(r.status()+' '+new URL(r.url()).pathname);});
 p.on('dialog',d=>d.accept());
 await p.addInitScript(()=>localStorage.setItem('language','en'));
 await go(p,'giris');await p.fill('#email',''+key+'@unibridge.example.test');
 await p.fill('#password',accounts.get(key));await p.click('#loginForm button');
 await p.waitForURL('**/dashboard.html');await p.locator('#workspace-root h1').waitFor();
 return p;
}
async function layouts(browser) {
 const sessions={guest:await browser.newPage(),...Object.fromEntries(await Promise.all(['admin','engineer','partner','mentor'].map(async key=>[key,await login(browser,key)])))};
 sessions.guest.on('pageerror',e=>errors.push(String(e)));
 const routes={
  guest:['index','campus','campus?view=services','giris','kayit','iletisim','industry','universiteler','yorumlar','search','peer','peer-community','peer-course?id=1','ders-detay?id=1'],
  admin:['campus?view=admin','admin','core-admin','industry-admin','mentorship-admin','peer-admin'],
  partner:['company-dashboard'],mentor:['mentor-dashboard','mentorship-question?id=1'],
  engineer:['campus?view=new','dashboard','profile','mentorship','ogrenci','notifications','peer-my']
 };
 await Promise.all(Object.entries(routes).map(async ([key,files])=>{
  const p=sessions[key];
  for(const file of files){
   const [slug,query]=file.split('?');
   const url=new URL((slug==='index'?'':'pages/')+slug+'.html'+(query?'?'+query:''),base);
   await p.goto(url.href,{waitUntil:'networkidle'});
   if(new URL(p.url()).pathname!==url.pathname)errors.push('Redirect '+file);
   for(const width of [390,1280]){
    await p.setViewportSize({width,height:880});
    const measured=await p.evaluate(()=>document.documentElement.scrollWidth);
    if(measured>width+1)errors.push([file,width,measured]);
   }
  }
 }));
 assert.deepEqual(errors,[]);
 console.log('PASS 30 routes at 390px and 1280px without page-wide overflow, redirects or uncaught JS errors');
}

(async()=>{
 const browser=await chromium.launch({headless:true,executablePath:process.env.CHROMIUM_PATH});
 try{
 if(process.argv.includes('--layouts'))return await layouts(browser);
 const a=await login(browser,'admin'),student=await login(browser,'engineer');
 const route=[];
 a.on('framenavigated',f=>{if(f===a.mainFrame())route.push(f.url())});
 await go(a,'peer');
 await a.locator('a[href="admin.html?section=allCourses"]').first().click();
 await a.locator('#sectionAllCourses.active #allCoursesList').getByText(/Mitoloji/).first().waitFor();
 await go(a,'ogrenci');await a.waitForURL('**/admin.html?section=allCourses');
 assert(!route.some(x=>x.includes('giris.html')||x.includes('dashboard.html')));
 await go(student,'peer');await student.getByText('My Courses',{exact:true}).first().click();
 await student.waitForURL('**/ogrenci.html');await student.locator('#userName').getByText('Can Yıldız').waitFor();
 console.log('PASS role routing');
 for(const [page,pattern] of [['campus',/tepsi kuyruğu/],['industry',/Palandöken Veri/],['universiteler',/Atatürk Üniversitesi/]]){
  await go(student,page);if(page==='universiteler'){
    await student.locator('#filterUniversity option[value="1"]').waitFor({state:'attached'});
    assert.match(await student.locator('#filterUniversity option[value="1"]').textContent(),pattern);
  }else await student.getByText(pattern).first().waitFor();
 }
 const stats=await student.evaluate(async()=> (await apiIstegi('/campus.php?islem=services')).veri);
 assert.equal(+stats.stats.total,10);assert.equal(+stats.stats.solved,2);
 assert.equal(stats.services.filter(x=>+x.total>0).length,10);
 await go(student,'iletisim');assert.equal(await student.locator('.contact-card img').count(),2);
 assert.deepEqual(errors,[]);console.log('PASS data');
 }finally{await browser.close();}
})().catch(e=>{console.error(errors,e);process.exitCode=1});
