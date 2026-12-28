"""Course moderation regression tests. Only run against a disposable local DB."""
import json, os, sys, urllib.request, urllib.error, uuid
api=os.environ.get("UNIBRIDGE_TEST_API","").rstrip("/")
if not api or os.environ.get("UNIBRIDGE_TEST_CONFIRM")!="disposable":
    sys.exit("Set test API and UNIBRIDGE_TEST_CONFIRM=disposable on a disposable migrated DB.")
admin_email=os.environ["UNIBRIDGE_TEST_ADMIN_EMAIL"]
admin_password=os.environ["UNIBRIDGE_TEST_ADMIN_PASSWORD"]
tag=uuid.uuid4().hex[:8]
count=0
def req(path,method="GET",data=None,token=None,expected=200):
    global count
    headers={"Content-Type":"application/json"}
    if token: headers["Authorization"]="Bearer "+token
    r=urllib.request.Request(api+"/"+path, data=json.dumps(data).encode() if data is not None else None,headers=headers,method=method)
    try:
        with urllib.request.urlopen(r,timeout=20) as response: code=response.status; body=json.load(response)
    except urllib.error.HTTPError as exc: code=exc.code; body=json.load(exc)
    assert code==expected,(method,path,expected,code,body)
    assert body["basari"]==(200<=code<300),body
    count+=1
    print(f"PASS {method} {path} -> {code}")
    return body["veri"]
def register(label):
    u=req("auth.php?islem=kayit","POST",{"ad_soyad":"LOCAL "+label+" "+tag,"email":label+"-"+tag+"@example.test","sifre":"DisposableTest!2026","ogrenci_no":label+tag},expected=201)
    return u["token"],u["kullanici"]["id"]
admin=req('auth.php?islem=giris','POST',{'email':admin_email,'sifre':admin_password})['token']
a,aid=register('one')
b,bid=register('two')
u=req("universiteler.php","POST",{"ad":"Uni"+tag,"sehir":"Erzurum"},admin,201)["id"]
f=req("universiteler.php?islem=fakulteler","POST",{"ad":"F","universite_id":u},admin,201)["id"]
d=req("universiteler.php?islem=bolumler","POST",{"ad":"D","fakulte_id":f},admin,201)["id"]
def create(code):
    payload=dict(universite_id=u,fakulte_id=f,bolum_id=d,ders_adi='Math'+tag+code,ders_kodu='M'+code,sinif=1,tur='zorunlu',ders_aciklamasi='Math',kaynak_turu='Media',kaynak_link='https://example.org/'+tag+code,kaynak_aciklamasi='My link')
    return req('kurslar.php','POST',payload,a,201)['kurs_id'],payload
def details(cid,token=admin):
    return req(f'kurslar.php?id={cid}',token=token)
def links(cid):
    return details(cid)['kaynaklar']
def item(row):
    return dict(id=row['id'],revision=row['revision'])
def approve(cid,rows,expected=200,actor=admin):
    req(f'kurslar.php?id={cid}&islem=durum','PUT',dict(durum='onaylandi',resources=list(map(item,rows))),actor,expected)
def visible(cid):
    return req(f'kaynaklar.php?kurs_id={cid}',token=b)
def preview(cid):
    return req(f'kurslar.php?id={cid}&islem=deletePreview',token=admin)
def delete(cid,stamp,expected=200,actor=admin):
    req(f'kurslar.php?id={cid}','DELETE',dict(confirm=True,stamp=stamp),actor,expected)
cid,p=create('1')
r=links(cid)[0]
rid=r['id']
assert any(int(x['id'])==cid and int(x['pending_count'])==1 for x in req('kurslar.php?islem=bekleyen',token=admin))
approve(cid,[r],403,b)
delete(cid,'',403,b)
for path,method in [(f'kaynaklar.php?id={rid}','DELETE'),(f'kaynaklar.php?id={rid}&islem=restore','PUT'),('peer_admin.php?islem=review','PUT'),('yorumlar.php?id=1','DELETE')]+[(f'universiteler.php?id={u}&islem={t}','DELETE') for t in ['universiteler','fakulteler','bolumler']]:
    req(path,method,{},b,403)
approve(cid,[r,r],409)
assert details(cid)['durum']=='beklemede'
approve(cid,[r])
assert visible(cid)[0]['link']==p['kaynak_link']
req('kurslar.php','POST',dict(p,kaynak_turu=''),a,400)
req('kurslar.php','POST',p,b,409)
req('kaynaklar.php','POST',dict(kurs_id=cid,link=p['kaynak_link'],tur='Media'),b,409)
req('peer.php?islem=resource','POST',dict(course_id=cid,url=p['kaynak_link'],title='Duplicate',description='Test',kind='video'),b,409)
req('kurslar.php','POST',dict(p,kaynak_link=p['kaynak_link']+'extra'),b,201)
other=next(x for x in links(cid) if x['moderation_status']=='pending')
assert int(req('kurslar.php?islem=pendingTotal',token=admin))>=1
assert any(int(x['id'])==cid and int(x['pending_count'])==1 for x in req('kurslar.php?islem=tumu',token=admin))
req(f'kurslar.php?id={cid}&islem=durum','PUT',dict(durum='beklemede'),admin)
approve(cid,[other])
assert len(visible(cid))==2
assert any(n['event_type']=='peer_content_approved' for n in req('notifications.php',token=b))
two,q=create('2')
saved=links(two)[0]
approve(two,[])
assert not visible(two)
approve(two,[saved])
assert visible(two)
three,t=create('3')
before=links(three)[0]
req(f'kurslar.php?id={three}&islem=durum','PUT',dict(durum='reddedildi'),admin)
req("kaynaklar.php?id="+str(before['id']),'PUT',dict(link=t['kaynak_link']+'changed'),admin)
approve(three,[before],409)
approve(three,[other],409)
after=links(three)[0]
assert int(after['revision'])>1
approve(three,[after])
assert visible(three)[0]['link'].endswith('changed')
old=preview(cid)
req(f'kaynaklar.php?islem=oy&id={rid}','POST',dict(oy_turu='like'),b)
delete(cid,old['stamp'],409)
current=preview(cid)
assert current['counts']==dict(resources=2,votes=1,descriptions=1,questions=0,experiences=0,offerings=0),current
delete(cid,current['stamp'])
req(f'kurslar.php?id={cid}',token=admin,expected=404)
for row in [r,other]:
    req("kaynaklar.php?id="+str(row['id']),'DELETE',dict(revision=1),admin,404)
req('peer.php?islem=question','POST',dict(course_id=two,title='Exam '+tag,body='What are the topics?'),b,201)
assert preview(two)['counts']['questions']==1
delete(two,preview(two)['stamp'],409)
ins=req('peer_admin.php?islem=instructors','POST',dict(university_id=u,name='Teacher '+tag),admin,201)['id']
offer=req('peer_admin.php?islem=offerings','POST',dict(course_id=three,instructor_id=ins,academic_year=2025,semester='fall'),admin,201)['id']
delete(three,preview(three)['stamp'],409)
req('peer.php?islem=experience','POST',dict(offering_id=offer,completed=True,difficulty=3,general_experience='Important math topics',exam_experience='Written exam practice',recommended_resources='Reading guide',advice='Practice comparisons',topics='Algebra',preparation_hours=12),a,201)
assert preview(three)['counts']['experiences']==1
delete(three,preview(three)['stamp'],409)
for key,idx in [('universiteler',u),('fakulteler',f),('bolumler',d)]:
    req(f'universiteler.php?islem={key}&id={idx}','DELETE',token=admin,expected=409)
if os.getenv('RUN_COURSE_BROWSER')=='1':
    import subprocess, pathlib
    cid,p=create('4')
    subprocess.run(['node',str(pathlib.Path(__file__).with_name('course_browser.cjs'))],input=json.dumps(dict(admin=admin,student=a,reader=b,cid=cid,url=p['kaynak_link'],blocked=two)),text=True,check=True)
print('PASS',count)
