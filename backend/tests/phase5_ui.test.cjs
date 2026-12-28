/* Shared shell and dashboard/search unit tests with a fake DOM, not a rendered browser. */
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
class Element{
 constructor(tag){this.tag=tag;this.children=[];this.dataset={};}
 append(...nodes){this.children.push(...nodes);}
 replaceChildren(...nodes){this.children=nodes;}
 setAttribute(k,v){this[k]=v;}
 set textContent(v){this.text=String(v);}
 get textContent(){return (this.text||'')+this.children.map(x=>x.textContent||'').join('');}
}
const root=new Element('main'), elements={'workspace-root':root,'ub-page-status':new Element('p')};
const user={name:'Test <script>',role:'ogrenci'};
const ctx=vm.createContext({ubDisplay:value=>String(value??''),currentLanguage:'en',URL,URLSearchParams,location:{href:'http://localhost/frontend/pages/dashboard.html'},getBasePath:()=> '../',document:{createElement:t=>new Element(t),getElementById:k=>elements[k]||null,addEventListener:()=>{}},refreshCurrentUser:async()=>user,apiIstegi:async()=>({basari:true,veri:{unread:2,peer:{experiences:4,questions:2,posts:1},industry:{companies:0,representative_invites:1,mentor_invites:0}}})});
for(const f of ['shell.js','workspace.js','search.js'])vm.runInContext(fs.readFileSync(path.join(__dirname,'../../frontend/js',f),'utf8'),ctx);
const ev=code=>vm.runInContext(code,ctx);
(async()=>{
 assert.equal(ev('ubSafeId(42)'),'42');
 assert.equal(ev('ubSafeId("7&admin=true")'),'');
 assert.equal(ev('ubSafeId(2147483648)'),'');
 assert.equal(ev('ubSafeNotificationId("9223372036854775807")'),'9223372036854775807');
 assert.equal(ev('ubSafeNotificationId("9223372036854775808")'),'');
 assert.equal(ev('ubNotificationRoute({event_type:"mentorship_answer",payload:{question_id:42}})'),'../pages/mentorship-question.html?id=42');
 assert.equal(ev('ubNotificationRoute({event_type:"peer_question_answered",payload:{course_id:12}})'),'../pages/peer-course.html?id=12&section=questions');
 assert.equal(ev('ubNotificationRoute({event_type:"peer_post_commented",payload:{post_id:3}})'),'../pages/peer-community.html?post_id=3');
 assert.equal(ev('ubNotificationRoute({event_type:"industry_mentor_invited",payload:{company_id:"javascript:alert(1)"}})'),'../pages/company-dashboard.html');
 assert.equal(ev('ubNotificationRoute({event_type:"unknown",payload:{url:"https://evil.test"}})'),'../pages/dashboard.html');
 assert.equal(ev('ubNotifyText({event_type:"mentorship_answer"})'),'Your mentor answered.');
 assert.equal(ev('currentLanguage="tr";ubNotifyText({event_type:"mentorship_answer"})'),'Mentorunuz yanıt verdi.');
 ev('currentLanguage="en"');
 assert.equal(ev('ubNum(null)'),'—');
 await ev('workspace()');
 assert.ok(root.textContent.includes('Welcome, Test <script>'));
 assert.ok(root.textContent.includes('Professional Mentorship'));
 assert.ok(root.textContent.includes('Enrollment requires'));
 assert.ok(!root.textContent.includes('Academic Administration'));
 user.role='admin';await ev('workspace()');
 assert.ok(root.textContent.includes('Academic Administration'));
 assert.ok(!root.textContent.includes('Enrollment requires'));
 const result=new Element('div');ctx.result=result;
 ev('searchCard(result,"community",{id:9,title:"<img src=x>",body:"Example"})');
 assert.ok(result.textContent.includes('<img src=x>'));
 assert.equal(result.children[0].children.at(-1).href,'../pages/peer-community.html?post_id=9');
 console.log('PASS: 21 Phase 5 fake-DOM assertions (safe links, notification IDs/routing, translation, role dashboard, search results).');
})().catch(e=>{console.error(e);process.exitCode=1;});
