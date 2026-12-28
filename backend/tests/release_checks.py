"""Phase 6 regression checks for the disposable local Apache installation."""
import json, os, urllib.request, urllib.error, urllib.parse
base = os.environ["UNIBRIDGE_TEST_API"].rstrip("/") + "/"
assert os.environ.get("UNIBRIDGE_TEST_CONFIRM") == "disposable"
assert urllib.parse.urlparse(base).hostname in ("localhost","127.0.0.1")
def check(path, expected, body=None, mime="application/json"):
    request=urllib.request.Request(urllib.parse.urljoin(base,path),data=body,headers={"Content-Type":mime})
    try:
        response=urllib.request.urlopen(request,timeout=10)
    except urllib.error.HTTPError as error:
        response=error
    with response:
        assert response.status==expected,(path,expected,response.status)
        if not path.startswith("../"):
            assert response.headers["Cache-Control"]=="no-store"
            assert response.headers["X-Content-Type-Options"]=="nosniff"
            result=json.load(response)
            assert result["basari"]==(expected==200)
        else:
            result=None
    print("PASS",expected,path)
    return result
for private in [".env","database.sql","config/veritabani.php","tests/integration.py","cli/migrate.php","migrations/001_core.sql","services/core.php","middleware/yardimci.php"]:
    check("../"+private,403)
check("dashboard.php",401)
check("notifications.php?islem=list",401)
check("peer.php?islem=course&id=-1",400)
check("peer_community.php?islem=feed&post_id=invalid",400)
check("auth.php?islem=kayit",400,b'[]')
check("auth.php?islem=kayit",413,b' '+b' '*65536)
check("peer.php?islem=resource",415,b'--local--\r\n','multipart/form-data; boundary=local')
for term in ["O'Brien's nonexistent elective 193827", "NoSuchCourse193827"]:
    assert check("peer.php?islem=search&q="+urllib.parse.quote(term),200)["veri"]["items"]==[]
assert check("peer_community.php?islem=feed&q=NoSuchPost193827",200)["veri"]["items"]==[]
