"""Phase 2 HTTP end-to-end acceptance tests (disposable migrated database only).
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
def approve(kind,id,verified=False):
    return req("peer_admin.php?islem=review","PUT",{"type":kind,"id":id,"revision":1,"status":"approved","completion_verified":verified},admin)
def course(uni,fac,dep,name,code,year,actor):
    p={"universite_id":uni,"fakulte_id":fac,"bolum_id":dep,"ders_adi":name,"ders_kodu":code,"sinif":year,"tur":"zorunlu","ders_aciklamasi":"Fictional test course"}
    id=req("kurslar.php","POST",p,actor,201)["kurs_id"]
    req(f"kurslar.php?id={id}&islem=durum","PUT",{"durum":"onaylandi"},admin)
    return id
def items(path,token=None):return req(path,token=token)["items"]
def contains(rows,id):return any(int(row["id"])==int(id) for row in rows)
try:
    admin=req("auth.php?islem=giris","POST",{"email":admin_email,"sifre":admin_password})["token"]
    reader,reader_id=register("literature-reader")
    contributor,contributor_id=register("literature-contributor")
    engineer,engineer_id=register("engineering")
    uni=req("universiteler.php","POST",{"ad":"LOCAL University "+tag,"sehir":"Fictional"},admin,201)["id"]
    lf=req("universiteler.php?islem=fakulteler","POST",{"ad":"Literature","universite_id":uni},admin,201)["id"]
    ef=req("universiteler.php?islem=fakulteler","POST",{"ad":"Engineering","universite_id":uni},admin,201)["id"]
    ld=req("universiteler.php?islem=bolumler","POST",{"ad":"English Literature","fakulte_id":lf},admin,201)["id"]
    ed=req("universiteler.php?islem=bolumler","POST",{"ad":"Software Engineering","fakulte_id":ef},admin,201)["id"]
    for token,dep in [(reader,ld),(contributor,ld),(engineer,ed)]:
        profile=req("profile.php?islem=academic","PUT",{"department_id":dep,"academic_year":3},token)
        assert not profile["mentorship_eligible"]
    myth=course(uni,lf,ld,"Mythology "+tag,"LIT-"+tag,2,reader)
    data=course(uni,ef,ed,"Data Structures "+tag,"CS-"+tag,2,engineer)
    med=req("universiteler.php?islem=bolumler","POST",{"ad":"Tıp","fakulte_id":ef},admin,201)["id"]
    dental=req("universiteler.php?islem=bolumler","POST",{"ad":"Diş Hekimliği","fakulte_id":ef},admin,201)["id"]
    for dep,year,status in [(ld,5,400),(dental,5,200),(dental,6,400),(med,7,400),(ld,3,200)]:
        req("profile.php?islem=academic","PUT",{"department_id":dep,"academic_year":year},reader,status)
    long=course(uni,ef,med,"Advanced seminar "+tag,"UPPER-"+tag,6,reader)
    assert int(req(f"peer.php?islem=course&id={long}")["academic_level"])==6
    assert int(req(f"kurslar.php?id={long}")["sinif"])==6
    assert contains(items(f"peer.php?islem=search&q=Mythology&university_id={uni}&faculty_id={lf}"),myth)
    assert contains(items(f"peer.php?islem=search&q=Data%20Structures&department_id={ed}"),data)
    assert contains(items(f"peer.php?islem=search&level=6&university_id={uni}"),long)
    assert not contains(items(f"peer.php?islem=search&q=Mythology&department_id={ed}"),myth)
    # Identical titles at distinct course IDs remain distinct, including across university boundaries.
    second=req("universiteler.php","POST",{"ad":"LOCAL Second University "+tag,"sehir":"Fictional"},admin,201)["id"]
    sf=req("universiteler.php?islem=fakulteler","POST",{"ad":"Literature","universite_id":second},admin,201)["id"]
    sd=req("universiteler.php?islem=bolumler","POST",{"ad":"English Literature","fakulte_id":sf},admin,201)["id"]
    myth2=course(second,sf,sd,"Mythology "+tag,"LIT-"+tag,2,reader)
    assert int(myth2)!=int(myth)
    assert not contains(items(f"peer.php?islem=search&university_id={uni}&q=Mythology"),myth2)
    ins=req("peer_admin.php?islem=instructors","POST",{"university_id":uni,"name":"LOCAL Instructor "+tag},admin,201)["id"]
    other=req("peer_admin.php?islem=instructors","POST",{"university_id":second,"name":"LOCAL Instructor "+tag},admin,201)["id"]
    term={"course_id":myth,"instructor_id":ins,"academic_year":2024,"semester":"fall"}
    req("peer_admin.php?islem=offerings","POST",term,reader,403)
    req("peer_admin.php?islem=offerings","POST",dict(term,instructor_id=other),admin,400)
    offering=req("peer_admin.php?islem=offerings","POST",term,admin,201)["id"]
    req("peer_admin.php?islem=offerings","POST",term,admin,409)
    assert contains(items(f"peer.php?islem=search&university_id={uni}&instructor=LOCAL&academic_year=2024&semester=fall"),myth)
    payload={"offering_id":offering,"completed":True,"difficulty":3,"general_experience":"LOCAL mythical narratives "+tag,"exam_experience":"LOCAL written exam practice","recommended_resources":"LOCAL reading guide","advice":"LOCAL practice comparisons","topics":"LOCAL symbolism","preparation_hours":12}
    req("peer.php?islem=experience","POST",dict(payload,completed=False),contributor,400)
    exp=req("peer.php?islem=experience","POST",dict(payload,completion_verified=True),contributor,201)["id"]
    req("peer.php?islem=experience","POST",payload,contributor,409)
    assert not contains(items(f"peer.php?islem=experiences&course_id={myth}"),exp)
    req("peer_admin.php?islem=queue&type=experience",token=reader,expected=403)
    req("peer_admin.php?islem=review","PUT",{"type":"experience","id":exp,"revision":1,"status":"approved"},reader,403)
    approve("experience",exp,False)
    row=next(r for r in items(f"peer.php?islem=experiences&course_id={myth}&offering_id={offering}") if int(r["id"])==int(exp))
    assert int(row["completion_verified"])==0
    assert not contains(items(f"peer.php?islem=experiences&course_id={myth2}"),exp)
    assert contains(items(f"peer.php?islem=search&q=mythical&university_id={uni}"),myth)
    req("peer.php?islem=experience","PUT",dict(payload,id=exp,revision=2),reader,404)
    q=req("peer.php?islem=question","POST",{"course_id":myth,"title":"LOCAL Exam preparation "+tag,"body":"Which reading topics matter?"},reader,201)["id"]
    assert not contains(items(f"peer.php?islem=questions&course_id={myth}"),q)
    approve("question",q)
    req("peer.php?islem=answer","POST",{"question_id":q,"body":"Not a past student"},engineer,403)
    answer=req("peer.php?islem=answer","POST",{"question_id":q,"body":"LOCAL Review themes and compare sources."},contributor,201)["id"]
    assert not contains(items(f"peer.php?islem=answers&question_id={q}"),answer)
    approve("answer",answer)
    assert contains(items(f"peer.php?islem=answers&question_id={q}"),answer)
    v=req("peer.php?islem=helpful","POST",{"answer_id":answer},reader);assert v["active"] and v["count"]==1
    v=req("peer.php?islem=helpful","POST",{"answer_id":answer},reader);assert not v["active"] and v["count"]==0
    assert any(n["event_type"]=="peer_question_answered" for n in req("notifications.php",token=reader))
    rp={"course_id":myth,"kind":"document","title":"LOCAL Reading Guide "+tag,"description":"LOCAL practice reading","url":"https://example.test/guide.pdf"}
    req("peer.php?islem=resource","POST",dict(rp,url="javascript:alert(1)"),contributor,400)
    resource=req("peer.php?islem=resource","POST",rp,contributor,201)["id"]
    assert not contains(items(f"peer.php?islem=resources&course_id={myth}"),resource)
    req(f"kaynaklar.php?islem=oy&id={resource}","POST",{"oy_turu":"like"},reader,404)
    approve("resource",resource)
    assert contains(items(f"peer.php?islem=resources&course_id={myth}"),resource)
    v=req(f"kaynaklar.php?islem=oy&id={resource}","POST",{"oy_turu":"like"},reader);assert v["begeni"]==1
    report=req("peer.php?islem=report","POST",{"target_type":"resource","target_id":resource,"reason":"broken_link"},reader,201)["id"]
    req("peer.php?islem=report","POST",{"target_type":"resource","target_id":resource,"reason":"broken_link"},reader,409)
    req("peer_admin.php?islem=report_review","PUT",{"id":report,"decision":"hide"},reader,403)
    req("peer_admin.php?islem=report_review","PUT",{"id":report,"decision":"hide"},admin)
    assert not contains(items(f"peer.php?islem=resources&course_id={myth}"),resource)
    assert not contains(req(f"kaynaklar.php?kurs_id={myth}"),resource)
    req(f"kaynaklar.php?islem=oy&id={resource}","POST",{"oy_turu":"like"},reader,404)
    cat=req("peer_community.php?islem=categories")[0]["id"]
    post_data={"category_id":cat,"university_id":uni,"department_id":ld,"title":"LOCAL Study strategy "+tag,"body":"LOCAL Compare lecture notes","tags":["study","literature"]}
    post=req("peer_community.php?islem=post","POST",post_data,reader,201)["id"]
    assert not contains(items(f"peer_community.php?islem=feed&university_id={uni}"),post)
    assert not items(f"peer_community.php?islem=feed&post_id={post}")
    approve("post",post)
    assert contains(items(f"peer_community.php?islem=feed&university_id={uni}&q=study"),post)
    focused=items(f"peer_community.php?islem=feed&post_id={post}")
    assert [int(r["id"]) for r in focused]==[int(post)]
    assert focused[0]["tags"]==["literature","study"]
    comment=req("peer_community.php?islem=comment","POST",{"post_id":post,"body":"LOCAL Useful technique"},engineer,201)["id"]
    approve("comment",comment)
    assert contains(items(f"peer_community.php?islem=comments&post_id={post}"),comment)
    v=req("peer_community.php?islem=reaction","POST",{"post_id":post},engineer);assert v["active"]
    assert contains(items("peer.php?islem=mine&type=post",reader),post)
    assert not contains(items("peer.php?islem=mine&type=post",engineer),post)
    print(f"PASS: {count} HTTP assertions + response/state assertions.")
except Exception as exc:
    print(f"FAIL after {count} HTTP assertions: {exc}",file=sys.stderr);raise
