/* Independent mentorship presentation helpers, using a fake DOM; not browser QA. */
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
class Mock{
  constructor(tag){this.tag=tag;this.children=[];this.options=[];this.handlers={};}
  append(...children){this.children.push(...children);}
  replaceChildren(...children){this.children=children;}
  add(o){this.options.push(o);}
  addEventListener(type,fn){this.handlers[type]=fn;}
  set textContent(t){this.text=String(t);}
  get textContent(){return this.text;}
}
const ctx=vm.createContext({ubDisplay:value=>String(value??''),currentLanguage:'en',URL,URLSearchParams,console,Option:function(text,value){this.text=text;this.value=String(value);},document:{createElement:t=>new Mock(t),getElementById:()=>null,addEventListener:()=>{}},safeHttpUrl:v=>{try{let u=new URL(v);return ['https:','http:'].includes(u.protocol)?u.href:'';}catch{return '';}}});
for(const file of ['peer-ui.js','mentorship-ui.js','mentorship.js','mentorship-admin.js'])vm.runInContext(fs.readFileSync(path.join(__dirname,'../../frontend/js',file),'utf8'),ctx);
const ev=x=>vm.runInContext(x,ctx);
assert.equal(ev('mentorState("active")'),'Active');
assert.equal(ev('mentorState("clarification_requested")'),'Clarification requested');
assert.equal(ev('mentorState("private")'),'Private');
assert.equal(ev('mentorState("shared")'),'Shared with cohort');
assert.equal(ev('categories.length'),6);
assert.equal(ev('categories.find(x=>x[0]==="internship")[2]'),'Internship preparation');
assert.equal(ev('safeLink("malicious","javascript:alert(1)")'),null);
ctx.card=new Mock('article');
ev('mentorCard(card,{name:"<script>alert(1)</script>", expertise:"AI",verification_status:"approved"})');
assert.equal(ctx.card.children[0].children[0].textContent,'<script>alert(1)</script>');
ctx.currentLanguage='tr';
assert.equal(ev('mentorState("active")'),'Aktif');
assert.equal(ev('mentorState("private")'),'Özel');
assert.match(ev('dateAfterMonths()'),/^\d{4}-\d{2}-\d{2}$/);
console.log('PASS: 11 mentorship presentation assertions (states, categories, safe links, literal rendering, bilingual status, date default).');
