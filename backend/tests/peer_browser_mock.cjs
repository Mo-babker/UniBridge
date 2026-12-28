/* Mock-only browser smoke test. Does not start PHP/MySQL or prove backend implementation.
   Requires Playwright + Chromium. Uses mock data in memory; no real user data. */
const assert=require('node:assert/strict');
const http=require('node:http');
const fs=require('node:fs');
const path=require('node:path');
const {chromium}=require('playwright');
const frontend=path.resolve(__dirname,'../../frontend');
const mockCourse={id:11,university_id:1,faculty_id:2,department_id:3,name:'Mythology',code:'LIT-204',academic_level:2,classification:'zorunlu',university_name:'Local University',faculty_name:'Faculty of Literature',department_name:'English Literature',description:'Classical mythology and close reading across historical traditions.',experience_count:1,resource_count:1,question_count:1,contributor_count:1,offerings:[{id:21,academic_year:2024,semester:'fall',instructor_name:'Local Instructor',experience_count:1}],can_answer:true};
const mockExp={id:1,offering_id:21,academic_year:2024,semester:'fall',instructor_name:'Local Instructor',author_name:'Local Student',difficulty:3,completion_verified:0,general_experience:'Compare interpretations in small reading groups.',exam_experience:'Practice short essay responses.',recommended_resources:'Use the course reading list.',advice:'Start the reading early.'};
const resource={id:8,title:'Reading guide',kind:'document',description:'A fictional reading checklist.',link:'https://example.test/guide.pdf',likes:4,dislikes:0,author_name:'Local Student',my_vote:null};
const question={id:6,title:'How should I prepare for the final?',body:'Which reading themes should I prioritize?',created_at:'2024-10-05',author_name:'Local Reader',answer_count:1};
const post={id:9,title:'Study in small reading groups',body:'A useful way to compare ideas and improve confidence.',label_en:'Study strategies',label_tr:'Çalışma stratejileri',tags:['study'],university_name:'Local University',department_name:'Literature',created_at:'2024-10-05',author_name:'Local Reader',reaction_count:2,comment_count:1,my_reaction:0};
const user={id:1,ad_soyad:'Local Student',email:'local@example.test',rol:'ogrenci',roles:['student'],academic_profile:{university_id:1,department_id:3},mentor_approved:false};
const wrap=items=>({items,page:1,has_more:false});
const mime={'.html':'text/html; charset=utf-8','.js':'application/javascript','.css':'text/css'};
const server=http.createServer((req,res)=>{
    const pathname=new URL(req.url,'http://localhost').pathname;
    const file=path.resolve(frontend,'.'+pathname.replace(/^\/frontend/,''));
    if(!file.startsWith(frontend+path.sep)||!fs.existsSync(file)||!fs.statSync(file).isFile()){res.writeHead(404);res.end();return;}
    res.writeHead(200,{'Content-Type':mime[path.extname(file)]||'application/octet-stream'});fs.createReadStream(file).pipe(res);
});
(async()=>{
    let browser;
    try{
        await new Promise(resolve=>server.listen(0,'127.0.0.1',resolve));
        const origin='http://127.0.0.1:'+server.address().port;
        browser=await chromium.launch({...(process.env.CHROMIUM_PATH?{executablePath:process.env.CHROMIUM_PATH}:{}),headless:true,args:['--no-sandbox']});
        const page=await browser.newPage({viewport:{width:1280,height:900}});
        const errors=[],submissions=[];let adminMode=false;
        page.on('pageerror',e=>errors.push(String(e)));
        await page.addInitScript(()=>{localStorage.setItem('language','en');sessionStorage.setItem('auth_token','mock-ui-token');});
        await page.route('**/backend/api/**',async route=>{
            const request=route.request(), url=new URL(request.url()), action=url.searchParams.get('islem'), endpoint=url.pathname.split('/').pop();
            let data=null;
            if(request.method()!=='GET'){submissions.push({endpoint,action,data:request.postDataJSON()});data={id:100,status:'pending'};if(action==='oy')data={begeni:5,begenmeme:0,kullanici_oyu:'like'};}
            else if(endpoint==='auth.php')data=adminMode?{...user,rol:'admin',roles:['admin'],ad_soyad:'Local Admin'}:user;
            else if(endpoint==='universiteler.php')data=action==='fakulteler'?[{id:2,ad:'Faculty of Literature',universite_id:1}]:action==='bolumler'?[{id:3,ad:'English Literature',fakulte_id:2,universite_adi:'Local University'}]:[{id:1,ad:'Local University',sehir:'Local City'}];
            else if(endpoint==='peer.php'){
                data=action==='search'?wrap(url.searchParams.get('q')==='NoMatch'?[]:[mockCourse]):action==='course'?mockCourse:action==='experiences'?wrap([mockExp]):action==='resources'?wrap([resource]):action==='questions'?wrap([question]):action==='answers'?wrap([{id:7,body:'Compare the main themes.',author_name:'Local Contributor',helpful_count:3,my_vote:0}]):action==='mine'?wrap([{...mockExp,status:'pending',revision:1,course_id:11,context:'Mythology'}]):wrap([]);
            }else if(endpoint==='peer_community.php')data=action==='categories'?[{id:1,label_en:'Study strategies',label_tr:'Çalışma stratejileri'}]:action==='feed'?wrap([post]):wrap([{id:10,body:'Great strategy',author_name:'Local Student',created_at:'2024-10-05'}]);
            else if(endpoint==='peer_admin.php')data=action==='queue'?wrap([{...mockExp,status:'pending',revision:1,context:'Mythology'}]):action==='instructors'?wrap([{id:1,name:'Local Instructor'}]):action==='offerings'?wrap(mockCourse.offerings):wrap([]);
            else data=[];
            await route.fulfill({status:200,contentType:'application/json',body:JSON.stringify({basari:true,mesaj:'Mock OK',veri:data})});
        });
        await page.goto(origin+'/frontend/pages/peer.html');
        await page.getByRole('link',{name:'Mythology',exact:true}).waitFor();
        await page.locator('#search [name=q]').fill('NoMatch');await page.getByRole('button',{name:'Search',exact:true}).click();
        await page.getByText('No matching courses.').waitFor();
        await page.locator('#search [name=q]').fill('Mythology');await page.getByRole('button',{name:'Search',exact:true}).click();
        await page.getByRole('link',{name:'Mythology',exact:true}).waitFor();
        if(process.env.PEER_SCREENSHOTS)await page.screenshot({path:path.join(process.env.PEER_SCREENSHOTS,'peer-discover.png'),fullPage:true});
        await page.getByRole('link',{name:'Mythology',exact:true}).click();
        await page.getByRole('heading',{name:'Mythology',exact:true}).waitFor();await page.getByText('Self-reported completion').waitFor();
        if(process.env.PEER_SCREENSHOTS)await page.screenshot({path:path.join(process.env.PEER_SCREENSHOTS,'peer-course.png'),fullPage:true});
        const form=page.locator('#contribute form');
        await form.locator('[name=offering_id]').selectOption('21');
        for(const name of ['general_experience','exam_experience','recommended_resources','advice'])await form.locator('[name='+name+']').fill('Mock test '+name);
        await form.locator('[name=completed]').check();await form.getByRole('button',{name:'Submit experience'}).click();
        await page.getByText('Experience submitted for review.',{exact:false}).waitFor();
        assert.equal(submissions.find(x=>x.action==='experience').data.offering_id,21);
        assert.equal(submissions.find(x=>x.action==='experience').data.completed,true);
        await page.getByRole('tab',{name:'Resources'}).click();await page.getByRole('heading',{name:'Reading guide'}).waitFor();
        await page.getByRole('button',{name:'Like',exact:true}).click();await page.getByText('👍 5',{exact:true}).waitFor();
        await page.getByRole('tab',{name:'Questions & Answers'}).click();await page.getByRole('heading',{name:question.title}).waitFor();
        await page.getByRole('button',{name:'1 view answers'}).click();await page.getByText('Compare the main themes.').waitFor();
        await page.getByRole('link',{name:'Academic Community'}).click();await page.getByRole('heading',{name:post.title}).waitFor();
        await page.getByRole('button',{name:'1 comments'}).click();await page.getByText('Great strategy').waitFor();
        await page.getByRole('link',{name:'My Contributions'}).click();await page.getByText('Pending review',{exact:true}).waitFor();
        adminMode=true;await page.goto(origin+'/frontend/pages/peer-admin.html');await page.getByRole('button',{name:'Approve',exact:true}).waitFor();
        page.once('dialog',d=>d.accept());await page.getByRole('button',{name:'Approve',exact:true}).click();await page.getByText('Decision saved.').waitFor();
        assert.equal(submissions.find(x=>x.action==='review').data.type,'experience');
        adminMode=false;
        await page.setViewportSize({width:390,height:844});await page.goto(origin+'/frontend/pages/peer.html');await page.getByRole('link',{name:'Mythology',exact:true}).waitFor();
        const width=await page.evaluate(()=>document.documentElement.scrollWidth);assert.ok(width<=390,'Mobile overflow: '+width);
        if(process.env.PEER_SCREENSHOTS)await page.screenshot({path:path.join(process.env.PEER_SCREENSHOTS,'peer-mobile.png'),fullPage:true});
        assert.deepEqual(errors,[]);
        console.log('PASS mock Chromium: search/empty state, course, experience submission payload, resources/vote, Q&A, community/comments, own contributions, admin review payload, mobile width; no uncaught page errors.');
    }catch(e){console.error(e);process.exitCode=1;}finally{if(browser)await browser.close();server.close();}
})();
