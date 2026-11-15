"""Сборка самостоятельного hosting ZIP и полного source ZIP из дерева Git."""
from pathlib import Path,PurePosixPath
import sys,subprocess,json,hashlib,zipfile
R=Path(__file__).resolve().parents[1];O=Path(sys.argv[1]).resolve();O.mkdir(parents=True,exist_ok=True)
if O==R or R in O.parents:raise SystemExit('Архивы должны храниться вне дерева исходников')
version=(R/'VERSION').read_text().strip();names=subprocess.check_output(['git','ls-files'],cwd=R,text=True).splitlines()
files={name:(R/name).read_bytes() for name in names}
m=json.loads(files['RELEASE-MANIFEST.json'])
for name,digest in m['sha256'].items():assert hashlib.sha256(files[name]).hexdigest()==digest,name
host={name:data for name,data in files.items() if not name.startswith(('.github/','tests/','tools/','docs/')) and name not in ['.gitignore','.gitattributes','README.md','RELEASE-MANIFEST.json']}
for name in ['docs/INSTALL.md','docs/OPERATIONS.md','docs/DEPENDENCIES.md','docs/nginx.conf.example']:host[name]=files[name]
host['README.md']=(files['docs/INSTALL.md'].decode().replace('(nginx.conf.example)','(docs/nginx.conf.example)')+'\n\nУсловия использования: LICENSE. Правообладатель: NOTICE. Сторонние библиотеки: docs/DEPENDENCIES.md.\n').encode()
dirs={q.as_posix() for n in host for q in PurePosixPath(n).parents if q.as_posix()!='.'}
host['RELEASE-MANIFEST.json']=(json.dumps({'product':'ТоргиЗемлей','version':version,'scope':'hosting','file_count':len(host)+1,'directory_count':len(dirs),'sha256':{n:hashlib.sha256(b).hexdigest() for n,b in sorted(host.items())}},ensure_ascii=False,indent=2)+'\n').encode()
artifacts=[]
for kind,content in [('hosting',host),('source',files)]:
 name=f'torgizemley-{version}-{kind}.zip';path=O/name
 with zipfile.ZipFile(path,'w') as z:
  for n,b in sorted(content.items()):
   info=zipfile.ZipInfo((f'torgizemley-{version}/' if kind=='source' else '')+n,date_time=(2026,11,15,12,0,0));info.compress_type=zipfile.ZIP_DEFLATED;info.external_attr=0o100644<<16;z.writestr(info,b)
 with zipfile.ZipFile(path) as z:assert z.testzip() is None
 artifacts.append({'name':name,'bytes':path.stat().st_size,'sha256':hashlib.sha256(path.read_bytes()).hexdigest(),'files':len(content)})
(O/'SHA256SUMS.txt').write_text(''.join(x['sha256']+'  '+x['name']+'\n' for x in artifacts),encoding='utf-8',newline='\n')
(O/'release.json').write_text(json.dumps({'version':version,'artifacts':artifacts},ensure_ascii=False,indent=2)+'\n',encoding='utf-8',newline='\n')
print(json.dumps({'version':version,'artifacts':artifacts},ensure_ascii=False))
