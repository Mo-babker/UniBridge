// Campus Voice. Display submissions as text, including values from the catalog.
document.addEventListener('DOMContentLoaded',async()=>{
 const t=UBT, query=new URLSearchParams(location.search), id=ubSafeId(query.get('id'));
 const view=query.get('view')||'list',out=UB('campus-view'),nav=UB('campus-nav');
 const get=action=>ubApi('/campus.php?islem='+action);
 const post=(action,data)=>ubApi('/campus.php?islem='+action,'POST',data);
 function node(tag,cls='',value){
    const n=document.createElement(tag);n.className=cls;
    if(value!=null)n.textContent=value;
    return n;
 }
 function wrap(cls,...children){const el=node('div',cls);el.append(...children);return el;}
 const row=(...x)=>wrap('ub-row',...x),grid=(...x)=>wrap('ub-grid',...x);
 const card=(...x)=>wrap('ub-card ub-stack',...x), muted=x=>node('p','cv-muted',x);
 const h=x=>node('h2','',x),p=x=>node('p','',x),link=(x,q='',cls='ub-link')=>ubLink(x,'campus',cls,q);
 const states={new:t('Yeni','New'),review:t('İnceleniyor','In review'),working:t('İşlemde','In progress'),solved:t('Çözüldü','Resolved'),rejected:t('Reddedildi','Rejected')};
 const kinds={issue:t('Şikâyet','Issue'),idea:t('Öneri','Suggestion')};
 const priorities={1:t('Normal','Normal'),2:t('Yüksek','High'),3:t('Kritik','Critical')};
 const badge=s=>node('span','cv-state '+s,states[s]);
 const rating=x=>x==null?'—':Number(x).toFixed(1)+' / 5';
 const name=s=>s?t(s.tr,s.en):'—';
 const go=q=>location.assign(ubPath('campus')+q);
 const error=e=>{ubStatus(e.message,true);UB('ub-page-status')?.scrollIntoView({block:'center'});};
 function btn(label,fn,primary=false){
    const b=ubBtn(label,async()=>{b.disabled=true;try{await fn();}catch(e){error(e);}finally{b.disabled=false;}},'ub-btn'+(primary?' primary':''));
    return b;
 }
 function field(label,key,options=null,value='',limit=120,optional=false){
    const l=node('label','',label);
    const x=node(options==='area'?'textarea':typeof options==='object'&&options?'select':'input');
    if(x.tagName==='SELECT')for(const [v,text] of Object.entries(options))x.add(new Option(text,v));
    else if(options&&options!=='area')x.type=options;
    if(['text','textarea','search'].includes(x.type))x.maxLength=limit;
    x.name=key;x.required=!optional;
    if(value!==''&&value!=null)x.value=value;
    l.append(x);return l;
 }
 function form(label,fn,...fields){
    const f=node('form','ub-stack'),b=node('button','ub-btn primary',label);
    b.type='submit';f.append(...fields,b);
    f.onsubmit=async e=>{
        e.preventDefault();b.disabled=true;
        try{
            const data=Object.fromEntries(new FormData(f));
            for(const k in data)if(typeof data[k]==='string')data[k]=data[k].trim();
            await fn(data);
        }catch(err){error(err);}finally{b.disabled=false;}
    };return f;
 }
 function login(){const a=node('a','ub-btn',t('Katılmak için giriş yapın','Sign in to participate'));a.href=ubLoginUrl();return a;}
 function summary(r){
    return card(row(badge(r.stage),muted(kinds[r.kind]),+r.priority>1?badgePriority(r):''),
      link(r.title,'?id='+r.id),muted(name(byId[r.service_id])+' · '+r.place),p(r.body.slice(0,135)+(r.body.length>135?'…':'')),
      muted(r.votes+t(' destek · ',' supporters · ')+r.comments+t(' yorum',' comments')));
 }
 function badgePriority(r){return node('strong','cv-muted',priorities[r.priority]);}
 let info,byId;
 try{
    info=await get('services');
    byId=Object.fromEntries(info.services.map(s=>[s.id,s]));
    const {stats,services,admin,mod,scope,uid,now}=info;
    const student=uid&&!admin;
    const active=services.filter(s=>+s.active);
    const catalog=Object.fromEntries(active.map(s=>[s.id,name(s)]));
    if(!out){
        const home=UB('campus-preview');
        const list=await get('list&stage=open');
        const featured=grid(...list.items.slice(0,3).map(summary));
        if(!list.items.length)ubEmpty(featured,t('Henüz açık talep yok.','No open requests yet.'));
        const metrics=grid(...[ [stats.students,t('Öğrenci','Students')],[stats.solved,t('Çözülen talep','Resolved requests')],
          [stats.mentors,t('Mentorlar','Mentors')],[stats.companies,t('Şirketler','Companies')],[stats.resources,t('Kaynaklar','Resources')],
          [services.reduce((sum,s)=>sum+Number(s.total),0),t('Bu ayki değerlendirmeler','Reviews this month')]]
          .map(([v,l])=>card(node('strong','cv-number',ubNum(v)),muted(l))));
        home.append(wrap('ub-stack',h(t('Gündemdeki talepler','Top open requests')),featured,
          h(t('Kampüs hizmetleri','Campus services')),grid(...active.slice(0,3).map(s=>card(link(name(s),'?view=services&service='+s.id),
            node('strong','cv-number',rating(s.average)),muted(s.total+t(' değerlendirme',' reviews'))))),metrics));
        const sections=grid(card(h(t('Son paylaşımlar','Latest posts')),...info.activity.map(x=>ubLink(x.title,'peer-community','ub-link','?post_id='+x.id)),ubLink(t('Akademik topluluk →','Academic community →'),'peer-community')),
          card(h(t('Mentorluk programları','Mentorship programs')),...info.cycles.map(x=>p(x.name+' · '+x.start_date+' — '+x.end_date)),ubLink(t('Mentorluğu keşfet →','Explore mentorship →'),'mentorship')));
        sections.classList.add('two');
        home.firstChild.insertBefore(sections,metrics);
        return;
    }
    function tab(key,label){nav.append(link(label,'?view='+key,'ub-btn'+(view===key&&!id?' primary':'')));}
    tab('list',t('Talepler','Requests'));tab('solved',t('Çözülenler','Resolved'));tab('services',t('Hizmetler','Services'));
    if(student){tab('mine',t('Katkılarım','My activity'));tab('new',t('+ Talep oluştur','+ New request'));}
    if(admin||scope||mod)tab('admin',t('Yönetim','Manage'));
    if(!uid)nav.append(login());
    async function pages(root,path,render){
        const result=wrap('ub-stack'),pager=wrap('ub-row');root.append(result,pager);
        async function load(page){
            try{
                const data=await get(path+'&sayfa='+page);
                result.replaceChildren(...data.items.map(render));
                if(!data.items.length)ubEmpty(result,t('Henüz kayıt yok.','No entries yet.'));
                if(page>1||data.has_more)ubPager(pager,data,load);
            }catch(e){error(e);}
        }
        await load(1);
    }
    function report(target,item){
        if(!uid)return '';
        return btn(t('Bildir','Report'),async()=>{
            const reason=prompt(t('Bildirim nedeni','Reason for report'))?.trim();
            if(reason){await post('report',{target,id:item,reason});ubStatus(t('Bildiriminiz alındı.','Report submitted.'));}
        });
    }
    const save=async(action,data)=>{await post(action,data);location.reload();};
    if(id){
        const r=await get('detail&id='+id);
        const tools=row(),panel=card(row(badge(r.stage),badgePriority(r),muted(kinds[r.kind])),h(r.title),
          muted([name(byId[r.service_id]),r.place,r.author||t('Anonim','Anonymous'),ubDate(r.created)].join(' · ')),p(r.body));
        if(r.requester&&!r.author)panel.append(muted(t('Yalnızca yetkili görünümü · ','Staff only · ')+r.requester));
        if(r.photo){const img=node('img');img.src='data:image/jpeg;base64,'+r.photo;img.alt=r.title;panel.append(img);}
        panel.append(muted(r.votes+t(' destek',' supporters')),tools);
        const toggle=(key,flag)=>save(key,{id,value:+flag?0:1});
        if(student){
            if(!+r.own&&!['solved','rejected'].includes(r.stage))tools.append(btn(+r.supported?t('Desteği geri çek','Withdraw support'):
                r.kind==='issue'?t('Ben de bu sorunu yaşıyorum','I have this issue too'):t('Bu öneriyi destekliyorum','Support this idea'),()=>toggle('support',r.supported),true));
            tools.append(btn(+r.following?t('Takibi bırak','Unfollow'):t('Takip et','Follow'),()=>toggle('follow',r.following)));
        }
        tools.append(report('request',id));out.append(panel);
        if(r.stage==='solved'){
            const check=card(h(t('Sorun çözüldü mü?','Was this resolved?')),p(+r.responses?Math.round(100*r.positive/r.responses)+'% · '+r.responses+t(' yanıt',' responses'):t('Henüz yanıt yok','No responses yet')));
            if(student&&(+r.own||+r.supported)){
                check.append(row(...[1,0].map(value=>btn(value?t('Evet','Yes'):t('Devam ediyor','Still unresolved'),()=>save('confirm',{id,value}),String(r.confirmed)===String(value)))));
            }
            out.append(check);
        }
        out.append(h(t('Süreç ve yorumlar','Timeline and comments')),card(badge('new'),muted(ubDate(r.created))));
        for(const ev of r.events)out.append(card(row(ev.stage?badge(ev.stage):'',muted((ev.author||t('Anonim','Anonymous'))+' · '+ubDate(ev.created))),p(ev.body),ev.stage?'':row(report('comment',ev.id))));
        if(student)out.append(card(form(t('Yorum gönder','Comment'),d=>save('comment',{id,...d}),field(t('Yorum','Comment'),'body','area','',700))));
        if(admin||scope===+r.service_id){
            const {new:unused,...opts}=states;
            out.append(card(h(t('Resmî yanıt','Official response')),form(t('Güncelle ve bildir','Update and notify'),d=>save('status',{...d,id,revision:r.revision}),
              grid(field(t('Durum','Status'),'stage',opts,r.stage==='new'?'review':r.stage),field(t('Öncelik','Priority'),'priority',priorities,r.priority),
               field(t('Sorumlu birim','Responsible unit'),'unit',null,r.unit)),field(t('Yanıt veya ret gerekçesi','Reply or reason for rejection'),'body','area','',1000))));
        }
        return;
    }
    if(view==='new'){
        if(!student){out.append(uid?t('Öğrenci hesabı gerekli','Student account required'):login());return;}
        const similar=wrap('ub-stack');
        const f=form(t('Yayınla','Publish'),async d=>{
            if(d.photo.size){
                if(d.photo.size>8000000)throw Error(t('En fazla 8 MB','Maximum 8 MB'));
                const image=await createImageBitmap(d.photo),canvas=node('canvas');
                for(const size of [960,700,480,320,200]){
                    const scale=Math.min(1,size/Math.max(image.width,image.height));
                    canvas.width=Math.max(1,image.width*scale);canvas.height=Math.max(1,image.height*scale);
                    canvas.getContext('2d').drawImage(image,0,0,canvas.width,canvas.height);
                    d.photo=canvas.toDataURL('image/jpeg',0.68).split(',')[1];
                    if(d.photo.length<44000)break;
                }
                image.close();
            }else delete d.photo;
            go('?id='+(await post('create',d)).id);
        },field(t('Başlık','Title'),'title',null,'',150),similar,grid(field(t('Tür','Type'),'kind',kinds),
          field(t('Kategori','Category'),'service_id',catalog),field(t('Konum','Location'),'place')),
          field(t('Açıklama','Description'),'body','area','',2000),
          field(t('Fotoğraf • isteğe bağlı','Photo • optional'),'photo','file','',0,true),
          field(t('Adımı öğrencilerden gizle (yetkililer görebilir)','Hide my name from students (visible to authorized staff)'),'anonymous','checkbox','',0,true));
        const places=node('datalist');places.id='cv-places';
        for(const place of info.places)if(+place.active)places.append(new Option(place.name,place.name));
        f.elements.place.setAttribute('list',places.id);f.append(places);
        f.elements.photo.accept='image/jpeg,image/png,image/webp';
        let timer,seq=0;
        f.elements.title.oninput=()=>{
            const n=++seq,term=f.elements.title.value.trim().split(/\s+/).sort((a,b)=>b.length-a.length)[0];
            clearTimeout(timer);similar.replaceChildren();
            if(term.length>=3)timer=setTimeout(async()=>{
                try{
                    const res=await get('list&stage=open&q='+encodeURIComponent(term));
                    if(seq===n&&res.items.length)similar.append(muted(t('Benzer talepler','Similar requests')),...res.items.slice(0,3).map(r=>link(r.title,'?id='+r.id)));
                }catch(e){error(e);}
            },300);
        };
        out.append(card(h(t('Yeni talep','New request')),muted(t('İçerik herkese açıktır. Kişisel bilgi paylaşmayın. Acil durumlarda doğrudan yetkililere ulaşın.','Public content. Omit personal information. In emergencies contact the authorities directly.')),f));return;
    }
    const review=v=>card(row(muted(name(byId[v.service_id])+' · '+v.period),node('strong','',rating(v.rating))),p(v.body),row(report('review',v.id)));
    if(view==='services'){
        const s=byId[ubSafeId(query.get('service'))];
        out.append(h(t('Hizmet değerlendirmeleri','Service reviews')+' · '+now));
        if(!s){
            out.append(grid(...active.map(x=>{
                const delta=x.average!=null&&x.previous!=null?(x.average-x.previous).toFixed(1):null;
                return card(link(name(x),'?view=services&service='+x.id),node('strong','cv-number',rating(x.average)),muted(x.total+t(' değerlendirme',' ratings')),
                  muted(t('Önceki aya göre ','Monthly change ')+(delta===null?'—':(delta>0?'+':'')+delta)));
            })));return;
        }
        out.append(h(name(s)),muted(rating(s.average)+' · '+s.total+t(' değerlendirme',' ratings')));
        if(student&&+s.active){
            const scores=JSON.parse(s.mine||'[]');
            const fields=s.criteria.split('|').map((part,i)=>{
                const l=field(t(...part.split('/')),'score'+i,{'':t('Seçin','Select'),1:'★',2:'★★',3:'★★★',4:'★★★★',5:'★★★★★'},scores[i]);
                if(!scores[i])l.querySelector('select').value='';
                return l;
            });
            out.append(card(muted(t('Ayda bir değerlendirme. Bu ayki puanınızı güncelleyebilirsiniz.','One review per month. You can edit your current rating.')),
              form(s.mine?t('Puanı güncelle','Update rating'):t('Değerlendir','Submit rating'),d=>save('rate',{service_id:s.id,scores:fields.map((_,i)=>Number(d['score'+i])),body:d.body}),
              grid(...fields),field(t('Yorum (isteğe bağlı)','Optional comment'),'body','area',s.mytext,400,true))));
        }
        await pages(out,'reviews&id='+s.id,review);return;
    }
    if(view==='admin'){
        if(!mod&&!scope)throw Error(t('Yetki gerekli','Access restricted'));
        out.append(grid(...[[stats.total,t('Talep','Requests')],[stats.solved,t('Çözülen','Resolved')],
          [stats.hours==null?'—':Math.round(stats.hours),t('Ortalama çözüm süresi (saat)','Mean resolution time (hours)')],
          [stats.success==null?'—':Math.round(stats.success)+'%',t('Çözüm onayı','Resolution confirmation')+' · '+stats.responses]]
          .map(([v,label])=>card(node('strong','cv-number',v),muted(label)))));
        if(info.categories.length){
            const overview=card(h(t('Birimlere göre talepler','Requests by service')));
            for(const x of info.categories){
                const bar=node('progress');bar.max=stats.total;bar.value=x.total;bar.setAttribute('aria-label',name(byId[x.service_id]));
                overview.append(row(link(name(byId[x.service_id]),'?view=list&service_id='+x.service_id),bar,muted(x.total+' · '+x.pending+t(' açık',' open'))));
            }
            out.append(overview);
        }
        if(admin){
            const manage=node('details','ub-card');manage.append(node('summary','',t('Hizmetler ve yetkilendirme','Services and permissions')));
            manage.append(form(t('Yetkiyi kaydet','Save permission'),d=>save('staff',d),field('E-mail','email','email','',200),
              field(t('Birim yetkilisi veya moderatör','Service manager or moderator'),'access',{...catalog,moderator:t('Moderatör','Moderator'),remove:t('Yetkiyi kaldır','Revoke access')})));
            const serviceForm=s=>form(s?t('Kaydet','Save'):t('Hizmet ekle','Add service'),d=>save('service',{...d,id:s?.id}),
              grid(field('Türkçe','tr',null,s?.tr,100),field('English','en',null,s?.en,100),
              s?field(t('Durum','Status'),'active',{0:t('Kapalı','Inactive'),1:t('Açık','Active')},s.active):''));
            const placeForm=x=>form(x?t('Kaydet','Save'):t('Konum ekle','Add location'),d=>save('place',{...d,id:x?.id}),
              grid(field(t('Konum','Location'),'name',null,x?.name),x?field(t('Durum','Status'),'active',{0:t('Kapalı','Inactive'),1:t('Açık','Active')},x.active):''));
            manage.append(h(t('Konumlar','Locations')),placeForm(),...info.places.map(placeForm),
              h(t('Hizmetler','Services')),serviceForm(),...services.map(serviceForm));out.append(manage);
        }
        if(mod){
            const reports=await get('reports');
            if(reports.length)out.append(h(t('Bildirimler','Reports')));
            for(const r of reports)out.append(card(muted(r.reason),p(r.content),r.target==='request'?link(t('İncele','Inspect'),'?id='+r.item):'',
              row(...[0,1].map(hide=>btn(hide?t('Gizle','Hide'):t('Kapat','Dismiss'),()=>save('moderate',{target:r.target,id:r.item,hide}))))));
        }
        out.append(h(t('Güncellemek için bir talep seçin','Choose a request to update')));
    }
    if(view==='mine'){
        if(!uid){out.append(login());return;}
        const reviews=node('details','ub-card');reviews.append(node('summary','',t('Değerlendirmelerim','My ratings')));
        out.append(reviews);await pages(reviews,'mine',review);
    }
    const filters=grid();
    const results=wrap('ub-stack');
    const f=form(t('Ara','Search'),data=>{
        const q=new URLSearchParams({view});
        for(const [k,v] of Object.entries(data))if(v)q.set(k,v);
        go('?'+q);
    },filters);
    const all=t('Tümü','All');
    function filter(label,k,choices,def=''){
        const el=field(label,k,choices,query.get(k)||def,120,true);
        if(choices&&Object.hasOwn(choices,''))el.querySelector('select').value=query.get(k)||def;
        filters.append(el);
    }
    filter(t('Talep ara','Search requests'),'q','search');
    filter(t('Konum','Location'),'place','search');
    filter(t('Kategori','Category'),'service_id',{'':all,...catalog},view==='admin'&&scope?String(scope):'');
    if(view!=='solved')filter(t('Durum','Status'),'stage',{'':all,open:t('Açık','Open'),...states});
    filter(t('Tür','Type'),'kind',{'':all,...kinds});
    filter(t('Sıralama','Sort'),'sort',{votes:t('En çok desteklenen','Most supported'),new:t('En yeni','Latest'),urgent:t('Öncelik','Priority')});
    if(view==='mine')filter(t('Katkılarım','Activity'),'mine',{own:t('Taleplerim','My requests'),support:t('Desteklediklerim','Supported'),follow:t('Takip ettiklerim','Following')});
    const data=new URLSearchParams(new FormData(f));
    if(view==='solved')data.set('stage','solved');
    out.append(card(f),results);
    await pages(results,'list&'+data,summary);
 }catch(e){
    if(out)error(e);else console.warn(e.message);
 }
});
