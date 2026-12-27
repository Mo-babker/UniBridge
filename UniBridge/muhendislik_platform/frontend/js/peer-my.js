let mineType='experience',mineGeneration=0;
function editor(card,item,type){
    const form=E('form','peer-form');
    let names=[];
    if(type==='experience'){
        form.append(field('difficulty',L('Zorluk','Difficulty'),'number',{required:true,min:1,max:5,value:item.difficulty}));
        names=['general_experience','exam_experience','recommended_resources','advice','topics','common_mistakes','additional_comments'];
        const titles=[L('Genel deneyim','General experience'),L('Sınav deneyimi','Exam experience'),L('Önerilen kaynaklar','Recommended resources'),L('Öneriler','Advice'),L('Konular','Topics'),L('Sık hatalar','Common mistakes'),L('Ek yorumlar','Additional comments')];
        names.forEach((k,i)=>form.append(field(k,titles[i],'textarea',{required:i<4,value:item[k],maxLength:i<4?3500:2000})));
        form.append(field('preparation_hours',L('Hazırlık saati','Preparation hours'),'number',{value:item.preparation_hours,min:0,max:1000}));
        const check=E('label','peer-check');const input=E('input');input.type='checkbox';input.name='completed';input.required=true;check.append(input,document.createTextNode(L('Dersi tamamladığımı doğruluyorum.','I confirm that I completed this course.')));form.append(check);
    }else{
        names=type==='question'?['title','body']:['body'];
        for(const key of names)form.append(field(key,key==='title'?L('Başlık','Title'):L('Metin','Text'),key==='title'?'text':'textarea',{required:true,value:item[key],maxLength:key==='title'?180:5000}));
    }
    const save=E('button','peer-btn primary',L('Düzenle ve incelemeye gönder','Save and resubmit'));save.type='submit';const actions=E('div','peer-row');actions.append(save,B(L('İptal','Cancel'),()=>form.remove()));form.append(actions);
    form.onsubmit=e=>{e.preventDefault();submit(form,async()=>{
        const data={id:item.id,revision:item.revision};for(const key of names)data[key]=val(form,key);
        if(type==='experience'){data.difficulty=Number(val(form,'difficulty'));data.completed=form.elements.completed.checked;data.preparation_hours=val(form,'preparation_hours')===''?null:Number(val(form,'preparation_hours'));}
        await api('/peer.php?islem='+type,'PUT',data);status(L('Değişiklik incelemeye gönderildi.','Changes submitted for review.'));await loadMine();
    });};card.append(form);
}
async function loadMine(page=1){
    const gen=++mineGeneration,type=mineType,out=$('mine-content');busy(out);
    try{
        const r=await api('/peer.php?islem=mine&type='+type+'&sayfa='+page);if(gen!==mineGeneration)return;
        out.replaceChildren();if(!r.items.length)empty(out,L('Bu türde katkınız yok.','No contributions of this type.'));
        r.items.forEach(x=>{
            const c=E('article','peer-card');c.append(pill(stateLabel(x.status),x.status),E('h3','',x.title||x.context||typeLabel(type)),E('p','peer-meta',x.context||''));
            if(x.general_experience||x.body||x.description)c.append(E('p','peer-body',x.general_experience||x.body||x.description));
            if(type==='experience')c.append(E('p','peer-meta',x.instructor_name+' · '+termLabel(x)));
            if(type==='resource'&&x.link){const a=safeLink(L('Bağlantı','Link'),x.link);if(a)c.append(a);}
            if(x.course_id)c.append(A(L('Derse git','Open course'),'peer-course.html?id='+x.course_id));
            if(['experience','question','answer'].includes(type)&&x.status!=='hidden'){const b=B(L('Düzenle','Edit'),()=>{if(!c.querySelector('form'))editor(c,x,type);});c.append(b);}
            out.append(c);
        });pager($('mine-pager'),r,loadMine);
    }catch(e){if(gen===mineGeneration){empty(out,e.message);status(e.message,true);}}
}
document.addEventListener('DOMContentLoaded',async()=>{
    await initPeer();
    if(!student()){$('mine-content').append(A(L('Öğrenci hesabıyla giriş yapın','Sign in with a student account'),authLink(),'peer-btn primary'));return;}
    document.querySelectorAll('[data-type]').forEach(b=>b.onclick=()=>{mineType=b.dataset.type;document.querySelectorAll('[data-type]').forEach(x=>x.setAttribute('aria-selected',String(x===b)));loadMine();});
    await loadMine();
});
