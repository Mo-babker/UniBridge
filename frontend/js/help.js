(() => {
 const t=UBT;
 const topics={
    campus:t('Kampüs yaşamı','Campus life'),
    academic:t('Akademik bilgiler','Academics'),
    voice:t('Kampüs Sesi','Campus Voice'),
    peer:t('Akran bilgi ağı','Peer Knowledge'),
    mentor:t('Mentorluk ve kariyer','Mentorship and careers')
 };
 const all=t('Tüm konular','All topics');
 const search=UB('faq-search');
 const normalize=v=>v.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('ı','i');
 const node=(tag,txt,cls='')=>{const el=document.createElement(tag);el.textContent=txt;el.className=cls;return el};
 const signedLink=()=>{const a=node('a',t('Giriş yap','Sign in'),'ub-link');a.href=ubLoginUrl();return a};
 let category='all',data;
 async function send(action,body,button,status,done){
    button.disabled=true;
    status.textContent=t('Gönderiliyor…','Sending…');
    try{
        const result=await apiIstegi('/help.php?action='+action,'POST',body);
        if(!result.basari){
            status.textContent=result.error==='rate_limited'?t('Lütfen daha sonra tekrar deneyin.','Please try again later.'):t('İşlem yapılamadı. Bilgileri kontrol edin.','Action failed. Check your entries.');
            return;
        }
        status.textContent=t('Kaydedildi.','Saved.');
        await done(result.veri);
    }finally{button.disabled=false}
 }
 function render(){
    const terms=normalize(search.value.trim()).split(/\s+/);
    const subset=data.items.filter(a=>{
        const text=normalize([a.q_tr,a.q_en,a.a_tr,a.a_en,topics[a.category]].join(' '));
        return terms.every(term=>text.includes(term));
    });
    const nav=UB('faq-topics');nav.replaceChildren();
    const matches=k=>subset.filter(a=>k==='all'||a.category===k);
    for(const [key,title] of Object.entries({all,...topics})){
        const button=ubBtn(title,()=>{category=key;render()},'');
        button.setAttribute('aria-pressed',String(category===key));
        button.append(node('span',matches(key).length));
        nav.append(button);
    }
    const list=UB('faq-list');list.replaceChildren();
    const results=matches(category);
    UB('faq-heading').textContent=(topics[category]||t('Sıkça sorulan sorular','Frequently asked questions'))+' · '+results.length;
    if(!results.length){
        ubEmpty(list,t('Bu aramayla eşleşen soru yok.','No matching questions.'));
        list.append(ubBtn(t('Filtreleri temizle','Clear filters'),()=>{category='all';search.value='';render();search.focus()}));
    }
    for(const a of results){
        const card=document.createElement('details');
        const answer=node('div','','help-answer');
        card.append(node('summary',t(a.q_tr,a.q_en)),answer);
        answer.append(node('p',t(a.a_tr,a.a_en)));
        if(a.link&&(/^[a-z-]+\.html(\?view=\w+)?$/.test(a.link)||/^https:\/\/([a-z]+\.)*(atauni\.edu\.tr|turkiye\.gov\.tr)\//.test(a.link))){
            const external=a.link.startsWith('https:');
            const link=node('a',external?new URL(a.link).hostname+' ↗':t('İlgili sayfayı aç →','Open related page →'),'ub-link');
            link.href=a.link;
            if(external){link.target='_blank';link.rel='noopener noreferrer'}
            answer.append(link);
        }
        const votes=node('div','','help-votes');
        votes.append(node('span',t('Bu yanıt yardımcı oldu mu?','Was this answer helpful?')));
        const status=node('span','');status.setAttribute('role','status');
        if(data.signed){
            for(const [value,label] of [[1,t('Evet','Yes')],[0,t('Hayır','No')]]){
                const b=ubBtn(label,async()=>{
                    const buttons=votes.querySelectorAll('button');
                    buttons.forEach(x=>x.disabled=true);
                    try{
                        await send('vote',{id:a.id,useful:value},b,status,()=>{
                            if(data.admin){
                                if(a.vote!=null)a[+a.vote?'positives':'negatives']--;
                                a[value?'positives':'negatives']++;
                                totals();
                            }
                            a.vote=value;
                            buttons.forEach(x=>x.setAttribute('aria-pressed',String(x===b)));
                        });
                    }finally{buttons.forEach(x=>x.disabled=false)}
                });
                b.setAttribute('aria-pressed',String(a.vote!=null&&+a.vote===value));
                votes.append(b);
            }
        }else votes.append(signedLink());
        votes.append(status);
        const counts=node('small','');
        function totals(){counts.textContent=t('Evet','Yes')+' '+a.positives+' · '+t('Hayır','No')+' '+a.negatives}
        if(data.admin){totals();votes.append(counts)}
        answer.append(votes);list.append(card);
    }
 }
 function form(action,id,fields,label){
    const f=document.createElement('form');
    for(const [key,name,limit] of fields){
        const field=document.createElement(limit?'textarea':'select');
        field.name=key;field.required=true;
        if(limit){field.maxLength=limit;field.rows=limit===300?2:4}
        else for(const [value,text] of Object.entries(topics))field.add(new Option(text,value));
        const wrapper=node('label',name);wrapper.append(field);f.append(wrapper);
    }
    const b=node('button',label,'ub-btn primary');
    const message=node('span','');message.setAttribute('role','status');
    f.append(b,message);
    f.onsubmit=e=>{
        e.preventDefault();
        const body=Object.fromEntries(new FormData(f));body.id=id;
        if(Object.values(body).some(v=>typeof v==='string'&&!v.trim())){message.textContent=t('Alanları doldurun.','Fill in all fields.');return}
        if(action==='publish'&&!confirm(t('Her iki dildeki metin herkese açık olacak. Kişisel bilgileri kaldırdınız mı?','Both versions will be public. Have you removed personal information?')))return;
        if(action==='withdraw'&&!confirm(t('SSS kaydı ve oyları silinsin mi? Özel yazışma korunur.','Remove this FAQ and its votes? The private exchange will remain.')))return;
        send(action,body,b,message,r=>load('ticket-'+(r?.id||id)));
    };
    return f;
 }
 function tickets(){
    const section=UB('help-tickets');section.replaceChildren();
    const admin=data.admin;
    const pending=data.questions.filter(q=>!q.answer).length;
    UB('ask-title').textContent=admin?t('Bekleyen sorular','Pending questions')+' · '+pending:t('Yanıtı bulamadınız mı?','Still need help?');
    UB('ask-jump').textContent=admin?t('Soruları yönet','Manage questions'):t('Soru gönder','Ask a question');
    section.append(node('h2',admin?t('Gelen sorular','Incoming questions'):t('Sorularım','My questions')));
    if(!admin){
        section.append(node('p',t('Sorunuzu yalnızca siz ve yöneticiler görebilir. Şifre veya kimlik bilgisi paylaşmayın.','Only you and administrators can see your question. Do not share passwords or identity details.')));
        if(!data.signed){section.append(signedLink());return}
        section.append(form('ask',0,[['category',t('Konu','Topic')],['question',t('Sorunuz','Your question'),1200]],t('Gönder','Submit')));
    }
    if(!data.questions.length) section.append(node('p',t('Henüz soru yok.','No questions yet.')));
    for(const q of data.questions){
        const item=node('article','','help-ticket');item.id='ticket-'+q.id;
        item.append(node('small',topics[q.category]+' · '+ubDate(q.created_at)+' · '+(q.answer?t('Yanıtlandı','Answered'):t('Yanıt bekliyor','Awaiting reply'))),node('h3',q.question));
        if(q.answer)item.append(node('p',q.answer));
        if(admin){
            if(!q.answer)item.append(form('reply',q.id,[['answer',t('Özel yanıt','Private reply'),3000]],t('Yanıtla','Reply')));
            else if(q.published)item.append(form('withdraw',q.id,[],t('SSS’den kaldır','Remove from FAQ')));
            else{
                const draft=document.createElement('details');
                draft.append(node('summary',t('SSS için anonim metin hazırla','Prepare anonymous FAQ')),form('publish',q.id,[
                    ['q_tr',t('Türkçe soru','Question in Turkish'),300],['a_tr',t('Türkçe yanıt','Answer in Turkish'),3000],
                    ['q_en',t('İngilizce soru','Question in English'),300],['a_en',t('İngilizce yanıt','Answer in English'),3000]
                ],t('SSS’de yayınla','Publish FAQ')));
                item.append(draft);
            }
        }
        section.append(item);
    }
 }
 async function load(anchor){
    const res=await apiIstegi('/help.php');
    if(!res.basari){
        ubStatus(t('Yardım merkezi yüklenemedi. Bağlantıyı ve 006_help.sql kurulumunu kontrol edin.','Help Center unavailable. Check connectivity and installation of 006_help.sql.'),true);
        return;
    }
    data=res.veri;render();tickets();
    if(anchor)UB(anchor)?.scrollIntoView({block:'start'});
 }
 search.placeholder=t('Ders kaydı, yemekhane, mentorluk…','Course registration, dining, mentorship…');
 search.setAttribute('aria-label',t('Sorularda ara','Search questions'));
 search.oninput=()=>{if(data)render()};
 document.addEventListener('DOMContentLoaded',()=>load(location.hash.slice(1)));
})();
