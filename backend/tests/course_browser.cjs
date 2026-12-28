// Invoked through RUN_COURSE_BROWSER=1 python tests/course_integration.py
const {chromium}=require('playwright'), assert=require('node:assert/strict');
const base=new URL('../../frontend/pages/',process.env.UNIBRIDGE_TEST_API+'/');
assert(['localhost','127.0.0.1'].includes(base.hostname)&&process.env.UNIBRIDGE_TEST_CONFIRM==='disposable');
const {admin,student,reader,cid,url,blocked}=JSON.parse(require('fs').readFileSync(0,'utf8'));
(async()=>{
 const browser=await chromium.launch({executablePath:process.env.CHROMIUM_PATH});
 try{
 const messages=[];
 const page=async(token,route,width=1280)=>{
   const p=await browser.newPage({viewport:{width,height:850}});
   p.setDefaultTimeout(4000);
   p.on('pageerror',e=>console.error('Page error',e.message));
   p.on('dialog',d=>{messages.push(d.message());d.dismiss()});
   await p.addInitScript(t=>{sessionStorage.setItem('auth_token',t);localStorage.setItem('language','en')},token);
   await p.goto(new URL(route,base).href,{waitUntil:'networkidle'});
   return p;
 };
 const route='ders-detay.html?id='+cid;
 const s=await page(student,route,375);
 assert(await s.locator('#mediaList[data-pending]').count());
 const p=await page(admin,'admin.html');
 const approve=p.locator('#sectionPendingCourses .btn-approve').first();
 const dialog=p.locator('#reviewDialog');
 await approve.click();
 assert(await dialog.locator('input').isChecked());
 assert((await dialog.innerText()).includes(url));
 await dialog.locator('.modal-cancel').click();
 await approve.click();
 await dialog.locator('.btn-approve').click();
 await dialog.waitFor({state:'hidden'});
 const v=await page(reader,route,375);
 await v.locator('#mediaList a').waitFor({state:'attached'});
 assert.equal(await v.locator('#mediaList a').getAttribute('href'),url);
 for(const tab of ['description','media','others']){
    await v.locator('.course-details-tabs .tab-btn').nth(['description','media','others'].indexOf(tab)).click();
    const size=await v.evaluate(()=>[document.documentElement.scrollWidth,...[...document.querySelectorAll('body *')].filter(e=>e.getBoundingClientRect().right>376).slice(0,5).map(e=>e.className)]);
    assert(size[0]<=375,JSON.stringify(size));
 }
 console.log('PASS published URL and 375px layout');
 await p.click('[data-section="allCourses"]');
 await p.click('[data-filter="onaylandi"]');
 await p.click('#allCoursesList [onclick="openCourseModal('+cid+')"]');
 const action=name=>p.locator('#editResourcesList [data-action="'+name+'"]');
 await action('hide').waitFor();
 const fail=route=>route.fulfill({status:409,json:{basari:false,mesaj:'Review conflict'}});
 await p.route('**/kurslar.php?id=*',fail);
 await Promise.all([p.waitForEvent('dialog'),p.click('#courseModal [onclick="saveCourseChanges()"]')]);

 await Promise.all([p.waitForEvent('dialog'),p.click('#courseModal [onclick="rejectCourseFromModal()"]')]);
 await p.waitForLoadState('networkidle');
 await p.unroute('**/kurslar.php?id=*',fail);
 assert.deepEqual(messages,['Review conflict','Review conflict']);
 assert(await p.locator('#courseModal').isVisible());
 await action('hide').click();
 await action('restore').waitFor();
 await v.reload({waitUntil:'networkidle'});
 assert.equal(await v.locator('#mediaList a').count(),0);
 await action('restore').click();
 await action('approved').click();
 await action('hide').waitFor();
 await v.reload({waitUntil:'networkidle'});
 assert.equal(await v.locator('#mediaList a').count(),1);
 await p.click('#courseModal .modal-close');
 const del=id=>p.locator('#allCoursesList [data-delete-id="'+id+'"]');
 await del(blocked).click();
 await dialog.waitFor();
 assert.match(await dialog.innerText(),/Questions|Soru/);
 await dialog.locator('.btn-approve').click();
 await dialog.waitFor({state:'hidden'});
 await p.waitForFunction(id=>!document.querySelector('#allCoursesList [data-delete-id="'+id+'"]') && document.querySelector('#allCoursesList .course-item'),blocked);
 await del(cid).click();
 await dialog.locator('.btn-approve').click();
 await dialog.waitFor({state:'hidden'});
 await p.waitForLoadState('networkidle');
 assert.equal(await del(cid).count(),0);
 assert.equal(await p.locator('.filter-btn.active').getAttribute('data-filter'),'onaylandi');
 console.log('PASS cancellation, hide, restore, approve, blocked deletion, confirmed deletion and filter');
 }finally{await browser.close()}
})().catch(e=>{console.error(e);process.exitCode=1});
