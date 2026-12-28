"""Phase 3 end-to-end acceptance tests, isolated database ONLY.
Uses same UNIBRIDGE_TEST_* variables as Phase 1 and 2. Creates fictional accounts.
"""
import os, json, urllib.request, urllib.error, sys, uuid
from datetime import datetime, timezone, timedelta
from concurrent.futures import ThreadPoolExecutor
api=os.environ.get('UNIBRIDGE_TEST_API','').rstrip('/')
if not api or os.environ.get('UNIBRIDGE_TEST_CONFIRM')!='disposable':
    sys.exit('Configure a disposable migrated test database and set UNIBRIDGE_TEST_CONFIRM=disposable.')
tag=uuid.uuid4().hex[:8]
def call(path,method='GET',data=None,token=None,expected=200):
    headers={'Content-Type':'application/json'}
    if token:headers['Authorization']='Bearer '+token
    request=urllib.request.Request(api+'/'+path,data=json.dumps(data).encode() if data is not None else None,headers=headers,method=method)
    try:
        with urllib.request.urlopen(request,timeout=30) as r: code=r.status;body=json.load(r)
    except urllib.error.HTTPError as e: code=e.code;body=json.load(e)
    assert code in (expected if isinstance(expected,tuple) else (expected,)),(path,code,expected,body)
    assert body['basari']==(200<=code<300),body
    print('PASS',method,path,code)
    return (code,body['veri']) if isinstance(expected,tuple) else body['veri']
def M(action,method='GET',data=None,token=None,expected=200):return call('mentorship.php?islem='+action,method,data,token,expected)
def A(action,method='GET',data=None,expected=200,token=None):return call('mentorship_admin.php?islem='+action,method,data,token or admin,expected)
def register(name):
    v=call('auth.php?islem=kayit','POST',{'ad_soyad':'LOCAL '+name+' '+tag,'email':name+'-'+tag+'@example.test','sifre':'DisposableTest!2026','roles':['admin','professional_mentor']},expected=201)
    assert v['kullanici']['roles']==['student']
    return v['token'],v['kullanici']['id']
admin=call('auth.php?islem=giris','POST',{'email':os.environ['UNIBRIDGE_TEST_ADMIN_EMAIL'],'sifre':os.environ['UNIBRIDGE_TEST_ADMIN_PASSWORD']})['token']
s1,i1=register('engineer1');s2,i2=register('engineer2');s3,i3=register('engineer3');lit,il=register('literature');mentor,im=register('professional');alumni,ia=register('alumni')
uni=call('universiteler.php','POST',{'ad':'LOCAL University '+tag,'sehir':'Fictional'},admin,201)['id']
f=call('universiteler.php?islem=fakulteler','POST',{'ad':'Engineering','universite_id':uni},admin,201)['id']
fl=call('universiteler.php?islem=fakulteler','POST',{'ad':'Literature','universite_id':uni},admin,201)['id']
dept=call('universiteler.php?islem=bolumler','POST',{'ad':'Software Engineering','fakulte_id':f},admin,201)['id']
ld=call('universiteler.php?islem=bolumler','POST',{'ad':'Literature','fakulte_id':fl},admin,201)['id']
call('profile.php?islem=eligibility','PUT',{'department_id':dept,'enabled':True},admin)
profile={'interests':'AI and Data Science','skills':'Python','career_field':'Data science','goals':'Internship preparation','language':'English','availability':'Weekends'}
for token,uid,department in [(s1,i1,dept),(s2,i2,dept),(s3,i3,dept),(lit,il,ld)]:
    p=call('profile.php?islem=academic','PUT',{'department_id':department,'academic_year':3},token)
    M('professional','PUT',profile,token,403)
    call('profile.php?islem=review','PUT',{'user_id':uid,'revision':p['revision'],'status':'approved'},admin)
    M('professional','PUT',profile,token,200 if department==dept else 403)
M('student',token=lit,expected=403)
call('peer.php?islem=search&q=Mythology',token=lit)
M('student',expected=401)
A('overview',token=s1,expected=403)
for token,kind in [(mentor,'professional'),(alumni,'alumni')]:
    identity={'alumni':kind=='alumni','professional':kind=='professional','alumni_department_id':dept,'graduation_year':2020,'professional_title':'LOCAL Data Scientist','industry':'LOCAL Technology','employer':'Fictional','experience':'LOCAL experience, not verified employment','expertise':'Data science '+tag,'languages':'English','availability':'Weekly','verification_status':'approved'}
    p=call('profile.php?islem=mentor','PUT',identity,token)
    assert p['verification_status']=='pending'
    M('mentor',token=token,expected=403)
    v=M('verification','POST',{'evidence_description':'Controlled fictional test evidence','evidence_url':'https://example.test/evidence'},token,201)['id']
    M('verification','POST',{'evidence_description':'Duplicate'},token,409)
    A('verify','PUT',{'id':v,'status':'approved','checked_evidence':True},403,s1)
    A('verify','PUT',{'id':v,'status':'approved','checked_evidence':False},400)
    if kind=='alumni':
        # Editing a pending identity invalidates the prior evidence.
        call('profile.php?islem=mentor','PUT',identity,token)
        A('verify','PUT',{'id':v,'status':'approved','checked_evidence':True},409)
        v=M('verification','POST',{'evidence_description':'Updated fictional test evidence'},token,201)['id']
    A('verify','PUT',{'id':v,'status':'approved','checked_evidence':True})
    assert call('auth.php?islem=profil',token=token)['mentor_approved']
    M('mentor',token=token)
assert len(M('discover&q='+tag,token=s1)['items'])==2
today=datetime.now(timezone.utc).date()
cycle=A('cycle','POST',{'name':'LOCAL Data Science '+tag,'specialization':'AI','start_date':today.isoformat(),'end_date':(today+timedelta(days=90)).isoformat(),'question_days':14,'cohort_capacity':2,'response_business_days':5,'shared_enabled':True},201)['id']
M('apply','POST',{'cycle_id':cycle,'motivation':'Internship'},lit,403)
apps=[]
for token in [s1,s2,s3]:
    a=M('apply','POST',{'cycle_id':cycle,'motivation':'LOCAL internship'},token,201)['id'];apps.append(a)
    M('apply','POST',{'cycle_id':cycle,'motivation':'Duplicate'},token,409)
    A('application','PUT',{'id':a,'status':'accepted'})
A('cohort','POST',{'cycle_id':cycle,'mentor_id':i1,'name':'Unapproved','specialization':'AI','capacity':1},403)
h=A('cohort','POST',{'cycle_id':cycle,'mentor_id':im,'name':'LOCAL cohort A','specialization':'AI','capacity':2},201)['id']
h2=A('cohort','POST',{'cycle_id':cycle,'mentor_id':ia,'name':'LOCAL cohort B','specialization':'AI','capacity':1},201)['id']
for a in apps[:2]:A('assign','POST',{'application_id':a,'cohort_id':h},201)
A('assign','POST',{'application_id':apps[2],'cohort_id':h},409)
A('assign','POST',{'application_id':apps[2],'cohort_id':h2},201)
payload={'application_id':apps[0],'title':'Private internship question','body':'Private supporting detail','category':'internship','visibility':'private'}
M('question','POST',payload,s1,409)
A('lifecycle','PUT',{'cycle_id':cycle,'status':'active'})
assert M('student',token=s1)['applications'][0]['allowance']['remaining']==1
M('question','POST',dict(payload,project_url='javascript:alert(1)'),s1,400)
M('question','POST',payload,s2,403)
# Concurrent duplicates must consume only one period. Unique DB key protects data even if retried.
with ThreadPoolExecutor(max_workers=2) as pool:
    outcomes=list(pool.map(lambda _:M('question','POST',payload,s1,(201,409)),range(2)))
assert sorted(x[0] for x in outcomes)==[201,409],outcomes
qid=next(x[1]['id'] for x in outcomes if x[0]==201)
assert M('student',token=s1)['applications'][0]['allowance']['remaining']==0
for token in [s2,s3,lit,alumni,admin]:M('question&id='+str(qid),token=token,expected=403)
assert M('question&id='+str(qid),token=mentor)['access']=='mentor'
shared=M('question','POST',dict(payload,application_id=apps[1],visibility='shared',title='Shared skills question'),s2,201)['id']
assert M('question&id='+str(shared),token=s1)['access']=='shared'
for token in [s3,alumni,admin]:M('question&id='+str(shared),token=token,expected=403)
M('respond','POST',{'question_id':qid,'event':'answer','body':'Forbidden'},alumni,403)
M('respond','POST',{'question_id':qid,'event':'review'},mentor)
M('respond','POST',{'question_id':qid,'event':'clarification_request','body':'Which role?'},mentor)
M('respond','POST',{'question_id':qid,'event':'student_clarification','body':'Data science'},s1)
M('respond','POST',{'question_id':qid,'event':'answer','body':'Build an original data portfolio and practice interviews.'},mentor)
M('rating','POST',{'question_id':qid,'rating':5,'feedback':'Useful'},s1,201)
M('rating','POST',{'question_id':qid,'rating':5},s1,409)
M('respond','POST',{'question_id':qid,'event':'close'},s1)
M('respond','POST',{'question_id':shared,'event':'answer','body':'Practice SQL and statistics.'},mentor)
assert M('question&id='+str(shared),token=s1)['responses'][0]['body']=='Practice SQL and statistics.'
M('rating','POST',{'question_id':shared,'rating':5},s1,403)
# Dynamic eligibility changes block all new student mentorship entry.
call('profile.php?islem=eligibility','PUT',{'department_id':dept,'enabled':False},admin)
M('student',token=s1,expected=403)
call('profile.php?islem=eligibility','PUT',{'department_id':dept,'enabled':True},admin)
A('lifecycle','PUT',{'cycle_id':cycle,'status':'completed'})
assert M('student',token=s1)['applications'][0]['status']=='completed'
M('question','POST',payload,s1,409)
assert M('question&id='+str(qid),token=s1)['status']=='closed'
print('PASS Phase 3 mentorship workflow, eligibility, roles, capacity, concurrent duplicate, privacy, response and completion.')
