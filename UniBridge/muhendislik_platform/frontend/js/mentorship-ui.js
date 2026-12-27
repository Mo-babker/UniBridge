/* Shared presentation for the independent professional mentorship area. */
const M=(action,method='GET',data=null)=>api('/mentorship.php?islem='+action,method,data);
const MA=(action,method='GET',data=null)=>api('/mentorship_admin.php?islem='+action,method,data);
const mentorState=x=>({
 registered:L('Kayıtlı','Registered'),applied:L('Başvuru yapıldı','Applied'),accepted:L('Kabul edildi','Accepted'),matched:L('Eşleştirildi','Matched'),active:L('Aktif','Active'),completed:L('Tamamlandı','Completed'),suspended:L('Askıda','Suspended'),rejected:L('Reddedildi','Rejected'),pending:L('İnceleme bekliyor','Pending'),approved:L('Doğrulandı','Verified'),open:L('Başvuru açık','Open for applications'),submitted:L('Gönderildi','Submitted'),under_review:L('İnceleniyor','Under review'),clarification_requested:L('Açıklama istendi','Clarification requested'),answered:L('Yanıtlandı','Answered'),closed:L('Kapandı','Closed'),private:L('Özel','Private'),shared:L('Kohort ile paylaşılan','Shared with cohort')
})[x]||x;
const categories=[['career','Kariyer yönü','Career direction'],['skills','Teknik beceriler','Technical skills'],['project','Proje değerlendirmesi','Project feedback'],['internship','Staj hazırlığı','Internship preparation'],['industry','Sektör bilgisi','Industry insights'],['development','Mesleki gelişim','Professional development']];
const opt=(value,text)=>({value,text});
function mSection(parent,title){const section=E('section','mentor-section');section.append(E('h2','',title));const body=E('div','peer-stack');section.append(body);parent.append(section);return body;}
function mCard(parent,title,meta){const card=E('article','peer-card');if(title)card.append(E('h3','',title));if(meta)card.append(E('p','peer-meta',meta));parent.append(card);return card;}
function mText(parent,label,value){if(value!==null&&value!==undefined&&value!=='')parent.append(E('p','peer-body',label+': '+value));}
function mf(name,tr,en,type='text',opts={}){return field(name,L(tr,en),type,opts);}
function fData(form){return Object.fromEntries(new FormData(form).entries());}
function mForm(parent,fields,caption,handler){const form=E('form','peer-form');form.append(...fields);const b=E('button','peer-btn primary',caption);b.type='submit';form.append(b);form.onsubmit=e=>{e.preventDefault();submit(form,()=>handler(fData(form),form));};parent.append(form);return form;}
function mAction(parent,caption,handler,cls='peer-btn',confirmation=null){const b=B(caption,async()=>{if(confirmation&&!confirm(confirmation))return;b.disabled=true;try{await handler();}catch(e){status(e.message,true);}finally{b.disabled=false;}},cls);parent.append(b);return b;}
function mSuccess(text=L('Kaydedildi.','Saved.')){status(text);}
function mStats(parent,items){const group=E('div','mentor-metrics');for(const [key,value] of items){const x=E('div','mentor-metric');x.append(E('strong','',value??'—'),E('span','peer-meta',key));group.append(x);}parent.append(group);}
function mentorCard(parent,m){const c=mCard(parent,m.name,[m.professional_title,m.employer,m.alumni_university].filter(Boolean).join(' · '));c.append(pill(L('Doğrulandı','Verified')));mText(c,L('Uzmanlık','Expertise'),m.expertise);mText(c,L('Deneyim','Experience'),m.experience);mText(c,L('Diller','Languages'),m.languages);mText(c,L('Müsaitlik','Availability'),m.availability);mText(c,L('Sektör','Industry'),m.industry);mText(c,L('Mezuniyet','Graduation'),[m.alumni_department,m.graduation_year].filter(Boolean).join(' · '));mText(c,L('İlgi alanları','Interests'),m.interests);if(m.industry_partners?.length)mText(c,L('Onaylı şirket bağlantıları','Approved company affiliations'),m.industry_partners.map(x=>x.name).join(', '));return c;}
function listQuestions(parent,questions){if(!questions.length){parent.append(E('p','peer-note',L('Henüz soru yok.','No questions yet.')));return;}for(const q of questions){const row=E('div','mentor-list-row');const left=E('div');left.append(E('strong','',q.title),E('p','peer-meta',[mentorState(q.status),q.student_name, q.due_at?L('Hedef: ','Due: ')+q.due_at+' UTC':null].filter(Boolean).join(' · ')));row.append(left);const thread=E('div','mentor-thread');thread.hidden=true;const btn=B(L('Soruyu aç','Open question'),async()=>{thread.hidden=!thread.hidden;if(!thread.hidden)await openThread(thread,q.id);});row.append(btn);parent.append(row,thread);}}
async function openThread(out,id){
    busy(out);
    try{
      const q=await M('question&id='+id);out.replaceChildren(E('h3','',q.title),pill(mentorState(q.visibility)),E('p','peer-meta',mentorState(q.status)+' · '+(categories.find(c=>c[0]===q.category)?L(...categories.find(c=>c[0]===q.category).slice(1)):q.category)+' · '+q.student_name),E('p','peer-body',q.body));
      if(q.project_url){const a=safeLink(L('Proje bağlantısı','Project link'),q.project_url);if(a)out.append(a);}
      for(const r of q.responses){const c=mCard(out,r.author_name,r.created_at+' UTC');c.append(pill(({clarification_request:L('Açıklama isteği','Clarification request'),student_clarification:L('Öğrenci açıklaması','Student clarification'),answer:L('Mentor yanıtı','Mentor answer')})[r.kind]),E('p','peer-body',r.body));}
      const active=q.application_status==='active'&&q.cycle_status==='active';
      const update=async(event,body)=>{await M('respond','POST',{question_id:id,event,body});mSuccess();await openThread(out,id);};
      if(q.access==='mentor'&&active&&['submitted','under_review','clarification_requested'].includes(q.status)){
        if(q.status==='submitted')mAction(out,L('İncelemeye al','Mark under review'),()=>update('review',''));
        const events=[opt('answer',L('Yanıtla','Answer'))];if(q.status!=='clarification_requested')events.push(opt('clarification_request',L('Açıklama iste','Request clarification')));
        mForm(out,[mf('event','İşlem','Action','select',{options:events}),mf('body','Mesaj','Message','textarea',{required:true,maxLength:6000})],L('Gönder','Send'),d=>update(d.event,d.body));
      }
      if(q.access==='owner'){
        if(active&&q.status==='clarification_requested')mForm(out,[mf('body','Açıklamanız','Your clarification','textarea',{required:true,maxLength:6000})],L('Gönder','Send'),d=>update('student_clarification',d.body));
        if(q.status==='answered')mAction(out,L('Soruyu kapat','Close question'),()=>update('close',''));
        if(['answered','closed'].includes(q.status)&&!q.review){
          mForm(out,[mf('rating','Yararlılık (1–5)','Usefulness (1–5)','select',{options:[1,2,3,4,5].map(n=>opt(n,n))}),mf('feedback','Geri bildirim (isteğe bağlı)','Feedback (optional)','textarea',{maxLength:2000})],L('Değerlendir','Submit rating'),async d=>{await M('rating','POST',{question_id:id,rating:Number(d.rating),feedback:d.feedback});mSuccess();await openThread(out,id);});
        }
      }
      if(q.review){mText(out,L('Değerlendirme','Rating'),q.review.rating+'/5');mText(out,L('Geri bildirim','Feedback'),q.review.feedback);}
    }catch(e){empty(out,e.message);status(e.message,true);}
}
async function mentorshipInit(){
    await initPeer();if(peerUser?.role==='admin'&&$('mentor-admin-link'))$('mentor-admin-link').hidden=false;
    const out=$('mentor-root');if(!peerUser){empty(out,L('Devam etmek için giriş yapın.','Sign in to continue.'));out.append(A(L('Giriş yap','Sign in'),authLink(),'peer-btn primary'));return null;}
    return out;
}
