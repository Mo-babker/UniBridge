const el=id=>document.getElementById(id);
const tr=(turkish,english)=>currentLanguage==='en'?english:turkish;
function report(message,error=false){el('message').textContent=message;el('message').dataset.error=String(error);}
let page=1, departments=[];
function itemText(text,tag='span'){const e=document.createElement(tag);e.textContent=text;return e;}
async function loadReviews(){
    const list=el('reviews');list.replaceChildren(itemText(tr('Yükleniyor…','Loading…')));
    const r=await apiIstegi('/profile.php?islem=pending&sayfa='+page);list.replaceChildren();
    if(!r.basari){report(r.mesaj,true);return;}
    el('previous').disabled=page===1;el('next').disabled=r.veri.length<50;
    if(!r.veri.length){list.append(itemText(tr('Bekleyen profil yok.','No pending profiles.')));return;}
    r.veri.forEach(p=>{
        const row=document.createElement('article');row.className='core-item';
        row.append(itemText(p.ad_soyad,'strong'),itemText(p.email+' · '+(p.ogrenci_no||'—'),'small'),itemText([p.university_name,p.faculty_name,p.department_name].join(' / ')),itemText(tr('Yıl: ','Year: ')+p.academic_year,'small'));
        const actions=document.createElement('div');actions.className='row-actions';
        for(const [status,caption] of [['approved',tr('Onayla','Approve')],['rejected',tr('Reddet','Reject')]]) {
            const b=document.createElement('button');b.className='btn '+(status==='approved'?'btn-primary':'btn-reject');b.textContent=caption;
            b.onclick=async()=>{
                if(!confirm(tr('İnceleme kararını kaydedilsin mi?','Save this review decision?')))return;
                const res=await apiIstegi('/profile.php?islem=review','PUT',{user_id:p.user_id,revision:p.revision,status});
                report(res.mesaj,!res.basari);await loadReviews();
            };actions.append(b);
        }row.append(actions);list.append(row);
    });
}
function renderDepartments(){
    const target=el('eligibility');target.replaceChildren();
    const query=el('filter').value.toLocaleLowerCase();
    const visible=departments.filter(d=>[d.university_name,d.faculty_name,d.department_name].join(' ').toLocaleLowerCase().includes(query));
    if(!visible.length){target.append(itemText(tr('Bölüm bulunamadı.','No departments found.')));return;}
    visible.forEach(d=>{
        const row=document.createElement('div');row.className='core-item';
        const label=document.createElement('label'),box=document.createElement('input');box.type='checkbox';box.checked=!!Number(d.enabled);
        label.append(box,document.createTextNode(d.department_name));
        row.append(label,itemText(d.university_name+' / '+d.faculty_name,'small'));
        box.onchange=async()=>{
            const before=!!Number(d.enabled), enabled=box.checked;
            if(!confirm(tr('Bölüm uygunluğunu değiştirilsin mi?','Change department eligibility?'))){box.checked=before;return;}
            box.disabled=true;
            const r=await apiIstegi('/profile.php?islem=eligibility','PUT',{department_id:d.department_id,enabled});
            if(r.basari){d.enabled=enabled;box.checked=enabled;}else box.checked=before;
            box.disabled=false;report(r.mesaj,!r.basari);
        };target.append(row);
    });
}
document.addEventListener('DOMContentLoaded',async()=>{
    const u=await refreshCurrentUser();if(!u||u.role!=='admin'){location.href='giris.html';return;}
    el('logout').onclick=logoutUser;
    el('filter').oninput=renderDepartments;
    el('previous').onclick=()=>{if(page>1){page--;loadReviews();}};
    el('next').onclick=()=>{page++;loadReviews();};
    await loadReviews();
    const r=await apiIstegi('/profile.php?islem=eligibility');if(!r.basari){report(r.mesaj,true);return;}
    departments=r.veri;renderDepartments();
});
