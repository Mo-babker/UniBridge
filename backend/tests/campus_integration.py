"""Campus HTTP end-to-end acceptance tests (disposable migrated database only).
Use the same UNIBRIDGE_TEST_* environment variables as tests/integration.py.
Creates fictional test rows and never touches real user data by design.
"""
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
admin=req("auth.php?islem=giris","POST",{"email":admin_email,"sifre":admin_password})["token"]
a,_=register('author')
b,_=register('voter')
c,_=register('watcher')
def post(action,token,expected=200,**data):
    return req('campus.php?islem='+action,'POST',data,token,expected)
def catalog():
    return req('campus.php?islem=services',token=a)['services'][0]
uni=req('universiteler.php','POST',{'ad':'Test '+tag,'sehir':'Erzurum'},admin,201)['id']
fac=req('universiteler.php?islem=fakulteler','POST',{'ad':'Test','universite_id':uni},admin,201)['id']
dep=req('universiteler.php?islem=bolumler','POST',{'ad':'Test','fakulte_id':fac},admin,201)['id']
for token,code in [(a,403),(admin,200)]:
    req('catalog_edit.php','PUT',{'type':'department','id':dep,'name':'Dept','years':2},token,code)
req('profile.php?islem=academic','PUT',dict(department_id=dep,academic_year=3),a,400)
sid=catalog()['id']
id=post('create',a,title='Campus '+tag,body='Test',kind='issue',anonymous=True,place='Hall',service_id=sid)['id']
def read():
    return req('campus.php?islem=detail&id='+str(id),token=b)
assert read()['author'] is None and 'requester' not in read()
post('place',admin,name='Test Hall '+tag)
assert any(x['name']=='Test Hall '+tag for x in req('campus.php?islem=services')['places'])
post('staff',admin,email='watcher-'+tag+'@example.test',access=2)
post('status',c,403,id=id)
post('staff',admin,email='watcher-'+tag+'@example.test',access=sid)
assert req('campus.php?islem=detail&id='+str(id),token=c)['requester']
post('staff',admin,email='watcher-'+tag+'@example.test',access='remove')
post('support',a,403,id=id,value=1)
for value in [1,0,1,1]:post('support',b,id=id,value=value)
assert int(read()['votes'])==1
post('follow',c,id=id,value=1)
post('comment',b,id=id,body='Reply')
post('status',b,403,id=id)
post('confirm',b,403,id=id,value=1)
for rev,stage in enumerate(['review','working','solved']):
    post('status',admin,id=id,revision=rev,stage=stage,unit='Unit',body='Update',priority=2)
for token in [a,b,c]:
    assert any(x['event_type']=='campus_solved' for x in req('notifications.php?islem=list',token=token)['items'])
post('confirm',c,403,id=id,value=1)
post('confirm',a,id=id,value=0)
post('confirm',b,id=id,value=1)
assert int(read()['responses'])==2 and int(read()['positive'])==1
post('rate',a,400,service_id=sid,scores=[6]*4)
for score in [2,4]:post('rate',a,service_id=sid,scores=[score]*4,body='ok')
assert int(catalog()['total'])==1 and float(catalog()['average'])==4
post('report',c,id=id,target='request',reason='test')
post('moderate',b,403,id=id,target='request',hide=1)
post('moderate',admin,id=id,target='request',hide=1)
req('campus.php?islem=detail&id='+str(id),expected=404)
print('PASS campus',count)
