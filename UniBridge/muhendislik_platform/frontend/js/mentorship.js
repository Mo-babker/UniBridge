const textOptions=(value,maxLength,required=true)=>({value:value??'',maxLength,required});
function profileForm(parent,p){
  mForm(parent,[
    mf('interests','Teknik ilgi alanları','Technical interests','textarea',textOptions(p?.interests,2000)),
    mf('skills','Mevcut beceriler','Current skills','textarea',textOptions(p?.skills,2000)),
    mf('career_field','Hedef kariyer alanı','Desired career field','text',textOptions(p?.career_field,150)),
    mf('goals','Mesleki hedefler','Professional goals','textarea',textOptions(p?.goals,2000)),
    mf('language','Tercih edilen dil','Preferred language','text',textOptions(p?.language,80)),
    mf('availability','Müsaitlik','Availability','text',textOptions(p?.availability,250)),
    mf('linkedin','LinkedIn (isteğe bağlı)','LinkedIn (optional)','url',textOptions(p?.linkedin,2000,false)),
    mf('github','GitHub (isteğe bağlı)','GitHub (optional)','url',textOptions(p?.github,2000,false))
  ],L('Profili kaydet','Save professional profile'),async d=>{await M('professional','PUT',d);mSuccess();await studentDashboard();});
}
function questionForm(parent,a){
  parent.append(E('p','mentor-privacy',L('Özel: yalnızca siz ve mentorunuz. Paylaşılan: mentor ve kohort üyeleri soruyu ve tüm yanıtları görebilir.','Private: only you and your assigned mentor. Shared: your mentor and cohort members can see the question and all responses.')));
  const choices=[opt('private',L('Özel','Private'))];if(Number(a.shared_enabled))choices.push(opt('shared',L('Kohort ile paylaş','Share with cohort')));
  mForm(parent,[mf('category','Kategori','Category','select',{options:categories.map(([v,t,e])=>opt(v,L(t,e)))}),mf('visibility','Görünürlük','Visibility','select',{options:choices}),mf('title','Başlık','Title','text',{required:true,maxLength:180}),mf('body','Sorunuz','Your question','textarea',{required:true,maxLength:6000}),mf('project_url','Proje bağlantısı (isteğe bağlı)','Project link (optional)','url',{maxLength:2000})],L('Soruyu gönder','Submit question'),async d=>{if(!confirm(L('Bu dönemdeki tek soru hakkınızı kullanmak istiyor musunuz?','Use your one question allowance for this period?')))return;await M('question','POST',{...d,application_id:Number(a.id)});mSuccess(L('Soru gönderildi.','Question submitted.'));await studentDashboard();});
}
async function studentDashboard(){
  const out=$('mentor-root');busy(out);
  if(!peerUser.academic_profile?.mentorship_eligible){
    empty(out,L('Mentorluk yalnızca onaylı ve uygun teknik bölüm öğrencilerine açıktır. Akademik bilgi ağı tüm öğrenciler için açıktır.','Mentorship enrollment is limited to approved students in eligible technical departments. Peer Knowledge remains open to every student.'));
    const row=E('div','peer-row');row.append(A(L('Akademik profil','Academic profile'),'profile.html','peer-btn primary'),A(L('Akademik bilgi ağı','Peer Knowledge'),'peer.html','peer-btn'),A(L('Mentor olarak başvur','Apply as a mentor'),'mentor-dashboard.html','peer-btn'));out.append(row);return;
  }
  try{
    const data=await M('student');out.replaceChildren();
    const academic=mCard(out,peerUser.name,[data.academic.university_name,data.academic.faculty_name,data.academic.department_name,L('Yıl ','Year ')+data.academic.academic_year].join(' · '));
    academic.append(pill(mentorState('registered')));
    const profile=mSection(out,L('Mesleki profil','Professional profile'));profile.append(E('p','peer-note',L('Bu profil atandığınız mentor ve program yöneticileri tarafından görülebilir.','Your assigned mentor and program administrators can view this profile.')));profileForm(profile,data.profile);
    const opportunities=mSection(out,L('Mentorluk programları','Mentorship programs'));if(!data.cycles.length)empty(opportunities,L('Açık başvuru yok.','No open cycles.'));
    for(const c of data.cycles){const card=mCard(opportunities,c.name,c.specialization+' · '+c.start_date+' → '+c.end_date);mText(card,L('Soru sıklığı','Question frequency'),c.question_days+' '+L('gün','days'));mText(card,L('Kohort kapasitesi','Cohort capacity'),c.cohort_capacity);mText(card,L('Yanıt hedefi','Response target'),c.response_business_days+' '+L('iş günü','business days'));const a=data.applications.find(x=>Number(x.cycle_id)===Number(c.id));if(a)card.append(pill(mentorState(a.status)));else if(data.profile)mForm(card,[mf('motivation','Başvuru gerekçesi','Application motivation','textarea',{required:true,maxLength:3000})],L('Başvur','Apply'),async d=>{await M('apply','POST',{...d,cycle_id:Number(c.id)});mSuccess();await studentDashboard();});else card.append(E('p','peer-note',L('Önce mesleki profilinizi kaydedin.','Save your professional profile first.')));}
    const history=mSection(out,L('Programlarım','My programs'));if(!data.applications.length)empty(history,L('Başvurunuz yok.','No applications yet.'));
    for(const a of data.applications){
      const card=mCard(history,a.cycle_name,a.start_date+' → '+a.end_date);card.append(pill(mentorState(a.status)));mText(card,L('Kohort','Cohort'),a.cohort_name);mText(card,L('Atama sırasında sponsor','Sponsor at assignment'),a.sponsor_name);mText(card,L('Uzmanlık','Specialization'),a.specialization);
      if(a.mentor)mentorCard(card,a.mentor);
      if(a.members.length)mText(card,L('Kohort üyeleri','Cohort members'),a.members.map(m=>m.name).join(', '));
      if(a.status==='active'){mStats(card,[[L('Kalan soru hakkı','Questions remaining'),a.allowance.remaining],[L('Sonraki dönem (UTC)','Next period (UTC)'),a.allowance.next_date??'—']]);if(a.allowance.remaining)questionForm(card,a);}
      const own=mSection(card,L('Soru geçmişi','Question history'));listQuestions(own,a.questions);
      if(a.shared_questions.length){const shared=mSection(card,L('Paylaşılan kohort soruları','Shared cohort questions'));listQuestions(shared,a.shared_questions);}
    }
    const discovery=mSection(out,L('Doğrulanmış mentorları keşfet','Discover verified mentors'));const results=E('div','mentor-grid'),pages=E('div');let query=(new URLSearchParams(location.search).get('q')||'').slice(0,150);discovery.id='mentor-discovery';
    const load=async page=>{try{busy(results);const r=await M('discover&q='+encodeURIComponent(query)+'&sayfa='+page);results.replaceChildren();if(!r.items.length)empty(results,L('Mentor bulunamadı.','No matching mentors.'));r.items.forEach(m=>mentorCard(results,m));pager(pages,r,load);}catch(e){empty(results,e.message);}};
    mForm(discovery,[mf('q','İsim, uzmanlık veya sektör','Name, expertise or industry','search',{maxLength:150,value:query})],L('Ara','Search'),async d=>{query=d.q;await load(1);});discovery.append(results,pages);await load(1);if(location.hash==='#mentor-discovery')discovery.scrollIntoView();
  }catch(e){empty(out,e.message);status(e.message,true);}
}
async function mentorDashboard(){
  const out=$('mentor-root');busy(out);
  try{
    const identity=await api('/profile.php?islem=mentor');const evidence=await M('verification');out.replaceChildren();
    const identityCard=mCard(out,L('Mentor kimliği','Mentor identity'),identity?mentorState(identity.verification_status):L('Profil henüz oluşturulmadı','Profile not yet created'));identityCard.append(A(L('Mentor profilini düzenle','Edit mentor profile'),'profile.html#mentor-form','peer-btn'),A(L('Şirket bağlantılarım','My company affiliations'),'company-dashboard.html','peer-btn'));
    if(!identity||!peerUser.mentor_approved){
      const verify=mSection(out,L('Doğrulama','Verification'));verify.append(E('p','peer-note',L('Mezuniyet veya profesyonel deneyim kanıtlarını yalnızca yöneticiler inceler. Bir şirket e-postası tek başına yeterli değildir.','Only administrators review graduation or professional evidence. A company email alone is not proof.')));
      for(const e of evidence){const c=mCard(verify,mentorState(e.status),e.created_at+' UTC');c.append(E('p','peer-body',e.evidence_description));}
      if(identity&&!evidence.some(e=>e.status==='pending'))mForm(verify,[mf('evidence_url','Kanıt bağlantısı (isteğe bağlı)','Evidence link (optional)','url',{maxLength:2000}),mf('evidence_description','Doğrulanabilir deneyim ve kanıt açıklaması','Verifiable experience and evidence description','textarea',{required:true,maxLength:4000})],L('İnceleme iste','Request verification'),async d=>{await M('verification','POST',d);mSuccess();await mentorDashboard();});
      else if(evidence.some(e=>e.status==='pending'))verify.append(E('p','peer-note',L('İnceleme bekleniyor.','Awaiting administrator review.')));
      return;
    }
    const data=await M('mentor');mentorCard(out,data.profile);const available=mSection(out,L('Müsaitlik','Availability'));mForm(available,[mf('availability','Müsaitlik','Availability','text',textOptions(data.profile.availability,250))],L('Kaydet','Save'),async d=>{await M('availability','PUT',d);mSuccess();await mentorDashboard();});
    const cohorts=mSection(out,L('Atanan kohortlar','Assigned cohorts'));if(!data.cohorts.length)empty(cohorts,L('Henüz kohort atanmamış.','No assigned cohorts yet.'));
    for(const h of data.cohorts){const card=mCard(cohorts,h.name,h.cycle_name+' · '+h.specialization+' · '+h.start_date+' → '+h.end_date);card.append(pill(mentorState(h.cycle_status)));mText(card,L('Atama sırasında sponsor','Sponsor at assignment'),h.sponsor_name);mStats(card,[[L('Öğrenci','Students'),h.members.length+'/'+h.capacity],[L('Bekleyen','Pending'),h.questions.filter(q=>!['answered','closed'].includes(q.status)).length],[L('Yanıtlanan','Answered'),h.questions.filter(q=>['answered','closed'].includes(q.status)).length]]);
      const members=mSection(card,L('Öğrenci profilleri','Student profiles'));for(const s of h.members){const c=mCard(members,s.name,[s.university_name,s.department_name,s.academic_year].join(' · '));for(const [k,t,e] of [['career_field','Kariyer alanı','Career field'],['skills','Beceriler','Skills'],['interests','İlgi alanları','Interests'],['goals','Hedefler','Goals'],['language','Dil','Language'],['availability','Müsaitlik','Availability']])mText(c,L(t,e),s[k]);for(const [k,lab] of [['linkedin','LinkedIn'],['github','GitHub']]){const a=safeLink(lab,s[k]);if(a)c.append(a);}}
      listQuestions(mSection(card,L('Sorular','Questions')),h.questions);
    }
  }catch(e){empty(out,e.message);status(e.message,true);}
}
document.addEventListener('DOMContentLoaded',async()=>{const out=await mentorshipInit();if(!out)return;if(document.body.dataset.mentorPage==='mentor-dashboard')await mentorDashboard();else await studentDashboard();});
