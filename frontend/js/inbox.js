let inboxFilter='all',inboxSeq=0;
async function inboxSummary(){try{const r=await ubApi('/notifications.php?islem=count');UB('ub-notification-summary').textContent=ubNum(r.unread)+' '+UBT('okunmamış bildirim','unread notifications');}catch(e){ubStatus(e.message,true);}}
async function loadInbox(page=1){
    const out=UB('ub-inbox'),seq=++inboxSeq;ubBusy(out);UB('ub-inbox-pager').replaceChildren();
    try{
      const r=await ubApi('/notifications.php?islem=list&filter='+inboxFilter+'&sayfa='+page);if(seq!==inboxSeq)return;out.replaceChildren();
      const filteredItems = inboxFilter === 'unread'
          ? r.items.filter(n => !n.read_at)
          : r.items;
      if(!filteredItems.length){
          ubEmpty(out, UBT(
              'Bildirim yok.',
              'No notifications.'
          ));
      }

for(const n of filteredItems){
        const card=ubNode('article','ub-card ub-notification'+(n.read_at?'':' unread'));const text=ubNode('div');text.append(ubNode('h3','',ubNotifyText(n)),ubNode('p','',ubNotifyCategory(n)+' · '+ubDate(n.created_at)+(n.read_at?'':' · '+UBT('Okunmamış','Unread'))));
        const actions=ubNode('div','ub-notification-actions');const dest=ubNode('a','ub-btn',UBT('Aç','Open'));dest.href=ubNotificationRoute(n);dest.addEventListener('click', async (e) => {
    if (!n.read_at && ubSafeNotificationId(n.id)) {
        e.preventDefault();

        try {
            await ubApi('/notifications.php', 'PUT', {
                id: n.id
            });
        } catch (error) {
            console.error(error);
        }

        window.location.href = dest.href;
    }
});actions.append(dest);
        if(!n.read_at&&ubSafeNotificationId(n.id)){const b=ubBtn(UBT('Okundu','Mark as read'),async()=>{b.disabled=true;try{await ubApi('/notifications.php','PUT',{id:n.id});await Promise.all([loadInbox(page),inboxSummary(),ubRefreshBadge()]);}catch(e){ubStatus(e.message,true);b.disabled=false;}});actions.append(b);}
        card.append(text,actions);out.append(card);
      }ubPager(UB('ub-inbox-pager'),r,loadInbox);
    }catch(e){if(seq===inboxSeq){ubEmpty(out,e.message);out.append(ubBtn(UBT('Tekrar dene','Retry'),()=>{ubStatus('');return loadInbox(page);}));ubStatus(e.message,true);}}
}
document.addEventListener('DOMContentLoaded',async()=>{
    const u=await refreshCurrentUser();if(!u){ubEmpty(UB('ub-inbox'),UBT('Bildirimler için giriş yapın.','Sign in to view notifications.'));const a=ubNode('a','ub-btn primary',UBT('Giriş yap','Sign in'));a.href=ubLoginUrl();UB('ub-inbox').append(a);UB('ub-mark-all').hidden=true;UB('ub-inbox-tabs').hidden=true;return;}
    for(const b of UB('ub-inbox-tabs').querySelectorAll('button'))b.onclick=()=>{inboxFilter=b.dataset.filter;UB('ub-inbox-tabs').querySelectorAll('button').forEach(x=>x.setAttribute('aria-selected',String(x===b)));loadInbox(1);};
    const all=UB('ub-mark-all');all.onclick=async()=>{all.disabled=true;try{await ubApi('/notifications.php?islem=read_all','PUT',{});ubStatus(UBT('Tüm bildirimler okundu.','All notifications marked as read.'));await Promise.all([loadInbox(1),inboxSummary(),ubRefreshBadge()]);}catch(e){ubStatus(e.message,true);}finally{all.disabled=false;}};
    await Promise.all([loadInbox(1),inboxSummary()]);
});
