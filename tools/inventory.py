"""Обновление реестров отслеживаемой поставки и SHA-256."""
from pathlib import Path
import subprocess,json,re,hashlib,html
def noun(n,one,few,many):
 return str(n)+' '+(many if 11<=n%100<=14 else one if n%10==1 else few if n%10 in (2,3,4) else many)
R=Path(__file__).resolve().parents[1]
files=sorted(R/x for x in subprocess.check_output(['git','ls-files'],cwd=R,text=True).splitlines())
dirs=sorted({q for p in files for q in p.parents if q!=R and R in q.parents})
files=[p for p in files if p.is_file()]
# Учитываются все файлы Git; корень приводится отдельно.
count=len(files);dc=len(dirs)
p=R/'README.md';s=p.read_text(encoding='utf-8');s=re.sub(r'\*\*\d+ файл(?:ов|а)? и \d+ каталог(?:ов|а)?\*\*','**'+noun(count,'файл','файла','файлов')+' и '+noun(dc,'каталог','каталога','каталогов')+'**',s);p.write_text(s,encoding='utf-8',newline='\n')
for p in [R/'docs/diagrams/structure.svg',R/'docs/diagrams/mobile/structure.svg']:
 s=p.read_text(encoding='utf-8');s=re.sub(r'\d+ файл(?:ов|а)? · \d+ каталог(?:ов|а)?',noun(count,'файл','файла','файлов')+' · '+noun(dc,'каталог','каталога','каталогов'),s);p.write_text(s,encoding='utf-8',newline='\n')
rows=[];blocks=[]
for d in [R,*dirs]:
 rel='/' if d==R else d.relative_to(R).as_posix()+'/'
 own=[p for p in files if p.parent==d];children=[p for p in dirs if p.parent==d];recursive=[p for p in files if d in p.parents]
 rows.append([rel,len(own),len(children),len(recursive)])
 blocks.append('<details><summary>'+html.escape(rel)+' · '+str(len(own))+' файлов</summary>\n\n'+''.join('- `'+p.relative_to(R).as_posix()+'`\n' for p in own)+'\n</details>\n')
text=f'# Структура репозитория\n\n{count} файлов, {dc} каталогов. Считаются все отслеживаемые файлы ветки `main`, включая документацию, локальные зависимости, инструменты и CI; корень учтён отдельно. В реестре — прямые и рекурсивные количества. `.git`, приватная конфигурация, вложения, журналы и рабочая БД исключены. Версия программы — 1.4.1; состав hosting ZIP фиксируется собственным манифестом внутри выпуска.\n\n'
text+='<table width="100%"><thead><tr><th align="left">Каталог</th><th>Файлов прямо</th><th>Подкаталогов прямо</th><th>Файлов рекурсивно</th></tr></thead><tbody>'+''.join('<tr>'+''.join('<td>'+html.escape(str(v))+'</td>' for v in row)+'</tr>' for row in rows)+'</tbody></table>\n\n'+''.join(blocks)
(R/'docs/STRUCTURE.md').write_text(text,encoding='utf-8',newline='\n')
data={p.relative_to(R).as_posix():hashlib.sha256(p.read_bytes()).hexdigest() for p in files if p.name!='RELEASE-MANIFEST.json'}
(R/'RELEASE-MANIFEST.json').write_text(json.dumps({'product':'ТоргиЗемлей','version':'1.4.1','scope':'git-main','file_count':count,'directory_count':dc,'sha256':data},ensure_ascii=False,indent=2)+'\n',encoding='utf-8',newline='\n')
print(f'Реестр: {count} файлов, {dc} каталогов')
