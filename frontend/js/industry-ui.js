const I=(action,method='GET',data=null)=>api('/industry.php?islem='+action,method,data);
const IA=(action,method='GET',data=null)=>api('/industry_admin.php?islem='+action,method,data);
const iState=x=>({pending:L('İnceleme bekliyor','Pending'),approved:L('Onaylandı','Approved'),rejected:L('Reddedildi','Rejected'),suspended:L('Askıda','Suspended'),accepted:L('Kabul edildi','Accepted'),declined:L('Reddedildi','Declined'),withdrawn:L('Geri çekildi','Withdrawn'),revoked:L('İptal edildi','Revoked')})[x]||x;
function iInitials(name){return String(name||'?').trim().split(/\s+/).slice(0,2).map(x=>Array.from(x)[0]||'').join('').toUpperCase()||'?';}
function iCompanyCard(parent,c,showStatus=false){
    const card=mCard(parent,null,null);
    const head=E('div','industry-header'),logo=E('div','industry-logo',iInitials(c.name)),info=E('div');
    info.append(E('h3','',c.name),E('p','peer-meta',c.industry));head.append(logo,info);card.append(head);
    if(showStatus)card.append(pill(iState(c.partnership_status)));else card.append(pill(L('Onaylı iş ortağı','Approved partner')));
    if(c.description)card.append(E('p','peer-body',c.description));
    mText(card,L('İletişim (kurumsal)','Public contact'),c.contact_email);
    const row=E('div','peer-row'),site=safeLink(L('Web sitesi','Website'),c.website);if(site)row.append(site);
    const url=safeHttpUrl(c.logo_url);if(url){const load=B(L('Logoyu göster','Show logo'),()=>{
        const img=E('img');img.alt=c.name;img.referrerPolicy='no-referrer';img.onerror=()=>{logo.replaceChildren();logo.textContent=iInitials(c.name);};img.src=url;logo.replaceChildren(img);load.disabled=true;
    });row.append(load);const link=safeLink(L('Logo bağlantısı','Logo link'),url);if(link)row.append(link);}
    card.append(row);return card;
}
function iField(value,maxLength,required=true){return {value:value??'',maxLength,required};}
function iProfileFields(c={}){
    return [
      mf('name','Şirket adı','Company name','text',iField(c.name,200)),
      mf('industry','Sektör','Industry','text',iField(c.industry,100)),
      mf('description','Açıklama','Description','textarea',iField(c.description,4000)),
      mf('website','Kurumsal web sitesi','Company website','url',iField(c.website,2000)),
      mf('contact_email','Herkese açık kurumsal e-posta','Public company contact email','email',iField(c.contact_email,150)),
      mf('logo_url','Logo URL (isteğe bağlı)','Logo URL (optional)','url',iField(c.logo_url,2000,false)),
      mf('evidence_description','Kurumsal kimlik ve temsil yetkisi kanıtı','Evidence of company identity and authority','textarea',iField('',4000)),
      mf('evidence_url','Kanıt bağlantısı (isteğe bağlı)','Evidence link (optional)','url',iField('',2000,false))
    ];
}
function iCapacityStats(parent,m){
    const row=E('div','industry-capacity');
    for(const [label,value] of [[L('Taahhüt','Offered'),m.offered_capacity],[L('Rezerve','Reserved'),m.reserved_capacity],[L('Kalan','Remaining'),m.remaining_capacity]]){
      const x=E('div','mentor-metric');x.append(E('strong','',value??'—'),E('span','peer-meta',label));row.append(x);
    }parent.append(row);
}
function iAction(parent,caption,endpoint,method,data,refresh,confirmation=null,cls='peer-btn'){
    return mAction(parent,caption,async()=>{await I(endpoint,method,data);mSuccess();await refresh();},cls,confirmation);
}
async function iInit(auth=true){
    await initPeer();if(peerUser?.role==='admin')$('industry-admin-link').hidden=false;
    const out=$('mentor-root');if(auth&&!peerUser){empty(out,L('Devam etmek için giriş yapın.','Sign in to continue.'));out.append(A(L('Giriş yap','Sign in'),authLink(),'peer-btn primary'));return null;}return out;
}
