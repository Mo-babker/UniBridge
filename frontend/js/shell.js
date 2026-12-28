/* Shared app shell: role-aware navigation, read-only notification count, safe internal links. */
const UB = id=>document.getElementById(id);
const UBT=(tr,en)=>currentLanguage==='en'?en:tr;
function ubNode(tag,cls='',value){const n=document.createElement(tag);if(cls)n.className=cls;if(value!==undefined)n.textContent=ubDisplay(value);return n;}
function ubPath(page){return getBasePath()+'pages/'+page+'.html';}
function ubLink(label,page,cls='ub-link',query=''){const a=ubNode('a',cls,label);a.href=ubPath(page)+query;return a;}
function ubBtn(label,handler,cls='ub-btn'){const b=ubNode('button',cls,label);b.type='button';b.onclick=handler;return b;}
function ubStatus(message,error=false){const e=UB('ub-page-status');if(e){e.textContent=message;e.dataset.error=String(error);}}
function ubEmpty(out,message=UBT('İçerik bulunamadı.','No results found.')){out.replaceChildren(ubNode('div','ub-empty',message));}
function ubBusy(out){out.replaceChildren(ubNode('div','ub-loading',UBT('Yükleniyor…','Loading…')));}
function ubNum(value){const n=Number(value);return Number.isFinite(n)&&value!==null&&value!==undefined?n.toLocaleString(currentLanguage==='en'?'en-US':'tr-TR'):'—';}
function ubSafeId(value){const s=String(value??'');return /^[1-9][0-9]{0,9}$/.test(s)&&Number(s)<=2147483647?s:'';}
function ubSafeNotificationId(value){const s=String(value??'');return /^[1-9][0-9]{0,18}$/.test(s)&&(s.length<19||s<='9223372036854775807')?s:'';}
function ubLoginUrl(){return ubPath('giris')+'?returnUrl='+encodeURIComponent(location.href);}
function ubDate(value){const str=String(value??'');const iso=str.includes('T')?str:str.replace(' ','T')+'Z';const dt=new Date(iso);return Number.isNaN(dt.getTime())?str:new Intl.DateTimeFormat(currentLanguage==='en'?'en-US':'tr-TR',{dateStyle:'medium',timeStyle:'short'}).format(dt);}
async function ubApi(path,method='GET',data=null){const r=await apiIstegi(path,method,data);if(!r.basari)throw new Error(r.mesaj||UBT('İstek başarısız.','Request failed.'));return r.veri;}
function ubPager(out,data,load){out.replaceChildren();const row=ubNode('div','peer-pager');const prev=ubBtn(UBT('Önceki','Previous'),()=>load(Number(data.page)-1));prev.disabled=Number(data.page)<=1;const next=ubBtn(UBT('Sonraki','Next'),()=>load(Number(data.page)+1));next.disabled=!data.has_more;row.append(prev,ubNode('span','',UBT('Sayfa ','Page ')+data.page),next);out.append(row);}
let ubShellUser=null;
async function ubRefreshBadge(){
    const badge=UB('ub-unread');if(!badge||!tokenGetir())return;
    try{const r=await ubApi('/notifications.php?islem=count');const n=Number(r.unread);if(!Number.isFinite(n))return;badge.hidden=n===0;badge.textContent=n>99?'99+':String(n);UB('ub-notifications')?.setAttribute('aria-label',UBT('Bildirimler','Notifications')+(n?' ('+n+')':''));}catch{badge.hidden=true;}
}
async function initUniBridgeShell(){
    const menu=UB('ub-menu-toggle'),nav=UB('ub-main-nav');
    if(menu&&nav){const close=()=>{menu.setAttribute('aria-expanded','false');nav.classList.remove('open');};menu.setAttribute('aria-label',UBT('Menüyü aç veya kapat','Toggle navigation'));menu.onclick=()=>{const open=menu.getAttribute('aria-expanded')!=='true';menu.setAttribute('aria-expanded',String(open));nav.classList.toggle('open',open);};nav.addEventListener('click',e=>{if(e.target.closest('a'))close();});document.addEventListener('keydown',e=>{if(e.key==='Escape'&&nav.classList.contains('open')){close();menu.focus();}});}
    const account=UB('peer-account'),logout=UB('logout'),inbox=UB('ub-notifications');
    if(account)account.href=ubLoginUrl();
    if(inbox)inbox.setAttribute('aria-label',UBT('Bildirimler','Notifications'));
    ubShellUser=await refreshCurrentUser();
    if(ubShellUser?.role==='admin'){
        for(const a of document.querySelectorAll('a[href="ogrenci.html"]')){
            if(a.classList.contains("peer-link")){a.hidden=true;continue;}
            a.href='admin.html?section=allCourses';
            a.dataset.tr='Ders yönetimi';
            a.dataset.en='Manage courses';
            a.textContent=UBT(a.dataset.tr,a.dataset.en);
        }
    }
    if(ubShellUser){
        if(account){account.href=ubPath('dashboard');account.textContent=UBT('Panelim','Dashboard');account.title=ubShellUser.name||'';}
        if(logout){logout.hidden=false;logout.onclick=logoutUser;}
        if(inbox)inbox.hidden=false;
        if(UB('ub-join'))UB('ub-join').hidden=true;
        if(ubShellUser.role==='admin'){for(const id of ['mentor-admin-link','industry-admin-link'])if(UB(id))UB(id).hidden=false;}
        await ubRefreshBadge();
    }
    window.ubShellReady=true;
}
document.addEventListener('DOMContentLoaded',initUniBridgeShell);
document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='visible'&&ubShellUser)ubRefreshBadge();});
// Notifications use fixed known module destinations, never URLs from payload.
const ubNotificationText={
 help_asked:['Yeni bir yardım sorusu var.','A new help question was submitted.'],
 help_answered:['Sorunuz yanıtlandı.','Your help question was answered.'],
 campus_update:['Kampüs talebiniz güncellendi.','Campus request updated.'],
 campus_solved:['Talep çözüldü. Sonucu kontrol edin.','Request resolved. Check the outcome.'],
 campus_comment:['Talebinize yeni bir yorum geldi.','New comment on your request.'],
 academic_profile_approved:['Akademik profiliniz onaylandı.','Your academic profile was approved.'],
 academic_profile_rejected:['Akademik profiliniz reddedildi.','Your academic profile was rejected.'],
 peer_content_approved:['Akademik katkınız onaylandı.','Your academic contribution was approved.'],
 peer_content_rejected:['Akademik katkınız reddedildi.','Your academic contribution was rejected.'],
 peer_content_hidden:['Akademik katkınız gizlendi.','Your academic contribution was hidden.'],
 peer_question_answered:['Ders sorunuz yanıtlandı.','Your course question was answered.'],
 peer_post_commented:['Gönderinize yorum yapıldı.','Your post received a comment.'],
 mentorship_verification_approved:['Mentor profiliniz doğrulandı.','Your mentor profile was verified.'],
 mentorship_verification_rejected:['Mentor doğrulamanız reddedildi.','Your mentor verification was rejected.'],
 mentorship_verification_revoked:['Mentor doğrulamanız iptal edildi.','Your mentor verification was revoked.'],
 mentorship_application_accepted:['Mentorluk başvurunuz kabul edildi.','Your mentorship application was accepted.'],
 mentorship_application_rejected:['Mentorluk başvurunuz reddedildi.','Your mentorship application was rejected.'],
 mentorship_application_suspended:['Mentorluk başvurunuz askıya alındı.','Your mentorship application was suspended.'],
 mentorship_assigned:['Mentorunuz atandı.','You have been assigned a mentor.'],
 mentorship_member_assigned:['Kohortunuza öğrenci atandı.','A student joined your cohort.'],
 mentorship_program_active:['Mentorluk programınız başladı.','Your mentorship program started.'],
 mentorship_program_completed:['Mentorluk programınız tamamlandı.','Your mentorship program was completed.'],
 mentorship_program_suspended:['Mentorluk programınız askıya alındı.','Your mentorship program was suspended.'],
 mentorship_question_received:['Yeni bir mentor sorusu aldınız.','You received a mentorship question.'],
 mentorship_answer:['Mentorunuz yanıt verdi.','Your mentor answered.'],
 mentorship_clarification_request:['Mentorunuz açıklama istedi.','Your mentor requested clarification.'],
 mentorship_student_clarification:['Öğrenci açıklama gönderdi.','A student sent clarification.'],
 mentorship_question_available:['Yeni soru hakkınız hazır.','Your next question allowance is available.'],
 mentorship_cycle_ending:['Mentorluk programınız yakında bitiyor.','Your mentorship cycle ends soon.'],
 industry_partnership_approved:['Şirket iş birliğiniz onaylandı.','Your company partnership was approved.'],
 industry_partnership_rejected:['Şirket iş birliğiniz reddedildi.','Your company partnership was rejected.'],
 industry_partnership_pending:['Şirket profiliniz yeniden inceleniyor.','Your company profile is under renewed review.'],
 industry_partnership_suspended:['Şirket iş birliğiniz askıya alındı.','Your company partnership was suspended.'],
 industry_partnership_reopened:['Şirketiniz yeniden başvurabilir.','Your company may reapply.'],
 industry_representative_invited:['Şirket temsilcisi daveti aldınız.','You received a company representative invitation.'],
 industry_representative_accepted:['Temsilci daveti kabul edildi.','Representative invitation accepted.'],
 industry_representative_declined:['Temsilci daveti reddedildi.','Representative invitation declined.'],
 industry_representative_revoked:['Şirket temsilci erişiminiz kaldırıldı.','Company representative access was removed.'],
 industry_mentor_invited:['Şirket mentor daveti aldınız.','You received a company mentor invitation.'],
 industry_mentor_accepted:['Mentor bağlantıyı kabul etti.','Mentor consent received.'],
 industry_mentor_declined:['Mentor bağlantıyı reddetti.','Mentor affiliation declined.'],
 industry_mentor_withdrawn:['Mentor onayını geri çekti.','Mentor consent withdrawn.'],
 industry_affiliation_approved:['Şirket mentor bağlantısı onaylandı.','Company mentor affiliation approved.'],
 industry_affiliation_rejected:['Şirket mentor bağlantısı reddedildi.','Company mentor affiliation rejected.'],
 industry_capacity_increase_requested:['Yeni kapasite onayı istendi.','New capacity consent requested.'],
 industry_mentor_removed:['Şirket mentor bağlantısı kaldırıldı.','Company mentor affiliation removed.']
};
function ubNotifyText(n){return UBT(...(ubNotificationText[n.event_type]||['Yeni platform bildirimi.','New platform notification.']));}
function ubNotificationRoute(n){
    const type=String(n.event_type||''),p=n.payload||{};
    if(type==='help_asked'||type==='help_answered')return ubPath('help')+'#ticket-'+ubSafeId(p.id);
    if(type.startsWith('campus_')&&ubSafeId(p.request_id))return ubPath('campus')+'?id='+ubSafeId(p.request_id);
    if(type.startsWith('academic_profile_'))return ubPath('profile');
    if(type==='peer_question_answered'&&ubSafeId(p.course_id))return ubPath('peer-course')+'?id='+ubSafeId(p.course_id)+'&section=questions';
    if(type==='peer_post_commented'&&ubSafeId(p.post_id))return ubPath('peer-community')+'?post_id='+ubSafeId(p.post_id);
    if(type==='peer_post_commented')return ubPath('peer-community');
    if(type.startsWith('peer_'))return ubPath('peer-my');
    if(['mentorship_question_received','mentorship_answer','mentorship_clarification_request','mentorship_student_clarification'].includes(type)&&ubSafeId(p.question_id))return ubPath('mentorship-question')+'?id='+ubSafeId(p.question_id);
    if(type.startsWith('mentorship_verification_')||type==='mentorship_member_assigned'||type==='mentorship_question_received'||type==='mentorship_student_clarification')return ubPath('mentor-dashboard');
    if(type.startsWith('mentorship_'))return ubPath('mentorship');
    if(type.startsWith('industry_'))return ubPath('company-dashboard')+(ubSafeId(p.company_id)?'?company_id='+ubSafeId(p.company_id):'');
    return ubPath('dashboard');
}
function ubNotifyCategory(n){const t=String(n.event_type||'');return t.startsWith('help_')?UBT('Yardım Merkezi','Help Center'):t.startsWith('campus_')?UBT('Kampüs Sesi','Campus Voice'):t.startsWith('peer_')?UBT('Akademik Ağ','Peer Knowledge'):t.startsWith('mentorship_')?UBT('Mentorluk','Mentorship'):t.startsWith('industry_')?UBT('Sektör İş Birliği','Industry Partnerships'):UBT('Profil','Profile');}

function ubYears(id) {
    return ubDurations.get(String(id)) || 4;
}
function ubYearOptions(select,id,selected=select.value,filter=false) {
    const limit = filter && !id ? 6 : ubYears(id);
    select.replaceChildren(new Option(filter ? UBT('Tümü','All') : UBT('Sınıf seçin','Select year'),''));
    for(let year=1;year<=limit;year++) select.add(new Option(UBT(year+'. Sınıf','Year '+year),String(year)));
    select.value = selected && selected<=limit ? String(selected) : '';
}
document.addEventListener('DOMContentLoaded',()=>{
    for(const [dep,key] of [['department','year'],['editDepartment','editYear'],['department_id','level'],['filterDepartment',null]]) {
        const department=document.getElementById(dep);
        if(!department) continue;
        const select=document.getElementById(key);
        function refresh(){
            if(select) ubYearOptions(select,department.value,select.value,key==='level');
            if(key) return;
            const limit=department.value ? ubYears(department.value) : 6;
            for(const radio of document.querySelectorAll('input[name="year"]')){
                radio.disabled=Number(radio.value)>limit;
                radio.closest('label').hidden=radio.disabled;
                if(radio.checked && radio.disabled) document.querySelector('input[name="year"][value=""]').checked=true;
            }
        }
        refresh();
        department.addEventListener('change',refresh,true);
        department.form?.addEventListener('reset',()=>setTimeout(refresh,0));
        new MutationObserver(refresh).observe(department,{childList:true});
    }
});

document.addEventListener('DOMContentLoaded',()=>{
    const title=UBT('Yardım Merkezi · SSS','Help Center · FAQ');
    const link=ubLink('?', 'help','ub-tool help-shortcut');
    link.title=title;
    link.setAttribute('aria-label',title);
    document.querySelector('.ub-tools')?.before(link);
    document.querySelector('.ub-footer-inner nav')?.prepend(ubLink(title,'help'));
});
