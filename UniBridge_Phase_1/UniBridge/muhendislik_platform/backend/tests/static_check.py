import pathlib,re,subprocess,tempfile,sys
repo=pathlib.Path(__file__).resolve().parents[3]
front=repo/'muhendislik_platform'/'frontend'
count_js=count_inline=0
for p in sorted(front.rglob('*.js')):
    subprocess.run(['node','--check',str(p)],check=True)
    count_js+=1
for p in sorted(front.rglob('*.html')):
    text=p.read_text(encoding='utf-8')
    for i,m in enumerate(re.finditer(r'<script\b([^>]*)>(.*?)</script>',text,re.S|re.I)):
        if 'src=' in m[1] or not m[2].strip():continue
        with tempfile.TemporaryDirectory() as tmp:
            script=pathlib.Path(tmp)/'inline.js';script.write_text(m[2],encoding='utf-8')
            subprocess.run(['node','--check',str(script)],check=True)
        count_inline+=1
    for tag in re.findall(r'<(?:script|link)\b[^>]+>',text,re.I):
        match=re.search(r'(?:src|href)\s*=\s*["\']([^"\']+)["\']',tag,re.I)
        if match and not match[1].startswith(('https:','http:','//','#')):
            assert (p.parent/match[1]).is_file(),(p,match[1])
print(f'PASS: {count_js} standalone scripts + {count_inline} inline scripts; local script/style references exist.')
