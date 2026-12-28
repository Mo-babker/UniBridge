"""Phase 1 HTTP integration suite: disposable DATABASE ONLY.
Usage: set UNIBRIDGE_TEST_API, UNIBRIDGE_TEST_ADMIN_EMAIL and
UNIBRIDGE_TEST_ADMIN_PASSWORD, UNIBRIDGE_TEST_CONFIRM=disposable then run.
Creates test fixtures and does not delete existing records. Standard library only.
"""
import os, json, urllib.request, urllib.error, uuid, sys
api=os.environ.get("UNIBRIDGE_TEST_API","").rstrip("/")
if not api or os.environ.get("UNIBRIDGE_TEST_CONFIRM")!="disposable":
    sys.exit("Set test API URL and UNIBRIDGE_TEST_CONFIRM=disposable on an isolated database.")
email=os.environ["UNIBRIDGE_TEST_ADMIN_EMAIL"]
secret=os.environ["UNIBRIDGE_TEST_ADMIN_PASSWORD"]
suffix=uuid.uuid4().hex[:8]
passed=0
def req(path,method="GET",data=None,token=None,expected=200,raw=False):
    global passed
    headers={"Content-Type":"application/json"}
    if token: headers["Authorization"]="Bearer "+token
    payload=(data.encode() if raw else json.dumps(data).encode()) if data is not None else None
    request=urllib.request.Request(api+"/"+path,data=payload,headers=headers,method=method)
    try:
        with urllib.request.urlopen(request,timeout=15) as resp: status=resp.status; body=json.load(resp)
    except urllib.error.HTTPError as exc:
        status=exc.code;body=json.load(exc)
    assert status==expected, (method,path,expected,status,body)
    assert body["basari"]==(200<=status<300),(path,body)
    assert {"basari","mesaj","veri"}<=body.keys()
    passed+=1
    print(f"PASS {method} {path} -> {status}")
    return body["veri"]
def register(tag):
    e=f"{tag}-{suffix}@example.test"
    payload={"ad_soyad":"Phase 1 Test "+tag,"email":e,"sifre":"TestingOnly!83442","ogrenci_no":tag+suffix,"rol":"admin","roles":["admin","professional_mentor"]}
    value=req("auth.php?islem=kayit","POST",payload,expected=201)
    assert value["kullanici"]["roles"]==["student"]
    return e,payload,value["token"],value["kullanici"]["id"]
try:
    admin=req("auth.php?islem=giris","POST",{"email":email,"sifre":secret})["token"]
    req("auth.php?islem=profil",expected=401)
    req("auth.php?islem=giris","POST",{"email":"missing-"+suffix+"@example.test","sifre":"Wrongpassword!"},expected=401)
    req("auth.php?islem=kayit","POST","{invalid",raw=True,expected=400)
    a_email,a_data,a,a_id=register("technical")
    b_email,b_data,b,b_id=register("literature")
    req("auth.php?islem=kayit","POST",a_data,expected=409)
    assert req("auth.php?islem=profil",token=a)["roles"]==["student"]
    university=req("universiteler.php","POST",{"ad":"Test University "+suffix,"sehir":"Test"},admin,201)["id"]
    faculty=req("universiteler.php?islem=fakulteler","POST",{"ad":"Test Engineering","universite_id":university},admin,201)["id"]
    literature=req("universiteler.php?islem=fakulteler","POST",{"ad":"Test Literature","universite_id":university},admin,201)["id"]
    tech=req("universiteler.php?islem=bolumler","POST",{"ad":"Software Engineering","fakulte_id":faculty},admin,201)["id"]
    lit=req("universiteler.php?islem=bolumler","POST",{"ad":"Literature","fakulte_id":literature},admin,201)["id"]
    req("universiteler.php","POST",{"ad":"Forbidden","sehir":"Test"},a,403)
    req("profile.php?islem=eligibility","PUT",{"department_id":tech,"enabled":True},a,403)
    req("profile.php?islem=eligibility","PUT",{"department_id":tech,"enabled":True},admin)
    req("profile.php?islem=academic","PUT",{"department_id":tech,"academic_year":0},a,400)
    p=req("profile.php?islem=academic","PUT",{"department_id":tech,"academic_year":3,"review_status":"approved"},a)
    assert p["review_status"]=="pending" and p["mentorship_eligible"] is False and p["faculty_id"]==faculty
    lp=req("profile.php?islem=academic","PUT",{"department_id":lit,"academic_year":2},b)
    req("profile.php?islem=pending",token=a,expected=403)
    req("profile.php?islem=review","PUT",{"user_id":a_id,"revision":p["revision"],"status":"approved"},a,403)
    approved=req("profile.php?islem=review","PUT",{"user_id":a_id,"revision":p["revision"],"status":"approved"},admin)
    assert approved["mentorship_eligible"] is True
    req("profile.php?islem=review","PUT",{"user_id":a_id,"revision":p["revision"],"status":"rejected"},admin,409)
    approved_lit=req("profile.php?islem=review","PUT",{"user_id":b_id,"revision":lp["revision"],"status":"approved"},admin)
    assert approved_lit["mentorship_eligible"] is False
    p=req("profile.php?islem=academic","PUT",{"department_id":tech,"academic_year":4},a)
    assert p["review_status"]=="pending" and p["mentorship_eligible"] is False
    req("dashboard.php",expected=401)
    admin_summary=req("dashboard.php",token=admin)
    assert "administration" in admin_summary and "peer" not in admin_summary
    student_summary=req("dashboard.php",token=a)
    assert "administration" not in student_summary and "mentorship" not in student_summary
    assert int(student_summary["academic"]["user_id"])==int(a_id)
    notes=req("notifications.php",token=a);assert notes
    unread=req("notifications.php?islem=count",token=a)["unread"]
    assert unread==student_summary["unread"] and unread>=1
    page=req("notifications.php?islem=list&filter=unread",token=a)
    assert page["page"]==1 and len(page["items"])<=20 and all(n["read_at"] is None for n in page["items"])
    before_b=req("notifications.php?islem=count",token=b)["unread"]
    req("notifications.php?islem=list&filter=invalid",token=a,expected=400)
    assert all(n["event_type"].startswith("academic_profile_") for n in notes)
    req("notifications.php","PUT",{"id":notes[0]["id"]},b,404)
    req("notifications.php","PUT",{"id":notes[0]["id"]},a)
    req("notifications.php?islem=read_all","PUT",{},a)
    assert req("notifications.php?islem=count",token=a)["unread"]==0
    assert req("notifications.php?islem=count",token=b)["unread"]==before_b
    mentor=req("profile.php?islem=mentor","PUT",{"alumni":False,"professional":True,"professional_title":"Test engineer","industry":"Software","expertise":"Data engineering","languages":"EN","availability":"Weekly","verification_status":"approved"},a)
    assert mentor["verification_status"]=="pending"
    assert not req("auth.php?islem=profil",token=a)["mentor_approved"]
    # Legacy course workflow, with nonengineering subject and approval.
    course={"universite_id":university,"fakulte_id":literature,"bolum_id":lit,"ders_adi":"Mythology "+suffix,"ders_kodu":"MYTH"+suffix,"sinif":2,"tur":"zorunlu","ders_aciklamasi":"Test-only course"}
    req("kurslar.php","POST",dict(course,fakulte_id=faculty),b,400)
    cid=req("kurslar.php","POST",course,b,201)["kurs_id"]
    req("kurslar.php?id="+str(cid),expected=404)
    assert any(c["id"]==cid for c in req("kurslar.php?islem=benim",token=b))
    own={"ders_adi":course["ders_adi"],"ders_kodu":course["ders_kodu"],"sinif":2,"tur":"zorunlu","ders_aciklamasi":"Updated test description"}
    req(f"kurslar.php?id={cid}&islem=own","PUT",own,a,403)
    req(f"kurslar.php?id={cid}&islem=own","PUT",own,b)
    req(f"kurslar.php?id={cid}&islem=durum","PUT",{"durum":"onaylandi"},admin)
    assert req(f"kurslar.php?id={cid}")["ders_adi"]==course["ders_adi"]
    req("kaynaklar.php","POST",{"kurs_id":cid,"tur":"Article","link":"javascript:alert(1)"},b,400)
    rid=req("kaynaklar.php","POST",{"kurs_id":cid,"tur":"Article","link":"https://example.test/resource","aciklama":"Test resource"},b,201)["id"]
    # Phase 2: all new resources require moderation.
    req(f"kaynaklar.php?islem=oy&id={rid}","POST",{"oy_turu":"like"},a,404)
    req("peer_admin.php?islem=review","PUT",{"type":"resource","id":rid,"revision":1,"status":"approved"},admin)
    req(f"kaynaklar.php?islem=oy&id={rid}","POST",{"oy_turu":"like","misafir_id":"user_"+str(a_id)},expected=401)
    v=req(f"kaynaklar.php?islem=oy&id={rid}","POST",{"oy_turu":"like","misafir_id":"user_"+str(b_id)},a)
    assert v["begeni"]==1 and v["kullanici_oyu"]=="like"
    v=req(f"kaynaklar.php?islem=oy&id={rid}","POST",{"oy_turu":"dislike"},a)
    assert v["begeni"]==0 and v["begenmeme"]==1
    v=req(f"kaynaklar.php?islem=oy&id={rid}","POST",{"oy_turu":"dislike"},a)
    assert v["begenmeme"]==0 and v["kullanici_oyu"] is None
    req(f"universiteler.php?id={university}","DELETE",token=admin,expected=409)
    req("auth.php?islem=cikis","POST",token=a)
    req("auth.php?islem=profil",token=a,expected=401)
    # Public approved catalog still works with a revoked token.
    req(f"kurslar.php?id={cid}",token=a)
    print(f"PASS {passed} HTTP assertions plus response field assertions.")
except Exception as exc:
    print(f"FAIL after {passed} HTTP assertions: {exc}",file=sys.stderr);raise
