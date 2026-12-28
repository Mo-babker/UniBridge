let companyId=null;
async function directory(out){
    out.replaceChildren();const row=E('div','peer-row');row.append(A(L('İş ortağı olarak başvur','Become a partner'),'company-dashboard.html','peer-btn primary'));out.append(row);
    const results=E('div','industry-directory'),pages=E('div');let query=(new URLSearchParams(location.search).get('q')||'').slice(0,150);
    const load=async page=>{try{busy(results);const r=await I('directory&q='+encodeURIComponent(query)+'&sayfa='+page);results.replaceChildren();if(!r.items.length)empty(results,L('Onaylanmış iş ortağı bulunamadı.','No approved partners found.'));r.items.forEach(c=>iCompanyCard(results,c));pager(pages,r,load);}catch(e){empty(results,e.message);status(e.message,true);}};
    const search=mSection(out,L('Şirket ara','Find companies'));mForm(search,[mf('q','Şirket adı veya sektör','Company name or industry','search',{maxLength:150,value:query})],L('Ara','Search'),async d=>{query=d.q;await load(1);});out.append(results,pages);await load(1);
}
function invitePane(parent,data){
    if(!data.representative_invites.length)return;
    const invites=mSection(parent,L('Temsilci davetlerim','Representative invitations'));
    for(const r of data.representative_invites){const c=mCard(invites,r.name,r.industry);c.append(pill(iState(r.partnership_status)));const row=E('div','peer-row');
      if(r.partnership_status==='approved')iAction(row,L('Kabul et','Accept'),'representative_response','PUT',{company_id:Number(r.company_id),decision:'accepted'},companyDashboard,null,'peer-btn primary');
      iAction(row,L('Reddet','Decline'),'representative_response','PUT',{company_id:Number(r.company_id),decision:'declined'},companyDashboard);c.append(row);}
}
function mentorPane(parent,data){
    if(!data.mentor_affiliations.length)return;
    const section=mSection(parent,L('Mentor bağlantılarım','My mentor affiliations'));
    for(const a of data.mentor_affiliations){const c=mCard(section,a.name,a.industry);c.append(pill(iState(a.status)),pill(L('Onayınız: ','Your consent: ')+iState(a.consent)));mText(c,L('Kapasite teklifi','Proposed seat capacity'),a.offered_capacity);mText(c,L('Kanıt açıklaması','Evidence description'),a.evidence_description);mText(c,L('İnceleme notu','Review note'),a.review_note);const row=E('div','peer-row');
      if(a.status==='pending'&&a.consent==='pending'){if(a.partnership_status==='approved'&&peerUser.mentor_approved)iAction(row,L('Onay ver','Consent to affiliation'),'mentor_response','PUT',{company_id:Number(a.company_id),revision:Number(a.revision),decision:'accepted'},companyDashboard,L('Bu şirket bağlantısını ve belirtilen öğrenci kapasitesini kabul ediyor musunuz?','Accept this company affiliation and the stated student capacity?'),'peer-btn primary');
        iAction(row,L('Reddet','Decline'),'mentor_response','PUT',{company_id:Number(a.company_id),revision:Number(a.revision),decision:'declined'},companyDashboard);}
      if(['approved','pending'].includes(a.status)&&a.consent==='accepted')iAction(row,L('Onayı geri çek','Withdraw consent'),'mentor_response','PUT',{company_id:Number(a.company_id),revision:Number(a.revision),decision:'withdrawn'},companyDashboard,L('Yeni sponsorluklar duracak, mevcut öğrenci ilişkileri korunacak.','New sponsorships stop; existing student relationships remain.'),'peer-btn danger');
      c.append(row);}
}
async function renderCompany(container,cid){
    busy(container);
    try{
      const detail=await I('company&id='+cid),c=detail.company;container.replaceChildren();iCompanyCard(container,c,true);
      const active=c.partnership_status==='approved';
      const history=mSection(container,L('İş birliği geçmişi','Partnership history'));for(const h of detail.partnership_history){const x=mCard(history,iState(h.status),h.created_at+' UTC');mText(x,L('İnceleme notu','Review note'),h.review_note);}
      if(detail.is_owner&&['approved','rejected'].includes(c.partnership_status)){
        const edit=mSection(container,L('Profili güncelle ve yeniden inceleme iste','Update profile and request review'));
        edit.append(E('p','peer-note',L('Gönderildiğinde profil yeniden incelemeye alınır; yeni sponsorluklar onaya kadar durur.','Submitting returns this profile to review; new sponsorships pause until approval.')));
        mForm(edit,iProfileFields(c),L('Yeniden gönder','Resubmit'),async d=>{if(!confirm(L('Profili yeniden incelemeye gönder?','Submit profile for renewed review?')))return;await I('company','PUT',{...d,company_id:Number(cid)});mSuccess();await companyDashboard();});
      }
      const reps=mSection(container,L('Şirket temsilcileri','Company representatives'));
      for(const r of detail.representatives){const x=mCard(reps,r.name,Number(r.id)===Number(c.owner_user_id)?L('Sahip','Owner'):L('Temsilci','Representative'));
        if(detail.is_owner&&Number(r.id)!==Number(c.owner_user_id))iAction(x,L('Yetkiyi kaldır','Remove access'),'remove_representative','PUT',{company_id:Number(cid),user_id:Number(r.id)},companyDashboard,L('Bu temsilcinin erişimi iptal edilsin mi?','Revoke this representative’s access?'),'peer-btn danger');}
      if(detail.is_owner){
        for(const r of detail.invitations.filter(x=>x.status==='pending')){const x=mCard(reps,r.name,L('Davet bekliyor','Invitation pending'));iAction(x,L('Daveti iptal et','Cancel invitation'),'remove_representative','PUT',{company_id:Number(cid),user_id:Number(r.user_id)},companyDashboard);}
        if(active)mForm(reps,[mf('email','Kayıtlı hesap e-postası','Registered account email','email',{required:true,maxLength:150})],L('Temsilci davet et','Invite representative'),async d=>{await I('invite_representative','POST',{...d,company_id:Number(cid)});mSuccess();await companyDashboard();});
      }
      const mentors=mSection(container,L('Şirket mentorları','Company mentors'));if(!detail.mentors.length)empty(mentors,L('Henüz mentor bağlantısı yok.','No mentor affiliations yet.'));
      for(const m of detail.mentors){const x=mCard(mentors,m.name,m.professional_title);x.append(pill(iState(m.status)),pill(L('Mentor onayı: ','Mentor consent: ')+iState(m.consent)));mText(x,L('Uzmanlık','Expertise'),m.expertise);mText(x,L('Müsaitlik','Availability'),m.availability);mText(x,L('İnceleme notu','Review note'),m.review_note);iCapacityStats(x,m);
        if(active&&m.status==='approved'&&m.consent==='accepted'&&m.verification_status==='approved')mForm(x,[mf('offered_capacity','Toplam koltuk kapasitesi','Total offered seats','number',{min:Number(m.reserved_capacity),max:100,required:true,value:m.offered_capacity})],L('Kapasiteyi güncelle','Update capacity'),async d=>{if(Number(d.offered_capacity)>Number(m.offered_capacity)&&!confirm(L('Artış yeni mentor onayı ve yönetici incelemesi gerektirir.','An increase requires new mentor consent and admin review.')))return;await I('capacity','PUT',{company_id:Number(cid),mentor_id:Number(m.mentor_user_id),revision:Number(m.revision),offered_capacity:Number(d.offered_capacity)});mSuccess();await companyDashboard();});
        if(m.status!=='rejected')iAction(x,L('Bağlantıyı kaldır','Remove affiliation'),'remove_mentor','PUT',{company_id:Number(cid),mentor_id:Number(m.mentor_user_id)},companyDashboard,L('Yeni sponsorluklar duracak. Mevcut öğrenci ilişkileri korunacak.','New sponsorships stop. Existing student relationships remain.'),'peer-btn danger');}
      if(active){
        const search=mSection(container,L('Doğrulanmış profesyonel mentor davet et','Invite a verified professional mentor'));search.append(E('p','peer-note',L('Şirket bağlantısı mentorun onayı ve bağımsız yönetici doğrulaması gerektirir.','Affiliations require mentor consent and independent administrator review.')));
        const results=E('div','peer-stack'),pages=E('div');let q='';
        const load=async page=>{try{busy(results);const r=await I('mentor_search&company_id='+cid+'&q='+encodeURIComponent(q)+'&sayfa='+page);results.replaceChildren();if(!r.items.length)empty(results,L('Mentor bulunamadı.','No mentors found.'));for(const m of r.items){const x=mCard(results,m.name,[m.professional_title,m.industry].filter(Boolean).join(' · '));mText(x,L('Uzmanlık','Expertise'),m.expertise);mText(x,L('Müsaitlik','Availability'),m.availability);
          const current=detail.mentors.find(y=>Number(y.mentor_user_id)===Number(m.user_id));if(current&&current.status!=='rejected'){x.append(pill(iState(current.status)));continue;}
          mForm(x,[mf('offered_capacity','Önerilen öğrenci kapasitesi','Proposed student seats','number',{min:current?.reserved_capacity??0,max:100,value:Math.max(6,Number(current?.reserved_capacity||0)),required:true}),mf('evidence_description','Kurumsal bağlantı kanıtı','Evidence of affiliation','textarea',{required:true,maxLength:4000}),mf('evidence_url','Kanıt bağlantısı (isteğe bağlı)','Evidence link (optional)','url',{maxLength:2000})],L('Mentoru davet et','Invite mentor'),async d=>{await I('nominate','POST',{...d,company_id:Number(cid),mentor_id:Number(m.user_id),offered_capacity:Number(d.offered_capacity)});mSuccess();await companyDashboard();});}
          pager(pages,r,load);}catch(e){empty(results,e.message);status(e.message,true);}};
        mForm(search,[mf('q','İsim, uzmanlık, sektör','Name, expertise, industry','search',{maxLength:150})],L('Ara','Search'),async d=>{q=d.q;await load(1);});search.append(results,pages);await load(1);
      }
    }catch(e){empty(container,e.message);status(e.message,true);}
}
async function companyDashboard(){
    const out=$('mentor-root');busy(out);
    try{const data=await I('my');out.replaceChildren();invitePane(out,data);mentorPane(out,data);
      const companies=mSection(out,L('Şirketlerim','My companies'));
      if(data.companies.length){
        if(!companyId||!data.companies.some(c=>Number(c.id)===Number(companyId)))companyId=data.companies[0].id;
        const field=mf('company','Şirket seç','Select company','select',{options:data.companies.map(c=>opt(c.id,c.name+' · '+iState(c.partnership_status)))}),select=field.querySelector('select');select.value=companyId;
        const detail=E('div','peer-stack');select.onchange=()=>{companyId=select.value;renderCompany(detail,companyId);};companies.append(field,detail);await renderCompany(detail,companyId);
      }else empty(companies,L('Şirket üyeliğiniz yok. Mentor davetleri varsa yukarıda görüntülenir.','You have no company membership. Mentor invitations appear above, if any.'));
      if(peerUser.role!=='admin'){
        const form=mSection(out,L('Şirket iş birliği başvurusu','Register a company partnership'));form.append(E('p','peer-note',L('Şirket kimliği ve temsil yetkisi yönetici tarafından incelenir. Şirket e-postası tek başına doğrulama değildir.','Company identity and representative authority are reviewed by administrators. A company email alone is not verification.')));
        mForm(form,iProfileFields(),L('İncelemeye gönder','Submit for review'),async d=>{const r=await I('register','POST',d);companyId=r.id;mSuccess();await companyDashboard();});
      }
    }catch(e){empty(out,e.message);status(e.message,true);}
}
document.addEventListener('DOMContentLoaded',async()=>{companyId=ubSafeId(new URLSearchParams(location.search).get('company_id'))||null;const pub=document.body.dataset.industryPage==='industry';const out=await iInit(!pub);if(!out)return;if(pub)await directory(out);else await companyDashboard();});
