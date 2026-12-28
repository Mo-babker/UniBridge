/* Pure/DOM-helper unit tests with an intentionally minimal fake DOM. No browser or backend claim. */
const assert=require('node:assert/strict'),vm=require('node:vm'),fs=require('node:fs'),path=require('node:path');
class MockElement{
    constructor(tag){this.tag=tag;this.children=[];this.options=[];this.value='';this.attributes={};this.handlers={};}
    append(...nodes){this.children.push(...nodes);}
    replaceChildren(...nodes){this.children=[...nodes];if(this.tag==='select'){this.options=[...nodes];this.value=nodes[0]?.value??'';}}
    add(o){this.options.push(o);}
    addEventListener(type,f){this.handlers[type]=f;}
    set textContent(t){this.text=String(t);}
    get textContent(){return this.text;}
}
const ctx=vm.createContext({ubDisplay:value=>String(value??''),currentLanguage:'en',URL,URLSearchParams,console,Option:function(text,value){this.text=text;this.value=String(value);},document:{createElement:t=>new MockElement(t),getElementById:()=>null},safeHttpUrl:v=>{try{const u=new URL(v);return ['https:','http:'].includes(u.protocol)?u.href:'';}catch{return '';}}});
vm.runInContext(fs.readFileSync(path.join(__dirname,'../../frontend/js/peer-ui.js'),'utf8'),ctx);
const ev=code=>vm.runInContext(code,ctx);
assert.equal(ev('L("Türkçe","English")'),'English');
assert.equal(ev('termLabel({academic_year:2024,semester:"fall"})'),'2024–2025 · Fall');
assert.equal(ev('stateLabel("pending")'),'Pending review');
assert.equal(ev('typeLabel("document")'),'Document / PDF');
assert.equal(ev('safeLink("test","javascript:alert(1)")'),null);
assert.equal(ev('safeLink("test","https://example.test").rel'),'noopener noreferrer');
assert.equal(ev('E("p","","<img src=x onerror=1>").textContent'),'<img src=x onerror=1>');
ctx.uni=new MockElement('select');ctx.fac=new MockElement('select');ctx.dep=new MockElement('select');
ctx.catalog={unis:[{id:1,ad:'U1'},{id:2,ad:'U2'}],facs:[{id:11,universite_id:1,ad:'F1'},{id:22,universite_id:2,ad:'F2'}],depts:[{id:111,fakulte_id:11,ad:'Literature'},{id:222,fakulte_id:22,ad:'Software Engineering'}]};
ev('hierarchy(catalog,uni,fac,dep)');assert.equal(ctx.dep.options.length,3);
ctx.uni.value='1';ctx.uni.handlers.change();assert.equal(ctx.fac.options.length,2);assert.equal(ctx.dep.options.length,2);assert.equal(ctx.dep.options[1].text,'Literature');
ctx.uni.value='2';ctx.uni.handlers.change();assert.equal(ctx.dep.options[1].text,'Software Engineering');
console.log('PASS: 12 pure/DOM helper assertions (translation, term labels, statuses, safe links, literal text rendering, hierarchy filters).');
