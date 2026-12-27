let focusedPost=ubSafeId(new URLSearchParams(location.search).get("post_id"));
let feedGeneration=0, communityCatalog=null, categories=[];
function categoryOptions(includeAll=true){return (includeAll?[{value:'',text:L('Tümü','All')}]:[{value:'',text:L('Kategori seçin','Select category')}]).concat(categories.map(c=>({value:String(c.id),text:L(c.label_tr,c.label_en)})));}
function postCard(p){
    const card=E('article','peer-card');
    card.append(pill(L(p.label_tr,p.label_en)),E('h3','',p.title),E('p','peer-meta',[p.author_name,p.university_name,p.department_name,p.created_at].filter(Boolean).join(' · ')),E('p','peer-body',p.body));
    if(p.link){const link=safeLink(L('Paylaşılan bağlantıyı aç ↗','Open shared link ↗'),p.link);if(link)card.append(link);}
    if(p.tags?.length){const tags=E('div','peer-row');p.tags.forEach(t=>tags.append(pill('#'+t)));card.append(tags);}
    const row=E('div','peer-row');
    const helpful=B(L('Faydalı ','Helpful ')+number(p.reaction_count),async()=>{
        if(!requireStudent())return;helpful.disabled=true;
        try{const r=await api('/peer_community.php?islem=reaction','POST',{post_id:p.id});helpful.textContent=L('Faydalı ','Helpful ')+number(r.count);helpful.classList.toggle('primary',r.active);helpful.setAttribute('aria-pressed',String(r.active));}catch(e){status(e.message,true);}finally{helpful.disabled=false;}
    });helpful.setAttribute('aria-pressed',String(Number(p.my_reaction)===1));helpful.classList.toggle('primary',Number(p.my_reaction)===1);
    const show=B(number(p.comment_count)+' '+L('yorum','comments'),()=>{const opening=detail.hidden;detail.hidden=!opening;show.setAttribute('aria-expanded',String(opening));if(opening&&!detail.dataset.loaded)loadComments(1);});
    show.setAttribute('aria-expanded','false');row.append(helpful,show);if(student())row.append(reportButton('post',p.id));card.append(row);
    const detail=E('div','peer-details');detail.hidden=true;
    const list=E('div','peer-stack'),pages=E('div');detail.append(list,pages);
    async function loadComments(page){
        busy(list);
        try{const r=await api('/peer_community.php?islem=comments&post_id='+p.id+'&sayfa='+page);list.replaceChildren();
            if(!r.items.length)empty(list,L('Onaylı yorum yok.','No approved comments.'));
            r.items.forEach(x=>{const c=E('article','peer-card');c.append(E('p','peer-meta',x.author_name+' · '+x.created_at),E('p','peer-body',x.body));if(student())c.append(reportButton('comment',x.id));list.append(c);});pager(pages,r,loadComments);detail.dataset.loaded='true';
        }catch(e){empty(list,e.message);}
    }
    if(student()){
        const form=E('form','peer-form');form.append(field('body',L('Yorumunuz','Your comment'),'textarea',{required:true,maxLength:2500}));
        const b=E('button','peer-btn primary',L('Yorum gönder','Submit comment'));b.type='submit';form.append(b);
        form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{await api('/peer_community.php?islem=comment','POST',{post_id:p.id,body:val(form,'body')});form.reset();status(L('Yorum incelemeye gönderildi.','Comment submitted for review.'));});};detail.append(form);
    }
    card.append(detail);return card;
}
async function loadFeed(page=1){
    const gen=++feedGeneration,out=$('feed');busy(out);
    const p=params($('feed-filter'));p.set('islem','feed');p.set('sayfa',page);if(focusedPost)p.set('post_id',focusedPost);
    try{
        const r=await api('/peer_community.php?'+p.toString());if(gen!==feedGeneration)return;out.replaceChildren();
        if(!r.items.length)empty(out,L('Henüz onaylı gönderi yok.','No approved posts yet.'));
        if(focusedPost)out.append(A(L('Tüm gönderileri göster','Show all posts'),'peer-community.html','peer-btn'));r.items.forEach(p=>out.append(postCard(p)));pager($('feed-pager'),r,loadFeed);
    }catch(e){if(gen===feedGeneration){empty(out,e.message);status(e.message,true);}}
}
function buildPostForm(){
    const wrap=$('post-form-wrap');
    if(!student()){wrap.append(E('p','peer-note',L('Gönderi paylaşmak için giriş yapın.','Sign in to share a post.')),A(L('Giriş yap','Sign in'),authLink(),'peer-btn primary'));return;}
    const form=E('form','peer-form');
    form.append(field('category_id',L('Kategori','Category'),'select',{required:true,options:categoryOptions(false)}),field('university_id',L('Üniversite','University'),'select',{required:true}),field('department_id',L('Bölüm (isteğe bağlı)','Department (optional)'),'select'),field('title',L('Başlık','Title'),'text',{required:true,maxLength:180}),field('body',L('Gönderiniz','Your post'),'textarea',{required:true,maxLength:6000}),field('link',L('Bağlantı (isteğe bağlı)','Link (optional)'),'url',{maxLength:2000}),field('tags',L('Etiketler (virgülle, en fazla 5)','Tags (comma-separated, up to 5)'),'text',{maxLength:254}));
    const b=E('button','peer-btn primary',L('Gönderiyi paylaş','Submit post'));b.type='submit';form.append(b);wrap.append(E('p','peer-note',L('Yayınlanmadan önce inceleme yapılır.','Posts are reviewed before publication.')),form);
    const uni=form.elements.university_id,dept=form.elements.department_id;
    hierarchy(communityCatalog,uni,null,dept,L('Seçin','Select'));
    if(peerUser.academic_profile){uni.value=peerUser.academic_profile.university_id;uni.dispatchEvent(new Event('change'));dept.value=peerUser.academic_profile.department_id;}
    form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{
        const data={category_id:Number(val(form,'category_id')),university_id:Number(val(form,'university_id')),department_id:Number(val(form,'department_id'))||null,title:val(form,'title'),body:val(form,'body'),link:val(form,'link'),tags:val(form,'tags').split(',').map(x=>x.trim()).filter(Boolean)};
        await api('/peer_community.php?islem=post','POST',data);form.reset();uni.dispatchEvent(new Event('change'));status(L('Gönderi incelemeye gönderildi.','Post submitted for review.'));
    });};
}
document.addEventListener('DOMContentLoaded',async()=>{
    await initPeer();
    try{
        [communityCatalog,categories]=await Promise.all([academicCatalog(),api('/peer_community.php?islem=categories')]);
        $('feed-category').replaceChildren(...categoryOptions().map(x=>new Option(x.text,x.value)));
        selectItems($('feed-university'),communityCatalog.unis,L('Tümü','All'));
        $('feed-filter').elements.q.value=(new URLSearchParams(location.search).get('q')||'').slice(0,150);$('feed-filter').onsubmit=e=>{e.preventDefault();focusedPost='';loadFeed();};buildPostForm();await loadFeed();
    }catch(e){status(e.message,true);}
});
