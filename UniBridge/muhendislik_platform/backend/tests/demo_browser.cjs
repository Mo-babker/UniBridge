// Runs both demos against a freshly seeded, disposable local instance. Mutates demo records.
const {chromium}=require('playwright');
const fs=require('node:fs'),assert=require('node:assert/strict');
const base=new URL(process.env.UNIBRIDGE_DEMO_FRONTEND||'http://localhost/muhendislik_platform/frontend/');
assert.ok(['localhost','127.0.0.1'].includes(base.hostname)&&process.env.UNIBRIDGE_TEST_CONFIRM==='disposable');
const accounts=new Map();
for(const line of fs.readFileSync(process.env.UNIBRIDGE_DEMO_CREDENTIALS,'utf8').replace(/^\uFEFF/,'').split(/\r?\n/)){
 const m=line.match(/^demo\.(\w+)@unibridge\.example\.test \| ([a-f0-9]+)$/);
 if(m)accounts.set(m[1],m[2]);
}
assert.equal(accounts.size,6,'Use the full demo CLI output saved in UTF-8');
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
 await go(p,'giris');await p.fill('#email','demo.'+key+'@unibridge.example.test');
 await p.fill('#password',accounts.get(key));await p.click('#loginForm button');
 await p.waitForURL('**/dashboard.html');await p.locator('#workspace-root h1').waitFor();
 return p;
}
async function layouts(browser) {
 const sessions={guest:await browser.newPage(),...Object.fromEntries(await Promise.all(['admin','engineer','partner','mentor'].map(async key=>[key,await login(browser,key)])))};
 sessions.guest.on('pageerror',e=>errors.push(String(e)));
 const routes={
  guest:['index','giris','kayit','iletisim','industry','universiteler','yorumlar','search','peer','peer-community','peer-course?id=1','ders-detay?id=1'],
  admin:['admin','core-admin','industry-admin','mentorship-admin','peer-admin'],
  partner:['company-dashboard'],mentor:['mentor-dashboard','mentorship-question?id=1'],
  engineer:['dashboard','profile','mentorship','ogrenci','notifications','peer-my']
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
 console.log('PASS 26 routes at 390px and 1280px without page-wide overflow, redirects or uncaught JS errors');
}
(async()=>{
 const browser=await chromium.launch({headless:true,...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{})});
 try{
  if(process.argv.includes("--layouts"))return await layouts(browser);
  const [r,s,a,m,c]=await Promise.all(['reader','engineer','admin','mentor','partner'].map(k=>login(browser,k)));
  console.log('PASS five independent demo logins and dashboards');
  await go(r,'peer');await r.fill('#search [name=q]','Mythology');await r.click('#search button[type=submit]');
  await r.getByRole('link',{name:'Mythology',exact:true}).click();
  await r.waitForLoadState("networkidle");
  for(const i of [0,1]){
   const detail=r.locator('.peer-details').nth(i);
   await detail.locator('summary').click();
   await detail.locator('p').first().waitFor();
  }
  await r.getByText(/practiced brief essays/).first().waitFor();await r.getByText(/prepare arguments/).first().waitFor();
  await r.getByRole('tab',{name:'Resources'}).click();await r.getByText('DEMO Public ebook catalog').first().waitFor();
  await r.getByRole('tab',{name:'Questions & Answers'}).click();await btn(r,'1 view answers').click();
  await r.getByText(/outline major themes/).waitFor();
  await r.fill('#contribute [name=title]','How do I compare two myths?');await r.fill('#contribute [name=body]','Which themes should my comparison cover?');
  await btn(r,'Submit question').click();await r.getByText('Question submitted for review.').waitFor();
  await go(r,'mentorship');await r.getByText(/Mentorship enrollment is limited/).waitFor();
  console.log('PASS Literature search, two terms, resource, answers, student submission and eligibility');
  await go(c,'company-dashboard');await c.locator('#mentor-root').getByText(/Northstar/).first().waitFor({state:'attached'});
  await go(s,'mentorship');await s.getByText(/Approved company affiliations: DEMO Northstar/).first().waitFor();
  await s.fill('[name=motivation]','I want to prepare for a data science internship.');await btn(s,'Apply').click();
  await s.getByText('Applied',{exact:true}).first().waitFor();
  await go(a,'mentorship-admin');await btn(a,'Accept').click();await btn(a,'Assign').click();await a.getByText(/Software Engineering · Matched/).waitFor();
  await btn(a,'Activate cycle').click();await btn(a,'Complete cycle').waitFor();
  console.log('PASS company, discovery, application, review, cohort assignment and activation');
  await s.reload();await s.selectOption('[name=category]','internship');
  await s.fill('[name=title]','Data Science internship');await s.fill('[name=body]','Which portfolio project should I prepare?');
  await btn(s,'Submit question').click();await s.getByText('Question submitted.').waitFor();
  await go(m,'notifications');await m.locator('article').filter({hasText:'You received a mentorship question.'}).getByRole('link',{name:'Open'}).click();
  await btn(m,'Mark under review').click();await m.getByText(/Under review/).first().waitFor();
  await m.fill('[name=body]','Compare a baseline with a model on held-out data and document the errors.');await btn(m,'Send').click();
  await m.getByText(/Compare a baseline/).waitFor();
  await go(s,'notifications');await s.locator('article').filter({hasText:'Your mentor answered.'}).getByRole('link',{name:'Open'}).click();
  await s.selectOption('[name=rating]','5');await btn(s,'Submit rating').click();await s.getByText('Rating: 5/5').waitFor();
  await btn(a,'Complete cycle').click();await a.getByText(/Software Engineering · Completed/).waitFor();
  console.log('PASS private question, notification deep links, review, answer, rating and completion');
  assert.deepEqual(errors,[]);
 }catch(e){console.error(errors);throw e;}finally{await browser.close();}
})().catch(e=>{console.error(e);process.exitCode=1;});
