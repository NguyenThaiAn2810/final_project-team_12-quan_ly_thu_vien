"""Re-run existing API suites against an isolated acceptance server/runtime."""
import argparse, json, os, re, subprocess
from pathlib import Path
parser=argparse.ArgumentParser();parser.add_argument('--php',required=True);parser.add_argument('--base',required=True);parser.add_argument('--name',required=True)
args=parser.parse_args();root=Path(__file__).resolve().parents[2]
env=dict(os.environ,LIBRARY_DB_CONFIG=str(root/'.runtime/acceptance/db.php'),LIBRARY_MAIL_CONFIG=str(root/'.runtime/acceptance/mail.php'))
results=[]
for suite in ['member-a-api','auth-api','registration-api']:
    result=subprocess.run([args.php,str(root/'tests'/f'{suite}.php'),args.base],cwd=root,env=env,capture_output=True,text=True,encoding='utf-8',errors='replace',timeout=120)
    (root/'.runtime/acceptance'/f'{args.name}-{suite}.log').write_text(result.stdout+result.stderr,encoding='utf-8')
    count=len(re.findall(r': PASS\s*$',result.stdout,re.M));status='PASS' if result.returncode==0 else 'FAIL'
    results.append({'suite':suite,'count':count,'status':status});print(suite,status,count,flush=True)
    if result.returncode:break
lint=[]
for folder in ['final-api','database','tests']:
    for file in (root/folder).rglob('*.php'):
        if file.name.endswith('.local.php'):continue
        result=subprocess.run([args.php,'-l',str(file)],env=env,capture_output=True,text=True,timeout=20)
        lint.append({'file':str(file.relative_to(root)),'status':'PASS' if result.returncode==0 else 'FAIL'})
out={'name':args.name,'runtime':subprocess.run([args.php,'-v'],capture_output=True,text=True).stdout.splitlines()[0],'api':results,'lint':lint}
(root/'.runtime/acceptance'/f'{args.name}-results.json').write_text(json.dumps(out,ensure_ascii=False,indent=2),encoding='utf-8')
print('lint',len(lint),'files',flush=True)
raise SystemExit(1 if any(r['status']=='FAIL' for r in results+lint) else 0)
