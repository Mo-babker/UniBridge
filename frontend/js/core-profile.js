const el = id => document.getElementById(id);
const tr = (turkish, english) => currentLanguage==='en' ? english : turkish;
function report(text,error=false) { el('message').textContent=text;el('message').dataset.error=String(error); }
function stateLabel(status) {
    return ({pending:tr('Onay bekliyor','Pending review'),approved:tr('Onaylandı','Approved'),rejected:tr('Reddedildi','Rejected')})[status] || tr('Henüz oluşturulmadı','Not created');
}
function fillDepartments(select,items) {
    select.replaceChildren(new Option(tr('Bölüm seçin','Select a department'),''));
    items.forEach(d=>select.add(new Option(ubDisplay([d.universite_adi,d.fakulte_adi,d.name].filter(Boolean).join(' / ')),d.id)));
}
function syncMentorFields() {
    const alumni=el('alumni').checked, pro=el('professional').checked;
    el('alumni-fields').classList.toggle('core-hidden',!alumni);
    el('professional-fields').classList.toggle('core-hidden',!pro);
    ['alumni-department','graduation'].forEach(id=>el(id).required=alumni);
    ['title','industry','experience'].forEach(id=>el(id).required=pro);
}
function academicState(p) {
    el('academic-status').textContent=stateLabel(p?.review_status) + (p?.mentorship_eligible ? ' · '+tr('Mentorluk için uygun','Eligible for mentorship') : ' · '+tr('Mentorluk henüz etkin değil','Mentorship not enabled'));
}
async function loadNotifications() {
    const out=el('notifications'),r=await apiIstegi('/notifications.php?islem=list');out.replaceChildren();
    if(!r.basari){out.textContent=r.mesaj;return;}
    if(!r.veri.items.length)out.append(ubNode('p','',tr('Bildirim yok.','No notifications.')));
    for(const n of r.veri.items.slice(0,3)){
        const row=ubNode('div','core-item');row.append(ubNode('span','',ubNotifyText(n)),ubNode('small','',ubDate(n.created_at)));
        if(!n.read_at)row.append(ubBtn(tr('Okundu','Mark as read'),async()=>{const res=await apiIstegi('/notifications.php','PUT',{id:n.id});if(res.basari){await loadNotifications();await ubRefreshBadge();}else report(res.mesaj,true);}));
        out.append(row);
    }
    out.append(ubLink(tr('Tüm bildirimler','All notifications'),'notifications','ub-btn'));
}
document.addEventListener('DOMContentLoaded',async()=>{
    const user=await refreshCurrentUser();if(!user){location.href='giris.html';return;}
    el('identity').textContent=user.name+' · '+user.email;
    el('logout').onclick=logoutUser;
    el('graduation').max=String(new Date().getFullYear());
    el('academic-card').hidden=user.role==='admin';
    const result=await apiIstegi('/universiteler.php?islem=bolumler');if(!result.basari){report(result.mesaj,true);return;}
    const departments=result.veri.map(b=>({id:b.id,name:b.ad,universite_adi:b.universite_adi,fakulte_adi:b.fakulte_adi}));
    fillDepartments(el('department'),departments);fillDepartments(el('alumni-department'),departments);
    if(user.academic_profile){el('department').value=user.academic_profile.department_id;ubYearOptions(el('year'),el('department').value,user.academic_profile.academic_year);}
    academicState(user.academic_profile);
    const mentor=await apiIstegi('/profile.php?islem=mentor');if(!mentor.basari){report(mentor.mesaj,true);return;}
    const m=mentor.veri;el('mentor-status').textContent=stateLabel(m?.verification_status);
    if(m){
        el('alumni').checked=!!Number(m.alumni);el('professional').checked=!!Number(m.professional);
        for(const [id,key] of Object.entries({'alumni-department':'alumni_department_id',graduation:'graduation_year',title:'professional_title',employer:'employer',industry:'industry',experience:'experience',expertise:'expertise',languages:'languages',availability:'availability',interests:'interests'}))el(id).value=m[key]??'';
    }
    if(m?.verification_status==='approved'){el('mentor-form').querySelectorAll('input,select,textarea,button').forEach(x=>x.disabled=true);}
    syncMentorFields();el('alumni').onchange=syncMentorFields;el('professional').onchange=syncMentorFields;
    el('academic-form').onsubmit=async e=>{e.preventDefault();const r=await apiIstegi('/profile.php?islem=academic','PUT',{department_id:Number(el('department').value),academic_year:Number(el('year').value)});if(r.basari)academicState(r.veri);report(r.mesaj,!r.basari);};
    el('mentor-form').onsubmit=async e=>{e.preventDefault();const r=await apiIstegi('/profile.php?islem=mentor','PUT',{alumni:el('alumni').checked,professional:el('professional').checked,alumni_department_id:Number(el('alumni-department').value)||null,graduation_year:Number(el('graduation').value)||null,professional_title:el('title').value,employer:el('employer').value,industry:el('industry').value,experience:el('experience').value,expertise:el('expertise').value,languages:el('languages').value,availability:el('availability').value,interests:el('interests').value});if(r.basari)el('mentor-status').textContent=stateLabel(r.veri.verification_status);report(r.mesaj,!r.basari);};
    await loadNotifications();
});
