"""Phase 4 HTTP test suite. Disposable migrated DB ONLY.
Run using UNIBRIDGE_TEST_API, UNIBRIDGE_TEST_CONFIRM=disposable,
UNIBRIDGE_TEST_ADMIN_EMAIL and UNIBRIDGE_TEST_ADMIN_PASSWORD.
Uses fictional fixtures and existing real API endpoints.
"""
import os, json, urllib.request, urllib.error, sys, uuid
from datetime import datetime, timezone, timedelta
from concurrent.futures import ThreadPoolExecutor
api=os.environ.get('UNIBRIDGE_TEST_API','').rstrip('/')
if not api or os.environ.get('UNIBRIDGE_TEST_CONFIRM')!='disposable':
    sys.exit('Configure isolated migrated DB and UNIBRIDGE_TEST_CONFIRM=disposable.')
tag=uuid.uuid4().hex[:8]
def call(path,method='GET',data=None,token=None,expected=200):
    headers={'Content-Type':'application/json'}
    if token: headers['Authorization']='Bearer '+token
    req=urllib.request.Request(api+'/'+path,data=json.dumps(data).encode() if data is not None else None,headers=headers,method=method)
    try:
        with urllib.request.urlopen(req,timeout=30) as r: code=r.status;body=json.load(r)
    except urllib.error.HTTPError as e: code=e.code;body=json.load(e)
    assert code in (expected if isinstance(expected,tuple) else (expected,)),(path,code,expected,body)
    assert body['basari']==(200<=code<300),body
    print('PASS',method,path,code)
    return (code,body['veri']) if isinstance(expected,tuple) else body['veri']
def I(action,method='GET',data=None,token=None,expected=200):return call('industry.php?islem='+action,method,data,token,expected)
def A(action,method='GET',data=None,expected=200,token=None):return call('industry_admin.php?islem='+action,method,data,token or admin,expected)
def M(action,method='GET',data=None,token=None,expected=200):return call('mentorship.php?islem='+action,method,data,token,expected)
def MA(action,method='GET',data=None,expected=200,token=None):return call('mentorship_admin.php?islem='+action,method,data,token or admin,expected)
def register(name):
    email=name+'-'+tag+'@example.test'
    v=call('auth.php?islem=kayit','POST',{'ad_soyad':'LOCAL '+name+' '+tag,'email':email,'sifre':'DisposableTest!2026','roles':['admin','company_representative']},expected=201)
    assert v['kullanici']['roles']==['student']
    return v['token'],int(v['kullanici']['id']),email
def request(cid):
    return next(r for r in A('overview')['partnership_requests'] if int(r['company_id'])==cid)
def affiliation(cid,mid):
    return next(r for r in I('company&id='+str(cid),token=owner)['mentors'] if int(r['mentor_user_id'])==mid)
def approve_partnership(cid):
    A('review_partnership','PUT',{'id':int(request(cid)['id']),'status':'approved','checked_evidence':True})
admin=call('auth.php?islem=giris','POST',{'email':os.environ['UNIBRIDGE_TEST_ADMIN_EMAIL'],'sifre':os.environ['UNIBRIDGE_TEST_ADMIN_PASSWORD']})['token']
owner,oid,oe=register('company-owner');rep,rid,re=register('representative');outsider,xid,xe=register('outsider');mentor,mid,me=register('professional-mentor');student,sid,se=register('student')
company={'name':'LOCAL Example Industry '+tag,'industry':'Software','description':'Fictional hackathon company','website':'https://example.test','contact_email':oe,'logo_url':'https://example.test/logo.png','evidence_description':'Fictional test-only authority evidence','evidence_url':'https://example.test/evidence','partnership_status':'approved'}
I('register','POST',company,expected=401)
I('register','POST',dict(company,logo_url='javascript:alert(1)'),owner,400)
cid=int(I('register','POST',company,owner,201)['id'])
assert I('my',token=owner)['companies'][0]['partnership_status']=='pending'
assert not I('directory&q='+tag)['items']
I('register','POST',company,owner,409)
I('company&id='+str(cid),token=outsider,expected=403)
I('invite_representative','POST',{'company_id':cid,'email':re},owner,403)
A('overview',token=rep,expected=403)
v=request(cid)
A('review_partnership','PUT',{'id':v['id'],'status':'approved','checked_evidence':False},400)
A('review_partnership','PUT',{'id':v['id'],'status':'approved','checked_evidence':True},403,owner)
approve_partnership(cid)
assert any(int(c['id'])==cid for c in I('directory&q='+tag)['items'])
assert 'company_representative' in call('auth.php?islem=profil',token=owner)['roles']
I('invite_representative','POST',{'company_id':cid,'email':re},owner,201)
I('invite_representative','POST',{'company_id':cid,'email':re},owner,409)
I('representative_response','PUT',{'company_id':cid,'decision':'accepted'},outsider,404)
I('company&id='+str(cid),token=rep,expected=403)
I('representative_response','PUT',{'company_id':cid,'decision':'accepted'},rep)
assert 'company_representative' in call('auth.php?islem=profil',token=rep)['roles']
I('company&id='+str(cid),token=rep)
I('invite_representative','POST',{'company_id':cid,'email':xe},rep,403)
cid2=int(I('register','POST',dict(company,name='LOCAL Separate '+tag,contact_email=xe),outsider,201)['id']);approve_partnership(cid2)
I('company&id='+str(cid2),token=rep,expected=403)
I('mentor_search&company_id='+str(cid2),token=rep,expected=403)
identity={'alumni':False,'professional':True,'professional_title':'LOCAL engineer','industry':'Software','employer':'LOCAL employer','experience':'Fictional professional experience','expertise':'Data engineering '+tag,'languages':'English','availability':'Weekly'}
call('profile.php?islem=mentor','PUT',identity,mentor)
nomination={'company_id':cid,'mentor_id':mid,'offered_capacity':3,'evidence_description':'Fictional affiliation evidence','evidence_url':'https://example.test/affiliation'}
I('nominate','POST',nomination,rep,403)
vid=M('verification','POST',{'evidence_description':'Test mentor evidence'},mentor,201)['id']
MA('verify','PUT',{'id':vid,'status':'approved','checked_evidence':True})
assert any(int(x['user_id'])==mid for x in I('mentor_search&company_id='+str(cid)+'&q='+tag,token=rep)['items'])
I('nominate','POST',dict(nomination,offered_capacity=-1),rep,400)
I('nominate','POST',nomination,rep,201)
a=affiliation(cid,mid)
approval={'company_id':cid,'mentor_id':mid,'revision':a['revision'],'status':'approved','checked_evidence':True}
A('review_affiliation','PUT',approval,409)
I('mentor_response','PUT',{'company_id':cid,'revision':a['revision'],'decision':'accepted'},outsider,404)
I('mentor_response','PUT',{'company_id':cid,'revision':a['revision'],'decision':'accepted'},mentor)
A('review_affiliation','PUT',approval,409) # stale revision
a=affiliation(cid,mid)
A('review_affiliation','PUT',dict(approval,revision=a['revision'],checked_evidence=False),400)
A('review_affiliation','PUT',dict(approval,revision=a['revision']))
assert affiliation(cid,mid)['status']=='approved'
uni=call('universiteler.php','POST',{'ad':'LOCAL University '+tag,'sehir':'Fictional'},admin,201)['id']
fac=call('universiteler.php?islem=fakulteler','POST',{'ad':'Engineering','universite_id':uni},admin,201)['id']
dept=call('universiteler.php?islem=bolumler','POST',{'ad':'Software Engineering','fakulte_id':fac},admin,201)['id']
call('profile.php?islem=eligibility','PUT',{'department_id':dept,'enabled':True},admin)
p=call('profile.php?islem=academic','PUT',{'department_id':dept,'academic_year':3},student)
call('profile.php?islem=review','PUT',{'user_id':sid,'revision':p['revision'],'status':'approved'},admin)
M('professional','PUT',{'interests':'AI','skills':'Python','career_field':'Data Science','goals':'PRIVATE GOAL '+tag,'language':'English','availability':'Weekends'},student)
today=datetime.now(timezone.utc).date()
def create_cycle(name):
    return int(MA('cycle','POST',{'name':name+' '+tag,'specialization':'Data science','start_date':today.isoformat(),'end_date':(today+timedelta(days=90)).isoformat(),'question_days':14,'cohort_capacity':3,'response_business_days':5,'shared_enabled':True},201)['id'])
cycles=[create_cycle('LOCAL A'),create_cycle('LOCAL B')]
def create_sponsor(cycle):
    code,body=MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'company_id':cid,'name':'LOCAL sponsored','specialization':'AI','capacity':2},(201,409))
    return cycle,code,body
with ThreadPoolExecutor(max_workers=2) as pool: outcomes=list(pool.map(create_sponsor,cycles))
assert sorted(x[1] for x in outcomes)==[201,409],outcomes
cycle,_,body=next(x for x in outcomes if x[1]==201);hid=body['id']
a=affiliation(cid,mid);assert a['reserved_capacity']==2 and a['remaining_capacity']==1
option=next(row for row in MA('overview')['sponsor_options'] if int(row['mentor_user_id'])==mid and int(row['company_id'])==cid)
assert option['reserved_capacity']==2 and option['remaining_capacity']==1
I('capacity','PUT',{'company_id':cid,'mentor_id':mid,'offered_capacity':1,'revision':a['revision']},rep,409)
MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'company_id':cid2,'name':'Wrong sponsor','specialization':'AI','capacity':1},404)
app=M('apply','POST',{'cycle_id':cycle,'motivation':'PRIVATE APPLICATION '+tag},student,201)['id']
MA('application','PUT',{'id':app,'status':'accepted'})
MA('assign','POST',{'application_id':app,'cohort_id':hid},201)
MA('lifecycle','PUT',{'cycle_id':cycle,'status':'active'})
assert M('student',token=student)['applications'][0]['sponsor_name']==company['name']
q=M('question','POST',{'application_id':app,'title':'PRIVATE TITLE '+tag,'body':'PRIVATE BODY '+tag,'visibility':'private','category':'career'},student,201)['id']
for token in [owner,rep,outsider,admin]: M('question&id='+str(q),token=token,expected=403)
M('mentor',token=rep,expected=403)
MA('cycle&id='+str(cycle),expected=403,token=rep)
# Company records contain neither student identities nor mentorship questions/answers.
blob=json.dumps(I('company&id='+str(cid),token=rep))
for secret in ['PRIVATE TITLE '+tag,'PRIVATE BODY '+tag,'PRIVATE GOAL '+tag,'PRIVATE APPLICATION '+tag,se]:
    assert secret not in blob
a=affiliation(cid,mid)
I('capacity','PUT',{'company_id':cid,'mentor_id':mid,'offered_capacity':4,'revision':a['revision']},rep)
a=affiliation(cid,mid);assert a['status']=='pending' and a['consent']=='pending'
MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'company_id':cid,'name':'Paused','specialization':'AI','capacity':1},403)
I('mentor_response','PUT',{'company_id':cid,'revision':a['revision'],'decision':'accepted'},mentor)
a=affiliation(cid,mid);A('review_affiliation','PUT',dict(approval,revision=a['revision']))
I('remove_representative','PUT',{'company_id':cid,'user_id':oid},owner,409)
I('remove_representative','PUT',{'company_id':cid,'user_id':rid},owner)
I('company&id='+str(cid),token=rep,expected=403)
assert 'company_representative' not in call('auth.php?islem=profil',token=rep)['roles']
A('partnership_status','PUT',{'company_id':cid,'event':'suspend'})
assert not any(int(x['id'])==cid for x in I('directory&q='+tag)['items'])
MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'company_id':cid,'name':'Blocked','specialization':'AI','capacity':1},403)
I('mentor_search&company_id='+str(cid),token=owner,expected=403)
# Existing mentorship must survive company suspension.
M('respond','POST',{'question_id':q,'event':'answer','body':'Build a portfolio.'},mentor)
assert M('question&id='+str(q),token=student)['status']=='answered'
MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'name':'Independent','specialization':'AI','capacity':1},201)
A('partnership_status','PUT',{'company_id':cid,'event':'reopen'})
I('company','PUT',dict(company,company_id=cid),owner)
approve_partnership(cid)
a=affiliation(cid,mid)
I('mentor_response','PUT',{'company_id':cid,'revision':a['revision'],'decision':'withdrawn'},mentor)
MA('cohort','POST',{'cycle_id':cycle,'mentor_id':mid,'company_id':cid,'name':'Withdrawn','specialization':'AI','capacity':1},403)
MA('lifecycle','PUT',{'cycle_id':cycle,'status':'completed'})
assert affiliation(cid,mid)['reserved_capacity']==0
print('PASS: Phase 4 company review, representative scope, consent, concurrent capacity, privacy, suspension, continuity and withdrawal.')
