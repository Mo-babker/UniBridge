const courseId=Number(new URLSearchParams(location.search).get('id'));
let course=null, section='experiences', courseGeneration=0;
const labels={experiences:()=>L('Öğrenci deneyimleri','Student experiences'),resources:()=>L('Öğrenme kaynakları','Learning resources'),questions:()=>L('Sorular ve yanıtlar','Questions & answers')};
function showCourseHeader(){
    const header=$('course-header');header.replaceChildren(E('p','peer-meta',[course.university_name,course.faculty_name,course.department_name].join(' / ')),E('h1','peer-title',course.name),E('p','peer-meta',course.code+' · '+L('Düzey ','Level ')+course.academic_level+' · '+(course.classification==='zorunlu'?L('Zorunlu','Required'):L('Seçmeli','Elective'))));
    if(course.description)header.append(E('p','peer-body',course.description));
    const stats=$('course-stats');stats.replaceChildren();
    for(const [count,text] of [[course.experience_count,L('Deneyim','Experiences')],[course.contributor_count,L('Katkıda bulunan','Contributors')],[course.resource_count,L('Kaynaklar','Resources')],[course.question_count,L('Sorular','Questions')]]){
        const cell=E('div','peer-stat');cell.append(E('strong','',number(count)),E('span','',text));stats.append(cell);
    }
}
function offeringOptions(includeAll=true){
    const items=course.offerings.map(o=>({value:String(o.id),text:o.instructor_name+' · '+termLabel(o)}));
    return includeAll?[{value:'',text:L('Tüm dönemler','All terms')},...items]:[{value:'',text:L('Ders dönemini seçin','Choose an offering')},...items];
}
function experienceCard(x){
    const c=E('article','peer-card');const top=E('div','peer-row');
    top.append(pill(termLabel(x)),pill(x.completion_verified==1?L('Tamamlama doğrulandı','Completion verified'):L('Öğrenci beyanı','Self-reported completion')));
    c.append(top,E('h3','',x.instructor_name),E('p','peer-meta',x.author_name+' · '+L('Zorluk ','Difficulty ')+x.difficulty+'/5'),E('p','peer-body',x.general_experience));
    const details=E('details','peer-details');details.append(E('summary','',L('Sınav ve çalışma önerileri','Exam and study guidance')));
    for(const [key,title] of [['exam_experience',L('Sınav deneyimi','Exam experience')],['recommended_resources',L('Önerilen kaynaklar','Recommended resources')],['advice',L('Gelecek öğrencilere tavsiye','Advice for future students')],['topics',L('Önemli konular','Topics to focus on')],['common_mistakes',L('Sık hatalar','Common mistakes')],['preparation_hours',L('Hazırlık saati','Preparation hours')],['additional_comments',L('Ek yorumlar','Additional comments')]])appendBody(details,title,x[key]);
    c.append(details);if(student())c.append(reportButton('experience',x.id));return c;
}
function resourceCard(r){
    const c=E('article','peer-card');c.append(pill(typeLabel(r.kind)),E('h3','',r.title));
    if(r.description)c.append(E('p','peer-body',r.description));
    c.append(E('p','peer-meta',r.author_name||L('Eski kaynak','Legacy resource')));
    const row=E('div','peer-row'),link=safeLink(L('Kaynağı aç ↗','Open resource ↗'),r.link);
    if(link){link.className='peer-btn primary';row.append(link);}else row.append(E('span','peer-meta',L('Bağlantı geçersiz.','Invalid link.')));
    const like=B('👍 '+number(r.likes),()=>vote('like'));
    const dislike=B('👎 '+number(r.dislikes),()=>vote('dislike'));
    like.setAttribute('aria-label',L('Beğen','Like'));dislike.setAttribute('aria-label',L('Beğenme','Dislike'));
    function state(v){like.setAttribute('aria-pressed',String(v==='like'));dislike.setAttribute('aria-pressed',String(v==='dislike'));like.classList.toggle('primary',v==='like');dislike.classList.toggle('primary',v==='dislike');}
    state(r.my_vote);
    async function vote(type){
        if(!requireStudent())return;like.disabled=dislike.disabled=true;
        try{const v=await api('/kaynaklar.php?islem=oy&id='+r.id,'POST',{oy_turu:type});like.textContent='👍 '+number(v.begeni);dislike.textContent='👎 '+number(v.begenmeme);state(v.kullanici_oyu);}
        catch(e){status(e.message,true);}finally{like.disabled=dislike.disabled=false;}
    }
    row.append(like,dislike);if(student())row.append(reportButton('resource',r.id));c.append(row);return c;
}
function answerCard(a){
    const c=E('article','peer-card');c.append(E('p','peer-meta',a.author_name),E('p','peer-body',a.body));
    const row=E('div','peer-row');
    const helpful=B(L('Faydalı ','Helpful ')+number(a.helpful_count),async()=>{
        if(!requireStudent())return;helpful.disabled=true;
        try{const v=await api('/peer.php?islem=helpful','POST',{answer_id:a.id});helpful.textContent=L('Faydalı ','Helpful ')+number(v.count);helpful.classList.toggle('primary',v.active);helpful.setAttribute('aria-pressed',String(v.active));}
        catch(e){status(e.message,true);}finally{helpful.disabled=false;}
    });
    helpful.classList.toggle('primary',Number(a.my_vote)===1);helpful.setAttribute('aria-pressed',String(Number(a.my_vote)===1));
    row.append(helpful);if(student())row.append(reportButton('answer',a.id));c.append(row);return c;
}
function questionCard(q){
    const c=E('article','peer-card');c.append(E('h3','',q.title),E('p','peer-meta',q.author_name+' · '+q.created_at),E('p','peer-body',q.body));
    const row=E('div','peer-row'),expand=B(number(q.answer_count)+' '+L('yanıtı gör','view answers'),()=>{
        const opening=detail.hidden;detail.hidden=!opening;expand.setAttribute('aria-expanded',String(opening));if(opening&&!detail.dataset.loaded)loadAnswers(1);
    });
    expand.setAttribute('aria-expanded','false');row.append(expand);if(student())row.append(reportButton('question',q.id));c.append(row);
    const detail=E('div','peer-details');detail.hidden=true;
    const list=E('div','peer-stack'),pages=E('div');detail.append(list,pages);
    async function loadAnswers(page){
        busy(list);
        try{const data=await api('/peer.php?islem=answers&question_id='+q.id+'&sayfa='+page);list.replaceChildren();if(!data.items.length)empty(list,L('Henüz onaylı yanıt yok.','No approved answers yet.'));else data.items.forEach(a=>list.append(answerCard(a)));pager(pages,data,loadAnswers);detail.dataset.loaded='true';}catch(e){empty(list,e.message);}
    }
    if(student()&&course.can_answer){
        const form=E('form','peer-form');form.append(field('body',L('Yanıtınız','Your answer'),'textarea',{required:true,maxLength:5000}));
        const send=E('button','peer-btn primary',L('Yanıt gönder','Submit answer'));send.type='submit';form.append(send);form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer.php?islem=answer','POST',{question_id:q.id,body:val(form,'body')});form.reset();status(L('Yanıt incelemeye gönderildi.','Answer submitted for review.'));});};detail.append(form);
    }else if(student())detail.append(E('p','peer-note',L('Yanıt vermek için bu dersten önce onaylı bir deneyiminiz olmalı.','To answer, you first need an approved experience for this course.')));
    c.append(detail);return c;
}
function addSubmit(form,text){const b=E('button','peer-btn primary',text);b.type='submit';form.append(b);}
function experienceFields(form,existing={}){
    if(!existing.offering_id)form.append(field('offering_id',L('Öğretim elemanı ve dönem','Instructor and term'),'select',{required:true,options:offeringOptions(false)}));
    form.append(field('difficulty',L('Zorluk (1–5)','Difficulty (1–5)'),'select',{required:true,options:[1,2,3,4,5].map(i=>({value:String(i),text:String(i)})),value:existing.difficulty||3}));
    for(const [key,text] of [['general_experience',L('Genel ders deneyimi','General course experience')],['exam_experience',L('Sınav deneyimi','Exam experience')],['recommended_resources',L('Önerilen kaynaklar','Recommended study resources')],['advice',L('Gelecek öğrencilere öneri','Advice for future students')]])form.append(field(key,text,'textarea',{required:true,maxLength:3500,value:existing[key]}));
    const more=E('details','peer-details');more.append(E('summary','',L('Ek bilgiler (isteğe bağlı)','Optional details')));
    for(const [key,text] of [['topics',L('Önemli konular','Topics to focus on')],['common_mistakes',L('Sık hatalar','Common mistakes')],['additional_comments',L('Ek yorumlar','Additional comments')]])more.append(field(key,text,'textarea',{maxLength:2000,value:existing[key]}));
    more.append(field('preparation_hours',L('Hazırlık saati','Preparation hours'),'number',{min:0,max:1000,value:existing.preparation_hours}));form.append(more);
    const check=E('label','peer-check');const input=E('input');input.type='checkbox';input.name='completed';input.required=true;check.append(input,document.createTextNode(L('Bu dersi seçili dönemde tamamladığımı beyan ediyorum.','I confirm that I completed this course in the selected term.')));form.append(check);
}
function experienceData(form){
    const data={offering_id:Number(val(form,'offering_id')),difficulty:Number(val(form,'difficulty')),completed:form.elements.completed.checked};
    for(const key of ['general_experience','exam_experience','recommended_resources','advice','topics','common_mistakes','additional_comments'])data[key]=val(form,key);
    data.preparation_hours=val(form,'preparation_hours')===''?null:Number(val(form,'preparation_hours'));return data;
}
function contributeForm(){
    const out=$('contribute');out.replaceChildren();$('contribute-title').textContent=({experiences:L('Deneyimini paylaş','Share your experience'),resources:L('Kaynak öner','Recommend a resource'),questions:L('Soru sor','Ask a question')})[section];
    if(!student()){out.append(E('p','peer-note',L('Katkıda bulunmak için öğrenci hesabıyla giriş yapın.','Sign in with a student account to contribute.')),A(L('Giriş yap','Sign in'),authLink(),'peer-btn primary'));return;}
    const form=E('form','peer-form');
    if(section==='experiences'){
        if(!course.offerings.length){out.append(E('p','peer-note',L('Henüz öğretim elemanı ve dönem eklenmedi. Yöneticinizden ders dönemi eklemesini isteyin.','No instructor or term is recorded yet. Ask an administrator to add a course offering.')));return;}
        experienceFields(form);addSubmit(form,L('Deneyimi gönder','Submit experience'));
        form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer.php?islem=experience','POST',experienceData(form));form.reset();status(L('Deneyiminiz incelemeye gönderildi. Katkılarım’dan takip edin.','Experience submitted for review. Track it in My Contributions.'));});};
    }else if(section==='resources'){
        form.append(field('kind',L('Kaynak türü','Resource type'),'select',{options:['video','article','website','document','exercise','other'].map(v=>({value:v,text:typeLabel(v)}))}),field('title',L('Başlık','Title'),'text',{required:true,maxLength:200}),field('url',L('Bağlantı (HTTP/S)','Link (HTTP/S)'),'url',{required:true,maxLength:2000}),field('description',L('Bu kaynak neden yararlı?','Why is this resource useful?'),'textarea',{required:true,maxLength:3500}));
        addSubmit(form,L('Kaynak gönder','Submit resource'));form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer.php?islem=resource','POST',{course_id:courseId,kind:val(form,'kind'),title:val(form,'title'),url:val(form,'url'),description:val(form,'description')});form.reset();status(L('Kaynak incelemeye gönderildi.','Resource submitted for review.'));});};
    }else{
        form.append(field('title',L('Soru başlığı','Question title'),'text',{required:true,maxLength:180}),field('body',L('Sorunuz','Your question'),'textarea',{required:true,maxLength:5000}));
        addSubmit(form,L('Soru gönder','Submit question'));form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer.php?islem=question','POST',{course_id:courseId,title:val(form,'title'),body:val(form,'body')});form.reset();status(L('Soru incelemeye gönderildi.','Question submitted for review.'));});};
    }
    out.append(E('p','peer-note',L('İçerikler yayınlanmadan önce incelenir.','Submissions are reviewed before publication.')),form);
}
async function loadSection(page=1){
    const token=++courseGeneration,active=section,out=$('section-content');busy(out);
    const param=new URLSearchParams({islem:active,course_id:courseId,sayfa:page});
    if(active==='experiences'&&$('offering-filter').value)param.set('offering_id',$('offering-filter').value);
    try{
        const data=await api('/peer.php?'+param.toString());if(token!==courseGeneration)return;
        out.replaceChildren();
        if(!data.items.length)empty(out,L('Henüz onaylı içerik yok.','No approved content yet.'));
        else data.items.forEach(x=>out.append((active==='experiences'?experienceCard:active==='resources'?resourceCard:questionCard)(x)));
        pager($('section-pager'),data,loadSection);
    }catch(e){if(token===courseGeneration){empty(out,e.message);status(e.message,true);}}
}
function chooseSection(value){
    section=value;document.querySelectorAll('[data-section]').forEach(b=>b.setAttribute('aria-selected',String(b.dataset.section===section)));
    $('section-title').textContent=labels[section]();$('offering-filter').hidden=section!=='experiences';contributeForm();loadSection();
}
document.addEventListener('DOMContentLoaded',async()=>{
    await initPeer();
    if(!Number.isInteger(courseId)||courseId<1){status(L('Geçersiz ders.','Invalid course.'),true);return;}
    try{
        course=await api('/peer.php?islem=course&id='+courseId);showCourseHeader();
        $('offering-filter').replaceChildren(...offeringOptions().map(o=>new Option(o.text,o.value)));
        $('offering-filter').onchange=()=>loadSection();$('course-body').hidden=false;
        document.querySelectorAll('[data-section]').forEach(b=>b.onclick=()=>chooseSection(b.dataset.section));chooseSection(Object.hasOwn(labels,new URLSearchParams(location.search).get('section'))?new URLSearchParams(location.search).get('section'):section);
    }catch(e){status(e.message,true);}
});
