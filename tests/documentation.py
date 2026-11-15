"""Проверка документации, поставки и манифеста без изменения сайта."""
from pathlib import Path
import re,json,hashlib,subprocess,xml.etree.ElementTree as ET
from html.parser import HTMLParser
from urllib.parse import unquote
R=Path(__file__).resolve().parents[1]
files=subprocess.check_output(['git','ls-files'],cwd=R,text=True).splitlines()
m=json.loads((R/'RELEASE-MANIFEST.json').read_text(encoding='utf-8'))
assert set(m['sha256'])==set(files)-{'RELEASE-MANIFEST.json'},'Состав Git отличается от манифеста'
for path,digest in m['sha256'].items():assert hashlib.sha256((R/path).read_bytes()).hexdigest()==digest,path
assert m['file_count']==len(files)
class Check(HTMLParser):
 def __init__(self):super().__init__();self.ids=[];self.images=[];self.links=[];self.tags=[];self.summaries=[]
 def handle_starttag(self,tag,attrs):
  a=dict(attrs)
  if tag in ['table','details']:self.tags.append(tag)
  if tag=='details':self.summaries.append(0)
  if tag=='summary':self.summaries[-1]+=1
  if tag=='table':assert a.get('width')=='100%','Ширина таблицы'
  if 'id' in a:self.ids.append(a['id'])
  if tag=='img':
   assert a.get('alt');self.images.append(a['src'])
   if a.get('width') and a.get('height'):
    assert float(a['width'])>0 and float(a['height'])>0,'Размер изображения'
    image=(p.parent/unquote(a['src'])).resolve()
    if image.suffix=='.svg' and image.is_file():
     view=list(map(float,ET.parse(image).getroot().attrib['viewBox'].split()))
     assert abs(float(a['width'])/float(a['height'])-view[2]/view[3])<.01,'Искажены пропорции SVG'
  if tag=='source':self.images.append(a['srcset'])
  if tag=='a' and 'href' in a:self.links.append(a['href'])
 def handle_endtag(self,tag):
  if tag in ['table','details']:assert self.tags.pop()==tag,'Вложенность HTML'
for p in [R/'README.md',*R.glob('docs/*.md')]:
 s=p.read_text(encoding='utf-8');c=Check();c.feed(s)
 assert not c.tags and all(x==1 for x in c.summaries),p
 assert len(c.ids)==len(set(c.ids)),p
 for target in c.images+c.links+re.findall(r'\]\(([^)]+)\)',s):
  if target.startswith(('https://','http://','mailto:')):continue
  path,_,anchor=unquote(target).partition('#')
  if not path:
   if anchor and anchor not in c.ids:
    headings=[re.sub(r'[^\w\s-]','',x.lower()).strip().replace(' ','-') for x in re.findall(r'^#+ (.*)$',s,re.M)]
    assert anchor in headings,(p,target)
  else:assert (p.parent/path).is_file(),(p,target)
 assert not re.search(r' · 22 · 22|C:[/\\]|D:[/\\]|plugin://',s),p
for p in R.rglob('*.svg'):
 root=ET.parse(p).getroot();assert 'viewBox' in root.attrib,p
 assert not root.findall('.//{http://www.w3.org/2000/svg}script'),p
for p in (R/'docs/screenshots').glob('*.jpg'):assert p.read_bytes().startswith(b'\xff\xd8'),p
assert len(list((R/'docs/screenshots').glob('*.jpg')))==12
schema=(R/'database/schema.sql').read_text(encoding='utf-8')
assert len(re.findall(r'CREATE TABLE ',schema))==20
assert not re.search(r'^INSERT INTO',schema,re.M),'Реальные данные в схеме'
for path in files:
 assert Path(path).suffix not in ['.zip','.bak','.log','.pem','.docx','.tar','.gz'],path
 assert Path(path).name not in ['installed.json','install.lock','runtime.php','.env'],path
print(f'Документация и SHA-256: {len(files)} файлов, 12 снимков, 20 таблиц — без ошибок')
