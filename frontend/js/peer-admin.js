let adminCatalog=null,selectedCourse=null,queueGeneration=0;
function adminSummary(item,type){
    const body=E('div','peer-details');
    const map={experience:[['general_experience',L('Genel deneyim','General experience')],['exam_experience',L('Sınav deneyimi','Exam experience')],['recommended_resources',L('Kaynaklar','Resources')],['advice',L('Tavsiye','Advice')],['topics',L('Konular','Topics')],['common_mistakes',L('Sık hatalar','Common mistakes')],['preparation_hours',L('Hazırlık saati','Preparation hours')],['additional_comments',L('Ek bilgiler','Additional comments')]],
    resource:[['description',L('Açıklama','Description')],['link',L('Bağlantı','Link')]],description:[['description',L('Açıklama','Description')]],
    question:[['body',L('Soru','Question')]],answer:[['body',L('Yanıt','Answer')]],post:[['body',L('Gönderi','Post')],['link',L('Bağlantı','Link')]],comment:[['body',L('Yorum','Comment')]]};
    for(const [k,text] of map[type]||[])appendBody(body,text,item[k]);return body;
}
async function loadQueue(page=1){
    const type=$('queue-type').value,gen=++queueGeneration,out=$('queue');busy(out);
    try{
        const r=await api('/peer_admin.php?islem='+(type==='reports'?'reports':'queue&type='+type)+'&sayfa='+page);if(gen!==queueGeneration)return;
        out.replaceChildren();if(!r.items.length)empty(out,L('İnceleme bekleyen kayıt yok.','Nothing waiting for review.'));
        for(const x of r.items){
            const c=E('article','peer-card');const row=E('div','peer-row');
            if(type==='reports'){
                c.append(pill(typeLabel(x.target_type)),E('h3','',x.target?.title||x.target_type+' #'+x.target_id),E('p','peer-meta',x.reporter_name+' · '+x.reason),E('p','peer-body',x.details||''));
                if(x.target)c.append(adminSummary(x.target,x.target_type));else c.append(E('p','peer-note',L('İçerik artık mevcut değil.','Target is no longer available.')));
                for(const [decision,text,cls] of [['dismiss',L('Reddet','Dismiss'),'peer-btn'],['hide',L('İçeriği gizle','Hide content'),'peer-btn danger']])row.append(B(text,async()=>{
                    if(!confirm(L('Bildirim kararını kaydet?','Save report decision?')))return;
                    try{await api('/peer_admin.php?islem=report_review','PUT',{id:x.id,decision});status(L('Karar kaydedildi.','Decision saved.'));loadQueue(page);}catch(e){status(e.message,true);}
                },cls));
            }else{
                c.append(pill(typeLabel(type)),E('h3','',x.title||x.context||typeLabel(type)),E('p','peer-meta',[x.author_name,x.context,x.instructor_name,x.academic_year?termLabel(x):''].filter(Boolean).join(' · ')),adminSummary(x,type));
                let verify;
                if(type==='experience'){
                    c.append(E('p','peer-meta',L('Zorluk ','Difficulty ')+x.difficulty+'/5'));
                    const label=E('label','peer-row');verify=E('input');verify.type='checkbox';label.append(verify,document.createTextNode(L('Ders tamamlamasını bağımsız olarak doğruladım.','I independently verified course completion.')));c.append(label);
                }
                for(const [state,text,cls] of [['approved',L('Onayla','Approve'),'peer-btn primary'],['rejected',L('Reddet','Reject'),'peer-btn danger']])row.append(B(text,async()=>{
                    if(!confirm(L('İnceleme kararını kaydet?','Save review decision?')))return;
                    try{await api('/peer_admin.php?islem=review','PUT',{type,id:x.id,revision:x.revision,status:state,completion_verified:!!verify?.checked});status(L('Karar kaydedildi.','Decision saved.'));loadQueue(page);}catch(e){status(e.message,true);}
                },cls));
            }
            c.append(row);out.append(c);
        }pager($('queue-pager'),r,loadQueue);
    }catch(e){if(gen===queueGeneration){empty(out,e.message);status(e.message,true);}}
}
function instructorForm(){
    const wrap=$('instructor-admin');wrap.replaceChildren();
    if(!selectedCourse){wrap.append(E('p','peer-note',L('Önce bir ders seçin.','Select a course first.')));return;}
    const form=E('form','peer-form');form.append(E('p','peer-meta',selectedCourse.university_name),field('name',L('Öğretim elemanının adı','Instructor name'),'text',{required:true,maxLength:200}));
    const b=E('button','peer-btn primary',L('Öğretim elemanı ekle','Add instructor'));b.type='submit';form.append(b);wrap.append(form);
    form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer_admin.php?islem=instructors','POST',{university_id:selectedCourse.university_id,name:val(form,'name')});form.reset();status(L('Öğretim elemanı eklendi.','Instructor added.'));await offeringForm();});};
}
async function offeringForm(){
    const target=$('offering-admin');target.replaceChildren();
    if(!selectedCourse)return;
    try{
        let data=await api('/peer_admin.php?islem=instructors&university_id='+selectedCourse.university_id);let instructors=data.items;
        while(data.has_more&&data.page<100){data=await api('/peer_admin.php?islem=instructors&university_id='+selectedCourse.university_id+'&sayfa='+(data.page+1));instructors=instructors.concat(data.items);}
        const form=E('form','peer-form');form.append(E('h3','',L('Ders dönemi oluştur','Create course offering')),field('instructor_id',L('Öğretim elemanı','Instructor'),'select',{required:true,options:[{value:'',text:L('Seçin','Select')},...instructors.map(i=>({value:String(i.id),text:i.name+' (#'+i.id+')'}))]}),field('academic_year',L('Akademik yıl başlangıcı','Academic year start'),'number',{required:true,min:1900,max:new Date().getFullYear()+1,value:new Date().getFullYear()}),field('semester',L('Dönem','Semester'),'select',{options:[{value:'fall',text:L('Güz','Fall')},{value:'spring',text:L('Bahar','Spring')},{value:'summer',text:L('Yaz','Summer')}]}));
        const b=E('button','peer-btn primary',L('Dönem ekle','Add offering'));b.type='submit';form.append(b);target.append(form);
        form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer_admin.php?islem=offerings','POST',{course_id:selectedCourse.id,instructor_id:Number(val(form,'instructor_id')),academic_year:Number(val(form,'academic_year')),semester:val(form,'semester')});status(L('Ders dönemi eklendi.','Course offering added.'));await showOfferings();});};
        const rename=B(L('Öğretim elemanını düzenle','Edit selected instructor'),async()=>{
            const id=val(form,'instructor_id');
            if(!id)return status(L('Öğretim elemanı seçin','Select an instructor'),true);
            const name=prompt(L('Ad','Name'),instructors.find(x=>String(x.id)===id)?.name)?.trim();
            if(!name)return;
            try{await api('/catalog_edit.php','PUT',{type:'instructor',id,name});await offeringForm();}
            catch(err){status(err.message,true);}
        });
        target.append(rename);
        await showOfferings();
    }catch(e){status(e.message,true);}
}
async function showOfferings(){
    const out=$('offering-list');if(!out||!selectedCourse)return;
    try{
        let result=await api('/peer_admin.php?islem=offerings&course_id='+selectedCourse.id);
        out.replaceChildren(E('h3','',selectedCourse.name));
        if(!result.items.length)out.append(E('p','peer-note',L('Dönem bulunamadı.','No offerings recorded.')));
        else result.items.forEach(o=>out.append(E('p','peer-body',o.instructor_name+' · '+termLabel(o))));
    }catch(e){status(e.message,true);}
}
function buildCatalogAdmin(){
    const target=$('catalog-admin');const form=E('form','peer-form');
    form.append(field('q',L('Ders adı veya kodu','Course name or code'),'search',{maxLength:150}),field('university_id',L('Üniversite','University'),'select'));
    const b=E('button','peer-btn primary',L('Dersleri ara','Search courses'));b.type='submit';form.append(b);target.append(form);
    selectItems(form.elements.university_id,adminCatalog.unis,L('Tümü','All'));
    const results=E('div','peer-stack'),pages=E('div'),offer=E('div','peer-details');offer.id='offering-list';target.append(results,pages,offer);
    async function load(page=1){
        busy(results);const p=params(form);p.set('islem','search');p.set('sayfa',page);
        try{const r=await api('/peer.php?'+p.toString());results.replaceChildren();if(!r.items.length)empty(results,L('Onaylı ders bulunamadı.','No approved course found.'));
            r.items.forEach(c=>{const button=B(c.code+' · '+c.name+' — '+c.university_name,async()=>{selectedCourse=c;instructorForm();await offeringForm();});results.append(button);});pager(pages,r,load);
        }catch(e){empty(results,e.message);}
    }
    form.onsubmit=e=>{e.preventDefault();load();};load();
}
document.addEventListener('DOMContentLoaded',async()=>{
    const me=await initPeer();if(!me||me.role!=='admin'){location.href='giris.html';return;}
    try{adminCatalog=await academicCatalog();buildCatalogAdmin();instructorForm();if(new URLSearchParams(location.search).get('queue')==='resource')$('queue-type').value='resource';$('queue-type').onchange=()=>loadQueue();await loadQueue();}
    catch(e){status(e.message,true);}
});
