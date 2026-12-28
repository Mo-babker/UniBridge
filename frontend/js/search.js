let searchType='courses',searchText='',searchPage=1,searchSeq=0,searchUser=null;
const searchTabs={
 campus:['Kampüs Sesi','Campus Voice','/campus.php?islem=list'],
 courses:['Dersler','Courses','/peer.php?islem=search'],
 community:['Topluluk','Community','/peer_community.php?islem=feed'],
 mentors:['Mentorlar','Mentors','/mentorship.php?islem=discover'],
 companies:['Şirketler','Companies','/industry.php?islem=directory']
};
function searchCard(out,type,x){
    const card=ubNode('article','ub-card ub-result');let title,meta,desc,href;
    if(type==='campus'){title=x.title;meta=x.place;desc=x.body;href=ubPath('campus')+'?id='+x.id;}
    else if(type==='courses'){title=x.name;meta=[x.code,x.university_name,x.department_name].filter(Boolean).join(' · ');desc=x.description;href=ubPath('peer-course')+'?id='+ubSafeId(x.id);}
    else if(type==='community'){title=x.title;meta=[currentLanguage==='en'?x.label_en:x.label_tr,x.university_name,x.author_name].filter(Boolean).join(' · ');desc=x.body;href=ubPath('peer-community')+'?post_id='+ubSafeId(x.id);}
    else if(type==='mentors'){title=x.name;meta=[x.professional_title,x.industry,x.alumni_university].filter(Boolean).join(' · ');desc=x.expertise;href=ubPath('mentorship')+'?q='+encodeURIComponent(x.name||searchText)+'#mentor-discovery';}
    else{title=x.name;meta=x.industry;desc=x.description;href=ubPath('industry')+'?q='+encodeURIComponent(x.name||searchText);}
    card.append(ubNode('h3','',title),ubNode('p','peer-meta',meta));if(desc)card.append(ubNode('p','',String(desc).slice(0,200)+(String(desc).length>200?'…':'')));
    const link=ubNode('a','ub-link',type==='mentors'?UBT('Mentorları keşfet →','Discover mentors →'):type==='companies'?UBT('İş ortağını incele →','Explore partner →'):UBT('Ayrıntıları aç →','View details →'));link.href=href;card.append(link);out.append(card);
}
function searchLocation(){const q=new URLSearchParams();q.set('type',searchType);if(searchText)q.set('q',searchText);if(searchPage>1)q.set('page',String(searchPage));history.replaceState(null,'','?'+q.toString());}
async function loadSearch(page=1){
    ubStatus('');searchPage=page;searchLocation();const seq=++searchSeq,out=UB('ub-search-results'),pager=UB('ub-search-pager');ubBusy(out);pager.replaceChildren();
    if(searchType==='mentors'&&!searchUser?.academic_profile?.mentorship_eligible){
      ubEmpty(out,UBT('Mentor araması yalnızca uygun teknik bölüm öğrencilerine açıktır.','Mentor discovery is available only to eligible technical-department students.'));
      const a=ubLink(searchUser?UBT('Profilimi incele','Check my profile'):UBT('Giriş yap','Sign in'),searchUser?'profile':'giris','ub-btn primary');if(!searchUser)a.href=ubLoginUrl();out.append(a);return;
    }
    try{const r=await ubApi(searchTabs[searchType][2]+'&q='+encodeURIComponent(searchText)+'&sayfa='+page);if(seq!==searchSeq)return;out.replaceChildren();if(!r.items.length)ubEmpty(out,UBT('Sonuç bulunamadı. Başka bir arama deneyin.','No results. Try another search.'));r.items.forEach(x=>searchCard(out,searchType,x));ubPager(pager,r,loadSearch);}
    catch(e){if(seq===searchSeq){ubEmpty(out,e.message);out.append(ubBtn(UBT('Tekrar dene','Retry'),()=>loadSearch(page)));ubStatus(e.message,true);}}
}
document.addEventListener('DOMContentLoaded',async()=>{
    searchUser=await refreshCurrentUser();const params=new URLSearchParams(location.search);const type=params.get('type');if(Object.hasOwn(searchTabs,type))searchType=type;searchText=(params.get('q')||'').slice(0,150);searchPage=Math.max(1,Math.min(10000,Math.trunc(Number(params.get('page')))||1));
    const form=UB('global-search-form');form.elements.q.value=searchText;form.onsubmit=e=>{e.preventDefault();searchText=form.elements.q.value.trim();ubStatus('');loadSearch(1);};
    const tabs=UB('ub-search-tabs');for(const [k,[tr,en]] of Object.entries(searchTabs)){const b=ubBtn(UBT(tr,en),()=>{searchType=k;tabs.querySelectorAll('button').forEach(x=>x.setAttribute('aria-selected',String(x.dataset.type===k)));ubStatus('');loadSearch(1);});b.dataset.type=k;b.setAttribute('role','tab');b.setAttribute('aria-selected',String(k===searchType));tabs.append(b);}await loadSearch(searchPage);
});
