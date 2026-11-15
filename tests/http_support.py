"""Изолированные HTTP-проверки на loopback; рабочие настройки не используются."""
from pathlib import Path
from urllib.request import build_opener, HTTPCookieProcessor, HTTPRedirectHandler, Request
from urllib.error import HTTPError, URLError
from urllib.parse import urlencode
from http.cookiejar import CookieJar
import os, json, subprocess, socket, time, re, shutil

class NoRedirect(HTTPRedirectHandler):
    def redirect_request(self, *args, **kwargs): return None

class Client:
    def __init__(self, url):
        self.url=url
        self.opener=build_opener(HTTPCookieProcessor(CookieJar()), NoRedirect())
    def request(self, path='', data=None, expect=200, method=None):
        body=urlencode(data).encode() if data is not None else None
        try: response=self.opener.open(Request(self.url+path, data=body, method=method), timeout=30)
        except HTTPError as error: response=error
        result=response.read().decode('utf8', 'replace')
        assert response.code in ([expect] if isinstance(expect,int) else expect), (path,response.code,expect,result[:500])
        return result, response.headers

class Server:
    def __init__(self, web, base, env=None, router=None):
        self.web=web; self.base=base; self.env=env
        with socket.socket() as sock:
            sock.bind(('127.0.0.1',0)); self.port=sock.getsockname()[1]
        self.url=f'http://127.0.0.1:{self.port}/'
        self.log=(base/'php.log').open('w')
        self.command=['php','-S',f'127.0.0.1:{self.port}','-t',str(web)]
        if router: self.command.append(str(router))
    def __enter__(self):
        self.process=subprocess.Popen(self.command,cwd=self.web,env=self.env,stdout=self.log,stderr=self.log)
        for _ in range(100):
            try:
                with socket.create_connection(('127.0.0.1',self.port),timeout=.2): return self
            except OSError:
                if self.process.poll() is not None: break
                time.sleep(.1)
        raise AssertionError('Локальный PHP-сервер не запустился')
    def __exit__(self,*args):
        self.process.terminate();self.process.wait(timeout=10);self.log.close()
        if args[0]: print((self.base/'php.log').read_text()[-5000:])

def copy_source(root, web):
    shutil.copytree(root,web,ignore=shutil.ignore_patterns('.git','__pycache__','artifacts','installed.json','install.lock','bin','obj'))

def token(body,name='csrf'):
    match=re.search(r'name=["\']'+re.escape(name)+r'["\'][^>]*value=["\']([^"\']+)',body)
    if not match: match=re.search(r'name=["\']csrf-token["\'][^>]*content=["\']([^"\']+)',body)
    assert match,('Защитный токен отсутствует',name)
    return match[1]

def php(web,code,env=None,ok=True):
    result=subprocess.run(['php','-r',code],cwd=web,env=env,text=True,stdout=subprocess.PIPE,stderr=subprocess.PIPE,timeout=60)
    if ok: assert result.returncode==0, result.stderr[-2000:]
    else: assert result.returncode!=0,'Ожидался отказ команды'
    return result

def test_database():
    value={key:os.environ.get('CHECK_DB_'+key.upper(),'') for key in ['name','user','password']}
    assert re.fullmatch(r'qa_[a-z0-9_]{1,48}',value['name']), 'Нужна отдельная тестовая база CHECK_DB_NAME с префиксом qa_'
    assert value['user'] and value['password'],'Задайте CHECK_DB_USER и CHECK_DB_PASSWORD'
    return value

def sql(web,query,params=None,env=None):
    local=dict(os.environ if env is None else env, CHECK_SQL=query,CHECK_PARAMS=json.dumps(params or []))
    result=php(web,"$d=new PDO('mysql:host=127.0.0.1;dbname='.getenv('CHECK_DB_NAME').';charset=utf8mb4',getenv('CHECK_DB_USER'),getenv('CHECK_DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);$q=$d->prepare(getenv('CHECK_SQL'));$q->execute(json_decode(getenv('CHECK_PARAMS'),true));echo json_encode($q->columnCount()?$q->fetchAll(PDO::FETCH_ASSOC):[]);",local)
    return json.loads(result.stdout)
