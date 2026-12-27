/* Shared safe DOM and API helpers used exclusively by the peer knowledge pages. */
const $ = id => document.getElementById(id);
const L = (tr,en) => currentLanguage==='en'?en:tr;
let peerUser=null;
function E(tag,cls='',value) {
    const e=document.createElement(tag);if(cls)e.className=cls;if(value!==undefined)e.textContent=String(value??'');return e;
}
function A(text,href,cls='peer-link') {const e=E('a',cls,text);e.href=href;return e;}
function B(text,callback,cls='peer-btn') {const b=E('button',cls,text);b.type='button';b.addEventListener('click',callback);return b;}
function label(tr,en){return L(tr,en);}
function field(name,caption,type='text',opts={}){
    const wrap=E('label','peer-label',caption);let input=E(type==='textarea'?'textarea':type==='select'?'select':'input','peer-input');
    input.name=name;if(!['textarea','select'].includes(type))input.type=type;
    for(const [key,value] of Object.entries(opts)) { if(key==='options'){for(const o of value)input.add(new Option(o.text,o.value));}else if(key==='value'){input.value=value??'';}else input[key]=value; }
    wrap.append(input);return wrap;
}
function val(form,name){return form.elements.namedItem(name)?.value??'';}
function status(message,error=false){const out=$('peer-message');if(out){out.textContent=message;out.dataset.error=String(error);if(error)out.scrollIntoView({block:'nearest'});}}
function empty(node,text=L('Henüz içerik yok.','No content yet.')){node.replaceChildren(E('div','peer-empty',text));}
function busy(node){node.replaceChildren(E('div','peer-empty',L('Yükleniyor…','Loading…')));}
function pill(text,which=''){return E('span','peer-pill '+which,text);}
function stateLabel(value){return ({pending:L('İnceleme bekliyor','Pending review'),approved:L('Onaylandı','Approved'),rejected:L('Reddedildi','Rejected'),hidden:L('Gizlendi','Hidden')})[value]||value;}
function typeLabel(value){return ({
    experience:L('Deneyim','Experience'),resource:L('Kaynak','Resource'),description:L('Ders açıklaması','Course description'),question:L('Soru','Question'),answer:L('Yanıt','Answer'),post:L('Gönderi','Post'),comment:L('Yorum','Comment'),
    video:L('Video','Video'),article:L('Makale','Article'),website:L('Web sitesi','Website'),document:L('Belge / PDF','Document / PDF'),exercise:L('Alıştırma','Exercise'),other:L('Diğer','Other')
})[value]||value;}
function termLabel(row){return row.academic_year+'–'+(Number(row.academic_year)+1)+' · '+({fall:L('Güz','Fall'),spring:L('Bahar','Spring'),summer:L('Yaz','Summer')})[row.semester];}
function number(value){return Number(value||0).toLocaleString(currentLanguage==='en'?'en-US':'tr-TR');}
function student(){return !!peerUser?.roles?.includes('student');}
async function api(path,action='GET',data=null){
    const r=await apiIstegi(path,action,data);
    if(!r.basari)throw new Error(r.mesaj||L('İstek başarısız.','Request failed.'));
    return r.veri;
}
async function submit(form,fn) {
    const button=form.querySelector('[type=submit]');if(button)button.disabled=true;
    try{await fn();}catch(e){status(e.message,true);}finally{if(button)button.disabled=false;}
}
function params(form){
    const p=new URLSearchParams();for(const [k,v] of new FormData(form).entries())if(String(v).trim())p.set(k,v);return p;
}
function pager(container,data,load){
    container.replaceChildren();
    const p=E('div','peer-pager');
    const prev=B(L('Önceki','Previous'),()=>load(data.page-1));prev.disabled=data.page<=1;
    const next=B(L('Sonraki','Next'),()=>load(data.page+1));next.disabled=!data.has_more;
    p.append(prev,E('span','',L('Sayfa ','Page ')+data.page),next);container.append(p);
}
function safeLink(label,url){const link=safeHttpUrl(url);if(!link)return null;const a=A(label,link);a.target='_blank';a.rel='noopener noreferrer';return a;}
function requireStudent(){if(student())return true;status(L('Katkıda bulunmak için öğrenci hesabıyla giriş yapın.','Sign in with a student account to contribute.'),true);return false;}
function authLink(){return 'giris.html?returnUrl='+encodeURIComponent(location.href);}
async function initPeer(){
    peerUser=await refreshCurrentUser();
    const account=$('peer-account');
    if(account){account.textContent=peerUser?peerUser.name:L('Giriş yap','Sign in');account.href=peerUser?(peerUser.role==='admin'?'admin.html':'ogrenci.html'):authLink();}
    // Persist language through the existing shared dictionary, then re-render dynamic labels.
    document.querySelectorAll('.lang-btn').forEach(b=>b.addEventListener('click',()=>location.reload()));
    const name=document.body.dataset.pageTitle;if(name)document.title='UniBridge | '+name;
    window.peerReady=true;
    return peerUser;
}
async function academicCatalog(){
    const [unis,facs,depts]=await Promise.all([api('/universiteler.php'),api('/universiteler.php?islem=fakulteler'),api('/universiteler.php?islem=bolumler')]);
    return {unis,facs,depts};
}
function selectItems(select,items,caption,getLabel=x=>x.ad){
    const previous=select.value;select.replaceChildren(new Option(caption,''));
    items.forEach(x=>select.add(new Option(getLabel(x),String(x.id))));
    if([...select.options].some(x=>x.value===previous))select.value=previous;
}
function hierarchy(catalog,uni,faculty,department,all=L('Tümü','All')){
    selectItems(uni,catalog.unis,all);
    const update=()=>{
        if(faculty)selectItems(faculty,catalog.facs.filter(f=>!uni.value||String(f.universite_id)===uni.value),all);
        const eligible=catalog.facs.filter(f=>!uni.value||String(f.universite_id)===uni.value).map(f=>String(f.id));
        if(department)selectItems(department,catalog.depts.filter(d=>(!uni.value||eligible.includes(String(d.fakulte_id)))&&(!faculty?.value||String(d.fakulte_id)===faculty.value)),all,d=>uni.value?d.ad:[d.universite_adi,d.ad].filter(Boolean).join(' / '));
    };
    uni.addEventListener('change',()=>{if(faculty)faculty.value='';if(department)department.value='';update();});
    faculty?.addEventListener('change',()=>{if(department)department.value='';update();});
    update();return update;
}
function reportButton(type,id){
    return B(L('Bildir','Report'),()=>openReport(type,id),'peer-btn');
}
function openReport(type,id){
    if(!requireStudent())return;
    let dialog=$('peer-report-dialog');
    if(!dialog){
        dialog=E('dialog','peer-dialog');dialog.id='peer-report-dialog';
        const form=E('form','peer-form');form.append(E('h2','',L('İçeriği bildir','Report content')));
        form.append(field('reason',L('Neden','Reason'),'select',{required:true,options:[
            {value:'abuse',text:L('Kötüye kullanım','Abuse')},{value:'misinformation',text:L('Yanlış bilgi','Misinformation')},{value:'broken_link',text:L('Bozuk bağlantı','Broken link')},{value:'privacy',text:L('Gizlilik','Privacy')},{value:'spam',text:'Spam'},{value:'other',text:L('Diğer','Other')}
        ]}),field('details',L('Ayrıntılar (isteğe bağlı)','Details (optional)'),'textarea',{maxLength:1000}));
        const btn=E('button','peer-btn primary',L('Gönder','Submit'));btn.type='submit';
        const row=E('div','peer-row');row.append(btn,B(L('İptal','Cancel'),()=>dialog.close()));form.append(row);dialog.append(form);document.body.append(dialog);
    }
    const form=dialog.querySelector('form');form.reset();form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{
        await api('/peer.php?islem=report','POST',{target_type:type,target_id:id,reason:val(form,'reason'),details:val(form,'details')});dialog.close();status(L('Bildirim alındı.','Report received.'));
    });};dialog.showModal();
}
function appendBody(parent,heading,text){if(text===null||text===undefined||text==='')return;parent.append(E('h4','',heading),E('p','peer-body',text));}
