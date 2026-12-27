let chosenCompany=null;
function reviewControls(card,action,data){
    const box=E('input');box.type='checkbox';const check=E('label','peer-check');check.append(box,document.createTextNode(L('Kanıtı bağımsız olarak inceledim.','I independently reviewed the evidence.')));card.append(check);
    const note=mf('review_note','İnceleme notu (isteğe bağlı)','Review note (optional)','textarea',{maxLength:1000});card.append(note);
    const row=E('div','industry-admin-actions');for(const [v,t,e,cls] of [['approved','Onayla','Approve','peer-btn primary'],['rejected','Reddet','Reject','peer-btn danger']]){
      mAction(row,L(t,e),async()=>{if(v==='approved'&&!box.checked)throw Error(L('Önce kanıtı inceleyin ve onaylayın.','Review and confirm evidence first.'));await IA(action,'PUT',{...data,status:v,checked_evidence:box.checked,review_note:note.querySelector('textarea').value});mSuccess();await industryAdmin();},cls,v==='rejected'?L('Başvuruyu reddetmek istiyor musunuz?','Reject this request?'):null);
    }card.append(row);
}
function evidenceCard(parent,request,kind){
  let card;
  if(kind==='partnership'){
    card=iCompanyCard(parent,{...request,partnership_status:'pending'},true);mText(card,L('Başvuru sahibi','Applicant'),request.owner_name);
  }else{
    card=mCard(parent,request.mentor_name,request.company_name+' · '+request.professional_title);mText(card,L('İşveren (mentor beyanı)','Employer (mentor claim)'),request.employer);mText(card,L('Kapasite','Offered capacity'),request.offered_capacity);mText(card,L('Uzmanlık','Expertise'),request.expertise);card.append(pill(L('Mentor onayı alındı','Mentor consent received')));
  }
  mText(card,L('Kanıt açıklaması','Evidence description'),request.evidence_description);
  if(request.evidence_url){const a=safeLink(L('Kanıtı aç','Open evidence'),request.evidence_url);if(a)card.append(a);}
  reviewControls(card,kind==='partnership'?'review_partnership':'review_affiliation',kind==='partnership'?{id:Number(request.id)}:{company_id:Number(request.company_id),mentor_id:Number(request.mentor_user_id),revision:Number(request.revision)});
}
async function adminCompany(container){
    busy(container);try{
      const d=await IA('company&id='+chosenCompany),c=d.company;container.replaceChildren();const card=iCompanyCard(container,c,true);
      if(['approved','suspended'].includes(c.partnership_status)) {
        const event=c.partnership_status==='approved'?'suspend':'reopen';
        mForm(card,[mf('review_note','Neden (isteğe bağlı)','Reason (optional)','textarea',{maxLength:1000})],event==='suspend'?L('İş birliğini askıya al','Suspend partnership'):L('Yeniden başvuruya aç','Allow reapplication'),async data=>{if(!confirm(event==='suspend'?L('Yeni sponsorluklar duracak; mevcut öğrenci ilişkileri korunacak.','New sponsorships stop; existing student relationships remain.'):L('Şirket sahibi yeni kanıt gönderebilecek.','The owner will be able to submit new evidence.')))return;await IA('partnership_status','PUT',{...data,company_id:Number(c.id),event});mSuccess();await industryAdmin();});
      }
      const members=mSection(container,L('Temsilciler','Representatives'));for(const m of d.representatives){const x=mCard(members,m.name,Number(m.id)===Number(c.owner_user_id)?L('Sahip','Owner'):L('Temsilci','Representative'));if(Number(m.id)!==Number(c.owner_user_id))iAction(x,L('Yetkiyi kaldır','Remove access'),'remove_representative','PUT',{company_id:Number(c.id),user_id:Number(m.id)},industryAdmin,L('Temsilci erişimi iptal edilsin mi?','Revoke representative access?'),'peer-btn danger');}
      const mentors=mSection(container,L('Mentor bağlantıları','Mentor affiliations'));if(!d.mentors.length)empty(mentors,L('Bağlantı yok.','No affiliations.'));for(const m of d.mentors){const x=mCard(mentors,m.name,iState(m.status));x.append(pill(L('Mentor onayı: ','Mentor consent: ')+iState(m.consent)));mText(x,L('Kapasite','Offered seats'),m.offered_capacity);if(m.status!=='rejected')iAction(x,L('Bağlantıyı kaldır','Remove affiliation'),'remove_mentor','PUT',{company_id:Number(c.id),mentor_id:Number(m.mentor_user_id)},industryAdmin,L('Yeni sponsorluklar duracak.','New sponsorships will stop.'),'peer-btn danger');}
      const history=mSection(container,L('İş birliği incelemeleri','Partnership reviews'));for(const h of d.history){const x=mCard(history,iState(h.status),h.created_at+' UTC');mText(x,L('Kanıt','Evidence'),h.evidence_description);mText(x,L('İnceleme notu','Review note'),h.review_note);if(h.evidence_url){const a=safeLink(L('Kanıtı aç','Open evidence'),h.evidence_url);if(a)x.append(a);}}
      const audit=mSection(container,L('Yönetim geçmişi','Management activity'));for(const e of d.audit){audit.append(E('p','peer-meta',e.actor_name+' · '+e.event_type+' · '+e.created_at+' UTC'));}
    }catch(e){empty(container,e.message);status(e.message,true);}
}
async function industryAdmin(){
    const out=$('mentor-root');busy(out);
    try{const d=await IA('overview');out.replaceChildren();mStats(out,[[L('Onaylı şirket','Approved companies'),d.companies.filter(c=>c.partnership_status==='approved').length],[L('İş birliği talepleri','Partnership requests'),d.partnership_requests.length],[L('Mentor talepleri','Affiliation requests'),d.affiliation_requests.length],[L('Sponsorluk kapasitesi','Available sponsored seats'),d.sponsors.reduce((n,m)=>n+Number(m.remaining_capacity),0)]]);
      const req=mSection(out,L('İş birliği inceleme kuyruğu','Partnership review queue'));if(!d.partnership_requests.length)empty(req,L('Bekleyen başvuru yok.','No pending requests.'));d.partnership_requests.forEach(r=>evidenceCard(req,r,'partnership'));
      const mentors=mSection(out,L('Mentor bağlantısı inceleme kuyruğu','Mentor affiliation review queue'));if(!d.affiliation_requests.length)empty(mentors,L('Bekleyen bağlantı yok.','No pending affiliations.'));d.affiliation_requests.forEach(r=>evidenceCard(mentors,r,'affiliation'));
      const capacity=mSection(out,L('Onaylı sponsorluk kapasitesi','Approved sponsorship capacity'));if(!d.sponsors.length)empty(capacity,L('Sponsorluk bulunmuyor.','No approved sponsorships.'));for(const m of d.sponsors){const x=mCard(capacity,m.company_name,m.mentor_name);iCapacityStats(x,m);}capacity.append(A(L('Kohort ata','Assign a cohort'),'mentorship-admin.html','peer-btn primary'));
      const companies=mSection(out,L('Şirket yönetimi','Company management'));if(!d.companies.length){empty(companies,L('Şirket yok.','No companies yet.'));return;}
      if(!chosenCompany||!d.companies.some(c=>Number(c.id)===Number(chosenCompany)))chosenCompany=d.companies[0].id;
      const field=mf('company','Şirket seç','Select company','select',{options:d.companies.map(c=>opt(c.id,c.name+' · '+iState(c.partnership_status)))}),select=field.querySelector('select');select.value=chosenCompany;const detail=E('div','peer-stack');select.onchange=()=>{chosenCompany=select.value;adminCompany(detail);};companies.append(field,detail);await adminCompany(detail);
    }catch(e){empty(out,e.message);status(e.message,true);}
}
document.addEventListener('DOMContentLoaded',async()=>{const out=await iInit();if(!out)return;if(peerUser.role!=='admin'){empty(out,L('Yönetici yetkisi gerekli.','Administrator access required.'));return;}await industryAdmin();});
