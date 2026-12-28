/* Fake-DOM tests for presentation helpers. No browser runtime claim. */
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
class Mock {
  constructor(tag){this.tag=tag;this.children=[];this.options=[];this.handlers={};}
  append(...children){this.children.push(...children);}
  replaceChildren(...children){this.children=children;}
  add(o){this.options.push(o);}
  addEventListener(type,fn){this.handlers[type]=fn;}
  set textContent(t){this.text=String(t);}
  get textContent(){return this.text;}
}
const ctx=vm.createContext({ubDisplay:value=>String(value??''),currentLanguage:'en',URL,URLSearchParams,console,Option:function(text,value){this.text=text;this.value=String(value);},document:{createElement:t=>new Mock(t),getElementById:()=>null,addEventListener:()=>{}},safeHttpUrl:v=>{try{let u=new URL(v);return ['https:','http:'].includes(u.protocol)&&!u.username&&!u.password?u.href:'';}catch{return '';}}});
for(const file of ['peer-ui.js','mentorship-ui.js','industry-ui.js','industry.js','industry-admin.js'])vm.runInContext(fs.readFileSync(path.join(__dirname,'../../frontend/js',file),'utf8'),ctx);
const ev=x=>vm.runInContext(x,ctx);
assert.equal(ev('iState("approved")'),'Approved');
assert.equal(ev('iState("withdrawn")'),'Withdrawn');
assert.equal(ev('iInitials("Local Company")'),'LC');
assert.equal(ev('iInitials("")'),'?');
assert.equal(ev('iProfileFields().length'),8);
assert.equal(ev('safeHttpUrl("javascript:alert(1)")'),'');
ctx.parent=new Mock('div');
ev('iCompanyCard(parent,{name:"<script>alert(1)</script>",industry:"Tech",website:"javascript:alert(1)",logo_url:"javascript:alert(1)",description:"<b>literal</b>"})');
const card=ctx.parent.children[0];
assert.equal(card.children[0].children[1].children[0].textContent,'<script>alert(1)</script>');
assert.equal(card.children[2].textContent,'<b>literal</b>');
assert.equal(card.children.at(-1).children.length,0);
ctx.parent=new Mock('div');ev('iCapacityStats(parent,{offered_capacity:6,reserved_capacity:2,remaining_capacity:4})');
assert.equal(ctx.parent.children[0].children[2].children[0].textContent,'4');
ctx.currentLanguage='tr';assert.equal(ev('iState("approved")'),'Onaylandı');
assert.equal(ev('iState("suspended")'),'Askıda');
console.log('PASS: 12 industry presentation assertions (status language, initials, fields, safe links, literal output, capacity).');
