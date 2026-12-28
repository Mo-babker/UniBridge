function workspaceCard(parent,title,description){
    const c=ubNode('article','ub-card');c.append(ubNode('h2','',title));if(description)c.append(ubNode('p','',description));parent.append(c);return c;
}
function metricList(card,pairs){const list=ubNode('ul','ub-card-list');for(const [label,value] of pairs){const row=ubNode('li');row.append(ubNode('span','',label),ubNode('strong','',ubNum(value)));list.append(row);}card.append(list);}
function links(card,items){const row=ubNode('div','ub-row');for(const [label,page,primary] of items)row.append(ubLink(label,page,primary?'ub-btn primary':'ub-btn'));card.append(row);}
async function workspace(){
    const root=UB('workspace-root'),u=await refreshCurrentUser();
    if(!u){ubEmpty(root,UBT('Panelinize erişmek için giriş yapın.','Sign in to access your dashboard.'));const a=ubNode('a','ub-btn primary',UBT('Giriş yap','Sign in'));a.href=ubLoginUrl();root.append(a);return;}
    ubStatus('');ubBusy(root);
    try{
      const s=await ubApi('/dashboard.php');root.replaceChildren();
      const top=ubNode('div','ub-dashboard-top'),welcome=ubNode('article','ub-card ub-dashboard-banner');
      welcome.append(ubNode('h1','ub-title',UBT('Hoş geldiniz, ','Welcome, ')+u.name),ubNode('p','',u.role==='admin'?UBT('Platformunuzu ve inceleme kuyruklarını yönetin.','Manage the platform and review queues.'):UBT('Derslerinizi, katkılarınızı ve kariyer yolculuğunuzu tek yerden yönetin.','Manage your learning, contributions and professional journey in one place.')));
      const go=ubNode('div','ub-row');go.append(ubLink(UBT('Keşfet','Explore'),'search','ub-btn'));welcome.append(go);top.append(welcome);
      const notice=workspaceCard(top,UBT('Bildirimler','Notifications'),UBT('Güncellemelerinizi ve program hareketlerini takip edin.','Stay up to date with reviews, questions and program changes.'));
      metricList(notice,[[UBT('Okunmamış','Unread'),s.unread]]);links(notice,[[UBT('Bildirimleri aç','Open inbox'),'notifications',true]]);root.append(top);
      const grid=ubNode('div','ub-grid two');root.append(grid);
      if(u.role==='admin'){
        const a=s.administration||{};
        let c=workspaceCard(grid,UBT('Akademik Yönetim','Academic Administration'),UBT('Dersleri, üniversiteleri ve bölümleri yönetin.','Manage courses, universities and departments.'));metricList(c,[[UBT('Onay bekleyen dersler','Pending courses'),a.pending_courses]]);links(c,[[UBT('Akademik yönetim','Academic admin'),'admin',true]]);
        c=workspaceCard(grid,UBT('Profil ve Akademik Ağ','Profiles & Peer Knowledge'));metricList(c,[[UBT('Onay bekleyen profiller','Pending profiles'),a.pending_profiles],[UBT('Bekleyen bildirimler','Pending reports'),a.pending_reports]]);links(c,[[UBT('Profil inceleme','Profile reviews'),'core-admin',true],[UBT('İçerik yönetimi','Moderation'),'peer-admin']]);
        c=workspaceCard(grid,UBT('Mentorluk Yönetimi','Mentorship Administration'));metricList(c,[[UBT('Mentor doğrulamaları','Mentor verifications'),a.pending_mentor_verifications],[UBT('Öğrenci başvuruları','Student applications'),a.pending_applications]]);links(c,[[UBT('Mentorluk paneli','Mentorship admin'),'mentorship-admin',true]]);
        c=workspaceCard(grid,UBT('Sektör İş Birlikleri','Industry Partnerships'));metricList(c,[[UBT('Şirket başvuruları','Partner requests'),a.pending_partnerships],[UBT('Mentor bağlantıları','Affiliation requests'),a.pending_affiliations]]);links(c,[[UBT('İş birliği yönetimi','Industry admin'),'industry-admin',true]]);return;
      }
      const p=s.academic,academic=workspaceCard(grid,UBT('Akademik profil','Academic profile'),p?[p.university_name,p.faculty_name,p.department_name].filter(Boolean).join(' · '):UBT('Bölümünüzü ve sınıfınızı ekleyerek profilinizi tamamlayın.','Complete your profile by adding your department and academic year.'));
      if(p){const state={approved:UBT('Onaylı','Approved'),pending:UBT('İnceleme bekliyor','Pending review'),rejected:UBT('Reddedildi','Rejected')}[p.review_status]||p.review_status;academic.append(ubNode('p','',UBT('Durum: ','Status: ')+state));}
      links(academic,[[UBT('Profili düzenle','Edit profile'),'profile',true]]);
      const peer=workspaceCard(grid,UBT('Akademik Bilgi Ağı','Peer Knowledge Network'),UBT('Her fakülteden ders ve öğrenci deneyimlerine erişin.','Explore experiences and courses from every faculty.'));
      metricList(peer,[[UBT('Deneyimlerim','My experiences'),s.peer?.experiences],[UBT('Sorularım','My questions'),s.peer?.questions],[UBT('Gönderilerim','My posts'),s.peer?.posts]]);
      links(peer,[[UBT('Dersleri keşfet','Explore courses'),'peer',true],[UBT('Katkılarım','Contributions'),'peer-my'],[UBT('Ders yönetimim','My courses'),'ogrenci']]);
      const mentorship=workspaceCard(grid,UBT('Profesyonel Mentorluk','Professional Mentorship'),s.mentorship?UBT('Mentorluk programlarını ve atamalarınızı takip edin.','Track mentorship programs and your assignments.'):UBT('Kayıt için onaylı teknik bölüm ve akademik profil gerekir. Akademik ağ herkese açıktır.','Enrollment requires an approved technical department and academic profile. Peer Knowledge remains open to everyone.'));
      if(s.mentorship){metricList(mentorship,[[UBT('Başvurular','Applications'),s.mentorship.applications],[UBT('Aktif programlar','Active programs'),s.mentorship.active]]);links(mentorship,[[UBT('Mentorluk paneli','Mentorship dashboard'),'mentorship',true]]);}else links(mentorship,[[UBT('Uygunluk bilgisi','Eligibility information'),'mentorship'],[UBT('Profilim','My profile'),'profile']]);
      const mentor=workspaceCard(grid,UBT('Mentor Paneli','Mentor Dashboard'),s.mentor?UBT('Atanan kohortlarınızı ve öğrenci sorularını yönetin.','Manage assigned cohorts and student questions.'):UBT('Mezun veya profesyonel olarak mentor kimliğinizi doğrulatın.','Alumni and professionals can request mentor verification.'));
      if(s.mentor)metricList(mentor,[[UBT('Kohortlar','Cohorts'),s.mentor.cohorts],[UBT('Bekleyen sorular','Pending questions'),s.mentor.pending_questions]]);
      links(mentor,[[UBT('Mentor panelini aç','Open mentor dashboard'),'mentor-dashboard',true]]);
      const industry=workspaceCard(grid,UBT('Sektör İş Birlikleri','Industry Partnerships'),UBT('Şirket üyeliğinizi, temsilci veya mentor davetlerini yönetin.','Manage company membership and representative or mentor invitations.'));
      metricList(industry,[[UBT('Şirketler','Companies'),s.industry?.companies],[UBT('Temsilci davetleri','Representative invitations'),s.industry?.representative_invites],[UBT('Mentor davetleri','Mentor invitations'),s.industry?.mentor_invites]]);
      links(industry,[[UBT('Şirket paneli','Company dashboard'),'company-dashboard',true],[UBT('Ortakları keşfet','Find partners'),'industry']]);
    }catch(e){ubEmpty(root,e.message);root.append(ubBtn(UBT('Tekrar dene','Retry'),workspace));ubStatus(e.message,true);}
}
document.addEventListener('DOMContentLoaded',workspace);
