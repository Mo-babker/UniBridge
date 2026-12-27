let searchGeneration=0;
async function searchCourses(page=1){
    const mine=++searchGeneration, output=$('results');busy(output);
    const p=params($('filters'));
    const q=val($('search'),'q').trim();if(q)p.set('q',q);
    p.set('sayfa',page);
    try{
        const data=await api('/peer.php?islem=search&'+p.toString());if(mine!==searchGeneration)return;
        output.replaceChildren();
        if(!data.items.length)empty(output,L('Sonuç bulunamadı. Filtreleri temizleyin veya başka bir ders adı deneyin.','No matching courses. Clear some filters or try another course name.'));
        data.items.forEach(c=>{
            const card=E('article','peer-card');
            card.append(pill(c.code),A(c.name,'peer-course.html?id='+encodeURIComponent(c.id),'peer-course-link'),E('p','peer-meta',[c.university_name,c.faculty_name,c.department_name].join(' / ')));
            card.querySelector('.peer-course-link').style.fontSize='20px';card.querySelector('.peer-course-link').style.fontWeight='750';
            if(c.description)card.append(E('p','peer-body',String(c.description).slice(0,200)+(c.description.length>200?'…':'')));
            card.append(E('p','peer-meta',L('Düzey ','Level ')+c.academic_level+' · '+(c.classification==='zorunlu'?L('Zorunlu','Required'):L('Seçmeli','Elective'))));
            const row=E('div','peer-row');row.append(pill(number(c.experience_count)+' '+L('deneyim','experiences')),pill(number(c.resource_count)+' '+L('kaynak','resources')));card.append(row,A(L('Dersi incele →','Explore course →'),'peer-course.html?id='+encodeURIComponent(c.id)));
            output.append(card);
        });
        pager($('pager'),data,searchCourses);
    }catch(e){if(mine===searchGeneration){empty(output,e.message);$('pager').replaceChildren();status(e.message,true);}}
}
document.addEventListener('DOMContentLoaded',async()=>{
    await initPeer();
    try{
        const data=await academicCatalog();
        hierarchy(data,$('university_id'),$('faculty_id'),$('department_id'));
        const initial=new URLSearchParams(location.search);
        if(initial.has('q'))$('search').elements.namedItem('q').value=initial.get('q');
        if(initial.has('university_id')){$('university_id').value=initial.get('university_id');$('university_id').dispatchEvent(new Event('change'));}
        $('search').onsubmit=e=>{e.preventDefault();searchCourses();};$('filters').onsubmit=e=>{e.preventDefault();searchCourses();};
        $('reset').onclick=()=>{$('filters').reset();$('search').reset();$('university_id').dispatchEvent(new Event('change'));searchCourses();};
        await searchCourses();
    }catch(e){status(e.message,true);empty($('results'),e.message);}
});
