document.addEventListener('DOMContentLoaded',async()=>{
    const out=UB('ub-thread'),id=ubSafeId(new URLSearchParams(location.search).get('id'));
    if(!id){ubEmpty(out,UBT('Geçersiz soru.','Invalid question.'));return;}
    await initPeer();
    if(!peerUser){ubEmpty(out,UBT('Soruyu görüntülemek için giriş yapın.','Sign in to view the question.'));const a=ubNode('a','ub-btn primary',UBT('Giriş yap','Sign in'));a.href=ubLoginUrl();out.append(a);return;}
    await openThread(out,Number(id));
});
