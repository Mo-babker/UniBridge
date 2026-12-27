const el = id => document.getElementById(id);
const tr = (turkish, english) => currentLanguage==='en' ? english : turkish;
function report(text,error=false) { el('message').textContent=text;el('message').dataset.error=String(error); }
function stateLabel(status) {
    return ({pending:tr('Onay bekliyor','Pending review'),approved:tr('Onaylandı','Approved'),rejected:tr('Reddedildi','Rejected')})[status] || tr('Henüz oluşturulmadı','Not created');
}
function fillDepartments(select,items) {
    select.replaceChildren(new Option(tr('Bölüm seçin','Select a department'),''));
    items.forEach(d=>select.add(new Option([d.universite_adi,d.fakulte_adi,d.name].filter(Boolean).join(' / '),d.id)));
}
function syncMentorFields() {
    const alumni=el('alumni').checked, pro=el('professional').checked;
    el('alumni-fields').classList.toggle('core-hidden',!alumni);
    el('professional-fields').classList.toggle('core-hidden',!pro);
    ['alumni-department','graduation'].forEach(id=>el(id).required=alumni);
    ['title','industry'].forEach(id=>el(id).required=pro);
}
function academicState(p) {
    el('academic-status').textContent=stateLabel(p?.review_status) + (p?.mentorship_eligible ? ' · '+tr('Mentorluk için uygun','Eligible for mentorship') : ' · '+tr('Mentorluk henüz etkin değil','Mentorship not enabled'));
}
async function loadNotifications() {
    const out=el('notifications'),r=await apiIstegi('/notifications.php');out.replaceChildren();
    if(!r.basari) {out.textContent=r.mesaj;return;}
    if(!r.veri.length){out.textContent=tr('Bildirim yok.','No notifications.');return;}
    r.veri.forEach(n=>{
        const row=document.createElement('div');row.className='core-item';
        const label=document.createElement('span');
        label.textContent=n.event_type==='academic_profile_approved'?tr('Akademik profiliniz onaylandı.','Your academic profile was approved.'):n.event_type==='academic_profile_rejected'?tr('Akademik profiliniz reddedildi.','Your academic profile was rejected.'):({peer_content_approved:tr('Akademik katkınız onaylandı.','Your academic contribution was approved.'),peer_content_rejected:tr('Akademik katkınız reddedildi.','Your academic contribution was rejected.'),peer_content_hidden:tr('Akademik katkınız gizlendi.','Your academic contribution was hidden.'),peer_question_answered:tr('Sorunuz yanıtlandı.','Your course question was answered.'),peer_post_commented:tr('Gönderinize yorum yapıldı.','Your post received a comment.')})[n.event_type]||n.event_type;
        const date=document.createElement('small');date.textContent=n.created_at;row.append(label,date);
        if(!n.read_at){const btn=document.createElement('button');btn.className='btn btn-primary';btn.textContent=tr('Okundu olarak işaretle','Mark as read');btn.onclick=async()=>{const res=await apiIstegi('/notifications.php','PUT',{id:n.id});if(res.basari)await loadNotifications();else report(res.mesaj,true);};row.append(btn);}
        out.append(row);
    });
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
    if(user.academic_profile){el('department').value=user.academic_profile.department_id;el('year').value=user.academic_profile.academic_year;}
    academicState(user.academic_profile);
    const mentor=await apiIstegi('/profile.php?islem=mentor');if(!mentor.basari){report(mentor.mesaj,true);return;}
    const m=mentor.veri;el('mentor-status').textContent=stateLabel(m?.verification_status);
    if(m){
        el('alumni').checked=!!Number(m.alumni);el('professional').checked=!!Number(m.professional);
        for(const [id,key] of Object.entries({'alumni-department':'alumni_department_id',graduation:'graduation_year',title:'professional_title',employer:'employer',industry:'industry',expertise:'expertise',languages:'languages',availability:'availability',interests:'interests'}))el(id).value=m[key]??'';
    }
    syncMentorFields();el('alumni').onchange=syncMentorFields;el('professional').onchange=syncMentorFields;
    el('academic-form').onsubmit=async e=>{e.preventDefault();const r=await apiIstegi('/profile.php?islem=academic','PUT',{department_id:Number(el('department').value),academic_year:Number(el('year').value)});if(r.basari)academicState(r.veri);report(r.mesaj,!r.basari);};
    el('mentor-form').onsubmit=async e=>{e.preventDefault();const r=await apiIstegi('/profile.php?islem=mentor','PUT',{alumni:el('alumni').checked,professional:el('professional').checked,alumni_department_id:Number(el('alumni-department').value)||null,graduation_year:Number(el('graduation').value)||null,professional_title:el('title').value,employer:el('employer').value,industry:el('industry').value,expertise:el('expertise').value,languages:el('languages').value,availability:el('availability').value,interests:el('interests').value});if(r.basari)el('mentor-status').textContent=stateLabel(r.veri.verification_status);report(r.mesaj,!r.basari);};
    await loadNotifications();
});
