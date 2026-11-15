"""HTTP-мастер, роли и сохранность данных в новой тестовой базе qa_*."""
from pathlib import Path
import tempfile,os,json,secrets,re,sys,subprocess,shutil
from http_support import Client,Server,copy_source,token,php,test_database,sql
ROOT=Path(__file__).resolve().parents[1]
db=test_database();training='--training' in sys.argv
with tempfile.TemporaryDirectory(prefix='torgi-functional-') as tmp:
    base=Path(tmp);web=base/'public';copy_source(ROOT,web)
    assert not sql(web,'SHOW TABLES'),'Нужна пустая тестовая база'
    checks=[];env=dict(os.environ);password=secrets.token_urlsafe(24);private=base/'private'
    for key in list(env):
        if key.startswith('TORGIZEMLEY_'):del env[key]
    with Server(web,base,env) as server:
        c=Client(server.url);body,_=c.request('install.php');csrf=token(body)
        c.request('install.php',{'csrf':'bad','action':'begin'},403);checks.append('CSRF установщика')
        body,_=c.request('install.php',{'csrf':csrf,'action':'begin'});csrf=token(body)
        body,_=c.request('install.php',{'csrf':csrf,'action':'requirements'})
        assert 'name="db_host"' in body;checks.append('требования PHP')
        values={'csrf':csrf,'action':'database','db_host':'127.0.0.1','db_port':'3306','db_name':db['name'],'db_user':db['user'],'db_password':db['password'],'app_url':server.url.rstrip('/'),'storage_mode':'external','storage_dir':str(private),'timezone':'Europe/Moscow'}
        body,_=c.request('install.php',values);assert 'name="admin_username"' in body
        body,_=c.request('install.php',{'csrf':csrf,'action':'administrator','admin_username':'fixture.admin','admin_password':password,'admin_password_confirm':password})
        assert password not in body and 'name="seed_demo"' in body
        body,_=c.request('install.php',{'csrf':csrf,'action':'install','seed_demo':'1' if training else '0'})
        assert 'Перейти ко входу' in body;checks.append('учебная установка' if training else 'чистая установка')
        assert len(sql(web,'SHOW TABLES'))==20
        assert len(sql(web,"SELECT id FROM users WHERE username='fixture.admin' AND role='admin' AND status='active'"))==1
        assert sql(web,'SELECT COUNT(*) n FROM lots')[0]['n']>0 if training else sql(web,'SELECT COUNT(*) n FROM lots')[0]['n']==0
        pointer=json.loads((web/'resources/installed.json').read_text());assert Path(pointer['env_file']).is_relative_to(private)
        assert password not in Path(pointer['env_file']).read_text();checks.append('20 таблиц, свой администратор и закрытая конфигурация')
        Client(server.url).request('install.php',expect=410);checks.append('повторная установка закрыта')
        anonymous=Client(server.url)
        for route in ['admin/','admin/crm.php','admin/exchange.php']:
            anonymous.request(route,expect=302)
        checks.append('закрытые URL требуют входа')
        body,_=c.request('admin/login.php');csrf=token(body,'csrf_token')
        c.request('admin/login.php',{'username':'fixture.admin','password':password,'csrf_token':'bad'},403)
        body,_=c.request('admin/login.php',{'username':'fixture.admin','password':'bad','csrf_token':csrf});assert 'Проверьте логин' in body
        c.request('admin/login.php',{'username':'fixture.admin','password':password,'csrf_token':csrf},302)
        body,_=c.request('admin/');csrf=token(body,'csrf_token');checks.append('вход, неверный пароль и CSRF')
        for page in ['objects','news','articles','pages','reviews','requests','messages','crm','users','settings','seo','security','exchange','statistics']:
            c.request('admin/'+page+'.php')
        checks.append('административные разделы открываются')
        c.request('admin/crm.php',{'action':'create_task','title':'Недопустимая операция','csrf_token':'bad'},403)
        fields={'action':'create_task','title':'Учебная задача','description':'Тестовая запись','status':'new','priority':'medium','payment_status':'not_required','csrf_token':csrf,'is_private':'1'}
        c.request('admin/crm.php',fields,expect=(200,302))
        task=sql(web,"SELECT id,created_by,is_private FROM crm_tasks WHERE title='Учебная задача'")[0];assert task['is_private']==1
        c.request('admin/crm.php',{**fields,'title':'','is_private':'0'},422);checks.append('создание задачи и валидация')
        employee_password=secrets.token_urlsafe(24)
        hash_value=php(web,'echo password_hash(getenv("CHECK_EMPLOYEE_PASSWORD"),PASSWORD_BCRYPT);',dict(env,CHECK_EMPLOYEE_PASSWORD=employee_password)).stdout
        sql(web,"INSERT INTO users(username,password,full_name,role,status) VALUES(?,?,?,'moderator','active')",['fixture.employee',hash_value,'Учебный сотрудник'])
        employee=Client(server.url);body,_=employee.request('admin/login.php')
        employee.request('admin/login.php',{'username':'fixture.employee','password':employee_password,'csrf_token':token(body,'csrf_token')},302)
        body,_=employee.request('admin/crm.php');employee_csrf=token(body,'csrf_token')
        employee.request('admin/exchange.php',expect=403);employee.request('admin/users.php',expect=403)
        body,_=employee.request('admin/crm.php?action=get_task&id='+str(task['id']));assert json.loads(body)['task'] in [None,False]
        employee.request('admin/crm.php',{'action':'delete_task','task_id':task['id'],'csrf_token':employee_csrf},404)
        assert sql(web,'SELECT id FROM crm_tasks WHERE id=?',[task['id']]);checks.append('сотрудник не читает и не удаляет чужую приватную задачу')
        body,_=c.request('admin/exchange.php',{'action':'export','csrf_token':csrf});packet=json.loads(body)
        assert packet['format']=='torgizemley-lots' and 'users' not in packet;checks.append('выгрузка без аккаунтов')
        # Тест восстановления: закрытый SQL-дамп и обычная копия файлов/приватной папки.
        options=base/'mysql.cnf';options.write_text('[client]\nhost=127.0.0.1\nuser='+db['user']+'\npassword='+db['password']+'\n');options.chmod(0o600)
        dump=subprocess.check_output(['mysqldump','--defaults-extra-file='+str(options),'--single-transaction','--no-tablespaces',db['name']],timeout=60)
        restore_name=os.environ['CHECK_RESTORE_DB_NAME'];assert re.fullmatch(r'qa_[a-z0-9_]+',restore_name)
        restored=base/'restored';shutil.copytree(web,restored/'public');shutil.copytree(private,restored/'private')
        result=subprocess.run(['mysql','--defaults-extra-file='+str(options),restore_name],input=dump,capture_output=True,timeout=60);assert result.returncode==0,result.stderr.decode()
        restore_env=dict(env,CHECK_DB_NAME=restore_name)
        assert len(sql(web,'SHOW TABLES',env=restore_env))==20
        assert sql(web,'SELECT title FROM crm_tasks WHERE id=?',[task['id']],restore_env)[0]['title']=='Учебная задача'
        assert (restored/'public/index.php').read_bytes()==(web/'index.php').read_bytes();checks.append('полная копия восстановлена в отдельную базу и папку')
        c.request('admin/logout.php',{'csrf_token':csrf},302);c.request('admin/',expect=302);checks.append('выход закрывает доступ')
    print(json.dumps({'passed':len(checks),'checks':checks,'training':training},ensure_ascii=False))
